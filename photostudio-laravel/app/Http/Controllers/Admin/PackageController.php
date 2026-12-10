<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\StorePackageRequest;
use App\Models\Package;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PackageController
{
    public function index(Request $request): View
    {
        $search = trim((string) ($request->query('search') ?? $request->query('q', '')));
        $status = (string) $request->query('status', 'all');

        $packages = Package::query()
            ->withCount(['bookings', 'services'])
            ->when($search !== '', function ($query) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($subQuery) use ($needle) {
                    $subQuery->whereRaw('LOWER(name) LIKE ?', [$needle])
                        ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ?", [$needle]);
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true)->where('is_archived', false))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false)->where('is_archived', false))
            ->when($status === 'archived', fn ($query) => $query->where('is_archived', true))
            ->orderBy('is_archived')
            ->orderBy('price')
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view('admin.packages._table', compact('packages', 'search', 'status'));
        }

        $services = Service::query()->orderBy('category')->orderBy('name')->get();

        return view('admin.packages.index', compact('packages', 'search', 'status', 'services'));
    }

    public function create(): View
    {
        $services = Service::query()->orderBy('category')->orderBy('name')->get();

        return view('admin.packages.create', compact('services'));
    }

    public function store(StorePackageRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $package = Package::create([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'duration_minutes' => $data['duration_minutes'],
            'is_active' => $data['is_active'],
            'is_archived' => $data['is_archived'],
        ]);

        if ($request->hasFile('cover_image')) {
            $package->update(['cover_image' => $request->file('cover_image')->store('covers', 'public')]);
        }

        $package->services()->sync($data['services'] ?? []);

        return redirect()->route('admin.packages.index')->with('success', 'Package "'.$package->name.'" created.');
    }

    public function show(Package $package): View
    {
        $package->load('services')->loadCount('bookings');

        return view('admin.packages.show', compact('package'));
    }

    public function edit(Package $package): View
    {
        $package->load('services');
        $services = Service::query()->orderBy('category')->orderBy('name')->get();

        return view('admin.packages.edit', compact('package', 'services'));
    }

    public function update(StorePackageRequest $request, Package $package): RedirectResponse
    {
        $data = $request->validated();

        $package->update([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'duration_minutes' => $data['duration_minutes'],
            'is_active' => $data['is_active'],
            'is_archived' => $data['is_archived'],
        ]);

        if ($request->hasFile('cover_image')) {
            if ($package->cover_image) {
                Storage::disk('public')->delete($package->cover_image);
            }

            $package->update(['cover_image' => $request->file('cover_image')->store('covers', 'public')]);
        }

        $package->services()->sync($data['services'] ?? []);

        return redirect()->route('admin.packages.index')->with('success', 'Package "'.$package->name.'" updated.');
    }

    public function toggle(Package $package): RedirectResponse
    {
        $package->update(['is_active' => ! $package->is_active]);

        return back()->with('success', $package->name.' is now '.($package->is_active ? 'active' : 'inactive').'.');
    }

    public function archive(Package $package): RedirectResponse
    {
        $package->update(['is_archived' => true, 'is_active' => false]);

        return back()->with('success', $package->name.' archived. Existing bookings keep their package snapshot.');
    }

    public function restore(Package $package): RedirectResponse
    {
        $package->update(['is_archived' => false, 'is_active' => true]);

        return back()->with('success', $package->name.' restored to the catalog.');
    }

    public function destroy(Package $package): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($package): ?bool {
            $lockedPackage = Package::query()->lockForUpdate()->findOrFail($package->getKey());

            if ($lockedPackage->bookings()->exists()) {
                return null;
            }

            return $lockedPackage->forceDelete() === true;
        });

        if ($deleted === null) {
            return back()->with('error', 'Package "'.$package->name.'" has existing bookings and cannot be permanently deleted. Archive it instead to preserve booking history.');
        }

        if (! $deleted) {
            return back()->with('error', 'Package "'.$package->name.'" could not be deleted. Please try again.');
        }

        if ($package->cover_image && ! Storage::disk('public')->delete($package->cover_image)) {
            return back()->with('error', 'Package "'.$package->name.'" was deleted, but its cover image could not be removed from storage.');
        }

        return back()->with('success', 'Package "'.$package->name.'" permanently deleted.');
    }
}
