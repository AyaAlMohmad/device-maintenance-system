<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(5)->by(
            Str::transliterate(Str::lower($request->string('email')).'|'.$request->ip())
        ));

        View::composer(['layouts.app', 'layouts.sidebar', 'layouts.guest'], function (ViewInstance $view): void {
            $settings = Setting::values();

            $view->with([
                'instituteName' => $settings['institute_name'],
                'contactEmail' => $settings['email'],
                'contactPhone' => $settings['phone'],
            ]);
        });

        View::composer('layouts.app', fn (ViewInstance $view) => $view->with(
            'unreadCount',
            auth()->user()?->unreadNotifications()->count() ?? 0,
        ));
    }
}
