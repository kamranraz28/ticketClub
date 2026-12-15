<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GalleryUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route binds {uuid}, not {event} — the whole admin event resource
        // is mounted on events/{uuid}/…, so reading an "event" route parameter
        // here would authorise against null and 403 every upload.
        $event = Event::where('uuid', $this->route('uuid'))->first();

        return $event ? $this->user()?->can('update', $event) : false;
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'caption' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.max' => 'Gallery images must not be larger than 5MB.',
        ];
    }
}
