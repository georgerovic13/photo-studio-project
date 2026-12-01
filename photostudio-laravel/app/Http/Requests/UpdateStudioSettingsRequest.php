<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStudioSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'studio_name' => ['required', 'string', 'max:120'],
            'studio_email' => ['required', 'email', 'max:160'],
            'studio_phone' => ['required', 'string', 'max:40'],
            'studio_address' => ['required', 'string', 'max:255'],
            'studio_facebook' => ['nullable', 'string', 'max:255'],
            'about_text' => ['nullable', 'string', 'max:2000'],
            'business_open_time' => ['required', 'date_format:H:i'],
            'business_close_time' => ['required', 'date_format:H:i', 'after:business_open_time'],
            'available_days' => ['required', 'array', 'min:1'],
            'available_days.*' => ['integer', 'between:0,6'],
            'min_lead_days' => ['required', 'integer', 'min:0', 'max:60'],
            'max_advance_days' => ['required', 'integer', 'min:1', 'max:365', 'gt:min_lead_days'],
            'slot_interval_minutes' => ['required', 'integer', 'min:5', 'max:120'],
            'cleanup_buffer_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'downpayment_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'cancellation_cutoff_hours' => ['required', 'integer', 'min:0', 'max:336'],
        ];
    }

    public function messages(): array
    {
        return [
            'business_close_time.after' => 'Closing time must be after opening time.',
            'available_days.required' => 'Select at least one open day.',
            'max_advance_days.gt' => 'The advance booking window must be longer than the lead time.',
        ];
    }
}
