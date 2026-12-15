import { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import PublicLayout from '../../Components/Layout/PublicLayout';
import ScheduleGrid from '../../Components/Schedule/ScheduleGrid';
import { categoryStyle } from '../../Components/Schedule/programStyles';

const easeOut = [0.22, 1, 0.36, 1];

const fmtRange = (start, end) => {
    if (!start) return '';
    const s = new Date(start);
    const e = end ? new Date(end) : null;
    const sameDay = e && s.toDateString() === e.toDateString();
    return sameDay
        ? s.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' })
        : `${s.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })} – ${e.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}`;
};

const fmtDateTime = (d) =>
    d
        ? new Date(d).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' }) +
          ' · ' +
          new Date(d).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' })
        : '';

/**
 * The public programme.
 *
 * Read-only on purpose — an attendee browses the hall plan, then books the
 * specific room they want from the event page. Module filtering is kept in the
 * URL so a filtered view can be linked and shared.
 */
export default function Schedule({ event, days, halls, slots, modules, preEvent, selectedModule }) {
    const [module, setModule] = useState(selectedModule ?? null);

    const filter = (slug) => {
        setModule(slug);

        // The grid filters client-side, so switching a chip must not wait on a
        // server round trip. Patch the query string in place instead: the link
        // stays shareable, but the grid updates on the next paint.
        const url = new URL(window.location.href);
        if (slug) url.searchParams.set('module', slug);
        else url.searchParams.delete('module');
        window.history.replaceState({}, '', url);
    };

    return (
        <PublicLayout>
            <Head title={`Schedule — ${event?.title ?? 'Programme'}`} />

            {/* Hero */}
            <section className="relative overflow-hidden pt-28 pb-10 sm:pt-32">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <motion.div
                        initial={{ opacity: 0, y: 22 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ duration: 0.6, ease: easeOut }}
                        className="relative overflow-hidden rounded-[2rem] border border-neutral-200 dark:border-white/[0.07] bg-white/80 dark:bg-white/[0.03] p-6 backdrop-blur-xl sm:p-10"
                    >
                        <div className="absolute -right-16 -top-16 h-64 w-64 rounded-full bg-primary-500/15 blur-3xl" />
                        <div className="absolute -bottom-20 -left-10 h-64 w-64 rounded-full bg-cyan-500/12 blur-3xl" />

                        <div className="relative">
                            <span className="inline-flex items-center gap-2 rounded-full border border-primary-500/25 bg-primary-500/[0.08] px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-primary-700 dark:text-primary-300">
                                <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-primary-500" />
                                Three-day hall-wise programme
                            </span>

                            <h1 className="mt-4 text-3xl font-extrabold tracking-tight text-neutral-900 dark:text-white sm:text-4xl lg:text-5xl">
                                {event?.title ?? 'Programme'}
                                <span className="block bg-gradient-to-r from-primary-600 via-gold-700 to-cyan-600 bg-clip-text text-transparent dark:from-primary-400 dark:via-gold-400 dark:to-cyan-400">
                                    Day, hall and seat
                                </span>
                            </h1>

                            <p className="mt-4 max-w-2xl text-sm leading-relaxed text-neutral-600 dark:text-neutral-300 sm:text-base">
                                {fmtRange(event?.start_date, event?.end_date)}
                                {event?.venue_name && (
                                    <>
                                        {' · '}
                                        <span className="font-semibold text-neutral-800 dark:text-neutral-100">
                                            {event.venue_name}
                                        </span>
                                    </>
                                )}
                            </p>

                            {event && (
                                <div className="mt-6 flex flex-wrap gap-2.5">
                                    <Link href={appUrl(`/browse/${event.uuid}`)} className="btn-primary px-6 py-2.5 text-sm">
                                        Browse modules
                                    </Link>
                                    <Link href={appUrl('/venues')} className="btn-secondary px-6 py-2.5 text-sm">
                                        Hall capacities
                                    </Link>
                                    <Link href={appUrl('/track-tickets')} className="btn-secondary px-6 py-2.5 text-sm">
                                        Track my tickets
                                    </Link>
                                </div>
                            )}
                        </div>
                    </motion.div>
                </div>
            </section>

            {/* Grid */}
            <section className="pb-16">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    {event ? (
                        <ScheduleGrid
                            days={days}
                            halls={halls}
                            slots={slots}
                            modules={modules}
                            eventUuid={event.uuid}
                            selectedModule={module}
                            onModuleChange={filter}
                        />
                    ) : (
                        <div className="rounded-3xl border border-dashed border-neutral-300 dark:border-white/10 p-12 text-center">
                            <p className="text-lg font-bold text-neutral-800 dark:text-white">No programme published yet</p>
                            <p className="mt-2 text-sm text-neutral-600 dark:text-neutral-300">
                                Check back soon — the hall-wise schedule will appear here.
                            </p>
                        </div>
                    )}

                    {/* Pre-event activity held away from BCFCC */}
                    {preEvent?.length > 0 && (
                        <motion.div
                            initial={{ opacity: 0, y: 18 }}
                            animate={{ opacity: 1, y: 0 }}
                            transition={{ duration: 0.5, ease: easeOut }}
                            className="mt-10"
                        >
                            <h2 className="text-lg font-extrabold tracking-tight text-neutral-900 dark:text-white">
                                Before the fest
                            </h2>
                            <p className="mt-1 text-sm text-neutral-600 dark:text-neutral-300">
                                These run online or at partner universities before the BCFCC days open on 5 November.
                                Times are shown in Bangladesh Standard Time (UTC+6).
                            </p>

                            <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                {preEvent.map((s) => {
                                    const style = categoryStyle(s.module?.category);
                                    return (
                                        <div key={s.id} className={`rounded-2xl border bg-gradient-to-br p-4 ${style.card}`}>
                                            <div className="flex flex-wrap items-center gap-1.5">
                                                {s.module && (
                                                    <span className={`inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase ${style.chip}`}>
                                                        <span className="opacity-70">M{s.module.code}</span> {style.label}
                                                    </span>
                                                )}
                                                <span className="rounded-full border border-neutral-300 dark:border-white/10 bg-white/70 dark:bg-white/[0.04] px-2 py-0.5 text-[10px] font-semibold text-neutral-600 dark:text-neutral-300">
                                                    {s.hall}
                                                </span>
                                            </div>
                                            <p className="mt-2.5 text-sm font-bold text-neutral-900 dark:text-white">{s.title}</p>
                                            <p className="mt-1 text-sm font-semibold text-neutral-600 dark:text-neutral-300">
                                                {fmtDateTime(s.start_time)}
                                            </p>
                                            {s.description && (
                                                <p className="mt-2 text-sm leading-relaxed text-neutral-600 dark:text-neutral-300">
                                                    {s.description}
                                                </p>
                                            )}
                                        </div>
                                    );
                                })}
                            </div>
                        </motion.div>
                    )}
                </div>
            </section>
        </PublicLayout>
    );
}
