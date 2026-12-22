<?php

namespace App\Http\Middleware;

use App\Models\Subscription;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsurePackageFeature
{
    public function handle(Request $request, Closure $next, string $featureKey)
    {
        $user = Auth::user();
        if (! $user || $user->type === 'super admin') {
            return $next($request);
        }

        if (! $user->hasPackageFeature($featureKey)) {
            $catalog = Subscription::featureCatalog();
            $label = $catalog[$featureKey]['label'] ?? ucwords(str_replace(['enabled_', '_'], ['', ' '], $featureKey));
            $message = __(':feature is not included in your current package. Upgrade your plan to unlock it.', ['feature' => $label]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'ok' => false,
                    'error' => 'feature_not_included',
                    'feature' => $featureKey,
                    'message' => $message,
                ], 403);
            }

            if ($user->type === 'owner' && \Route::has('subscriptions.index')) {
                return redirect()->route('subscriptions.index')->with('error', $message);
            }

            return redirect()->route('dashboard')->with('error', $message);
        }

        return $next($request);
    }
}
