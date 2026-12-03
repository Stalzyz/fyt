<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // mygym Automation Centre permissions. Super admins/owners pass; spatie permissions can grant others.
        Gate::before(function ($user, $ability) {
            if (! str_starts_with($ability, 'manage ')) return null;
            if (in_array($user->type, ['super admin', 'owner'], true)) return true;
            return null; // fall through to spatie/laravel-permission
        });

        //
    }
}
