import { useMemo, useState } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import SessionCard from './SessionCard';
import { categoryStyle } from './programStyles';

const easeOut = [0.22, 1, 0.36, 1];

export const SLOT_ORDER = ['morning', 'afternoon', 'evening', 'allday'];

export const SLOT_LABELS = {
    morning: 'Morning',
    afternoon: 'Afternoon',
    evening: 'Evening',
    allday: 'All day',
};

const SLOT_ICONS = {
    morning: 'M12 3v1.5M12 19.5V21M4.22 4.22l1.06 1.06M18.72 18.72l1.06 1.06M3 12h1.5M19.5 12H21M4.22 19.78l1.06-1.06M18.72 5.28l1.06-1.06M16 12a4 4 0 11-8 0 4 4 0 018 0z',
    afternoon: 'M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z',
    evening: 'M20.25 14.15v4.073a2.25 2.25 0 01-1.632 2.163l-1.32.377a1.803 1.803 0 11-.99-3.467l1.307-.373a.75.75 0 00.557-1.247V17.4A7.5 7.5 0 0116.5 10a7.5 7.5 0 11-7.5 7.5c1.522 0 2.96-.402 4.256-1.107l.494-.293z',
    allday: 'M3.75 12h16.5m-16.5 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m19.5 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0M2.25 6.75h19.5M2.25 17.25h19.5',
};

const fmtDay = (d, index) => {
    const date = new Date(`${d}T00:00:00`);
    return {
        weekday: date.toLocaleDateString('en-US', { weekday: 'short' }),
        label: date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }),
        full: `Day ${index + 1} · ${date.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' })}`,
    };
};

/**
 * The hall-wise programme grid.
 *
 * Rows are BCFCC halls in venue order, columns are the day's slots. On a phone
 * this becomes a stack of per-hall groups so a 4-column grid never has to
 * shrink below readable text. Optional module filtering is applied here rather
 * than server-side so switching a chip is instant.
 */
export default function ScheduleGrid({ days, halls, slots, modules = [], eventUuid, selectedModule, onModuleChange }) {
    const [day, setDay] = useState(selectedDay(days, selectedModule));
    const [showClosed, setShowClosed] = useState(false);

    const modulesBySlug = useMemo(
        () => Object.fromEntries((modules ?? []).map((m) => [m.slug, m])),
        [modules]
    );

    const activeModule = selectedModule ? modulesBySlug[selectedModule] : null;

    const visible = (list) =>
        (list ?? []).filter((s) => {
            if (activeModule && s.module?.slug !== activeModule.slug) return false;
            // effective_access, not access: a room that inherits a closed module
            // has a null access of its own and must still be treated as closed.
            if (!showClosed && (s.effective_access ?? 'open') === 'closed') return false;
            return true;
        });

    const dayCounts = useMemo(() => {
        const counts = {};
        (days ?? []).forEach((d) => {
            const row = slots?.[d] ?? {};
            counts[d] = SLOT_ORDER.reduce((n, k) => n + visible(row[k]).length, 0);
        });
        return counts;
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [days, slots, activeModule, showClosed]);

    if (!days?.length) {
        return (
            <div className="rounded-3xl border border-dashed border-neutral-300 dark:border-white/10 bg-white/60 dark:bg-white/[0.02] p-6 sm:p-10 text-center">
                <p className="text-neutral-600 dark:text-neutral-300">The programme has not been published yet.</p>
            </div>
        );
    }

    return (
        <div className="space-y-6">
            {/* Day tabs */}
            <div className="space-y-3">
                {/* Horizontally scrollable on phones, an even 3-up grid once
                    there is room, so every day card gets real estate. */}
                <div className="-mx-4 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:overflow-visible sm:px-0 [&::-webkit-scrollbar]:hidden">
                    <div role="group" aria-label="Festival day" className="flex gap-3 sm:grid sm:grid-cols-3">
                        {days.map((d, i) => {
                            const meta = fmtDay(d, i);
                            const active = d === day;
                            const count = dayCounts[d] ?? 0;

                            return (
                                <button
                                    key={d}
                                    type="button"
                                    aria-pressed={active}
                                    onClick={() => setDay(d)}
                                    className={`group relative min-w-[78vw] flex-1 overflow-hidden rounded-2xl border p-4 text-left transition-colors duration-200 sm:min-w-0 ${
                                        active
                                            ? 'border-primary-500/50 shadow-lg shadow-primary-500/10'
                                            : 'border-neutral-200 bg-white hover:border-neutral-300 dark:border-white/[0.08] dark:bg-white/[0.03] dark:hover:border-white/20'
                                    }`}
                                >
                                    {/* Shared-layout pill: slides between days instead of
                                        cross-fading, so switching feels physical. */}
                                    {active && (
                                        <motion.span
                                            layoutId="day-tab-pill"
                                            className="absolute inset-0 bg-primary-500/[0.08]"
                                            transition={{ type: 'spring', stiffness: 420, damping: 34 }}
                                        />
                                    )}

                                    <span className="relative flex items-start justify-between gap-3">
                                        <span className="min-w-0">
                                            <span
                                                className={`block text-[11px] font-bold uppercase tracking-[0.14em] ${
                                                    active
                                                        ? 'text-primary-600 dark:text-primary-400'
                                                        : 'text-neutral-500 dark:text-neutral-400'
                                                }`}
                                            >
                                                Day {i + 1}
                                            </span>
                                            <span className="mt-1.5 block truncate text-base font-extrabold tracking-tight text-neutral-900 dark:text-white">
                                                {meta.weekday}, {meta.label}
                                            </span>
                                            <span className="mt-1 block text-[11px] font-semibold text-neutral-500 dark:text-neutral-400">
                                                {count} session{count === 1 ? '' : 's'}
                                            </span>
                                        </span>

                                        {/* The tile repeats the "Day N" text that is
                                            already in the button's accessible name, so it
                                            is hidden from assistive tech. */}
                                        <span
                                            aria-hidden="true"
                                            className={`grid h-9 w-9 shrink-0 place-items-center rounded-xl text-sm font-black transition-colors ${
                                                active
                                                    ? 'bg-primary-500 text-white shadow-md shadow-primary-500/25'
                                                    : 'bg-neutral-900/[0.06] text-neutral-600 dark:bg-white/[0.08] dark:text-neutral-300'
                                            }`}
                                        >
                                            {i + 1}
                                        </span>
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                </div>

                <div className="flex flex-wrap items-center justify-end gap-2">
                    <button
                        type="button"
                        onClick={() => setShowClosed((v) => !v)}
                        aria-pressed={showClosed}
                        className={`inline-flex min-h-[44px] items-center gap-2.5 rounded-full border px-4 py-2.5 text-xs font-bold transition-colors ${
                            showClosed
                                ? 'border-primary-500/40 bg-primary-500/[0.08] text-primary-700 dark:text-primary-300'
                                : 'border-neutral-200 bg-white text-neutral-600 hover:border-neutral-300 dark:border-white/[0.08] dark:bg-white/[0.03] dark:text-neutral-300 dark:hover:border-white/20'
                        }`}
                    >
                        <span
                            className={`relative h-6 w-10 shrink-0 rounded-full transition-colors duration-200 ${
                                showClosed ? 'bg-primary-500' : 'bg-neutral-300 dark:bg-white/20'
                            }`}
                        >
                            <motion.span
                                className="absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow"
                                animate={{ x: showClosed ? 16 : 0 }}
                                transition={{ type: 'spring', stiffness: 520, damping: 34 }}
                            />
                        </span>
                        Show operational rooms
                    </button>
                </div>
            </div>

            {/* Module filter chips */}
            {modules?.length > 0 && (
                <div className="space-y-2">
                    <div className="flex items-center justify-between gap-3">
                        <p className="text-[11px] font-bold uppercase tracking-[0.14em] text-neutral-500 dark:text-neutral-400">
                            Filter by module
                        </p>
                        {selectedModule && (
                            <button
                                type="button"
                                onClick={() => onModuleChange?.(null)}
                                className="-ml-1.5 inline-flex min-h-[40px] items-center gap-1 rounded-lg px-1.5 text-[11px] font-bold text-neutral-500 transition-colors hover:bg-neutral-900/[0.05] hover:text-neutral-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40 dark:text-neutral-400 dark:hover:bg-white/[0.06] dark:hover:text-white"
                            >
                                <svg className="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                Clear filter
                            </button>
                        )}
                    </div>

                    <div className="-mx-4 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:px-0 [&::-webkit-scrollbar]:hidden">
                        <div className="flex w-max gap-1.5 sm:w-full sm:flex-wrap">
                            <button
                                onClick={() => onModuleChange?.(null)}
                                aria-pressed={!selectedModule}
                                className={`shrink-0 whitespace-nowrap rounded-full border px-4 py-2.5 text-xs font-bold transition-colors ${
                                    !selectedModule
                                        ? 'border-neutral-900 bg-neutral-900 text-white dark:border-white dark:bg-white dark:text-dark-bg'
                                        : 'border-neutral-200 bg-white text-neutral-600 hover:border-neutral-300 dark:border-white/[0.08] dark:bg-white/[0.03] dark:text-neutral-300 dark:hover:border-white/20'
                                }`}
                            >
                                All modules
                            </button>
                            {modules.map((m) => {
                                const style = categoryStyle(m.category);
                                const active = selectedModule === m.slug;
                                return (
                                    <button
                                        key={m.slug}
                                        onClick={() => onModuleChange?.(active ? null : m.slug)}
                                        aria-pressed={active}
                                        className={`inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border px-4 py-2.5 text-xs font-bold transition-colors ${
                                            active
                                                ? style.chip
                                                : 'border-neutral-200 bg-white text-neutral-600 hover:border-neutral-300 dark:border-white/[0.08] dark:bg-white/[0.03] dark:text-neutral-300 dark:hover:border-white/20'
                                        }`}
                                    >
                                        <span className={`h-1.5 w-1.5 rounded-full ${style.dot}`} />
                                        {m.code ? `M${m.code} ` : ''}{m.name}
                                    </button>
                                );
                            })}
                        </div>
                    </div>
                </div>
            )}

            {/* Grid */}
            <AnimatePresence mode="wait">
                <motion.div
                    key={`${day}-${selectedModule ?? 'all'}-${showClosed}`}
                    initial={{ opacity: 0, y: 12 }}
                    animate={{ opacity: 1, y: 0 }}
                    exit={{ opacity: 0, y: -8 }}
                    transition={{ duration: 0.35, ease: easeOut }}
                    className="space-y-4"
                >
                    <p className="text-sm font-semibold text-neutral-600 dark:text-neutral-300">
                        {fmtDay(day, days.indexOf(day)).full}
                        {activeModule && ` · ${activeModule.name}`}
                    </p>

                    {halls?.map((hall) => {
                        const row = slots?.[day] ?? {};
                        const cards = SLOT_ORDER.flatMap((k) =>
                            (row[k] ?? [])
                                .filter((s) => (s.hall ?? s.venue?.name) === (hall.name ?? hall.short_name))
                                .filter((s) => (activeModule ? s.module?.slug === activeModule.slug : true))
                                .filter((s) => (showClosed ? true : s.access !== 'closed'))
                        );

                        if (cards.length === 0) return null;

                        return (
                            <div
                                key={hall.id ?? hall.slug}
                                className="overflow-hidden rounded-3xl border border-neutral-200 dark:border-white/[0.07] bg-white/70 dark:bg-white/[0.02] backdrop-blur"
                            >
                                <div className="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-200 dark:border-white/[0.07] bg-neutral-100/60 dark:bg-white/[0.03] px-4 py-3">
                                    <div className="flex min-w-0 flex-1 items-center gap-2.5">
                                        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-primary-500 to-rose-500 text-white shadow-md">
                                            <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.9}>
                                                <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5M9 12h1.5m3-5.25H15m-3 5.25H15m-6 5.25h1.5m3-5.25H15M9 18h1.5" />
                                            </svg>
                                        </span>
                                        <div className="min-w-0">
                                            <p className="text-sm font-extrabold text-neutral-900 dark:text-white">
                                                {hall.name ?? hall.short_name}
                                            </p>
                                            <p className="text-xs leading-snug text-neutral-500 dark:text-neutral-400">
                                                {hall.primary_allocation}
                                            </p>
                                        </div>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-2">
                                        {hall.capacity ? (
                                            <span className="inline-flex items-center gap-1 rounded-full border border-neutral-300 dark:border-white/10 bg-white dark:bg-white/[0.05] px-2.5 py-1 text-[11px] font-bold text-neutral-600 dark:text-neutral-300">
                                                <svg className="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                                </svg>
                                                {hall.capacity.toLocaleString()} seats
                                            </span>
                                        ) : (
                                            <span className="rounded-full border border-neutral-300 dark:border-white/10 bg-white dark:bg-white/[0.05] px-2.5 py-1 text-[11px] font-bold text-neutral-500 dark:text-neutral-400">
                                                Exhibition floor
                                            </span>
                                        )}
                                    </div>
                                </div>

                                {/* Desktop: one column per slot. Mobile: stacked groups. */}
                                <div className="hidden gap-3 p-4 lg:grid lg:grid-cols-3">
                                    {SLOT_ORDER.map((key) => {
                                        const items = (slots?.[day]?.[key] ?? []).filter(
                                            (s) => (s.hall ?? s.venue?.name) === (hall.name ?? hall.short_name)
                                        ).filter((s) => (activeModule ? s.module?.slug === activeModule.slug : true))
                                          .filter((s) => (showClosed ? true : s.access !== 'closed'));

                                        return (
                                            <div key={key} className="flex flex-col">
                                                <p className="mb-2 flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                                                    <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.9}>
                                                        <path strokeLinecap="round" strokeLinejoin="round" d={SLOT_ICONS[key]} />
                                                    </svg>
                                                    {SLOT_LABELS[key]}
                                                </p>
                                                <div className="space-y-3">
                                                    {items.length === 0 ? (
                                                        <p className="rounded-xl border border-dashed border-neutral-200 dark:border-white/10 px-3 py-4 text-center text-[11px] text-neutral-400 dark:text-neutral-500">
                                                            —
                                                        </p>
                                                    ) : (
                                                        items.map((s) => <SessionCard key={s.id} session={s} eventUuid={eventUuid} />)
                                                    )}
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>

                                <div className="space-y-3 p-4 lg:hidden">
                                    {SLOT_ORDER.map((key) => {
                                        const items = (slots?.[day]?.[key] ?? []).filter(
                                            (s) => (s.hall ?? s.venue?.name) === (hall.name ?? hall.short_name)
                                        ).filter((s) => (activeModule ? s.module?.slug === activeModule.slug : true))
                                          .filter((s) => (showClosed ? true : s.access !== 'closed'));

                                        if (items.length === 0) return null;

                                        return (
                                            <div key={key}>
                                                <p className="mb-2 flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                                                    <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.9}>
                                                        <path strokeLinecap="round" strokeLinejoin="round" d={SLOT_ICONS[key]} />
                                                    </svg>
                                                    {SLOT_LABELS[key]}
                                                </p>
                                                <div className="space-y-3">
                                                    {items.map((s) => <SessionCard key={s.id} session={s} eventUuid={eventUuid} />)}
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            </div>
                        );
                    })}
                </motion.div>
            </AnimatePresence>
        </div>
    );
}

function selectedDay(days, selectedModule) {
    return days?.[0] ?? null;
}
