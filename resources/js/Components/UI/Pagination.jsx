import { Link } from '@inertiajs/react';

/**
 * Page links that survive a 375px screen.
 *
 * Rendering every page as a fixed-width button meant the row grew without
 * bound — eight pages fit, the ninth ran off the edge of the phone and there
 * was no way to scroll to it. So the range is windowed around the current page
 * and the row is allowed to wrap, and the tap targets are thumb-sized on
 * phones and compact on desktop.
 */
const buttonBase =
    'flex items-center justify-center rounded-xl font-medium transition-all active:scale-95 ' +
    'w-10 h-10 sm:w-9 sm:h-9 text-sm border';

/** 1 … 4 5 6 … 20 — at most 7 entries, so two rows on a phone worst case. */
function windowedRange(current, last) {
    if (last <= 7) return Array.from({ length: last }, (_, i) => i + 1);

    const pages = new Set([1, last, current, current - 1, current + 1]);

    if (current <= 3) [2, 3, 4].forEach((p) => pages.add(p));
    if (current >= last - 2) [last - 1, last - 2, last - 3].forEach((p) => pages.add(p));

    return [...pages].filter((p) => p >= 1 && p <= last).sort((a, b) => a - b);
}

export default function Pagination({
    meta,
    linkFor,
    onPage,
    className = 'pb-8',
}) {
    if (!meta || meta.last_page <= 1) return null;

    const { current_page: current, last_page: last } = meta;
    const pages = windowedRange(current, last);

    const go = (page) => (onPage ? () => onPage(page) : appUrl(linkFor(page)));

    const cellClass = (isCurrent) =>
        `${buttonBase} ${
            isCurrent
                ? 'bg-primary-500/20 text-primary-400 border border-primary-500/30'
                : 'text-neutral-400 border border-neutral-200 dark:border-white/[0.06] hover:bg-white/[0.03]'
        }`;

    return (
        <nav
            aria-label="Pagination"
            className={`flex flex-wrap items-center justify-center gap-1.5 sm:gap-2 ${className}`}
        >
            {current > 1 &&
                (onPage ? (
                    <button type="button" onClick={() => onPage(current - 1)} className={cellClass(false)} aria-label="Previous page">
                        <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                            <path strokeLinecap="round" strokeLinejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                ) : (
                    <Link href={appUrl(linkFor(current - 1))} className={cellClass(false)} aria-label="Previous page">
                        <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                            <path strokeLinecap="round" strokeLinejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </Link>
                ))}

            {pages.map((page, i) => {
                const previous = pages[i - 1];
                const gap = page - previous > 1;

                return (
                    <span key={page} className="flex items-center gap-1.5 sm:gap-2">
                        {gap && (
                            <span className="w-4 text-center text-sm text-neutral-400/60" aria-hidden="true">
                                …
                            </span>
                        )}
                        {onPage ? (
                            <button
                                type="button"
                                onClick={() => onPage(page)}
                                className={cellClass(page === current)}
                                aria-current={page === current ? 'page' : undefined}
                            >
                                {page}
                            </button>
                        ) : (
                            <Link
                                href={appUrl(linkFor(page))}
                                className={cellClass(page === current)}
                                aria-current={page === current ? 'page' : undefined}
                            >
                                {page}
                            </Link>
                        )}
                    </span>
                );
            })}

            {current < last &&
                (onPage ? (
                    <button type="button" onClick={() => onPage(current + 1)} className={cellClass(false)} aria-label="Next page">
                        <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                            <path strokeLinecap="round" strokeLinejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                ) : (
                    <Link href={appUrl(linkFor(current + 1))} className={cellClass(false)} aria-label="Next page">
                        <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                            <path strokeLinecap="round" strokeLinejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </Link>
                ))}
        </nav>
    );
}