<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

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
        Paginator::useBootstrapFive();

        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Auth\Events\Login::class,
            function (\Illuminate\Auth\Events\Login $event) {
                try {
                    \App\Models\LoginLog::create([
                        'user_id' => $event->user->id,
                        'name' => $event->user->name,
                        'email' => $event->user->email,
                        'role' => $event->user->role,
                        'ip_address' => request()->ip(),
                        'user_agent' => request()->userAgent(),
                        'login_at' => now(),
                    ]);
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Gagal mencatat log login: ' . $e->getMessage());
                }
            }
        );
    }
}
