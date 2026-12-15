import { useForm, Link, router, usePage } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { useMemo, useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import PageBreadcrumb from '@/Components/UI/PageBreadcrumb';

export default function Create({ events, nationalities, tshirtSizes = [] }) {
  const { errors } = usePage().props;
  const singleEvent = (events ?? []).length === 1 ? events[0] : null;

  const form = useForm({
    event_id: singleEvent ? String(singleEvent.id) : '',
    guest_category_id: '',
    name: '',
    email: '',
    phone: '',
    nationality: '',
    tshirt_size: '',
  });

  const [natQuery, setNatQuery] = useState('');
  const [natOpen, setNatOpen] = useState(false);
  const [tshirtOpen, setTshirtOpen] = useState(false);
  const [tshirtQuery, setTshirtQuery] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const event = useMemo(
    () => (events ?? []).find((e) => String(e.id) === String(form.data.event_id)) ?? null,
    [events, form.data.event_id]
  );
  const categories = event?.categories ?? [];

  const natName = (code) => (nationalities ?? []).find((n) => n.code === code)?.name || code || '';
  const natMatches = useMemo(() => {
    const q = natQuery.trim().toLowerCase();
    const list = q
      ? (nationalities ?? []).filter((n) => n.name.toLowerCase().includes(q) || n.code.toLowerCase().includes(q))
      : (nationalities ?? []);
    return list.slice(0, 50);
  }, [nationalities, natQuery]);

  const tshirtMatches = useMemo(() => {
    const q = tshirtQuery.trim().toLowerCase();
    const list = tshirtSizes ?? [];
    return q ? list.filter((s) => s.toLowerCase().includes(q)) : list;
  }, [tshirtSizes, tshirtQuery]);

  const handleSubmit = (e) => {
    e.preventDefault();
    setSubmitting(true);
    router.post(appUrl('/registrations'), form.data, {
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
          <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1">Register someone directly — free, confirmed instantly and emailed. No payment or voucher.</p>
        </motion.div>

        <form onSubmit={handleSubmit}>
          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} className="glass-card p-4 sm:p-6 space-y-6">
            <div>
              <label className={label}>Event</label>
              <select value={form.data.event_id} onChange={(e) => { form.setData('event_id', e.target.value); form.setData('guest_category_id', ''); }}
                className={`${field} ${errors.event_id ? 'border-red-500/50 bg-red-500/5' : ''}`}>
                <option value="">Select event...</option>
                {events?.map((e) => <option key={e.id} value={e.id}>{e.title}</option>)}
              </select>
              {err('event_id')}
            </div>

            {event && (
              <div>
                <label className={label}>Ticket Category</label>
                <select value={form.data.guest_category_id} onChange={(e) => form.setData('guest_category_id', e.target.value)}
                  className={`${field} ${errors.guest_category_id ? 'border-red-500/50 bg-red-500/5' : ''}`}>
                  <option value="">No category (general pass)</option>
                  {categories.map((c) => <option key={c.id} value={c.id}>{c.name} — BDT {Number(c.price).toLocaleString()}</option>)}
                </select>
                {err('guest_category_id')}
              </div>
            )}

            <div>
              <label className={label}>Full name</label>
              <input type="text" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)}
                className={`${field} ${errors.name ? 'border-red-500/50 bg-red-500/5' : ''}`} placeholder="Full name" />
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
                  className={`${field} ${errors.phone ? 'border-red-500/50 bg-red-500/5' : ''}`} placeholder="01712 345678" />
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
                        <button type="button" onClick={() => { form.setData('nationality', n.code); setNatQuery(n.name); setNatOpen(false); }}
                          className="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm hover:bg-neutral-100 dark:hover:bg-white/[0.06] text-neutral-800 dark:text-white">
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
              <label className={label}>T-shirt size</label>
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
                        <button type="button" onClick={() => { form.setData('tshirt_size', s); setTshirtQuery(s); setTshirtOpen(false); }}
                          className={`flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm hover:bg-neutral-100 dark:hover:bg-white/[0.06] ${form.data.tshirt_size === s ? 'font-bold text-primary-600 dark:text-primary-400' : 'text-neutral-800 dark:text-white'}`}>
                          <span className="truncate">{s}</span>
                        </button>
                      </li>
                    ))}
                  </ul>
                </>
              )}
              {err('tshirt_size')}
            </div>
          </motion.div>

          <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} transition={{ delay: 0.2 }} className="flex items-center justify-end gap-4 pt-6 pb-8">
            <Link href={appUrl('/registrations')} className="btn-secondary h-10 px-6 text-sm">Cancel</Link>
            <button type="submit" disabled={submitting} className="btn-primary h-10 px-6 text-sm">{submitting ? 'Registering...' : 'Register (Free)'}</button>
          </motion.div>
        </form>
      </div>
    </AppLayout>
  );
}
