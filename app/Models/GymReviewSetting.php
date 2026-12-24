<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class GymReviewSetting extends Model
{
    protected $fillable = [
        'parent_id',
        'slug',
        'gym_name',
        'gym_location',
        'seo_keywords',
        'owner_email',
        'owner_phone',
        'is_enabled',
        'google_place_id',
        'google_review_url',
        'headline',
        'subheadline',
        'questions',
        'allow_photo_upload',
        'allow_ai_drafts',
        'default_language',
        'page_visits',
        'drafts_generated',
        'is_public_tool',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'questions' => 'array',
        'allow_photo_upload' => 'boolean',
        'allow_ai_drafts' => 'boolean',
        'page_visits' => 'integer',
        'drafts_generated' => 'integer',
        'is_public_tool' => 'boolean',
    ];

    public static function defaultQuestions(): array
    {
        return [
            [
                'key' => 'program',
                'label' => 'Which program or service did you use?',
                'type' => 'chips',
                'options' => [
                    'Strength & Conditioning',
                    'Personal Training',
                    'Group Classes',
                    'Fat Loss & Cardio',
                    'General Gym Floor',
                ],
            ],
            [
                'key' => 'highlight',
                'label' => 'What did you like most about our gym?',
                'type' => 'chips',
                'options' => [
                    'Supportive Coaches',
                    'Clean Equipment',
                    'Great Vibe & Music',
                    'Easy QR / Biometric Entry',
                    'Value for Money',
                ],
            ],
            [
                'key' => 'shoutout',
                'label' => 'Any coach or staff member you want to appreciate?',
                'type' => 'text',
                'options' => [],
            ],
        ];
    }

    public static function forTenant(int $parentId): self
    {
        $existing = self::where('parent_id', $parentId)->first();
        if ($existing) {
            return $existing;
        }

        $owner = User::find($parentId);
        $orgSettings = settingsById($parentId);
        $baseName = $orgSettings['company_name']
            ?? $orgSettings['app_name']
            ?? $owner?->name
            ?? ('gym-' . $parentId);

        $baseSlug = Str::slug($baseName) ?: ('gym-' . $parentId);
        $slug = $baseSlug;
        $suffix = 1;
        while (self::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . (++$suffix);
        }

        return self::create([
            'parent_id' => $parentId,
            'slug' => $slug,
            'is_enabled' => true,
            'headline' => 'How was your experience at ' . $baseName . '?',
            'subheadline' => 'Your feedback takes 30 seconds and helps our gym serve you better.',
            'questions' => self::defaultQuestions(),
            'allow_photo_upload' => true,
            'allow_ai_drafts' => true,
        ]);
    }

    public function resolvedGoogleReviewUrl(): ?string
    {
        if (! empty($this->google_review_url)) {
            return trim($this->google_review_url);
        }

        if (! empty($this->google_place_id)) {
            return 'https://search.google.com/local/writereview?placeid=' . urlencode(trim($this->google_place_id));
        }

        return null;
    }

    public function activeQuestions(): array
    {
        $qs = $this->questions;
        if (! is_array($qs) || count($qs) === 0) {
            return self::defaultQuestions();
        }

        return $qs;
    }

    public function displayGymName(): string
    {
        if (! empty($this->gym_name)) {
            return $this->gym_name;
        }

        if ($this->parent_id) {
            $orgSettings = settingsById((int) $this->parent_id);
            $owner = User::find($this->parent_id);
            return $orgSettings['company_name'] ?? $orgSettings['app_name'] ?? $owner?->name ?? 'Our Gym';
        }

        return 'Our Gym';
    }

    public function displayGymLocation(): ?string
    {
        if (! empty($this->gym_location)) {
            return trim($this->gym_location);
        }

        if ($this->parent_id) {
            $outlet = Outlet::where('organization_id', $this->parent_id)->where('is_active', true)->first()
                ?? Outlet::where('organization_id', $this->parent_id)->first();
            if ($outlet) {
                $parts = array_filter([
                    trim((string) $outlet->address),
                    trim((string) $outlet->city),
                ]);
                if (count($parts) > 0) {
                    return implode(', ', $parts);
                }
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    public function parsedSeoKeywords(): array
    {
        if (empty($this->seo_keywords)) {
            return [];
        }

        return collect(explode(',', $this->seo_keywords))
            ->map(fn ($k) => trim($k))
            ->filter()
            ->unique()
            ->take(6)
            ->values()
            ->all();
    }

    public static function normalizeGoogleUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        if (! preg_match('#^https?://#i', $trimmed)) {
            $trimmed = 'https://' . ltrim($trimmed, '/');
        } elseif (str_starts_with(strtolower($trimmed), 'http://')) {
            $trimmed = 'https://' . substr($trimmed, 7);
        }

        return $trimmed;
    }

    public static function isTrustedGoogleUrl(?string $url): bool
    {
        if ($url === null || trim($url) === '') {
            return true;
        }

        $normalized = self::normalizeGoogleUrl($url);
        $parsed = parse_url((string) $normalized);
        if (! is_array($parsed)) {
            return false;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));

        if ($scheme !== 'https' || $host === '') {
            return false;
        }

        $allowedHosts = [
            'g.page',
            'share.google',
            'google.com',
            'www.google.com',
            'search.google.com',
            'maps.google.com',
            'maps.app.goo.gl',
            'goo.gl',
        ];

        if (in_array($host, $allowedHosts, true)) {
            return true;
        }

        return str_ends_with($host, '.google.com')
            || str_ends_with($host, '.google.co.in')
            || str_ends_with($host, '.g.page');
    }

    public function renderPrintablePosterSvg(string $publicUrl, string $qrInnerSvg): string
    {
        $rawName = $this->displayGymName();
        $nameLen = mb_strlen($rawName);
        $titleSize = $nameLen > 34 ? 24 : ($nameLen > 24 ? 30 : 38);
        $gymName = htmlspecialchars(mb_strimwidth($rawName, 0, 48, '...'), ENT_QUOTES, 'UTF-8');
        $displayUrl = htmlspecialchars(mb_strimwidth((string) preg_replace('#^https?://#', '', $publicUrl), 0, 48, '...'), ENT_QUOTES, 'UTF-8');

        // Strip XML header from inner QR SVG so it nests cleanly
        $cleanQr = preg_replace('/<\?xml[^>]*\?>\s*/', '', $qrInnerSvg);
        $cleanQr = preg_replace('/<svg[^>]*>/', '<g transform="translate(150, 260) scale(1.0)">', $cleanQr, 1);
        $cleanQr = preg_replace('/<\/svg>\s*$/', '</g>', $cleanQr, 1);

        return <<<SVG
<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" width="720" height="1020" viewBox="0 0 720 1020">
  <rect width="720" height="1020" rx="36" fill="#141517"/>
  <rect x="24" y="24" width="672" height="972" rx="28" fill="#1b1d22" stroke="#F7AC2B" stroke-opacity="0.45" stroke-width="2"/>
  <text x="360" y="102" text-anchor="middle" fill="#F7AC2B" font-family="Inter, Arial, sans-serif" font-size="18" font-weight="700" letter-spacing="3">SHARE YOUR EXPERIENCE</text>
  <text x="360" y="158" text-anchor="middle" fill="#FFFFFF" font-family="Inter, Arial, sans-serif" font-size="{$titleSize}" font-weight="800">{$gymName}</text>
  <text x="360" y="202" text-anchor="middle" fill="#9AA0AA" font-family="Inter, Arial, sans-serif" font-size="20">Scan with your phone camera to review us on Google</text>
  <rect x="120" y="232" width="480" height="480" rx="28" fill="#FFFFFF"/>
  {$cleanQr}
  <text x="360" y="772" text-anchor="middle" fill="#FFFFFF" font-family="Inter, Arial, sans-serif" font-size="21" font-weight="700">Takes Less Than 30 Seconds</text>
  <text x="360" y="808" text-anchor="middle" fill="#9AA0AA" font-family="Inter, Arial, sans-serif" font-size="16">Answer 3 quick questions · Edit in your own words · Post on Google</text>
  <rect x="90" y="844" width="540" height="52" rx="14" fill="#252830" stroke="rgba(255,255,255,0.12)" stroke-width="1"/>
  <text x="360" y="876" text-anchor="middle" fill="#F7AC2B" font-family="Inter, Arial, sans-serif" font-size="16" font-weight="600">{$displayUrl}</text>
  <text x="360" y="950" text-anchor="middle" fill="#7D8390" font-family="Inter, Arial, sans-serif" font-size="15">Powered by BENGRID Review Studio · bengrid.grekam.in</text>
</svg>
SVG;
    }
}
