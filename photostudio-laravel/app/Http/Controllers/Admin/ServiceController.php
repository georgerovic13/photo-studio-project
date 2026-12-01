<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\StoreServiceRequest;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController
{
    public function index(Request $request): View
    {
        $search = trim((string) ($request->query('search') ?? $request->query('q', '')));
        $category = (string) $request->query('category', '');

        $services = Service::query()
            ->withCount(['packages', 'bookingServices'])
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($subQuery) use ($needle) {
                    $subQuery->whereRaw('LOWER(name) LIKE ?', [$needle])
                        ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", [$needle])
                        ->orWhereRaw('LOWER(slug) LIKE ?', [$needle]);
                });
            })
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->orderBy('category')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        if ($request->ajax()) {
            return view('admin.services._table', compact('services'));
        }

        $categories = Service::query()->distinct()->orderBy('category')->pluck('category');

        return view('admin.services.index', compact('services', 'categories', 'search', 'category'));
    }

    public function create(): View
    {
        return view('admin.services.create');
    }

    public function store(StoreServiceRequest $request): RedirectResponse
    {
        $service = Service::create($request->validated());

        return redirect()->route('admin.services.index')->with('success', 'Service "'.$service->name.'" created.');
    }

    public function edit(Service $service): View
    {
        return view('admin.services.edit', compact('service'));
    }

    public function update(StoreServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($request->validated());

        return redirect()->route('admin.services.index')->with('success', 'Service "'.$service->name.'" updated.');
    }

    public function toggle(Service $service): RedirectResponse
    {
        $service->update(['is_active' => ! $service->is_active]);

        return back()->with('success', $service->name.' is now '.($service->is_active ? 'available' : 'inactive').'.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $name = $service->name;
        $service->delete();

        return redirect()->route('admin.services.index')->with('success', 'Service "'.$name.'" deleted.');
    }
}
