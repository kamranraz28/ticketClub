/**
 * The trail above a page title.
 *
 * It was copy-pasted into every page, which meant every copy carried its own
 * accessibility gaps (no <nav>, no label) and its own mobile problems: the
 * links were plain text lines 20px tall, so they were far too small to hit
 * with a thumb, and the chevrons had no `flex-shrink-0`, so a long label
 * squashed them out of shape.
 *
 * Centralising it fixes all of that once. Links now carry a 32px tap target
 * (padded via a negative margin so the row's optical height is unchanged) and
 * the trail wraps instead of forcing the page wider than the screen.
 */
import { Fragment } from 'react';
import { Link } from '@inertiajs/react';

const Chevron = (
    <svg
        aria-hidden="true"
        className="w-3 h-3 flex-shrink-0 text-neutral-300 dark:text-dark-border"
        fill="none"
        viewBox="0 0 24 24"
        stroke="currentColor"
        strokeWidth={2}
    >
        <path strokeLinecap="round" strokeLinejoin="round" d="M9 5l7 7-7 7" />
    </svg>
);

export default function PageBreadcrumb({ items = [], className = '' }) {
    if (!items.length) return null;

    return (
        <nav
            aria-label="Breadcrumb"
            className={`flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-neutral-400
                dark:text-dark-text-secondary ${className}`}
        >
            {items.map((item, i) => {
                const isLast = i === items.length - 1;

                return (
                    <Fragment key={i}>
                        {i > 0 && Chevron}

                        {isLast || !item.href ? (
                            <span className="text-neutral-500 dark:text-dark-text-secondary">
                                {item.label}
                            </span>
                        ) : (
                            <Link
                                href={item.href}
                                className="-mx-1 inline-flex items-center min-h-8 shrink-0 px-1 rounded
                                    transition-colors hover:text-neutral-600 dark:hover:text-white/70"
                            >
                                {item.label}
                            </Link>
                        )}
                    </Fragment>
                );
            })}
        </nav>
    );
}