import { Link, usePage } from '@inertiajs/react';
import { navItems } from './navigation';

/**
 * App-style bottom tab bar for phones: the four primary destinations plus a
 * "More" tab that opens the full drawer. Permission-aware like the sidebar,
 * so scanners only see what they may use.
 */
export default function BottomNav({ onMore }) {
    const { url } = usePage();
    const { auth } = usePage().props;
    const permissions = auth.user?.permissions ?? [];
    const roleName = auth.user?.role?.name;

    let filtered = navItems.filter(
        (item) => !item.permission || permissions.includes(item.permission)
    );

    if (roleName === 'checkin-staff') {
        filtered = filtered.filter((item) => item.key === 'checkin');
    }

    const tabs = ['dashboard', 'events', 'checkin', 'tickets']
        .map((key) => filtered.find((item) => item.key === key))
        .filter(Boolean)
        .slice(0, 4);

    const isActive = (href) => {
        if (href === appUrl('/dashboard')) return url === appUrl('/dashboard') || url === '/dashboard';
        return url.startsWith(href);
    };

    return (
        <nav
            aria-label="Primary"
            className="lg:hidden fixed bottom-0 inset-x-0 z-40
                bg-white/85 dark:bg-dark-bg/85 backdrop-blur-2xl
                border-t border-neutral-100/70 dark:border-white/[0.06]
                shadow-[0_-8px_32px_-12px_rgba(0,0,0,0.12)]"
        >
            <div
                className="grid px-2 pt-1.5"
                style={{ gridTemplateColumns: `repeat(${tabs.length + 1}, minmax(0, 1fr))` }}
            >
                {tabs.map((item) => {
                    const active = isActive(item.href);
                    return (
                        <Link
                            key={item.key}
                            href={item.href}
                            aria-current={active ? 'page' : undefined}
                            className={`relative flex flex-col items-center gap-1 rounded-2xl py-2 min-h-[60px]
                                active:scale-95 transition-all duration-150
                                ${active
                                    ? 'text-primary-600 dark:text-primary-400'
                                    : 'text-neutral-400 dark:text-dark-text-secondary'
                                }`}
                        >
                            {active && (
                                <span className="absolute top-0.5 h-1 w-8 rounded-full bg-primary-500" />
                            )}
                            <svg className="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={active ? 2 : 1.5}>
                                <path strokeLinecap="round" strokeLinejoin="round" d={item.icon} />
                            </svg>
                            <span className={`text-[10px] leading-none ${active ? 'font-bold' : 'font-medium'}`}>
                                {item.key === 'checkin' ? 'Scan' : item.label}
                            </span>
                        </Link>
                    );
                })}

                <button
                    type="button"
                    onClick={onMore}
                    className="relative flex flex-col items-center gap-1 rounded-2xl py-2 min-h-[60px]
                        text-neutral-400 dark:text-dark-text-secondary
                        active:scale-95 transition-all duration-150"
                    aria-label="Open menu"
                >
                    <svg className="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                        <path strokeLinecap="round" strokeLinejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <span className="text-[10px] leading-none font-medium">More</span>
                </button>
            </div>
            <div className="h-[env(safe-area-inset-bottom)]" />
        </nav>
    );
}
