<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSettingRequest;
use App\Models\StoreSetting;

class StoreSettingController extends Controller
{
    /** The setting keys this page is allowed to edit (shipping has its own page). */
    private const EDITABLE = [
        'store_name',
        'store_tagline',
        'store_phone',
        'store_email',
        'store_address',
        'social_facebook',
        'social_instagram',
        'social_youtube',
        'social_whatsapp',
        'return_days',
        'currency_symbol',
    ];

    public function edit()
    {
        return view('admin.store', ['settings' => StoreSetting::allSettings()]);
    }

    public function update(StoreSettingRequest $request)
    {
        $data = $request->validated();

        foreach (self::EDITABLE as $key) {
            // Empty optional fields are saved as '' (meaning "not set")
            StoreSetting::put($key, (string) ($data[$key] ?? ''));
        }

        return redirect()->route('admin.store.edit')->with('success', 'Store settings saved.');
    }
}