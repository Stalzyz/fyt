<?php

namespace App\Http\Middleware;

use App\Models\Subscription;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsurePackageFeature
{
    /**
     * Central route-name prefix -> subscription feature flag map.
     * Enforces all 18 package feature controls automatically across web routes.
     */
    private const ROUTE_FEATURE_MAP = [
        'biometric.' => 'enabled_biometric',
        'whitelabel.' => 'enabled_whitelabel',
        'automation.' => 'enabled_automation',
        'communication.whatsapp.' => 'enabled_whatsapp',
        'contact.' => 'enabled_crm_leads',
        'classes.' => 'enabled_classes',
        'workouts.' => 'enabled_training_studio',
        'today.workout' => 'enabled_training_studio',
        'nutrition-schedule.' => 'enabled_training_studio',
        'health-update.' => 'enabled_training_studio',
        'activity.' => 'enabled_training_studio',
        'locker.' => 'enabled_facility_retail',
        'assign.locker' => 'enabled_facility_retail',
        'event.' => 'enabled_facility_retail',
        'calendar.events' => 'enabled_facility_retail',
        'product.' => 'enabled_facility_retail',
        'product-booking.' => 'enabled_facility_retail',
        'expense.' => 'enabled_expenses',
        'note.' => 'enabled_push_notifications',
        'role.' => 'enabled_custom_roles',
        'logged.history' => 'enabled_logged_history',
        'outlets.qr.' => 'enabled_qr_checkin',
        'trainees.import' => 'enabled_data_export',
    ];

    public function handle(Request $request, Closure $next, ?string $featureKey = null)
    {
        $user = Auth::user();
        if (! $user || $user->type === 'super admin') {
            return $next($request);
        }

        $resolvedKey = $featureKey ?: $this->resolveFeatureForRoute($request);
        if (! $resolvedKey) {
            return $next($request);
        }

        if (! $user->hasPackageFeature($resolvedKey)) {
            $catalog = Subscription::featureCatalog();
            $label = $catalog[$resolvedKey]['label'] ?? ucwords(str_replace(['enabled_', '_'], ['', ' '], $resolvedKey));
            $message = __(':feature is not included in your current package. Upgrade your plan to unlock it.', ['feature' => $label]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'ok' => false,
                    'error' => 'feature_not_included',
                    'feature' => $resolvedKey,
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

    private function resolveFeatureForRoute(Request $request): ?string
    {
        $routeName = (string) ($request->route()?->getName() ?? '');
        if ($routeName === '') {
            return null;
        }

        foreach (self::ROUTE_FEATURE_MAP as $prefix => $featureKey) {
            if ($routeName === $prefix || str_starts_with($routeName, $prefix)) {
                return $featureKey;
            }
        }

        return null;
    }
}
