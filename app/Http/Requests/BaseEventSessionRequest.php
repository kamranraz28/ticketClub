<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Models\EventModule;
use App\Models\EventSession;
use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared rules for a scheduled room inside an event's programme.
 *
 * The date, the slot and the start/end times are three different views of the
 * same moment, and the public grid builds itself from all three: `session_date`
 * picks the day tab, `slot` picks the column, and start/end render inside the
 * card. They are reconciled here so an admin cannot save a session that lands
 * on one day but times into another.
 */
abstract class BaseEventSessionRequest extends FormRequest
{
    /** Bookable access levels, minus the sentinel the form uses for "inherit". */
    public const ACCESS_CHOICES = ['open', 'limited', 'invite_only', 'closed'];

    public function authorize(): bool
    {
        $event = $this->event();

        return $event !== null && (bool) $this->user()?->can('update', $event);
    }

    public function rules(): array
    {
        $event = $this->event();

        return [
            'title' => ['required', 'string', 'max:255'],
            'module_id' => [
                'nullable',
                Rule::exists('event_modules', 'id')->where(fn ($q) => $q->where('event_id', $event?->id)),
            ],
            'venue_id' => ['nullable', Rule::exists('venues', 'id')],

            'hall' => ['nullable', 'string', 'max:80'],
            'location' => ['nullable', 'string', 'max:150'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'hall_capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],

            'session_date' => ['nullable', 'date'],

            // The columns are NOT NULL, so these are not optional however the
            // model or the form treat a half-filled room. `session_date` stays
            // nullable because pre-event activity is held away from the venue
            // and deliberately has no cell in the grid.
            'slot' => ['nullable', Rule::in(array_keys(EventSession::SLOTS))],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],

            // Modules and schedules carry no price — the ticket price comes
            // from the guest category selected at registration.
            'access' => ['nullable', Rule::in(self::ACCESS_CHOICES)],

            'description' => ['nullable', 'string', 'max:10000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    public function messages(): array
    {
        return [
            'module_id.exists' => 'That module does not belong to this event.',
            'venue_id.exists' => 'That room no longer exists.',
            'start_time.required' => 'A scheduled room needs a start time.',
            'end_time.required' => 'A scheduled room needs an end time.',
            'start_time.date' => 'Give the room a start time, and pick the day it runs on.',
            'end_time.after' => 'The session must end after it starts.',
            'session_date.required_with' => 'A scheduled session needs a date.',
            'capacity.min' => 'The capacity must be at least 1, or left empty to inherit the room limit.',
        ];
    }

    /**
     * The three time views are forced into agreement before validation runs, so
     * the rules above and the stored row never disagree.
     *
     * The schedule editor posts a plain `session_date` (Y-m-d) plus a bare
     * `start_time` / `end_time` (H:i or H:i:s) — a wall-clock pair has no
     * meaning without its day, and a datetime-local pair would fight the day
     * tab the admin is looking at. The combined value is what the columns
     * actually store.
     */
    protected function prepareForValidation(): void
    {
        $date = trim((string) $this->input('session_date', ''));
        $start = $this->timeOnly($this->input('start_time'));
        $end = $this->timeOnly($this->input('end_time'));

        if ($date !== '' && $start !== null) {
            $this->merge(['start_time' => $date . ' ' . $start]);
        }

        if ($date !== '' && $end !== null) {
            $this->merge(['end_time' => $date . ' ' . $end]);
        }

        // A session on the grid needs a column; infer it from the start time so
        // the admin does not have to set the slot by hand.
        if ($date !== '' && ! $this->filled('slot') && $this->filled('start_time')) {
            $this->merge(['slot' => $this->inferSlot($this->input('start_time'))]);
        }
    }

    /**
     * Reduce a `<input type="time">` value — or a full timestamp, if one was
     * posted — to H:i:s. Returns null for anything blank or unparseable.
     */
    protected function timeOnly(mixed $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (preg_match('/(\d{2}):(\d{2})(?::(\d{2}))?/', $value, $m) === 1) {
            return $m[1] . ':' . $m[2] . ':' . ($m[3] ?? '00');
        }

        return null;
    }

    /**
     * Attributes ready for mass assignment, with empty strings turned into
     * nulls and the sort order appended when the admin left it blank.
     */
    public function sessionAttributes(): array
    {
        $attributes = $this->validated();

        foreach (['module_id', 'venue_id', 'hall', 'location', 'capacity', 'hall_capacity', 'session_date', 'slot', 'start_time', 'end_time', 'access', 'description'] as $key) {
            if (array_key_exists($key, $attributes) && $attributes[$key] === '') {
                $attributes[$key] = null;
            }
        }

        $attributes['sort_order'] ??= (int) (EventSession::where('event_id', $this->event()?->id)->max('sort_order') ?? -1) + 1;

        return $attributes;
    }

    /**
     * The session the admin is editing, for the "is this room already booked?"
     * checks in the controller.
     */
    public function session(): ?EventSession
    {
        $session = $this->route('session');

        return $session instanceof EventSession ? $session : null;
    }

    /**
     * The module and hall the submitted row points at, so the controller can
     * warn about double-booked rooms without a second query.
     */
    public function context(): array
    {
        $event = $this->event();

        return [
            'event' => $event,
            'module' => $this->filled('module_id')
                ? EventModule::where('event_id', $event?->id)->find($this->input('module_id'))
                : null,
            'venue' => $this->filled('venue_id') ? Venue::find($this->input('venue_id')) : null,
        ];
    }

    protected function event(): ?Event
    {
        $uuid = $this->route('uuid');

        return $uuid ? Event::where('uuid', $uuid)->first() : null;
    }

    /**
     * Buckets a start time into the grid column the public schedule uses.
     */
    protected function inferSlot(?string $startTime): ?string
    {
        if (! $startTime) {
            return null;
        }

        $hour = (int) date('H', strtotime($startTime));

        return match (true) {
            $hour < 12 => 'morning',
            $hour < 17 => 'afternoon',
            default => 'evening',
        };
    }
}
