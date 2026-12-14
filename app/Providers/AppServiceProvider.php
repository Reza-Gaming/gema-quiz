<?php

namespace App\Providers;

use App\Models\SiteSetting;
use App\Models\Semester;
use App\Models\SystemNotification;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Tampilkan nama hari dan bulan dalam bahasa Indonesia.
        Carbon::setLocale('id');
        CarbonImmutable::setLocale('id');

        View::composer(['layouts.app', 'auth.login'], function ($view) {
            $role = auth()->user()?->role;
            $academicSemester = Semester::current();
            $userId = auth()->id();
            $unreadNotifications = $userId
                ? SystemNotification::query()->where('user_id', $userId)->whereNull('read_at')->count()
                : 0;

            $view->with([
                'supportContactUrl' => SiteSetting::supportContactUrl(),
                'supportContactCardVisible' => SiteSetting::supportContactCardVisibleForRole($role),
                'academicSemester' => $academicSemester,
                'academicYear' => $academicSemester?->academicYear?->name ?? 'Belum diatur',
                'unreadNotifications' => $unreadNotifications,
            ]);
        });
    }
}
