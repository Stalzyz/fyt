<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $outlet->name }} &mdash; {{ __('Member Check-In') }}</title>
    <link rel="icon" href="{{ gymFaviconUrl() }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: {{ $brand['bg'] }};
            --surface: {{ $brand['surface'] }};
            --primary: {{ $brand['primary'] }};
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100svh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: radial-gradient(circle at 50% 0%, rgba(247, 172, 43, 0.14), transparent 55%), var(--bg);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: var(--surface);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 20px;
            padding: 32px 24px;
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.55);
            text-align: center;
        }
        .logo {
            max-height: 52px;
            max-width: 190px;
            margin: 0 auto 18px;
            display: block;
            object-fit: contain;
        }
        .eyebrow {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--primary);
            margin-bottom: 6px;
        }
        h1 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.55rem;
            margin: 0 0 6px;
        }
        .sub {
            color: #9CA3AF;
            font-size: 0.9rem;
            margin: 0 0 22px;
        }
        .field {
            text-align: left;
            margin-bottom: 14px;
        }
        label {
            display: block;
            font-size: 0.84rem;
            color: #D1D5DB;
            margin-bottom: 6px;
            font-weight: 500;
        }
        input {
            width: 100%;
            padding: 13px 14px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: var(--bg);
            color: #FFFFFF;
            font-size: 16px;
            outline: none;
        }
        input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(247, 172, 43, 0.2);
        }
        .btn {
            width: 100%;
            padding: 14px 18px;
            border: none;
            border-radius: 10px;
            background: var(--primary);
            color: #141517;
            font-size: 0.98rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: 6px;
        }
        .alert-err {
            background: rgba(239, 68, 68, 0.14);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #FCA5A5;
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 0.88rem;
            margin-bottom: 16px;
            text-align: left;
        }
        .ok-badge {
            width: 64px;
            height: 64px;
            border-radius: 999px;
            background: rgba(34, 201, 133, 0.16);
            border: 2px solid #22C985;
            color: #22C985;
            display: grid;
            place-items: center;
            margin: 0 auto 16px;
            font-size: 28px;
        }
        .meta-box {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 14px;
            margin-top: 16px;
            font-size: 0.88rem;
            color: #D1D5DB;
            text-align: left;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
        }
        .meta-row strong { color: #FFFFFF; }
    </style>
</head>
<body>
    <div class="card">
        @if (!empty($brand['logoUrl']))
            <img src="{{ $brand['logoUrl'] }}" alt="{{ $brand['name'] }}" class="logo">
        @endif

        <div class="eyebrow">{{ $brand['name'] }} &middot; {{ __('Attendance Check-In') }}</div>
        <h1>{{ $outlet->name }}</h1>
        <p class="sub">{{ now()->format('l, d M Y') }}</p>

        @if ($paused)
            <div class="alert-err">
                {{ __('QR check-in is currently paused for this outlet. Please contact the front desk.') }}
            </div>
        @elseif ($result && $checkedInMember)
            <div class="ok-badge">&#10003;</div>
            <h2 style="margin: 0 0 6px; font-size: 1.25rem;">
                {{ $result['already'] ? __('Already Checked In Today') : __('Check-In Confirmed!') }}
            </h2>
            <p class="sub" style="margin-bottom: 0;">{{ $result['message'] }}</p>

            <div class="meta-box">
                <div class="meta-row"><span>{{ __('Member') }}</span><strong>{{ $checkedInMember->name }}</strong></div>
                <div class="meta-row"><span>{{ __('Outlet') }}</span><strong>{{ $outlet->name }}</strong></div>
                <div class="meta-row"><span>{{ __('Time') }}</span><strong>{{ $result['attendance']->checked_in_time }}</strong></div>
            </div>
        @else
            @if (session('error'))
                <div class="alert-err">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert-err">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('outlet.checkin.submit', ['outlet' => $outlet->id, 'sig' => $sig]) }}">
                @csrf
                <div class="field">
                    <label for="identifier">{{ __('Registered Email or Phone Number') }}</label>
                    <input type="text" id="identifier" name="identifier" value="{{ old('identifier') }}"
                        placeholder="e.g. member@email.com or 9843199556" required autofocus>
                </div>
                <button type="submit" class="btn">{{ __('Mark My Attendance') }}</button>
            </form>
        @endif
    </div>
</body>
</html>
