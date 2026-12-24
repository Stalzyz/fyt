<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\GymReview;
use App\Models\GymReviewSetting;
use App\Services\ReviewDraftService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PublicGymReviewController extends Controller
{
    public function show(string $slug)
    {
        $setting = GymReviewSetting::where('slug', $slug)->firstOrFail();

        if (! $setting->is_enabled) {
            abort(404);
        }

        $setting->increment('page_visits');

        $gymName = $setting->displayGymName();
        $primaryColor = '#F7AC2B';
        $logoUrl = null;

        if ($setting->parent_id) {
            $orgSettings = settingsById((int) $setting->parent_id);
            $primaryColor = $orgSettings['theme_primary_color'] ?? '#F7AC2B';
            $logoFile = $orgSettings['company_logo'] ?? $orgSettings['light_logo'] ?? null;
            $logoUrl = $logoFile ? asset(Storage::url('upload/logo/' . $logoFile)) : null;
        }

        return view('reviews.public', [
            'setting' => $setting,
            'gymName' => $gymName,
            'primaryColor' => $primaryColor,
            'logoUrl' => $logoUrl,
            'questions' => $setting->activeQuestions(),
            'googleReviewUrl' => $setting->resolvedGoogleReviewUrl(),
        ]);
    }

    public function generateDrafts(Request $request, string $slug, ReviewDraftService $draftService)
    {
        $setting = GymReviewSetting::where('slug', $slug)->where('is_enabled', true)->firstOrFail();

        if (! $setting->allow_ai_drafts) {
            return response()->json(['message' => 'AI review suggestions are disabled for this gym.'], 403);
        }

        $validated = $request->validate([
            'rating' => 'nullable|integer|min:1|max:5',
            'answers' => 'nullable|array',
            'reviewer_name' => 'nullable|string|max:120',
            'language' => 'nullable|in:en,ta',
            'tone' => 'nullable|in:natural,warm,concise',
        ]);

        $setting->increment('drafts_generated');

        $recentDb = GymReview::where(function ($q) use ($setting) {
            $q->where('review_setting_id', $setting->id);
            if ($setting->parent_id) {
                $q->orWhere('parent_id', $setting->parent_id);
            }
        })
            ->latest()
            ->limit(15)
            ->pluck('review_text')
            ->all();

        $cacheKey = 'review_studio_recent_drafts_' . $setting->id;
        $recentCached = Cache::get($cacheKey, []);
        $recentAll = array_values(array_unique(array_merge($recentDb, is_array($recentCached) ? $recentCached : [])));

        $result = $draftService->generateDrafts(
            $setting->displayGymName(),
            (int) ($validated['rating'] ?? 5),
            $validated['answers'] ?? [],
            $validated['reviewer_name'] ?? null,
            $validated['language'] ?? ($setting->default_language ?: 'en'),
            $validated['tone'] ?? 'natural',
            $setting->displayGymLocation(),
            $setting->parsedSeoKeywords(),
            $recentAll
        );

        // Remember generated drafts for 24h so even rapid repeat clicks never repeat phrasing
        $updatedCache = array_slice(array_merge($result['drafts'] ?? [], is_array($recentCached) ? $recentCached : []), 0, 18);
        Cache::put($cacheKey, $updatedCache, now()->addHours(24));

        return response()->json($result);
    }

    public function submit(Request $request, string $slug)
    {
        $setting = GymReviewSetting::where('slug', $slug)->where('is_enabled', true)->firstOrFail();

        $validated = $request->validate([
            'rating' => 'nullable|integer|min:1|max:5',
            'reviewer_name' => 'nullable|string|max:120',
            'reviewer_phone' => 'nullable|string|max:40',
            'reviewer_email' => 'nullable|email|max:160',
            'answers' => 'nullable|array',
            'review_text' => 'required|string|min:5|max:2000',
            'ai_generated' => 'nullable|boolean',
            'language' => 'nullable|in:en,ta',
            'tone' => 'nullable|in:natural,warm,concise',
            'notify_manager' => 'nullable|boolean',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        $photoPath = null;
        if ($setting->allow_photo_upload && $request->hasFile('photo')) {
            $dir = public_path('uploads/reviews');
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $file = $request->file('photo');
            $prefix = $setting->parent_id ?: ('pub' . $setting->id);
            $filename = 'rev_' . $prefix . '_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $photoPath = 'uploads/reviews/' . $filename;
        }

        $rating = (int) ($validated['rating'] ?? 5);
        $notifyManager = $request->boolean('notify_manager');

        $cleanAnswers = collect($validated['answers'] ?? [])
            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
            ->map(fn ($v) => trim($v))
            ->all();

        // Google Policy Safeguard: Every customer (1-5 stars) receives the exact same Google Review option.
        // No sentiment filtering or rating gating.
        $review = GymReview::create([
            'parent_id' => $setting->parent_id ? (int) $setting->parent_id : null,
            'review_setting_id' => $setting->id,
            'reviewer_name' => trim((string) ($validated['reviewer_name'] ?? '')) ?: null,
            'reviewer_phone' => trim((string) ($validated['reviewer_phone'] ?? '')) ?: null,
            'reviewer_email' => trim((string) ($validated['reviewer_email'] ?? '')) ?: null,
            'rating' => $rating,
            'answers' => $cleanAnswers,
            'review_text' => trim($validated['review_text']),
            'ai_generated' => $request->boolean('ai_generated'),
            'language' => $validated['language'] ?? 'en',
            'tone' => $validated['tone'] ?? 'natural',
            'photo_path' => $photoPath,
            'routing' => 'google_open',
            'notify_manager' => $notifyManager,
            'status' => 'new',
            'ip_address' => $request->ip(),
        ]);

        if ($notifyManager && $setting->parent_id) {
            $who = $review->reviewer_name ?: 'A gym member';
            AppNotification::create([
                'parent_id' => (int) $setting->parent_id,
                'user_id' => (int) $setting->parent_id,
                'title' => "Member Review Note ({$rating}/5)",
                'body' => "{$who} shared a review note: " . Str::limit($review->review_text, 120),
                'category' => 'gym_feedback',
                'data' => [
                    'review_id' => $review->id,
                    'rating' => $rating,
                    'url' => route('gym.reviews.index'),
                ],
            ]);
        }

        return response()->json([
            'ok' => true,
            'review_id' => $review->id,
            'rating' => $rating,
            'routing' => 'google_open',
            'review_text' => $review->review_text,
            'google_review_url' => $setting->resolvedGoogleReviewUrl(),
            'track_click_url' => route('gym.review.public.google_click', ['slug' => $setting->slug, 'review' => $review->id]),
        ]);
    }

    public function trackGoogleClick(string $slug, GymReview $review)
    {
        $setting = GymReviewSetting::where('slug', $slug)->firstOrFail();
        $matchesSetting = (int) $review->review_setting_id === (int) $setting->id
            || ($setting->parent_id && (int) $review->parent_id === (int) $setting->parent_id);

        if (! $matchesSetting) {
            abort(404);
        }

        $review->update(['copied_to_google_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
