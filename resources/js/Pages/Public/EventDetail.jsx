import { Link, Head, router } from '@inertiajs/react';
import { motion } from 'framer-motion';
import EventCover, { eventTypeLabel } from '../../Components/Events/EventCover';
import PublicLayout from '../../Components/Layout/PublicLayout';

const easeOut = [0.22, 1, 0.36, 1];

const INFO_META = [
    { icon: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', tint: 'text-primary-600 dark:text-primary-400' },
    { icon: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', tint: 'text-amber-600 dark:text-gold-400' },
    { icon: 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z', tint: 'text-blue-600 dark:text-blue-400' },
    { icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z', tint: 'text-green-600 dark:text-green-400' },
];

export default function EventDetail({ event, isFull, availableSpots }) {
    const fmtDate = (d) => (d ? new Date(d).toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }) : '');
    const fmtTime = (d) => (d ? new Date(d).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }) : '');

    const handleRegister = () => router.get(appUrl(`/browse/${event.uuid}/register`));
    const selectCategory = (categoryId) => router.get(appUrl(`/browse/${event.uuid}/register?category=${categoryId}`));

    const categoryRows = [...(event.category_prices || [])]
        .sort((a, b) => (a.category?.sort_order ?? 0) - (b.category?.sort_order ?? 0));

    const bookingClosed = event.registration_deadline ? new Date(event.registration_deadline) < new Date() : false;
    const capacityLabel = isFull
        ? 'Sold out'
        : availableSpots != null
            ? `${Number(availableSpots).toLocaleString()} spots left`
            : 'Open registration';

    const infoCards = [
        { label: 'Date', value: fmtDate(event.start_date), ...INFO_META[0] },
        { label: 'Time', value: `${fmtTime(event.start_date)} – ${fmtTime(event.end_date)}`, ...INFO_META[1] },
        { label: 'Venue', value: event.venue_name || 'To be announced', ...INFO_META[2] },
        { label: 'Availability', value: capacityLabel, ...INFO_META[3], highlight: isFull },
    ];

    const benefitsList = (benefits = {}) => [
        ['Gift pack', benefits.gift_pack],
        ['T-shirt', benefits.tshirt],
        ['Meals', benefits.meals],
        ['VIP dinner', benefits.vip_dinner],
    ];

    return (
        <PublicLayout>
            <Head title={event?.title ?? 'Event'} />

            <div className="mx-auto max-w-6xl px-4 pb-20 pt-28 sm:px-6 sm:pt-32 lg:px-8">
                <motion.div initial={{ opacity: 0, y: 24 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.6, ease: easeOut }}>
                    <Link href={appUrl('/browse')} className="group -ml-2 mb-4 inline-flex min-h-[40px] items-center gap-1.5 rounded-lg px-2 text-sm text-neutral-500 transition-colors hover:bg-neutral-900/[0.04] hover:text-neutral-900 dark:text-white/40 dark:hover:bg-white/[0.05] dark:hover:text-white/70">
                        <svg className="h-4 w-4 transition-transform group-hover:-translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                            <path strokeLinecap="round" strokeLinejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back to events
                    </Link>

                    <div className="relative mb-6 aspect-[4/3] overflow-hidden rounded-2xl border border-neutral-200 dark:border-white/[0.07] sm:mb-8 sm:aspect-[21/9]">
                        <EventCover event={event} />
                        <div className="absolute inset-0 bg-gradient-to-t from-dark-bg via-dark-bg/20 to-transparent" />
                        <div className="absolute bottom-0 left-0 right-0 p-5 sm:p-8">
                            <span className="mb-3 inline-flex items-center gap-2 rounded-full border border-white/10 bg-neutral-900/60 px-3.5 py-1.5 text-[11px] font-semibold text-white/80 backdrop-blur">
                                <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-gold-400" />
                                {eventTypeLabel(event.event_type)}
                            </span>
                            <h1 className="text-xl font-extrabold leading-tight text-white sm:text-3xl lg:text-4xl">{event.title}</h1>
                        </div>
                    </div>

                    <div className="mb-8 grid grid-cols-1 gap-3 min-[420px]:grid-cols-2 sm:grid-cols-4 sm:gap-4">
                        {infoCards.map((info) => (
                            <div key={info.label} className="rounded-2xl border border-neutral-200 bg-white p-4 dark:border-white/[0.07] dark:bg-white/[0.03]">
                                <span className={`mb-2 flex h-8 w-8 items-center justify-center rounded-lg bg-neutral-50 dark:bg-white/[0.04] ${info.tint}`}>
                                    <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.8}>
                                        <path strokeLinecap="round" strokeLinejoin="round" d={info.icon} />
                                    </svg>
                                </span>
                                <p className="text-[11px] uppercase tracking-wide text-neutral-500 dark:text-white/30">{info.label}</p>
                                <p className={`mt-0.5 text-sm font-medium ${info.highlight ? 'text-amber-700 dark:text-amber-400' : 'text-neutral-800 dark:text-white/80'}`}>{info.value}</p>
                            </div>
                        ))}
                    </div>

                    <div className="mb-8 rounded-2xl border border-neutral-200 bg-white p-5 dark:border-white/[0.07] dark:bg-white/[0.03]">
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
                                const price = Number(row.current_price ?? row.price ?? 0);

                                return (
                                    <div key={row.id} className={`flex flex-col rounded-2xl border p-4 ${soldOut || bookingClosed ? 'border-neutral-200 bg-neutral-50/70 dark:border-white/[0.06] dark:bg-white/[0.01]' : 'border-neutral-200 bg-neutral-50/70 hover:border-primary-400/50 dark:border-white/[0.07] dark:bg-white/[0.02]'}`}>
                                        <p className="text-[11px] font-bold uppercase tracking-wide text-neutral-500 dark:text-white/35">{row.category?.name || 'Category'}</p>
                                        <p className="mt-1 text-2xl font-extrabold text-neutral-900 dark:text-white">
                                            {price > 0 ? `BDT ${price.toLocaleString()}` : 'Free'}
                                        </p>
                                        {row.remaining_seats != null && !soldOut && (
                                            <p className="mt-1 text-xs text-neutral-500 dark:text-white/35">{row.remaining_seats} left</p>
                                        )}

                                        <div className="mt-3 space-y-1.5">
                                            {benefitsList(benefits).map(([label, value]) => (
                                                <div key={label} className="flex items-center justify-between gap-2 text-xs">
                                                    <span className="text-neutral-600 dark:text-white/50">{label}</span>
                                                    <span className={value ? 'font-semibold text-emerald-600 dark:text-emerald-400' : 'text-neutral-400 dark:text-white/25'}>
                                                        {value ? 'Included' : '—'}
                                                    </span>
                                                </div>
                                            ))}
                                        </div>

                                        {benefits.note && (
                                            <p className="mt-2 text-[10px] leading-relaxed text-neutral-500 dark:text-white/35">{benefits.note}</p>
                                        )}

                                        <div className="mt-auto pt-4">
                                            {soldOut ? (
                                                <div className="rounded-xl border border-neutral-300/60 px-3 py-2 text-center text-xs font-semibold text-neutral-500 dark:border-white/10 dark:text-white/35">Sold out</div>
                                            ) : bookingClosed ? (
                                                <div className="rounded-xl border border-neutral-300/60 px-3 py-2 text-center text-xs font-semibold text-neutral-500 dark:border-white/10 dark:text-white/35">Booking closed</div>
                                            ) : (
                                                <button onClick={() => selectCategory(row.guest_category_id)} className="btn-primary w-full px-4 py-2.5 text-sm">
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
                    </div>

                    <div className="space-y-6">
                        {event.description && (
                            <div className="rounded-2xl border border-neutral-200 bg-white p-5 dark:border-white/[0.07] dark:bg-white/[0.03]">
                                <h2 className="mb-2 text-sm font-semibold text-neutral-800 dark:text-white/80">About this event</h2>
                                <p className="whitespace-pre-line break-words text-sm leading-relaxed text-neutral-600 dark:text-white/40">{event.description}</p>
                            </div>
                        )}

                        {event.venue_address && (
                            <div className="rounded-2xl border border-neutral-200 bg-white p-5 dark:border-white/[0.07] dark:bg-white/[0.03]">
                                <h2 className="mb-2 text-sm font-semibold text-neutral-800 dark:text-white/80">Location</h2>
                                <p className="break-words text-sm text-neutral-600 dark:text-white/40">{event.venue_address}</p>
                            </div>
                        )}

                        {event.gallery?.length > 0 && (
                            <div>
                                <h2 className="mb-3 text-sm font-semibold text-neutral-800 dark:text-white/80">Gallery</h2>
                                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                    {event.gallery.map((image) => (
                                        <img
                                            key={image.id}
                                            src={appUrl(`/storage/${image.image_path}`)}
                                            alt={image.caption || event.title}
                                            className="h-40 w-full rounded-xl border border-neutral-200 object-cover dark:border-white/[0.07]"
                                        />
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                </motion.div>
            </div>
        </PublicLayout>
    );
}
