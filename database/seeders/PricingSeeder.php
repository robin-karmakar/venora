<?php

namespace Database\Seeders;

use App\Models\StoreSetting;
use Illuminate\Database\Seeder;

class PricingSeeder extends Seeder
{
    /** Creates the default shipping settings only. No discounts are created. */
    public function run(): void
    {
        foreach (StoreSetting::DEFAULTS as $key => $value) {
            // firstOrCreate: an existing value (maybe edited by the admin) is never overwritten
            StoreSetting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}