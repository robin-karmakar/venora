<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\StoreSetting;
use App\Services\CartService;
use App\Services\PricingService;
use App\Support\Money;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // All store settings, read once per request (one query) and shared by every
        // view and by Money. "scoped" is reset for every request, so it is never stale.
        $this->app->scoped('store.settings', fn() => StoreSetting::allSettings());
    }

    public function boot(): void
    {
        // Share the category list and cart count with the main layout
        View::composer('layouts.app', function ($view) {
            $view->with('navCategories', Category::orderBy('id')->get())
                ->with('cartCount', app(CartService::class)->count());
        });

        // Texts that depend on admin settings. Child views (home, product page) need their own
        // composer, because the layout's composer does not pass data down to them.
        View::composer(['layouts.app', 'home', 'products.show'], function ($view) {
            $pricing = app(PricingService::class);
            $rules = $pricing->shippingRules();
            $top = $pricing->topDiscount();

            $view->with('freeShippingMin', $rules['free_enabled'] ? Money::bdt($rules['free_min']) : null)
                ->with('maxDiscount', $top?->percent)
                ->with('topDiscountName', $top && $top->show_name_on_cards ? $top->name : null);
        });

        // Store information (name, contact, social links, return days, currency) for every page
        View::composer(
            ['layouts.*', 'home', 'products.*', 'cart.*', 'auth.*', 'admin.*'],
            fn($view) => $view->with('store', app('store.settings'))
        );
    }
}