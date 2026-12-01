<?php

namespace App\Http\Controllers\Public;

use App\Models\Package;
use App\Models\Service;
use Illuminate\View\View;

class ServiceCatalogController
{
    public function __invoke(): View
    {
        $services = Service::query()
            ->active()
            ->orderBy('category')
            ->orderBy('price')
            ->get()
            ->groupBy('category');

        $packages = Package::query()->active()->with('services')->orderBy('price')->get();

        return view('public.services', compact('services', 'packages'));
    }
}
