<?php

namespace App\Providers;

use App\Models\ContactMessage;
use App\Models\Order;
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
        View::composer('layouts.admin', function ($view): void {
            $view->with([
                'adminUnread' => ContactMessage::query()->where('status', 'new')->count(),
                'adminPending' => Order::query()->where('status', 'Pending')->count(),
            ]);
        });
    }
}
