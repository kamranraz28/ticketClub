import { useForm, Link, router, usePage } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { useMemo, useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import PageBreadcrumb from '@/Components/UI/PageBreadcrumb';

const fmtDate = (d) => d ? new Date(d).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' }) : '';
const fmtTime = (d) => d ? new Date(d).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }) : '';

export default function Create({ events, nationalities, tshirtSizes = [] }) {
  const { errors } = usePage().props;
  const singleEvent = (events ?? []).length === 1 ? events[0] : null;

  const form = useForm({
    event_id: singleEvent ? String(singleEvent.id) : '',
    name: '',
    email: '',
    phone: '',
    nationality: '',
    tshirt_size: '',
  });

  const [natQuery, setNatQuery] = useState('');
  const [natOpen, setNatOpen] = useState(false);

  // T-shirt size mirrors the nationality dropdown exactly.
  const [tshirtOpen, setTshirtOpen] = useState(false);
  const [tshirtQuery, setTshirtQuery] = useState('');
  const tshirtMatches = useMemo(() => {
    const q = tshirtQuery.trim().toLowerCase();
    const list = tshirtSizes ?? [];
    return q ? list.filter((s) => s.toLowerCase().includes(q)) : list;
  }, [tshirtSizes, tshirtQuery]);

  const [submitting, setSubmitting] = useState(false);
  const [notice, setNotice] = useState('');
  const [expanded, setExpanded] = useState(null);
  // picks: { [moduleId]: string[] } — several schedules per module, like the
  // customer registration. 'general' on its own means general entry.
  const [picks, setPicks] = useState({});

  const event = useMemo(
    () => (events ?? []).find((e) => String(e.id) === String(form.data.event_id)) ?? null,
    [events, form.data.event_id]
  );
  const modules = event?.modules ?? [];
  const sessions = event?.sessions ?? [];
  const pickedIds = useMemo(() => Object.keys(picks).map(Number), [picks]);
  const scheduleIds = useMemo(
    () => Object.values(picks).flat().filter((v) => v !== 'general').map(Number),
    [picks]
  );

  const natName = (code) => (nationalities ?? []).find((n) => n.code === code)?.name || code || '';
  const natMatches = useMemo(() => {
    const q = natQuery.trim().toLowerCase();
    const list = q
      ? (nationalities ?? []).filter((n) => n.name.toLowerCase().includes(q) || n.code.toLowerCase().includes(q))
      : (nationalities ?? []);
    return list.slice(0, 50);
  }, [nationalities, natQuery]);

  const schedulesOf = (moduleId) => sessions
    .filter((s) => (s.effective_access ?? 'open') !== 'closed' && Number(s.module_id) === Number(moduleId))
    .sort((a, b) => new Date(a.start_time) - new Date(b.start_time));

  const overlaps = (a, b) => {
    if (!a?.start_time || !a?.end_time || !b?.start_time || !b?.end_time) return false;
    const s1 = new Date(a.start_time).getTime();
    const e1 = new Date(a.end_time).getTime();
    const s2 = new Date(b.start_time).getTime();
    const e2 = new Date(b.end_time).getTime();
    return s1 < e2 && s2 < e1;
  };

  const pickSchedule = (moduleId, sessionId) => {
    const mid = Number(moduleId);
    const sid = String(sessionId);
    const current = [...(picks[mid] ?? [])];

    if (sid === 'general') {
      const next = { ...picks };
      if (current.includes('general')) delete next[mid];
      else next[mid] = ['general'];
      setPicks(next);
      setNotice('');
      return;
    }

    if (current.includes(sid)) {
      const rest = current.filter((v) => v !== sid);
      const next = { ...picks };
      if (rest.length === 0) delete next[mid];
      else next[mid] = rest;
      setPicks(next);
      setNotice('');
      return;
    }

    const candidate = sessions.find((x) => Number(x.id) === Number(sid));
    const clash = candidate
      ? sessions.find((x) => scheduleIds.includes(Number(x.id)) && Number(x.id) !== Number(sid) && overlaps(x, candidate)) ?? null
      : null;
    if (clash) {
      setNotice(`"${candidate.title}" runs at the same time as "${clash.title}" — only one can be booked.`);
      return;
    }

    setPicks({ ...picks, [mid]: [...current.filter((v) => v !== 'general'), sid] });
    setNotice('');
  };

  const toggleExpand = (id) => setExpanded((cur) => (cur === Number(id) ? null : Number(id)));

  const pickEvent = (id) => {
    form.setData('event_id', id);
    setPicks({});
    setExpanded(null);
    setNotice('');
    form.clearErrors();
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    const primary = scheduleIds.length > 0 ? String(scheduleIds[0]) : '';
    setSubmitting(true);
    router.post(appUrl('/registrations'), {
      ...form.data,
      module_ids: pickedIds,
      session_ids: scheduleIds,
      event_session_id: primary,
    }, {
      onError: () => setSubmitting(false),
      onFinish: () => setSubmitting(false),
    });
  };

  const field = 'w-full input-field';
  const label = 'block text-sm font-medium text-neutral-700 dark:text-dark-text mb-1.5';
  const err = (k) => errors[k] && <p className="mt-1 text-xs text-red-400">{errors[k]}</p>;

  return (
    <AppLayout>
      <div className="max-w-3xl mx-auto space-y-8">
        <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }}>
          <PageBreadcrumb items={[{ label: 'Registrations', href: appUrl('/registrations') }, { label: 'New' }]} className="mb-4" />
          <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">New Registration</h1>
          <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1">
            Register someone directly — free, confirmed instantly and emailed. No payment or voucher.
          </p>
        </motion.div>

        <form onSubmit={handleSubmit}>
          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} className="glass-card p-4 sm:p-6 space-y-6">
            {(events ?? []).length > 1 ? (
              <div>
                <label className={label}>Event</label>
                <select value={form.data.event_id} onChange={(e) => pickEvent(e.target.value)}
                  className={`${field} ${errors.event_id ? 'border-red-500/50 bg-red-500/5' : ''}`}>
                  <option value="">Select event...</option>
                  {events?.map((e) => <option key={e.id} value={e.id}>{e.title}</option>)}
                </select>
                {err('event_id')}
              </div>
            ) : (
              <div className="rounded-xl border border-neutral-200 dark:border-white/10 bg-neutral-50 dark:bg-white/[0.02] px-4 py-3">
                <p className="text-xs uppercase tracking-wider text-neutral-400">Event</p>
                <p className="text-sm font-semibold text-neutral-900 dark:text-white">{event?.title ?? '—'}</p>
              </div>
            )}

            <div>
              <label className={label}>Full name</label>
              <input type="text" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)}
                className={`${field} ${errors.name ? 'border-red-500/50 bg-red-500/5' : ''}`} placeholder="e.g. Mashrafe Rahman" />
              {err('name')}
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label className={label}>Email</label>
                <input type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)}
                  className={`${field} ${errors.email ? 'border-red-500/50 bg-red-500/5' : ''}`} placeholder="you@example.com" />
                {err('email')}
              </div>
              <div>
                <label className={label}>Phone</label>
                <input type="tel" value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)}
                  className={`${field} ${errors.phone ? 'border-red-500/50 bg-red-500/5' : ''}`} placeholder="+880 1712 345678" />
                {err('phone')}
              </div>
            </div>

            <div className="relative">
              <label className={label}>Nationality</label>
              <input
                type="text"
                value={natOpen ? natQuery : (form.data.nationality ? natName(form.data.nationality) : natQuery)}
                onChange={(e) => { setNatQuery(e.target.value); setNatOpen(true); }}
                onFocus={() => { setNatQuery(form.data.nationality ? natName(form.data.nationality) : ''); setNatOpen(true); }}
                className={`${field} ${errors.nationality ? 'border-red-500/50 bg-red-500/5' : ''}`}
                placeholder="Type to search your country…"
                autoComplete="off"
              />
              {natOpen && (
                <>
                  <div className="fixed inset-0 z-10" onClick={() => setNatOpen(false)} />
                  <ul className="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-xl border border-neutral-200 dark:border-white/10 bg-white dark:bg-dark-surface shadow-xl">
                    {natMatches.length === 0 && <li className="px-4 py-3 text-sm text-neutral-400">No country matches.</li>}
                    {natMatches.map((n) => (
                      <li key={n.code}>
                        <button
                          type="button"
                          onClick={() => { form.setData('nationality', n.code); setNatQuery(n.name); setNatOpen(false); }}
                          className="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm hover:bg-neutral-100 dark:hover:bg-white/[0.06] text-neutral-800 dark:text-white"
                        >
                          <span className="truncate">{n.name}</span>
                          <span className="shrink-0 text-[11px] text-neutral-400">{n.code}</span>
                        </button>
                      </li>
                    ))}
                  </ul>
                </>
              )}
              {err('nationality')}
            </div>

            <div className="relative">
              <div className="mb-1.5">
                <label className="block text-sm font-medium text-neutral-700 dark:text-dark-text">T-shirt size</label>
              </div>
              <input
                type="text"
                value={tshirtOpen ? tshirtQuery : form.data.tshirt_size}
                onChange={(e) => { setTshirtQuery(e.target.value); setTshirtOpen(true); }}
                onFocus={() => { setTshirtQuery(form.data.tshirt_size || ''); setTshirtOpen(true); }}
                placeholder="Select your size"
                autoComplete="off"
                className={`${field} ${errors.tshirt_size ? 'border-red-500/50 bg-red-500/5' : ''}`}
              />
              {tshirtOpen && (
                <>
                  <div className="fixed inset-0 z-10" onClick={() => setTshirtOpen(false)} />
                  <ul className="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-xl border border-neutral-200 dark:border-white/10 bg-white dark:bg-dark-surface shadow-xl">
                    {tshirtMatches.length === 0 && <li className="px-4 py-3 text-sm text-neutral-400">No size matches.</li>}
                    {tshirtMatches.map((s) => (
                      <li key={s}>
                        <button
                          type="button"
                          onClick={() => { form.setData('tshirt_size', s); setTshirtQuery(s); setTshirtOpen(false); }}
                          className={`flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm hover:bg-neutral-100 dark:hover:bg-white/[0.06] ${form.data.tshirt_size === s ? 'font-bold text-primary-600 dark:text-primary-400' : 'text-neutral-800 dark:text-white'}`}
                        >
                          <span className="truncate">{s}</span>
                        </button>
                      </li>
                    ))}
                  </ul>
                </>
              )}
              {err('tshirt_size')}
            </div>

            {event && (
              <div className="space-y-3">
                <h3 className="text-sm font-semibold text-neutral-900 dark:text-white">Modules & schedules</h3>
                {notice && (
                  <div className="rounded-xl border border-amber-500/25 bg-amber-500/10 px-4 py-2.5 text-sm text-amber-700 dark:text-amber-400">
                    {notice}
                  </div>
                )}
                {modules.length === 0 && sessions.length === 0 && (
                  <p className="text-sm text-neutral-500">General entry — no modules or schedules for this event.</p>
                )}
                {modules.map((m) => {
                  const mid = Number(m.id);
                  const pick = picks[mid] ?? [];
                  const open = expanded === mid;
                  const list = schedulesOf(mid);
                  const chosenCount = pick.filter((v) => v !== 'general').length;
                  return (
                    <div key={m.id} className={`overflow-hidden rounded-xl border transition-all ${pick.length > 0 ? 'border-primary-500/50 bg-primary-500/[0.04]' : 'border-neutral-200 dark:border-white/10'}`}>
                      <button type="button" onClick={() => toggleExpand(mid)} aria-expanded={open} className="flex w-full items-center gap-3 px-4 py-3 text-left">
                        <span aria-hidden="true" className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-md border-2 ${pick.length > 0 ? 'border-primary-500 bg-primary-500 text-white' : 'border-neutral-300 dark:border-white/25'}`}>
                          {pick.length > 0 && (
                            <svg className="h-3 w-3" fill="none" viewBox="0 0 24 24" strokeWidth={3.5} stroke="currentColor">
                              <path strokeLinecap="round" strokeLinejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                          )}
                        </span>
                        <span className="min-w-0 flex-1">
                          <span className="block truncate text-sm font-semibold text-neutral-900 dark:text-white">
                            {m.code ? `M${m.code} · ` : ''}{m.name}
                          </span>
                          {pick.length > 0 && (
                            <span className="mt-0.5 block text-[11px] text-primary-600 dark:text-primary-400">
                              {pick.includes('general') ? 'General entry' : `${chosenCount} schedule${chosenCount === 1 ? '' : 's'} selected`}
                            </span>
                          )}
                        </span>
                        {chosenCount > 0 && <span className="text-[11px] font-bold text-primary-600 dark:text-primary-400 shrink-0">{chosenCount} picked</span>}
                        <svg className={`h-4 w-4 shrink-0 text-neutral-400 transition-transform ${open ? 'rotate-180' : ''}`} fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                          <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                        </svg>
                      </button>
                      {open && (
                        <div className="border-t border-neutral-200 dark:border-white/[0.07] px-3 py-2.5">
                          {list.length === 0 && <p className="px-1 py-1 text-xs text-neutral-500">No fixed schedule for this module.</p>}
                          {list.map((s) => {
                            const active = pick.includes(String(s.id));
                            const full = s.is_full;
                            return (
                              <button
                                key={s.id}
                                type="button"
                                disabled={full}
                                onClick={() => pickSchedule(mid, s.id)}
                                aria-pressed={active}
                                className={`mb-1.5 flex w-full items-center justify-between gap-3 rounded-lg border px-3 py-2.5 text-left transition-all last:mb-0 disabled:cursor-not-allowed disabled:opacity-60 ${active ? 'border-primary-500 bg-primary-500/[0.08] ring-1 ring-primary-500/30' : 'border-neutral-200 dark:border-white/[0.07] hover:border-neutral-300 dark:hover:border-white/20'}`}
                              >
                                <span className="min-w-0 flex-1">
                                  <span className="block text-sm font-bold text-neutral-900 dark:text-white">{fmtDate(s.session_date)}</span>
                                  <span className="mt-0.5 block truncate text-xs text-neutral-600 dark:text-neutral-300">
                                    {fmtTime(s.start_time)} – {fmtTime(s.end_time)} · {s.hall}
                                  </span>
                                </span>
                                <span className="shrink-0 text-xs font-semibold text-neutral-500">
                                  {full ? 'Full' : (s.seats_left != null ? `${s.seats_left} left` : '')}
                                </span>
                              </button>
                            );
                          })}
                          <button
                            type="button"
                            onClick={() => pickSchedule(mid, 'general')}
                            aria-pressed={pick.includes('general')}
                            className={`mt-1.5 w-full rounded-lg border border-dashed px-3 py-2.5 text-left transition-all ${pick.includes('general') ? 'border-primary-500/50 bg-primary-500/[0.06]' : 'border-neutral-300 dark:border-white/15 hover:border-neutral-400 dark:hover:border-white/30'}`}
                          >
                            <span className="block text-sm font-semibold text-neutral-800 dark:text-white">General entry — no fixed room</span>
                          </button>
                        </div>
                      )}
                    </div>
                  );
                })}
                {modules.length === 0 && sessions.filter((s) => (s.effective_access ?? 'open') !== 'closed').map((s) => (
                  <label key={s.id} className="flex items-center gap-2.5 cursor-pointer text-sm rounded-xl border border-neutral-200 dark:border-white/10 p-3">
                    <input
                      type="checkbox"
                      checked={(picks[0] ?? []).includes(String(s.id))}
                      onChange={() => pickSchedule(0, s.id)}
                      disabled={s.is_full}
                      className="w-4 h-4"
                    />
                    <span>
                      <span className="block font-semibold">{s.title} · {fmtDate(s.session_date)}</span>
                      <span className="block text-xs text-neutral-500">{fmtTime(s.start_time)}–{fmtTime(s.end_time)} · {s.hall}</span>
                    </span>
                  </label>
                ))}
                {(err('module_ids') || err('session_ids'))}
              </div>
            )}
          </motion.div>

          <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} transition={{ delay: 0.2 }} className="flex items-center justify-end gap-4 pt-6 pb-8">
            <Link href={appUrl('/registrations')} className="btn-secondary h-10 px-6 text-sm">Cancel</Link>
            <button type="submit" disabled={submitting} className="btn-primary h-10 px-6 text-sm">
              {submitting ? 'Registering...' : 'Register (Free)'}
            </button>
          </motion.div>
        </form>
      </div>
    </AppLayout>
  );
}
