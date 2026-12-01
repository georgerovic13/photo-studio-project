<?php

namespace App\Http\Requests;

use App\Enums\BookingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $services = $this->input('services', []);

        if (is_array($services)) {
            $services = collect($services)
                ->mapWithKeys(fn ($quantity, $serviceId) => [(int) $serviceId => (int) $quantity])
                ->filter(fn ($quantity) => $quantity > 0)
                ->all();

            $this->merge(['services' => $services]);
        }

        if ($this->input('booking_type') === BookingType::AsIs->value) {
            $this->merge(['services' => []]);
        }
    }

    public function rules(): array
    {
        return [
            'booking_type' => ['required', Rule::enum(BookingType::class)],
            'package_id' => [
                'nullable',
                'integer',
                'exists:packages,id',
                Rule::requiredIf(fn () => in_array($this->input('booking_type'), [BookingType::AsIs->value, BookingType::Custom->value], true)),
            ],
            'services' => ['nullable', 'array'],
            'services.*' => ['integer', 'min:1', 'max:20'],
            'session_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'preferences' => ['nullable', 'array'],
            'preferences.theme' => ['nullable', 'string', 'max:80'],
            'preferences.color_palette' => ['nullable', 'string', 'max:80'],
            'preferences.backdrop' => ['nullable', 'string', 'max:80'],
            'preferences.poses' => ['nullable', 'string', 'max:120'],
            'special_requests' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'package_id.required' => 'Choose a package to continue.',
            'session_date.required' => 'Pick a session date.',
            'start_time.required' => 'Pick a start time.',
            'start_time.date_format' => 'Choose one of the available start times.',
        ];
    }
}
