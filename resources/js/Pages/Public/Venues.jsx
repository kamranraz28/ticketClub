import { Head, Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import PublicLayout from '../../Components/Layout/PublicLayout';

const easeOut = [0.22, 1, 0.36, 1];

const CAPACITY_TONE = [
    { min: 1500, ring: 'from-rose-500/25 to-primary-500/10', text: 'text-rose-700 dark:text-rose-300', label: 'Flagship' },
    { min: 800, ring: 'from-amber-500/25 to-orange-500/10', text: 'text-amber-800 dark:text-amber-300', label: 'Large' },
    { min: 400, ring: 'from-emerald-500/25 to-teal-500/10', text: 'text-emerald-700 dark:text-emerald-300', label: 'Medium' },
    { min: 150, ring: 'from-cyan-500/25 to-sky-500/10', text: 'text-cyan-700 dark:text-cyan-300', label: 'Specialist' },
    { min: 0, ring: 'from-violet-500/25 to-purple-500/10', text: 'text-violet-700 dark:text-violet-300', label: 'Intimate' },
];

const toneFor = (capacity) => CAPACITY_TONE.find((t) => capacity >= t.min) ?? CAPACITY_TONE.at(-1);

/**
 * BCFCC hall reference.
 *
 * Capacity is the published seated figure, which is what the booking system
 * enforces per room. Milky Way and the foyers have no published seat count and
 * are labelled as open floors rather than given a made-up number.
 */
export default function Venues({ venues, event }) {
    return (
        <PublicLayout>
            <Head title="Venue & Halls" />

            <section className="relative overflow-hidden pt-28 pb-10 sm:pt-32">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <motion.div
                        initial={{ opacity: 0, y: 22 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ duration: 0.6, ease: easeOut }}
                        className="relative overflow-hidden rounded-[2rem] border border-neutral-200 dark:border-white/[0.07] bg-white/80 dark:bg-white/[0.03] p-6 backdrop-blur-xl sm:p-10"
                    >
                        <div className="absolute -right-16 -top-20 h-64 w-64 rounded-full bg-emerald-500/12 blur-3xl" />
                        <div className="absolute -bottom-20 left-0 h-64 w-64 rounded-full bg-gold-400/12 blur-3xl" />

                        <div className="relative">
                            <span className="inline-flex items-center gap-2 rounded-full border border-emerald-500/25 bg-emerald-500/[0.08] px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                                Venue reference
                            </span>
                            <h1 className="mt-4 text-3xl font-extrabold tracking-tight text-neutral-900 dark:text-white sm:text-4xl lg:text-5xl">
                                {event?.venue_name ?? 'Bangladesh-China Friendship Conference Center'}{' '}
                                <span className="block bg-gradient-to-r from-emerald-600 via-gold-700 to-primary-600 bg-clip-text text-transparent dark:from-emerald-400 dark:via-gold-400 dark:to-primary-400">
                                    Halls, sizes and seating
                                </span>
                            </h1>
                            {event?.venue_address && (
                                <p className="mt-4 max-w-2xl text-sm leading-relaxed text-neutral-600 dark:text-neutral-300 sm:text-base">
                                    {event.venue_address}
                                </p>
                            )}

                            <div className="mt-6 flex flex-wrap gap-2.5">
                                <Link href={appUrl('/schedule')} className="btn-primary px-6 py-2.5 text-sm">
                                    See what runs where
                                </Link>
                                {event && (
                                    <Link href={appUrl(`/browse/${event.uuid}`)} className="btn-secondary px-6 py-2.5 text-sm">
                                        Book a room
                                    </Link>
                                )}
                            </div>
                        </div>
                    </motion.div>
                </div>
            </section>

            <section className="pb-20">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {venues?.map((venue, i) => {
                            const tone = venue.capacity ? toneFor(venue.capacity) : null;
                            return (
                                <motion.div
                                    key={venue.id}
                                    initial={{ opacity: 0, y: 24 }}
                                    animate={{ opacity: 1, y: 0 }}
                                    transition={{ delay: Math.min(i * 0.05, 0.35), duration: 0.5, ease: easeOut }}
                                    className="group relative overflow-hidden rounded-3xl border border-neutral-200 dark:border-white/[0.07] bg-white/80 dark:bg-white/[0.03] p-5 backdrop-blur transition-shadow duration-300 hover:shadow-xl hover:shadow-neutral-900/5 dark:hover:shadow-black/30"
                                >
                                    {tone && (
                                        <div className={`absolute inset-x-0 top-0 h-1 bg-gradient-to-r ${tone.ring}`} />
                                    )}

                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <h2 className="text-base font-extrabold tracking-tight text-neutral-900 dark:text-white">
                                                {venue.name}
                                            </h2>
                                            {venue.seating_style && (
                                                <p className="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">
                                                    {venue.seating_style}
                                                </p>
                                            )}
                                        </div>

                                        {venue.capacity ? (
                                            <div className="shrink-0 text-right">
                                                <p className={`text-2xl font-extrabold leading-none ${tone.text}`}>
                                                    {venue.capacity.toLocaleString()}
                                                </p>
                                                <p className="mt-1 text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                                                    {tone.label}
                                                </p>
                                            </div>
                                        ) : (
                                            <div className="shrink-0 text-right">
                                                <p className="text-2xl font-extrabold leading-none text-neutral-400 dark:text-neutral-500">
                                                    ∞</p>
                                                <p className="mt-1 text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                                                    Open floor
                                                </p>
                                            </div>
                                        )}
                                    </div>

                                    {venue.primary_allocation && (
                                        <p className="mt-3 inline-flex rounded-full border border-neutral-200 bg-neutral-100/70 px-2.5 py-1 text-xs font-bold text-neutral-700 dark:border-white/10 dark:bg-white/[0.04] dark:text-neutral-200">
                                            {venue.primary_allocation}
                                        </p>
                                    )}

                                    {venue.operational_use && (
                                        <p className="mt-3 text-sm leading-relaxed text-neutral-600 dark:text-neutral-300">
                                            {venue.operational_use}
                                        </p>
                                    )}

                                    {venue.zones?.length > 0 && (
                                        <div className="mt-4 rounded-2xl border border-neutral-200 dark:border-white/[0.07] bg-neutral-50 dark:bg-white/[0.02] p-3">
                                            <p className="mb-2 text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                                                Internal zoning
                                            </p>
                                            <ul className="space-y-1.5">
                                                {venue.zones.map((z) => (
                                                    <li key={z.code} className="flex gap-2 text-xs leading-snug">
                                                        <span className="mt-px flex h-5 w-5 shrink-0 items-center justify-center rounded bg-primary-500/15 text-[10px] font-extrabold text-primary-700 dark:text-primary-300">
                                                            {z.code}
                                                        </span>
                                                        <span className="text-neutral-600 dark:text-neutral-300">{z.use}</span>
                                                    </li>
                                                ))}
                                            </ul>
                                        </div>
                                    )}

                                    {venue.bookable_count > 0 && (
                                        <Link
                                            href={appUrl('/schedule')}
                                            className="mt-3 -mx-2 inline-flex min-h-[40px] items-center gap-1.5 rounded-lg px-2 text-xs font-bold text-primary-600 transition-colors hover:bg-neutral-900/[0.04] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40 dark:text-primary-400"
                                        >
                                            {venue.bookable_count} bookable session{venue.bookable_count === 1 ? '' : 's'}
                                            <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                                                <path strokeLinecap="round" strokeLinejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                            </svg>
                                        </Link>
                                    )}
                                </motion.div>
                            );
                        })}
                    </div>

                    <motion.p
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        transition={{ delay: 0.3, duration: 0.5 }}
                        className="mt-8 text-center text-xs text-neutral-500 dark:text-neutral-400"
                    >
                        Allocation is a proposed operational plan and remains subject to venue approval, stage and
                        booth layouts, fire and safety requirements, catering plans and accessibility provisions.
                    </motion.p>
                </div>
            </section>
        </PublicLayout>
    );
}
