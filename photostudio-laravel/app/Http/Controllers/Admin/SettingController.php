<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\ChangeAdminPasswordRequest;
use App\Http\Requests\UpdateStudioSettingsRequest;
use App\Models\StudioSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingController
{
    private const KEYS = [
        'studio_name',
        'studio_email',
        'studio_phone',
        'studio_address',
        'studio_facebook',
        'about_text',
        'business_open_time',
        'business_close_time',
        'min_lead_days',
        'max_advance_days',
        'slot_interval_minutes',
        'cleanup_buffer_minutes',
        'downpayment_percent',
        'cancellation_cutoff_hours',
    ];

    public function edit(): View
    {
        $settings = StudioSetting::values();

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(UpdateStudioSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        foreach (self::KEYS as $key) {
            StudioSetting::put($key, (string) ($data[$key] ?? ''));
        }

        $days = collect($data['available_days'])->map(fn ($day) => (int) $day)->unique()->sort()->implode(',');
        StudioSetting::put('available_days', $days);

        return back()->with('success', 'Studio settings saved. Availability rules are live immediately.');
    }

    public function updatePassword(ChangeAdminPasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        return redirect()->route('admin.settings.edit')->with('success', 'Password changed successfully.');
    }
}
