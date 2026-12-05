@extends('layouts.app')
@section('page-title', __('White-Label, Website Login & CRM Webhooks'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Overview') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('White-Label & Integrations') }}</li>
@endsection

@php
    $htmlIframeSnippet = '<iframe src="' . $embedLoginUrl . '" title="' . e($brandName) . ' Member Portal Login" style="width:100%;max-width:440px;height:520px;border:0;border-radius:18px;overflow:hidden;display:block;margin:0 auto;" loading="lazy"></iframe>';

    $htmlButtonSnippet = '<a href="' . $portalLoginUrl . '" target="_blank" rel="noopener noreferrer" style="display:inline-block;padding:12px 24px;background:#F7AC2B;color:#141517;font-family:Inter,sans-serif;font-weight:700;border-radius:10px;text-decoration:none;">' . e($brandName) . ' Member Login</a>';

    $wpShortcodeSnippet = <<<PHP
// Add this to your WordPress theme's functions.php (or Code Snippets plugin)
// Then place [gym_portal_login] on any WordPress page or post.
add_shortcode('gym_portal_login', function () {
    return '<iframe src="{$embedLoginUrl}" title="{$brandName} Login" style="width:100%;max-width:440px;height:520px;border:0;border-radius:18px;display:block;margin:0 auto;" loading="lazy"></iframe>';
});
PHP;

    $websiteFormSnippet = <<<HTML
<form id="gymEnquiryForm" style="max-width:420px;display:grid;gap:12px;font-family:Inter,sans-serif;">
  <input type="text" name="name" placeholder="Your Full Name" required style="padding:11px;border-radius:8px;border:1px solid #444;">
  <input type="tel" name="phone" placeholder="Phone / WhatsApp Number" required style="padding:11px;border-radius:8px;border:1px solid #444;">
  <input type="email" name="email" placeholder="Email Address" style="padding:11px;border-radius:8px;border:1px solid #444;">
  <textarea name="message" rows="3" placeholder="Fitness goals or enquiry..." style="padding:11px;border-radius:8px;border:1px solid #444;"></textarea>
  <button type="submit" style="padding:12px;border:0;border-radius:8px;background:#F7AC2B;color:#141517;font-weight:700;cursor:pointer;">Submit Enquiry</button>
  <p id="gymEnquiryStatus" style="margin:0;font-size:13px;"></p>
</form>
<script>
document.getElementById('gymEnquiryForm').addEventListener('submit', async function (e) {
  e.preventDefault();
  const status = document.getElementById('gymEnquiryStatus');
  const data = Object.fromEntries(new FormData(e.target).entries());
  data.source = 'Website Form';
  status.textContent = 'Sending...';
  try {
    const res = await fetch('{$websiteWebhookUrl}', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(data)
    });
    const out = await res.json();
    if (!res.ok || !out.success) throw new Error(out.message || 'Submission failed');
    status.textContent = 'Thank you! Our team will contact you shortly.';
    e.target.reset();
  } catch (err) {
    status.textContent = err.message;
  }
});
</script>
HTML;
@endphp

@section('content')
<ul class="nav nav-pills mb-4 gap-2" id="wlMainTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="tab-whitelabel-btn" data-bs-toggle="pill" data-bs-target="#tab-whitelabel" type="button" role="tab">
            <i class="ti ti-world me-1"></i>{{ __('White-Label Domain & Login Embed') }}
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-crm-btn" data-bs-toggle="pill" data-bs-target="#tab-crm" type="button" role="tab">
            <i class="ti ti-plug me-1"></i>{{ __('CRM Webhooks (Meta, Google Ads & Website)') }}
        </button>
    </li>
</ul>

<div class="tab-content">
    {{-- =====================================================================
         TAB 1: WHITE-LABEL SETTINGS & WEBSITE LOGIN CODEBASE
         ===================================================================== --}}
    <div class="tab-pane fade show active" id="tab-whitelabel" role="tabpanel">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card mb-0">
                    <div class="card-header">
                        <h5 class="mb-0">{{ __('White-Label Domain & Portal Branding') }}</h5>
                        <p class="text-muted small mb-0">{{ __('Run your member & staff login under your own gym brand and domain.') }}</p>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('whitelabel.update') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">{{ __('Public Brand Name') }} <span class="text-danger">*</span></label>
                                <input type="text" name="whitelabel_brand_name" class="form-control" value="{{ old('whitelabel_brand_name', $brandName) }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('Portal Slug') }} <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text small">{{ url('/portal') }}/</span>
                                    <input type="text" name="whitelabel_slug" class="form-control" value="{{ old('whitelabel_slug', $slug) }}" required pattern="[A-Za-z0-9-]+">
                                    <span class="input-group-text small">/login</span>
                                </div>
                                <div class="form-text text-muted">{{ __('Letters, numbers, and hyphens only.') }}</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('Custom Domain (Optional)') }}</label>
                                <input type="text" name="whitelabel_domain" class="form-control" value="{{ old('whitelabel_domain', $customDomain) }}" placeholder="e.g. portal.yourgym.com">
                                <div class="form-text text-muted">{{ __('Point a CNAME record to') }} <code>bengrid.grekam.in</code></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('Login Welcome Tagline') }}</label>
                                <input type="text" name="whitelabel_tagline" class="form-control" value="{{ old('whitelabel_tagline', $tagline) }}">
                            </div>
                            <div class="form-check form-switch mb-4">
                                <input class="form-check-input" type="checkbox" id="hidePoweredBy" name="whitelabel_hide_powered_by" {{ $hidePoweredBy ? 'checked' : '' }}>
                                <label class="form-check-label" for="hidePoweredBy">{{ __('Hide "Powered by" footer on branded login portal') }}</label>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">{{ __('Save White-Label Settings') }}</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="mb-0">{{ __('Your Branded Login Portal URL') }}</h5>
                            <p class="text-muted small mb-0">{{ __('Share this link or connect it directly to your website navigation.') }}</p>
                        </div>
                        <a href="{{ $portalLoginUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                            <i class="ti ti-external-link me-1"></i>{{ __('Preview Portal') }}
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" id="wlPortalUrl" value="{{ $portalLoginUrl }}" readonly>
                            <button type="button" class="btn btn-primary gm-copy-btn" data-copy-target="wlPortalUrl">{{ __('Copy URL') }}</button>
                        </div>

                        <div class="p-3 rounded border" style="border-color: var(--gm-border) !important; background: rgba(247,172,43,0.06);">
                            <div class="fw-semibold text-white mb-2"><i class="ti ti-server me-1 text-primary"></i>{{ __('Connect Your Own Domain (DNS Setup)') }}</div>
                            <ol class="small text-muted mb-0 ps-3">
                                <li class="mb-1">{{ __('Log in to your domain registrar (GoDaddy, Cloudflare, Namecheap, Hostinger, etc.).') }}</li>
                                <li class="mb-1">{{ __('Add a') }} <code>CNAME</code> {{ __('record: Host / Name =') }} <code>portal</code> {{ __('(or your chosen subdomain), Target / Points to =') }} <code>bengrid.grekam.in</code>.</li>
                                <li class="mb-1">{{ __('Enter') }} <code>{{ $customDomain ?: 'portal.yourgym.com' }}</code> {{ __('in the Custom Domain box on the left and save.') }}</li>
                                <li>{{ __('Email') }} <a href="mailto:admin@grekam.in" class="text-primary">admin@grekam.in</a> {{ __('once DNS propagates so SSL is enabled for your custom hostname.') }}</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <div class="card mb-0">
                    <div class="card-header">
                        <h5 class="mb-0">{{ __('Website Login Embed Codebase') }}</h5>
                        <p class="text-muted small mb-0">{{ __('Copy and paste into Custom HTML websites, WordPress, Webflow, Wix, or any CMS.') }}</p>
                    </div>
                    <div class="card-body">
                        <ul class="nav nav-tabs mb-3" role="tablist">
                            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#code-html-iframe" type="button">{{ __('HTML Embed (iFrame)') }}</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#code-html-btn" type="button">{{ __('Login Button') }}</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#code-wp" type="button">{{ __('WordPress Shortcode') }}</button></li>
                        </ul>

                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="code-html-iframe">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small text-muted">{{ __('Paste directly inside any HTML page or WordPress "Custom HTML" block:') }}</span>
                                    <button type="button" class="btn btn-sm btn-outline-light gm-copy-btn" data-copy-target="codeIframeText">{{ __('Copy Code') }}</button>
                                </div>
                                <textarea id="codeIframeText" class="form-control" rows="4" readonly style="font-family:'JetBrains Mono',monospace;font-size:12px;">{{ $htmlIframeSnippet }}</textarea>
                            </div>

                            <div class="tab-pane fade" id="code-html-btn">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small text-muted">{{ __('Drop into your website header or footer:') }}</span>
                                    <button type="button" class="btn btn-sm btn-outline-light gm-copy-btn" data-copy-target="codeBtnText">{{ __('Copy Code') }}</button>
                                </div>
                                <textarea id="codeBtnText" class="form-control" rows="4" readonly style="font-family:'JetBrains Mono',monospace;font-size:12px;">{{ $htmlButtonSnippet }}</textarea>
                            </div>

                            <div class="tab-pane fade" id="code-wp">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small text-muted">{{ __('Add to WordPress functions.php, then use') }} <code>[gym_portal_login]</code>:</span>
                                    <button type="button" class="btn btn-sm btn-outline-light gm-copy-btn" data-copy-target="codeWpText">{{ __('Copy Code') }}</button>
                                </div>
                                <textarea id="codeWpText" class="form-control" rows="6" readonly style="font-family:'JetBrains Mono',monospace;font-size:12px;">{{ $wpShortcodeSnippet }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         TAB 2: CRM INCOMING WEBHOOKS (META, GOOGLE ADS, CUSTOM WEBSITE)
         ===================================================================== --}}
    <div class="tab-pane fade" id="tab-crm" role="tabpanel">
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="mb-0">{{ __('CRM Incoming Webhook Credentials') }}</h5>
                    <p class="text-muted small mb-0">{{ __('Every lead received through these webhooks is automatically added to your Enquiries & Leads CRM.') }}</p>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-primary" id="gmTestWebhookBtn">
                        <i class="ti ti-bolt me-1"></i>{{ __('Send Test Lead') }}
                    </button>
                    <form method="POST" action="{{ route('whitelabel.webhook.regenerate') }}" onsubmit="return confirm('Regenerate webhook secret token? Existing integrations will need the new URL.');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Regenerate Token') }}</button>
                    </form>
                </div>
            </div>
            <div class="card-body">
                <div id="gmWebhookTestResult" class="alert d-none py-2 small mb-3"></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small text-muted">{{ __('Verify Token / Google Key (Secret)') }}</label>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="wlWebhookSecret" value="{{ $token }}" readonly style="font-family:'JetBrains Mono',monospace;">
                            <button type="button" class="btn btn-outline-secondary gm-copy-btn" data-copy-target="wlWebhookSecret">{{ __('Copy') }}</button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small text-muted">{{ __('Custom Website / Zapier / Make Webhook URL (POST)') }}</label>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="wlWebsiteWebhook" value="{{ $websiteWebhookUrl }}" readonly style="font-family:'JetBrains Mono',monospace;">
                            <button type="button" class="btn btn-outline-secondary gm-copy-btn" data-copy-target="wlWebsiteWebhook">{{ __('Copy') }}</button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small text-muted">{{ __('Meta (Facebook / Instagram) Lead Ads Webhook URL') }}</label>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="wlMetaWebhook" value="{{ $metaWebhookUrl }}" readonly style="font-family:'JetBrains Mono',monospace;">
                            <button type="button" class="btn btn-outline-secondary gm-copy-btn" data-copy-target="wlMetaWebhook">{{ __('Copy') }}</button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small text-muted">{{ __('Google Ads Lead Form Webhook URL') }}</label>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="wlGoogleWebhook" value="{{ $googleWebhookUrl }}" readonly style="font-family:'JetBrains Mono',monospace;">
                            <button type="button" class="btn btn-outline-secondary gm-copy-btn" data-copy-target="wlGoogleWebhook">{{ __('Copy') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            {{-- Guide 1: Meta Lead Ads --}}
            <div class="col-lg-6">
                <div class="card h-100 mb-0">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="ti ti-brand-facebook me-2 text-primary"></i>{{ __('1. Meta (Facebook & Instagram) Lead Ads Setup') }}</h5>
                    </div>
                    <div class="card-body">
                        <ol class="small text-muted ps-3 mb-0" style="line-height: 1.75;">
                            <li class="mb-2"><strong class="text-white">{{ __('Direct Meta App Webhook:') }}</strong> {{ __('Open Meta for Developers → select your App → Webhooks → Page → Subscribe to') }} <code>leadgen</code>.</li>
                            <li class="mb-2">{{ __('Paste your') }} <strong class="text-white">{{ __('Meta Lead Ads Webhook URL') }}</strong> {{ __('above as the Callback URL.') }}</li>
                            <li class="mb-2">{{ __('Paste your') }} <strong class="text-white">{{ __('Verify Token') }}</strong> {{ __('above into the Verify Token field and click') }} <strong>{{ __('Verify and Save') }}</strong>.</li>
                            <li class="mb-2"><strong class="text-white">{{ __('Or via Zapier / Make / Pabbly (Fastest — 2 mins):') }}</strong> {{ __('Create a Zap with Trigger') }} <em>Facebook Lead Ads → New Lead</em> {{ __('and Action') }} <em>Webhooks → POST</em> {{ __('to your Meta Webhook URL.') }}</li>
                            <li>{{ __('Map fields:') }} <code>name</code>, <code>email</code>, <code>phone</code>, <code>message</code>. {{ __('New leads appear instantly under') }} <a href="{{ route('contact.index') }}" class="text-primary">{{ __('Enquiries & Leads') }}</a> {{ __('tagged as') }} <code>Meta Lead Ads</code>.</li>
                        </ol>
                    </div>
                </div>
            </div>

            {{-- Guide 2: Google Ads Lead Forms --}}
            <div class="col-lg-6">
                <div class="card h-100 mb-0">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="ti ti-brand-google me-2 text-primary"></i>{{ __('2. Google Ads Lead Form Extension Setup') }}</h5>
                    </div>
                    <div class="card-body">
                        <ol class="small text-muted ps-3 mb-0" style="line-height: 1.75;">
                            <li class="mb-2">{{ __('Sign in to') }} <strong class="text-white">{{ __('Google Ads') }}</strong> → {{ __('Campaigns → Assets → Lead Forms → Edit your Lead Form.') }}</li>
                            <li class="mb-2">{{ __('Scroll down to') }} <strong class="text-white">{{ __('Lead delivery option → Webhook integration') }}</strong>.</li>
                            <li class="mb-2">{{ __('Paste your') }} <strong class="text-white">{{ __('Google Ads Lead Form Webhook URL') }}</strong> {{ __('into the') }} <strong>{{ __('Webhook URL') }}</strong> {{ __('field.') }}</li>
                            <li class="mb-2">{{ __('Paste your') }} <strong class="text-white">{{ __('Verify Token / Google Key') }}</strong> {{ __('into the') }} <strong>{{ __('Key') }}</strong> {{ __('field.') }}</li>
                            <li>{{ __('Click') }} <strong class="text-white">{{ __('Send test data') }}</strong> {{ __('in Google Ads, then check') }} <a href="{{ route('contact.index') }}" class="text-primary">{{ __('Enquiries & Leads') }}</a> — {{ __('your test lead will appear tagged as') }} <code>Google Ads</code>.</li>
                        </ol>
                    </div>
                </div>
            </div>

            {{-- Guide 3: Custom Website Enquiry Form --}}
            <div class="col-12">
                <div class="card mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="mb-0"><i class="ti ti-code me-2 text-primary"></i>{{ __('3. Custom Website / WordPress Enquiry Form') }}</h5>
                            <p class="text-muted small mb-0">{{ __('Paste this ready-made HTML form into any website, WordPress Custom HTML block, or Elementor HTML widget.') }}</p>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-light gm-copy-btn" data-copy-target="wlWebsiteFormCode">{{ __('Copy Form Code') }}</button>
                    </div>
                    <div class="card-body">
                        <ol class="small text-muted ps-3 mb-3">
                            <li>{{ __('Copy the complete HTML + JS snippet below (already pre-wired to your gym\'s secure webhook URL).') }}</li>
                            <li>{{ __('Paste it into your website\'s Contact / Enquiry page or a WordPress Custom HTML block and publish.') }}</li>
                            <li>{{ __('Every visitor submission creates a new lead directly inside your') }} <a href="{{ route('contact.index') }}" class="text-primary">{{ __('Enquiries & Leads CRM') }}</a>.</li>
                        </ol>
                        <textarea id="wlWebsiteFormCode" class="form-control" rows="12" readonly style="font-family:'JetBrains Mono',monospace;font-size:12px;">{{ $websiteFormSnippet }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script-page')
<script>
(function () {
    document.querySelectorAll('.gm-copy-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.getAttribute('data-copy-target'));
            if (!target) return;
            navigator.clipboard.writeText(target.value).then(() => {
                const orig = btn.textContent;
                btn.textContent = 'Copied!';
                setTimeout(() => { btn.textContent = orig; }, 1800);
            });
        });
    });

    const testBtn = document.getElementById('gmTestWebhookBtn');
    const resultBox = document.getElementById('gmWebhookTestResult');
    if (testBtn) {
        testBtn.addEventListener('click', async () => {
            testBtn.disabled = true;
            resultBox.classList.add('d-none');
            try {
                const url = document.getElementById('wlWebsiteWebhook').value;
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        name: 'Webhook Test Lead',
                        email: 'testlead@example.com',
                        phone: '+91 98431 99556',
                        source: 'Webhook Test',
                        message: 'Live connectivity test from White-Label & CRM Webhooks.'
                    })
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Test failed');
                resultBox.className = 'alert alert-success py-2 small mb-3';
                resultBox.textContent = 'Success! Test lead #' + data.enquiry_id + ' was created in your Enquiries & Leads CRM.';
            } catch (err) {
                resultBox.className = 'alert alert-danger py-2 small mb-3';
                resultBox.textContent = err.message || 'Webhook test failed.';
            } finally {
                testBtn.disabled = false;
            }
        });
    }
})();
</script>
@endpush
