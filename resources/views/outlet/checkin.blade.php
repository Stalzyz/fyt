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
        .streak-card {
            margin-top: 18px;
            border-radius: 16px;
            padding: 18px 16px;
            background: linear-gradient(145deg, rgba(247, 172, 43, 0.16), rgba(34, 201, 133, 0.08));
            border: 1px solid rgba(247, 172, 43, 0.35);
            text-align: left;
        }
        .streak-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }
        .streak-flame {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.45rem;
            font-weight: 700;
            color: var(--primary);
        }
        .streak-pill {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            padding: 5px 10px;
            border-radius: 999px;
            background: rgba(34, 201, 133, 0.18);
            border: 1px solid rgba(34, 201, 133, 0.45);
            color: #34D399;
        }
        .appreciation-title {
            font-size: 1rem;
            font-weight: 700;
            color: #FFFFFF;
            margin: 0 0 4px;
        }
        .appreciation-sub {
            font-size: 0.84rem;
            color: #D1D5DB;
            margin: 0 0 14px;
            line-height: 1.45;
        }
        .streak-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 14px;
        }
        .streak-stat {
            background: rgba(20, 21, 23, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            padding: 8px 6px;
            text-align: center;
        }
        .streak-stat-val {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.05rem;
            font-weight: 700;
            color: #FFFFFF;
        }
        .streak-stat-lbl {
            font-size: 0.7rem;
            color: #9CA3AF;
            margin-top: 2px;
        }
        .goal-box {
            background: rgba(20, 21, 23, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.09);
            border-radius: 12px;
            padding: 12px;
        }
        .goal-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.8rem;
            margin-bottom: 8px;
        }
        .goal-head strong { color: var(--primary); }
        .goal-track {
            width: 100%;
            height: 8px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.1);
            overflow: hidden;
            margin-bottom: 10px;
        }
        .goal-fill {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, var(--primary), #22C985);
        }
        .milestones {
            display: flex;
            justify-content: space-between;
            gap: 6px;
        }
        .ms-chip {
            flex: 1;
            text-align: center;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 5px 4px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.05);
            color: #9CA3AF;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .ms-chip.done {
            background: rgba(34, 201, 133, 0.16);
            color: #34D399;
            border-color: rgba(34, 201, 133, 0.45);
        }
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

            @if (!empty($result['streak']))
                @php $streak = $result['streak']; @endphp
                <div class="streak-card">
                    <div class="streak-top">
                        <div class="streak-flame">
                            <span>&#128293;</span>
                            <span>{{ $streak['current'] }} {{ $streak['current'] === 1 ? __('Day Streak') : __('Day Streak') }}</span>
                        </div>
                        <span class="streak-pill">{{ $streak['appreciation_badge'] }}</span>
                    </div>

                    <div class="appreciation-title">{{ $streak['appreciation_title'] }}</div>
                    <p class="appreciation-sub">{{ $streak['appreciation_subtitle'] }}</p>

                    <div class="streak-stats">
                        <div class="streak-stat">
                            <div class="streak-stat-val">{{ $streak['current'] }}d</div>
                            <div class="streak-stat-lbl">{{ __('Current') }}</div>
                        </div>
                        <div class="streak-stat">
                            <div class="streak-stat-val">{{ $streak['longest'] }}d</div>
                            <div class="streak-stat-lbl">{{ __('Best Streak') }}</div>
                        </div>
                        <div class="streak-stat">
                            <div class="streak-stat-val">{{ $streak['month_checkins'] }}</div>
                            <div class="streak-stat-lbl">{{ __('This Month') }}</div>
                        </div>
                    </div>

                    <div class="goal-box">
                        <div class="goal-head">
                            <span>{{ __('Next Goal') }}: <strong>{{ $streak['next_goal'] }}-{{ __('Day Streak') }}</strong></span>
                            <span style="color:#9CA3AF;">{{ $streak['days_remaining'] }} {{ $streak['days_remaining'] === 1 ? __('day left') : __('days left') }}</span>
                        </div>
                        <div class="goal-track">
                            <div class="goal-fill" style="width: {{ $streak['progress_pct'] }}%;"></div>
                        </div>
                        <div class="milestones">
                            @foreach ($streak['milestones'] as $ms)
                                <div class="ms-chip {{ $streak['current'] >= $ms ? 'done' : '' }}">
                                    {{ $streak['current'] >= $ms ? '✓ ' : '' }}{{ $ms }}d
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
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
