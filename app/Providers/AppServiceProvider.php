<?php

namespace App\Providers;

use App\Support\ToolRegistry;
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
        View::composer('layouts.app', function ($view): void {
            $view->with('navGroups', ToolRegistry::grouped());
            $view->with('allTools', ToolRegistry::all());
        });
    }
}
