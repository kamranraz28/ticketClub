import { useForm, Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import PageBreadcrumb from '@/Components/UI/PageBreadcrumb';
import VoucherEmails from '@/Components/Vouchers/VoucherEmails';

const fieldClass = 'input-field w-full';
const labelClass = 'block text-sm font-medium text-neutral-700 dark:text-dark-text mb-1.5';

export default function Edit({ voucher, guestCategories = [], events = [] }) {
  const form = useForm({
    event_id: voucher.event_id ? String(voucher.event_id) : '',
    code: voucher.code,
    description: voucher.description || '',
    discount_percent: voucher.discount_percent,
    max_uses: voucher.max_uses,
    starts_at: voucher.starts_at ? voucher.starts_at.slice(0, 16) : '',
    expires_at: voucher.expires_at ? voucher.expires_at.slice(0, 16) : '',
    is_active: voucher.is_active,
    emails: voucher.emails ?? [],
    category_ids: voucher.category_ids ?? [],
  });

  const toggleCategory = (id) => {
    const key = Number(id);
    const current = form.data.category_ids ?? [];
    const exists = current.some((value) => Number(value) === key);

    form.setData(
      'category_ids',
      exists ? current.filter((value) => Number(value) !== key) : [...current, key]
    );
  };

  const submit = (e) => {
    e.preventDefault();
    // A real PATCH, not POST + _method: the resource route only accepts
    // PUT/PATCH, and Laravel's method spoofing does not read a JSON body.
    form.patch(`/vouchers/${voucher.uuid}`);
  };

  return (
    <AppLayout>
      <div className="max-w-2xl mx-auto space-y-8">
        <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }}>
          <PageBreadcrumb items={[{ label: 'Vouchers', href: appUrl("/vouchers") }, { label: 'Edit' }]} className="mb-4" />
          <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">Edit Voucher</h1>
          <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1">{voucher.used_count} of {voucher.max_uses} uses redeemed</p>
        </motion.div>

        <form onSubmit={submit} className="space-y-6">
          <div className="glass-card p-4 sm:p-6 space-y-4">
            <div>
              <label className={labelClass}>Event</label>
              <select value={form.data.event_id} onChange={(e) => form.setData('event_id', e.target.value)} className={fieldClass}>
                <option value="">Select event...</option>
                {events.map((e) => <option key={e.id} value={e.id}>{e.title}</option>)}
              </select>
              {form.errors.event_id && <p className="mt-1 text-xs text-red-400">{form.errors.event_id}</p>}
            </div>
            <div>
              <label className={labelClass}>Voucher Code</label>
              <input type="text" value={form.data.code} onChange={(e) => form.setData('code', e.target.value.toUpperCase())}
                className={`${fieldClass} font-mono uppercase`} />
              {form.errors.code && <p className="mt-1 text-xs text-red-400">{form.errors.code}</p>}
            </div>
            <div>
              <label className={labelClass}>Description <span className="text-neutral-400 font-normal">(optional)</span></label>
              <input type="text" value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} className={fieldClass} />
              {form.errors.description && <p className="mt-1 text-xs text-red-400">{form.errors.description}</p>}
            </div>
          </div>

          <div className="glass-card p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label className={labelClass}>Discount (%)</label>
              <input type="number" step="0.01" min="0.01" max="100" value={form.data.discount_percent}
                onChange={(e) => form.setData('discount_percent', e.target.value)} className={fieldClass} />
              {form.errors.discount_percent && <p className="mt-1 text-xs text-red-400">{form.errors.discount_percent}</p>}
            </div>
            <div>
              <label className={labelClass}>Max Uses (# customers)</label>
              <input type="number" min={voucher.used_count} value={form.data.max_uses}
                onChange={(e) => form.setData('max_uses', e.target.value)} className={fieldClass} />
              {form.errors.max_uses && <p className="mt-1 text-xs text-red-400">{form.errors.max_uses}</p>}
            </div>
            <div>
              <label className={labelClass}>Starts At <span className="text-neutral-400 font-normal">(optional)</span></label>
              <input type="datetime-local" value={form.data.starts_at} onChange={(e) => form.setData('starts_at', e.target.value)} className={fieldClass} />
              {form.errors.starts_at && <p className="mt-1 text-xs text-red-400">{form.errors.starts_at}</p>}
            </div>
            <div>
              <label className={labelClass}>Expires At <span className="text-neutral-400 font-normal">(optional)</span></label>
              <input type="datetime-local" value={form.data.expires_at} onChange={(e) => form.setData('expires_at', e.target.value)} className={fieldClass} />
              {form.errors.expires_at && <p className="mt-1 text-xs text-red-400">{form.errors.expires_at}</p>}
            </div>
          </div>

          <div className="glass-card p-6">
            <label className="flex items-center justify-between cursor-pointer">
              <div>
                <p className="text-sm font-medium text-neutral-700 dark:text-dark-text">Active</p>
                <p className="text-xs text-neutral-500">Voucher can be redeemed while active</p>
              </div>
              <input type="checkbox" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} className="sr-only peer" />
              <div className="relative w-11 h-6 rounded-full bg-white/[0.08] peer-checked:bg-primary-500 peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all" />
            </label>
          </div>

          <div className="glass-card p-4 sm:p-6 space-y-2">
            <label className={labelClass}>Valid for categories <span className="text-neutral-400 font-normal">(optional)</span></label>
            <p className="text-xs text-neutral-500">Leave all unticked for an open voucher. Tick one or more to restrict it — only those passes can redeem it.</p>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
              {guestCategories.map((c) => {
                const checked = (form.data.category_ids ?? []).some((id) => Number(id) === Number(c.id));
                return (
                  <label
                    key={c.id}
                    className={`flex items-center gap-2.5 rounded-xl border p-3 cursor-pointer transition-all ${
                      checked
                        ? 'border-primary-500/40 bg-primary-500/[0.07]'
                        : 'border-neutral-200 dark:border-white/[0.07] hover:border-neutral-300 dark:hover:border-white/15'
                    }`}
                  >
                    <input
                      type="checkbox"
                      checked={checked}
                      onChange={() => toggleCategory(c.id)}
                      className="w-4 h-4 text-primary-500 bg-transparent border-neutral-300 dark:border-white/20 focus:ring-primary-500/40"
                    />
                    <span className="block text-sm font-medium text-neutral-700 dark:text-dark-text">{c.name}</span>
                  </label>
                );
              })}
            </div>
            {form.errors.category_ids && <p className="text-xs text-red-400">{form.errors.category_ids}</p>}
          </div>

          <div className="glass-card p-4 sm:p-6 space-y-2">
            <label className={labelClass}>Eligible emails <span className="text-neutral-400 font-normal">(optional)</span></label>
            <p className="text-xs text-neutral-500">Leave empty for an open voucher. Add addresses to restrict it — only they can redeem.</p>
            <VoucherEmails value={form.data.emails} onChange={(v) => form.setData('emails', v)} errors={form.errors} />
          </div>

          <div className="flex items-center gap-3">
            <button type="submit" disabled={form.processing} className="btn-primary px-6 py-2.5 text-sm disabled:opacity-50">
              {form.processing ? 'Saving...' : 'Save Changes'}
            </button>
            <Link href="/vouchers" className="text-sm text-neutral-500 hover:text-neutral-700 dark:hover:text-white">Cancel</Link>
          </div>
        </form>
      </div>
    </AppLayout>
  );
}
