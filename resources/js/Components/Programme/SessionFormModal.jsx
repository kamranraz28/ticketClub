import { useEffect, useMemo } from 'react';
import { useForm } from '@inertiajs/react';
import Modal from '@/Components/UI/Modal';

const labelClass = 'block text-sm font-medium text-neutral-700 dark:text-dark-text mb-1.5';
const fieldClass = 'w-full input-field';
const errorClass = 'border-red-500/50 bg-red-500/5';
const helpClass = 'mt-1 text-xs text-neutral-500 dark:text-dark-text-secondary';
const sectionClass = 'space-y-4 rounded-2xl border border-neutral-200/70 dark:border-white/[0.06] bg-neutral-50/60 dark:bg-white/[0.02] p-4';

const INHERIT = '';

const hhmmss = (value) => {
    if (!value) return '';
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) return '';
    return `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
};

const ymd = (value) => {
    if (!value) return '';
    return String(value).slice(0, 10);
};

/**
 * Create or edit one bookable room.
 *
 * The three money/seat fields are deliberately nullable and each shows the
 * value it resolves to when left blank — the module's default, or the hall's
 * published capacity. An admin setting up a hall full of identical sessions
 * should be able to leave those alone and still know exactly what an attendee
 * will see.
 */
export default function SessionFormModal({
    open,
    onClose,
    event,
    session,
    modules = [],
    venues = [],
    slots = {},
    days = [],
}) {
    const editing = Boolean(session?.id);

    const { data, setData, post, put, processing, errors, reset } = useForm({
        title: '',
        module_id: '',
        venue_id: '',
        hall: '',
        location: '',
        session_date: '',
        slot: '',
        start_time: '',
        end_time: '',
        capacity: '',
        hall_capacity: '',
        price: INHERIT,
        access: INHERIT,
        description: '',
    });

    useEffect(() => {
        if (!open) return;

        reset({
            title: session?.title ?? '',
            module_id: session?.module_id ?? '',
            venue_id: session?.venue_id ?? '',
            hall: session?.hall ?? '',
            location: session?.location ?? '',
            session_date: ymd(session?.session_date),
            slot: session?.slot ?? '',
            start_time: hhmmss(session?.start_time),
            end_time: hhmmss(session?.end_time),
            // A null column is "inherit" — it must post as an empty string so
            // the server stores null again rather than a hand-typed 0.
            capacity: session?.capacity ?? '',
            hall_capacity: session?.hall_capacity ?? '',
            price: session?.price ?? INHERIT,
            access: session?.access ?? INHERIT,
            description: session?.description ?? '',
        });
    }, [open, session, reset]);

    const module = useMemo(
        () => modules.find((m) => String(m.id) === String(data.module_id)) ?? null,
        [modules, data.module_id]
    );

    const venue = useMemo(
        () => venues.find((v) => String(v.id) === String(data.venue_id)) ?? null,
        [venues, data.venue_id]
    );

    /**
     * The same four-step chain the server resolves, mirrored here so the form
     * can show the outcome without a round trip. A value the admin has typed
     * always wins over the inherited one.
     */
    const resolved = {
        price: data.price !== INHERIT ? Number(data.price) : module ? Number(module.price ?? 0) : null,
        access: data.access !== INHERIT ? data.access : module?.access ?? 'open',
        capacity:
            Number(data.capacity) ||
            Number(module?.capacity) ||
            Number(data.hall_capacity) ||
            Number(venue?.capacity) ||
            0,
    };

    const submit = (e) => {
        e.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                onClose?.();
            },
        };

        if (editing) {
            put(appUrl(`/events/${event.uuid}/schedule/${session.id}`), options);
        } else {
            post(appUrl(`/events/${event.uuid}/schedule`), options);
        }
    };

    return (
        <Modal open={open} onClose={onClose} size="3xl" title={editing ? `Edit ${session.title}` : 'Add a room to the programme'}>
            <form onSubmit={submit} className="space-y-5">
                <div>
                    <label className={labelClass}>Room / session title</label>
                    <input
                        type="text"
                        value={data.title}
                        onChange={(e) => setData('title', e.target.value)}
                        className={`${fieldClass} ${errors.title ? errorClass : ''}`}
                        placeholder="Cloud Native Architecture Workshop"
                        autoFocus
                    />
                    {errors.title && <p className="mt-1 text-xs text-red-400">{errors.title}</p>}
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label className={labelClass}>Module</label>
                        <select
                            value={data.module_id}
                            onChange={(e) => setData('module_id', e.target.value)}
                            className={`${fieldClass} ${errors.module_id ? errorClass : ''}`}
                        >
                            <option value="">No module</option>
                            {modules.map((m) => (
                                <option key={m.id} value={m.id}>
                                    {m.code ? `${m.code} — ` : ''}{m.name}
                                </option>
                            ))}
                        </select>
                        {errors.module_id && <p className="mt-1 text-xs text-red-400">{errors.module_id}</p>}
                        {module && (
                            <p className={helpClass}>
                                Defaults: {Number(module.price ?? 0) > 0 ? `BDT ${Number(module.price).toLocaleString()}` : 'Free'},{' '}
                                {module.capacity ? `${module.capacity} seats` : 'no seat limit'},{' '}
                                {module.access_label ?? module.access}
                            </p>
                        )}
                    </div>

                    <div>
                        <label className={labelClass}>Hall / room</label>
                        <select
                            value={data.venue_id}
                            onChange={(e) => setData('venue_id', e.target.value)}
                            className={`${fieldClass} ${errors.venue_id ? errorClass : ''}`}
                        >
                            <option value="">Away from the venue (online, university, TBA)</option>
                            {venues.map((v) => (
                                <option key={v.id} value={v.id}>
                                    {v.short_name || v.name}
                                    {v.capacity ? ` — ${v.capacity} seats` : ''}
                                </option>
                            ))}
                        </select>
                        {errors.venue_id && <p className="mt-1 text-xs text-red-400">{errors.venue_id}</p>}
                        <p className={helpClass}>
                            {venue
                                ? `Published capacity: ${venue.capacity ? `${venue.capacity} seats` : 'none (exhibition floor)'}`
                                : 'No hall means it shows in the pre-event section, not the hall grid.'}
                        </p>
                    </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label className={labelClass}>Room label shown to attendees</label>
                        <input
                            type="text"
                            value={data.hall}
                            onChange={(e) => setData('hall', e.target.value)}
                            className={`${fieldClass} ${errors.hall ? errorClass : ''}`}
                            placeholder={venue?.short_name || venue?.name || 'e.g. Hall of Fame'}
                            maxLength={80}
                        />
                        {errors.hall && <p className="mt-1 text-xs text-red-400">{errors.hall}</p>}
                        <p className={helpClass}>Blank uses the hall&rsquo;s own name.</p>
                    </div>

                    <div>
                        <label className={labelClass}>Location note</label>
                        <input
                            type="text"
                            value={data.location}
                            onChange={(e) => setData('location', e.target.value)}
                            className={`${fieldClass} ${errors.location ? errorClass : ''}`}
                            placeholder="Online / Partner University"
                            maxLength={150}
                        />
                        {errors.location && <p className="mt-1 text-xs text-red-400">{errors.location}</p>}
                    </div>
                </div>

                <div className={sectionClass}>
                    <p className="text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:text-dark-text-secondary">
                        When it runs
                    </p>

                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label className={labelClass}>Day</label>
                            <input
                                type="date"
                                value={data.session_date}
                                onChange={(e) => setData('session_date', e.target.value)}
                                className={`${fieldClass} ${errors.session_date ? errorClass : ''}`}
                                list="programme-days"
                            />
                            <datalist id="programme-days">
                                {days.map((d) => (
                                    <option key={d} value={d} />
                                ))}
                            </datalist>
                            {errors.session_date && <p className="mt-1 text-xs text-red-400">{errors.session_date}</p>}
                            <p className={helpClass}>Blank = held away from the venue.</p>
                        </div>

                        <div>
                            <label className={labelClass}>Start</label>
                            <input
                                type="time"
                                value={data.start_time}
                                onChange={(e) => setData('start_time', e.target.value)}
                                className={`${fieldClass} ${errors.start_time ? errorClass : ''}`}
                            />
                            {errors.start_time && <p className="mt-1 text-xs text-red-400">{errors.start_time}</p>}
                        </div>

                        <div>
                            <label className={labelClass}>End</label>
                            <input
                                type="time"
                                value={data.end_time}
                                onChange={(e) => setData('end_time', e.target.value)}
                                className={`${fieldClass} ${errors.end_time ? errorClass : ''}`}
                            />
                            {errors.end_time && <p className="mt-1 text-xs text-red-400">{errors.end_time}</p>}
                        </div>
                    </div>

                    <div>
                        <label className={labelClass}>Grid column</label>
                        <div className="flex flex-wrap gap-2">
                            {Object.entries(slots).map(([value, label]) => (
                                <button
                                    key={value}
                                    type="button"
                                    onClick={() => setData('slot', data.slot === value ? '' : value)}
                                    className={`rounded-lg border px-3 py-1.5 text-xs font-medium transition-all ${
                                        data.slot === value
                                            ? 'border-primary-500/40 bg-primary-500/10 text-primary-600 dark:text-primary-300'
                                            : 'border-neutral-200 text-neutral-500 dark:border-white/10 dark:text-dark-text-secondary hover:border-neutral-300 dark:hover:border-white/20'
                                    }`}
                                >
                                    {label}
                                </button>
                            ))}
                            {data.slot && (
                                <button
                                    type="button"
                                    onClick={() => setData('slot', '')}
                                    className="rounded-lg px-2.5 py-1.5 text-xs font-medium text-neutral-400 hover:text-neutral-600 dark:hover:text-dark-text transition-colors"
                                >
                                    Auto
                                </button>
                            )}
                        </div>
                        <p className={helpClass}>
                            Auto picks the column from the start time — before 12:00, before 17:00, then evening.
                        </p>
                    </div>
                </div>

                <div className={sectionClass}>
                    <div className="flex items-center justify-between gap-4">
                        <p className="text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:text-dark-text-secondary">
                            Price, seats and access
                        </p>
                        <p className="text-xs text-neutral-500 dark:text-dark-text-secondary">
                            Attendees see:{' '}
                            <span className="font-semibold text-neutral-700 dark:text-dark-text">
                                {resolved.price === null
                                    ? `BDT ${Number(event?.ticket_price ?? 0).toLocaleString()} (event entry)`
                                    : resolved.price > 0
                                        ? `BDT ${resolved.price.toLocaleString()}`
                                        : 'Free'}
                            </span>
                            {' · '}
                            <span className="font-semibold text-neutral-700 dark:text-dark-text">
                                {resolved.capacity > 0 ? `${resolved.capacity} seats` : 'no seat limit'}
                            </span>
                        </p>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label className={labelClass}>Price (BDT)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                value={data.price}
                                onChange={(e) => setData('price', e.target.value)}
                                className={`${fieldClass} ${errors.price ? errorClass : ''}`}
                                placeholder={module ? `Module: ${Number(module.price ?? 0)}` : 'Event entry price'}
                            />
                            {errors.price && <p className="mt-1 text-xs text-red-400">{errors.price}</p>}
                            <p className={helpClass}>Blank follows the module.</p>
                        </div>

                        <div>
                            <label className={labelClass}>Seat limit</label>
                            <input
                                type="number"
                                min="1"
                                value={data.capacity}
                                onChange={(e) => setData('capacity', e.target.value)}
                                className={`${fieldClass} ${errors.capacity ? errorClass : ''}`}
                                placeholder={module?.capacity ? `Module: ${module.capacity}` : venue?.capacity ? `Hall: ${venue.capacity}` : 'No limit'}
                            />
                            {errors.capacity && <p className="mt-1 text-xs text-red-400">{errors.capacity}</p>}
                            <p className={helpClass}>Blank follows the module, then the hall.</p>
                        </div>

                        <div>
                            <label className={labelClass}>Access</label>
                            <select
                                value={data.access}
                                onChange={(e) => setData('access', e.target.value)}
                                className={`${fieldClass} ${errors.access ? errorClass : ''}`}
                            >
                                <option value={INHERIT}>
                                    Follow module{module ? ` (${module.access_label ?? module.access})` : ''}
                                </option>
                                <option value="open">Open registration</option>
                                <option value="limited">Limited seats</option>
                                <option value="invite_only">Invited only</option>
                                <option value="closed">Not bookable</option>
                            </select>
                            {errors.access && <p className="mt-1 text-xs text-red-400">{errors.access}</p>}
                            <p className={helpClass}>Not bookable still shows on the venue plan.</p>
                        </div>
                    </div>

                    {editing && session && (
                        <p className="text-xs text-neutral-500 dark:text-dark-text-secondary">
                            Currently {Number(session.effective_price ?? session.price ?? 0) > 0 ? `BDT ${Number(session.effective_price ?? session.price).toLocaleString()}` : 'free'} ·{' '}
                            {session.effective_capacity > 0
                                ? `${session.seats_left} of ${session.effective_capacity} seats left`
                                : 'no seat limit'}
                            {Number(session.seats_taken ?? 0) > 0 && ` · ${session.seats_taken} sold`}
                        </p>
                    )}
                </div>

                <div>
                    <label className={labelClass}>Description</label>
                    <textarea
                        rows={3}
                        value={data.description}
                        onChange={(e) => setData('description', e.target.value)}
                        className={`${fieldClass} resize-none ${errors.description ? errorClass : ''}`}
                        placeholder="Shown on the module page and the schedule card."
                    />
                    {errors.description && <p className="mt-1 text-xs text-red-400">{errors.description}</p>}
                </div>

                <div className="flex items-center justify-end gap-3 pt-2">
                    <button type="button" onClick={onClose} className="btn-secondary h-10 px-5 text-sm">
                        Cancel
                    </button>
                    <button type="submit" disabled={processing} className="btn-primary h-10 px-5 text-sm">
                        {processing ? 'Saving…' : editing ? 'Save room' : 'Add room'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}
