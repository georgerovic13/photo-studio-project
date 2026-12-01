@if ($search !== '')
    <p class="small text-muted-ink mb-3">{{ $packages->total() }} result{{ $packages->total() === 1 ? '' : 's' }} for “{{ $search }}”</p>
@endif

<div class="row g-4">
    @forelse ($packages as $package)
        <div class="col-md-6 col-xl-4">
            <x-package-card :package="$package" :variant="$loop->index" />
        </div>
    @empty
        <div class="col-12">
            <div class="surface">
                <x-empty-state icon="search" title="No packages match that search">
                    Try a different keyword, or <a href="{{ route('packages.index', $sort !== 'featured' ? ['sort' => $sort] : []) }}" class="js-reset-package-search">browse every package</a>.
                </x-empty-state>
            </div>
        </div>
    @endforelse
</div>

<div class="mt-4">
    {{ $packages->links() }}
</div>
