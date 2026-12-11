<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Services\PricingService;

class DashboardController extends Controller
{
    /** Simple start page. The full dashboard (sales, orders...) comes in Phase 4. */
    public function index(PricingService $pricing)
    {
        return view('admin.dashboard', [
            'runningDiscounts' => Discount::currentlyActive()->count(),
            'shipping' => $pricing->shippingRules(),
        ]);
    }
}