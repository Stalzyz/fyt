<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);

        if (str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Real mygym triggers -> queued mygym automation. No unsupported fake triggers.
        \App\Models\User::observe(\App\Observers\UserObserver::class);
        \App\Models\TraineeDetail::observe(\App\Observers\TraineeDetailObserver::class);
        \App\Models\Attendance::observe(\App\Observers\AttendanceObserver::class);
        \App\Models\Invoice::observe(\App\Observers\InvoiceObserver::class);
        \App\Models\InvoicePayment::observe(\App\Observers\InvoicePaymentObserver::class);
        \App\Models\Contact::observe(\App\Observers\ContactObserver::class);
        \App\Models\Workout::observe(\App\Observers\WorkoutObserver::class);
        \App\Models\NutritionSchedule::observe(\App\Observers\NutritionScheduleObserver::class);
    }
}
