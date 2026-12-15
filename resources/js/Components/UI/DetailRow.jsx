/**
 * A label/value line for the detail panels on Show pages.
 *
 * The value is what runs out of room: emails, money, dates and rejection
 * reasons are all unbreakable by default and used to push past the card edge on
 * a phone. So the label opts out of shrinking and the value takes the slack,
 * right-aligns, and breaks mid-word when it has to.
 */
export default function DetailRow({ icon, label, value }) {
    return (
        <div className="flex justify-between gap-3 py-2.5 border-b border-neutral-100 dark:border-white/[0.04] last:border-0">
            <span className="flex shrink-0 items-center gap-2 text-sm text-neutral-500 dark:text-dark-text-secondary">
                <span aria-hidden="true">{icon}</span> {label}
            </span>
            <span className="min-w-0 text-right text-sm font-medium break-words text-neutral-700 dark:text-dark-text">
                {value || '—'}
            </span>
        </div>
    );
}