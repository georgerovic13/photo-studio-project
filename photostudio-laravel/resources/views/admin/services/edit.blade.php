@extends('layouts.admin')

@section('title', 'Edit '.$service->name.' — Studio manager')
@section('topbar', 'Edit service')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-xl-7">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <a href="{{ route('admin.services.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to services
            </a>
            <span class="badge bg-light text-dark border">
                ID: {{ $service->id }} · {{ $service->slug }}
            </span>
        </div>

        <div class="card card-clean">
            <div class="card-body p-4 p-md-5">
                <form method="POST" action="{{ route('admin.services.update', $service) }}">
                    @csrf
                    @method('PUT')

                    <h5 class="fw-semibold mb-4">Service details</h5>

                    <div class="row g-3 mb-4">
                        <div class="col-12">
                            <label for="name" class="form-label">Service Name <span class="text-danger">*</span></label>
                            <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $service->name) }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                            <input type="text" list="categoryList" id="category" name="category" class="form-control @error('category') is-invalid @enderror" value="{{ old('category', $service->category) }}" required>
                            <datalist id="categoryList">
                                <option value="Shoot Time">
                                <option value="Digital & Retouching">
                                <option value="Prints & Keepsakes">
                                <option value="Styling & Glam">
                                <option value="Equipment & Studio">
                            </datalist>
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="price" class="form-label">Unit Price (₱ PHP) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">₱</span>
                                <input type="number" id="price" name="price" step="0.01" min="0" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', $service->price) }}" required>
                            </div>
                            @error('price')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="duration_minutes" class="form-label">Added Duration (minutes)</label>
                            <div class="input-group">
                                <input type="number" id="duration_minutes" name="duration_minutes" min="0" step="15" class="form-control @error('duration_minutes') is-invalid @enderror" value="{{ old('duration_minutes', $service->duration_minutes) }}" required>
                                <span class="input-group-text">minutes</span>
                            </div>
                            <div class="form-text">Set to 0 if this service does not add shooting session time.</div>
                            @error('duration_minutes')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="max_quantity" class="form-label">Max Quantity Allowed</label>
                            <input type="number" id="max_quantity" name="max_quantity" min="1" max="20" class="form-control @error('max_quantity') is-invalid @enderror" value="{{ old('max_quantity', $service->max_quantity) }}" required>
                            <div class="form-text">Caps client selection in booking wizard (1 to 20).</div>
                            @error('max_quantity')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="description" class="form-label">Description</label>
                            <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description', $service->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch pt-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $service->is_active))>
                                <label class="form-check-label" for="is_active">Active (available for client add-ons and build-your-own booking)</label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <button type="submit"
                                form="deleteServiceForm"
                                class="btn btn-outline-danger"
                                onclick="return confirm('Delete this service? This action cannot be undone.');">
                            <i class="bi bi-trash me-1"></i> Delete Service
                        </button>

                        <div class="d-flex gap-2 ms-auto">
                            <a href="{{ route('admin.services.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4">Update Service</button>
                        </div>
                    </div>
                </form>

                <form id="deleteServiceForm" method="POST" action="{{ route('admin.services.destroy', $service) }}" class="d-none">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
