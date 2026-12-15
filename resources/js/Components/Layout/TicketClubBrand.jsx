import { Link } from '@inertiajs/react';

/**
 * The TicketClub lockup — mark, wordmark and the "Product of Synergy
 * Interface Ltd." credit line. Shared by the public navbar/footer, the
 * sidebar, the mobile drawer and the auth screens so the credit stays
 * consistent everywhere the logo appears.
 */
export default function TicketClubBrand({
    href = '/',
    imageClassName = 'h-8 w-auto',
    wordmarkClassName = 'text-lg font-extrabold tracking-tight text-neutral-900 dark:text-white',
    showWordmark = true,
    showSubtitle = true,
    subtitleClassName = '',
    wrapperClassName = '',
    logoClassName = '',
    align = 'start',
    onLogoClick,
}) {
    return (
        <span
            className={`inline-flex flex-col ${
                align === 'center' ? 'items-center text-center' : 'items-start text-left'
            } gap-1.5 ${wrapperClassName}`}
        >
            <Link
                href={appUrl(href)}
                onClick={onLogoClick}
                className={`group inline-flex min-w-0 items-center gap-2.5 ${logoClassName}`}
            >
                <img
                    src={appUrl('/ticketclub.png')}
                    alt="TicketClub"
                    className={`${imageClassName} shrink-0`}
                />
                {showWordmark && (
                    <span className={`whitespace-nowrap ${wordmarkClassName}`}>TicketClub</span>
                )}
            </Link>

            {showSubtitle && (
                <a
                    href="https://synergyinterface.com/web/"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Product of Synergy Interface Ltd — opens in a new tab"
                    className={`group/sub -mx-1.5 inline-flex items-center gap-1.5 rounded-full px-1.5 py-0.5
                        text-[10px] font-medium leading-none tracking-[0.01em] text-neutral-500
                        transition-colors duration-200 hover:text-neutral-900
                        focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40
                        dark:text-white/40 dark:hover:text-white/80 ${subtitleClassName}`}
                >
                    <span className="h-1 w-1 shrink-0 rounded-full bg-gradient-to-r from-primary-500 to-gold-500 shadow-[0_0_7px_rgba(255,213,79,0.65)]" />
                    <span className="whitespace-nowrap">
                        Product of{' '}
                        <span
                            className="font-semibold text-neutral-700 underline decoration-gold-500/50 decoration-1 underline-offset-[3px]
                                transition-colors duration-200 group-hover/sub:text-primary-600 group-hover/sub:decoration-gold-500
                                dark:text-white/65 dark:group-hover/sub:text-gold-400"
                        >
                            Synergy Interface Ltd.
                        </span>
                    </span>
                    <svg
                        className="h-2.5 w-2.5 shrink-0 -translate-x-0.5 opacity-0 transition-all duration-200
                            group-hover/sub:translate-x-0 group-hover/sub:opacity-100"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth={2.5}
                        aria-hidden="true"
                    >
                        <path strokeLinecap="round" strokeLinejoin="round" d="M7 17 17 7M9 7h8v8" />
                    </svg>
                </a>
            )}
        </span>
    );
}
