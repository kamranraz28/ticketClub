<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route binds {uuid}, not {event} — the whole admin event resource
        // is mounted on events/{uuid}/…, so reading an "event" route parameter
        // here would authorise against null and 403 every save.
        $event = Event::where('uuid', $this->route('uuid'))->first();

        return $event ? $this->user()?->can('update', $event) : false;
    }

    /**
     * A string banner_image is the existing stored path re-submitted by the
     * edit form, not a new upload — drop it so the image rule only ever
     * sees a real file (or null, which keeps the current image).
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('banner_image') && ! $this->hasFile('banner_image')) {
            $this->merge(['banner_image' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'event_type' => ['sometimes', 'required', Rule::in(['live', 'virtual', 'hybrid'])],
            'venue_id' => ['nullable', 'integer', 'exists:venues,id'],
            'venue_name' => ['nullable', 'string', 'max:255'],
            'venue_address' => ['nullable', 'string', 'max:500'],
            'venue_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'venue_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'max_capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['sometimes', 'required', 'date', 'after:start_date'],
            'registration_deadline' => ['nullable', 'date', 'before_or_equal:start_date'],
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
            'metadata' => ['nullable', 'json'],
            'status' => ['nullable', Rule::in(['draft', 'published', 'cancelled'])],
        ];
    }

    public function messages(): array
    {
        return [
            'end_date.after' => 'The end date must be after the start date.',
            'registration_deadline.before_or_equal' => 'The registration deadline must be on or before the start date.',
            'banner_image.max' => 'The banner image must not be larger than 2MB.',
        ];
    }
}
