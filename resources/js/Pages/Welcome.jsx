import { Link, Head } from '@inertiajs/react';
import { motion } from 'framer-motion';
import PublicEventCard from '../Components/Events/PublicEventCard';
import PublicAuroras from '../Components/Layout/PublicAuroras';
import PublicNavbar from '../Components/Layout/PublicNavbar';
import SiteFooter from '../Components/Layout/SiteFooter';

const easeOut = [0.22, 1, 0.36, 1];

const STEPS = [
    {
        n: '01',
        title: 'Find your event',
        desc: 'Browse upcoming events and pick the one you want to attend.',
        emoji: '🎟️',
        gradient: 'from-primary-500 to-rose-500',
    },
    {
        n: '02',
        title: 'Choose your pass',
        desc: 'Select a ticket category, apply a voucher if you have one, and check out securely.',
        emoji: '💳',
        gradient: 'from-gold-400 to-amber-500',
    },
    {
        n: '03',
        title: 'Show your QR',
        desc: 'Your QR ticket arrives by email or SMS and is scanned at the door.',
        emoji: '📱',
        gradient: 'from-blue-400 to-cyan-400',
    },
];

function SectionHeading({ eyebrow, title, accent, sub, center = false }) {
    return (
        <motion.div
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            viewport={{ once: true, amount: 0.4 }}
            transition={{ duration: 0.5, ease: easeOut }}
            className={center ? 'mx-auto max-w-2xl text-center' : 'max-w-2xl'}
        >
            <div className="inline-flex items-center gap-2 rounded-full border border-neutral-200 bg-white px-4 py-1.5 backdrop-blur dark:border-white/10 dark:bg-white/[0.04]">
                <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-gold-400" />
                <span className="text-[11px] font-semibold uppercase tracking-[0.22em] text-neutral-600 dark:text-white/60">{eyebrow}</span>
            </div>
            <h2 className="mt-5 text-3xl font-extrabold tracking-tight text-neutral-900 dark:text-white sm:text-4xl">
                {title}{' '}
                <span className="bg-gradient-to-r from-primary-600 via-gold-700 to-blue-600 bg-clip-text text-transparent dark:from-primary-400 dark:via-gold-400 dark:to-blue-400">
                    {accent}
                </span>
            </h2>
            {sub && <p className="mt-4 text-base leading-relaxed text-neutral-500 dark:text-white/40">{sub}</p>}
        </motion.div>
    );
}

export default function Welcome({ featuredEvents = [] }) {
    const hasEvents = featuredEvents.length > 0;

    return (
        <>
            <Head title="TicketClub — Discover and book events" />
            <div className="relative min-h-screen overflow-x-clip bg-neutral-50 text-neutral-900 dark:bg-dark-bg dark:text-white">
                <PublicAuroras />
                <PublicNavbar />

                <main className="relative">
                    <section className="relative z-10 flex min-h-[78vh] flex-col items-center justify-center px-4 pb-16 pt-28 sm:px-6 sm:pt-32">
                        <motion.div
                            initial={{ opacity: 0, y: 26 }}
                            animate={{ opacity: 1, y: 0 }}
                            transition={{ duration: 0.6, ease: easeOut }}
                            className="mx-auto max-w-4xl text-center"
                        >
                            <div className="mx-auto mb-7 inline-flex items-center gap-2.5 rounded-full border border-primary-500/25 bg-primary-500/10 px-4 py-2 text-primary-600 dark:text-primary-300">
                                <span className="relative flex h-2.5 w-2.5">
                                    <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-current opacity-60" />
                                    <span className="relative inline-flex h-2.5 w-2.5 rounded-full bg-current" />
                                </span>
                                <span className="text-[11px] font-semibold uppercase tracking-[0.2em]">Events · Tickets · Entry</span>
                            </div>

                            <h1 className="text-4xl font-extrabold leading-[1.05] tracking-tight sm:text-6xl lg:text-7xl">
                                One place for
                                <span className="mt-1 block bg-gradient-to-r from-primary-600 via-gold-700 to-rose-600 bg-clip-text text-transparent dark:from-primary-400 dark:via-gold-400 dark:to-rose-400">
                                    every event
                                </span>
                            </h1>

                            <p className="mx-auto mt-6 max-w-2xl text-sm leading-relaxed text-neutral-500 dark:text-white/45 sm:text-lg">
                                Discover conferences, showcases, festivals and meetups. Book your pass in seconds — no account needed, QR ticket delivered instantly.
                            </p>

                            <div className="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row sm:gap-4">
                                <Link href={appUrl('/browse')} className="btn-primary w-full px-8 py-4 text-base shadow-glow-primary sm:w-auto">
                                    Browse events
                                </Link>
                                <Link href={appUrl('/track-tickets')} className="btn-secondary w-full px-8 py-4 text-base sm:w-auto">
                                    Track my tickets
                                </Link>
                            </div>
                        </motion.div>
                    </section>

                    <section id="events" className="relative z-10 mx-auto max-w-7xl scroll-mt-24 px-4 py-10 sm:px-6">
                        <div className="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                            <SectionHeading eyebrow="Happening soon" title="Upcoming" accent="events" />
                            <Link
                                href={appUrl('/browse')}
                                className="hidden shrink-0 items-center gap-2 rounded-2xl border border-neutral-200 bg-white px-5 py-3 text-sm font-medium text-neutral-700 transition-colors hover:bg-neutral-100 dark:border-white/10 dark:bg-white/[0.04] dark:text-white/70 dark:hover:bg-white/[0.08] dark:hover:text-white sm:inline-flex"
                            >
                                View all events
                            </Link>
                        </div>

                        {hasEvents ? (
                            <div className="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {featuredEvents.map((event, i) => (
                                    <PublicEventCard key={event.uuid} event={event} index={i} />
                                ))}
                            </div>
                        ) : (
                            <div className="mt-10 rounded-3xl border border-dashed border-neutral-200 bg-neutral-50 p-12 text-center dark:border-white/10 dark:bg-white/[0.02]">
                                <p className="text-4xl">🎟️</p>
                                <p className="mt-3 text-lg font-semibold text-neutral-800 dark:text-white/80">Events are being lined up</p>
                                <p className="mt-1 text-sm text-neutral-500 dark:text-white/40">Check back soon — new dates are added all the time.</p>
                            </div>
                        )}
                    </section>

                    <section className="relative z-10 mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-20">
                        <SectionHeading
                            eyebrow="Simple by design"
                            title="How it"
                            accent="works"
                            sub="Three steps between you and the door."
                            center
                        />

                        <div className="relative mt-14 grid gap-10 sm:grid-cols-3 sm:gap-6">
                            {STEPS.map((step, i) => (
                                <motion.div
                                    key={step.n}
                                    initial={{ opacity: 0, y: 30 }}
                                    whileInView={{ opacity: 1, y: 0 }}
                                    viewport={{ once: true, amount: 0.4 }}
                                    transition={{ delay: i * 0.1, duration: 0.55, ease: easeOut }}
                                    className="group relative text-center"
                                >
                                    <div className="relative mx-auto flex h-18 w-18 items-center justify-center">
                                        <div className={`absolute inset-0 rounded-2xl bg-gradient-to-br ${step.gradient} opacity-25 blur-lg transition-opacity group-hover:opacity-50`} />
                                        <div className={`relative flex h-18 w-18 items-center justify-center rounded-2xl bg-gradient-to-br ${step.gradient} text-3xl shadow-2xl`}>
                                            {step.emoji}
                                        </div>
                                    </div>
                                    <p className="mt-6 bg-gradient-to-r from-neutral-900 to-neutral-500 bg-clip-text text-2xl font-extrabold text-transparent dark:from-white dark:to-white/60">
                                        {step.n}
                                    </p>
                                    <h3 className="mt-1.5 text-lg font-bold text-neutral-900 dark:text-white">{step.title}</h3>
                                    <p className="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-neutral-500 dark:text-white/40">{step.desc}</p>
                                </motion.div>
                            ))}
                        </div>
                    </section>

                    <section className="relative z-10 mx-auto max-w-7xl px-4 pb-10 pt-10 sm:px-6">
                        <div className="relative overflow-hidden rounded-[2rem] border border-neutral-200 bg-white px-6 py-14 text-center dark:border-white/10 dark:bg-dark-surface sm:px-14">
                            <div className="pointer-events-none absolute inset-0">
                                <div className="absolute -left-20 top-0 h-56 w-56 rounded-full bg-primary-500/20 blur-3xl" />
                                <div className="absolute bottom-0 right-0 h-56 w-56 rounded-full bg-gold-400/15 blur-3xl" />
                            </div>
                            <div className="relative">
                                <h2 className="mx-auto mt-2 max-w-2xl text-3xl font-extrabold tracking-tight text-neutral-900 dark:text-white sm:text-5xl">
                                    Ready for your next{' '}
                                    <span className="bg-gradient-to-r from-gold-700 via-amber-600 to-primary-600 bg-clip-text text-transparent dark:from-gold-400 dark:via-amber-300 dark:to-primary-400">
                                        experience?
                                    </span>
                                </h2>
                                <p className="mx-auto mt-4 max-w-xl text-base text-neutral-500 dark:text-white/40">
                                    Grab your pass before spots run out — your QR ticket is delivered instantly.
                                </p>
                                <div className="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row sm:gap-4">
                                    <Link href={appUrl('/browse')} className="btn-primary w-full px-9 py-4 text-base sm:w-auto shadow-glow-gold">
                                        Find an event
                                    </Link>
                                    <Link href={appUrl('/track-tickets')} className="btn-secondary w-full px-9 py-4 text-base sm:w-auto">
                                        Find my tickets
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </section>
                </main>

                <SiteFooter />
            </div>
        </>
    );
}
