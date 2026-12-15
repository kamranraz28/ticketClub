import { Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import TicketClubBrand from './TicketClubBrand';

const EXPLORE = [
    { label: 'Browse Events', href: '/browse' },
    { label: 'Track Tickets', href: '/track-tickets' },
];

const HELP = [
    { label: 'Book a ticket', href: '/browse' },
    { label: 'Download my tickets', href: '/track-tickets' },
];

// The products that live under the Synergy umbrella. Each wordmark sits on
// the dark showcase strip inside the "Powered by" card.
const PARTNERS = [
    {
        name: 'eDokan',
        href: 'https://edokan.co/',
        logo: '/partners/edokan.png',
        logoClass: 'h-5 sm:h-6',
        glow: 'rgba(227, 6, 19, 0.38)',
    },
    {
        name: 'TalkPilot',
        href: 'https://talkpilot.synergyinterface.com/',
        logo: '/partners/talkpilot.svg',
        logoClass: 'h-5 sm:h-7',
        glow: 'rgba(99, 102, 241, 0.42)',
    },
    {
        name: 'DMS',
        href: 'https://synergyinterface.com/web/dms/',
        logo: '/partners/dms.svg',
        logoClass: 'h-5 sm:h-7',
        glow: 'rgba(87, 184, 224, 0.38)',
    },
];

export default function SiteFooter() {
    const year = new Date().getFullYear();

    return (
        <footer className="relative z-10 mt-24 overflow-hidden">
            {/* Ambient glow behind the footer */}
            <div className="pointer-events-none absolute -bottom-[140px] left-1/2 -translate-x-1/2 h-[320px] w-[760px] rounded-full bg-primary-500/[0.08] blur-[140px]" />
            <div className="pointer-events-none absolute -bottom-[100px] right-[8%] h-[260px] w-[380px] rounded-full bg-gold-500/[0.06] blur-[130px]" />

            <div className="relative">
                {/* Top accent line */}
                <div className="h-px bg-gradient-to-r from-transparent via-gold-500/40 to-transparent" />

                <div className="mx-auto max-w-7xl px-4 pt-14 pb-8 sm:px-6 lg:px-8">
                    {/* Powered by — Synergy highlight */}
                    <motion.div
                        id="synergy-ecosystem"
                        initial={{ opacity: 0, y: 18 }}
                        whileInView={{ opacity: 1, y: 0 }}
                        viewport={{ once: true, margin: '-80px' }}
                        transition={{ duration: 0.5 }}
                        className="mx-auto mb-14 max-w-3xl rounded-3xl bg-gradient-to-r from-primary-500/[0.08] via-white/[0.03] to-gold-500/[0.08] p-px
                            shadow-[0_0_50px_-10px_rgba(255,213,79,0.35),0_0_24px_-8px_rgba(227,6,19,0.25)]"
                    >
                        <div className="relative rounded-3xl px-5 py-6 sm:px-8">
                            <div className="flex flex-col items-center justify-center gap-3 sm:flex-row sm:gap-5">
                                <span className="text-[10px] font-bold uppercase tracking-[0.2em] text-amber-700 dark:text-gold-500/90 sm:tracking-[0.3em]">Powered by</span>
                                <span className="hidden h-5 w-px bg-gold-500/25 sm:block" />
                                <a
                                    href="https://synergyinterface.com/web/"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="group flex flex-wrap items-center justify-center gap-2.5 transition-transform duration-300 hover:scale-[1.03] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500/50"
                                >
                                    <img
                                        src={appUrl('/synergy.png')}
                                        alt="Synergy Interface Ltd"
                                        className="h-20 w-auto sm:h-28 transition-transform duration-300 group-hover:scale-105"
                                        style={{ filter: 'drop-shadow(0 0 18px rgba(255,213,79,0.5))' }}
                                    />
                                </a>
                            </div>

                            {/* Product ecosystem — a cinematic, always-dark strip
                                so every wordmark stays crisp in both themes. */}
                            <div className="mt-7">
                                <div className="mb-4 flex items-center justify-center gap-3">
                                    <span className="h-px w-8 bg-gradient-to-r from-transparent to-gold-500/40" />
                                    <span className="text-[8px] font-bold uppercase tracking-[0.26em] text-amber-700/70 dark:text-gold-500/55 sm:text-[9px]">
                                        Explore Synergy
                                    </span>
                                    <span className="h-px w-8 bg-gradient-to-l from-transparent to-gold-500/40" />
                                </div>

                                <div className="relative overflow-hidden rounded-2xl border border-white/[0.08] bg-[#06060b]
                                    shadow-[inset_0_1px_0_rgba(255,255,255,0.06),0_18px_40px_-24px_rgba(0,0,0,0.9)]">
                                    <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_15%_0%,rgba(227,6,19,0.2),transparent_45%),radial-gradient(circle_at_85%_10%,rgba(87,184,224,0.18),transparent_45%)]" />

                                    <div className="relative grid grid-cols-3 divide-x divide-white/[0.06]">
                                        {PARTNERS.map((partner) => (
                                            <a
                                                key={partner.name}
                                                href={partner.href}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                title={`${partner.name} — opens in a new tab`}
                                                aria-label={`Visit ${partner.name} — opens in a new tab`}
                                                className="group relative flex h-16 items-center justify-center overflow-hidden px-1.5
                                                    transition-colors duration-300 hover:bg-white/[0.025]
                                                    focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gold-500/50 sm:h-20 sm:px-2"
                                            >
                                                <span
                                                    className="pointer-events-none absolute inset-0 opacity-0 transition-opacity duration-500 group-hover:opacity-100"
                                                    style={{ background: `radial-gradient(ellipse at 50% 0%, ${partner.glow}, transparent 70%)` }}
                                                />
                                                <span className="pointer-events-none absolute inset-y-0 left-[-60%] w-1/2 skew-x-[-20deg] bg-gradient-to-r from-transparent via-white/[0.1] to-transparent transition-all duration-700 ease-out group-hover:left-[130%]" />

                                                <img
                                                    src={appUrl(partner.logo)}
                                                    alt={`${partner.name} logo`}
                                                    className={`relative z-10 w-auto max-w-full object-contain opacity-80 transition-all duration-500 group-hover:scale-105 group-hover:opacity-100 ${partner.logoClass}`}
                                                />
                                            </a>
                                        ))}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </motion.div>

                    {/* Main columns */}
                    <div className="grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-3">
                        {/* Brand */}
                        <div>
                            <TicketClubBrand
                                href="/"
                                imageClassName="h-8 w-auto transition-transform duration-300 group-hover:scale-105"
                                wordmarkClassName="text-lg font-extrabold tracking-tight text-neutral-900 dark:text-white"
                            />
                            <p className="mt-4 max-w-xs text-sm leading-relaxed text-neutral-500 dark:text-white/40">
                                Book tickets in seconds, pay securely, and carry your QR pass straight to the gate — no account needed.
                            </p>
                            <div className="mt-5 inline-flex items-center gap-2 rounded-full border border-neutral-200 dark:border-white/[0.07] bg-white dark:bg-white/[0.03] px-3.5 py-1.5">
                                <span className="h-1.5 w-1.5 rounded-full bg-green-400 animate-pulse" />
                                <span className="text-[11px] font-medium tracking-wide text-neutral-500 dark:text-white/50">Booking is live</span>
                            </div>
                        </div>

                        {/* Explore */}
                        <div>
                            <h3 className="mb-5 text-xs font-bold uppercase tracking-[0.22em] text-neutral-500 dark:text-white/50">Explore</h3>
                            <ul className="space-y-1.5">
                                {EXPLORE.map((item) => (
                                    <li key={item.href}>
                                        <Link
                                            href={appUrl(item.href)}
                                            className="group -ml-2 inline-flex min-h-[40px] items-center gap-2 rounded-lg px-2 text-sm text-neutral-500 transition-colors hover:bg-neutral-900/[0.04] hover:text-neutral-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40 dark:text-white/50 dark:hover:bg-white/[0.05] dark:hover:text-white"
                                        >
                                            <span className="h-px w-0 bg-gold-500 transition-all duration-300 group-hover:w-3.5" />
                                            {item.label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>

                        {/* Your ticket */}
                        <div>
                            <h3 className="mb-5 text-xs font-bold uppercase tracking-[0.22em] text-neutral-500 dark:text-white/50">Your Ticket</h3>
                            <ul className="space-y-1.5">
                                {HELP.map((item) => (
                                    <li key={item.label}>
                                        <Link
                                            href={appUrl(item.href)}
                                            className="group -ml-2 inline-flex min-h-[40px] items-center gap-2 rounded-lg px-2 text-sm text-neutral-500 transition-colors hover:bg-neutral-900/[0.04] hover:text-neutral-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40 dark:text-white/50 dark:hover:bg-white/[0.05] dark:hover:text-white"
                                        >
                                            <span className="h-px w-0 bg-primary-400 transition-all duration-300 group-hover:w-3.5" />
                                            {item.label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </div>
                </div>

                {/* Bottom bar */}
                <div className="border-t border-neutral-200 dark:border-white/[0.05]">
                    <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-5 text-center sm:flex-row sm:px-6 sm:text-left lg:px-8">
                        <p className="text-xs text-neutral-500 dark:text-white/30">
                            &copy; {year}{' '}
                            <a
                                href="https://synergyinterface.com/web/"
                                target="_blank"
                                rel="noopener noreferrer"
                                className="font-semibold text-amber-700 dark:text-gold-500/80 transition-colors hover:text-amber-800 dark:hover:text-gold-400 hover:underline underline-offset-2"
                            >
                                Synergy Interface Ltd.
                            </a>{' '}
                            All rights reserved.
                        </p>
                        <p className="text-xs text-neutral-500 dark:text-white/25">
                            Crafted with <span className="text-primary-500 dark:text-primary-400">&hearts;</span> by{' '}
                            <a
                                href="https://synergyinterface.com/web/"
                                target="_blank"
                                rel="noopener noreferrer"
                                className="font-medium text-neutral-500 dark:text-white/40 transition-colors hover:text-neutral-900 dark:hover:text-white hover:underline underline-offset-2"
                            >
                                Synergy Interface Ltd.
                            </a>
                        </p>
                    </div>
                </div>
            </div>
        </footer>
    );
}