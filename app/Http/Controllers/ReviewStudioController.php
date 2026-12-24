<?php

namespace App\Http\Controllers;

use App\Models\GymReviewSetting;
use App\Services\ReviewDraftService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReviewStudioController extends Controller
{
    public function index(Request $request)
    {
        return view('reviews.studio', [
            'prefillGym' => trim((string) $request->query('gym', '')),
            'prefillGoogleUrl' => trim((string) ($request->query('google_review_url') ?: $request->query('google_url', ''))),
        ]);
    }

    public function tryDrafts(Request $request, ReviewDraftService $draftService)
    {
        $validated = $request->validate([
            'gym_name' => 'required|string|min:2|max:120',
            'rating' => 'nullable|integer|min:1|max:5',
            'answers' => 'nullable|array',
            'language' => 'nullable|in:en,ta',
            'tone' => 'nullable|in:natural,warm,concise',
        ]);

        $result = $draftService->generateDrafts(
            trim($validated['gym_name']),
            (int) ($validated['rating'] ?? 5),
            $validated['answers'] ?? [],
            null,
            $validated['language'] ?? 'en',
            $validated['tone'] ?? 'natural'
        );

        return response()->json($result);
    }

    public function createPage(Request $request)
    {
        // Simple invisible honeypot check against bots
        if (trim((string) $request->input('website_hp', '')) !== '') {
            return response()->json(['message' => 'Invalid submission.'], 422);
        }

        if ($request->filled('google_review_url')) {
            $request->merge([
                'google_review_url' => GymReviewSetting::normalizeGoogleUrl($request->input('google_review_url')),
            ]);
        }

        $validated = $request->validate([
            'gym_name' => 'required|string|min:2|max:120',
            'gym_location' => 'nullable|string|max:160',
            'seo_keywords' => 'nullable|string|max:300',
            'google_review_url' => 'required|url|max:500',
            'google_place_id' => 'nullable|string|max:160',
            'default_language' => 'nullable|in:en,ta',
            'welcome_message' => 'nullable|string|max:260',
        ]);

        $googleUrl = GymReviewSetting::normalizeGoogleUrl($validated['google_review_url']);
        if (! GymReviewSetting::isTrustedGoogleUrl($googleUrl)) {
            return response()->json([
                'message' => 'Google Review URL must be an HTTPS Google link (e.g., https://g.page/r/..., https://share.google/..., or https://maps.app.goo.gl/...).',
            ], 422);
        }

        $gymName = trim($validated['gym_name']);
        $baseSlug = Str::slug($gymName) ?: 'gym';
        $slug = $baseSlug;
        $i = 1;
        while (GymReviewSetting::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . (++$i);
        }

        $setting = GymReviewSetting::create([
            'parent_id' => null,
            'slug' => $slug,
            'gym_name' => $gymName,
            'gym_location' => trim((string) ($validated['gym_location'] ?? '')) ?: null,
            'seo_keywords' => trim((string) ($validated['seo_keywords'] ?? '')) ?: null,
            'owner_email' => null,
            'owner_phone' => null,
            'is_enabled' => true,
            'google_place_id' => trim((string) ($validated['google_place_id'] ?? '')) ?: null,
            'google_review_url' => $googleUrl,
            'headline' => 'How was your experience at ' . $gymName . '?',
            'subheadline' => trim((string) ($validated['welcome_message'] ?? ''))
                ?: 'Answer a few quick questions to draft your genuine review in under a minute.',
            'questions' => GymReviewSetting::defaultQuestions(),
            'allow_photo_upload' => false,
            'allow_ai_drafts' => true,
            'default_language' => $validated['default_language'] ?? 'en',
            'is_public_tool' => true,
        ]);

        $publicUrl = route('gym.review.public.show', ['slug' => $setting->slug]);
        $qrSvg = $this->renderQrSvg($publicUrl, 180);
        $waText = "Hi! Hope you enjoyed your workout at {$gymName}. Share your quick experience here: {$publicUrl}";

        return response()->json([
            'ok' => true,
            'slug' => $setting->slug,
            'public_url' => $publicUrl,
            'qr_download_url' => route('review.studio.qr', ['slug' => $setting->slug]),
            'whatsapp_url' => 'https://wa.me/?text=' . urlencode($waText),
            'qr_svg' => $qrSvg,
        ]);
    }

    public function downloadPublicQr(string $slug)
    {
        $setting = GymReviewSetting::where('slug', $slug)->where('is_enabled', true)->firstOrFail();
        $publicUrl = route('gym.review.public.show', ['slug' => $setting->slug]);
        $qrInnerSvg = $this->renderQrSvg($publicUrl, 420);
        $posterSvg = $setting->renderPrintablePosterSvg($publicUrl, $qrInnerSvg);

        return response($posterSvg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="' . $setting->slug . '-review-poster.svg"',
        ]);
    }

    protected function renderQrSvg(string $url, int $size = 200): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 2),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($url);
    }
}
