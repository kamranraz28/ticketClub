import { Link } from '@inertiajs/react';

/**
 * The three stages of building an event, as tabs.
 *
 * An event is a shell until it has modules, and a module is a label until its
 * rooms are scheduled, so the order here is the order the work has to happen in.
 * Room count on the schedule tab is the fastest way to tell whether a programme
 * is bookable yet.
 */
export default function ProgrammeNav({ event, active, counts = {} }) {
    const tabs = [
        { key: 'overview', label: 'Overview', href: appUrl(`/events/${event.uuid}`) },
        {
            key: 'modules',
            label: 'Modules',
            href: appUrl(`/events/${event.uuid}/modules`),
            count: counts.modules,
        },
        {
            key: 'schedule',
            label: 'Schedule & Rooms',
            href: appUrl(`/events/${event.uuid}/schedule`),
            count: counts.sessions,
        },
    ];

    return (
        <nav className="flex items-center gap-1 overflow-x-auto scrollbar-thin" aria-label="Event sections">
            {tabs.map((tab) => {
                const isActive = tab.key === active;

                return (
                    <Link
                        key={tab.key}
                        href={tab.href}
                        aria-current={isActive ? 'page' : undefined}
                        className={`flex items-center gap-2 whitespace-nowrap rounded-xl px-4 py-2 text-sm font-medium transition-all duration-200 ${
                            isActive
                                ? 'bg-primary-500/12 text-primary-600 dark:text-primary-300 ring-1 ring-primary-500/25'
                                : 'text-neutral-500 dark:text-dark-text-secondary hover:bg-neutral-100 dark:hover:bg-white/[0.04] hover:text-neutral-800 dark:hover:text-dark-text'
                        }`}
                    >
                        {tab.label}
                        {tab.count !== undefined && (
                            <span
                                className={`rounded-md px-1.5 py-0.5 text-[10px] font-bold tabular-nums ${
                                    isActive
                                        ? 'bg-primary-500/20 text-primary-600 dark:text-primary-300'
                                        : 'bg-neutral-200/70 text-neutral-500 dark:bg-white/[0.07] dark:text-dark-text-secondary'
                                }`}
                            >
                                {tab.count}
                            </span>
                        )}
                    </Link>
                );
            })}

            <span className="ml-auto hidden sm:flex items-center gap-2 pl-4">
                <span className="text-xs text-neutral-500 dark:text-dark-text-secondary">Public pages</span>
                <Link
                    href={appUrl('/schedule')}
                    className="text-xs font-medium text-primary-500 hover:text-primary-400 transition-colors"
                >
                    Schedule
                </Link>
                <span className="text-neutral-300 dark:text-white/20">·</span>
                <Link
                    href={appUrl('/venues')}
                    className="text-xs font-medium text-primary-500 hover:text-primary-400 transition-colors"
                >
                    Venues
                </Link>
            </span>
        </nav>
    );
}
