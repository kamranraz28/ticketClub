import { useEffect, useState } from 'react';
import { useForm } from '@inertiajs/react';
import Modal from '@/Components/UI/Modal';

const labelClass = 'block text-sm font-medium text-neutral-700 dark:text-dark-text mb-1.5';
const fieldClass = 'w-full input-field';
const errorClass = 'border-red-500/50 bg-red-500/5';
const helpClass = 'mt-1 text-xs text-neutral-500 dark:text-dark-text-secondary';

/**
 * Add a block of rooms at once.
 *
 * A hall running an afternoon of short talks is the normal case, and making the
 * admin click "add room" twenty times to express it is how programmes end up
 * unpublished. Every row still becomes its own bookable room with its own seat
 * meter, so this saves keystrokes and nothing else.
 */
export default function BulkSessionPanel({ open, onClose, event, modules = [], venues = [], slots = {}, days = [] }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        module_id: '',
        venue_id: '',
        session_date: days[0] ?? '',
        slot: '',
        start_time: '',
        end_time: '',
        price: '',
        access: '',
        titles: [''],
    });

    useEffect(() => {
        if (!open) return;

        reset({
            module_id: '',
            venue_id: '',
            session_date: days[0] ?? '',
            slot: '',
            start_time: '',
            end_time: '',
            price: '',
            access: '',
            titles: [''],
        });
    }, [open, days, reset]);

    const setTitle = (index, value) =>
        setData(
            'titles',
            data.titles.map((t, i) => (i === index ? value : t))
        );

    const addRow = () => setData('titles', [...data.titles, '']);
    const removeRow = (index) => setData('titles', data.titles.filter((_, i) => i !== index));

    const filled = data.titles.map((t) => t.trim()).filter(Boolean);

    const submit = (e) => {
        e.preventDefault();

        post(appUrl(`/events/${event.uuid}/schedule/bulk`), {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                onClose?.();
            },
        });
    };

    return (
        <Modal open={open} onClose={onClose} size="2xl" title="Add a block of rooms">
            <form onSubmit={submit} className="space-y-5">
                <p className="text-sm text-neutral-500 dark:text-dark-text-secondary">
                    Every line below becomes its own bookable room in the same hall and the same day. Use the
                    single-room form when a session needs its own price or seat limit.
                </p>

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
                    </div>

                    <div>
                        <label className={labelClass}>Hall / room</label>
                        <select
                            value={data.venue_id}
                            onChange={(e) => setData('venue_id', e.target.value)}
                            className={`${fieldClass} ${errors.venue_id ? errorClass : ''}`}
                        >
                            <option value="">Away from the venue</option>
                            {venues.map((v) => (
                                <option key={v.id} value={v.id}>
                                    {v.short_name || v.name}
                                    {v.capacity ? ` — ${v.capacity} seats` : ''}
                                </option>
                            ))}
                        </select>
                        {errors.venue_id && <p className="mt-1 text-xs text-red-400">{errors.venue_id}</p>}
                    </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label className={labelClass}>Day</label>
                        <input
                            type="date"
                            value={data.session_date}
                            onChange={(e) => setData('session_date', e.target.value)}
                            className={`${fieldClass} ${errors.session_date ? errorClass : ''}`}
                        />
                        {errors.session_date && <p className="mt-1 text-xs text-red-400">{errors.session_date}</p>}
                    </div>

                    <div>
                        <label className={labelClass}>Start <span className="text-red-400">*</span></label>
                        <input
                            type="time"
                            value={data.start_time}
                            onChange={(e) => setData('start_time', e.target.value)}
                            className={`${fieldClass} ${errors.start_time ? errorClass : ''}`}
                            required
                        />
                        {errors.start_time && <p className="mt-1 text-xs text-red-400">{errors.start_time}</p>}
                    </div>

                    <div>
                        <label className={labelClass}>End <span className="text-red-400">*</span></label>
                        <input
                            type="time"
                            value={data.end_time}
                            onChange={(e) => setData('end_time', e.target.value)}
                            className={`${fieldClass} ${errors.end_time ? errorClass : ''}`}
                        />
                    </div>

                    <div>
                        <label className={labelClass}>Column</label>
                        <select
                            value={data.slot}
                            onChange={(e) => setData('slot', e.target.value)}
                            className={fieldClass}
                        >
                            <option value="">Auto from start time</option>
                            {Object.entries(slots).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </select>
                    </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label className={labelClass}>Price override (BDT)</label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            value={data.price}
                            onChange={(e) => setData('price', e.target.value)}
                            className={`${fieldClass} ${errors.price ? errorClass : ''}`}
                            placeholder="Follow the module"
                        />
                        {errors.price && <p className="mt-1 text-xs text-red-400">{errors.price}</p>}
                        <p className={helpClass}>Blank is the normal case — a whole block on one price.</p>
                    </div>

                    <div>
                        <label className={labelClass}>Access override</label>
                        <select
                            value={data.access}
                            onChange={(e) => setData('access', e.target.value)}
                            className={`${fieldClass} ${errors.access ? errorClass : ''}`}
                        >
                            <option value="">Follow the module</option>
                            <option value="open">Open registration</option>
                            <option value="limited">Limited seats</option>
                            <option value="invite_only">Invited only</option>
                            <option value="closed">Not bookable</option>
                        </select>
                        {errors.access && <p className="mt-1 text-xs text-red-400">{errors.access}</p>}
                    </div>
                </div>

                <div>
                    <label className={labelClass}>Room titles</label>
                    <div className="space-y-2">
                        {data.titles.map((title, i) => (
                            <div key={i} className="flex items-center gap-2">
                                <span className="w-6 shrink-0 text-center text-xs font-semibold tabular-nums text-neutral-400">
                                    {i + 1}
                                </span>
                                <input
                                    type="text"
                                    value={title}
                                    onChange={(e) => setTitle(i, e.target.value)}
                                    className={fieldClass}
                                    placeholder={`Session ${i + 1}`}
                                />
                                <button
                                    type="button"
                                    onClick={() => removeRow(i)}
                                    disabled={data.titles.length === 1}
                                    className="w-9 h-9 shrink-0 rounded-lg border border-neutral-200 dark:border-white/[0.07] text-neutral-400 hover:text-red-500 hover:border-red-500/30 transition-colors disabled:opacity-30 disabled:hover:text-neutral-400 disabled:hover:border-neutral-200 dark:disabled:hover:border-white/[0.07]"
                                    aria-label={`Remove line ${i + 1}`}
                                >
                                    <svg className="w-4 h-4 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        ))}
                    </div>
                    {errors.titles && <p className="mt-1 text-xs text-red-400">{errors.titles}</p>}
                    {errors['titles.0'] && <p className="mt-1 text-xs text-red-400">{errors['titles.0']}</p>}

                    <button
                        type="button"
                        onClick={addRow}
                        className="mt-3 inline-flex items-center gap-1.5 text-xs font-medium text-primary-500 hover:text-primary-400 transition-colors"
                    >
                        <svg className="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                            <path strokeLinecap="round" strokeLinejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Add another line
                    </button>
                </div>

                <div className="flex items-center justify-end gap-3 pt-2">
                    <button type="button" onClick={onClose} className="btn-secondary h-10 px-5 text-sm">
                        Cancel
                    </button>
                    <button type="submit" disabled={processing || filled.length === 0} className="btn-primary h-10 px-5 text-sm">
                        {processing
                            ? 'Adding…'
                            : filled.length > 1
                                ? `Add ${filled.length} rooms`
                                : 'Add room'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}
