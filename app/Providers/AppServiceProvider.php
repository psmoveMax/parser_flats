<?php

namespace App\Providers;

use App\Support\Health;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('admin.layout', function ($view) {
            $view->with('health', app(Health::class)->get());
        });
    }
}
