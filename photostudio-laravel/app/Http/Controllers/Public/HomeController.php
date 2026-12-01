<?php

namespace App\Http\Controllers\Public;

use App\Models\Package;
use App\Models\Service;
use App\Models\StudioSetting;
use Illuminate\View\View;

class HomeController
{
    public function __invoke(): View
    {
        $featured = Package::query()
            ->active()
            ->with('services')
            ->orderBy('price')
            ->take(3)
            ->get();

        $services = Service::query()->active()->orderBy('category')->get();
        $settings = StudioSetting::values();

        return view('public.home', compact('featured', 'services', 'settings'));
    }
}
