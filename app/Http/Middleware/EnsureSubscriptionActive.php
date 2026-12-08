<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureSubscriptionActive
{
    /**
     * Routes always allowed even when a gym is in grace or hard-locked state.
     */
    protected function isAlwaysAllowed(Request $request): bool
    {
        $path = ltrim($request->path(), '/');

        foreach ([
            'logout',
            'login',
            'register',
            'password',
            'subscriptions',
            'subscription',
            'payment',
            'bank-transfer',
            'stripe',
            'paypal',
            'flutterwave',
            'paystack',
            'razorpay',
            'coupon',
            'page/',
        ] as $prefix) {
            if ($path === rtrim($prefix, '/') || str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if (! $user || $user->type === 'super admin') {
            return $next($request);
        }

        if ($this->isAlwaysAllowed($request)) {
            return $next($request);
        }

        $access = $user->subscriptionAccessState();
        if ($access['state'] === 'active') {
            return $next($request);
        }

        // Hard Lock (Suspended or >3 days past expiry)
        if ($access['is_locked']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'subscription_locked' => true,
                    'access_state' => $access['state'],
                    'message' => $access['message'],
                ], 402);
            }

            if ($user->type === 'owner' && ! $access['is_suspended']) {
                return redirect()->route('subscriptions.index')->with('error', $access['message']);
            }

            return redirect()->route('subscription.locked');
        }

        // 3-Day Read-Only Grace Period: block ALL writes + create/edit/payment forms
        $isWriteMethod = ! in_array(strtoupper($request->method()), ['GET', 'HEAD', 'OPTIONS'], true);
        $path = '/' . ltrim($request->path(), '/');
        $isCreateOrEditView = str_ends_with($path, '/create')
            || str_ends_with($path, '/edit')
            || str_contains($path, '/payment/create');

        if ($isWriteMethod || $isCreateOrEditView) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'subscription_grace' => true,
                    'access_state' => 'grace',
                    'message' => $access['message'],
                ], 402);
            }

            $target = $user->type === 'owner' ? route('subscriptions.index') : url()->previous();

            return redirect($target)->with('error', $access['message']);
        }

        return $next($request);
    }
}
