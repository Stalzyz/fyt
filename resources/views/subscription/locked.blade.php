<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Workspace Paused — Bengrid</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            background: #141517;
            color: #F8F9FA;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            width: 100%;
            max-width: 440px;
            background: #1E2024;
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 18px;
            padding: 32px 26px;
            text-align: center;
        }
        .badge {
            display: inline-block;
            background: rgba(239,90,90,0.14);
            color: #EF5A5A;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            padding: 6px 12px;
            border-radius: 999px;
            margin-bottom: 16px;
        }
        h1 { font-size: 22px; margin: 0 0 10px; }
        p { color: #A1A7B3; font-size: 14.5px; line-height: 1.6; margin: 0 0 24px; }
        .btn {
            display: inline-block;
            width: 100%;
            box-sizing: border-box;
            background: #F7AC2B;
            color: #141517;
            font-weight: 700;
            font-size: 14.5px;
            padding: 13px 18px;
            border-radius: 12px;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .btn-ghost {
            margin-top: 10px;
            background: transparent;
            color: #A1A7B3;
            border: 1px solid rgba(255,255,255,0.12);
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="badge">{{ ($access['is_suspended'] ?? false) ? 'Workspace Suspended' : 'Subscription Expired' }}</div>
        <h1>Workspace Temporarily Paused</h1>
        <p>{{ $access['message'] ?? 'Your gym subscription has expired. Please ask your gym administrator to renew the plan to resume access.' }}</p>

        @if(auth()->check() && auth()->user()->type === 'owner' && !($access['is_suspended'] ?? false))
            <a href="{{ route('subscriptions.index') }}" class="btn">Renew Subscription</a>
        @endif

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-ghost">Sign Out</button>
        </form>
    </div>
</body>
</html>
