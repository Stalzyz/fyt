<?php

namespace App\Http\Controllers;

use App\Models\GymReview;
use App\Models\GymReviewSetting;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GymReviewController extends Controller
{
    protected function ensureCanManageReviews(): void
    {
        $user = auth()->user();
        if (! $user || in_array(strtolower((string) $user->type), ['trainee', 'trainer'], true)) {
            abort(403, __('Only gym owners and authorised staff can manage Review Studio.'));
        }
    }

    public function index(Request $request)
    {
        $this->ensureCanManageReviews();

        $tenantId = (int) parentId();
        $setting = GymReviewSetting::forTenant($tenantId);

        $filter = $request->query('filter', 'all');
        $query = GymReview::where('parent_id', $tenantId)->latest();

        if ($filter === 'manager') {
            $query->where('notify_manager', true);
        } elseif ($filter === 'google') {
            $query->whereNotNull('copied_to_google_at');
        }

        $reviews = $query->paginate(20)->withQueryString();

        $allQuery = GymReview::where('parent_id', $tenantId);
        $stats = [
            'page_visits' => (int) $setting->page_visits,
            'drafts_generated' => (int) $setting->drafts_generated,
            'total' => (clone $allQuery)->count(),
            'copied_to_google' => (clone $allQuery)->whereNotNull('copied_to_google_at')->count(),
            'avg_rating' => round((float) ((clone $allQuery)->avg('rating') ?? 0), 1),
        ];

        $publicUrl = route('gym.review.public.show', ['slug' => $setting->slug]);
        $qrSvg = $this->renderQrSvg($publicUrl, 190);
        $gymName = $setting->displayGymName();

        $waShareTextEn = "Hi! Hope you enjoyed your workout at {$gymName}. Could you take 30 seconds to share your genuine experience? {$publicUrl}";
        $waShareTextTa = "வணக்கம்! {$gymName} ஜிம்மில் உங்கள் பயிற்சி அனுபவம் எப்படி இருந்தது? 30 வினாடிகளில் உங்கள் கருத்தை பகிரலாம்: {$publicUrl}";
        $waShareUrl = 'https://wa.me/?text=' . urlencode($waShareTextEn);

        $publicStudioLeads = auth()->user()->type === 'super admin'
            ? GymReviewSetting::where('is_public_tool', true)->latest()->limit(50)->get()
            : collect();

        return view('reviews.index', compact(
            'setting',
            'reviews',
            'stats',
            'filter',
            'publicUrl',
            'qrSvg',
            'gymName',
            'waShareUrl',
            'waShareTextEn',
            'waShareTextTa',
            'publicStudioLeads'
        ));
    }

    public function updateSettings(Request $request)
    {
        $this->ensureCanManageReviews();

        $tenantId = (int) parentId();
        $setting = GymReviewSetting::forTenant($tenantId);

        if ($request->filled('google_review_url')) {
            $request->merge([
                'google_review_url' => GymReviewSetting::normalizeGoogleUrl($request->input('google_review_url')),
            ]);
        }

        $validated = $request->validate([
            'slug' => 'required|string|max:100|unique:gym_review_settings,slug,' . $setting->id,
            'gym_location' => 'nullable|string|max:160',
            'seo_keywords' => 'nullable|string|max:300',
            'is_enabled' => 'nullable|boolean',
            'google_place_id' => 'nullable|string|max:160',
            'google_review_url' => 'nullable|url|max:500',
            'headline' => 'required|string|max:200',
            'subheadline' => 'nullable|string|max:300',
            'default_language' => 'nullable|in:en,ta',
            'allow_photo_upload' => 'nullable|boolean',
            'allow_ai_drafts' => 'nullable|boolean',
            'q_label' => 'nullable|array|max:3',
            'q_label.*' => 'nullable|string|max:160',
            'q_type' => 'nullable|array|max:3',
            'q_options' => 'nullable|array|max:3',
        ]);

        $googleUrl = trim((string) ($validated['google_review_url'] ?? '')) ?: null;
        if (! GymReviewSetting::isTrustedGoogleUrl($googleUrl)) {
            return back()->with('error', __('Google Review URL must be an HTTPS Google link (e.g., https://g.page/r/... or https://search.google.com/...).'))->withInput();
        }

        $slug = Str::slug($validated['slug']) ?: $setting->slug;
        if (GymReviewSetting::where('slug', $slug)->where('id', '!=', $setting->id)->exists()) {
            return back()->with('error', __('That review link slug is already taken. Please choose another.'))->withInput();
        }

        $questions = [];
        $labels = $request->input('q_label', []);
        $types = $request->input('q_type', []);
        $options = $request->input('q_options', []);

        foreach ($labels as $idx => $label) {
            $cleanLabel = trim((string) $label);
            if ($cleanLabel === '') {
                continue;
            }
            $type = ($types[$idx] ?? 'text') === 'chips' ? 'chips' : 'text';
            $rawOpts = trim((string) ($options[$idx] ?? ''));
            $optList = $type === 'chips' && $rawOpts !== ''
                ? collect(explode(',', $rawOpts))->map(fn ($o) => trim($o))->filter()->values()->all()
                : [];

            $questions[] = [
                'key' => 'q_' . ($idx + 1),
                'label' => $cleanLabel,
                'type' => $type,
                'options' => $optList,
            ];
        }

        $setting->update([
            'slug' => $slug,
            'gym_location' => trim((string) ($validated['gym_location'] ?? '')) ?: null,
            'seo_keywords' => trim((string) ($validated['seo_keywords'] ?? '')) ?: null,
            'is_enabled' => $request->boolean('is_enabled'),
            'google_place_id' => trim((string) ($validated['google_place_id'] ?? '')) ?: null,
            'google_review_url' => $googleUrl,
            'headline' => trim($validated['headline']),
            'subheadline' => trim((string) ($validated['subheadline'] ?? '')) ?: null,
            'default_language' => $validated['default_language'] ?? 'en',
            'questions' => count($questions) > 0 ? $questions : GymReviewSetting::defaultQuestions(),
            'allow_photo_upload' => $request->boolean('allow_photo_upload'),
            'allow_ai_drafts' => $request->boolean('allow_ai_drafts'),
        ]);

        return redirect()->route('gym.reviews.index')->with('success', __('BENGRID Review Studio settings saved successfully.'));
    }

    public function downloadQrPoster()
    {
        $this->ensureCanManageReviews();

        $tenantId = (int) parentId();
        $setting = GymReviewSetting::forTenant($tenantId);
        $publicUrl = route('gym.review.public.show', ['slug' => $setting->slug]);
        $qrInnerSvg = $this->renderQrSvg($publicUrl, 420);
        $posterSvg = $setting->renderPrintablePosterSvg($publicUrl, $qrInnerSvg);

        return response($posterSvg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="' . $setting->slug . '-review-poster.svg"',
        ]);
    }

    public function updateStatus(Request $request, GymReview $review)
    {
        $this->ensureCanManageReviews();

        if ((int) $review->parent_id !== (int) parentId()) {
            abort(403);
        }

        if ($request->filled('google_review_url')) {
            $request->merge([
                'google_review_url' => GymReviewSetting::normalizeGoogleUrl($request->input('google_review_url')),
            ]);
        }

        $validated = $request->validate([
            'status' => 'required|in:new,reviewed,resolved',
            'owner_notes' => 'nullable|string|max:1000',
        ]);

        $review->update([
            'status' => $validated['status'],
            'owner_notes' => $validated['owner_notes'] ?? $review->owner_notes,
        ]);

        return back()->with('success', __('Feedback status updated.'));
    }

    public function destroy(GymReview $review)
    {
        $this->ensureCanManageReviews();

        if ((int) $review->parent_id !== (int) parentId()) {
            abort(403);
        }

        $this->deletePhotoFile($review->photo_path);
        $review->delete();

        return back()->with('success', __('Review entry deleted.'));
    }

    public function purgeAll()
    {
        $this->ensureCanManageReviews();

        $reviews = GymReview::where('parent_id', (int) parentId())->get();
        foreach ($reviews as $rev) {
            $this->deletePhotoFile($rev->photo_path);
            $rev->delete();
        }

        return back()->with('success', __('All submitted questionnaire data and uploaded photos have been permanently deleted.'));
    }

    protected function deletePhotoFile(?string $photoPath): void
    {
        if (! empty($photoPath)) {
            $full = public_path($photoPath);
            if (is_file($full)) {
                @unlink($full);
            }
        }
    }

    protected function renderQrSvg(string $url, int $size = 240): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 2),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($url);
    }
}
