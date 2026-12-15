import { useState } from 'react';
import { Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import ProgrammeNav from '@/Components/Programme/ProgrammeNav';
import SessionFormModal from '@/Components/Programme/SessionFormModal';
import BulkSessionPanel from '@/Components/Programme/BulkSessionPanel';
import { categoryStyle } from '@/Components/Schedule/programStyles';
import StatCard from '@/Components/UI/StatCard';
import PageBreadcrumb from '@/Components/UI/PageBreadcrumb';

const SLOT_ORDER = ['morning', 'afternoon', 'evening', 'allday'];

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

const fmtDay = (d, i) => {
    const date = new Date(`${d}T00:00:00`);
    return `Day ${i + 1} · ${date.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' })}`;
};

const fmtTime = (d) => (d ? new Date(d).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }) : '—');

/**
 * The admin twin of the public /schedule page.
 *
 * Same day tabs, same hall rows, same slot columns — so an organiser is
 * arranging the exact grid an attendee will read. The differences are that
 * every cell is editable, closed rooms stay visible instead of being hidden,
 * and a "held elsewhere" section collects pre-event activity that has no cell
 * to live in.
 */
export default function Schedule({ event, days, halls, rows, unscheduled, preEvent, modules, venues, slots, accessLevels, stats, canEdit }) {
    const [editing, setEditing] = useState(null);
    const [bulkOpen, setBulkOpen] = useState(false);
    const [moduleFilter, setModuleFilter] = useState('');
    const [activeDay, setActiveDay] = useState(days?.[0] ?? null);

    const day = days?.includes(activeDay) ? activeDay : days?.[0] ?? null;

    const remove = (session) => {
        if (!confirm(`Remove "${session.title}" from the programme?`)) return;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = appUrl(`/events/${event.uuid}/schedule/${session.id}`);
        form.innerHTML = `<input type="hidden" name="_method" value="DELETE"><input type="hidden" name="_token" value="${csrf()}">`;
        document.body.appendChild(form);
        form.submit();
    };

    /** Halls that actually run something on the selected day, halls first. */
    const usedHalls = (halls ?? [])
        .filter((hall) =>
            SLOT_ORDER.some((slot) => (rows?.[day]?.[slot] ?? []).some((s) => s.venue?.id === hall.id))
        )
        .map((hall) => ({
            ...hall,
            cells: SLOT_ORDER.map((slot) =>
                (rows?.[day]?.[slot] ?? []).filter(
                    (s) => s.venue?.id === hall.id && (!moduleFilter || String(s.module?.id) === moduleFilter)
                )
            ),
        }));

    const idleHalls = (halls ?? []).filter((h) => !usedHalls.some((u) => u.id === h.id));
    const awayCount = SLOT_ORDER.reduce(
        (n, slot) => n + (rows?.[day]?.[slot] ?? []).filter((s) => !s.venue_id && (!moduleFilter || String(s.module?.id) === moduleFilter)).length,
        0
    );

    const cellFor = (hall, slotIndex) => (slotIndex === -1 ? null : hall.cells[slotIndex]);

    return (
        <AppLayout>
            <div className="space-y-8">
                <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }}>
                    <PageBreadcrumb
                        items={[
                            { label: 'Events', href: appUrl('/events') },
                            { label: event.title, href: appUrl(`/events/${event.uuid}`) },
                            { label: 'Schedule' },
                        ]}
                        className="mb-4"
                    />

                    <div className="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
                        <div>
                            <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">Schedule &amp; rooms</h1>
                            <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1 max-w-2xl">
                                Every bookable room: which hall it runs in, when, what it costs and how many
                                seats it holds. This is the grid the public site renders.
                            </p>
                        </div>

                        {canEdit && (
                            <div className="flex items-center gap-2 shrink-0">
                                <button
                                    onClick={() => setBulkOpen(true)}
                                    className="btn-secondary h-10 px-4 text-sm"
                                >
                                    Add a block
                                </button>
                                <button
                                    onClick={() => setEditing({})}
                                    className="btn-primary h-10 px-5 text-sm"
                                >
                                    <svg className="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M12 4v16m8-8H4" />
                                    </svg>
                                    Add room
                                </button>
                            </div>
                        )}
                    </div>
                </motion.div>

                <ProgrammeNav event={event} active="schedule" counts={{ modules: modules?.length ?? 0, sessions: stats?.sessions ?? 0 }} />

                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <StatCard label="Rooms" value={stats?.sessions ?? 0} variant="primary" />
                    <StatCard label="Bookable" value={stats?.bookable_sessions ?? 0} variant="green" />
                    <StatCard label="Not bookable" value={stats?.closed_sessions ?? 0} variant="amber" />
                    <StatCard label="Seats" value={(stats?.seats ?? 0).toLocaleString()} variant="blue" />
                </div>

                {!canEdit && (
                    <p className="rounded-xl border border-amber-500/25 bg-amber-500/10 px-4 py-3 text-sm text-amber-700 dark:text-amber-300">
                        You have read-only access to the programme.
                    </p>
                )}

                {modules?.length === 0 && (
                    <div className="rounded-2xl border border-dashed border-primary-500/30 bg-primary-500/[0.04] p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h3 className="text-sm font-semibold text-neutral-900 dark:text-white">Give these rooms a module</h3>
                            <p className="text-xs text-neutral-500 dark:text-dark-text-secondary mt-0.5">
                                Without one, every room has no strand to inherit a price or access from and the
                                programme reads as an undifferentiated list.
                            </p>
                        </div>
                        <Link href={appUrl(`/events/${event.uuid}/modules`)} className="btn-primary h-9 px-4 text-sm shrink-0">
                            Add modules
                        </Link>
                    </div>
                )}

                {/* Day tabs */}
                {(days?.length ?? 0) > 0 && (
                    <div className="flex flex-wrap items-center gap-2">
                        {days.map((d, i) => {
                            const count = SLOT_ORDER.reduce((n, k) => n + (rows?.[d]?.[k] ?? []).length, 0);
                            const active = d === day;

                            return (
                                <button
                                    key={d}
                                    onClick={() => setActiveDay(d)}
                                    className={`rounded-xl px-4 py-2 text-sm font-medium transition-all ${
                                        active
                                            ? 'bg-primary-500/12 text-primary-600 dark:text-primary-300 ring-1 ring-primary-500/25'
                                            : 'text-neutral-500 dark:text-dark-text-secondary hover:bg-neutral-100 dark:hover:bg-white/[0.04]'
                                    }`}
                                >
                                    {fmtDay(d, i)}
                                    <span className="ml-2 text-xs tabular-nums opacity-70">{count}</span>
                                </button>
                            );
                        })}
                    </div>
                )}

                {/* Module filter */}
                {modules?.length > 0 && (
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="text-xs font-medium text-neutral-500 dark:text-dark-text-secondary">Module</span>
                        <button
                            onClick={() => setModuleFilter('')}
                            className={`rounded-lg px-2.5 py-2 text-xs font-medium transition-all ${
                                moduleFilter === ''
                                    ? 'bg-neutral-900/[0.07] dark:bg-white/[0.1] text-neutral-900 dark:text-white'
                                    : 'text-neutral-500 dark:text-dark-text-secondary hover:bg-neutral-100 dark:hover:bg-white/[0.04]'
                            }`}
                        >
                            All
                        </button>
                        {modules.map((m) => {
                            const style = categoryStyle(m.category);
                            const active = moduleFilter === String(m.id);

                            return (
                                <button
                                    key={m.id}
                                    onClick={() => setModuleFilter(active ? '' : String(m.id))}
                                    className={`inline-flex items-center gap-1.5 rounded-lg px-2.5 py-2 text-xs font-medium transition-all ${
                                        active
                                            ? style.chip
                                            : 'text-neutral-500 dark:text-dark-text-secondary hover:bg-neutral-100 dark:hover:bg-white/[0.04]'
                                    }`}
                                >
                                    <span className={`h-1.5 w-1.5 rounded-full ${style.dot}`} />
                                    {m.code ? `${m.code} ` : ''}{m.name}
                                </button>
                            );
                        })}
                    </div>
                )}

                {!day ? (
                    <div className="rounded-2xl border border-dashed border-neutral-300 dark:border-white/10 p-6 sm:p-10 text-center">
                        <p className="text-sm text-neutral-500 dark:text-dark-text-secondary">
                            This event has no dates yet, so there is no grid to fill. Set its start and end date
                            first, then come back and add rooms.
                        </p>
                        <Link href={appUrl(`/events/${event.uuid}/edit`)} className="btn-secondary h-9 px-4 text-sm mt-4 inline-flex">
                            Edit event dates
                        </Link>
                    </div>
                ) : (
                    <div className="space-y-6">
                        {/* Hall grid */}
                        <div className="-mx-4 overflow-x-auto scrollbar-thin rounded-2xl border border-neutral-200 dark:border-white/[0.06] sm:mx-0">
                            <table className="w-full min-w-[620px] md:min-w-[820px] border-collapse">
                                <thead>
                                    <tr className="border-b border-neutral-200 dark:border-white/[0.06] bg-neutral-50/70 dark:bg-white/[0.02]">
                                        {/* Sticky so the hall a row belongs to stays
                                            readable while the slots scroll past. */}
                                        <th className="sticky left-0 z-10 w-32 md:w-44 bg-white dark:bg-dark-surface px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-text-secondary">
                                            Hall
                                        </th>
                                        {SLOT_ORDER.map((slot) => (
                                            <th key={slot} className="px-3 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-text-secondary">
                                                {slots?.[slot] ?? slot}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {usedHalls.map((hall) => (
                                        <tr key={hall.id} className="border-b border-neutral-100 dark:border-white/[0.04] align-top">
                                            <td className="sticky left-0 z-10 bg-white dark:bg-dark-surface px-4 py-3.5">
                                                <p className="text-sm font-semibold text-neutral-900 dark:text-white">
                                                    {hall.short_name || hall.name}
                                                </p>
                                                <p className="text-xs text-neutral-500 dark:text-dark-text-secondary mt-0.5">
                                                    {hall.capacity ? `${hall.capacity.toLocaleString()} seats` : 'No published limit'}
                                                </p>
                                            </td>

                                            {SLOT_ORDER.map((slot, slotIndex) => (
                                                <td key={slot} className="px-3 py-3.5 w-[200px]">
                                                    <SessionCell
                                                        sessions={cellFor(hall, slotIndex)}
                                                        hall={hall}
                                                        canEdit={canEdit}
                                                        onEdit={setEditing}
                                                        onDelete={remove}
                                                    />
                                                </td>
                                            ))}
                                        </tr>
                                    ))}

                                    {awayCount > 0 && (
                                        <tr className="border-b border-neutral-100 dark:border-white/[0.04] align-top">
                                            <td className="sticky left-0 z-10 bg-white dark:bg-dark-surface px-4 py-3.5">
                                                <p className="text-sm font-semibold text-neutral-900 dark:text-white">Held elsewhere</p>
                                                <p className="text-xs text-neutral-500 dark:text-dark-text-secondary mt-0.5">Online, university, TBA</p>
                                            </td>

                                            {SLOT_ORDER.map((slot, slotIndex) => (
                                                <td key={slot} className="px-3 py-3.5 w-[200px]">
                                                    <SessionCell
                                                        sessions={(rows?.[day]?.[slot] ?? []).filter(
                                                            (s) => !s.venue_id && (!moduleFilter || String(s.module?.id) === moduleFilter)
                                                        )}
                                                        hall={null}
                                                        canEdit={canEdit}
                                                        onEdit={setEditing}
                                                        onDelete={remove}
                                                    />
                                                </td>
                                            ))}
                                        </tr>
                                    )}

                                    {usedHalls.length === 0 && awayCount === 0 && (
                                        <tr>
                                            <td colSpan={SLOT_ORDER.length + 1} className="px-4 py-10 text-center">
                                                <p className="text-sm text-neutral-500 dark:text-dark-text-secondary">
                                                    Nothing scheduled on {fmtDay(day, days.indexOf(day))} yet.
                                                </p>
                                                {canEdit && (
                                                    <button onClick={() => setBulkOpen(true)} className="btn-secondary h-9 px-4 text-sm mt-4">
                                                        Add a block of rooms
                                                    </button>
                                                )}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {/* Halls with nothing on this day — kept visible so the plan stays honest */}
                        {idleHalls.length > 0 && (
                            <div className="rounded-2xl border border-neutral-200/70 dark:border-white/[0.06] p-4">
                                <p className="text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:text-dark-text-secondary mb-2.5">
                                    Halls idle on this day
                                </p>
                                <div className="flex flex-wrap gap-2">
                                    {idleHalls.map((hall) => (
                                        <span
                                            key={hall.id}
                                            className="rounded-lg border border-neutral-200 dark:border-white/[0.07] px-2.5 py-1 text-xs text-neutral-500 dark:text-dark-text-secondary"
                                        >
                                            {hall.short_name || hall.name}
                                            {hall.capacity ? ` · ${hall.capacity.toLocaleString()}` : ''}
                                        </span>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                )}

                {/* Pre-event and unscheduled */}
                {((unscheduled?.length ?? 0) > 0 || (preEvent?.length ?? 0) > 0) && (
                    <div className="space-y-4">
                        <div>
                            <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Held away from the venue</h2>
                            <p className="text-xs text-neutral-500 dark:text-dark-text-secondary mt-0.5">
                                Runs online or at a partner site, so it has no cell in the hall grid and no
                                published hall capacity.
                            </p>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                            {[...(unscheduled ?? []), ...(preEvent ?? [])].map((session) => {
                                const style = categoryStyle(session.module?.category);
                                const closed = (session.effective_access ?? 'open') === 'closed';

                                return (
                                    <div
                                        key={session.id}
                                        className={`rounded-xl border bg-gradient-to-br p-4 ${style.card} ${closed ? 'opacity-75' : ''}`}
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0 flex-1">
                                                <div className="flex flex-wrap items-center gap-1.5 mb-1.5">
                                                    {session.module && (
                                                        <span className={`inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase ${style.chip}`}>
                                                            {session.module.code && <span className="opacity-70">M{session.module.code}</span>}
                                                            {style.label}
                                                        </span>
                                                    )}
                                                    <span className="rounded-full border border-neutral-300 dark:border-white/10 px-2 py-0.5 text-[10px] font-semibold text-neutral-600 dark:text-neutral-300">
                                                        {accessLevels?.[session.effective_access] ?? session.access_label}
                                                    </span>
                                                </div>
                                                <p className="text-sm font-bold text-neutral-900 dark:text-white">{session.title}</p>
                                                <p className="mt-1 text-xs text-neutral-600 dark:text-neutral-300">
                                                    {session.start_time
                                                        ? `${new Date(session.start_time).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' })} · ${fmtTime(session.start_time)}–${fmtTime(session.end_time)}`
                                                        : 'No date set'}
                                                    {session.hall && ` · ${session.hall}`}
                                                </p>
                                            </div>

                                            {canEdit && (
                                                <div className="flex items-center gap-1.5 shrink-0">
                                                    <button
                                                        onClick={() => setEditing(session)}
                                                        className="h-9 px-3 rounded-lg border border-neutral-300/60 dark:border-white/10 text-[11px] font-medium text-neutral-600 dark:text-neutral-300 hover:border-primary-500/40 hover:text-primary-500 transition-all"
                                                    >
                                                        Edit
                                                    </button>
                                                    <button
                                                        onClick={() => remove(session)}
                                                        className="h-9 w-9 rounded-lg border border-red-500/20 text-red-400 hover:bg-red-500/10 transition-all"
                                                        aria-label={`Remove ${session.title}`}
                                                    >
                                                        <svg className="w-3 h-3 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                                            <path strokeLinecap="round" strokeLinejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </div>
                                            )}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                )}

                {stats?.sessions === 0 && canEdit && (
                    <div className="rounded-2xl border border-dashed border-neutral-300 dark:border-white/10 p-6 sm:p-10 text-center">
                        <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mb-5">
                            This event has no rooms yet. Nothing is bookable until it has at least one.
                        </p>
                        <div className="flex flex-wrap items-center justify-center gap-3">
                            <button onClick={() => setBulkOpen(true)} className="btn-secondary h-9 px-4 text-sm">
                                Add a block of rooms
                            </button>
                            <button onClick={() => setEditing({})} className="btn-primary h-9 px-4 text-sm">
                                Add a single room
                            </button>
                        </div>
                    </div>
                )}
            </div>

            <SessionFormModal
                open={Boolean(editing)}
                onClose={() => setEditing(null)}
                event={event}
                session={editing?.id ? editing : null}
                modules={modules}
                venues={venues}
                slots={slots}
                days={days}
            />

            <BulkSessionPanel
                open={bulkOpen}
                onClose={() => setBulkOpen(false)}
                event={event}
                modules={modules}
                venues={venues}
                slots={slots}
                days={days}
            />
        </AppLayout>
    );
}

/**
 * One grid cell: the rooms running in that hall during that slot, or a
 * "+ Add" affordance. An empty cell is a legitimate state, so it gets a
 * deliberate target rather than nothing to click.
 */
function SessionCell({ sessions, hall, canEdit, onEdit, onDelete }) {
    return (
        <div className="space-y-1.5">
            {(sessions ?? []).map((session) => {
                const style = categoryStyle(session.module?.category);
                const closed = (session.effective_access ?? 'open') === 'closed';
                const full = session.is_full;
                const price = Number(session.effective_price ?? session.price ?? 0);
                const capacity = session.effective_capacity ?? 0;
                const taken = session.seats_taken ?? 0;
                const left = session.seats_left;

                return (
                    <div
                        key={session.id}
                        className={`group rounded-lg border bg-gradient-to-br p-2.5 transition-all ${style.card} ${
                            closed ? 'opacity-70' : 'hover:shadow-md hover:shadow-neutral-900/5'
                        }`}
                    >
                        <div className="flex items-start justify-between gap-1.5">
                            <p className="min-w-0 text-xs font-bold leading-snug break-words text-neutral-900 dark:text-white">
                                {session.title}
                            </p>
                            {canEdit && (
                                <button
                                    onClick={() => onEdit(session)}
                                    /* No hover on a touch screen, so below sm the
                                       controls stay lit instead of hiding
                                       behind an impossible hover state. */
                                    className="shrink-0 -mr-1.5 -mt-1.5 p-2.5 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:focus:opacity-100 transition-opacity text-neutral-400 hover:text-primary-500"
                                    aria-label={`Edit ${session.title}`}
                                >
                                    <svg className="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>
                            )}
                        </div>

                        <p className="mt-1 text-[11px] text-neutral-600 dark:text-neutral-300">
                            {fmtTime(session.start_time)}–{fmtTime(session.end_time)}
                        </p>

                        <div className="mt-1.5 flex flex-wrap items-center gap-1">
                            {session.module?.code && (
                                <span className="rounded bg-black/5 dark:bg-white/[0.08] px-1 py-0.5 text-[9px] font-bold text-neutral-600 dark:text-neutral-300">
                                    M{session.module.code}
                                </span>
                            )}
                            <span className={`rounded px-1 py-0.5 text-[9px] font-bold ${price > 0 ? 'bg-black/5 dark:bg-white/[0.08] text-neutral-700 dark:text-neutral-200' : 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'}`}>
                                {price > 0 ? `${price.toLocaleString()}` : 'Free'}
                            </span>
                            {closed ? (
                                <span className="rounded bg-neutral-500/15 px-1 py-0.5 text-[9px] font-bold text-neutral-600 dark:text-neutral-300">
                                    Closed
                                </span>
                            ) : capacity > 0 ? (
                                <span className={`rounded px-1 py-0.5 text-[9px] font-bold ${full ? 'bg-red-500/15 text-red-700 dark:text-red-300' : 'bg-black/5 dark:bg-white/[0.08] text-neutral-600 dark:text-neutral-300'}`}>
                                    {full ? 'Full' : `${left} left`}
                                </span>
                            ) : (
                                <span className="rounded bg-black/5 dark:bg-white/[0.08] px-1 py-0.5 text-[9px] font-bold text-neutral-500 dark:text-neutral-400">
                                    {taken} taken
                                </span>
                            )}
                        </div>

                        {canEdit && (
                            <button
                                onClick={() => onDelete(session)}
                                className="tap-target mt-1 text-[10px] font-medium text-neutral-400 hover:text-red-500 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:focus:opacity-100 transition-opacity"
                            >
                                Remove
                            </button>
                        )}
                    </div>
                );
            })}

            {canEdit && (
                <button
                    onClick={() => onEdit({ __new: true, venue_id: hall?.id ?? null })}
                    className="w-full rounded-lg border border-dashed border-neutral-300 dark:border-white/10 min-h-9 py-2 text-[11px] font-medium text-neutral-400 dark:text-dark-text-secondary hover:border-primary-500/40 hover:text-primary-500 transition-colors"
                >
                    + Add
                </button>
            )}
        </div>
    );
}
