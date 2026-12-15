<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Models\EventModule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared rules for a programme module.
 *
 * The slug is what the public /modules/{slug} page and the schedule grid's
 * ?module= deep links resolve on, so it is unique per event and never taken
 * across events.
 */
abstract class BaseEventModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->event();

        return $event !== null && (bool) $this->user()?->can('update', $event);
    }

    public function rules(): array
    {
        $event = $this->event();

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9-]+$/'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash',
                // Checked globally, not per event: the public /modules/{slug}
                // route resolves the slug on its own, so a duplicate across two
                // events would shadow one event's strand with the other's.
                Rule::unique('event_modules', 'slug')->ignore($this->module()?->id),
            ],
            'category' => ['required', Rule::in(EventModule::CATEGORIES)],
            'access' => ['required', Rule::in(array_keys(EventModule::ACCESS_LEVELS))],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],

            // Which guest categories may book this module. Empty = open to all.
            'guest_category_ids' => ['nullable', 'array'],
            'guest_category_ids.*' => ['integer', 'exists:guest_categories,id'],

            'summary' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:10000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'The module code may only contain letters, numbers and dashes.',
            'capacity.min' => 'The capacity must be at least 1, or left empty for no limit.',
            'slug.unique' => 'Another module in this event already uses that URL.',
        ];
    }

    /**
     * Attributes ready for mass assignment: the sort order is appended when the
     * admin leaves it blank, and an empty string from an untouched input is
     * normalised to null so `nullable` behaves as written.
     */
    public function moduleAttributes(): array
    {
        $attributes = $this->validated();

        foreach (['slug', 'code', 'summary', 'description', 'capacity'] as $key) {
            if (array_key_exists($key, $attributes) && $attributes[$key] === '') {
                $attributes[$key] = null;
            }
        }

        $attributes['sort_order'] ??= (int) (EventModule::where('event_id', $this->event()?->id)->max('sort_order') ?? -1) + 1;

        return $attributes;
    }

    protected function event(): ?Event
    {
        $uuid = $this->route('uuid');

        return $uuid ? Event::where('uuid', $uuid)->first() : null;
    }

    protected function module(): ?EventModule
    {
        $module = $this->route('module');

        return $module instanceof EventModule ? $module : null;
    }
}
