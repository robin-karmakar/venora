<?php

namespace App\Providers;

use App\Models\Category;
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
        // Share the category list with the main layout (used in the menu and footer)
        View::composer('layouts.app', function ($view) {
            $view->with('navCategories', Category::orderBy('id')->get());
        });
    }
}