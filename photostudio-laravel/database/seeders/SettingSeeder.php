<?php

namespace Database\Seeders;

use App\Models\StudioSetting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach (StudioSetting::DEFAULTS as $key => $value) {
            StudioSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => (string) $value]
            );
        }
    }
}
