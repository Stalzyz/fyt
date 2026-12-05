<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WhiteLabelController extends Controller
{
    protected function ensureOrgTokens(int $orgId): array
    {
        $rows = DB::table('settings')->where('parent_id', $orgId)->pluck('value', 'name')->toArray();

        if (empty($rows['whitelabel_slug'])) {
            $base = Str::slug($rows['company_name'] ?? $rows['app_name'] ?? ('gym-' . $orgId));
            $slug = ($base ?: 'gym') . '-' . $orgId;
            DB::table('settings')->updateOrInsert(
                ['parent_id' => $orgId, 'name' => 'whitelabel_slug'],
                ['value' => $slug]
            );
            $rows['whitelabel_slug'] = $slug;
        }

        if (empty($rows['crm_webhook_token'])) {
            $token = Str::random(32);
            DB::table('settings')->updateOrInsert(
                ['parent_id' => $orgId, 'name' => 'crm_webhook_token'],
                ['value' => $token]
            );
            $rows['crm_webhook_token'] = $token;
        }

        return $rows;
    }

    public function index()
    {
        if (! in_array(\Auth::user()->type, ['owner', 'super admin'], true)) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $orgId = (int) parentId();
        $cfg = $this->ensureOrgTokens($orgId);

        $slug = $cfg['whitelabel_slug'];
        $token = $cfg['crm_webhook_token'];
        $customDomain = trim((string) ($cfg['whitelabel_domain'] ?? ''));
        $brandName = $cfg['whitelabel_brand_name'] ?? $cfg['company_name'] ?? $cfg['app_name'] ?? 'Bengrid';
        $tagline = $cfg['whitelabel_tagline'] ?? 'Sign in to access your membership, workouts, attendance, and invoices.';
        $hidePoweredBy = ($cfg['whitelabel_hide_powered_by'] ?? 'off') === 'on';

        $portalLoginUrl = route('whitelabel.portal.login', ['slug' => $slug]);
        $embedLoginUrl = $portalLoginUrl . '?embed=1';

        $websiteWebhookUrl = url('/api/crm/webhook/' . $orgId . '/' . $token);
        $metaWebhookUrl = url('/api/crm/webhook/' . $orgId . '/' . $token . '/meta');
        $googleWebhookUrl = url('/api/crm/webhook/' . $orgId . '/' . $token . '/google');

        return view('whitelabel.index', compact(
            'orgId',
            'slug',
            'token',
            'customDomain',
            'brandName',
            'tagline',
            'hidePoweredBy',
            'portalLoginUrl',
            'embedLoginUrl',
            'websiteWebhookUrl',
            'metaWebhookUrl',
            'googleWebhookUrl'
        ));
    }

    public function update(Request $request)
    {
        if (! in_array(\Auth::user()->type, ['owner', 'super admin'], true)) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $orgId = (int) parentId();
        $data = $request->validate([
            'whitelabel_brand_name' => ['required', 'string', 'max:120'],
            'whitelabel_slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/i'],
            'whitelabel_domain' => ['nullable', 'string', 'max:190'],
            'whitelabel_tagline' => ['nullable', 'string', 'max:255'],
        ]);

        $slug = strtolower(trim($data['whitelabel_slug']));
        $slugInUse = DB::table('settings')
            ->where('name', 'whitelabel_slug')
            ->where('value', $slug)
            ->where('parent_id', '!=', $orgId)
            ->exists();

        if ($slugInUse) {
            return redirect()->back()->withInput()->with('error', __('That portal slug is already used by another gym. Please choose another.'));
        }

        $cleanDomain = preg_replace('#^https?://#i', '', trim((string) ($data['whitelabel_domain'] ?? '')));
        $cleanDomain = rtrim($cleanDomain, '/');

        $pairs = [
            'whitelabel_brand_name' => trim($data['whitelabel_brand_name']),
            'whitelabel_slug' => $slug,
            'whitelabel_domain' => $cleanDomain,
            'whitelabel_tagline' => trim((string) ($data['whitelabel_tagline'] ?? '')),
            'whitelabel_hide_powered_by' => $request->has('whitelabel_hide_powered_by') ? 'on' : 'off',
        ];

        foreach ($pairs as $name => $value) {
            DB::table('settings')->updateOrInsert(
                ['parent_id' => $orgId, 'name' => $name],
                ['value' => $value]
            );
        }

        return redirect()->back()->with('success', __('White-label settings saved successfully.'));
    }

    public function regenerateWebhookToken()
    {
        if (! in_array(\Auth::user()->type, ['owner', 'super admin'], true)) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $orgId = (int) parentId();
        DB::table('settings')->updateOrInsert(
            ['parent_id' => $orgId, 'name' => 'crm_webhook_token'],
            ['value' => Str::random(32)]
        );

        return redirect()->back()->with('success', __('CRM webhook secret token regenerated. Update your Meta, Google Ads, or website webhook URLs with the new token.'));
    }

    // Public branded tenant login page (supports ?embed=1 for iframes on WordPress/HTML sites)
    public function portalLogin(Request $request, string $slug)
    {
        $row = DB::table('settings')
            ->where('name', 'whitelabel_slug')
            ->where('value', strtolower(trim($slug)))
            ->first();

        if (!$row) {
            abort(404, __('Gym portal not found.'));
        }

        $orgId = (int) $row->parent_id;
        $rows = DB::table('settings')->where('parent_id', $orgId)->pluck('value', 'name')->toArray();

        $brandName = $rows['whitelabel_brand_name'] ?? $rows['company_name'] ?? $rows['app_name'] ?? 'Bengrid';
        $tagline = $rows['whitelabel_tagline'] ?? 'Sign in to access your membership, workouts, attendance, and invoices.';
        $hidePoweredBy = ($rows['whitelabel_hide_powered_by'] ?? 'off') === 'on';
        $primary = preg_match('/^#[A-Fa-f0-9]{6}$/', (string) ($rows['theme_primary_color'] ?? '')) ? $rows['theme_primary_color'] : '#F7AC2B';
        $bg = preg_match('/^#[A-Fa-f0-9]{6}$/', (string) ($rows['theme_bg_color'] ?? '')) ? $rows['theme_bg_color'] : '#141517';
        $surface = preg_match('/^#[A-Fa-f0-9]{6}$/', (string) ($rows['theme_secondary_color'] ?? '')) ? $rows['theme_secondary_color'] : '#202226';

        $logoUrl = null;
        foreach ([$rows['light_logo'] ?? null, $rows['company_logo'] ?? null] as $file) {
            if (!empty($file) && !in_array(strtolower($file), ['logo.png', 'light_logo.png', 'bengrid-logo.png'], true)) {
                $url = gymMediaUrl('upload/logo', $file);
                if ($url) {
                    $logoUrl = $url;
                    break;
                }
            }
        }
        if (!$logoUrl && is_file(public_path('assets/images/brand/bengrid-logo.png'))) {
            $logoUrl = asset('assets/images/brand/bengrid-logo.png') . '?v=' . (@filemtime(public_path('assets/images/brand/bengrid-logo.png')) ?: 1);
        }

        $isEmbed = $request->boolean('embed');

        $response = response()->view('whitelabel.portal-login', compact(
            'brandName',
            'tagline',
            'hidePoweredBy',
            'primary',
            'bg',
            'surface',
            'logoUrl',
            'isEmbed'
        ));

        if ($isEmbed) {
            $response->headers->remove('X-Frame-Options');
            $response->headers->set('Content-Security-Policy', 'frame-ancestors *');
        }

        return $response;
    }
}
