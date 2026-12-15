/**
 * Visual identity for programme strands.
 *
 * A session's module decides its colour everywhere on the public site — the
 * schedule grid, the module grid, the event page — so an attendee learns to
 * recognise "that's a technical session" at a glance.
 */

export const CATEGORY_STYLES = {
    ceremony: {
        label: 'Ceremony',
        chip: 'bg-primary-500/10 text-primary-700 dark:text-primary-300 border-primary-500/25',
        card: 'from-primary-500/18 to-rose-500/5 border-primary-500/30',
        dot: 'bg-primary-500',
        text: 'text-primary-700 dark:text-primary-300',
    },
    presentation: {
        label: 'Presentations',
        chip: 'bg-blue-500/10 text-blue-700 dark:text-blue-300 border-blue-500/25',
        card: 'from-blue-500/18 to-sky-500/5 border-blue-500/30',
        dot: 'bg-blue-500',
        text: 'text-blue-700 dark:text-blue-300',
    },
    technical: {
        label: 'Technical',
        chip: 'bg-cyan-500/10 text-cyan-700 dark:text-cyan-300 border-cyan-500/25',
        card: 'from-cyan-500/18 to-teal-500/5 border-cyan-500/30',
        dot: 'bg-cyan-500',
        text: 'text-cyan-700 dark:text-cyan-300',
    },
    panel: {
        label: 'Panel',
        chip: 'bg-violet-500/10 text-violet-700 dark:text-violet-300 border-violet-500/25',
        card: 'from-violet-500/18 to-purple-500/5 border-violet-500/30',
        dot: 'bg-violet-500',
        text: 'text-violet-700 dark:text-violet-300',
    },
    workshop: {
        label: 'Workshop',
        chip: 'bg-amber-500/10 text-amber-800 dark:text-amber-300 border-amber-500/25',
        card: 'from-amber-500/18 to-orange-500/5 border-amber-500/30',
        dot: 'bg-amber-500',
        text: 'text-amber-800 dark:text-amber-300',
    },
    expo: {
        label: 'Expo',
        chip: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-500/25',
        card: 'from-emerald-500/18 to-green-500/5 border-emerald-500/30',
        dot: 'bg-emerald-500',
        text: 'text-emerald-700 dark:text-emerald-300',
    },
    contest: {
        label: 'Contest',
        chip: 'bg-fuchsia-500/10 text-fuchsia-700 dark:text-fuchsia-300 border-fuchsia-500/25',
        card: 'from-fuchsia-500/18 to-pink-500/5 border-fuchsia-500/30',
        dot: 'bg-fuchsia-500',
        text: 'text-fuchsia-700 dark:text-fuchsia-300',
    },
    award: {
        label: 'Awards',
        chip: 'bg-gold-500/15 text-amber-800 dark:text-gold-300 border-gold-500/30',
        card: 'from-gold-400/22 to-amber-500/5 border-gold-500/35',
        dot: 'bg-gold-400',
        text: 'text-amber-800 dark:text-gold-300',
    },
    networking: {
        label: 'Career & Network',
        chip: 'bg-teal-500/10 text-teal-700 dark:text-teal-300 border-teal-500/25',
        card: 'from-teal-500/18 to-emerald-500/5 border-teal-500/30',
        dot: 'bg-teal-500',
        text: 'text-teal-700 dark:text-teal-300',
    },
    operations: {
        label: 'Operations',
        chip: 'bg-neutral-500/10 text-neutral-600 dark:text-neutral-300 border-neutral-500/25',
        card: 'from-neutral-500/14 to-neutral-500/5 border-neutral-500/25',
        dot: 'bg-neutral-400',
        text: 'text-neutral-600 dark:text-neutral-300',
    },
};

export const ACCESS_STYLES = {
    open: 'Open to all',
    limited: 'Limited seats',
    invite_only: 'Invited only',
    closed: 'Not bookable',
};

export function categoryStyle(category) {
    return CATEGORY_STYLES[category] ?? CATEGORY_STYLES.operations;
}

export function accessStyle(access) {
    return ACCESS_STYLES[access] ?? 'Open to all';
}
