<?php

namespace App\Http\Controllers\Public;

use App\Models\StudioSetting;
use Illuminate\View\View;

class ContactController
{
    public function index(): View
    {
        $settings = StudioSetting::values();

        return view('public.contact', compact('settings'));
    }
}
