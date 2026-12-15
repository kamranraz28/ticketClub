import { useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import ProgrammeNav from '@/Components/Programme/ProgrammeNav';
import ModuleFormModal from '@/Components/Programme/ModuleFormModal';
import { categoryStyle } from '@/Components/Schedule/programStyles';
import StatCard from '@/Components/UI/StatCard';
import PageBreadcrumb from '@/Components/UI/PageBreadcrumb';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

const money = (value) => (Number(value ?? 0) > 0 ? `BDT ${Number(value).toLocaleString()}` : 'Free');

/**
 * The module list — an event's programme strands and the pricing and seat
 * defaults their rooms inherit.
 *
 * Every row states both its own figure and how many rooms are actually
 * following it, because a default nobody uses and a default everybody uses look
 * identical from the outside until the schedule goes wrong.
 */
export default function Modules({ event, modules, stats, categories, accessLevels, guestCategories, canEdit }) {
    const { errors } = usePage().props;
    const [editing, setEditing] = useState(null);

    const openCreate = () => setEditing({});
    const openEdit = (module) => setEditing(module);

    const remove = (module) => {
        if (!confirm(`Remove "${module.name}" and its ${module.session_count ?? 0} room(s) from the programme?`)) return;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = appUrl(`/events/${event.uuid}/modules/${module.id}`);
        form.innerHTML = `<input type="hidden" name="_method" value="DELETE"><input type="hidden" name="_token" value="${csrf()}">`;
        document.body.appendChild(form);
        form.submit();
    };

    const hasProgramme = modules?.length > 0;

    return (
        <AppLayout>
            <div className="space-y-8">
                <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }}>
                    <PageBreadcrumb
                        items={[
                            { label: 'Events', href: appUrl('/events') },
                            { label: event.title, href: appUrl(`/events/${event.uuid}`) },
                            { label: 'Modules' },
                        ]}
                        className="mb-4"
                    />

                    <div className="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
                        <div>
                            <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">Modules</h1>
                            <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1 max-w-2xl">
                                The strands this event is built from. Each one sets the seat limit and
                                access its rooms use unless a room overrides them, and can be restricted
                                to specific guest categories.
                            </p>
                        </div>

                        {canEdit && (
                            <button onClick={openCreate} className="inline-flex items-center gap-2 btn-primary h-10 px-5 text-sm shrink-0">
                                <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M12 4v16m8-8H4" />
                                </svg>
                                New module
                            </button>
                        )}
                    </div>
                </motion.div>

                <ProgrammeNav event={event} active="modules" counts={{ modules: modules?.length ?? 0, sessions: stats?.sessions ?? 0 }} />

                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <StatCard label="Modules" value={modules?.length ?? 0} variant="primary" />
                    <StatCard label="Rooms scheduled" value={stats?.sessions ?? 0} variant="blue" />
                    <StatCard label="Bookable rooms" value={stats?.bookable_sessions ?? 0} variant="green" />
                    <StatCard label="Seats across rooms" value={(stats?.seats ?? 0).toLocaleString()} variant="amber" />
                </div>

                {!hasProgramme ? (
                    <div className="flex flex-col items-center justify-center py-16 text-center glass-card p-10">
                        <div className="w-16 h-16 rounded-2xl bg-primary-500/10 border border-primary-500/20 flex items-center justify-center mb-4">
                            <svg className="w-8 h-8 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                                <path strokeLinecap="round" strokeLinejoin="round" d="M4 6h16M4 12h16M4 18h10" />
                            </svg>
                        </div>
                        <h2 className="text-lg font-semibold text-neutral-900 dark:text-white mb-1">No modules yet</h2>
                        <p className="text-sm text-neutral-500 dark:text-dark-text-secondary max-w-md mb-6">
                            A module is one bookable strand of the programme — &ldquo;Technical Sessions&rdquo;,
                            &ldquo;Expo Stalls&rdquo;, &ldquo;Contests&rdquo;. Add one, then fill it with rooms.
                        </p>
                        {canEdit && (
                            <button onClick={openCreate} className="btn-primary h-10 px-5 text-sm">
                                Add the first module
                            </button>
                        )}
                    </div>
                ) : (
                    <div className="space-y-3">
                        {modules.map((module, i) => {
                            const style = categoryStyle(module.category);
                            const sold = module.seats_taken ?? 0;
                            const limit = module.capacity ?? 0;
                            const pct = limit > 0 ? Math.min(100, Math.round((sold / limit) * 100)) : 0;

                            return (
                                <motion.div
                                    key={module.id}
                                    initial={{ opacity: 0, y: 12 }}
                                    animate={{ opacity: 1, y: 0 }}
                                    transition={{ delay: i * 0.03 }}
                                    className={`relative overflow-hidden rounded-2xl border bg-gradient-to-br ${style.card} p-5`}
                                >
                                    <div className="flex flex-col lg:flex-row lg:items-start gap-5">
                                        <div className="flex-1 min-w-0 space-y-2.5">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className={`inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider ${style.chip}`}>
                                                    <span className={`h-1.5 w-1.5 rounded-full ${style.dot}`} />
                                                    {style.label}
                                                </span>
                                                {module.code && (
                                                    <span className="rounded-md bg-black/5 dark:bg-white/[0.07] px-1.5 py-0.5 text-[10px] font-bold tabular-nums text-neutral-600 dark:text-neutral-300">
                                                        Module {module.code}
                                                    </span>
                                                )}
                                                <span className={`rounded-full border px-2.5 py-0.5 text-[10px] font-semibold ${
                                                    module.access === 'closed'
                                                        ? 'border-neutral-300/60 text-neutral-500 dark:border-white/10 dark:text-neutral-400'
                                                        : 'border-primary-500/25 text-primary-700 dark:text-primary-300'
                                                }`}
                                                >
                                                    {module.access_label}
                                                </span>
                                            </div>

                                            <div>
                                                <h3 className="text-base font-bold break-words text-neutral-900 dark:text-white">{module.name}</h3>
                                                {module.summary && (
                                                    <p className="text-sm break-words text-neutral-600 dark:text-neutral-300 mt-0.5">{module.summary}</p>
                                                )}
                                            </div>

                                            <div className="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-neutral-600 dark:text-neutral-300">
                                                <span className="inline-flex items-center gap-1.5">
                                                    <svg className="w-3.5 h-3.5 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                                        <path strokeLinecap="round" strokeLinejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                    {(module.guest_category_ids?.length ?? 0) === 0
                                                        ? 'Open to all categories'
                                                        : `Only: ${(guestCategories ?? []).filter((c) => module.guest_category_ids.includes(c.id)).map((c) => c.name).join(', ') || 'selected categories'}`}
                                                </span>
                                                <span className="inline-flex items-center gap-1.5">
                                                    <svg className="w-3.5 h-3.5 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                                        <path strokeLinecap="round" strokeLinejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                    {limit > 0 ? `${limit.toLocaleString()} seats` : 'No seat limit'}
                                                </span>
                                                <span>
                                                    {module.session_count ?? 0} room{module.session_count === 1 ? '' : 's'}
                                                    {(module.bookable_session_count ?? 0) !== (module.session_count ?? 0) && (
                                                        <span className="text-neutral-400 dark:text-neutral-500">
                                                            {' '}({module.bookable_session_count} bookable)
                                                        </span>
                                                    )}
                                                </span>
                                                <a
                                                    href={module.public_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex min-w-0 min-h-8 items-center gap-1 text-primary-500 hover:text-primary-400 transition-colors"
                                                >
                                                    <span className="break-all">/modules/{module.slug}</span>
                                                    <svg className="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                                        <path strokeLinecap="round" strokeLinejoin="round" d="M13 7h8m0 0v8m0-8L10.5 17.5M5 5h5" />
                                                    </svg>
                                                </a>
                                            </div>
                                        </div>

                                        <div className="lg:w-56 shrink-0 space-y-2">
                                            {limit > 0 ? (
                                                <>
                                                    <div className="flex items-baseline justify-between text-xs">
                                                        <span className="font-semibold text-neutral-700 dark:text-dark-text tabular-nums">
                                                            {sold.toLocaleString()} / {limit.toLocaleString()}
                                                        </span>
                                                        <span className="text-neutral-500 dark:text-dark-text-secondary">
                                                            {module.is_full ? 'Full' : `${module.available_spots} left`}
                                                        </span>
                                                    </div>
                                                    <div className="h-1.5 overflow-hidden rounded-full bg-black/10 dark:bg-white/10">
                                                        <div
                                                            className={`h-full rounded-full ${pct >= 100 ? 'bg-red-500' : pct >= 80 ? 'bg-amber-500' : style.dot}`}
                                                            style={{ width: `${pct}%` }}
                                                        />
                                                    </div>
                                                </>
                                            ) : (
                                                <p className="text-xs text-neutral-500 dark:text-dark-text-secondary">
                                                    No module seat cap — each room&apos;s own limit applies.
                                                </p>
                                            )}

                                            {canEdit && (
                                                <div className="flex items-center gap-2 pt-1">
                                                    <button
                                                        onClick={() => openEdit(module)}
                                                        className="flex-1 h-8 rounded-lg border border-neutral-300/60 dark:border-white/10 text-xs font-medium text-neutral-600 dark:text-neutral-300 hover:border-primary-500/40 hover:text-primary-500 transition-all"
                                                    >
                                                        Edit
                                                    </button>
                                                    <button
                                                        onClick={() => remove(module)}
                                                        className="h-8 w-8 rounded-lg border border-red-500/20 text-xs font-medium text-red-400 hover:bg-red-500/10 transition-all"
                                                        aria-label={`Remove ${module.name}`}
                                                    >
                                                        <svg className="w-3.5 h-3.5 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                                                            <path strokeLinecap="round" strokeLinejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </div>
                                            )}
                                        </div>
                                    </div>

                                    {errors?.[`modules.${module.id}`] && (
                                        <p className="mt-2 text-xs text-red-400">{errors[`modules.${module.id}`]}</p>
                                    )}
                                </motion.div>
                            );
                        })}
                    </div>
                )}

                {hasProgramme && (
                    <motion.div
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 glass-card p-5"
                    >
                        <div>
                            <h3 className="text-sm font-semibold text-neutral-900 dark:text-white">Now fill the rooms</h3>
                            <p className="text-xs text-neutral-500 dark:text-dark-text-secondary mt-0.5">
                                {stats?.bookable_sessions ?? 0} of {stats?.sessions ?? 0} rooms are bookable. Add or
                                adjust them on the schedule.
                            </p>
                        </div>
                        <Link href={appUrl(`/events/${event.uuid}/schedule`)} className="btn-primary h-10 px-5 text-sm shrink-0">
                            Open the schedule
                        </Link>
                    </motion.div>
                )}
            </div>

            <ModuleFormModal
                open={Boolean(editing)}
                onClose={() => setEditing(null)}
                event={event}
                module={editing?.id ? editing : null}
                categories={categories}
                accessLevels={accessLevels}
                guestCategories={guestCategories ?? []}
            />
        </AppLayout>
    );
}
