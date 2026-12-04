@extends('layouts.admin')

@section('title', 'New package — Studio manager')
@section('topbar', 'Create new package')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-xl-10">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <a href="{{ route('admin.packages.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to packages
            </a>
        </div>

        <div class="card card-clean">
            <div class="card-body p-4 p-md-5">
                <form method="POST" action="{{ route('admin.packages.store') }}" enctype="multipart/form-data">
                    @csrf

                    <h5 class="fw-semibold mb-4">Package details</h5>

                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-8">
                            <label for="name" class="form-label">Package Name <span class="text-danger">*</span></label>
                            <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required placeholder="e.g. Essential Portrait Session">
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="price" class="form-label">Price (₱ PHP) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">₱</span>
                                <input type="number" id="price" name="price" step="0.01" min="0" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', '0.00') }}" required>
                            </div>
                            @error('price')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="duration_minutes" class="form-label">Duration (minutes) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" id="duration_minutes" name="duration_minutes" min="30" step="15" class="form-control @error('duration_minutes') is-invalid @enderror" value="{{ old('duration_minutes', 60) }}" required>
                                <span class="input-group-text">minutes</span>
                            </div>
                            <div class="form-text">e.g. 60 = 1 hour, 120 = 2 hours, 240 = 4 hours.</div>
                            @error('duration_minutes')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="cover_image" class="form-label">Cover Image</label>
                            <input type="file" id="cover_image" name="cover_image" class="form-control @error('cover_image') is-invalid @enderror" accept="image/*">
                            <div class="form-text">Max 3MB (JPEG, PNG, WebP). Optional placeholder will be used if omitted.</div>
                            @error('cover_image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="description" class="form-label">Description</label>
                            <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror" placeholder="Describe who this package is for and what the client can expect...">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <div class="d-flex gap-4 pt-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', true))>
                                    <label class="form-check-label" for="is_active">Active (available for client booking)</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="is_archived" name="is_archived" value="1" @checked(old('is_archived', false))>
                                    <label class="form-check-label" for="is_archived">Archived</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <h5 class="fw-semibold mb-2">Package Inclusions</h5>
                    <p class="text-muted small mb-4">Select services and specify quantities included in this package without extra charge (e.g. 10 retouched photos, 1 framed print).</p>

                    @error('inclusions')
                        <div class="alert alert-danger py-2 mb-3">{{ $message }}</div>
                    @enderror

                    <div class="table-responsive border rounded mb-4">
                        <table class="table table-hover align-middle mb-0 responsive-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Service</th>
                                    <th>Category</th>
                                    <th>Catalog Price</th>
                                    <th style="width: 160px;">Included Quantity</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($services as $service)
                                    @php($currentQty = old('inclusions.'.$service->id, 0))
                                    <tr>
                                        <td data-label="Service" data-mobile-order="key">
                                            <div class="fw-semibold">{{ $service->name }}</div>
                                            <div class="text-muted small">{{ $service->duration_minutes > 0 ? format_duration($service->duration_minutes) : 'No added time' }}</div>
                                        </td>
                                        <td data-label="Category">
                                            <span class="badge bg-light text-dark border">{{ $service->category }}</span>
                                        </td>
                                        <td data-label="Catalog Price" data-mobile-nowrap>{{ $service->formatted_price }}</td>
                                        <td data-label="Included Quantity">
                                            <input type="number" name="inclusions[{{ $service->id }}]" min="0" max="{{ $service->max_quantity > 0 ? $service->max_quantity : 20 }}" class="form-control form-control-sm" value="{{ $currentQty }}">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" data-label="" class="text-center py-4 text-muted">
                                            No services found in catalog. Create services first to configure inclusions.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('admin.packages.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">Create Package</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
