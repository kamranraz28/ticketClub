import { Head, Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import PublicLayout from '../../Components/Layout/PublicLayout';
import SessionCard from '../../Components/Schedule/SessionCard';
import { accessStyle, categoryStyle } from '../../Components/Schedule/programStyles';

const easeOut = [0.22, 1, 0.36, 1];

const fmtDay = (d) => new Date(d).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
const fmtTime = (d) => (d ? new Date(d).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }) : '');

/**
 * One module strand: what it is, and every scheduled room that runs it.
 *
 * Grouped by day so a multi-session module (technical sessions run as seven
 * separate slots across three days) reads as a list of choices rather than one
 * undifferentiated wall of cards.
 */
export default function ModuleDetail({ module, event, allModules }) {
    const style = categoryStyle(module.category);
    const byDay = (module.sessions ?? []).reduce((acc, s) => {
        const key = s.session_date ?? 'other';
        (acc[key] = acc[key] ?? []).push(s);
        return acc;
    }, {});

    const bookable = (module.sessions ?? []).filter((s) => (s.effective_access ?? 'open') !== 'closed');
    const totalSeats = bookable.reduce((n, s) => n + (s.effective_capacity ?? 0), 0);
    const closed = bookable.filter((s) => s.is_full).length;

    return (
        <PublicLayout>
            <Head title={`${module.name} — ${event?.title ?? 'Programme'}`} />

            <section className="relative overflow-hidden pt-28 pb-10 sm:pt-32">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <Link
                        href={appUrl('/schedule')}
                        className="group -ml-2 mb-4 inline-flex min-h-[40px] items-center gap-1.5 rounded-lg px-2 text-sm font-medium text-neutral-600 transition-colors hover:bg-neutral-900/[0.04] hover:text-neutral-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40 dark:text-neutral-300 dark:hover:bg-white/[0.05] dark:hover:text-white"
                    >
                        <svg className="h-4 w-4 transition-transform group-hover:-translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                            <path strokeLinecap="round" strokeLinejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back to schedule
                    </Link>

                    <motion.div
                        initial={{ opacity: 0, y: 22 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ duration: 0.6, ease: easeOut }}
                        className="relative overflow-hidden rounded-[2rem] border border-neutral-200 dark:border-white/[0.07] bg-white/80 dark:bg-white/[0.03] p-6 backdrop-blur-xl sm:p-10"
                    >
                        <div className={`absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r ${style.card.split(' ')[0]}`} />
                        <div className="absolute -right-16 -top-16 h-56 w-56 rounded-full bg-primary-500/12 blur-3xl" />

                        <div className="relative">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className={`inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-bold uppercase tracking-wider ${style.chip}`}>
                                    {module.code && <span className="opacity-70">Module {module.code}</span>}
                                    {style.label}
                                </span>
                                <span className="rounded-full border border-neutral-300 dark:border-white/10 bg-white/70 dark:bg-white/[0.04] px-3 py-1 text-[11px] font-semibold text-neutral-600 dark:text-neutral-300">
                                    {accessStyle(module.access)}
                                </span>
                            </div>

                            <h1 className="mt-4 max-w-3xl text-3xl font-extrabold tracking-tight text-neutral-900 dark:text-white sm:text-4xl">
                                {module.name}
                            </h1>

                            {module.summary && (
                                <p className="mt-4 max-w-2xl text-sm leading-relaxed text-neutral-600 dark:text-neutral-300 sm:text-base">
                                    {module.summary}
                                </p>
                            )}

                            <div className="mt-6 flex flex-wrap gap-2.5">
                                {bookable.length > 0 && closed < bookable.length && (
                                    <Link href={appUrl(`/browse/${event.uuid}`)} className="btn-primary px-6 py-2.5 text-sm">
                                        Reserve a seat
                                    </Link>
                                )}
                                {event && (
                                    <Link href={appUrl('/schedule')} className="btn-secondary px-6 py-2.5 text-sm">
                                        Full hall plan
                                    </Link>
                                )}
                            </div>

                            <div className="mt-7 flex flex-wrap gap-6 border-t border-neutral-200 dark:border-white/[0.07] pt-5">
                                {[
                                    { label: 'Sessions', value: bookable.length },
                                    { label: 'Total seats', value: totalSeats.toLocaleString() },
                                    { label: 'Rooms full', value: closed },
                                ].map((s) => (
                                    <div key={s.label}>
                                        <p className="text-2xl font-extrabold text-neutral-900 dark:text-white">{s.value}</p>
                                        <p className="text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                                            {s.label}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </motion.div>
                </div>
            </section>

            <section className="pb-16">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="grid grid-cols-1 gap-8 lg:grid-cols-4">
                        <div className="space-y-8 lg:col-span-3">
                            {Object.keys(byDay).length === 0 && (
                                <p className="rounded-2xl border border-dashed border-neutral-300 dark:border-white/10 p-10 text-center text-sm text-neutral-600 dark:text-neutral-300">
                                    No sessions scheduled for this module yet.
                                </p>
                            )}

                            {Object.entries(byDay).map(([day, sessions], di) => (
                                <div key={day}>
                                    <h2 className="flex items-center gap-2 text-sm font-extrabold uppercase tracking-wider text-neutral-700 dark:text-neutral-200">
                                        <span className="h-4 w-1 rounded-full bg-gradient-to-b from-primary-500 to-rose-500" />
                                        {day === 'other' ? 'To be scheduled' : fmtDay(day)}
                                    </h2>

                                    <motion.div
                                        initial={{ opacity: 0, y: 16 }}
                                        animate={{ opacity: 1, y: 0 }}
                                        transition={{ delay: di * 0.08, duration: 0.45, ease: easeOut }}
                                        className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"
                                    >
                                        {sessions.map((s) => (
                                            <SessionCard key={s.id} session={s} eventUuid={event?.uuid} />
                                        ))}
                                    </motion.div>
                                </div>
                            ))}
                        </div>

                        {/* Other modules — a full 15-item list is desktop-only; on
                            phones it would sit after every session card and pin
                            96px of an already-short viewport when sticky. */}
                        <aside className="hidden lg:col-span-1 lg:block">
                            <div className="sticky top-24 rounded-3xl border border-neutral-200 dark:border-white/[0.07] bg-white/70 dark:bg-white/[0.02] p-4 backdrop-blur">
                                <p className="mb-3 text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                                    All {allModules?.length ?? 0} modules
                                </p>
                                <ul className="space-y-1">
                                    {allModules?.map((m) => {
                                        const s = categoryStyle(m.category);
                                        const active = m.id === module.id;
                                        return (
                                            <li key={m.id}>
                                                <Link
                                                    href={appUrl(`/modules/${m.slug}`)}
                                                    className={`flex items-start gap-2 rounded-xl px-2.5 py-2 text-xs transition-colors ${
                                                        active
                                                            ? 'bg-neutral-900/[0.06] font-bold text-neutral-900 dark:bg-white/[0.08] dark:text-white'
                                                            : 'text-neutral-600 hover:bg-neutral-100 dark:text-neutral-300 dark:hover:bg-white/[0.04]'
                                                    }`}
                                                >
                                                    <span className={`mt-1 h-1.5 w-1.5 shrink-0 rounded-full ${s.dot}`} />
                                                    <span className="leading-snug">
                                                        {m.code && <span className="mr-1 opacity-60">{m.code}</span>}
                                                        {m.name}
                                                    </span>
                                                </Link>
                                            </li>
                                        );
                                    })}
                                </ul>
                            </div>
                        </aside>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
