<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\PricingService;
use App\Support\LocalTime;
use Carbon\Carbon;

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
            'monthly' => $this->monthlyRevenue(),
        ]);
    }
    /**
     * Revenue for each of the last 12 months (cancelled orders excluded).
     * Months follow the display timezone (Dhaka), the database stays in UTC.
     *
     * @return array<int, array{label:string, total:float, percent:int}>
     */
    private function monthlyRevenue(): array
    {
        $zone = LocalTime::zone();
        $firstMonth = Carbon::now($zone)->startOfMonth()->subMonths(11);

        $totals = [];
        for ($i = 0; $i < 12; $i++) {
            $totals[$firstMonth->copy()->addMonths($i)->format('Y-m')] = 0.0;
        }

        // Start of the first month, converted to UTC for the query
        $from = $firstMonth->copy()->setTimezone('UTC');

        Order::where('status', '!=', 'cancelled')
            ->where('created_at', '>=', $from)
            ->get(['created_at', 'total'])
            ->each(function (Order $order) use (&$totals, $zone) {
                $key = Carbon::parse($order->created_at, 'UTC')->setTimezone($zone)->format('Y-m');

                if (isset($totals[$key])) {
                    $totals[$key] += (float) $order->total;
                }
            });

        $max = max($totals) ?: 0.0;

        $months = [];
        foreach ($totals as $key => $total) {
            $months[] = [
                'label' => Carbon::createFromFormat('Y-m-d', $key . '-01', $zone)->format('M'),
                'year' => substr($key, 0, 4),
                'total' => $total,
                'percent' => $max > 0 ? (int) round($total / $max * 100) : 0,
            ];
        }

        return $months;
    }    
}
