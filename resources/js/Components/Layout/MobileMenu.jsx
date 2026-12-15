import { useEffect } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { motion, AnimatePresence } from 'framer-motion';
import { navItems, adminNavItems } from './navigation';
import TicketClubBrand from './TicketClubBrand';

const drawerVariants = {
    hidden: { x: '-100%', transition: { duration: 0.3, ease: [0.4, 0, 0.2, 1] } },
    visible: { x: 0, transition: { duration: 0.3, ease: [0.4, 0, 0.2, 1] } },
};

export default function MobileMenu({ open, onClose }) {
    const { url } = usePage();
    const { auth } = usePage().props;
    const permissions = auth.user?.permissions ?? [];
    const roleName = auth.user?.role?.name;
    const isAdmin = roleName === 'super-admin' || roleName === 'admin';

    // Same visibility rules as the desktop sidebar.
    const filteredNav = navItems.filter(
        (item) => !item.permission || permissions.includes(item.permission)
    );

    const filteredAdmin = adminNavItems.filter(
        (item) =>
            (!item.permission || permissions.includes(item.permission)) &&
            (!item.superAdminOnly || roleName === 'super-admin')
    );

    const sideItems = roleName === 'checkin-staff'
        ? filteredNav.filter((item) => item.key === 'checkin')
        : filteredNav;

    // Lock body scroll while the drawer is open, like a native sheet.
    useEffect(() => {
        if (!open) return;
        const prev = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        return () => { document.body.style.overflow = prev; };
    }, [open ]);

    const isActive = (href) => {
        if (href === '/dashboard') return url === '/dashboard';
        return url.startsWith(href);
    };

    return (
        <AnimatePresence>
            {open && (
                <>
                    <motion.div
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={{ opacity: 0 }}
                        transition={{ duration: 0.2 }}
                        className="fixed inset-0 z-50 bg-black/50 dark:bg-black/70 backdrop-blur-sm lg:hidden"
                        onClick={onClose}
                    />

                    <motion.aside
                        variants={drawerVariants}
                        initial="hidden"
                        animate="visible"
                        exit="hidden"
                        className="fixed top-0 left-0 z-50 h-full w-[300px] max-w-[85vw] lg:hidden
                            bg-white/90 dark:bg-dark-bg/95 backdrop-blur-2xl
                            border-r border-neutral-100 dark:border-white/[0.04]
                            shadow-[4px_0_40px_-8px_rgba(0,0,0,0.15)]
                            dark:shadow-[4px_0_40px_-8px_rgba(0,0,0,0.4)]
                            flex flex-col"
                    >
                        <div className="flex-shrink-0 h-16 flex items-center justify-between gap-2 px-5 border-b border-neutral-100 dark:border-white/[0.04]">
                            <TicketClubBrand
                                href="/dashboard"
                                onLogoClick={onClose}
                                imageClassName="h-8 w-auto invert dark:invert-0"
                                wordmarkClassName="text-lg font-extrabold tracking-tight bg-gradient-to-r from-neutral-900 to-neutral-700 dark:from-white dark:to-white/80 bg-clip-text text-transparent truncate"
                                logoClassName="min-w-0"
                                wrapperClassName="min-w-0"
                            />
                            <button onClick={onClose}
                                className="w-8 h-8 rounded-lg flex items-center justify-center text-neutral-400
                                    hover:bg-neutral-100 dark:hover:bg-white/[0.04] active:scale-95 transition-all"
                                aria-label="Close menu">
                                <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <nav className="flex-1 overflow-y-auto p-4 space-y-0.5 scrollbar-thin overscroll-contain">
                            {sideItems.map((item) => (
                                <Link
                                    key={item.key}
                                    href={item.href}
                                    onClick={onClose}
                                    className={`flex items-center gap-3 h-11 px-3 rounded-xl text-sm font-medium transition-all duration-200
                                        ${isActive(item.href)
                                            ? 'bg-gradient-to-r from-primary-500/10 to-primary-500/5 text-primary-600 dark:text-primary-400'
                                            : 'text-neutral-500 dark:text-dark-text-secondary hover:bg-neutral-100 dark:hover:bg-white/[0.03]'
                                        }`}
                                    aria-current={isActive(item.href) ? 'page' : undefined}
                                >
                                    <svg className="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                                        <path strokeLinecap="round" strokeLinejoin="round" d={item.icon} />
                                    </svg>
                                    {item.label}
                                </Link>
                            ))}

                            {(auth.user?.role?.name === 'super-admin' || auth.user?.role?.name === 'admin') && filteredAdmin.length > 0 && (
                                <>
                                    <div className="divider my-3" />
                                    <p className="text-[10px] font-semibold tracking-widest uppercase text-neutral-400/70 dark:text-dark-text-secondary/60 px-3 pb-1">
                                        Administration
                                    </p>

                                    {filteredAdmin.map((item) => (
                                        <Link
                                            key={item.key}
                                            href={item.href}
                                            onClick={onClose}
                                            className={`flex items-center gap-3 h-11 px-3 rounded-xl text-sm font-medium transition-all
                                                ${isActive(item.href)
                                                    ? 'bg-gradient-to-r from-primary-500/10 to-primary-500/5 text-primary-600 dark:text-primary-400'
                                                    : 'text-neutral-500 dark:text-dark-text-secondary hover:bg-neutral-100 dark:hover:bg-white/[0.03]'
                                                }`}
                                            aria-current={isActive(item.href) ? 'page' : undefined}
                                        >
                                            <svg className="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                                                <path strokeLinecap="round" strokeLinejoin="round" d={item.icon} />
                                            </svg>
                                            {item.label}
                                        </Link>
                                    ))}
                                </>
                            )}
                        </nav>

                        <div className="flex-shrink-0 p-4 pb-[calc(1rem+env(safe-area-inset-bottom))] border-t border-neutral-100 dark:border-white/[0.04]">
                            <div className="flex items-center gap-3 px-1">
                                <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-primary-500 to-primary-600
                                    flex items-center justify-center text-xs font-bold text-white shadow-sm">
                                    {auth.user?.name?.charAt(0)?.toUpperCase()}
                                </div>
                                <div className="min-w-0">
                                    <p className="text-sm font-medium text-neutral-900 dark:text-white truncate">
                                        {auth.user?.name}
                                    </p>
                                    <p className="text-xs text-neutral-400 dark:text-dark-text-secondary truncate">
                                        {auth.user?.role?.display_name}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </motion.aside>
                </>
            )}
        </AnimatePresence>
    );
}
