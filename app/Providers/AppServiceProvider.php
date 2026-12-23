<?php

namespace App\Providers;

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
        // Unread count for the NGO inbox badge in the sidebar and top bar.
        \Illuminate\Support\Facades\View::composer('layouts.app', function ($view) {
            $user = $view->getData()['authUser'] ?? null;
            if ($user instanceof \App\Models\User && $user->hasRole(\App\Models\User::ROLE_NGO_STAFF)) {
                try {
                    $view->with('staffUnread', \App\Models\StaffNotification::where('userID', $user->userID)->where('isRead', false)->count());
                } catch (\Throwable $e) {
                    $view->with('staffUnread', 0);
                }
            }
        });
    }
}
