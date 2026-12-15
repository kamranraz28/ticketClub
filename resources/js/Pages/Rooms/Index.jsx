import { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import StatCard from '@/Components/UI/StatCard';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

/** Mirrors the capacity bands on the public hall guide, so the same hall reads the same way in both places. */
const CAPACITY_TONE = [
    { min: 1500, text: 'text-rose-700 dark:text-rose-300', label: 'Flagship' },
    { min: 800, text: 'text-amber-800 dark:text-amber-300', label: 'Large' },
    { min: 400, text: 'text-emerald-700 dark:text-emerald-300', label: 'Medium' },
    { min: 150, text: 'text-cyan-700 dark:text-cyan-300', label: 'Specialist' },
    { min: 0, text: 'text-violet-700 dark:text-violet-300', label: 'Intimate' },
];

const toneFor = (capacity) => CAPACITY_TONE.find((t) => capacity >= t.min) ?? CAPACITY_TONE.at(-1);

/**
 * The shared hall list.
 *
 * Rooms are reference data, not per-event rows: the same BCFCC hall serves
 * every event, and a scheduled room points at one. So the questions this page
 * answers are "which halls exist", "how big is each", and "what is already
 * booked in them" — the last one is what stops an admin from shortening a
 * capacity under live registrations or renaming a hall out from under a
 * published programme.
 */
export default function Index({ venues, filters, canEdit }) {
    const [search, setSearch] = useState(filters?.search ?? '');
    const [busy, setBusy] = useState(false);

    const searching = Boolean(filters?.search);

    const applySearch = () => {
        router.get(
            appUrl('/rooms'),
            search ? { search } : {},
            { preserveState: true, preserveScroll: true }
        );
    };

    const clearSearch = () => {
        setSearch('');
        router.get(appUrl('/rooms'), {}, { preserveState: true, preserveScroll: true });
    };

    /**
     * Reorder sends the complete list of slugs, not a pair to swap, so a room
     * that was filtered out of view is never silently dropped into a shared
     * sort_order.
     */
    const move = async (slug, delta) => {
        const order = venues.map((v) => v.slug);
        const from = order.indexOf(slug);
        const to = from + delta;

        if (from < 0 || to < 0 || to >= order.length) return;

        [order[from], order[to]] = [order[to], order[from]];

        setBusy(true);

        try {
            await router.put(
                appUrl('/rooms/reorder'),
                { order },
                { preserveState: true, preserveScroll: true }
            );
        } finally {
            setBusy(false);
        }
    };

    const remove = (venue) => {
        if (
            !confirm(
                venue.session_count > 0
                    ? `${venue.display_name} is running ${venue.session_count} scheduled room(s). Removing it is blocked — move those rooms to another hall first.\n\nTry anyway?`
                    : `Remove "${venue.display_name}" from the room list?`
            )
        ) {
            return;
        }

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = appUrl(`/rooms/${venue.slug}`);
        form.innerHTML = `<input type="hidden" name="_method" value="DELETE"><input type="hidden" name="_token" value="${csrf()}">`;
        document.body.appendChild(form);
        form.submit();
    };

    const totals = (venues ?? []).reduce(
        (acc, venue) => {
            acc.sessions += venue.sessions_count ?? 0;
            acc.tickets += venue.tickets_sold ?? 0;
            acc.open += venue.has_published_capacity ? 0 : 1;

            return acc;
        },
        { sessions: 0, tickets: 0, open: 0 }
    );

    return (
        <AppLayout>
            <div className="space-y-8">
                <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }}>
                    <div className="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
                        <div>
                            <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">Rooms</h1>
                            <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1 max-w-2xl">
                                The shared hall list every event draws from. A room here is a physical hall with
                                a published seated capacity — the schedule editor assigns them, and the public
                                hall guide reads the same records.
                            </p>
                        </div>

                        {canEdit && (
                            <Link href={appUrl('/rooms/create')} className="inline-flex items-center gap-2 btn-primary h-10 px-5 text-sm shrink-0">
                                <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M12 4v16m8-8H4" />
                                </svg>
                                New room
                            </Link>
                        )}
                    </div>
                </motion.div>

                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <StatCard label="Rooms" value={venues?.length ?? 0} variant="primary" />
                    <StatCard label="Scheduled rooms" value={totals.sessions} variant="blue" />
                    <StatCard label="Tickets in these rooms" value={totals.tickets.toLocaleString()} variant="green" />
                    <StatCard label="Open floors" value={totals.open} variant="amber" />
                </div>

                <div className="glass-card p-4 flex flex-wrap items-center gap-2">
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        onKeyDown={(e) => e.key === 'Enter' && applySearch()}
                        placeholder="Search name, short name or allocation…"
                        className="input-field flex-1 min-w-0 sm:min-w-[220px]"
                    />
                    <button onClick={applySearch} className="btn-primary h-10 px-5 text-sm">
                        Search
                    </button>
                    {searching && (
                        <button onClick={clearSearch} className="btn-secondary h-10 px-4 text-sm">
                            Clear
                        </button>
                    )}

                    {searching && (
                        <p className="w-full text-xs text-amber-700 dark:text-amber-300">
                            Reordering is off while a search is active — the submitted list has to be the
                            complete one, and this is only part of it.
                        </p>
                    )}
                </div>

                {!venues?.length ? (
                    <div className="flex flex-col items-center justify-center py-16 text-center glass-card p-10">
                        <div className="w-16 h-16 rounded-2xl bg-primary-500/10 border border-primary-500/20 flex items-center justify-center mb-4">
                            <svg className="w-8 h-8 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                                <path strokeLinecap="round" strokeLinejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5M9 10h.01M15 10h.01M9 14h.01M15 14h.01" />
                            </svg>
                        </div>
                        <h2 className="text-lg font-semibold text-neutral-900 dark:text-white mb-1">
                            {searching ? 'No rooms match that search' : 'No rooms yet'}
                        </h2>
                        <p className="text-sm text-neutral-500 dark:text-dark-text-secondary max-w-md mb-6">
                            {searching
                                ? 'Try the full name, the short label used on cards, or the allocation note.'
                                : 'Add the halls the events run in. Without a room, a scheduled block has nowhere to run and no capacity to enforce.'}
                        </p>
                        {!searching && canEdit && (
                            <Link href={appUrl('/rooms/create')} className="btn-primary h-10 px-5 text-sm">
                                Add the first room
                            </Link>
                        )}
                    </div>
                ) : (
                    <div className="space-y-3">
                        {venues.map((venue, i) => {
                            const tone = venue.capacity ? toneFor(venue.capacity) : null;
                            const inUse = (venue.sessions_count ?? 0) > 0;

                            return (
                                <motion.div
                                    key={venue.id}
                                    initial={{ opacity: 0, y: 12 }}
                                    animate={{ opacity: 1, y: 0 }}
                                    transition={{ delay: i * 0.03 }}
                                    className="glass-card p-5"
                                >
                                    <div className="flex flex-col lg:flex-row lg:items-start gap-5">
                                        <div className="flex-1 min-w-0 space-y-2.5">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h3 className="text-base font-bold text-neutral-900 dark:text-white">
                                                    {venue.name}
                                                </h3>
                                                {venue.short_name && (
                                                    <span className="rounded-md bg-black/5 dark:bg-white/[0.07] px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-300">
                                                        {venue.short_name}
                                                    </span>
                                                )}
                                                {inUse ? (
                                                    <span className="rounded-full border border-emerald-500/25 bg-emerald-500/10 px-2.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">
                                                        in the programme
                                                    </span>
                                                ) : (
                                                    <span className="rounded-full border border-neutral-300/60 px-2.5 py-0.5 text-[10px] font-semibold text-neutral-500 dark:text-neutral-400">
                                                        free
                                                    </span>
                                                )}
                                            </div>

                                            {venue.seating_style && (
                                                <p className="text-sm text-neutral-600 dark:text-neutral-300">
                                                    {venue.seating_style}
                                                </p>
                                            )}

                                            {venue.primary_allocation && (
                                                <span className="inline-flex rounded-full border border-neutral-200 bg-neutral-100/70 px-2.5 py-1 text-xs font-bold text-neutral-700 dark:border-white/10 dark:bg-white/[0.04] dark:text-neutral-200">
                                                    {venue.primary_allocation}
                                                </span>
                                            )}

                                            {venue.operational_use && (
                                                <p className="text-sm leading-relaxed text-neutral-600 dark:text-neutral-300">
                                                    {venue.operational_use}
                                                </p>
                                            )}

                                            {venue.zones?.length > 0 && (
                                                <div className="flex flex-wrap gap-1.5 pt-0.5">
                                                    {venue.zones.map((zone) => (
                                                        <span
                                                            key={zone.code}
                                                            title={zone.use}
                                                            className="inline-flex items-center gap-1.5 rounded-lg border border-neutral-200 dark:border-white/[0.07] px-2 py-0.5 text-[11px] text-neutral-600 dark:text-neutral-300"
                                                        >
                                                            <span className="font-extrabold text-primary-600 dark:text-primary-300">
                                                                {zone.code}
                                                            </span>
                                                            <span className="max-w-[9rem] sm:max-w-[16rem] truncate">{zone.use}</span>
                                                        </span>
                                                    ))}
                                                </div>
                                            )}
                                        </div>

                                        <div className="lg:w-64 shrink-0 space-y-3">
                                            <div className="flex items-baseline justify-between">
                                                <div className="text-right">
                                                    {venue.capacity ? (
                                                        <>
                                                            <p className={`text-2xl font-extrabold leading-none ${tone.text}`}>
                                                                {venue.capacity.toLocaleString()}
                                                            </p>
                                                            <p className="mt-1 text-[10px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-text-secondary">
                                                                {tone.label} · {venue.seating_style ? 'seats' : 'capacity'}
                                                            </p>
                                                        </>
                                                    ) : (
                                                        <>
                                                            <p className="text-2xl font-extrabold leading-none text-neutral-400 dark:text-neutral-500">
                                                                &infin;
                                                            </p>
                                                            <p className="mt-1 text-[10px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-text-secondary">
                                                                Open floor
                                                            </p>
                                                        </>
                                                    )}
                                                </div>

                                                <div className="text-left text-xs text-neutral-600 dark:text-neutral-300 space-y-0.5">
                                                    <p>
                                                        <span className="font-semibold tabular-nums">
                                                            {venue.sessions_count ?? 0}
                                                        </span>{' '}
                                                        scheduled room{(venue.sessions_count ?? 0) === 1 ? '' : 's'}
                                                    </p>
                                                    {(venue.bookable_sessions_count ?? 0) !== (venue.sessions_count ?? 0) && (
                                                        <p className="text-neutral-500 dark:text-neutral-400">
                                                            {venue.bookable_sessions_count} bookable
                                                        </p>
                                                    )}
                                                    <p className={venue.tickets_sold > 0 ? 'text-emerald-600 dark:text-emerald-400' : ''}>
                                                        <span className="font-semibold tabular-nums">
                                                            {(venue.tickets_sold ?? 0).toLocaleString()}
                                                        </span>{' '}
                                                        ticket{(venue.tickets_sold ?? 0) === 1 ? '' : 's'} sold
                                                    </p>
                                                </div>
                                            </div>

                                            {venue.events?.length > 0 && (
                                                <div>
                                                    <p className="text-[10px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-text-secondary mb-1.5">
                                                        Used by
                                                    </p>
                                                    <div className="flex flex-wrap gap-1.5">
                                                        {venue.events.map((event) => (
                                                            <Link
                                                                key={event.uuid}
                                                                href={appUrl(`/events/${event.uuid}/schedule`)}
                                                                className="inline-flex items-center min-h-8 rounded-lg bg-primary-500/10 border border-primary-500/20 px-2 text-[11px] font-medium text-primary-700 dark:text-primary-300 hover:bg-primary-500/20 transition-colors"
                                                            >
                                                                {event.title}
                                                            </Link>
                                                        ))}
                                                    </div>
                                                </div>
                                            )}

                                            {canEdit && (
                                                <div className="flex items-center gap-2 pt-1">
                                                    {!searching && (
                                                        <div className="flex items-center rounded-lg border border-neutral-300/60 dark:border-white/10 overflow-hidden">
                                                            <button
                                                                onClick={() => move(venue.slug, -1)}
                                                                disabled={busy || i === 0}
                                                                className="h-9 w-9 text-neutral-500 dark:text-neutral-400 hover:text-primary-500 disabled:opacity-30 disabled:hover:text-current transition-colors"
                                                                aria-label={`Move ${venue.name} up`}
                                                            >
                                                                <svg className="w-3.5 h-3.5 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M5 15l7-7 7 7" />
                                                                </svg>
                                                            </button>
                                                            <button
                                                                onClick={() => move(venue.slug, 1)}
                                                                disabled={busy || i === venues.length - 1}
                                                                className="h-9 w-9 text-neutral-500 dark:text-neutral-400 hover:text-primary-500 disabled:opacity-30 disabled:hover:text-current transition-colors border-l border-neutral-300/60 dark:border-white/10"
                                                                aria-label={`Move ${venue.name} down`}
                                                            >
                                                                <svg className="w-3.5 h-3.5 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M19 9l-7 7-7-7" />
                                                                </svg>
                                                            </button>
                                                        </div>
                                                    )}

                                                    <Link
                                                        href={appUrl(`/rooms/${venue.slug}/edit`)}
                                                        className="flex-1 inline-flex items-center justify-center gap-1.5 h-8 rounded-lg border border-neutral-300/60 dark:border-white/10 text-xs font-medium text-neutral-600 dark:text-neutral-300 hover:border-primary-500/40 hover:text-primary-500 transition-all"
                                                    >
                                                        <svg className="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                                            <path strokeLinecap="round" strokeLinejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                        </svg>
                                                        Edit
                                                    </Link>

                                                    <button
                                                        onClick={() => remove(venue)}
                                                        disabled={inUse}
                                                        title={inUse ? 'In use by the programme — move those rooms first' : 'Remove this room'}
                                                        className="h-8 w-8 rounded-lg border border-red-500/20 text-xs font-medium text-red-400 hover:bg-red-500/10 disabled:opacity-30 disabled:hover:bg-transparent transition-all"
                                                        aria-label={`Remove ${venue.name}`}
                                                    >
                                                        <svg className="w-3.5 h-3.5 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                                            <path strokeLinecap="round" strokeLinejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 2 0 00-1-1h-4a1 2 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </div>
                                            )}
                                        </div>
                                    </div>
                                </motion.div>
                            );
                        })}
                    </div>
                )}

                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 glass-card p-5">
                    <div>
                        <h3 className="text-sm font-semibold text-neutral-900 dark:text-white">Rooms are shared</h3>
                        <p className="text-xs text-neutral-500 dark:text-dark-text-secondary mt-0.5">
                            A room added here is immediately available to every event, and the public hall guide
                            at /venues picks it up too.
                        </p>
                    </div>
                    <a href={appUrl('/venues')} target="_blank" rel="noreferrer" className="btn-secondary h-10 px-5 text-sm shrink-0">
                        View the public guide
                    </a>
                </div>
            </div>
        </AppLayout>
    );
}
