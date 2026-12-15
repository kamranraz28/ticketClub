import { Link, Head } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { motion, AnimatePresence, useScroll, useTransform } from 'framer-motion';
import PublicEventCard from '../Components/Events/PublicEventCard';
import PublicAuroras from '../Components/Layout/PublicAuroras';
import PublicNavbar from '../Components/Layout/PublicNavbar';
import SiteFooter from '../Components/Layout/SiteFooter';

/* ────────────────────────────────────────────────────────────────
   Animations & shared motion variants
──────────────────────────────────────────────────────────────── */
const easeOut = [0.22, 1, 0.36, 1];

const container = {
    hidden: {},
    visible: { transition: { staggerChildren: 0.09, delayChildren: 0.05 } },
};

const fadeUp = {
    hidden: { opacity: 0, y: 26 },
    visible: { opacity: 1, y: 0, transition: { duration: 0.6, ease: easeOut } },
};

const scaleIn = {
    hidden: { opacity: 0, scale: 0.92 },
    visible: { opacity: 1, scale: 1, transition: { duration: 0.5, ease: easeOut } },
};

function SectionHeading({ eyebrow, title, accent, sub, center = false }) {
    return (
        <motion.div
            initial="hidden"
            whileInView="visible"
            viewport={{ once: true, amount: 0.4 }}
            variants={container}
            className={center ? 'text-center mx-auto max-w-2xl' : 'max-w-2xl'}
        >
            <motion.div variants={fadeUp}
                className="inline-flex items-center gap-2 rounded-full border border-neutral-200 dark:border-white/10 bg-white dark:bg-white/[0.04] px-4 py-1.5 backdrop-blur">
                <span className="h-1.5 w-1.5 rounded-full bg-gold-400 animate-pulse" />
                <span className="text-[11px] font-semibold uppercase tracking-[0.22em] text-neutral-600 dark:text-white/60">{eyebrow}</span>
            </motion.div>

            <motion.h2 variants={fadeUp}
                className="mt-5 text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-neutral-900 dark:text-white">
                {title}{' '}
                <span className="bg-gradient-to-r from-primary-600 via-gold-700 to-blue-600 bg-[length:200%_auto] animate-gradient-x bg-clip-text text-transparent dark:from-primary-400 dark:via-gold-400 dark:to-blue-400">
                    {accent}
                </span>
            </motion.h2>

            {sub && (
                <motion.p variants={fadeUp} className="mt-4 text-base text-neutral-500 dark:text-white/40 leading-relaxed">{sub}</motion.p>
            )}
        </motion.div>
    );
}

/* ──────────────── Hero slider — BCS ICT Fest 2026 ──────────────── */
const HERO_SLIDES = [
    {
        badge: '6–7 Nov, 2026 · BCFCC · Agargaon, Dhaka',
        titleTop: 'BCS ICT Fest',
        titleAccent: '2026',
        sub: 'Bangladesh Computer Society presents the nation’s biggest ICT celebration — 15 modules, 15,000+ visitors and 75+ excellence awards under one roof.',
        cta: { label: 'Get your pass', href: '/browse' },
        cta2: { label: 'Track tickets', href: '/track-tickets' },
        chip: 'border-primary-500/25 bg-primary-500/10 text-primary-600 dark:text-primary-300',
        // Light mode needs the deeper stops: gold-400/rose-400 on a near-white
        // page sit around 1.9:1, well under the 3:1 that 60px display text
        // needs. The 400 stops stay in place for dark mode, where they pop.
        glow: 'from-primary-600 via-gold-700 to-rose-600 dark:from-primary-400 dark:via-gold-400 dark:to-rose-400',
        dotActive: 'from-primary-500 to-rose-400',
    },
    {
        badge: '15,000+ visitors · 50+ stalls · 48h CTF · Olympiad',
        titleTop: 'One festival,',
        titleAccent: '15,000 voices',
        sub: 'Expo and startup stalls, 36 presentations, 12 panel discussions, the BCS CTF Contest, the National ICT Olympiad and the 75+ Excellence Awards — all in two packed days.',
        cta: { label: 'Browse events', href: '/browse' },
        cta2: { label: 'Track tickets', href: '/track-tickets' },
        chip: 'border-gold-400/25 bg-gold-400/10 text-amber-800 dark:text-gold-300',
        glow: 'from-gold-800 via-amber-700 to-primary-700 dark:from-gold-400 dark:via-amber-400 dark:to-primary-400',
        dotActive: 'from-gold-400 to-amber-500',
    },
    {
        badge: 'Book in seconds · No account needed',
        titleTop: 'Your pass, one',
        titleAccent: 'tap away',
        sub: 'Pick your module, book instantly and carry your QR pass straight to the gate — delivered to your inbox and trackable any time by phone.',
        cta: { label: 'Get your pass', href: '/browse' },
        cta2: { label: 'Track tickets', href: '/track-tickets' },
        chip: 'border-blue-400/25 bg-blue-500/10 text-blue-700 dark:text-blue-300',
        glow: 'from-blue-600 via-cyan-600 to-green-600 dark:from-blue-400 dark:via-cyan-400 dark:to-green-400',
        dotActive: 'from-blue-400 to-cyan-400',
    },
];

function HeroSlider() {
    const total = HERO_SLIDES.length;
    const [index, setIndex] = useState(0);
    const clamp = (n) => ((n % total) + total) % total;

    useEffect(() => {
        const id = setInterval(() => setIndex((i) => (i + 1) % total), 6500);
        return () => clearInterval(id);
    }, [total]);

    const slide = HERO_SLIDES[index];

    return (
        <div className="relative mx-auto max-w-4xl text-center">
            <div className="relative flex min-h-[330px] flex-col items-center justify-center sm:min-h-[300px]">
                <AnimatePresence mode="wait">
                    <motion.div
                        key={index}
                        initial={{ opacity: 0, y: 26 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={{ opacity: 0, y: -20 }}
                        transition={{ duration: 0.5, ease: easeOut }}
                        className="w-full"
                    >
                        <div className={`mx-auto mb-7 inline-flex max-w-full items-center gap-2.5 rounded-2xl border px-4 py-2.5 text-center leading-snug backdrop-blur sm:rounded-full sm:py-2 ${slide.chip}`}>
                            <span className="relative flex h-2.5 w-2.5 shrink-0">
                                <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-current opacity-60" />
                                <span className="relative inline-flex h-2.5 w-2.5 rounded-full bg-current" />
                            </span>
                            <span className="text-[11px] font-semibold uppercase tracking-[0.16em] sm:text-xs sm:tracking-[0.22em]">{slide.badge}</span>
                        </div>

                        <h1 className="text-4xl font-extrabold leading-[1.05] tracking-tight sm:text-6xl lg:text-7xl">
                            {slide.titleTop}
                            <span className={`mt-1 block bg-gradient-to-r ${slide.glow} bg-[length:200%_auto] animate-gradient-x bg-clip-text text-transparent`}>
                                {slide.titleAccent}
                            </span>
                        </h1>

                        <p className="mx-auto mt-6 max-w-2xl text-sm leading-relaxed text-neutral-500 dark:text-white/45 sm:text-lg">
                            {slide.sub}
                        </p>

                        <div className="mt-7 flex flex-col items-center justify-center gap-3 sm:mt-9 sm:flex-row sm:gap-4">
                            <Link href={appUrl(slide.cta.href)}
                                className="btn-primary w-full px-8 py-4 text-base sm:w-auto sm:px-10 shadow-glow-primary">
                                {slide.cta.label}
                                <svg className="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.2}>
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                </svg>
                            </Link>
                            <Link href={appUrl(slide.cta2.href)}
                                className="btn-secondary w-full px-8 py-4 text-base sm:w-auto sm:px-10">
                                {slide.cta2.label}
                            </Link>
                        </div>
                    </motion.div>
                </AnimatePresence>
            </div>

            {/* Controls */}
            <div className="mt-7 flex items-center justify-center gap-3 sm:mt-8 sm:gap-5">
                <button onClick={() => setIndex(clamp(index - 1))} aria-label="Previous slide"
                    className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-neutral-200 bg-white text-neutral-700 transition-all hover:scale-105 hover:text-neutral-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/50 dark:border-white/10 dark:bg-white/[0.04] dark:text-white/70 dark:hover:text-white">
                    <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                        <path strokeLinecap="round" strokeLinejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>

                <div className="flex items-center">
                    {HERO_SLIDES.map((_, i) => (
                        <button key={i} onClick={() => setIndex(i)}
                            aria-label={`Slide ${i + 1}`}
                            aria-current={i === index}
                            className="group/dot flex h-11 w-7 items-center justify-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/50 rounded-full"
                        >
                            {/* Visible bar is 8px tall; the button around it is a 44px target. */}
                            <span
                                className={`h-2 rounded-full transition-all duration-300 ${
                                    i === index
                                        ? `w-8 bg-gradient-to-r ${slide.dotActive}`
                                        : 'w-2 bg-neutral-300 dark:bg-white/25 group-hover/dot:bg-neutral-400 dark:group-hover/dot:bg-white/40'
                                }`}
                            />
                        </button>
                    ))}
                </div>

                <button onClick={() => setIndex(clamp(index + 1))} aria-label="Next slide"
                    className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-neutral-200 bg-white text-neutral-700 transition-all hover:scale-105 hover:text-neutral-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/50 dark:border-white/10 dark:bg-white/[0.04] dark:text-white/70 dark:hover:text-white">
                    <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                        <path strokeLinecap="round" strokeLinejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            </div>
        </div>
    );
}

/* ────────────────────────────────────────────────────────────────
   Ambient background handled by PublicAuroras (shared component)
──────────────────────────────────────────────────────────────── */

/* ────────────────────────────────────────────────────────────────
   Shared navbar lives in Components/Layout/PublicNavbar
──────────────────────────────────────────────────────────────── */

/* ────────────────────────────────────────────────────────────────
   Category chips
──────────────────────────────────────────────────────────────── */
const CATEGORIES = [
    { label: 'All Modules', emoji: '🎟️', href: appUrl('/browse'), classes: 'from-primary-500/90 to-primary-600/90' },
    { label: 'Presentations', emoji: '🎤', href: appUrl('/browse?search=presentation'), classes: 'from-gold-400 to-amber-500' },
    { label: 'Workshops', emoji: '🛠️', href: appUrl('/browse?search=workshop'), classes: 'from-blue-400 to-cyan-400' },
    { label: 'Panel Talks', emoji: '🧑‍💻', href: appUrl('/browse?search=panel'), classes: 'from-green-400 to-emerald-500' },
    { label: 'Expo & Startups', emoji: '🏢', href: appUrl('/browse?search=expo'), classes: 'from-fuchsia-400 to-purple-500' },
    { label: 'Contests & Awards', emoji: '🏆', href: appUrl('/browse?search=olympiad'), classes: 'from-orange-400 to-rose-500' },
];

/* ────────────────────────────────────────────────────────────────
   Marquee strip
──────────────────────────────────────────────────────────────── */
const MARQUEE = [
    'BCS ICT FEST 2026', 'CTF CONTEST', 'ICT OLYMPIAD', 'STARTUP STALLS', 'EXPO BOOTHS',
    'PANEL DISCUSSIONS', 'TECHNICAL SESSIONS', 'WORKSHOPS', 'EXCELLENCE AWARDS',
    'PROJECT SHOWCASE', 'CAREER & FELLOWSHIP',
];

/* ────────────────────────────────────────────────────────────────
   How it works steps
──────────────────────────────────────────────────────────────── */
const STEPS = [
    {
        n: '01',
        title: 'Pick your pass',
        desc: 'Choose Student, Professional or VIP — one pass, one price, with your benefits listed.',
        emoji: '🧭',
        gradient: 'from-primary-500 to-rose-500',
    },
    {
        n: '02',
        title: 'Register & pay',
        desc: 'Name, email, phone — then check out securely via SSLCommerz.',
        emoji: '💳',
        gradient: 'from-gold-400 to-amber-500',
    },
    {
        n: '03',
        title: 'Scan & enjoy',
        desc: 'Your QR arrives instantly by email or SMS. Show it at every door your pass unlocks.',
        emoji: '✅',
        gradient: 'from-blue-400 to-cyan-400',
    },
];

/* ────────────────────────────────────────────────────────────────
   Now Showing — live sessions, cineplex style
──────────────────────────────────────────────────────────────── */
function timeAgo(ts, now) {
    if (!ts) return null;
    const mins = Math.max(0, Math.floor((now - new Date(ts).getTime()) / 60000));
    if (mins < 1) return 'just now';
    if (mins < 60) return `${mins} min ago`;
    const h = Math.floor(mins / 60);
    return `${h}h ${mins % 60}m ago`;
}

function liveProgress(s, now) {
    const t0 = s.start_time ? new Date(s.start_time).getTime() : null;
    const t1 = s.end_time ? new Date(s.end_time).getTime() : null;
    if (!t0 || !t1 || t1 <= t0) return null;
    return Math.min(100, Math.max(0, ((now - t0) / (t1 - t0)) * 100));
}

function RunningNow({ sessions = [] }) {
    const [now, setNow] = useState(() => Date.now());

    useEffect(() => {
        const id = setInterval(() => setNow(Date.now()), 30000);
        return () => clearInterval(id);
    }, []);

    if (!sessions.length) return null;

    const fmtT = (d) => d ? new Date(d).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }) : '';
    const fmtD = (d) => d ? new Date(d).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' }) : '';

    return (
        <section className="relative z-10 overflow-hidden bg-neutral-950 py-14 sm:py-20">
            {/* ambient glow + film grain dots */}
            <div className="pointer-events-none absolute inset-0">
                <div className="absolute -top-24 left-1/4 h-72 w-72 rounded-full bg-red-600/20 blur-3xl" />
                <div className="absolute bottom-0 right-1/4 h-72 w-72 rounded-full bg-gold-500/10 blur-3xl" />
            </div>
            {/* marquee bulbs */}
            <div className="pointer-events-none absolute inset-x-0 top-0 flex justify-between px-4 pt-3">
                {Array.from({ length: 24 }).map((_, i) => (
                    <span
                        key={i}
                        className="h-1.5 w-1.5 rounded-full bg-gold-400/70 animate-pulse"
                        style={{ animationDelay: `${(i % 8) * 0.22}s` }}
                    />
                ))}
            </div>
            <div className="pointer-events-none absolute inset-x-0 bottom-0 flex justify-between px-4 pb-3">
                {Array.from({ length: 24 }).map((_, i) => (
                    <span
                        key={i}
                        className="h-1.5 w-1.5 rounded-full bg-red-500/70 animate-pulse"
                        style={{ animationDelay: `${(i % 8) * 0.22}s` }}
                    />
                ))}
            </div>

            <div className="relative mx-auto max-w-7xl px-4 sm:px-6">
                <motion.div
                    initial="hidden"
                    whileInView="visible"
                    viewport={{ once: true, amount: 0.3 }}
                    variants={container}
                    className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
                >
                    <div>
                        <motion.div variants={fadeUp} className="inline-flex items-center gap-2.5 rounded-full border border-red-500/40 bg-red-500/10 px-4 py-1.5">
                            <span className="relative flex h-2.5 w-2.5">
                                <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-500 opacity-75" />
                                <span className="relative inline-flex h-2.5 w-2.5 rounded-full bg-red-500" />
                            </span>
                            <span className="text-[11px] font-extrabold uppercase tracking-[0.28em] text-red-400">Now showing</span>
                        </motion.div>
                        <motion.h2 variants={fadeUp} className="mt-4 text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-white">
                            Running{' '}
                            <span className="bg-gradient-to-r from-red-500 via-gold-400 to-red-500 bg-[length:200%_auto] animate-gradient-x bg-clip-text text-transparent">
                                right now
                            </span>
                        </motion.h2>
                    </div>
                    <motion.p variants={fadeUp} className="text-sm text-white/40">
                        {sessions.length} live on stage{sessions.length === 1 ? '' : 's'}
                        {timeAgo(sessions[0]?.live_started_at, now) ? ` · on air since ${timeAgo(sessions[0].live_started_at, now)}` : ''}
                    </motion.p>
                </motion.div>

                <div className="mt-10 flex snap-x snap-mandatory gap-5 overflow-x-auto pb-4 sm:grid sm:grid-cols-2 sm:overflow-visible sm:pb-0 lg:grid-cols-3">
                    {sessions.map((s, i) => {
                        const pct = liveProgress(s, now);
                        const ago = timeAgo(s.live_started_at, now);
                        return (
                            <motion.article
                                key={s.id}
                                initial={{ opacity: 0, y: 30 }}
                                whileInView={{ opacity: 1, y: 0 }}
                                viewport={{ once: true, amount: 0.3 }}
                                transition={{ delay: i * 0.1, duration: 0.55, ease: easeOut }}
                                whileHover={{ y: -6 }}
                                className="group relative min-w-[300px] snap-start overflow-hidden rounded-3xl border border-white/10 bg-white/[0.04] backdrop-blur transition-colors hover:border-red-500/40 sm:min-w-0"
                            >
                                <div className="absolute -right-12 -top-12 h-40 w-40 rounded-full bg-red-600/20 blur-3xl transition-opacity duration-500 group-hover:opacity-100" />
                                <div className="relative p-6">
                                    <div className="flex items-center justify-between gap-3">
                                        <span className="inline-flex items-center gap-1.5 rounded-full bg-red-500 px-2.5 py-1 text-[10px] font-extrabold tracking-[0.2em] text-white shadow-lg shadow-red-500/40">
                                            <span className="h-1.5 w-1.5 rounded-full bg-white animate-pulse" />
                                            LIVE
                                        </span>
                                        {s.module && (
                                            <span className="truncate text-[11px] font-bold uppercase tracking-wider text-gold-400">
                                                {s.module.code ? `M${s.module.code} · ` : ''}{s.module.name}
                                            </span>
                                        )}
                                    </div>

                                    <h3 className="mt-4 text-xl font-extrabold leading-snug text-white">
                                        {s.title}
                                    </h3>
                                    {s.event && (
                                        <p className="mt-1 text-xs text-white/40">{s.event.title}</p>
                                    )}

                                    <div className="mt-4 space-y-2 text-sm text-white/70">
                                        <p className="flex items-center gap-2">
                                            <span>📍</span>
                                            <span className="truncate">{s.hall}{s.venue ? ` · ${s.venue}` : ''}</span>
                                        </p>
                                        <p className="flex items-center gap-2">
                                            <span>🕒</span>
                                            <span>{fmtD(s.session_date)} · {fmtT(s.start_time)} – {fmtT(s.end_time)}</span>
                                        </p>
                                        {ago && (
                                            <p className="flex items-center gap-2 text-xs text-white/40">
                                                <span>🔴</span>
                                                <span>On air since {ago}</span>
                                            </p>
                                        )}
                                    </div>

                                    {pct !== null && (
                                        <div className="mt-4">
                                            <div className="flex items-center justify-between text-[10px] font-semibold uppercase tracking-wider text-white/35">
                                                <span>Elapsed</span>
                                                <span>{Math.round(pct)}%</span>
                                            </div>
                                            <div className="mt-1.5 h-1.5 overflow-hidden rounded-full bg-white/10">
                                                <div
                                                    className="h-full rounded-full bg-gradient-to-r from-red-500 via-rose-400 to-gold-400 transition-[width] duration-1000"
                                                    style={{ width: `${pct}%` }}
                                                />
                                            </div>
                                        </div>
                                    )}

                                    {s.event && (
                                        <Link
                                            href={appUrl(`/browse/${s.event.uuid}`)}
                                            className="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-red-600 to-rose-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-red-600/30 transition-all hover:shadow-red-500/50"
                                        >
                                            Get seats
                                            <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.2}>
                                                <path strokeLinecap="round" strokeLinejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                            </svg>
                                        </Link>
                                    )}
                                </div>
                            </motion.article>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}

/* ────────────────────────────────────────────────────────────────
   Page
──────────────────────────────────────────────────────────────── */
export default function Welcome({ featuredEvents = [], liveSessions = [] }) {
    const { scrollY } = useScroll();
    const heroTextY = useTransform(scrollY, [0, 500], [0, 90]);
    const heroOpacity = useTransform(scrollY, [0, 420], [1, 0.25]);

    const hasEvents = featuredEvents.length > 0;

    return (
        <>
            <Head title="BCS ICT Fest 2026 — Book your pass" />
            <div className="relative min-h-screen bg-neutral-50 dark:bg-dark-bg text-neutral-900 dark:text-white overflow-x-clip">
                <PublicAuroras />
                <PublicNavbar />

                {/* The homepage composes its own chrome rather than using
                    PublicLayout, so it needs its own <main> landmark. */}
                <main className="relative">
                {/* ═══════════════ HERO ═══════════════ */}
                <section className="relative z-10 flex min-h-screen flex-col items-center justify-center px-4 pt-28 pb-16 sm:px-6 sm:pt-32">
                    <motion.div style={{ y: heroTextY, opacity: heroOpacity }}
                        variants={container}
                        initial="hidden"
                        animate="visible"
                        className="relative mx-auto max-w-4xl text-center"
                    >
                        {/* Animated hero slider */}
                        <HeroSlider />
                    </motion.div>

                    {/* Scroll indicator */}
                    <motion.div
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        transition={{ delay: 1.4, duration: 0.8 }}
                        className="absolute bottom-6 left-1/2 hidden -translate-x-1/2 flex-col items-center gap-2 sm:flex"
                    >
                        <span className="text-[10px] uppercase tracking-[0.3em] text-neutral-500 dark:text-white/25">Scroll</span>
                        <span className="flex h-9 w-5 items-start justify-center rounded-full border border-white/15 p-1">
                            <motion.span
                                className="h-2 w-1 rounded-full bg-gold-400"
                                animate={{ y: [0, 12, 0], opacity: [1, 0.3, 1] }}
                                transition={{ duration: 1.6, repeat: Infinity, ease: 'easeInOut' }}
                            />
                        </span>
                    </motion.div>
                </section>

                {/* ═══════════════ MARQUEE ═══════════════ */}
                <div className="relative z-10 border-y border-primary-700 bg-primary-500 py-4">
                    <div className="overflow-hidden">
                        <div className="flex w-max animate-marquee whitespace-nowrap">
                            {[...MARQUEE, ...MARQUEE].map((word, i) => (
                                <span key={i}
                                    className="mx-6 inline-flex items-center gap-6 text-sm font-extrabold uppercase tracking-[0.3em] text-white">
                                    {word}
                                    <span className="h-1.5 w-1.5 rounded-full bg-white/70" />
                                </span>
                            ))}
                        </div>
                    </div>
                </div>

                {/* ═══════════════ NOW SHOWING (live) ═══════════════ */}
                <RunningNow sessions={liveSessions} />

                {/* ═══════════════ CATEGORIES ═══════════════ */}
                <section className="relative z-10 mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-24">
                    <SectionHeading
                        eyebrow="15 modules"
                        title="Explore the"
                        accent="modules"
                        sub="Jump straight to the part of the fest you care about."
                    />

                    <motion.div
                        initial="hidden"
                        whileInView="visible"
                        viewport={{ once: true, amount: 0.25 }}
                        variants={container}
                        className="mt-10 flex flex-wrap justify-center gap-3 sm:gap-4"
                    >
                        {CATEGORIES.map((c) => (
                            <motion.a key={c.label} variants={scaleIn} href={c.href}
                                whileHover={{ y: -6, scale: 1.04 }}
                                whileTap={{ scale: 0.96 }}
                                className="group inline-flex items-center gap-3 rounded-2xl border border-neutral-200 dark:border-white/10 bg-white dark:bg-white/[0.03] px-5 py-3.5 backdrop-blur transition-colors hover:border-neutral-300 dark:hover:border-white/20"
                            >
                                <span className={`flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br ${c.classes} text-lg shadow-lg`}>
                                    {c.emoji}
                                </span>
                                <span className="text-sm font-semibold text-neutral-800/90 dark:text-white/85 group-hover:text-neutral-900 dark:hover:text-white">{c.label}</span>
                            </motion.a>
                        ))}
                    </motion.div>
                </section>

                {/* ═══════════════ FEATURED EVENTS ═══════════════ */}
                <section id="events" className="relative z-10 mx-auto max-w-7xl scroll-mt-24 px-4 py-10 sm:px-6">
                    <motion.div
                        initial="hidden"
                        whileInView="visible"
                        viewport={{ once: true, amount: 0.3 }}
                        variants={container}
                        className="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between"
                    >
                        <div>
                            <SectionHeading eyebrow="Happening soon" title="Featured" accent="events" />
                        </div>
                        <motion.div variants={fadeUp} className="shrink-0">
                            <Link href={appUrl('/browse')}
                                className="hidden items-center gap-2 rounded-2xl border border-neutral-200 dark:border-white/10 bg-white dark:bg-white/[0.04] px-5 py-3 text-sm font-medium text-neutral-700 dark:text-white/70 transition-colors hover:bg-neutral-100 dark:hover:bg-white/[0.08] hover:text-neutral-900 dark:hover:text-white sm:inline-flex">
                                View all events
                                <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                </svg>
                            </Link>
                        </motion.div>
                    </motion.div>

                    {hasEvents ? (
                        <div className="mt-10 flex snap-x snap-mandatory gap-5 overflow-x-auto pb-4 scrollbar-thin sm:grid sm:grid-cols-2 sm:overflow-visible sm:pb-0 lg:grid-cols-3">
                            {featuredEvents.map((event, i) => (
                                <div key={event.uuid} className="min-w-[280px] snap-start sm:min-w-0">
                                    <PublicEventCard event={event} index={i} />
                                </div>
                            ))}
                        </div>
                    ) : (
                        <motion.div variants={fadeUp}
                            className="mt-10 rounded-3xl border border-dashed border-neutral-200 dark:border-white/10 bg-neutral-50 dark:bg-white/[0.02] p-12 text-center">
                            <p className="text-4xl">🎟️</p>
                            <p className="mt-3 text-lg font-semibold text-neutral-800 dark:text-white/80">Events are being lined up</p>
                            <p className="mt-1 text-sm text-neutral-500 dark:text-white/40">Check back soon — new dates land all the time.</p>
                        </motion.div>
                    )}

                    <div className="mt-8 sm:hidden">
                        <Link href={appUrl('/browse')} className="btn-primary w-full px-6 py-3.5 text-sm">
                            View all events
                        </Link>
                    </div>
                </section>

                {/* ═══════════════ HOW IT WORKS ═══════════════ */}
                <section id="how" className="relative z-10 mx-auto max-w-7xl scroll-mt-24 px-4 py-12 sm:px-6 sm:py-24">
                    <SectionHeading
                        eyebrow="Simple by design"
                        title="How it"
                        accent="works"
                        sub="Three steps between you and the energy."
                        center
                    />

                    <div className="relative mt-14 grid gap-10 sm:grid-cols-3 sm:gap-6">
                        {/* connector line (desktop) */}
                        <div className="pointer-events-none absolute left-[16%] right-[16%] top-9 hidden h-px bg-gradient-to-r from-primary-500/40 via-gold-400/40 to-blue-400/40 sm:block" />

                        {STEPS.map((step, i) => (
                            <motion.div
                                key={step.n}
                                initial={{ opacity: 0, y: 34 }}
                                whileInView={{ opacity: 1, y: 0 }}
                                viewport={{ once: true, amount: 0.4 }}
                                transition={{ delay: i * 0.12, duration: 0.6, ease: easeOut }}
                                className="group relative text-center"
                            >
                                <div className="relative mx-auto flex h-18 w-18 items-center justify-center">
                                    <div className={`absolute inset-0 rounded-2xl bg-gradient-to-br ${step.gradient} opacity-25 blur-lg transition-opacity duration-300 group-hover:opacity-50`} />
                                    <div className={`relative flex h-18 w-18 items-center justify-center rounded-2xl bg-gradient-to-br ${step.gradient} text-3xl shadow-2xl transition-transform duration-300 group-hover:scale-105 group-hover:-rotate-3`}>
                                        {step.emoji}
                                    </div>
                                </div>
                                <p className="mt-6 bg-gradient-to-r from-neutral-900 to-neutral-500 dark:from-white dark:to-white/60 bg-clip-text text-2xl font-extrabold text-transparent">
                                    {step.n}
                                </p>
                                <h3 className="mt-1.5 text-lg font-bold text-neutral-900 dark:text-white">{step.title}</h3>
                                <p className="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-neutral-500 dark:text-white/40">{step.desc}</p>
                            </motion.div>
                        ))}
                    </div>
                </section>

                {/* ═══════════════ CTA BANNER ═══════════════ */}
                <section className="relative z-10 mx-auto max-w-7xl px-4 pb-10 pt-20 sm:px-6">
                    <motion.div
                        initial={{ opacity: 0, y: 40 }}
                        whileInView={{ opacity: 1, y: 0 }}
                        viewport={{ once: true, amount: 0.35 }}
                        transition={{ duration: 0.7, ease: easeOut }}
                        className="relative overflow-hidden rounded-[2rem] p-px"
                    >
                        {/* animated gradient border */}
                        <div className="absolute inset-0 bg-gradient-to-r from-primary-500 via-gold-400 to-blue-500 animate-gradient-x bg-[length:200%_auto] opacity-80" />

                        <div className="relative overflow-hidden rounded-[calc(2rem-1px)] bg-white dark:bg-dark-surface px-6 py-14 text-center sm:px-14 sm:py-16">
                            <div className="pointer-events-none absolute inset-0 overflow-hidden">
                                <div className="absolute -left-20 top-0 h-56 w-56 rounded-full bg-primary-500/20 blur-3xl" />
                                <div className="absolute bottom-0 right-0 h-56 w-56 rounded-full bg-gold-400/15 blur-3xl" />
                                <div className="absolute left-1/2 top-1/2 h-40 w-40 -translate-x-1/2 -translate-y-1/2 rounded-full bg-blue-500/10 blur-3xl" />
                            </div>

                            <div className="relative">
                                <motion.p
                                    initial={{ opacity: 0, scale: 0.9 }}
                                    whileInView={{ opacity: 1, scale: 1 }}
                                    viewport={{ once: true }}
                                    transition={{ delay: 0.2, duration: 0.5 }}
                                    className="text-5xl sm:text-6xl"
                                >
                                    🏆
                                </motion.p>
                                <h2 className="mx-auto mt-5 max-w-2xl text-3xl font-extrabold tracking-tight text-neutral-900 dark:text-white sm:text-5xl">
                                    Be part of the{' '}
                                    <span className="bg-gradient-to-r from-gold-800 via-amber-600 to-primary-700 bg-clip-text text-transparent dark:from-gold-400 dark:via-amber-300 dark:to-primary-400">
                                        biggest ICT fest.
                                    </span>
                                </h2>
                                <p className="mx-auto mt-4 max-w-xl text-base text-neutral-500 dark:text-white/40">
                                    BCS ICT Fest 2026 — 6–7 November at BCFCC, Dhaka. Your pass is one tap away; grab it before spots go fast.
                                </p>
                                <div className="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row sm:gap-4">
                                    <Link href={appUrl('/browse')}
                                        className="btn-primary w-full px-9 py-4 text-base sm:w-auto shadow-glow-gold">
                                        Get your pass
                                    </Link>
                                    <Link href={appUrl('/track-tickets')}
                                        className="btn-secondary w-full px-9 py-4 text-base sm:w-auto">
                                        Find my tickets
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </motion.div>
                </section>
                </main>

                {/* Footer */}
                <SiteFooter />
            </div>
        </>
    );
}