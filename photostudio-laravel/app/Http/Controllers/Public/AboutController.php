<?php

namespace App\Http\Controllers\Public;

use App\Models\StudioSetting;
use Illuminate\View\View;

class AboutController
{
    public function __invoke(): View
    {
        $settings = StudioSetting::values();

        return view('public.about', compact('settings'));
    }
}
