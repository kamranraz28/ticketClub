import { Link, useForm } from '@inertiajs/react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import PageBreadcrumb from '@/Components/UI/PageBreadcrumb';

const labelClass = 'block text-sm font-medium text-neutral-700 dark:text-dark-text mb-1.5';
const fieldClass = 'w-full input-field';
const errorClass = 'border-red-500/50 bg-red-500/5';
const helpClass = 'mt-1 text-xs text-neutral-500 dark:text-dark-text-secondary';

const SEATING_STYLES = [
    'Theatre',
    'Classroom',
    'Cabaret',
    'Banquet',
    'U-shape',
    'Boardroom',
    'Exhibition / open floor',
];

/** Zones are stored as [{code, use}] but typed as "CODE - use" lines, so the
 *  editor stays a textarea instead of a repeating field pair. */
const toZoneLines = (zones) =>
    (zones ?? []).map((zone) => `${zone.code} — ${zone.use}`).join('\n');

/**
 * Create or edit one shared hall.
 *
 * The capacity is the published seated figure, and the seat limit on a
 * scheduled room is only meaningful against it — so it is the one field here
 * that cannot be lowered below what is already sold, and the form says so
 * before the server refuses it. Everything else (name, allocation, zoning) is
 * descriptive: it is what the public hall guide and the schedule grid read.
 */
export default function Edit({ venue, maxSortOrder }) {
    const editing = Boolean(venue?.id);

    const { data, setData, post, put, processing, errors } = useForm({
        name: venue?.name ?? '',
        short_name: venue?.short_name ?? '',
        slug: venue?.slug ?? '',
        capacity: venue?.capacity ?? '',
        seating_style: venue?.seating_style ?? '',
        primary_allocation: venue?.primary_allocation ?? '',
        operational_use: venue?.operational_use ?? '',
        zone_lines: toZoneLines(venue?.zones),
        sort_order: venue?.sort_order ?? '',
    });

    const submit = (e) => {
        e.preventDefault();

        const options = { preserveScroll: true };

        if (editing) {
            put(appUrl(`/rooms/${venue.slug}`), options);
        } else {
            post(appUrl('/rooms'), options);
        }
    };

    return (
        <AppLayout>
            <div className="space-y-8">
                <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }}>
                    <PageBreadcrumb
                        items={[
                            { label: 'Rooms', href: appUrl('/rooms') },
                            { label: editing ? venue.name : 'New room' },
                        ]}
                        className="mb-4"
                    />

                    <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">
                        {editing ? 'Edit room' : 'New room'}
                    </h1>
                    <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1 max-w-2xl">
                        Rooms are shared by every event, so anything saved here is immediately available to the
                        schedule editor and visible on the public hall guide.
                    </p>
                </motion.div>

                <form onSubmit={submit} className="max-w-3xl space-y-6">
                    <div className="glass-card p-4 sm:p-6 space-y-5">
                        <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Identity</h2>

                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div className="sm:col-span-2">
                                <label className={labelClass}>Full name</label>
                                <input
                                    type="text"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    className={`${fieldClass} ${errors.name ? errorClass : ''}`}
                                    placeholder="Shangri-La Hall"
                                    autoFocus
                                />
                                {errors.name && <p className="mt-1 text-xs text-red-400">{errors.name}</p>}
                            </div>

                            <div>
                                <label className={labelClass}>Short name</label>
                                <input
                                    type="text"
                                    value={data.short_name}
                                    onChange={(e) => setData('short_name', e.target.value)}
                                    className={`${fieldClass} ${errors.short_name ? errorClass : ''}`}
                                    placeholder="SLH"
                                    maxLength={30}
                                />
                                {errors.short_name && <p className="mt-1 text-xs text-red-400">{errors.short_name}</p>}
                                <p className={helpClass}>Used on schedule cards and the public grid.</p>
                            </div>
                        </div>

                        <div>
                            <label className={labelClass}>URL slug</label>
                            <input
                                type="text"
                                value={data.slug}
                                onChange={(e) => setData('slug', e.target.value)}
                                className={`${fieldClass} ${errors.slug ? errorClass : ''}`}
                                placeholder={editing ? venue.slug : 'Leave blank to generate from the name'}
                            />
                            {errors.slug && <p className="mt-1 text-xs text-red-400">{errors.slug}</p>}
                            <p className={helpClass}>
                                {editing
                                    ? 'Leave blank to keep the current URL — scheduled rooms and published links point at it.'
                                    : 'Used as the room identifier on /rooms/{slug}. Generated from the name if left blank.'}
                            </p>
                        </div>
                    </div>

                    <div className="glass-card p-4 sm:p-6 space-y-5">
                        <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Size &amp; seating</h2>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className={labelClass}>Seated capacity</label>
                                <input
                                    type="number"
                                    min="1"
                                    value={data.capacity}
                                    onChange={(e) => setData('capacity', e.target.value)}
                                    className={`${fieldClass} ${errors.capacity ? errorClass : ''}`}
                                    placeholder="Leave blank for an open floor"
                                />
                                {errors.capacity && <p className="mt-1 text-xs text-red-400">{errors.capacity}</p>}
                                <p className={helpClass}>
                                    The published seated figure. Blank means an exhibition floor with no seat
                                    number — a room scheduled in it is limited only by its own cap.
                                </p>
                                {editing && (venue.sessions_count ?? 0) > 0 && (
                                    <p className="mt-1 text-xs text-neutral-500 dark:text-dark-text-secondary">
                                        {venue.bookable_sessions_count ?? 0} bookable room(s) currently use this hall.
                                        Lowering the capacity below the tickets already sold in them is refused.
                                    </p>
                                )}
                            </div>

                            <div>
                                <label className={labelClass}>Seating style</label>
                                <input
                                    type="text"
                                    list="seating-styles"
                                    value={data.seating_style}
                                    onChange={(e) => setData('seating_style', e.target.value)}
                                    className={`${fieldClass} ${errors.seating_style ? errorClass : ''}`}
                                    placeholder="Theatre"
                                />
                                <datalist id="seating-styles">
                                    {SEATING_STYLES.map((style) => (
                                        <option key={style} value={style} />
                                    ))}
                                </datalist>
                                {errors.seating_style && <p className="mt-1 text-xs text-red-400">{errors.seating_style}</p>}
                            </div>
                        </div>
                    </div>

                    <div className="glass-card p-4 sm:p-6 space-y-5">
                        <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">How it is used</h2>

                        <div>
                            <label className={labelClass}>Primary allocation</label>
                            <input
                                type="text"
                                value={data.primary_allocation}
                                onChange={(e) => setData('primary_allocation', e.target.value)}
                                className={`${fieldClass} ${errors.primary_allocation ? errorClass : ''}`}
                                placeholder="Main plenary for opening and closing"
                            />
                            {errors.primary_allocation && (
                                <p className="mt-1 text-xs text-red-400">{errors.primary_allocation}</p>
                            )}
                            <p className={helpClass}>The badge shown on the public hall guide.</p>
                        </div>

                        <div>
                            <label className={labelClass}>Operational notes</label>
                            <textarea
                                rows={3}
                                value={data.operational_use}
                                onChange={(e) => setData('operational_use', e.target.value)}
                                className={`${fieldClass} resize-none ${errors.operational_use ? errorClass : ''}`}
                                placeholder="Rigging points, load-in door width, stage build, catering hold…"
                            />
                            {errors.operational_use && (
                                <p className="mt-1 text-xs text-red-400">{errors.operational_use}</p>
                            )}
                        </div>

                        <div>
                            <label className={labelClass}>Internal zones</label>
                            <textarea
                                rows={5}
                                value={data.zone_lines}
                                onChange={(e) => setData('zone_lines', e.target.value)}
                                className={`${fieldClass} resize-none font-mono text-xs ${errors.zone_lines ? errorClass : ''}`}
                                placeholder={'A — Main entrance, sponsor welcome\nB — Workshop benches\nC — Quiet / green room'}
                            />
                            {errors.zone_lines && <p className="mt-1 text-xs text-red-400">{errors.zone_lines}</p>}
                            <p className={helpClass}>
                                One zone per line, as <span className="font-mono">CODE — use</span>. A line with
                                no code is lettered automatically. Leave empty for a hall that is not zoned.
                            </p>
                        </div>
                    </div>

                    <details className="glass-card p-4 sm:p-6 group">
                        <summary className="cursor-pointer text-sm font-medium text-neutral-600 dark:text-dark-text-secondary hover:text-primary-500 transition-colors select-none">
                            Advanced — list order
                        </summary>

                        <div className="mt-4 max-w-xs">
                            <label className={labelClass}>Order</label>
                            <input
                                type="number"
                                min="0"
                                value={data.sort_order}
                                onChange={(e) => setData('sort_order', e.target.value)}
                                className={`${fieldClass} ${errors.sort_order ? errorClass : ''}`}
                                placeholder={maxSortOrder}
                            />
                            {errors.sort_order && <p className="mt-1 text-xs text-red-400">{errors.sort_order}</p>}
                            <p className={helpClass}>
                                Lower sorts first on the public hall guide and in the schedule hall rows. New
                                rooms default to {maxSortOrder}.
                            </p>
                        </div>
                    </details>

                    <div className="flex items-center justify-end gap-3 pb-8">
                        <Link href={appUrl('/rooms')} className="btn-secondary h-10 px-6 text-sm">
                            Cancel
                        </Link>
                        <button type="submit" disabled={processing} className="btn-primary h-10 px-6 text-sm">
                            {processing ? 'Saving…' : editing ? 'Save room' : 'Add room'}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
