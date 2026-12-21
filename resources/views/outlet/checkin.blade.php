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
            max-width: 440px;
            background: var(--surface);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 20px;
            padding: 28px 22px;
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.55);
            text-align: center;
        }
        .ico {
            width: 16px;
            height: 16px;
            display: inline-block;
            vertical-align: -3px;
            flex-shrink: 0;
            stroke: currentColor;
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .ico-lg { width: 28px; height: 28px; stroke-width: 2.4; }
        .ico-md { width: 20px; height: 20px; }
        .logo {
            max-height: 50px;
            max-width: 185px;
            margin: 0 auto 16px;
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
            font-size: 1.5rem;
            margin: 0 0 6px;
        }
        .sub {
            color: #9CA3AF;
            font-size: 0.88rem;
            margin: 0 0 20px;
        }
        .field { text-align: left; margin-bottom: 14px; }
        label {
            display: block;
            font-size: 0.84rem;
            color: #D1D5DB;
            margin-bottom: 6px;
            font-weight: 500;
        }
        input[type="text"], input[type="number"], select {
            width: 100%;
            padding: 11px 12px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: var(--bg);
            color: #FFFFFF;
            font-size: 15px;
            outline: none;
        }
        input:focus, select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(247, 172, 43, 0.18);
        }
        .btn {
            width: 100%;
            padding: 14px 18px;
            border: none;
            border-radius: 10px;
            background: var(--primary);
            color: #141517;
            font-size: 0.96rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .alert-err {
            background: rgba(239, 68, 68, 0.14);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #FCA5A5;
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 0.86rem;
            margin-bottom: 16px;
            text-align: left;
        }
        .ok-badge {
            width: 60px;
            height: 60px;
            border-radius: 999px;
            background: rgba(34, 201, 133, 0.16);
            border: 2px solid #22C985;
            color: #22C985;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
        }
        .meta-box {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 14px;
            margin-top: 16px;
            font-size: 0.86rem;
            color: #D1D5DB;
            text-align: left;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 4px 0;
        }
        .meta-row strong { color: #FFFFFF; text-align: right; }
        .share-row {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }
        .btn-share {
            flex: 1;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid rgba(34, 201, 133, 0.45);
            background: rgba(34, 201, 133, 0.15);
            color: #34D399;
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
        }
        .btn-copy {
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.05);
            color: #E5E7EB;
            font-size: 0.82rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
        }
        .streak-card {
            margin-top: 16px;
            border-radius: 16px;
            padding: 16px;
            background: linear-gradient(145deg, rgba(247, 172, 43, 0.14), rgba(34, 201, 133, 0.08));
            border: 1px solid rgba(247, 172, 43, 0.34);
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
            font-size: 1.38rem;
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
        .appreciation-title { font-size: 0.98rem; font-weight: 700; color: #FFFFFF; margin: 0 0 4px; }
        .appreciation-sub { font-size: 0.82rem; color: #D1D5DB; margin: 0 0 12px; line-height: 1.45; }
        .streak-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 12px; }
        .streak-stat {
            background: rgba(20, 21, 23, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            padding: 8px 6px;
            text-align: center;
        }
        .streak-stat-val { font-family: 'Space Grotesk', sans-serif; font-size: 1.02rem; font-weight: 700; color: #FFFFFF; }
        .streak-stat-lbl { font-size: 0.7rem; color: #9CA3AF; margin-top: 2px; }
        .goal-box {
            background: rgba(20, 21, 23, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.09);
            border-radius: 12px;
            padding: 12px;
        }
        .goal-head { display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; margin-bottom: 8px; }
        .goal-head strong { color: var(--primary); }
        .goal-track { width: 100%; height: 8px; border-radius: 999px; background: rgba(255, 255, 255, 0.1); overflow: hidden; margin-bottom: 10px; }
        .goal-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--primary), #22C985); }
        .milestones { display: flex; justify-content: space-between; gap: 6px; }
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
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 3px;
        }
        .ms-chip.done { background: rgba(34, 201, 133, 0.16); color: #34D399; border-color: rgba(34, 201, 133, 0.45); }
        .timer-box {
            margin-top: 16px;
            padding: 16px 14px;
            border-radius: 16px;
            background: rgba(20, 21, 23, 0.78);
            border: 1.5px solid rgba(34, 201, 133, 0.45);
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.4);
            text-align: center;
        }
        .timer-status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            color: #34D399;
            margin-bottom: 8px;
        }
        .timer-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: #22C985;
            box-shadow: 0 0 12px #22C985;
            animation: gmPulse 1.4s infinite ease-in-out;
        }
        @keyframes gmPulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(0.8); }
        }
        .timer-clock {
            font-family: 'Space Grotesk', monospace;
            font-size: 2.3rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            color: #FFFFFF;
            line-height: 1.1;
            margin-bottom: 6px;
        }
        .timer-hint { font-size: 0.78rem; color: #9CA3AF; margin-bottom: 12px; }
        .btn-checkout {
            width: 100%;
            padding: 13px 16px;
            border: none;
            border-radius: 10px;
            background: #EF4444;
            color: #FFFFFF;
            font-size: 0.94rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-checkout:hover { background: #DC2626; }
        .tool-grid { margin-top: 12px; display: flex; flex-direction: column; gap: 10px; text-align: left; }
        .tool-panel {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.09);
            border-radius: 12px;
            padding: 12px;
        }
        .tool-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            font-size: 0.76rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #D1D5DB;
            margin-bottom: 8px;
        }
        .tool-title-left { display: inline-flex; align-items: center; gap: 6px; }
        .pill-row { display: flex; flex-wrap: wrap; gap: 6px; }
        .t-pill {
            flex: 1;
            min-width: 48px;
            padding: 7px 6px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(20, 21, 23, 0.75);
            color: #FFFFFF;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
        }
        .t-pill.active { background: var(--primary); color: #141517; border-color: var(--primary); }
        .stepper-row { display: flex; align-items: center; justify-content: space-between; gap: 6px; }
        .step-btn {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: rgba(20, 21, 23, 0.8);
            color: #FFFFFF;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .step-btn.active { background: var(--primary); color: #141517; border-color: var(--primary); }
        .log-set-btn {
            flex: 1;
            padding: 9px 12px;
            border-radius: 8px;
            border: none;
            background: var(--primary);
            color: #141517;
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .nudge-banner {
            display: none;
            margin-top: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            background: rgba(247, 172, 43, 0.16);
            border: 1px solid rgba(247, 172, 43, 0.5);
            color: #FDE68A;
            font-size: 0.8rem;
            font-weight: 600;
            text-align: center;
        }
        .pr-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 7px;
            border-radius: 999px;
            background: rgba(247, 172, 43, 0.2);
            border: 1px solid rgba(247, 172, 43, 0.55);
            color: var(--primary);
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        .set-history {
            margin-top: 10px;
            max-height: 145px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .set-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 7px 9px;
            border-radius: 8px;
            background: rgba(20, 21, 23, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 0.78rem;
        }
        .set-del {
            border: none;
            background: transparent;
            color: #9CA3AF;
            cursor: pointer;
            padding: 2px 4px;
            display: inline-flex;
            align-items: center;
        }
        .set-del:hover { color: #F87171; }
        .mini-toggle {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.74rem;
            color: #9CA3AF;
            cursor: pointer;
            margin-top: 8px;
        }
        .mini-toggle input { width: 14px; height: 14px; margin: 0; accent-color: var(--primary); }
        .workout-list { display: flex; flex-direction: column; gap: 6px; }
        .workout-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 10px;
            border-radius: 8px;
            background: rgba(20, 21, 23, 0.65);
            border: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 0.82rem;
            cursor: pointer;
        }
        .workout-item input[type="checkbox"] { width: 17px; height: 17px; margin: 0; accent-color: #22C985; flex-shrink: 0; }
        .workout-item.checked { opacity: 0.6; text-decoration: line-through; }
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
            @php
                $st = $result['status'] ?? 'checked_in';
                $isActiveSession = in_array($st, ['checked_in', 'active_session'], true);
                $isClockedOut = in_array($st, ['checked_out', 'completed_today'], true);
                $memberIdentifier = $identifierValue ?? ($checkedInMember->email ?: $checkedInMember->phone_number);
                $assignedNames = collect($result['today_workout'] ?? [])->pluck('name')->filter()->unique()->values()->all();
                $defaultExercises = array_values(array_unique(array_merge($assignedNames, [
                    'Bench Press', 'Incline Dumbbell Press', 'Squats', 'Deadlift', 'Lat Pulldown', 'Shoulder Press', 'Bicep Curls', 'Tricep Pushdown', 'Push-Ups', 'Pull-Ups', 'Plank'
                ])));
            @endphp

            <div class="ok-badge">
                <svg class="ico ico-lg" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <h2 style="margin: 0 0 6px; font-size: 1.24rem;">
                @if ($st === 'checked_out')
                    {{ __('Clocked Out — Great Session!') }}
                @elseif ($st === 'completed_today')
                    {{ __('Today’s Workout Complete') }}
                @elseif ($st === 'active_session')
                    {{ __('Workout Session Active') }}
                @else
                    {{ __('Check-In Confirmed!') }}
                @endif
            </h2>
            <p class="sub" style="margin-bottom: 0;">{{ $result['message'] }}</p>

            {{-- Live Ticking Workout Timer Clock & Upgraded Companion Tools --}}
            @if ($isActiveSession && !empty($result['checked_in_iso']))
                <div class="timer-box" id="liveWorkoutTimerBox"
                    data-start-iso="{{ $result['checked_in_iso'] }}"
                    data-storage-key="bengrid_session_{{ $checkedInMember->id }}_{{ now()->toDateString() }}"
                    data-pr-key="bengrid_pr_{{ $checkedInMember->id }}">
                    <div class="timer-status">
                        <span class="timer-dot"></span>
                        <span>{{ __('Active Gym Session · Not Clocked Out Yet') }}</span>
                    </div>
                    <div class="timer-clock" id="liveWorkoutClock">00:00:00</div>
                    <div class="timer-hint">{{ __('Keep this tab open — tap Clock Out or re-scan the QR when leaving.') }}</div>

                    <div id="clockNudgeBanner" class="nudge-banner"></div>

                    <div class="tool-grid">
                        {{-- 1. Rest Timer + Chime --}}
                        <div class="tool-panel">
                            <div class="tool-title">
                                <span class="tool-title-left">
                                    <svg class="ico" viewBox="0 0 24 24"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2"/><path d="M9 2h6"/></svg>
                                    {{ __('Rest Timer') }}
                                </span>
                                <span id="restCountdownText" style="color:var(--primary);">{{ __('Ready') }}</span>
                            </div>
                            <div class="pill-row">
                                <button type="button" class="t-pill" data-rest="30">30s</button>
                                <button type="button" class="t-pill" data-rest="60">60s</button>
                                <button type="button" class="t-pill" data-rest="90">90s</button>
                                <button type="button" class="t-pill" data-rest="120">2m</button>
                                <button type="button" class="t-pill" data-rest="0">{{ __('Stop') }}</button>
                            </div>
                        </div>

                        {{-- 2. Upgraded Sets, Weight, Volume, PR & Set History --}}
                        <div class="tool-panel">
                            <div class="tool-title">
                                <span class="tool-title-left">
                                    <svg class="ico" viewBox="0 0 24 24"><path d="M6.5 6.5v11"/><path d="M17.5 6.5v11"/><path d="M3 9.5v5"/><path d="M21 9.5v5"/><path d="M6.5 12h11"/></svg>
                                    {{ __('Sets & Reps') }}
                                </span>
                                <span id="setsRepsSummary" style="color:#34D399;">0 {{ __('sets') }} · 0 {{ __('reps') }} · 0 kg</span>
                            </div>

                            {{-- Exercise Selector --}}
                            <div style="margin-bottom:8px;">
                                <select id="exerciseSelect" style="padding:8px 10px;font-size:13px;">
                                    @foreach ($defaultExercises as $exName)
                                        <option value="{{ $exName }}">{{ $exName }}</option>
                                    @endforeach
                                    <option value="__custom__">{{ __('+ Custom Exercise...') }}</option>
                                </select>
                                <input type="text" id="customExerciseInput" placeholder="{{ __('Type exercise name...') }}" style="display:none;margin-top:6px;padding:8px 10px;font-size:13px;">
                            </div>

                            {{-- Set Type Pills --}}
                            <div class="pill-row" style="margin-bottom:8px;">
                                <button type="button" class="t-pill active" data-set-type="Working">{{ __('Working') }}</button>
                                <button type="button" class="t-pill" data-set-type="Warmup">{{ __('Warmup') }}</button>
                                <button type="button" class="t-pill" data-set-type="Drop">{{ __('Drop') }}</button>
                                <button type="button" class="t-pill" data-set-type="Failure">{{ __('Failure') }}</button>
                            </div>

                            {{-- Weight (kg / BW) Row --}}
                            <div class="stepper-row" style="margin-bottom:8px;">
                                <button type="button" class="step-btn" id="weightMinusBtn">&minus;</button>
                                <div style="flex:1;display:flex;align-items:center;gap:6px;">
                                    <input type="number" step="0.5" min="0" max="500" id="weightKgInput" value="20" style="padding:7px 8px;font-size:14px;text-align:center;">
                                    <span style="font-size:0.78rem;color:#9CA3AF;">kg</span>
                                </div>
                                <button type="button" class="step-btn" id="weightPlusBtn">+</button>
                                <button type="button" class="step-btn" id="bwToggleBtn" style="width:auto;padding:0 10px;font-size:0.74rem;">BW</button>
                            </div>

                            {{-- Reps + Log Set Row --}}
                            <div class="stepper-row">
                                <button type="button" class="step-btn" id="repsMinusBtn">&minus;</button>
                                <span style="font-size:0.86rem;font-weight:700;min-width:64px;text-align:center;">
                                    <span id="repsPerSetVal">12</span> {{ __('reps') }}
                                </span>
                                <button type="button" class="step-btn" id="repsPlusBtn">+</button>
                                <button type="button" class="log-set-btn" id="logSetBtn">
                                    <svg class="ico" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                    {{ __('Log Set') }}
                                </button>
                            </div>

                            {{-- Auto-Rest Toggle --}}
                            <label class="mini-toggle">
                                <input type="checkbox" id="autoRestToggle" checked>
                                <span>{{ __('Auto-start 60s rest timer after logging each set') }}</span>
                            </label>

                            {{-- Live Set History with Undo/Delete --}}
                            <div class="set-history" id="setHistoryList"></div>
                        </div>

                        {{-- 3. Session Goal Alarm & Clock-Out Reminder --}}
                        <div class="tool-panel">
                            <div class="tool-title">
                                <span class="tool-title-left">
                                    <svg class="ico" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                                    {{ __('Goal & Clock-Out Alarm') }}
                                </span>
                                <span id="goalStatusText" style="color:#9CA3AF;">{{ __('60m') }}</span>
                            </div>
                            <div class="pill-row">
                                <button type="button" class="t-pill" data-goal="0">{{ __('Off') }}</button>
                                <button type="button" class="t-pill" data-goal="45">45m</button>
                                <button type="button" class="t-pill active" data-goal="60">60m</button>
                                <button type="button" class="t-pill" data-goal="90">90m</button>
                            </div>
                        </div>

                        {{-- 4. Hydration Tracker & 15-min Nudge --}}
                        <div class="tool-panel">
                            <div class="tool-title">
                                <span class="tool-title-left">
                                    <svg class="ico" viewBox="0 0 24 24"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>
                                    {{ __('Hydration') }}
                                </span>
                                <span id="waterSummaryText" style="color:#38BDF8;">0 {{ __('glasses') }} (0 ml)</span>
                            </div>
                            <div class="stepper-row">
                                <button type="button" class="step-btn" id="waterMinusBtn">&minus;</button>
                                <button type="button" class="log-set-btn" id="waterPlusBtn" style="background:#0EA5E9;color:#FFFFFF;">
                                    <svg class="ico" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                    {{ __('1 Glass (250ml)') }}
                                </button>
                            </div>
                        </div>

                        {{-- 5. Today's Coach-Assigned Workout Checklist --}}
                        @if (!empty($result['today_workout']))
                            <div class="tool-panel">
                                <div class="tool-title">
                                    <span class="tool-title-left">
                                        <svg class="ico" viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                        {{ __('Today’s Assigned Workout') }}
                                    </span>
                                    <span id="checklistProgress" style="color:#34D399;">0/{{ count($result['today_workout']) }}</span>
                                </div>
                                <div class="workout-list" id="todayWorkoutList">
                                    @foreach ($result['today_workout'] as $idx => $ex)
                                        <label class="workout-item" data-ex-idx="{{ $idx }}">
                                            <input type="checkbox" data-ex-check="{{ $idx }}">
                                            <span style="flex:1;">
                                                <strong>{{ $ex['name'] }}</strong>
                                                @if ($ex['sets'] !== '' || $ex['reps'] !== '')
                                                    <span style="color:#9CA3AF;"> · {{ $ex['sets'] }}×{{ $ex['reps'] }}</span>
                                                @endif
                                                @if ($ex['weight'] !== '')
                                                    <span style="color:var(--primary);"> ({{ $ex['weight'] }})</span>
                                                @endif
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('outlet.checkin.submit', ['outlet' => $outlet->id, 'sig' => $sig]) }}" id="clockOutForm" style="margin-top:14px;">
                        @csrf
                        <input type="hidden" name="identifier" value="{{ $memberIdentifier }}">
                        <input type="hidden" name="action" value="checkout">
                        <input type="hidden" name="session_summary" id="sessionSummaryInput" value="">
                        <button type="submit" class="btn-checkout">
                            <svg class="ico" viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12" rx="2"/></svg>
                            {{ __('Clock Out Now') }}
                        </button>
                    </form>
                </div>
            @endif

            <div class="meta-box">
                <div class="meta-row"><span>{{ __('Member') }}</span><strong>{{ $checkedInMember->name }}</strong></div>
                <div class="meta-row"><span>{{ __('Outlet') }}</span><strong>{{ $outlet->name }}</strong></div>
                <div class="meta-row"><span>{{ __('Check-In') }}</span><strong>{{ $result['attendance']->checked_in_time }}</strong></div>
                @if (!empty($result['attendance']->checked_out_time))
                    <div class="meta-row"><span>{{ __('Check-Out') }}</span><strong>{{ $result['attendance']->checked_out_time }}</strong></div>
                @endif
                @if (!empty($result['duration_label']))
                    <div class="meta-row"><span>{{ __('Workout Duration') }}</span><strong style="color:#34D399;">{{ $result['duration_label'] }}</strong></div>
                @endif
                @if (!empty($result['session_summary']))
                    <div class="meta-row"><span>{{ __('Session Log') }}</span><strong style="color:var(--primary);">{{ $result['session_summary'] }}</strong></div>
                @endif

                @if ($isClockedOut)
                    @php
                        $shareParts = [
                            'Workout Complete at ' . $brand['name'] . ' (' . $outlet->name . ')',
                            'Duration: ' . ($result['duration_label'] ?? '-'),
                        ];
                        if (!empty($result['session_summary'])) {
                            $shareParts[] = 'Log: ' . $result['session_summary'];
                        }
                        if (!empty($result['streak']['current'])) {
                            $shareParts[] = 'Daily Streak: ' . $result['streak']['current'] . ' Days';
                        }
                        $shareText = implode(' | ', $shareParts);
                    @endphp
                    <div class="share-row">
                        <a href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener" class="btn-share">
                            <svg class="ico" viewBox="0 0 24 24"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                            {{ __('Share on WhatsApp') }}
                        </a>
                        <button type="button" class="btn-copy" onclick="copyWorkoutSummary(@js($shareText), this)">
                            <svg class="ico" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                            <span>{{ __('Copy') }}</span>
                        </button>
                    </div>
                @endif
            </div>

            @if (!empty($result['streak']))
                @php $streak = $result['streak']; @endphp
                <div class="streak-card">
                    <div class="streak-top">
                        <div class="streak-flame">
                            <svg class="ico ico-md" viewBox="0 0 24 24"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>
                            <span>{{ $streak['current'] }} {{ __('Day Streak') }}</span>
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
                                    @if ($streak['current'] >= $ms)
                                        <svg class="ico" style="width:12px;height:12px;" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                                    @endif
                                    <span>{{ $ms }}d</span>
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
                <button type="submit" class="btn">
                    <svg class="ico" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                    {{ __('Mark My Attendance') }}
                </button>
            </form>
        @endif
    </div>
    <script>
        function copyWorkoutSummary(text, btn) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    var span = btn.querySelector('span');
                    if (span) {
                        var old = span.textContent;
                        span.textContent = 'Copied';
                        setTimeout(function () { span.textContent = old; }, 1500);
                    }
                });
            }
        }

        (function () {
            var box = document.getElementById('liveWorkoutTimerBox');
            var clockEl = document.getElementById('liveWorkoutClock');
            if (!box || !clockEl) return;

            var startMs = Date.parse(box.getAttribute('data-start-iso'));
            if (isNaN(startMs)) return;

            var storageKey = box.getAttribute('data-storage-key') || 'bengrid_workout_session';
            var prKey = box.getAttribute('data-pr-key') || 'bengrid_member_prs';

            var state = {
                entries: [],
                repsPerSet: 12,
                weightKg: 20,
                isBw: false,
                setType: 'Working',
                autoRest: true,
                water: 0,
                goalMins: 60,
                goalFired: false,
                lastWaterNudgeMin: 0,
                checked: {}
            };
            var prs = {};

            try {
                var saved = JSON.parse(localStorage.getItem(storageKey) || 'null');
                if (saved && typeof saved === 'object') Object.assign(state, saved);
                if (!Array.isArray(state.entries)) state.entries = [];
                var savedPr = JSON.parse(localStorage.getItem(prKey) || 'null');
                if (savedPr && typeof savedPr === 'object') prs = savedPr;
            } catch (e) {}

            function saveState() {
                try {
                    localStorage.setItem(storageKey, JSON.stringify(state));
                    localStorage.setItem(prKey, JSON.stringify(prs));
                } catch (e) {}
            }

            function playChime() {
                try {
                    var AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;
                    var ctx = new AudioCtx();
                    [880, 1174.66].forEach(function (freq, i) {
                        var osc = ctx.createOscillator();
                        var gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.value = freq;
                        gain.gain.setValueAtTime(0.18, ctx.currentTime + i * 0.16);
                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + i * 0.16 + 0.35);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(ctx.currentTime + i * 0.16);
                        osc.stop(ctx.currentTime + i * 0.16 + 0.36);
                    });
                } catch (e) {}
                if (navigator.vibrate) {
                    try { navigator.vibrate([180, 90, 180]); } catch (e) {}
                }
            }

            var nudgeEl = document.getElementById('clockNudgeBanner');
            function showNudge(msg) {
                if (!nudgeEl) return;
                nudgeEl.textContent = msg;
                nudgeEl.style.display = 'block';
            }

            // 1. Live Session Clock + Goal Alarm + 15-min Hydration Nudge
            function pad(n) { return n < 10 ? '0' + n : String(n); }
            function tick() {
                var diffSec = Math.max(0, Math.floor((Date.now() - startMs) / 1000));
                var h = Math.floor(diffSec / 3600);
                var m = Math.floor((diffSec % 3600) / 60);
                var s = diffSec % 60;
                clockEl.textContent = pad(h) + ':' + pad(m) + ':' + pad(s);

                var totalMins = Math.floor(diffSec / 60);
                if (state.goalMins > 0 && !state.goalFired && totalMins >= state.goalMins) {
                    state.goalFired = true;
                    saveState();
                    playChime();
                    showNudge('Goal reached (' + state.goalMins + 'm). Cool down and remember to Clock Out.');
                } else if (totalMins >= 15 && totalMins % 15 === 0 && totalMins !== state.lastWaterNudgeMin) {
                    state.lastWaterNudgeMin = totalMins;
                    saveState();
                    showNudge('Hydration check (' + totalMins + 'm elapsed) — take a sip of water.');
                }
            }
            tick();
            setInterval(tick, 1000);

            // 2. Rest Timer
            var restInterval = null;
            var restEndMs = 0;
            var restText = document.getElementById('restCountdownText');
            function updateRestUI() {
                if (!restText) return;
                var rem = Math.max(0, Math.ceil((restEndMs - Date.now()) / 1000));
                if (rem <= 0) {
                    clearInterval(restInterval);
                    restInterval = null;
                    restText.textContent = 'Next Set';
                    playChime();
                    showNudge('Rest complete — ready for your next set.');
                    box.querySelectorAll('[data-rest]').forEach(function (b) { b.classList.remove('active'); });
                    return;
                }
                restText.textContent = pad(Math.floor(rem / 60)) + ':' + pad(rem % 60);
            }
            function startRest(secs) {
                clearInterval(restInterval);
                restInterval = null;
                box.querySelectorAll('[data-rest]').forEach(function (b) {
                    var v = parseInt(b.getAttribute('data-rest'), 10) || 0;
                    b.classList.toggle('active', secs > 0 && v === secs);
                });
                if (secs <= 0) {
                    if (restText) restText.textContent = 'Ready';
                    return;
                }
                restEndMs = Date.now() + secs * 1000;
                updateRestUI();
                restInterval = setInterval(updateRestUI, 250);
            }
            box.querySelectorAll('[data-rest]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    startRest(parseInt(btn.getAttribute('data-rest'), 10) || 0);
                });
            });

            // 3. Upgraded Sets, Weight, Volume, PR & History
            var exSelect = document.getElementById('exerciseSelect');
            var customExInput = document.getElementById('customExerciseInput');
            var weightInput = document.getElementById('weightKgInput');
            var bwBtn = document.getElementById('bwToggleBtn');
            var repsValEl = document.getElementById('repsPerSetVal');
            var setsRepsEl = document.getElementById('setsRepsSummary');
            var historyEl = document.getElementById('setHistoryList');
            var autoRestCb = document.getElementById('autoRestToggle');

            if (exSelect && customExInput) {
                exSelect.addEventListener('change', function () {
                    customExInput.style.display = exSelect.value === '__custom__' ? 'block' : 'none';
                    if (exSelect.value === '__custom__') customExInput.focus();
                });
            }

            function currentExerciseName() {
                if (exSelect && exSelect.value === '__custom__') {
                    return (customExInput?.value || '').trim() || 'Custom Exercise';
                }
                return (exSelect?.value || 'Exercise').trim();
            }

            box.querySelectorAll('[data-set-type]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    state.setType = btn.getAttribute('data-set-type') || 'Working';
                    renderSetControls();
                    saveState();
                });
            });

            function renderSetControls() {
                if (repsValEl) repsValEl.textContent = String(state.repsPerSet);
                if (weightInput) {
                    weightInput.value = state.isBw ? '0' : String(state.weightKg);
                    weightInput.disabled = state.isBw;
                }
                if (bwBtn) bwBtn.classList.toggle('active', state.isBw);
                if (autoRestCb) autoRestCb.checked = Boolean(state.autoRest);

                box.querySelectorAll('[data-set-type]').forEach(function (b) {
                    b.classList.toggle('active', b.getAttribute('data-set-type') === state.setType);
                });

                var totalSets = state.entries.length;
                var totalReps = 0;
                var totalVol = 0;
                state.entries.forEach(function (e) {
                    totalReps += e.reps;
                    if (!e.isBw && e.weight > 0) totalVol += Math.round(e.reps * e.weight);
                });

                if (setsRepsEl) {
                    setsRepsEl.textContent = totalSets + ' sets · ' + totalReps + ' reps · ' + totalVol.toLocaleString() + ' kg';
                }

                if (historyEl) {
                    historyEl.innerHTML = '';
                    state.entries.slice().reverse().forEach(function (entry, revIdx) {
                        var realIdx = state.entries.length - 1 - revIdx;
                        var row = document.createElement('div');
                        row.className = 'set-row';

                        var left = document.createElement('div');
                        var wtLabel = entry.isBw ? 'BW' : (entry.weight + 'kg');
                        var prHtml = entry.isPr ? ' <span class="pr-badge">NEW PR</span>' : '';
                        left.innerHTML = '<strong>#' + (realIdx + 1) + ' ' + entry.exercise.replace(/</g, '&lt;') + '</strong>' +
                            '<span style="color:#9CA3AF;"> · ' + entry.type + ' · ' + wtLabel + ' &times; ' + entry.reps + '</span>' + prHtml;

                        var delBtn = document.createElement('button');
                        delBtn.type = 'button';
                        delBtn.className = 'set-del';
                        delBtn.setAttribute('aria-label', 'Remove set');
                        delBtn.innerHTML = '<svg class="ico" style="width:14px;height:14px;" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';
                        delBtn.addEventListener('click', function () {
                            state.entries.splice(realIdx, 1);
                            renderSetControls();
                            saveState();
                        });

                        row.appendChild(left);
                        row.appendChild(delBtn);
                        historyEl.appendChild(row);
                    });
                }
            }

            weightInput?.addEventListener('input', function () {
                var val = parseFloat(weightInput.value);
                if (!isNaN(val) && val >= 0) {
                    state.weightKg = val;
                    saveState();
                }
            });
            document.getElementById('weightMinusBtn')?.addEventListener('click', function () {
                state.isBw = false;
                state.weightKg = Math.max(0, Math.round((state.weightKg - 2.5) * 10) / 10);
                renderSetControls(); saveState();
            });
            document.getElementById('weightPlusBtn')?.addEventListener('click', function () {
                state.isBw = false;
                state.weightKg = Math.min(500, Math.round((state.weightKg + 2.5) * 10) / 10);
                renderSetControls(); saveState();
            });
            bwBtn?.addEventListener('click', function () {
                state.isBw = !state.isBw;
                renderSetControls(); saveState();
            });
            document.getElementById('repsMinusBtn')?.addEventListener('click', function () {
                state.repsPerSet = Math.max(1, state.repsPerSet - 1);
                renderSetControls(); saveState();
            });
            document.getElementById('repsPlusBtn')?.addEventListener('click', function () {
                state.repsPerSet = Math.min(100, state.repsPerSet + 1);
                renderSetControls(); saveState();
            });
            autoRestCb?.addEventListener('change', function () {
                state.autoRest = autoRestCb.checked;
                saveState();
            });

            document.getElementById('logSetBtn')?.addEventListener('click', function () {
                var exName = currentExerciseName();
                var wt = state.isBw ? 0 : (parseFloat(weightInput?.value || state.weightKg) || 0);
                state.weightKg = wt;

                var prKeyName = exName.toLowerCase();
                var prevBest = prs[prKeyName] || 0;
                var isPr = !state.isBw && wt > 0 && prevBest > 0 && wt > prevBest;
                if (!state.isBw && wt > prevBest) {
                    prs[prKeyName] = wt;
                }

                state.entries.push({
                    exercise: exName,
                    type: state.setType,
                    weight: wt,
                    isBw: state.isBw,
                    reps: state.repsPerSet,
                    isPr: isPr
                });

                renderSetControls();
                saveState();

                if (isPr) {
                    playChime();
                    showNudge('New Personal Record on ' + exName + ': ' + wt + ' kg!');
                }
                if (state.autoRest) {
                    startRest(60);
                }
            });

            renderSetControls();

            // 4. Goal Alarm Selector
            var goalStatusEl = document.getElementById('goalStatusText');
            function renderGoal() {
                if (goalStatusEl) goalStatusEl.textContent = state.goalMins > 0 ? (state.goalMins + 'm') : 'Off';
                box.querySelectorAll('[data-goal]').forEach(function (b) {
                    var g = parseInt(b.getAttribute('data-goal'), 10) || 0;
                    b.classList.toggle('active', g === state.goalMins);
                });
            }
            renderGoal();
            box.querySelectorAll('[data-goal]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    state.goalMins = parseInt(btn.getAttribute('data-goal'), 10) || 0;
                    state.goalFired = false;
                    renderGoal(); saveState();
                });
            });

            // 5. Hydration Tracker
            var waterEl = document.getElementById('waterSummaryText');
            function renderWater() {
                if (waterEl) waterEl.textContent = state.water + ' glasses (' + (state.water * 250) + ' ml)';
            }
            renderWater();
            document.getElementById('waterPlusBtn')?.addEventListener('click', function () {
                state.water += 1;
                renderWater(); saveState();
            });
            document.getElementById('waterMinusBtn')?.addEventListener('click', function () {
                state.water = Math.max(0, state.water - 1);
                renderWater(); saveState();
            });

            // 6. Today's Coach Workout Checklist
            var checklistEl = document.getElementById('todayWorkoutList');
            var progressEl = document.getElementById('checklistProgress');
            if (checklistEl) {
                var checks = checklistEl.querySelectorAll('[data-ex-check]');
                function renderChecklist() {
                    var done = 0;
                    checks.forEach(function (cb) {
                        var idx = cb.getAttribute('data-ex-check');
                        var isDone = Boolean(state.checked[idx]);
                        cb.checked = isDone;
                        cb.closest('.workout-item')?.classList.toggle('checked', isDone);
                        if (isDone) done++;
                    });
                    if (progressEl) progressEl.textContent = done + '/' + checks.length;
                }
                checks.forEach(function (cb) {
                    cb.addEventListener('change', function () {
                        state.checked[cb.getAttribute('data-ex-check')] = cb.checked;
                        renderChecklist(); saveState();
                    });
                });
                renderChecklist();
            }

            // Populate rich session summary when clocking out
            document.getElementById('clockOutForm')?.addEventListener('submit', function () {
                var totalSets = state.entries.length;
                var totalReps = 0;
                var totalVol = 0;
                var prCount = 0;
                state.entries.forEach(function (e) {
                    totalReps += e.reps;
                    if (!e.isBw && e.weight > 0) totalVol += Math.round(e.reps * e.weight);
                    if (e.isPr) prCount++;
                });
                var parts = [];
                if (totalSets > 0) {
                    parts.push(totalSets + ' sets / ' + totalReps + ' reps');
                    if (totalVol > 0) parts.push(totalVol.toLocaleString() + ' kg vol');
                    if (prCount > 0) parts.push(prCount + ' PR');
                }
                if (state.water > 0) parts.push((state.water * 250) + 'ml water');
                var summaryInput = document.getElementById('sessionSummaryInput');
                if (summaryInput) summaryInput.value = parts.join(' · ');
                try { localStorage.removeItem(storageKey); } catch (e) {}
            });
        })();
    </script>
</body>
</html>
