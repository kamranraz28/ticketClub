<?php

namespace App\Http\Requests;

use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared rules for a hall / room in the shared venue reference list.
 */
abstract class BaseVenueRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        return $this->venue()
            ? $user->can('update', $this->venue())
            : $user->can('create', Venue::class);
    }

    public function rules(): array
    {
        $venue = $this->venue();

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('venues', 'slug')->ignore($venue?->id),
            ],
            'short_name' => ['nullable', 'string', 'max:30'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'seating_style' => ['nullable', 'string', 'max:40'],
            'primary_allocation' => ['nullable', 'string', 'max:255'],
            'operational_use' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],

            // Zones are the expo-floor sub-areas rendered on the public venue
            // page. Accepted as an array of {code, use} or as "CODE — text" lines
            // depending on which editor the admin used.
            'zones' => ['nullable', 'array', 'max:60'],
            'zones.*.code' => ['required', 'string', 'max:10'],
            'zones.*.use' => ['required', 'string', 'max:255'],
            'zone_lines' => ['nullable', 'string', 'max:20000'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => 'A room with that URL already exists.',
            'capacity.min' => 'The capacity must be at least 1, or left empty for an exhibition floor with no seat number.',
            'zones.*.code.required' => 'Every zone needs a short code.',
        ];
    }

    /**
     * Normalise the two accepted zone shapes into the stored array.
     *
     * A *submitted* zone_lines field is authoritative, including when it is
     * empty — that is how the admin removes zoning. A request that omits the
     * field entirely leaves the existing zones alone, so a partial update from
     * some other caller cannot wipe them by accident.
     */
    public function venueAttributes(): array
    {
        $attributes = $this->safe()->except(['zone_lines']);

        if ($this->has('zone_lines')) {
            $lines = (string) $this->input('zone_lines');
            $attributes['zones'] = $this->parseZoneLines($lines) ?: null;
        }

        if (array_key_exists('zones', $attributes) && $attributes['zones'] === []) {
            $attributes['zones'] = null;
        }

        foreach (['slug', 'short_name', 'capacity', 'seating_style', 'primary_allocation', 'operational_use'] as $key) {
            if (array_key_exists($key, $attributes) && $attributes[$key] === '') {
                $attributes[$key] = null;
            }
        }

        $attributes['sort_order'] ??= (int) (Venue::max('sort_order') ?? -1) + 1;

        return $attributes;
    }

    /**
     * "A — Main Entrance — sponsor welcome" → {code: 'A', use: 'Main Entrance — sponsor welcome'}
     */
    protected function parseZoneLines(string $lines): array
    {
        $zones = [];

        foreach (preg_split('/\r\n|\r|\n/', $lines) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (preg_match('/^([A-Za-z0-9]{1,10})\s*[|\-:–—]\s*(.+)$/u', $line, $m) === 1) {
                $zones[] = ['code' => strtoupper($m[1]), 'use' => trim($m[2])];

                continue;
            }

            $zones[] = ['code' => (string) chr(65 + count($zones)), 'use' => $line];
        }

        return $zones;
    }

    protected function venue(): ?Venue
    {
        $venue = $this->route('venue');

        return $venue instanceof Venue ? $venue : null;
    }
}
