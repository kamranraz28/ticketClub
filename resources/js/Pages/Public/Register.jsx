import { useEffect, useMemo, useRef, useState } from 'react';
import { Link, Head, router, usePage } from '@inertiajs/react';
import { motion, AnimatePresence } from 'framer-motion';
import PublicLayout from '../../Components/Layout/PublicLayout';
import EventCover from '../../Components/Events/EventCover';
import TextInput from '@/Components/TextInput';
import InputLabel from '@/Components/InputLabel';
import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';

const easeOut = [0.22, 1, 0.36, 1];
const springTransition = { type: 'spring', stiffness: 300, damping: 24 };

/* Clear line-art ticket used for the registration header and step marker. */
function TicketIcon({ className = 'h-5 w-5' }) {
    return (
        <svg
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth={1.7}
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            focusable="false"
        >
            <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z" />
            <path d="M13 5v2" />
            <path d="M13 11v2" />
            <path d="M13 17v2" />
        </svg>
    );
}

/* -- CSRF helpers ----------------------------------------------------------
   A page that sat open can carry a token from a session that has since
   rotated (expiry, garbage collection, a login in another tab). Every
   POST then dies with a 419 "CSRF token mismatch". These helpers pull the
   token of the *current* session and retry once instead of showing that
   error to the attendee. */
const readCsrfToken = () => document.querySelector('meta[name=csrf-token]')?.content ?? '';

const writeCsrfToken = (token) => {
    const meta = document.querySelector('meta[name=csrf-token]');
    if (meta && token) meta.setAttribute('content', token);
};

const refreshCsrfToken = async (uuid) => {
    const res = await fetch(appUrl(`/browse/${uuid}/csrf-token`), {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });

    if (!res.ok) throw new Error('Could not refresh the CSRF token.');

    const data = await res.json();
    writeCsrfToken(data.token);

    return data.token;
};

// The public site is dark by default, so fields carry explicit dark colours.
const FIELD_CLASSES = '!bg-white/80 !border-neutral-200/80 !text-neutral-900 !placeholder-neutral-400 dark:!bg-white/[0.06] dark:!border-white/[0.1] dark:!text-white dark:!placeholder-white/30 !backdrop-blur-sm';

const INFO_ICONS = {
    date: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    time: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
    venue: 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z',
};

const FIELD_ICONS = {
    name: (
        <svg className="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.6}>
            <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
        </svg>
    ),
    email: (
        <svg className="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.6}>
            <path strokeLinecap="round" strokeLinejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
        </svg>
    ),
    phone: (
        <svg className="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.6}>
            <path strokeLinecap="round" strokeLinejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />
        </svg>
    ),
    globe: (
        <svg className="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.6}>
            <path strokeLinecap="round" strokeLinejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418" />
        </svg>
    ),
    tshirt: (
        <svg className="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.6}>
            <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
        </svg>
    ),
    voucher: (
        <svg className="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.6}>
            <path strokeLinecap="round" strokeLinejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
            <path strokeLinecap="round" strokeLinejoin="round" d="M6 6h.008v.008H6V6z" />
        </svg>
    ),
};

/* ─── Floating orbs background ────────────────────────────────────── */
function CinematicOrbs() {
    return (
        <div className="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
            {/* Primary indigo orb */}
            <div className="animate-orb-drift absolute -top-20 left-1/4 h-[500px] w-[500px] rounded-full bg-indigo-500/[0.08] dark:bg-indigo-500/[0.12] blur-[100px]" />
            {/* Violet accent orb */}
            <div className="animate-orb-drift-alt absolute top-1/3 -right-20 h-[400px] w-[400px] rounded-full bg-violet-500/[0.07] dark:bg-violet-500/[0.1] blur-[90px]" style={{ animationDelay: '-3s' }} />
            {/* Rose warm accent */}
            <div className="animate-orb-drift absolute bottom-0 left-1/3 h-[350px] w-[350px] rounded-full bg-rose-500/[0.05] dark:bg-rose-400/[0.06] blur-[80px]" style={{ animationDelay: '-7s' }} />
            {/* Cyan cool accent */}
            <div className="animate-orb-drift-alt absolute top-2/3 left-10 h-[250px] w-[250px] rounded-full bg-cyan-400/[0.04] dark:bg-cyan-400/[0.06] blur-[70px]" style={{ animationDelay: '-5s' }} />
            {/* Subtle grid overlay */}
            <div className="absolute inset-0 bg-[linear-gradient(rgba(99,102,241,0.015)_1px,transparent_1px),linear-gradient(90deg,rgba(99,102,241,0.015)_1px,transparent_1px)] dark:bg-[linear-gradient(rgba(99,102,241,0.03)_1px,transparent_1px),linear-gradient(90deg,rgba(99,102,241,0.03)_1px,transparent_1px)] bg-[size:64px_64px]" />
        </div>
    );
}

/* ─── Animated step progress ────────────────────────────────────── */
function StepProgress({ selectedCategory }) {
    const steps = [
        { label: 'Select Pass', icon: <TicketIcon className="h-4 w-4" /> },
        { label: 'Your Details', icon: '✍️' },
        { label: 'Confirm', icon: '✅' },
    ];
    // step 0 = picking category, step 1 = filling details, step 2 = ready to confirm
    const activeIdx = !selectedCategory ? 0 : 1;

    return (
        <div className="relative mb-8">
            {/* Background track */}
            <div className="absolute top-5 left-0 right-0 h-[2px] bg-neutral-200/60 dark:bg-white/[0.06] rounded-full mx-12" />
            {/* Active track fill */}
            <motion.div
                className="absolute top-5 left-12 h-[2px] rounded-full bg-gradient-to-r from-indigo-500 via-violet-500 to-purple-500"
                initial={{ width: '0%' }}
                animate={{ width: activeIdx >= 1 ? '50%' : '0%' }}
                transition={{ duration: 0.8, ease: easeOut }}
            />

            <div className="relative flex items-start justify-between">
                {steps.map((step, idx) => {
                    const done = idx === 0 && !!selectedCategory;
                    const current = idx === activeIdx;
                    const future = idx > activeIdx;

                    return (
                        <div key={step.label} className="flex flex-col items-center gap-2 z-10">
                            <motion.div
                                animate={{
                                    scale: current ? 1.05 : 1,
                                    y: current ? -2 : 0,
                                }}
                                transition={springTransition}
                                className={`relative flex h-10 w-10 items-center justify-center rounded-xl text-sm transition-all duration-500 ${done
                                        ? 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-500/25 dark:shadow-indigo-500/40'
                                        : current
                                            ? 'bg-white dark:bg-white/[0.08] border-2 border-indigo-500 dark:border-indigo-400 text-indigo-600 dark:text-indigo-400 shadow-lg shadow-indigo-500/10 dark:shadow-indigo-500/20'
                                            : 'bg-neutral-100 dark:bg-white/[0.04] border border-neutral-200/50 dark:border-white/[0.06] text-neutral-400 dark:text-white/20'
                                    }`}
                            >
                                {done ? (
                                    <motion.svg
                                        initial={{ scale: 0 }}
                                        animate={{ scale: 1 }}
                                        transition={springTransition}
                                        className="h-4 w-4"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        strokeWidth={3}
                                        stroke="currentColor"
                                    >
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </motion.svg>
                                ) : (
                                    <span className="text-xs">{step.icon}</span>
                                )}
                                {current && (
                                    <motion.div
                                        className="absolute inset-0 rounded-xl border-2 border-indigo-400/50 dark:border-indigo-400/30"
                                        animate={{ scale: [1, 1.15, 1], opacity: [0.5, 0, 0.5] }}
                                        transition={{ duration: 2, repeat: Infinity, ease: 'easeInOut' }}
                                    />
                                )}
                            </motion.div>
                            <span className={`text-[11px] font-semibold tracking-wide whitespace-nowrap transition-colors duration-300 ${current
                                    ? 'text-indigo-600 dark:text-indigo-400'
                                    : done
                                        ? 'text-neutral-600 dark:text-white/50'
                                        : 'text-neutral-400 dark:text-white/20'
                                }`}>
                                {step.label}
                            </span>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}

/* ─── Section header with animated accent ──────────────────────── */
function SectionHeader({ number, title, badge, icon }) {
    return (
        <div className="mb-5 flex items-center gap-3">
            <motion.span
                whileHover={{ scale: 1.1, rotate: 3 }}
                className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white shadow-md shadow-indigo-500/20 dark:shadow-indigo-500/30"
            >
                {number}
            </motion.span>
            <div className="flex items-center gap-2 min-w-0">
                <span className="text-sm font-bold text-neutral-800 dark:text-white tracking-tight">{title}</span>
                {badge && (
                    <span className="rounded-full bg-indigo-500/10 dark:bg-indigo-500/15 px-2.5 py-0.5 text-[11px] font-bold text-indigo-600 dark:text-indigo-400">
                        {badge}
                    </span>
                )}
            </div>
        </div>
    );
}

/* ─── Prefixed input wrapper ──────────────────────────────────── */
function IconInput({ icon, children }) {
    return (
        <div className="group relative">
            <span className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-400 dark:text-white/25 transition-colors duration-200 group-focus-within:text-indigo-500 dark:group-focus-within:text-indigo-400 z-10">
                {icon}
            </span>
            <div className="[&_input]:!pl-11 [&_select]:!pl-11">
                {children}
            </div>
        </div>
    );
}

/* ─── Category selection card ─────────────────────────────────── */
function CategoryCard({ category, isSelected, onSelect }) {
    const price = Number(category.price ?? 0);
    return (
        <motion.button
            type="button"
            onClick={() => !category.is_full && onSelect(String(category.id))}
            disabled={category.is_full}
            whileHover={!category.is_full ? { y: -2, scale: 1.01 } : {}}
            whileTap={!category.is_full ? { scale: 0.98 } : {}}
            className={`group relative w-full text-left rounded-2xl border-2 p-4 transition-all duration-300 overflow-hidden ${category.is_full
                    ? 'border-neutral-200/50 dark:border-white/[0.04] bg-neutral-50/50 dark:bg-white/[0.01] opacity-50 cursor-not-allowed'
                    : isSelected
                        ? 'border-indigo-500/70 dark:border-indigo-400/50 bg-indigo-50/50 dark:bg-indigo-500/[0.06] shadow-lg shadow-indigo-500/10 dark:shadow-indigo-500/15'
                        : 'border-neutral-200/60 dark:border-white/[0.06] bg-white/60 dark:bg-white/[0.02] hover:border-indigo-300 dark:hover:border-indigo-500/30 hover:bg-indigo-50/30 dark:hover:bg-indigo-500/[0.03] hover:shadow-md'
                }`}
        >
            {/* Selection indicator */}
            {isSelected && (
                <motion.div
                    layoutId="category-selected-bg"
                    className="absolute inset-0 bg-gradient-to-br from-indigo-500/[0.04] to-violet-500/[0.04] dark:from-indigo-500/[0.06] dark:to-violet-500/[0.06]"
                    transition={{ duration: 0.4, ease: easeOut }}
                />
            )}
            <div className="relative flex items-center justify-between gap-3">
                <div className="flex items-center gap-3 min-w-0">
                    {/* Radio circle */}
                    <div className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 transition-all duration-300 ${isSelected
                            ? 'border-indigo-500 bg-indigo-500 dark:border-indigo-400 dark:bg-indigo-500'
                            : 'border-neutral-300 dark:border-white/15 group-hover:border-indigo-400 dark:group-hover:border-indigo-500/50'
                        }`}>
                        {isSelected && (
                            <motion.div
                                initial={{ scale: 0 }}
                                animate={{ scale: 1 }}
                                transition={springTransition}
                                className="h-2 w-2 rounded-full bg-white"
                            />
                        )}
                    </div>
                    <div className="min-w-0">
                        <p className={`text-sm font-bold truncate transition-colors ${isSelected ? 'text-indigo-700 dark:text-indigo-300' : 'text-neutral-800 dark:text-white/80'
                            }`}>
                            {category.name}
                        </p>
                        {category.is_full && (
                            <p className="mt-0.5 text-[11px] font-medium text-red-500 dark:text-red-400">
                                Sold out
                            </p>
                        )}
                    </div>
                </div>
                <span className={`shrink-0 text-sm font-extrabold transition-colors ${isSelected
                        ? 'text-indigo-600 dark:text-indigo-400'
                        : price > 0
                            ? 'text-neutral-700 dark:text-white/60'
                            : 'text-emerald-600 dark:text-emerald-400'
                    }`}>
                    {price > 0 ? `BDT ${price.toLocaleString()}` : 'FREE'}
                </span>
            </div>
        </motion.button>
    );
}

/* ─── Animated notice banner ─────────────────────────────────── */
function NoticeBanner({ type, children, onDismiss }) {
    const styles = {
        error: 'border-red-500/20 bg-red-50/80 dark:bg-red-500/[0.08] text-red-600 dark:text-red-400',
        warning: 'border-amber-500/20 bg-amber-50/80 dark:bg-amber-500/[0.08] text-amber-700 dark:text-amber-400',
        success: 'border-emerald-500/20 bg-emerald-50/80 dark:bg-emerald-500/[0.08] text-emerald-700 dark:text-emerald-400',
    };
    const icons = {
        error: 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z',
        warning: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        success: 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    };

    return (
        <motion.div
            initial={{ opacity: 0, y: -10, height: 0, marginBottom: 0 }}
            animate={{ opacity: 1, y: 0, height: 'auto', marginBottom: 20 }}
            exit={{ opacity: 0, y: -6, height: 0, marginBottom: 0 }}
            transition={{ duration: 0.35, ease: easeOut }}
            className={`flex items-start gap-3 rounded-xl border px-4 py-3 text-sm backdrop-blur-sm ${styles[type]}`}
        >
            <svg className="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                <path strokeLinecap="round" strokeLinejoin="round" d={icons[type]} />
            </svg>
            <span className="flex-1">{children}</span>
        </motion.div>
    );
}


/* ─── Main component ────────────────────────────────────────────── */
export default function Register({ event, preselectedCategoryId, tshirtSizes = [] }) {
    const { errors, flash } = usePage().props;
    // Price comes only from the guest category, picked first.
    const guestCategories = event?.guestCategories ?? [];
    const [categoryId, setCategoryId] = useState(() => {
        const linked = guestCategories.find((c) => String(c.id) === String(preselectedCategoryId));
        if (linked && !linked.is_full) return String(linked.id);
        return guestCategories.length === 1 && !guestCategories[0].is_full ? String(guestCategories[0].id) : '';
    });
    const [form, setForm] = useState({
        name: '',
        email: '',
        phone: '',
        nationality: '',
        tshirt_size: '',
        voucher_code: '',
    });
    const [natQuery, setNatQuery] = useState('');
    const [natOpen, setNatOpen] = useState(false);
    const nationalities = event?.nationalities ?? [];
    const natMatches = useMemo(() => {
        const q = natQuery.trim().toLowerCase();
        const list = q
            ? nationalities.filter((n) => n.name.toLowerCase().includes(q) || n.code.toLowerCase().includes(q))
            : nationalities;
        return list.slice(0, 50);
    }, [nationalities, natQuery]);
    const natName = (code) => nationalities.find((n) => n.code === code)?.name ?? code;
    const pickNationality = (code) => {
        const n = nationalities.find((x) => x.code === code);
        setForm((f) => ({ ...f, nationality: code }));
        setNatQuery(n ? n.name : '');
        setNatOpen(false);
    };

    // T-shirt size mirrors the nationality dropdown exactly.
    const [tshirtOpen, setTshirtOpen] = useState(false);
    const [tshirtQuery, setTshirtQuery] = useState('');
    const tshirtMatches = useMemo(() => {
        const q = tshirtQuery.trim().toLowerCase();
        return q ? tshirtSizes.filter((s) => s.toLowerCase().includes(q)) : tshirtSizes;
    }, [tshirtSizes, tshirtQuery]);
    const pickTshirt = (size) => {
        setForm((f) => ({ ...f, tshirt_size: size }));
        setTshirtQuery(size);
        setTshirtOpen(false);
    };
    const [submitting, setSubmitting] = useState(false);
    const [notice, setNotice] = useState('');

    const fmtDate = (d) => d ? new Date(d).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' }) : '';
    const fmtTime = (d) => d ? new Date(d).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }) : '';

    // Which classes each pass unlocks is configured per module in the admin
    // panel, so the form only carries price and benefits — nothing to pick.
    const selectedCategory = useMemo(
        () => guestCategories.find((c) => String(c.id) === String(categoryId)) ?? null,
        [guestCategories, categoryId]
    );
    const price = selectedCategory ? Number(selectedCategory.price ?? 0) : 0;
    const total = price;

    // Live voucher preview while typing: code + email combo, usage cap and
    // the discounted total. Checkout re-validates — this is display only.
    const [voucherCheck, setVoucherCheck] = useState({ state: 'idle', message: '', discount: 0, total: null });
    const voucherSeq = useRef(0);
    useEffect(() => {
        const code = (form.voucher_code || '').trim();
        if (!code) {
            setVoucherCheck({ state: 'idle', message: '', discount: 0, total: null });
            return;
        }
        setVoucherCheck((v) => (v.state === 'valid' ? v : { ...v, state: 'checking', message: '' }));
        const seq = ++voucherSeq.current;
        const t = setTimeout(async () => {
            try {
                const payload = {
                    voucher_code: code,
                    email: form.email,
                    guest_category_id: selectedCategory ? selectedCategory.id : null,
                };
                const post = (csrf) => fetch(appUrl(`/browse/${event.uuid}/check-voucher`), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                    },
                    body: JSON.stringify(payload),
                });

                // A 419 means this page holds a token from a session that has
                // since rotated: fetch the current token and try once more.
                let res = await post(readCsrfToken());

                if (res.status === 419) {
                    res = await post(await refreshCsrfToken(event.uuid));
                }

                const data = await res.json().catch(() => ({}));

                if (res.status === 419) {
                    if (voucherSeq.current !== seq) return;
                    setVoucherCheck({ state: 'invalid', message: 'Your session expired - refresh the page to check this code again.', discount: 0, total: null });
                    return;
                }
                if (voucherSeq.current !== seq) return;
                if (data.valid) {
                    setVoucherCheck({ state: 'valid', message: data.message, discount: Number(data.discount_amount ?? 0), total: Number(data.total ?? total) });
                } else {
                    setVoucherCheck({ state: 'invalid', message: data.message || 'That voucher code did not work.', discount: 0, total: null });
                }
            } catch (e) {
                if (voucherSeq.current !== seq) return;
                setVoucherCheck({ state: 'invalid', message: 'Could not verify that code right now — try again.', discount: 0, total: null });
            }
        }, 500);
        return () => clearTimeout(t);
    }, [form.voucher_code, form.email, categoryId]);

    const displayTotal = voucherCheck.state === 'valid' && voucherCheck.total !== null
        ? voucherCheck.total
        : total;

    const needCategory = !selectedCategory;

    const set = (key) => (e) => setForm((f) => ({ ...f, [key]: e.target.value }));

    const submit = (e) => {
        e.preventDefault();
        if (needCategory) {
            setNotice('Please select your guest category first.');
            document.getElementById('reg-category')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }
        if (selectedCategory?.is_full) {
            setNotice('That category is sold out. Please choose another one.');
            document.getElementById('reg-category')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }
        setSubmitting(true);

        // A form left open for a while can post a token the server no longer
        // recognises, so refresh the session token before submitting.
        refreshCsrfToken(event.uuid)
            .catch(() => null)
            .finally(() => {
                router.post(appUrl(`/browse/${event.uuid}/register`), {
                    ...form,
                    guest_category_id: selectedCategory.id,
                }, {
                    onError: () => setSubmitting(false),
                    onFinish: () => setSubmitting(false),
                });
            });
    };

    return (
        <PublicLayout>
            <Head title={`Register — ${event?.title ?? 'Event'}`} />

            {/* ── Page wrapper ── */}
            <div className="register-page relative min-h-screen overflow-x-hidden">
                <CinematicOrbs />

                <div className="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-28 pb-20 sm:pt-32">
                    <motion.div
                        initial={{ opacity: 0, y: 30 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ duration: 0.7, ease: easeOut }}
                    >
                        {/* Back link */}
                        <motion.div
                            initial={{ opacity: 0, x: -16 }}
                            animate={{ opacity: 1, x: 0 }}
                            transition={{ delay: 0.1, duration: 0.5 }}
                        >
                            <Link
                                href={appUrl(`/browse/${event.uuid}`)}
                                className="group inline-flex items-center gap-2.5 text-sm text-neutral-500 dark:text-white/35 transition-all hover:text-neutral-800 dark:hover:text-white/70 mb-8"
                            >
                                <span className="flex h-8 w-8 items-center justify-center rounded-xl border border-neutral-200/70 dark:border-white/[0.08] bg-white/80 dark:bg-white/[0.03] backdrop-blur-sm transition-all duration-300 group-hover:border-indigo-300 dark:group-hover:border-indigo-500/30 group-hover:bg-indigo-50 dark:group-hover:bg-indigo-500/[0.06] group-hover:shadow-md group-hover:shadow-indigo-500/5">
                                    <svg className="h-3.5 w-3.5 transition-transform duration-300 group-hover:-translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M15 19l-7-7 7-7" />
                                    </svg>
                                </span>
                                <span className="font-medium">Back to event</span>
                            </Link>
                        </motion.div>

                        <div className="grid grid-cols-1 lg:grid-cols-5 gap-8 lg:gap-10 items-start">

                            {/* ══════════════════════════════════════════════════════
                                LEFT COLUMN: Event summary card
                               ══════════════════════════════════════════════════════ */}
                            <div className="lg:col-span-2 space-y-5">
                                {/* Cover with cinematic overlay */}
                                <motion.div
                                    initial={{ opacity: 0, scale: 0.96 }}
                                    animate={{ opacity: 1, scale: 1 }}
                                    transition={{ delay: 0.15, duration: 0.6, ease: easeOut }}
                                    className="relative aspect-[21/9] overflow-hidden rounded-2xl shadow-xl shadow-black/10 dark:shadow-black/30"
                                >
                                    <EventCover event={event} />
                                    <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-black/5" />
                                    {/* Film grain texture */}
                                    <div className="absolute inset-0 opacity-[0.015] dark:opacity-[0.03] mix-blend-overlay bg-[url('data:image/svg+xml;charset=utf-8,%3Csvg%20viewBox%3D%220%200%20200%20200%22%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%3E%3Cfilter%20id%3D%22noise%22%3E%3CfeTurbulence%20type%3D%22fractalNoise%22%20baseFrequency%3D%220.65%22%20numOctaves%3D%223%22%20stitchTiles%3D%22stitch%22%2F%3E%3C%2Ffilter%3E%3Crect%20width%3D%22100%25%22%20height%3D%22100%25%22%20filter%3D%22url(%23noise)%22%2F%3E%3C%2Fsvg%3E')]" />

                                    {/* Event type badge */}
                                    <div className="absolute top-3 left-3">
                                        <span className="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-black/40 px-3 py-1 text-[11px] font-bold text-white/90 backdrop-blur-xl">
                                            <span className="h-1.5 w-1.5 rounded-full bg-indigo-400 animate-pulse" />
                                            {event.event_type?.toUpperCase()}
                                        </span>
                                    </div>

                                    {/* Price badge on cover */}
                                    {selectedCategory && (
                                        <div className="absolute bottom-3 right-3">
                                            <AnimatePresence mode="wait">
                                                <motion.span
                                                    key={price}
                                                    initial={{ opacity: 0, scale: 0.85, y: 6 }}
                                                    animate={{ opacity: 1, scale: 1, y: 0 }}
                                                    exit={{ opacity: 0, scale: 0.85 }}
                                                    className={`inline-flex items-center rounded-xl px-3 py-1.5 text-sm font-extrabold backdrop-blur-xl ${price > 0
                                                            ? 'bg-indigo-600/80 text-white shadow-lg shadow-indigo-500/30'
                                                            : 'bg-emerald-600/80 text-white shadow-lg shadow-emerald-500/30'
                                                        }`}
                                                >
                                                    {price > 0 ? `BDT ${price.toLocaleString()}` : 'FREE'}
                                                </motion.span>
                                            </AnimatePresence>
                                        </div>
                                    )}
                                </motion.div>

                                {/* Info card with glass effect */}
                                <motion.div
                                    initial={{ opacity: 0, y: 20 }}
                                    animate={{ opacity: 1, y: 0 }}
                                    transition={{ delay: 0.22, duration: 0.5, ease: easeOut }}
                                    className="relative overflow-hidden rounded-2xl border border-neutral-200/60 dark:border-white/[0.06] bg-white/70 dark:bg-white/[0.025] p-5 backdrop-blur-2xl shadow-lg shadow-black/[0.03] dark:shadow-black/20"
                                >
                                    {/* Subtle inner glow */}
                                    <div className="absolute top-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-white/60 dark:via-white/[0.06] to-transparent" />

                                    <h1 className="text-xl font-extrabold tracking-tight text-neutral-900 dark:text-white leading-snug">
                                        {event.title}
                                    </h1>

                                    <div className="mt-4 space-y-2.5">
                                        {[
                                            { icon: INFO_ICONS.date, label: 'Date', value: fmtDate(event.start_date) },
                                            { icon: INFO_ICONS.time, label: 'Time', value: `${fmtTime(event.start_date)} – ${fmtTime(event.end_date)}` },
                                            ...(event.venue_name ? [{ icon: INFO_ICONS.venue, label: 'Venue', value: event.venue_name }] : []),
                                        ].map((row, idx) => (
                                            <motion.div
                                                key={row.label}
                                                initial={{ opacity: 0, x: -10 }}
                                                animate={{ opacity: 1, x: 0 }}
                                                transition={{ delay: 0.3 + idx * 0.08, duration: 0.4 }}
                                                className="flex items-center gap-3 text-sm"
                                            >
                                                <span className="flex h-9 w-9 items-center justify-center rounded-xl border border-neutral-100/80 dark:border-white/[0.05] bg-gradient-to-br from-indigo-50 to-violet-50 dark:from-indigo-500/10 dark:to-violet-500/10 text-indigo-600 dark:text-indigo-400 shadow-sm">
                                                    <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.8}>
                                                        <path strokeLinecap="round" strokeLinejoin="round" d={row.icon} />
                                                    </svg>
                                                </span>
                                                <p className="text-neutral-700 dark:text-white/60">
                                                    <span className="mr-1.5 text-[10px] font-bold uppercase tracking-wider text-neutral-400 dark:text-white/25">{row.label}</span>
                                                    {row.value}
                                                </p>
                                            </motion.div>
                                        ))}
                                    </div>

                                    {/* Category / price summary */}
                                    <div className="mt-5 flex flex-col items-start gap-2 border-t border-neutral-100/80 pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-white/[0.05]">
                                        <div className="min-w-0">
                                            <span className="block text-xs font-semibold uppercase tracking-wider text-neutral-400 dark:text-white/30">
                                                {selectedCategory ? selectedCategory.name : 'Select your category'}
                                            </span>
                                        </div>
                                        {selectedCategory ? (
                                            displayTotal > 0 ? (
                                                <span className="animate-gradient-text bg-gradient-to-r from-indigo-600 via-violet-600 to-indigo-500 dark:from-indigo-400 dark:via-violet-400 dark:to-indigo-300 bg-clip-text text-2xl font-extrabold text-transparent">
                                                    BDT {displayTotal.toLocaleString()}
                                                </span>
                                            ) : (
                                                <span className="bg-gradient-to-r from-emerald-500 to-teal-500 bg-clip-text text-2xl font-extrabold text-transparent">
                                                    Free
                                                </span>
                                            )
                                        ) : (
                                            <span className="text-xs font-semibold text-neutral-400 dark:text-white/25">
                                                Price shown after category
                                            </span>
                                        )}
                                    </div>
                                    {voucherCheck.state === 'valid' && voucherCheck.discount > 0 && (
                                        <motion.p
                                            initial={{ opacity: 0, y: 4 }}
                                            animate={{ opacity: 1, y: 0 }}
                                            className="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300"
                                        >
                                            <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                                <path strokeLinecap="round" strokeLinejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            Voucher saves BDT {voucherCheck.discount.toLocaleString()}
                                        </motion.p>
                                    )}
                                </motion.div>

                                {/* No-account notice */}
                                <motion.div
                                    initial={{ opacity: 0, y: 18 }}
                                    animate={{ opacity: 1, y: 0 }}
                                    transition={{ delay: 0.35, duration: 0.5, ease: easeOut }}
                                    className="relative overflow-hidden rounded-2xl border border-indigo-500/15 dark:border-indigo-400/10 bg-gradient-to-br from-indigo-500/[0.05] to-violet-500/[0.03] dark:from-indigo-500/[0.06] dark:to-violet-500/[0.04] p-4 backdrop-blur-sm"
                                >
                                    <div className="absolute -right-10 -top-10 h-28 w-28 rounded-full bg-indigo-500/15 dark:bg-indigo-400/10 blur-2xl" />
                                    <div className="absolute -left-6 -bottom-6 h-20 w-20 rounded-full bg-violet-500/10 blur-xl" />
                                    <p className="relative text-sm leading-relaxed text-indigo-700/80 dark:text-indigo-300/80">
                                        🎟️ No account needed. Enter your details, pay securely, and your ticket is emailed to you instantly.{' '}
                                        Lost it? Find it any time via{' '}
                                        <Link href={appUrl('/track-tickets')} className="font-semibold underline underline-offset-2 decoration-indigo-400/40 hover:decoration-indigo-400 transition-colors">
                                            Track Tickets
                                        </Link>.
                                    </p>
                                </motion.div>
                            </div>

                            {/* ══════════════════════════════════════════════════════
                                RIGHT COLUMN: Registration form
                               ══════════════════════════════════════════════════════ */}
                            <motion.div
                                initial={{ opacity: 0, y: 28 }}
                                animate={{ opacity: 1, y: 0 }}
                                transition={{ delay: 0.2, duration: 0.7, ease: easeOut }}
                                className="lg:col-span-3 relative"
                            >
                                {/* Glowing border wrapper */}
                                <div className="relative rounded-3xl p-px">
                                    {/* Animated gradient border */}
                                    <div className="absolute inset-0 rounded-3xl bg-gradient-to-br from-indigo-500/40 via-violet-500/20 to-rose-400/25 animate-border-glow" />
                                    <div className="absolute inset-0 rounded-3xl bg-gradient-to-b from-white/5 to-transparent" />

                                    <form
                                        onSubmit={submit}
                                        className="relative rounded-[calc(1.5rem-1px)] bg-white/95 dark:bg-[#0a0a15]/90 p-6 sm:p-8 backdrop-blur-2xl"
                                    >
                                        {/* Inner top glow line */}
                                        <div className="absolute top-0 left-8 right-8 h-px bg-gradient-to-r from-transparent via-indigo-400/20 dark:via-indigo-400/10 to-transparent" />

                                        {/* Form header */}
                                        <motion.div
                                            initial={{ opacity: 0, y: 10 }}
                                            animate={{ opacity: 1, y: 0 }}
                                            transition={{ delay: 0.3, duration: 0.5 }}
                                            className="mb-8"
                                        >
                                            <div className="flex items-center gap-4">
                                                <motion.div
                                                    whileHover={{ scale: 1.05, rotate: -3 }}
                                                    className="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 via-violet-500 to-purple-600 shadow-xl shadow-indigo-500/25 dark:shadow-indigo-500/35"
                                                >
                                                    <TicketIcon className="h-8 w-8 text-white" />
                                                </motion.div>
                                                <div>
                                                    <h2 className="text-2xl font-extrabold tracking-tight text-neutral-900 dark:text-white">
                                                        Register for this Event
                                                    </h2>
                                                    <p className="text-sm text-neutral-500 dark:text-white/35 mt-1">
                                                        Your details are used only for this ticket.
                                                    </p>
                                                </div>
                                            </div>
                                            {/* Decorative line */}
                                            <div className="relative mt-6 h-px overflow-hidden rounded-full bg-neutral-100 dark:bg-white/[0.04]">
                                                <div className="line-flow absolute inset-0" />
                                            </div>
                                        </motion.div>

                                        {/* Step progress */}
                                        <StepProgress selectedCategory={selectedCategory} />

                                        {/* Flash error */}
                                        <AnimatePresence>
                                            {flash?.error && (
                                                <NoticeBanner type="error">{flash.error}</NoticeBanner>
                                            )}
                                        </AnimatePresence>

                                        {/* Notice */}
                                        <AnimatePresence>
                                            {notice && (
                                                <NoticeBanner type="warning">{notice}</NoticeBanner>
                                            )}
                                        </AnimatePresence>

                                        <div className="space-y-6">

                                            {/* ── Step 1: Category selection ── */}
                                            <motion.div
                                                id="reg-category"
                                                initial={{ opacity: 0, y: 12 }}
                                                animate={{ opacity: 1, y: 0 }}
                                                transition={{ delay: 0.35, duration: 0.5 }}
                                                className="rounded-2xl border border-neutral-100/80 dark:border-white/[0.05] bg-neutral-50/50 dark:bg-white/[0.015] p-5 backdrop-blur-sm"
                                            >
                                                <SectionHeader number="1" title="Select your guest category" />

                                                {guestCategories.length === 0 ? (
                                                    <p className="text-xs text-amber-600 dark:text-amber-400">⚠ No categories configured for this event yet.</p>
                                                ) : guestCategories.length <= 4 ? (
                                                    /* Card-based selection for ≤4 categories */
                                                    <div className="space-y-2.5">
                                                        {guestCategories.map((c) => (
                                                            <CategoryCard
                                                                key={c.id}
                                                                category={c}
                                                                isSelected={String(c.id) === categoryId}
                                                                onSelect={(id) => { setCategoryId(id); setNotice(''); }}
                                                            />
                                                        ))}
                                                    </div>
                                                ) : (
                                                    /* Dropdown for >4 categories */
                                                    <div className="relative">
                                                        <select
                                                            id="reg-category-select"
                                                            value={categoryId}
                                                            onChange={(e) => {
                                                                setCategoryId(e.target.value);
                                                                setNotice('');
                                                            }}
                                                            className={`w-full appearance-none rounded-xl border border-neutral-200/80 dark:border-white/[0.08] bg-white/80 dark:bg-white/[0.04] px-4 py-3.5 pr-10 text-sm text-neutral-900 dark:text-white backdrop-blur-sm transition-all duration-300 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none ${categoryId ? 'border-indigo-400/60 dark:border-indigo-500/40 ring-1 ring-indigo-400/20' : ''}`}
                                                        >
                                                            <option value="" className="bg-white text-neutral-900 dark:bg-dark-surface dark:text-white">— Select your category —</option>
                                                            {guestCategories.map((c) => (
                                                                <option key={c.id} value={c.id} disabled={c.is_full} className="bg-white text-neutral-900 dark:bg-dark-surface dark:text-white">
                                                                    {c.name} — BDT {Number(c.price).toLocaleString()}
                                                                    {c.is_full ? ' (Sold out)' : ''}
                                                                </option>
                                                            ))}
                                                        </select>
                                                        <span className="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-neutral-400 dark:text-white/25">
                                                            <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                                                                <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                                            </svg>
                                                        </span>
                                                    </div>
                                                )}

                                                <InputError message={errors.guest_category_id} className="!text-red-600 dark:!text-red-400 mt-1.5" />

                                                {/* Benefits panel */}
                                                <AnimatePresence>
                                                    {selectedCategory && (
                                                        <motion.div
                                                            initial={{ opacity: 0, height: 0, marginTop: 0 }}
                                                            animate={{ opacity: 1, height: 'auto', marginTop: 12 }}
                                                            exit={{ opacity: 0, height: 0, marginTop: 0 }}
                                                            transition={{ duration: 0.4, ease: easeOut }}
                                                            className="overflow-hidden"
                                                        >
                                                            <div className="rounded-xl border border-indigo-500/15 dark:border-indigo-400/10 bg-gradient-to-br from-indigo-50/50 to-violet-50/30 dark:from-indigo-500/[0.04] dark:to-violet-500/[0.02] p-4">
                                                                <div className="mb-3">
                                                                    <p className="text-[11px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">
                                                                        Your {selectedCategory.name} pass includes
                                                                    </p>
                                                                </div>
                                                                <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                                                    {[
                                                                        { label: 'Gift pack', value: selectedCategory.benefits?.gift_pack },
                                                                        { label: 'Festival T-shirt', value: selectedCategory.benefits?.tshirt },
                                                                        { label: 'Snacks & lunch', value: selectedCategory.benefits?.meals },
                                                                        {
                                                                            label: 'Program access',
                                                                            value: selectedCategory.benefits?.program_access === 'all'
                                                                                ? 'All programs'
                                                                                : selectedCategory.benefits?.program_access === 'selected'
                                                                                    ? 'Selected programs*'
                                                                                    : 'Not included',
                                                                        },
                                                                        { label: 'Dinner with special guests', value: selectedCategory.benefits?.vip_dinner },
                                                                    ].map(({ label, value }) => {
                                                                        const included = value === true || (typeof value === 'string' && value !== 'Not included');
                                                                        return (
                                                                            <div key={label} className="flex items-center justify-between gap-2 text-xs py-1">
                                                                                <span className="text-neutral-600 dark:text-white/50">{label}</span>
                                                                                <span className={`font-semibold ${included ? 'text-emerald-600 dark:text-emerald-400' : 'text-neutral-400 dark:text-white/20'}`}>
                                                                                    {typeof value === 'string' ? value : included ? '✓ Included' : '—'}
                                                                                </span>
                                                                            </div>
                                                                        );
                                                                    })}
                                                                </div>
                                                                {selectedCategory.benefits?.note && (
                                                                    <p className="mt-3 text-[11px] leading-relaxed text-neutral-500 dark:text-white/35 border-t border-indigo-500/10 dark:border-indigo-400/5 pt-2.5">
                                                                        {selectedCategory.benefits.note}
                                                                    </p>
                                                                )}
                                                            </div>
                                                        </motion.div>
                                                    )}
                                                </AnimatePresence>
                                            </motion.div>

                                            {/* ── Steps 2-3 (gated by category) ── */}
                                            <fieldset disabled={!selectedCategory} className={`block min-w-0 space-y-6 border-0 m-0 p-0 transition-all duration-500 ${!selectedCategory ? 'opacity-30 pointer-events-none select-none blur-[1px]' : ''}`}>

                                                {/* ── Personal details ── */}
                                                <motion.div
                                                    initial={{ opacity: 0, y: 12 }}
                                                    animate={{ opacity: selectedCategory ? 1 : 0.3, y: 0 }}
                                                    transition={{ delay: 0.4, duration: 0.5 }}
                                                    className="relative z-20 rounded-2xl border border-neutral-100/80 dark:border-white/[0.05] bg-neutral-50/50 dark:bg-white/[0.015] p-5 space-y-4 backdrop-blur-sm"
                                                >
                                                    <SectionHeader number="2" title="Your personal details" />

                                                    {/* Full name */}
                                                    <div>
                                                        <InputLabel value="Full name" className="!text-neutral-600 dark:!text-white/40 !text-[11px] !font-semibold !uppercase !tracking-wider mb-2" />
                                                        <IconInput icon={FIELD_ICONS.name}>
                                                            <TextInput
                                                                id="reg-name"
                                                                name="name"
                                                                type="text"
                                                                value={form.name}
                                                                onChange={set('name')}
                                                                placeholder="e.g. Mashrafe Rahman"
                                                                autoComplete="name"
                                                                className={`${FIELD_CLASSES} !rounded-xl !py-3.5 !transition-all !duration-300`}
                                                            />
                                                        </IconInput>
                                                        <InputError message={errors.name} className="!text-red-600 dark:!text-red-400 mt-1" />
                                                    </div>

                                                    {/* Email + Phone */}
                                                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                        <div>
                                                            <InputLabel value="Email address" className="!text-neutral-600 dark:!text-white/40 !text-[11px] !font-semibold !uppercase !tracking-wider mb-2" />
                                                            <IconInput icon={FIELD_ICONS.email}>
                                                                <TextInput
                                                                    id="reg-email"
                                                                    name="email"
                                                                    type="email"
                                                                    value={form.email}
                                                                    onChange={set('email')}
                                                                    placeholder="you@example.com"
                                                                    autoComplete="email"
                                                                    className={`${FIELD_CLASSES} !rounded-xl !py-3.5 !transition-all !duration-300`}
                                                                />
                                                            </IconInput>
                                                            <InputError message={errors.email} className="!text-red-600 dark:!text-red-400 mt-1" />
                                                        </div>
                                                        <div>
                                                            <InputLabel value="Phone (BD)" className="!text-neutral-600 dark:!text-white/40 !text-[11px] !font-semibold !uppercase !tracking-wider mb-2" />
                                                            <IconInput icon={FIELD_ICONS.phone}>
                                                                <TextInput
                                                                    id="reg-phone"
                                                                    name="phone"
                                                                    type="tel"
                                                                    value={form.phone}
                                                                    onChange={set('phone')}
                                                                    placeholder="01712 345678"
                                                                    autoComplete="tel"
                                                                    className={`${FIELD_CLASSES} !rounded-xl !py-3.5 !transition-all !duration-300`}
                                                                />
                                                            </IconInput>
                                                            <InputError message={errors.phone} className="!text-red-600 dark:!text-red-400 mt-1" />
                                                        </div>
                                                    </div>

                                                    {/* Nationality */}
                                                    <div className="relative">
                                                        <InputLabel value="Nationality" className="!text-neutral-600 dark:!text-white/40 !text-[11px] !font-semibold !uppercase !tracking-wider mb-2" />
                                                        <IconInput icon={FIELD_ICONS.globe}>
                                                            <TextInput
                                                                id="reg-nationality"
                                                                type="text"
                                                                value={natOpen ? natQuery : (form.nationality ? natName(form.nationality) : natQuery)}
                                                                onChange={(e) => { setNatQuery(e.target.value); setNatOpen(true); }}
                                                                onFocus={() => { setNatQuery(form.nationality ? natName(form.nationality) : ''); setNatOpen(true); }}
                                                                placeholder="Type to search your country…"
                                                                autoComplete="off"
                                                                className={`${FIELD_CLASSES} !rounded-xl !py-3.5 !transition-all !duration-300`}
                                                            />
                                                        </IconInput>
                                                        <AnimatePresence>
                                                            {natOpen && (
                                                                <>
                                                                    <div className="fixed inset-0 z-10" onClick={() => setNatOpen(false)} />
                                                                    <motion.ul
                                                                        initial={{ opacity: 0, y: -4, scale: 0.98 }}
                                                                        animate={{ opacity: 1, y: 0, scale: 1 }}
                                                                        exit={{ opacity: 0, y: -4, scale: 0.98 }}
                                                                        transition={{ duration: 0.2 }}
                                                                        className="absolute z-20 mt-1.5 max-h-56 w-full overflow-auto rounded-xl border border-neutral-200/80 dark:border-white/[0.08] bg-white/95 dark:bg-[#0e0e18]/95 shadow-2xl backdrop-blur-xl"
                                                                    >
                                                                        {natMatches.length === 0 && (
                                                                            <li className="px-4 py-3 text-sm text-neutral-400 dark:text-white/30">No country matches.</li>
                                                                        )}
                                                                        {natMatches.map((n) => (
                                                                            <li key={n.code}>
                                                                                <button
                                                                                    type="button"
                                                                                    onClick={() => pickNationality(n.code)}
                                                                                    className={`flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm transition-colors duration-150 hover:bg-indigo-50/70 dark:hover:bg-indigo-500/[0.08] ${form.nationality === n.code ? 'font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-50/40 dark:bg-indigo-500/[0.05]' : 'text-neutral-800 dark:text-white/70'}`}
                                                                                >
                                                                                    <span className="truncate">{n.name}</span>
                                                                                    <span className="shrink-0 text-[11px] text-neutral-400 dark:text-white/25">{n.code}</span>
                                                                                </button>
                                                                            </li>
                                                                        ))}
                                                                    </motion.ul>
                                                                </>
                                                            )}
                                                        </AnimatePresence>
                                                        <InputError message={errors.nationality} className="!text-red-600 dark:!text-red-400 mt-1" />
                                                    </div>

                                                    {/* T-shirt size */}
                                                    <div>
                                                        <div className="mb-2">
                                                            <InputLabel value="T-shirt size" className="!text-neutral-600 dark:!text-white/40 !text-[11px] !font-semibold !uppercase !tracking-wider" />
                                                        </div>
                                                        <div className="relative">
                                                            <IconInput icon={FIELD_ICONS.tshirt}>
                                                                <TextInput
                                                                    id="reg-tshirt"
                                                                    type="text"
                                                                    value={tshirtOpen ? tshirtQuery : form.tshirt_size}
                                                                    onChange={(e) => { setTshirtQuery(e.target.value); setTshirtOpen(true); }}
                                                                    onFocus={() => { setTshirtQuery(form.tshirt_size || ''); setTshirtOpen(true); }}
                                                                    placeholder="Select your size"
                                                                    autoComplete="off"
                                                                    className={`${FIELD_CLASSES} !rounded-xl !py-3.5 !transition-all !duration-300`}
                                                                />
                                                            </IconInput>
                                                            <AnimatePresence>
                                                                {tshirtOpen && (
                                                                    <>
                                                                        <div className="fixed inset-0 z-10" onClick={() => setTshirtOpen(false)} />
                                                                        <motion.ul
                                                                            initial={{ opacity: 0, y: -4, scale: 0.98 }}
                                                                            animate={{ opacity: 1, y: 0, scale: 1 }}
                                                                            exit={{ opacity: 0, y: -4, scale: 0.98 }}
                                                                            transition={{ duration: 0.2 }}
                                                                            className="absolute z-20 mt-1.5 max-h-56 w-full overflow-auto rounded-xl border border-neutral-200/80 dark:border-white/[0.08] bg-white/95 dark:bg-[#0e0e18]/95 shadow-2xl backdrop-blur-xl"
                                                                        >
                                                                            {tshirtMatches.length === 0 && (
                                                                                <li className="px-4 py-3 text-sm text-neutral-400 dark:text-white/30">No size matches.</li>
                                                                            )}
                                                                            {tshirtMatches.map((s) => (
                                                                                <li key={s}>
                                                                                    <button
                                                                                        type="button"
                                                                                        onClick={() => pickTshirt(s)}
                                                                                        className={`flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm transition-colors duration-150 hover:bg-indigo-50/70 dark:hover:bg-indigo-500/[0.08] ${form.tshirt_size === s ? 'font-bold text-indigo-600 dark:text-indigo-400 bg-indigo-50/40 dark:bg-indigo-500/[0.05]' : 'text-neutral-800 dark:text-white/70'}`}
                                                                                    >
                                                                                        <span className="truncate">{s}</span>
                                                                                    </button>
                                                                                </li>
                                                                            ))}
                                                                        </motion.ul>
                                                                    </>
                                                                )}
                                                            </AnimatePresence>
                                                        </div>
                                                        <InputError message={errors.tshirt_size} className="!text-red-600 dark:!text-red-400 mt-1" />
                                                    </div>
                                                </motion.div>

                                                {/* ── Step 3: Confirm & pay ── */}
                                                <motion.div
                                                    initial={{ opacity: 0, y: 12 }}
                                                    animate={{ opacity: selectedCategory ? 1 : 0.3, y: 0 }}
                                                    transition={{ delay: 0.45, duration: 0.5 }}
                                                    className="relative z-0 rounded-2xl border border-neutral-100/80 dark:border-white/[0.05] bg-neutral-50/50 dark:bg-white/[0.015] p-5 backdrop-blur-sm"
                                                >
                                                    <SectionHeader number="3" title="Confirm & pay" />
                                                    <div className="mb-3 flex items-center gap-2">
                                                        <span className="text-sm font-bold text-neutral-700 dark:text-white/70">Voucher code</span>
                                                        <span className="rounded-full bg-neutral-100/80 dark:bg-white/[0.04] px-2.5 py-0.5 text-[10px] font-semibold text-neutral-400 dark:text-white/25">
                                                            optional
                                                        </span>
                                                    </div>
                                                    <IconInput icon={FIELD_ICONS.voucher}>
                                                        <TextInput
                                                            id="reg-voucher"
                                                            name="voucher_code"
                                                            type="text"
                                                            value={form.voucher_code}
                                                            onChange={set('voucher_code')}
                                                            placeholder="e.g. WELCOME10"
                                                            className={`${FIELD_CLASSES} !rounded-xl !py-3.5 !uppercase !tracking-wider !font-mono !transition-all !duration-300`}
                                                        />
                                                    </IconInput>
                                                    <InputError message={errors.voucher_code} className="!text-red-600 dark:!text-red-400 mt-1" />

                                                    <AnimatePresence mode="wait">
                                                        {voucherCheck.state === 'checking' && (
                                                            <motion.p
                                                                key="checking"
                                                                initial={{ opacity: 0, y: 4 }}
                                                                animate={{ opacity: 1, y: 0 }}
                                                                exit={{ opacity: 0 }}
                                                                className="mt-3 flex items-center gap-2 text-xs text-neutral-500 dark:text-white/35"
                                                            >
                                                                <svg className="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                                                    <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                                                    <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                                                                </svg>
                                                                Checking voucher…
                                                            </motion.p>
                                                        )}
                                                        {voucherCheck.state === 'valid' && (
                                                            <motion.p
                                                                key="valid"
                                                                initial={{ opacity: 0, y: 4 }}
                                                                animate={{ opacity: 1, y: 0 }}
                                                                exit={{ opacity: 0 }}
                                                                className="mt-3 rounded-xl border border-emerald-500/20 bg-emerald-50/60 dark:bg-emerald-500/[0.06] px-3.5 py-2.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300"
                                                            >
                                                                ✓ {voucherCheck.message}
                                                            </motion.p>
                                                        )}
                                                        {voucherCheck.state === 'invalid' && voucherCheck.message && (
                                                            <motion.p
                                                                key="invalid"
                                                                initial={{ opacity: 0, y: 4 }}
                                                                animate={{ opacity: 1, y: 0 }}
                                                                exit={{ opacity: 0 }}
                                                                className="mt-3 rounded-xl border border-red-500/20 bg-red-50/60 dark:bg-red-500/[0.06] px-3.5 py-2.5 text-xs font-semibold text-red-600 dark:text-red-400"
                                                            >
                                                                {voucherCheck.message}
                                                            </motion.p>
                                                        )}
                                                    </AnimatePresence>
                                                </motion.div>

                                                {/* ── Submit ── */}
                                                <div className="space-y-4 pt-1">
                                                    <motion.button
                                                        type="submit"
                                                        disabled={submitting}
                                                        whileHover={{ scale: submitting ? 1 : 1.015, y: submitting ? 0 : -1 }}
                                                        whileTap={{ scale: submitting ? 1 : 0.985 }}
                                                        className={`btn-shimmer relative w-full overflow-hidden rounded-2xl px-6 py-4.5 text-sm font-bold text-white shadow-xl transition-all duration-300 disabled:cursor-not-allowed ${submitting
                                                                ? 'bg-neutral-400 dark:bg-neutral-600 shadow-none'
                                                                : displayTotal > 0
                                                                    ? 'bg-gradient-to-r from-indigo-600 via-violet-600 to-indigo-600 shadow-indigo-500/30 hover:shadow-2xl hover:shadow-indigo-500/25 dark:shadow-indigo-500/40'
                                                                    : 'bg-gradient-to-r from-emerald-500 via-teal-500 to-emerald-600 shadow-emerald-500/30 hover:shadow-2xl hover:shadow-emerald-500/25 dark:shadow-emerald-500/40'
                                                            }`}
                                                        style={{ backgroundSize: '200% 100%' }}
                                                    >
                                                        {submitting ? (
                                                            <span className="inline-flex items-center justify-center gap-2.5">
                                                                <svg className="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                                                    <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                                                    <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                                                                </svg>
                                                                Processing your registration…
                                                            </span>
                                                        ) : displayTotal > 0 ? (
                                                            <span className="inline-flex items-center justify-center gap-2.5">
                                                                <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                                                                </svg>
                                                                {selectedCategory ? `${selectedCategory.name} — ` : ''}
                                                                Proceed to Payment &nbsp;·&nbsp; BDT {displayTotal.toLocaleString()}
                                                            </span>
                                                        ) : (
                                                            <span className="inline-flex items-center justify-center gap-2.5">
                                                                <svg className="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                                                                    <path strokeLinecap="round" strokeLinejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 010 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 010-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375z" />
                                                                </svg>
                                                                Get My Free Ticket 🎉
                                                            </span>
                                                        )}
                                                    </motion.button>

                                                    {/* Fine-print */}
                                                    <p className="text-center text-[11px] leading-relaxed text-neutral-400 dark:text-white/20">
                                                        Your QR is checked at each program door your pass unlocks.
                                                        {displayTotal > 0
                                                            ? ' You will be redirected to our secure payment partner (SSLCommerz); if payment is not completed, no reservation is kept.'
                                                            : ''}
                                                    </p>

                                                    {/* Trust badges */}
                                                    <div className="flex items-center justify-center gap-5 pt-1">
                                                        {[
                                                            { icon: '🔒', text: 'Secure payment' },
                                                            { icon: '📧', text: 'Instant email ticket' },
                                                            { icon: '↩️', text: 'Easy to track' },
                                                        ].map(({ icon, text }, idx) => (
                                                            <motion.span
                                                                key={text}
                                                                initial={{ opacity: 0, y: 6 }}
                                                                animate={{ opacity: 1, y: 0 }}
                                                                transition={{ delay: 0.6 + idx * 0.08 }}
                                                                className="inline-flex items-center gap-1.5 text-[11px] text-neutral-400 dark:text-white/20"
                                                            >
                                                                <span className="text-sm">{icon}</span>
                                                                {text}
                                                            </motion.span>
                                                        ))}
                                                    </div>
                                                </div>

                                            </fieldset>
                                        </div>
                                    </form>
                                </div>
                            </motion.div>
                        </div>
                    </motion.div>
                </div>
            </div>
        </PublicLayout>
    );
}