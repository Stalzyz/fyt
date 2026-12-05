<!DOCTYPE html>
@php
    $settings = settings();
    $appName = !empty($settings['app_name']) ? $settings['app_name'] : (env('APP_NAME') ?: 'Bengrid');
@endphp
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="author" content="{{ $appName }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $appName }} — @yield('tab-title', __('Sign In'))</title>

    <meta name="title" content="{{ $settings['meta_seo_title'] ?? $appName }}">
    <meta name="keywords" content="{{ $settings['meta_seo_keyword'] ?? '' }}">
    <meta name="description" content="{{ $settings['meta_seo_description'] ?? '' }}">

    @php
        $faviconUrl = gymFaviconUrl();
        $authLogoUrl = gymLogoUrl(true);
    @endphp
    <link rel="icon" href="{{ $faviconUrl }}" />
    <link rel="shortcut icon" href="{{ $faviconUrl }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" id="main-font-link" />
    <link rel="stylesheet" href="{{ asset('assets/fonts/tabler-icons.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}" id="main-style-link" />
    <link href="{{ asset('assets/css/gymit-tokens.css') }}?v={{ @filemtime(public_path('assets/css/gymit-tokens.css')) }}" rel="stylesheet">
    <link href="{{ asset('assets/css/gymit-system.css') }}?v={{ @filemtime(public_path('assets/css/gymit-system.css')) }}" rel="stylesheet">
    @include('admin.theme_vars')
</head>

<body class="gymit-auth" data-pc-theme="dark">
    <main class="gm-auth-shell">
        <div class="gm-auth-container">
            <div class="gm-auth-brand">
                <a href="{{ route('home') }}" class="gm-brand-lockup text-decoration-none" aria-label="{{ $appName }}">
                    @if ($authLogoUrl)
                        <img src="{{ $authLogoUrl }}" alt="{{ $appName }}" class="gm-brand-logo-img" />
                    @else
                        <span class="gm-brand-lockup__mark" aria-hidden="true">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 12h4l2.5-6 3 12 2.5-6H20"/>
                            </svg>
                        </span>
                        <span class="gm-brand-lockup__name">{{ strtoupper($appName) }}</span>
                        <span class="gm-brand-lockup__badge">OS</span>
                    @endif
                </a>
            </div>

            @yield('content')

            <p class="text-center text-muted small mt-4 mb-0">
                &copy; {{ date('Y') }} {{ $appName }} &middot; A product of <a href="https://www.grekam.in" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none fw-semibold">Grekam</a>
            </p>
        </div>
    </main>

    <script src="{{ asset('js/jquery.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/bootstrap.min.js') }}"></script>
    <script>
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-gm-toggle-pw]');
            if (!btn) return;
            const input = document.getElementById(btn.getAttribute('data-gm-toggle-pw'));
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isHidden ? 'ti ti-eye-off' : 'ti ti-eye';
            }
            btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
        });

        document.addEventListener('submit', function (e) {
            const submitBtn = e.target.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.disabled = true;
                submitBtn.dataset.originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' + (submitBtn.dataset.loadingText || 'Please wait...');
            }
        });
    </script>
    @stack('script-page')
</body>

</html>
