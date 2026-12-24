<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\PricingService;

class DashboardController extends Controller
{
    /** Same limit as the "Low stock" filter on the Products page. */
    public const LOW_STOCK = 5;

    public function index(PricingService $pricing)
    {
        return view('admin.dashboard', [
            'stats' => [
                'products' => Product::count(),
                'orders' => Order::count(),
                'customers' => User::where('role', 'customer')->count(),
                'pending' => Order::where('status', 'pending')->count(),
                // Cancelled orders are not revenue
                'revenue' => (float) Order::where('status', '!=', 'cancelled')->sum('total'),
                'delivered_revenue' => (float) Order::where('status', 'delivered')->sum('total'),
            ],
            'recentOrders' => Order::withCount('items')->latest()->take(5)->get(),
            'lowStock' => Product::where('is_active', true)
                ->where('stock', '<=', self::LOW_STOCK)
                ->orderBy('stock')->orderBy('name')
                ->take(5)->get(['id', 'name', 'slug', 'stock']),
            'lowStockCount' => Product::where('is_active', true)->where('stock', '<=', self::LOW_STOCK)->count(),
            'runningDiscounts' => Discount::currentlyActive()->count(),
            'shipping' => $pricing->shippingRules(),
        ]);
    }
}