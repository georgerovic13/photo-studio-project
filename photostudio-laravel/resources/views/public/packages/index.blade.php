@extends('layouts.public')

@section('title', 'Packages · Lumen Studio')

@php
    $sortOptions = [
        'featured' => 'Featured',
        'price_asc' => 'Price: Low to High',
        'price_desc' => 'Price: High to Low',
        'name_asc' => 'Name: A to Z',
        'name_desc' => 'Name: Z to A',
        'duration' => 'Longest Session',
        'newest' => 'Newest',
    ];
    $currentSortLabel = $sortOptions[$sort] ?? 'Featured';
@endphp

@push('head')
<style>
.pkg-sort-dropdown {
    position: relative;
    min-width: 190px;
}

.pkg-sort-trigger {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.65rem;
    padding: 0.56rem 0.9rem;
    background: #fffdfa;
    border: 1px solid #d9d0c1;
    border-radius: 10px;
    color: var(--ls-ink, #23211d);
    font-size: 0.875rem;
    font-weight: 500;
    line-height: 1.4;
    text-align: left;
    cursor: pointer;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.pkg-sort-trigger:hover,
.pkg-sort-trigger[aria-expanded="true"] {
    border-color: #9c7638;
}

.pkg-sort-trigger:focus-visible {
    outline: none;
    box-shadow: 0 0 0 0.2rem rgba(156, 118, 56, 0.2);
}

.pkg-sort-chevron {
    font-size: 0.75rem;
    color: var(--ls-muted, #6c6459);
    transition: transform 0.15s ease;
}

.pkg-sort-trigger[aria-expanded="true"] .pkg-sort-chevron {
    transform: rotate(180deg);
}

.pkg-sort-menu {
    position: absolute;
    top: calc(100% + 6px);
    right: 0;
    min-width: 100%;
    width: max-content;
    max-width: calc(100vw - 2rem);
    background: #fffdfa;
    border: 1px solid #dfd6c7;
    border-radius: 12px;
    padding: 0.35rem;
    box-shadow: 0 10px 28px rgba(35, 33, 29, 0.08);
    z-index: 1050;
    display: none;
}

.pkg-sort-menu.is-open {
    display: block;
}

.pkg-sort-option {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.52rem 0.75rem;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: var(--ls-ink, #23211d);
    font-size: 0.875rem;
    font-weight: 400;
    text-align: left;
    cursor: pointer;
    white-space: nowrap;
}

.pkg-sort-option:hover,
.pkg-sort-option:focus-visible {
    background: #f5efe4;
    outline: none;
}

.pkg-sort-option[aria-selected="true"] {
    background: #efe6d7;
    font-weight: 600;
}

.pkg-sort-check {
    font-size: 0.85rem;
    color: #825d24;
    opacity: 0;
}

.pkg-sort-option[aria-selected="true"] .pkg-sort-check {
    opacity: 1;
}

@media (max-width: 575.98px) {
    .pkg-sort-dropdown {
        width: 100%;
    }

    .pkg-sort-menu {
        left: 0;
        right: 0;
        width: 100%;
    }
}
</style>
@endpush

@section('content')
    <section class="page-hero">
        <div class="container-wide">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Packages</li>
                </ol>
            </nav>
            <div class="row align-items-end g-3">
                <div class="col-lg-7">
                    <div class="eyebrow mb-2">Signature sessions</div>
                    <h1>A package for every kind of story.</h1>
                    <p>Every session includes studio time, gentle direction, and a curated set of edited photographs. Customize any package after you choose it.</p>
                </div>
                <div class="col-lg-5">
                    <form id="publicPackageFilterForm" method="GET" action="{{ route('packages.index') }}" class="filter-bar justify-content-lg-end">
                        <input type="hidden" id="publicPackageSortInput" name="sort" value="{{ $sort }}">

                        <div class="input-icon">
                            <i class="bi bi-search"></i>
                            <input id="publicPackageSearchInput" class="form-control" type="search" name="q" value="{{ $search }}" placeholder="Search packages…" aria-label="Search packages" autocomplete="off">
                        </div>

                        <div class="pkg-sort-dropdown" id="packageSortDropdown">
                            <button type="button"
                                    class="pkg-sort-trigger"
                                    id="packageSortTrigger"
                                    aria-haspopup="listbox"
                                    aria-expanded="false"
                                    aria-controls="packageSortMenu"
                                    aria-label="Sort packages">
                                <span id="packageSortLabel">{{ $currentSortLabel }}</span>
                                <i class="bi bi-chevron-down pkg-sort-chevron" aria-hidden="true"></i>
                            </button>

                            <div class="pkg-sort-menu" id="packageSortMenu" role="listbox" aria-label="Sort packages">
                                @foreach ($sortOptions as $value => $label)
                                    <button type="button"
                                            class="pkg-sort-option"
                                            role="option"
                                            data-sort-value="{{ $value }}"
                                            data-sort-label="{{ $label }}"
                                            aria-selected="{{ $sort === $value ? 'true' : 'false' }}"
                                            tabindex="-1">
                                        <span>{{ $label }}</span>
                                        <i class="bi bi-check2 pkg-sort-check" aria-hidden="true"></i>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <section class="section-tight">
        <div id="packagesGridContainer" class="container-wide">
            @include('public.packages._grid')
        </div>
    </section>

    <section class="section-tight">
        <div class="container-wide">
            <div class="tip-banner">
                <i class="bi bi-stars"></i>
                <div>
                    <strong>Want something different?</strong> You can build a session from individual services instead of choosing a package.
                    <a href="{{ route('services.index') }}" class="fw-semibold">See the service catalog</a>.
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('publicPackageFilterForm');
    const searchInput = document.getElementById('publicPackageSearchInput');
    const sortInput = document.getElementById('publicPackageSortInput');
    const dropdown = document.getElementById('packageSortDropdown');
    const trigger = document.getElementById('packageSortTrigger');
    const labelEl = document.getElementById('packageSortLabel');
    const menu = document.getElementById('packageSortMenu');
    const options = Array.from(menu.querySelectorAll('[role="option"]'));
    const gridContainer = document.getElementById('packagesGridContainer');
    const baseUrl = form.getAttribute('action');

    let debounceTimer = null;
    let activeController = null;

    const isMenuOpen = () => menu.classList.contains('is-open');

    const openMenu = (focusSelected = false) => {
        menu.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
        if (focusSelected) {
            const active = options.find((opt) => opt.getAttribute('aria-selected') === 'true') || options[0];
            active?.focus();
        }
    };

    const closeMenu = (returnFocus = false) => {
        menu.classList.remove('is-open');
        trigger.setAttribute('aria-expanded', 'false');
        if (returnFocus) {
            trigger.focus();
        }
    };

    const buildUrl = () => {
        const url = new URL(baseUrl, window.location.origin);
        const q = searchInput.value.trim();
        const sort = sortInput.value;

        if (q !== '') url.searchParams.set('q', q);
        if (sort && sort !== 'featured') url.searchParams.set('sort', sort);

        return url.toString();
    };

    const fetchPackages = async (targetUrl) => {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        gridContainer.style.opacity = '0.6';

        try {
            const response = await fetch(targetUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html',
                },
                signal: activeController.signal,
            });

            if (!response.ok) {
                throw new Error('Failed to load packages');
            }

            gridContainer.innerHTML = await response.text();
            window.history.replaceState({}, '', targetUrl);
        } catch (error) {
            if (error.name !== 'AbortError') {
                window.location.href = targetUrl;
            }
        } finally {
            gridContainer.style.opacity = '';
        }
    };

    const selectOption = (optionEl) => {
        const nextSort = optionEl.dataset.sortValue;
        const nextLabel = optionEl.dataset.sortLabel;

        sortInput.value = nextSort;
        labelEl.textContent = nextLabel;

        options.forEach((opt) => {
            opt.setAttribute('aria-selected', opt === optionEl ? 'true' : 'false');
        });

        closeMenu(true);
        clearTimeout(debounceTimer);
        fetchPackages(buildUrl());
    };

    trigger.addEventListener('click', () => {
        if (isMenuOpen()) {
            closeMenu(false);
        } else {
            openMenu(true);
        }
    });

    trigger.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            openMenu(true);
        } else if (event.key === 'Escape' && isMenuOpen()) {
            event.preventDefault();
            closeMenu(true);
        }
    });

    options.forEach((optionEl, index) => {
        optionEl.addEventListener('click', () => selectOption(optionEl));

        optionEl.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                options[(index + 1) % options.length].focus();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                options[(index - 1 + options.length) % options.length].focus();
            } else if (event.key === 'Home') {
                event.preventDefault();
                options[0].focus();
            } else if (event.key === 'End') {
                event.preventDefault();
                options[options.length - 1].focus();
            } else if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                selectOption(optionEl);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                closeMenu(true);
            } else if (event.key === 'Tab') {
                closeMenu(false);
            }
        });
    });

    document.addEventListener('click', (event) => {
        if (isMenuOpen() && !dropdown.contains(event.target)) {
            closeMenu(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isMenuOpen()) {
            closeMenu(true);
        }
    });

    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            fetchPackages(buildUrl());
        }, 250);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(debounceTimer);
        fetchPackages(buildUrl());
    });

    gridContainer.addEventListener('click', (event) => {
        const resetLink = event.target.closest('.js-reset-package-search');
        if (resetLink) {
            event.preventDefault();
            searchInput.value = '';
            fetchPackages(buildUrl());
            return;
        }

        const pageLink = event.target.closest('.pagination a');
        if (pageLink) {
            event.preventDefault();
            fetchPackages(pageLink.href);
        }
    });
});
</script>
@endpush
