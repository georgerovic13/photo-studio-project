<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class StudioSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'studio_name' => 'Lumen Studio',
        'studio_email' => 'hello@lumenstudio.ph',
        'studio_phone' => '+63 917 555 0142',
        'studio_address' => '24 Mabini Street, Quezon City, Metro Manila',
        'studio_facebook' => '',
        'about_text' => 'A daylight photo studio built for couples, families, and creatives who want honest, timeless photographs.',
        'business_open_time' => '09:00',
        'business_close_time' => '18:00',
        'available_days' => '1,2,3,4,5,6',
        'min_lead_days' => '2',
        'max_advance_days' => '120',
        'slot_interval_minutes' => '30',
        'cleanup_buffer_minutes' => '30',
        'downpayment_percent' => '30',
        'cancellation_cutoff_hours' => '48',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('studio_settings'));
        static::deleted(fn () => Cache::forget('studio_settings'));
    }

    public static function values(): array
    {
        $stored = Cache::rememberForever('studio_settings', function () {
            return static::query()->pluck('value', 'key')->all();
        });

        return array_merge(self::DEFAULTS, $stored);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::values()[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function availableDays(): array
    {
        $raw = (string) self::get('available_days', '1,2,3,4,5,6');

        return collect(explode(',', $raw))
            ->map(fn ($day) => (int) trim($day))
            ->filter(fn ($day) => $day >= 0 && $day <= 6)
            ->values()
            ->all();
    }
}
