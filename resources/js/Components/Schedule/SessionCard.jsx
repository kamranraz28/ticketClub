import { Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { accessStyle, categoryStyle } from './programStyles';

const easeOut = [0.22, 1, 0.36, 1];

const fmtTime = (d) => (d ? new Date(d).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }) : '');

const CLOSED_ICON = 'M6 18L18 6M6 6l12 12';

/**
 * One scheduled slot inside a hall.
 *
 * Bookable rooms link straight into the guest checkout with the room already
 * chosen. Closed operational rooms (dining, command centre, VIP holding) stay
 * visible on the grid but are inert — the venue plan should be honest.
 */
export default function SessionCard({ session, eventUuid, compact = false }) {
    const style = categoryStyle(session.module?.category);
    // The resolved values, not the raw columns: a room that inherits its
    // module's price and access has nulls in both and is still fully bookable.
    const access = session.effective_access ?? 'open';
    const closed = access === 'closed';
    const full = session.is_full;
    const price = Number(session.effective_price ?? session.price ?? 0);
    const seatsLeft = session.seats_left;
    const taken = session.seats_taken ?? 0;
    const capacity = session.effective_capacity ?? 0;

    const filled = capacity > 0 ? Math.min(100, Math.round((taken / capacity) * 100)) : 0;
    const tight = seatsLeft !== null && seatsLeft > 0 && seatsLeft <= Math.max(10, capacity * 0.1);

    const body = (
        <div
            className={`relative h-full overflow-hidden rounded-2xl border bg-gradient-to-br p-4 transition-all duration-300 ${style.card} ${
                closed
                    ? 'opacity-70'
                    : 'hover:-translate-y-0.5 hover:shadow-xl hover:shadow-neutral-900/10 dark:hover:shadow-black/40 cursor-pointer'
            }`}
        >
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0 flex-1">
                    {session.module && (
                        <div className="mb-2 flex flex-wrap items-center gap-1.5">
                            <span className={`inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide ${style.chip}`}>
                                {session.module.code && <span className="opacity-70">M{session.module.code}</span>}
                                {style.label}
                            </span>
                            {!closed && access !== 'open' && (
                                <span className="rounded-full border border-neutral-300 dark:border-white/10 bg-white/70 dark:bg-white/[0.04] px-2 py-0.5 text-[10px] font-semibold text-neutral-600 dark:text-neutral-300">
                                    {accessStyle(access)}
                                </span>
                            )}
                        </div>
                    )}

                    <p className="text-sm font-bold leading-snug text-neutral-900 dark:text-white">
                        {session.title}
                    </p>

                    <div className="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-neutral-600 dark:text-neutral-300">
                        <span className="inline-flex items-center gap-1 font-semibold">
                            <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                <path strokeLinecap="round" strokeLinejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            {fmtTime(session.start_time)} – {fmtTime(session.end_time)}
                        </span>

                        {session.hall && (
                            <span className="inline-flex items-center gap-1">
                                <span className={`h-1.5 w-1.5 rounded-full ${style.dot}`} />
                                {session.hall}
                            </span>
                        )}
                    </div>
                </div>

                <div className="shrink-0 text-right">
                    {price > 0 && (
                        <span className="block text-sm font-extrabold text-neutral-900 dark:text-white">
                            BDT {price.toLocaleString()}
                        </span>
                    )}
                </div>
            </div>

            {/* Seat meter — the room's own capacity, not the event's. */}
            {!closed && !compact && capacity > 0 && (
                <div className="mt-3">
                    <div className="flex flex-wrap items-center justify-between gap-x-2 text-[11px] font-semibold sm:text-xs">
                        <span className={full ? 'text-red-600 dark:text-red-400' : tight ? 'text-amber-700 dark:text-amber-300' : 'text-neutral-500 dark:text-neutral-400'}>
                            {full
                                ? 'Room full'
                                : seatsLeft === null
                                    ? 'No seat limit'
                                    : `${seatsLeft} of ${capacity} seats left`}
                        </span>
                        <span className="text-neutral-400 dark:text-neutral-500">{taken} taken</span>
                    </div>
                    <div className="mt-1.5 h-1.5 overflow-hidden rounded-full bg-neutral-900/10 dark:bg-white/10">
                        <motion.div
                            initial={{ width: 0 }}
                            animate={{ width: `${filled}%` }}
                            transition={{ duration: 0.8, ease: easeOut }}
                            className={`h-full rounded-full ${
                                full ? 'bg-red-500' : tight ? 'bg-amber-500' : style.dot
                            }`}
                        />
                    </div>
                </div>
            )}

            {!closed && (
                <div className="mt-3 flex items-center justify-between border-t border-neutral-900/10 dark:border-white/[0.07] pt-2.5">
                    <span className={`text-xs font-bold ${full ? 'text-red-600 dark:text-red-400' : style.text}`}>
                        {full ? 'Join waiting list' : 'Reserve a seat →'}
                    </span>
                    {!full && (
                        <svg className="h-3.5 w-3.5 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                            <path strokeLinecap="round" strokeLinejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    )}
                </div>
            )}

            {closed && (
                <div className="mt-3 flex items-center gap-1.5 border-t border-neutral-900/10 dark:border-white/[0.07] pt-2.5 text-xs font-semibold text-neutral-500 dark:text-neutral-400">
                    <svg className="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                        <path strokeLinecap="round" strokeLinejoin="round" d={CLOSED_ICON} />
                    </svg>
                    Operational room — not bookable
                </div>
            )}
        </div>
    );

    if (closed) {
        return body;
    }

    const href = full
        ? appUrl(`/browse/${eventUuid}?focus=${session.id}`)
        : appUrl(`/browse/${eventUuid}/register?session=${session.id}`);

    return (
        <Link href={href} className="block h-full rounded-2xl focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
            {body}
        </Link>
    );
}
