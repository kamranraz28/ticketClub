import { router } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import PageBreadcrumb from '@/Components/UI/PageBreadcrumb';

const fmtDate = (d) => d ? new Date(d).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' }) : '—';
const fmtTime = (d) => d ? new Date(d).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }) : '—';

export default function Index({ events, activeEvent, modules, live, canEdit }) {
  const [moduleId, setModuleId] = useState('');
  const [checked, setChecked] = useState([]);

  const showEventPicker = (events ?? []).length > 1;
  const activeModule = (modules ?? []).find((m) => String(m.id) === String(moduleId));
  const moduleSessions = activeModule?.sessions ?? [];
  const pickable = moduleSessions.filter((s) => !s.is_live);

  const pickEvent = (uuid) => {
    setModuleId('');
    setChecked([]);
    router.get('/running-sessions', { event_uuid: uuid }, { preserveState: true, preserveScroll: true });
  };

  const pickModule = (id) => {
    setModuleId(id);
    setChecked([]);
  };

  const toggleSession = (id) => {
    const key = String(id);
    setChecked((prev) => (prev.includes(key) ? prev.filter((v) => v !== key) : [...prev, key]));
  };

  const toggleAll = () => {
    setChecked((prev) => (prev.length === pickable.length ? [] : pickable.map((s) => String(s.id))));
  };

  const goLive = () => {
    if (checked.length === 0 || !activeEvent) return;
    router.post('/running-sessions/start-many', {
      event_uuid: activeEvent.uuid,
      session_ids: checked.map(Number),
    }, { preserveScroll: true, preserveState: true, onSuccess: () => setChecked([]) });
  };

  const endLive = (id) => router.post(`/running-sessions/${id}/end`, {}, { preserveScroll: true, preserveState: true });

  return (
    <AppLayout>
      <div className="space-y-8">
        <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }}>
          <PageBreadcrumb items={[{ label: 'Running Now' }]} className="mb-4" />
          <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">Running Now</h1>
          <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1">Flip sessions live — they appear on the homepage Now Showing strip instantly.</p>
        </motion.div>

        <div className="grid grid-cols-2 sm:grid-cols-4 gap-4">
          <div className="glass-card p-4">
            <p className="text-xs uppercase tracking-wider text-neutral-500 flex items-center gap-1.5">
              <span className="h-1.5 w-1.5 rounded-full bg-red-500 animate-pulse" />On air
            </p>
            <p className="text-2xl font-bold mt-1">{live?.length ?? 0}</p>
          </div>
        </div>

        {canEdit && (
          <div className="glass-card-premium p-4 sm:p-6 space-y-4">
            <div className="flex items-center justify-between gap-3">
              <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Put sessions on air</h2>
              {activeEvent && (
                <span className="text-xs text-neutral-500 dark:text-dark-text-secondary truncate">{activeEvent.title}</span>
              )}
            </div>

            <div className={`grid grid-cols-1 ${showEventPicker ? 'md:grid-cols-2' : ''} gap-4`}>
              {showEventPicker && (
                <div>
                  <label className="block text-sm font-medium mb-1.5">Event</label>
                  <select value={activeEvent?.uuid || ''} onChange={(e) => pickEvent(e.target.value)} className="w-full input-field">
                    {(events ?? []).map((e) => (
                      <option key={e.uuid} value={e.uuid}>{e.title}</option>
                    ))}
                  </select>
                </div>
              )}
              <div>
                <label className="block text-sm font-medium mb-1.5">Module</label>
                <select value={moduleId} onChange={(e) => pickModule(e.target.value)} className="w-full input-field">
                  <option value="">— Select module —</option>
                  {(modules ?? []).map((m) => (
                    <option key={m.id} value={m.id}>{m.code ? `M${m.code} · ` : ''}{m.name}</option>
                  ))}
                </select>
              </div>
            </div>

            {moduleId && (
              <div>
                <div className="mb-2 flex items-center justify-between gap-3">
                  <p className="text-sm font-medium text-neutral-700 dark:text-dark-text">
                    Sessions in {activeModule?.name}
                    {checked.length > 0 && (
                      <span className="ml-2 text-xs font-semibold text-primary-500">{checked.length} picked</span>
                    )}
                  </p>
                  {pickable.length > 1 && (
                    <button onClick={toggleAll} className="text-xs font-medium text-primary-400 hover:text-primary-300">
                      {checked.length === pickable.length ? 'Clear all' : 'Select all'}
                    </button>
                  )}
                </div>

                {moduleSessions.length === 0 ? (
                  <p className="rounded-xl border border-dashed border-neutral-300 dark:border-white/10 px-4 py-6 text-center text-sm text-neutral-500">
                    No sessions in this module yet.
                  </p>
                ) : (
                  <ul className="space-y-1.5">
                    {moduleSessions.map((s) => {
                      const key = String(s.id);
                      const on = checked.includes(key);
                      return (
                        <li key={s.id}>
                          <button
                            type="button"
                            disabled={s.is_live}
                            onClick={() => toggleSession(s.id)}
                            aria-pressed={on}
                            className={`flex w-full items-center gap-3 rounded-xl border px-3.5 py-2.5 text-left transition-all disabled:cursor-default ${
                              s.is_live
                                ? 'border-red-500/25 bg-red-500/[0.05]'
                                : on
                                  ? 'border-primary-500/50 bg-primary-500/[0.07] ring-1 ring-primary-500/25'
                                  : 'border-neutral-200 dark:border-white/[0.07] hover:border-neutral-300 dark:hover:border-white/20'
                            }`}
                          >
                            <span
                              aria-hidden="true"
                              className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-md border-2 ${
                                s.is_live
                                  ? 'border-red-500 bg-red-500 text-white'
                                  : on
                                    ? 'border-primary-500 bg-primary-500 text-white'
                                    : 'border-neutral-300 dark:border-white/25'
                              }`}
                            >
                              {(on || s.is_live) && (
                                <svg className="h-3 w-3" fill="none" viewBox="0 0 24 24" strokeWidth={3.5} stroke="currentColor">
                                  <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                              )}
                            </span>
                            <span className="min-w-0 flex-1">
                              <span className="block truncate text-sm font-semibold text-neutral-900 dark:text-white">
                                {s.title || 'Untitled session'}
                              </span>
                              <span className="block truncate text-xs text-neutral-500 dark:text-white/40">
                                {fmtDate(s.session_date)} · {fmtTime(s.start_time)}–{fmtTime(s.end_time)} · {s.hall || s.location || s.venue?.short_name || s.venue?.name || 'TBA'}
                              </span>
                            </span>
                            {s.is_live && (
                              <span className="inline-flex shrink-0 items-center gap-1 rounded-full bg-red-500/10 border border-red-500/25 px-2 py-0.5 text-[10px] font-bold text-red-500">
                                <span className="h-1 w-1 rounded-full bg-red-500 animate-pulse" />LIVE
                              </span>
                            )}
                          </button>
                        </li>
                      );
                    })}
                  </ul>
                )}

                <div className="mt-4 flex justify-end">
                  <button onClick={goLive} disabled={checked.length === 0} className="btn-primary h-10 px-6 text-sm inline-flex items-center gap-2 disabled:opacity-40">
                    <span className="h-2 w-2 rounded-full bg-white animate-pulse" />
                    Go Live{checked.length > 1 ? ` (${checked.length})` : ''}
                  </button>
                </div>
              </div>
            )}
          </div>
        )}

        <div className="glass-card overflow-hidden">
          <div className="px-5 py-4 border-b border-neutral-100 dark:border-white/[0.04]">
            <h2 className="text-sm font-semibold text-neutral-900 dark:text-white">Currently running ({live?.length ?? 0})</h2>
          </div>
          {(live ?? []).length === 0 ? (
            <p className="px-5 py-10 text-center text-sm text-neutral-500">Nothing on air. Pick a module and tick its sessions above.</p>
          ) : (
            <ul className="divide-y divide-neutral-100/60 dark:divide-white/[0.03]">
              {(live ?? []).map((s) => (
                <li key={s.id} className="flex flex-col sm:flex-row sm:items-center gap-3 px-5 py-4">
                  <span className="inline-flex items-center gap-1.5 rounded-full bg-red-500/10 border border-red-500/25 px-2.5 py-0.5 text-[11px] font-bold text-red-500 shrink-0 self-start">
                    <span className="h-1.5 w-1.5 rounded-full bg-red-500 animate-pulse" />LIVE
                  </span>
                  <div className="min-w-0 flex-1">
                    <p className="font-semibold text-neutral-900 dark:text-white truncate">{s.title}</p>
                    <p className="text-xs text-neutral-500 dark:text-dark-text-secondary truncate">
                      {s.module ? `${s.module.code ? `M${s.module.code} · ` : ''}${s.module.name} · ` : ''}
                      {s.hall || s.location || s.venue?.name || 'TBA'} · {fmtDate(s.session_date)} · {fmtTime(s.start_time)}–{fmtTime(s.end_time)}
                    </p>
                  </div>
                  {canEdit && (
                    <button onClick={() => endLive(s.id)} className="h-9 px-4 rounded-xl border border-neutral-200 dark:border-white/[0.08] text-xs font-medium text-neutral-500 hover:text-red-400 hover:border-red-500/30 shrink-0">
                      End
                    </button>
                  )}
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
    </AppLayout>
  );
}
