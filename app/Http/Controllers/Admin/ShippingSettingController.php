<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShippingSettingRequest;
use App\Models\StoreSetting;
use App\Services\PricingService;

class ShippingSettingController extends Controller
{
    public function edit(PricingService $pricing)
    {
        return view('admin.shipping', ['rules' => $pricing->shippingRules()]);
    }

    public function update(ShippingSettingRequest $request)
    {
        StoreSetting::put('shipping_charge', $request->validated('shipping_charge'));
        StoreSetting::put('free_shipping_min_amount', $request->validated('free_shipping_min_amount'));
        StoreSetting::put('free_shipping_enabled', $request->boolean('free_shipping_enabled'));

        return back()->with('success', 'Shipping settings saved.');
    }
}