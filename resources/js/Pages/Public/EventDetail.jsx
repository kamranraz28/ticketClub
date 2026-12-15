import { useState } from 'react';
import { Link, Head, router, usePage } from '@inertiajs/react';
import { motion, AnimatePresence } from 'framer-motion';
import EventCover, { eventTypeLabel } from '../../Components/Events/EventCover';
import PublicLayout from '../../Components/Layout/PublicLayout';
import ScheduleGrid from '../../Components/Schedule/ScheduleGrid';
import { accessStyle, categoryStyle } from '../../Components/Schedule/programStyles';

const easeOut = [0.22, 1, 0.36, 1];

const INFO_META = [
    { key: 'date', icon: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 002-2z', tint: 'text-primary-600 dark:text-primary-400' },
    { key: 'time', icon: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', tint: 'text-amber-600 dark:text-gold-400' },
    { key: 'venue', icon: 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z', tint: 'text-blue-600 dark:text-blue-400' },
    { key: 'capacity', icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z', tint: 'text-green-600 dark:text-green-400' },
];

const TABS = [
    { key: 'modules', label: 'Modules' },
    { key: 'schedule', label: 'Hall-wise schedule' },
    { key: 'about', label: 'About' },
];

export default function EventDetail({ event, isFull, availableSpots, schedule }) {
    const { errors } = usePage().props;
    const [tab, setTab] = useState(() => (errors.event_session_id ? 'schedule' : 'modules'));

    const fmtDate = (d) => (d ? new Date(d).toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }) : '');

    const handleRegister = () => router.get(appUrl(`/browse/${event.uuid}/register`));
    const selectCategory = (categoryId) => router.get(appUrl(`/browse/${event.uuid}/register?category=${categoryId}`));
    const categoryRows = [...(event.category_prices || [])]
        .sort((a, b) => (a.category?.sort_order ?? 0) - (b.category?.sort_order ?? 0));

    const bookingClosed = event.registration_deadline ? new Date(event.registration_deadline) < new Date() : false;
    const eventDays = (() => {
        if (!event.start_date || !event.end_date) return 1;
        const start = new Date(event.start_date);
        const end = new Date(event.end_date);
        start.setHours(0, 0, 0, 0);
        end.setHours(0, 0, 0, 0);
        return Math.max(1, Math.round((end - start) / 86400000) + 1);
    })();
    const hasSchedule = (schedule?.slots && Object.keys(schedule.slots).length > 0) || (schedule?.days?.length ?? 0) > 0;
    const bookableSessions = (event.sessions ?? []).filter((s) => s.access !== 'closed');
    const openRooms = bookableSessions.filter((s) => !s.is_full).length;

    const infoCards = [
        { label: 'Date', value: fmtDate(event.start_date), icon: INFO_META[0].icon, tint: INFO_META[0].tint },
        { label: 'Runs', value: `${eventDays} day${eventDays === 1 ? '' : 's'}`, icon: INFO_META[1].icon, tint: INFO_META[1].tint },
        { label: 'Venue', value: event.venue_name || '—', icon: INFO_META[2].icon, tint: INFO_META[2].tint },
        {
            label: 'Rooms open',
            value: openRooms > 0 ? `${openRooms} of ${bookableSessions.length}` : isFull ? 'Full' : 'Closed',
            icon: INFO_META[3].icon,
            tint: INFO_META[3].tint,
            highlight: openRooms === 0,
        },
    ];

    return (
        <PublicLayout>
            <Head title={event?.title ?? 'Event'} />

            <div className="mx-auto max-w-6xl px-4 pt-28 pb-20 sm:px-6 sm:pt-32 lg:px-8">
                <motion.div initial={{ opacity: 0, y: 24 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.6, ease: easeOut }}>
                    <motion.div initial={{ opacity: 0, x: -14 }} animate={{ opacity: 1, x: 0 }} transition={{ delay: 0.1, duration: 0.5 }}>
                        <Link href={appUrl('/browse')} className="group -ml-2 mb-4 inline-flex min-h-[40px] items-center gap-1.5 rounded-lg px-2 text-sm text-neutral-500 transition-colors hover:bg-neutral-900/[0.04] hover:text-neutral-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40 dark:text-white/40 dark:hover:bg-white/[0.05] dark:hover:text-white/70">
                            <svg className="h-4 w-4 transition-transform duration-200 group-hover:-translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                <path strokeLinecap="round" strokeLinejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                            Back to events
                        </Link>
                    </motion.div>

                    {/* Cover */}
                    <motion.div
                        initial={{ opacity: 0, scale: 0.98 }}
                        animate={{ opacity: 1, scale: 1 }}
                        transition={{ delay: 0.12, duration: 0.6, ease: easeOut }}
                        className="relative mb-6 aspect-[4/3] overflow-hidden rounded-2xl border border-neutral-200 dark:border-white/[0.07] sm:mb-8 sm:aspect-[21/9]"
                    >
                        <EventCover event={event} />
                        <div className="absolute inset-0 bg-gradient-to-t from-dark-bg via-dark-bg/20 to-transparent" />
                        <div className="absolute bottom-0 left-0 right-0 p-5 sm:p-8">
                            <span className="mb-3 inline-flex items-center gap-2 rounded-full border border-white/10 bg-neutral-900/60 px-3.5 py-1.5 text-[11px] font-semibold text-white/80 backdrop-blur">
                                <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-gold-400" />
                                {eventTypeLabel(event.event_type)}
                            </span>
                            <h1 className="text-xl font-extrabold leading-tight text-white sm:text-3xl lg:text-4xl">{event.title}</h1>
                        </div>
                    </motion.div>

                    {/* Info cards */}
                    <motion.div
                        initial={{ opacity: 0, y: 20 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ delay: 0.2, duration: 0.6, ease: easeOut }}
                        className="mb-8 grid grid-cols-1 gap-3 min-[420px]:grid-cols-2 sm:grid-cols-4 sm:gap-4"
                    >
                        {infoCards.map((info) => (
                            <div key={info.label} className="group rounded-2xl border border-neutral-200 bg-white p-4 backdrop-blur transition-all duration-300 hover:-translate-y-0.5 hover:border-neutral-300 dark:border-white/[0.07] dark:bg-white/[0.03] dark:hover:border-white/15">
                                <span className={`mb-2 flex h-8 w-8 items-center justify-center rounded-lg bg-white transition-transform duration-300 group-hover:scale-110 dark:bg-white/[0.04] ${info.tint}`}>
                                    <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.8}>
                                        <path strokeLinecap="round" strokeLinejoin="round" d={info.icon} />
                                    </svg>
                                </span>
                                <p className="text-[11px] uppercase tracking-wide text-neutral-500 dark:text-white/30">{info.label}</p>
                                <p className={`mt-0.5 text-sm font-medium ${info.highlight ? 'text-amber-700 dark:text-amber-400' : 'text-neutral-800 dark:text-white/80'}`}>{info.value}</p>
                            </div>
                        ))}
                    </motion.div>

                    {/* Ticket categories */}
                    <motion.div
                        initial={{ opacity: 0, y: 20 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ delay: 0.28, duration: 0.6, ease: easeOut }}
                        className="mb-8 rounded-2xl border border-neutral-200 bg-white p-5 backdrop-blur dark:border-white/[0.07] dark:bg-white/[0.03]"
                    >
                        <div className="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <p className="text-[11px] font-bold uppercase tracking-[0.18em] text-neutral-500 dark:text-white/35">Ticket categories</p>
                                <h2 className="mt-1 text-xl font-extrabold text-neutral-900 dark:text-white">Choose your pass</h2>
                            </div>
                            {event.registration_deadline && (
                                <p className="text-xs text-neutral-500 dark:text-white/40">Booking closes {fmtDate(event.registration_deadline)}</p>
                            )}
                        </div>

                        {isFull && (
                            <div className="mt-4 rounded-xl border border-amber-500/20 bg-amber-500/10 px-4 py-3 text-sm font-medium text-amber-700 dark:text-amber-400">
                                This event is full.
                            </div>
                        )}

                        <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            {categoryRows.map((row) => {
                                const benefits = row.benefits ?? {};
                                const soldOut = isFull || row.is_full;
                                const closed = bookingClosed;
                                const included = [
                                    ['Gift pack', benefits.gift_pack],
                                    ['Festival T-shirt', benefits.tshirt],
                                    ['Snacks & lunch', benefits.meals],
                                    [
                                        'Program access',
                                        benefits.program_access === 'all'
                                            ? 'All programs'
                                            : benefits.program_access === 'selected'
                                                ? 'Selected programs*'
                                                : '—',
                                    ],
                                    ['Dinner with special guests', benefits.vip_dinner],
                                ];

                                return (
                                    <div
                                        key={row.id}
                                        className={`flex flex-col rounded-2xl border p-4 ${
                                            soldOut || closed
                                                ? 'border-neutral-200 bg-neutral-50/70 dark:border-white/[0.06] dark:bg-white/[0.01]'
                                                : 'border-neutral-200 bg-neutral-50/70 hover:border-primary-400/50 dark:border-white/[0.07] dark:bg-white/[0.02]'
                                        }`}
                                    >
                                        <div className="flex items-start justify-between gap-2">
                                            <div>
                                                <p className="text-[11px] font-bold uppercase tracking-wide text-neutral-500 dark:text-white/35">{row.category?.name || 'Category'}</p>
                                                {Number(row.current_price ?? row.price ?? 0) > 0 && (
                                                    <p className="mt-1 bg-gradient-to-r from-primary-600 to-gold-700 bg-clip-text text-2xl font-extrabold text-transparent dark:from-primary-400 dark:to-gold-400">
                                                        BDT {Number(row.current_price ?? row.price).toLocaleString()}
                                                    </p>
                                                )}
                                            </div>
                                        </div>

                                        <div className="mt-3 space-y-1.5">
                                            {included.map(([label, value]) => {
                                                const yes = value === true || (typeof value === 'string' && value !== '—');
                                                return (
                                                    <div key={label} className="flex items-center justify-between gap-2 text-xs">
                                                        <span className="text-neutral-600 dark:text-white/50">{label}</span>
                                                        <span className={yes ? 'font-semibold text-emerald-600 dark:text-emerald-400' : 'text-neutral-400 dark:text-white/25'}>
                                                            {typeof value === 'string' ? value : yes ? 'Included' : '—'}
                                                        </span>
                                                    </div>
                                                );
                                            })}
                                        </div>

                                        {benefits.note && (
                                            <p className="mt-2 text-[10px] leading-relaxed text-neutral-500 dark:text-white/35">{benefits.note}</p>
                                        )}

                                        <div className="mt-auto pt-4">
                                            {soldOut ? (
                                                <div className="rounded-xl border border-neutral-300/60 px-3 py-2 text-center text-xs font-semibold text-neutral-500 dark:border-white/10 dark:text-white/35">Sold out</div>
                                            ) : closed ? (
                                                <div className="rounded-xl border border-neutral-300/60 px-3 py-2 text-center text-xs font-semibold text-neutral-500 dark:border-white/10 dark:text-white/35">Booking closed</div>
                                            ) : (
                                                <button
                                                    onClick={() => selectCategory(row.guest_category_id)}
                                                    className="btn-primary w-full px-4 py-2.5 text-sm"
                                                >
                                                    Select {row.category?.name || 'pass'}
                                                </button>
                                            )}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>

                        {categoryRows.length === 0 && (
                            <div className="mt-4 flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <p className="text-sm text-neutral-600 dark:text-white/40">No ticket categories are configured yet.</p>
                                {!bookingClosed && (
                                    <button onClick={handleRegister} className="btn-primary px-6 py-3 text-sm">Register now</button>
                                )}
                            </div>
                        )}
                    </motion.div>

                    {/* Tabs */}
                    <div className="mb-6 flex flex-wrap gap-1.5 border-b border-neutral-200 pb-px dark:border-white/[0.07]">
                        {TABS.filter((t) => t.key !== 'schedule' || hasSchedule).map((t) => (
                            <button
                                key={t.key}
                                onClick={() => setTab(t.key)}
                                className={`relative rounded-t-xl px-4 py-2.5 text-sm font-bold transition-colors ${
                                    tab === t.key
                                        ? 'text-primary-600 dark:text-primary-400'
                                        : 'text-neutral-600 hover:text-neutral-900 dark:text-neutral-300 dark:hover:text-white'
                                }`}
                            >
                                {t.label}
                                {t.key === 'modules' && event.modules?.length > 0 && (
                                    <span className="ml-1.5 rounded-full bg-neutral-900/[0.06] px-1.5 py-0.5 text-[10px] dark:bg-white/[0.08]">
                                        {event.modules.length}
                                    </span>
                                )}
                                {tab === t.key && (
                                    <motion.span
                                        layoutId="event-tab-underline"
                                        className="absolute inset-x-2 -bottom-px h-0.5 rounded-full bg-gradient-to-r from-primary-500 to-gold-400"
                                    />
                                )}
                            </button>
                        ))}
                    </div>

                    <AnimatePresence mode="wait">
                        {/* ---------------- Modules ---------------- */}
                        {tab === 'modules' && (
                            <motion.div
                                key="modules"
                                initial={{ opacity: 0, y: 14 }}
                                animate={{ opacity: 1, y: 0 }}
                                exit={{ opacity: 0, y: -8 }}
                                transition={{ duration: 0.3, ease: easeOut }}
                                className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"
                            >
                                {event.modules?.map((m, i) => {
                                    const style = categoryStyle(m.category);
                                    const sessions = (event.sessions ?? []).filter(
                                        (s) => s.module_id === m.id && s.access !== 'closed'
                                    );
                                    const free = sessions.filter((s) => !s.is_full).length;
                                    const seats = sessions.reduce((n, s) => n + (s.effective_capacity ?? 0), 0);

                                    return (
                                        <motion.div
                                            key={m.id}
                                            initial={{ opacity: 0, y: 18 }}
                                            animate={{ opacity: 1, y: 0 }}
                                            transition={{ delay: Math.min(i * 0.04, 0.4), duration: 0.45, ease: easeOut }}
                                        >
                                            {/* A plain white card rather than the per-category
                                                tint: on the schedule those colours separate
                                                parallel sessions, but here the cards sit in one
                                                grid and read as a set. The category colour
                                                stays on the chip and the open/closed badge,
                                                where it still carries meaning. */}
                                            <Link
                                                href={appUrl(`/modules/${m.slug}`)}
                                                className="group flex h-full flex-col rounded-2xl border border-neutral-200 bg-white p-4 transition-all duration-300 hover:-translate-y-0.5 hover:border-neutral-300 hover:shadow-xl hover:shadow-neutral-900/10 dark:border-white/10 dark:bg-dark-surface dark:hover:border-white/20 dark:hover:shadow-black/40"
                                            >
                                                <div className="flex items-start justify-between gap-2">
                                                    <span className={`inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase ${style.chip}`}>
                                                        {m.code && <span>M{m.code}</span>}
                                                        {style.label}
                                                    </span>
                                                    {m.access !== 'open' && (
                                                        <span className="rounded-full border border-neutral-300 bg-white/70 px-2 py-0.5 text-[10px] font-semibold text-neutral-600 dark:border-white/10 dark:bg-white/[0.04] dark:text-neutral-300">
                                                            {accessStyle(m.access)}
                                                        </span>
                                                    )}
                                                </div>

                                                <p className="mt-2.5 text-sm font-bold leading-snug text-neutral-900 dark:text-white">
                                                    {m.name}
                                                </p>
                                                {m.summary && (
                                                    <p className="mt-1.5 line-clamp-2 text-xs leading-relaxed text-neutral-600 dark:text-neutral-300">
                                                        {m.summary}
                                                    </p>
                                                )}

                                                <div className="mt-auto flex flex-wrap items-center justify-between gap-x-2 pt-3 text-xs font-semibold">
                                                    <span className="text-neutral-600 dark:text-neutral-300">
                                                        {sessions.length} room{sessions.length === 1 ? '' : 's'}
                                                        {seats > 0 && ` · ${seats.toLocaleString()} seats`}
                                                    </span>
                                                    <span className={free > 0 ? style.text : 'text-neutral-400 dark:text-neutral-500'}>
                                                        {free > 0 ? `${free} open` : 'Full'}
                                                    </span>
                                                </div>
                                            </Link>
                                        </motion.div>
                                    );
                                })}
                            </motion.div>
                        )}

                        {/* ---------------- Hall-wise schedule ---------------- */}
                        {tab === 'schedule' && hasSchedule && (
                            <motion.div
                                key="schedule"
                                initial={{ opacity: 0, y: 14 }}
                                animate={{ opacity: 1, y: 0 }}
                                exit={{ opacity: 0, y: -8 }}
                                transition={{ duration: 0.3, ease: easeOut }}
                            >
                                {errors.event_session_id && (
                                    <div className="mb-4 rounded-xl border border-red-500/20 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-400">
                                        {errors.event_session_id}
                                    </div>
                                )}

                                <p className="mb-4 text-sm leading-relaxed text-neutral-600 dark:text-neutral-300">
                                    Rooms run in parallel across the day. Each one has its own seating limit, so pick
                                    the room you want and book it — your ticket names the hall and the time.
                                </p>

                                <ScheduleGrid
                                    days={schedule.days}
                                    halls={schedule.halls}
                                    slots={schedule.slots}
                                    modules={event.modules ?? []}
                                    eventUuid={event.uuid}
                                />
                            </motion.div>
                        )}

                        {/* ---------------- About ---------------- */}
                        {tab === 'about' && (
                            <motion.div
                                key="about"
                                initial={{ opacity: 0, y: 14 }}
                                animate={{ opacity: 1, y: 0 }}
                                exit={{ opacity: 0, y: -8 }}
                                transition={{ duration: 0.3, ease: easeOut }}
                                className="space-y-6"
                            >
                                {event.description && (
                                    <div>
                                        <h2 className="mb-2 text-sm font-semibold text-neutral-800 dark:text-white/80">About this event</h2>
                                        <p className="whitespace-pre-line break-words text-sm leading-relaxed text-neutral-600 dark:text-white/40">{event.description}</p>
                                    </div>
                                )}

                                {event.venue_address && (
                                    <div>
                                        <h2 className="mb-2 text-sm font-semibold text-neutral-800 dark:text-white/80">Location</h2>
                                        <p className="break-words text-sm text-neutral-600 dark:text-white/40">{event.venue_address}</p>
                                        {schedule?.halls?.length > 0 && (
                                            <Link href={appUrl('/venues')} className="mt-2 -mx-2 inline-flex min-h-[40px] items-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-primary-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40 dark:text-primary-400">
                                                See all {schedule.halls.length} hall capacities
                                                <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                                </svg>
                                            </Link>
                                        )}
                                    </div>
                                )}

                                {schedule?.days?.length > 0 && (
                                    <div>
                                        <h2 className="mb-2 text-sm font-semibold text-neutral-800 dark:text-white/80">Fest days</h2>
                                        <div className="flex flex-wrap gap-2">
                                            {schedule.days.map((d, i) => (
                                                <span key={d} className="rounded-xl border border-neutral-200 bg-white px-3 py-2 text-xs font-bold text-neutral-700 dark:border-white/[0.07] dark:bg-white/[0.03] dark:text-neutral-200">
                                                    Day {i + 1} · {new Date(`${d}T00:00:00`).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' })}
                                                </span>
                                            ))}
                                        </div>
                                    </div>
                                )}
                            </motion.div>
                        )}
                    </AnimatePresence>
                </motion.div>
            </div>
        </PublicLayout>
    );
}
