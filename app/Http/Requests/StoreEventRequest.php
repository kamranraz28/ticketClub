<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() ? $this->user()->can('create', \App\Models\Event::class) : false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'event_type' => ['sometimes', Rule::in(['live', 'virtual', 'hybrid'])],
            'venue_id' => ['nullable', 'integer', 'exists:venues,id'],
            'venue_name' => ['nullable', 'string', 'max:255'],
            'venue_address' => ['nullable', 'string', 'max:500'],
            'venue_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'venue_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'max_capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'start_date' => ['required', 'date', 'after:now'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'registration_deadline' => ['nullable', 'date', 'before_or_equal:start_date', 'after:now'],
            // Price lives only on guest categories: one row per category.
            'category_prices' => ['nullable', 'array'],
            'category_prices.*.guest_category_id' => ['required', 'integer', 'exists:guest_categories,id'],
            'category_prices.*.price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'category_prices.*.capacity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'category_prices.*.benefits' => ['nullable', 'array'],
            'category_prices.*.benefits.gift_pack' => ['nullable', 'boolean'],
            'category_prices.*.benefits.tshirt' => ['nullable', 'boolean'],
            'category_prices.*.benefits.meals' => ['nullable', 'boolean'],
            'category_prices.*.benefits.program_access' => ['nullable', Rule::in(['all', 'selected', 'none'])],
            'category_prices.*.benefits.vip_dinner' => ['nullable', 'boolean'],
            'category_prices.*.benefits.note' => ['nullable', 'string', 'max:500'],
            'banner_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'ticket_template' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'qr_x' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'qr_y' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'qr_size' => ['nullable', 'numeric', 'min:10', 'max:150'],
            'metadata' => ['nullable', 'json'],
            'status' => ['nullable', Rule::in(['draft', 'published'])],
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.after' => 'The event start date must be in the future.',
            'end_date.after' => 'The end date must be after the start date.',
            'registration_deadline.before_or_equal' => 'The registration deadline must be on or before the start date.',
            'banner_image.max' => 'The banner image must not be larger than 2MB.',
        ];
    }
}
