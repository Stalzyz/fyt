<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $brandName }} &mdash; {{ __('Sign In') }}</title>
    <link rel="icon" href="{{ gymFaviconUrl() }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --wl-bg: {{ $bg }};
            --wl-surface: {{ $surface }};
            --wl-primary: {{ $primary }};
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: {{ $isEmbed ? 'auto' : '100svh' }};
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: {{ $isEmbed ? 'transparent' : 'radial-gradient(circle at 20% 0%, rgba(247, 172, 43, 0.12), transparent 50%), var(--wl-bg)' }};
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: {{ $isEmbed ? '8px' : '24px 16px' }};
        }
        .wl-wrap {
            width: 100%;
            max-width: 420px;
        }
        .wl-brand {
            text-align: center;
            margin-bottom: 20px;
        }
        .wl-brand img {
            max-height: 54px;
            max-width: 210px;
            margin: 0 auto;
            display: block;
            object-fit: contain;
        }
        .wl-card {
            background: var(--wl-surface);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 18px;
            padding: 28px 24px;
            box-shadow: 0 22px 60px rgba(0, 0, 0, 0.45);
        }
        h1 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.4rem;
            margin: 0 0 6px;
        }
        .wl-sub {
            font-size: 0.88rem;
            color: #9CA3AF;
            margin: 0 0 20px;
            line-height: 1.5;
        }
        .wl-field {
            margin-bottom: 14px;
        }
        label {
            display: block;
            font-size: 0.83rem;
            font-weight: 500;
            color: #D1D5DB;
            margin-bottom: 6px;
        }
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: var(--wl-bg);
            color: #FFFFFF;
            font-size: 16px;
            outline: none;
        }
        input:focus {
            border-color: var(--wl-primary);
            box-shadow: 0 0 0 3px rgba(247, 172, 43, 0.2);
        }
        .wl-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
            font-size: 0.83rem;
        }
        .wl-row a {
            color: var(--wl-primary);
            text-decoration: none;
            font-weight: 500;
        }
        .wl-btn {
            width: 100%;
            padding: 13px 18px;
            border: none;
            border-radius: 10px;
            background: var(--wl-primary);
            color: #141517;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
        }
        .wl-err {
            background: rgba(239, 68, 68, 0.14);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #FCA5A5;
            padding: 10px 12px;
            border-radius: 9px;
            font-size: 0.85rem;
            margin-bottom: 14px;
        }
        .wl-foot {
            text-align: center;
            margin-top: 16px;
            font-size: 0.78rem;
            color: #6B7280;
        }
        .wl-foot a { color: var(--wl-primary); text-decoration: none; }
    </style>
</head>
<body>
    <div class="wl-wrap">
        <div class="wl-brand">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}">
            @else
                <h2 style="margin:0; font-family:'Space Grotesk',sans-serif;">{{ $brandName }}</h2>
            @endif
        </div>

        <div class="wl-card">
            <h1>{{ $brandName }}</h1>
            <p class="wl-sub">{{ $tagline }}</p>

            @if (session('error'))
                <div class="wl-err">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="wl-err">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}" target="_top">
                @csrf
                <div class="wl-field">
                    <label for="email">{{ __('Email Address') }}</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="you@email.com" autocomplete="email" required>
                </div>
                <div class="wl-field">
                    <label for="password">{{ __('Password') }}</label>
                    <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
                </div>
                <div class="wl-row">
                    <label style="display:inline-flex;align-items:center;gap:6px;margin:0;cursor:pointer;">
                        <input type="checkbox" name="remember"> {{ __('Remember me') }}
                    </label>
                    <a href="{{ route('password.request') }}" target="_top">{{ __('Forgot password?') }}</a>
                </div>
                <button type="submit" class="wl-btn">{{ __('Sign In to Portal') }}</button>
            </form>
        </div>

        @if (!$hidePoweredBy)
            <div class="wl-foot">
                &copy; {{ date('Y') }} {{ $brandName }} &middot; Powered by <a href="https://www.grekam.in" target="_blank" rel="noopener noreferrer">Grekam</a>
            </div>
        @endif
    </div>
</body>
</html>
