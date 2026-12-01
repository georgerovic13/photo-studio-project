<?php

namespace App\Http\Controllers\Public;

use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackageCatalogController
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $allowedSorts = ['featured', 'price_asc', 'price_desc', 'name_asc', 'name_desc', 'duration', 'newest'];
        $sort = (string) $request->query('sort', 'featured');
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'featured';
        }

        $packages = Package::query()
            ->active()
            ->with('services')
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(fn ($inner) => $inner
                    ->whereRaw('LOWER(name) LIKE ?', [$needle])
                    ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", [$needle]));
            })
            ->when($sort === 'featured', fn ($query) => $query->orderBy('price')->orderByRaw('LOWER(name) asc'))
            ->when($sort === 'price_asc', fn ($query) => $query->orderBy('price')->orderByRaw('LOWER(name) asc'))
            ->when($sort === 'price_desc', fn ($query) => $query->orderByDesc('price')->orderByRaw('LOWER(name) asc'))
            ->when($sort === 'name_asc', fn ($query) => $query->orderByRaw('LOWER(name) asc')->orderBy('id'))
            ->when($sort === 'name_desc', fn ($query) => $query->orderByRaw('LOWER(name) desc')->orderBy('id'))
            ->when($sort === 'duration', fn ($query) => $query
                ->orderByRaw('CASE WHEN duration_minutes IS NOT NULL AND duration_minutes > 0 THEN 0 ELSE 1 END asc')
                ->orderByDesc('duration_minutes')
                ->orderByRaw('LOWER(name) asc'))
            ->when($sort === 'newest', fn ($query) => $query->orderByDesc('created_at')->orderByRaw('LOWER(name) asc'))
            ->paginate(9)
            ->withQueryString();

        if ($request->ajax()) {
            return view('public.packages._grid', compact('packages', 'search', 'sort'));
        }

        return view('public.packages.index', compact('packages', 'search', 'sort'));
    }

    public function show(Package $package): View
    {
        abort_unless($package->is_active && ! $package->is_archived, 404);

        $package->load('services');

        $related = Package::query()
            ->active()
            ->whereKeyNot($package->id)
            ->with('services')
            ->orderBy('price')
            ->take(3)
            ->get();

        return view('public.packages.show', compact('package', 'related'));
    }
}
