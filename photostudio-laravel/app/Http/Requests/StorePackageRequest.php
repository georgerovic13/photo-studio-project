<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StorePackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (filled($this->input('name'))) {
            $this->merge(['slug' => Str::slug($this->input('name'))]);
        }

        $selectedServices = $this->input('selected_services');
        $inclusions = \is_array($selectedServices)
            ? collect($selectedServices)->mapWithKeys(fn ($id) => [(int) $id => ['included_quantity' => 1]])->all()
            : collect($this->input('inclusions', []))
                ->mapWithKeys(fn ($quantity, $id) => [(int) $id => ['included_quantity' => (int) $quantity]])
                ->filter(fn ($row) => $row['included_quantity'] > 0)
                ->all();

        $this->merge([
            'services' => $inclusions,
            'is_active' => $this->input('is_active', false),
            'is_archived' => $this->input('is_archived', false),
        ]);
    }

    public function rules(): array
    {
        $package = $this->route('package');

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', Rule::unique('packages', 'slug')->ignore($package?->id)],
            'description' => ['nullable', 'string', 'max:4000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'duration_minutes' => ['required', 'integer', 'min:30', 'max:1440'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'is_active' => ['boolean'],
            'is_archived' => ['boolean'],
            'inclusions' => ['nullable', 'array'],
            'inclusions.*' => ['integer', 'min:0', 'max:20'],
            'services' => ['nullable', 'array'],
            'services.*.included_quantity' => ['integer', 'min:1', 'max:20'],
            'selected_services' => ['nullable', 'array'],
            'selected_services.*' => ['integer', Rule::exists('services', 'id')],
        ];
    }

    public function messages(): array
    {
        return [
            'price.min' => 'The package price cannot be negative.',
            'duration_minutes.min' => 'A package must last at least 30 minutes.',
            'cover_image.max' => 'Cover images must be 3 MB or smaller.',
        ];
    }
}
