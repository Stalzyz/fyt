<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnforceRoleWorkspace
{
    /**
     * Strictly isolate Member (trainee) and Coach (trainer) web workspaces
     * so neither role can access admin/owner URLs even if legacy role
     * permissions were overly broad in the database.
     */
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if (! $user) {
            return $next($request);
        }

        $role = $user->type;
        if (! in_array($role, ['trainee', 'trainer'], true)) {
            return $next($request);
        }

        $path = strtolower(ltrim($request->path(), '/'));

        if ($role === 'trainee') {
            $blockedForMember = [
                'app/qr-attendance',
                'contact',
                'trainers',
                'trainees',
                'expense',
                'types',
                'outlets',
                'users',
                'roles',
                'role',
                'setting',
                'settings',
                'whitelabel',
                'automation',
                'onboarding',
                'subscriptions',
                'subscription',
                'coupons',
                'membership',
                'product',
                'locker',
                'event',
                'logged/history',
                'today-attendance',
                'bulk-attendance',
                'superadmin',
            ];

            foreach ($blockedForMember as $prefix) {
                if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                    if ($request->expectsJson()) {
                        return response()->json(['success' => false, 'message' => __('Access restricted to gym staff.')], 403);
                    }

                    return redirect()->route('dashboard')->with('error', __('Access restricted to gym staff.'));
                }
            }
        }

        if ($role === 'trainer') {
            $blockedForCoach = [
                'contact',
                'trainers',
                'invoices',
                'expense',
                'types',
                'outlets',
                'users',
                'roles',
                'role',
                'setting',
                'settings',
                'whitelabel',
                'automation',
                'onboarding',
                'subscriptions',
                'subscription',
                'coupons',
                'membership',
                'product',
                'locker',
                'event',
                'logged/history',
                'superadmin',
            ];

            foreach ($blockedForCoach as $prefix) {
                if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                    if ($request->expectsJson()) {
                        return response()->json(['success' => false, 'message' => __('Access restricted to gym administrators.')], 403);
                    }

                    return redirect()->route('dashboard')->with('error', __('Access restricted to gym administrators.'));
                }
            }
        }

        return $next($request);
    }
}
