<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureMobileSubscriptionActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user || $user->type === 'super admin') {
            return $next($request);
        }

        if (! $user->hasPackageFeature('enabled_mobile_app')) {
            return response()->json([
                'success' => false,
                'feature_locked' => true,
                'feature' => 'enabled_mobile_app',
                'message' => __('Mobile app access is not included in your current gym package. Please upgrade your plan.'),
            ], 403);
        }

        $access = $user->subscriptionAccessState();
        if ($access['state'] === 'active') {
            return $next($request);
        }

        // Hard Lock (Suspended or >3 days past expiry) -> block ALL API routes except /logout and /me
        if ($access['is_locked']) {
            return response()->json([
                'success' => false,
                'subscription_locked' => true,
                'access_state' => $access['state'],
                'expires_at' => $access['expires_at'],
                'message' => $access['message'],
            ], 402);
        }

        // 3-Day Read-Only Grace Period -> block ALL write operations (POST/PUT/PATCH/DELETE),
        // except harmless notification read-state updates and device-token sync.
        $isWrite = ! in_array(strtoupper($request->method()), ['GET', 'HEAD', 'OPTIONS'], true);
        $path = ltrim($request->path(), '/');
        $graceAllowedWrite = str_ends_with($path, '/device-token')
            || str_contains($path, '/notifications/');

        if ($isWrite && ! $graceAllowedWrite) {
            return response()->json([
                'success' => false,
                'subscription_grace' => true,
                'access_state' => 'grace',
                'grace_days_left' => $access['grace_days_left'],
                'message' => $access['message'],
            ], 402);
        }

        return $next($request);
    }
}
