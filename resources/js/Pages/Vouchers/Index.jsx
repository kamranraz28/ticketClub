import { Link, router } from '@inertiajs/react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import Pagination from '@/Components/UI/Pagination';
import Modal from '@/Components/UI/Modal';
import { useState } from 'react';

const statusStyles = {
  active: 'bg-green-500/10 text-green-400 border-green-500/20',
  inactive: 'bg-neutral-500/10 text-neutral-400 border-neutral-500/20',
  used_up: 'bg-amber-500/10 text-amber-400 border-amber-500/20',
  expired: 'bg-red-500/10 text-red-400 border-red-500/20',
  scheduled: 'bg-blue-500/10 text-blue-400 border-blue-500/20',
};

const fmtDate = (d) => d ? new Date(d).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : '”';

export default function Index({ vouchers, filters, stats, events = [] }) {
  const [search, setSearch] = useState(filters?.search || '');
  const [perPage] = useState(15);
  const [emailModal, setEmailModal] = useState({ open: false, code: '', emails: [], loading: false, filter: '' });

  const openEmails = async (v) => {
    setEmailModal({ open: true, code: v.code, emails: [], loading: true, filter: '' });
    try {
      const res = await fetch(appUrl(`/vouchers/${v.uuid}/emails`), { headers: { Accept: 'application/json' } });
      const data = await res.json();
      setEmailModal({ open: true, code: v.code, emails: data.emails ?? [], loading: false, filter: '' });
    } catch (e) {
      setEmailModal({ open: true, code: v.code, emails: [], loading: false, filter: '' });
    }
  };

  const closeEmails = () => setEmailModal({ open: false, code: '', emails: [], loading: false, filter: '' });
  const shownEmails = emailModal.emails.filter((e) =>
    e.toLowerCase().includes(emailModal.filter.trim().toLowerCase())
  );

  const applyFilters = (params) => {
    router.get('/vouchers', { ...filters, search, per_page: perPage, ...params }, { preserveState: true, preserveScroll: true });
  };

  const toggleVoucher = (uuid) => router.post(`/vouchers/${uuid}/toggle`, {}, { preserveScroll: true });

  const deleteVoucher = (uuid, code) => {
    if (confirm(`Delete voucher ${code}?`)) {
      router.delete(`/vouchers/${uuid}`, { preserveScroll: true });
    }
  };

  return (
    <AppLayout>
      <div className="space-y-8">
        <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }} className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div className="min-w-0">
            <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">Vouchers</h1>
            <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1">Create discount vouchers for your events</p>
          </div>
          <Link href="/vouchers/create" className="btn-primary h-10 px-5 text-sm w-full sm:w-auto inline-flex items-center justify-center gap-2">
            <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}><path strokeLinecap="round" strokeLinejoin="round" d="M12 4v16m8-8H4" /></svg>
            New Voucher
          </Link>
        </motion.div>

        <div className="grid grid-cols-2 sm:grid-cols-4 gap-4">
          {[
            { label: 'Active', value: stats?.active || 0, color: 'text-green-400' },
            { label: 'Inactive', value: stats?.inactive || 0, color: 'text-neutral-400' },
            { label: 'Used Up', value: stats?.used_up || 0, color: 'text-amber-400' },
            { label: 'Redemptions', value: stats?.redemptions || 0, color: 'text-primary-400' },
          ].map((s, i) => (
            <motion.div key={s.label} initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: i * 0.05 }} className="glass-card p-4">
              <p className="text-xs text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider">{s.label}</p>
              <p className={`text-2xl font-bold mt-1 ${s.color}`}>{s.value}</p>
            </motion.div>
          ))}
        </div>

        <div className="glass-card p-4 flex flex-wrap items-center gap-2">
          <input
            type="text"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            onKeyDown={(e) => e.key === 'Enter' && applyFilters({ page: 1 })}
            placeholder="Search code or description..."
            className="input-field flex-1 min-w-0 sm:min-w-[200px]"
          />
          <select value={filters?.event_id || ''} onChange={(e) => applyFilters({ event_id: e.target.value, page: 1 })} className="input-field px-3 py-2 text-sm">
            <option value="">All events</option>
            {events.map((e) => <option key={e.id} value={e.id}>{e.title}</option>)}
          </select>
          <select value={filters?.status || ''} onChange={(e) => applyFilters({ status: e.target.value, page: 1 })} className="input-field px-3 py-2 text-sm">
            <option value="">All statuses</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
            <option value="used_up">Used up</option>
            <option value="expired">Expired</option>
          </select>
          <button onClick={() => applyFilters({ page: 1 })} className="btn-primary h-10 px-5 text-sm">Search</button>
        </div>

        <div className="glass-card overflow-hidden">
          {/* Six padded columns plus a three-link action cell is ~870px of
              table. Phones get cards instead of a horizontal scroll. */}
          <div className="sm:hidden divide-y divide-neutral-100/60 dark:divide-white/[0.03]">
            {vouchers?.data?.length > 0 ? vouchers.data.map((v) => (
              <div key={v.uuid} className="p-4">
                <div className="flex items-start justify-between gap-3">
                  <div className="min-w-0">
                    <p className="font-mono font-semibold text-neutral-900 dark:text-white break-all">{v.code}</p>
                    {v.event && <p className="text-[11px] font-medium text-primary-500">{v.event.title}</p>}
                    {v.description && (
                      <p className="text-xs text-neutral-500 dark:text-dark-text-secondary mt-0.5 line-clamp-2">{v.description}</p>
                    )}
                    <p className="mt-0.5 text-[11px] text-neutral-500 dark:text-dark-text-secondary">
                      {v.guest_categories?.length
                        ? `Only: ${v.guest_categories.map((c) => c.name).join(', ')}`
                        : 'All categories'}
                    </p>
                  </div>
                  <div className="flex items-center gap-2">
                    <button
                      type="button"
                      role="switch"
                      aria-checked={!!v.is_active}
                      aria-label={v.is_active ? 'Deactivate' : 'Activate'}
                      onClick={() => toggleVoucher(v.uuid)}
                      className={`relative h-5 w-9 shrink-0 rounded-full transition-colors ${v.is_active ? 'bg-green-500' : 'bg-neutral-300 dark:bg-white/15'}`}
                    >
                      <span className={`absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all ${v.is_active ? 'left-[18px]' : 'left-0.5'}`} />
                    </button>
                    <span className={`shrink-0 text-[11px] font-medium px-2 py-0.5 rounded-full border whitespace-nowrap ${statusStyles[v.status] || 'bg-neutral-500/10 text-neutral-400 border-neutral-500/20'}`}>
                      {v.status?.replace('_', ' ')}
                    </span>
                  </div>
                </div>

                <dl className="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                  <div className="min-w-0">
                    <dt className="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-text-secondary/70">Discount</dt>
                    <dd className="text-neutral-700 dark:text-dark-text">{Number(v.discount_percent).toFixed(2)}%</dd>
                  </div>
                  <div className="min-w-0">
                    <dt className="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-text-secondary/70">Used</dt>
                    <dd className="text-neutral-700 dark:text-dark-text">{v.used_count} / {v.max_uses}</dd>
                  </div>
                  <div className="min-w-0">
                    <dt className="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-text-secondary/70">Emails</dt>
                    <dd className="text-neutral-700 dark:text-dark-text">
                      {(v.emails_count ?? 0) > 0 ? (
                        <button type="button" onClick={() => openEmails(v)} className="font-medium text-blue-400 hover:text-blue-300">
                          {v.emails_count} email{v.emails_count === 1 ? '' : 's'} — view
                        </button>
                      ) : (
                        'Open'
                      )}
                    </dd>
                  </div>
                  <div className="min-w-0 col-span-2">
                    <dt className="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-text-secondary/70">Validity</dt>
                    <dd className="text-neutral-700 dark:text-dark-text">
                      {v.starts_at ? `From ${fmtDate(v.starts_at)}` : 'Anytime'}
                      {v.expires_at ? ` • Until ${fmtDate(v.expires_at)}` : ''}
                    </dd>
                  </div>
                </dl>

                <div className="mt-3 flex items-center gap-3">
                  <Link href={`/vouchers/${v.uuid}/edit`} className="flex-1 inline-flex items-center justify-center h-9 rounded-xl bg-primary-500/10 text-xs font-medium text-primary-400">Edit</Link>
                  <button onClick={() => deleteVoucher(v.uuid, v.code)} className="flex-1 inline-flex items-center justify-center h-9 rounded-xl border border-red-500/20 text-xs font-medium text-red-400">Delete</button>
                </div>
              </div>
            )) : (
              <p className="px-4 py-10 text-center text-sm text-neutral-500 dark:text-dark-text-secondary">
                No vouchers yet. Create your first voucher.
              </p>
            )}
          </div>

          <div className="hidden sm:block overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-left text-xs uppercase tracking-wider text-neutral-500 dark:text-dark-text-secondary border-b border-neutral-100 dark:border-white/[0.04]">
                  <th className="px-5 py-3">Code</th>
                  <th className="px-5 py-3">Discount</th>
                  <th className="px-5 py-3">Usage</th>
                  <th className="px-5 py-3">Emails</th>
                  <th className="px-5 py-3">Validity</th>
                  <th className="px-5 py-3">Status</th>
                  <th className="px-5 py-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                {vouchers?.data?.length > 0 ? vouchers.data.map((v) => (
                  <tr key={v.uuid} className="border-b border-neutral-100/60 dark:border-white/[0.03] last:border-0">
                    <td className="px-5 py-3">
                      <span className="font-mono font-semibold text-neutral-900 dark:text-white">{v.code}</span>
                      {v.event && <p className="text-[11px] font-medium text-primary-500">{v.event.title}</p>}
                      {v.description && <p className="text-xs text-neutral-500 dark:text-dark-text-secondary truncate max-w-[220px]">{v.description}</p>}
                      <p className="text-[11px] text-neutral-500 dark:text-dark-text-secondary">
                        {v.guest_categories?.length
                          ? `Only: ${v.guest_categories.map((c) => c.name).join(', ')}`
                          : 'All categories'}
                      </p>
                    </td>
                    <td className="px-5 py-3 text-neutral-700 dark:text-dark-text">{Number(v.discount_percent).toFixed(2)}%</td>
                    <td className="px-5 py-3 text-neutral-700 dark:text-dark-text">{v.used_count} / {v.max_uses}</td>
                    <td className="px-5 py-3">
                      {(v.emails_count ?? 0) > 0 ? (
                        <button
                          type="button"
                          onClick={() => openEmails(v)}
                          title="View eligible emails"
                          className="text-[11px] font-medium px-2 py-0.5 rounded-full border bg-blue-500/10 text-blue-400 border-blue-500/20 hover:bg-blue-500/20 transition-colors"
                        >
                          {v.emails_count} email{v.emails_count === 1 ? '' : 's'}
                        </button>
                      ) : (
                        <span className="text-xs text-neutral-500">Open</span>
                      )}
                    </td>
                    <td className="px-5 py-3 text-xs text-neutral-500 dark:text-dark-text-secondary">
                      {v.starts_at ? `From ${fmtDate(v.starts_at)}` : 'Anytime'}
                      {v.expires_at ? ` • Until ${fmtDate(v.expires_at)}` : ''}
                    </td>
                    <td className="px-5 py-3">
                      <div className="flex items-center gap-2.5">
                        <button
                          type="button"
                          role="switch"
                          aria-checked={!!v.is_active}
                          title={v.is_active ? 'Deactivate' : 'Activate'}
                          onClick={() => toggleVoucher(v.uuid)}
                          className={`relative h-5 w-9 shrink-0 rounded-full transition-colors ${v.is_active ? 'bg-green-500' : 'bg-neutral-300 dark:bg-white/15'}`}
                        >
                          <span className={`absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all ${v.is_active ? 'left-[18px]' : 'left-0.5'}`} />
                        </button>
                        <span className={`text-[11px] font-medium px-2 py-0.5 rounded-full border ${statusStyles[v.status] || 'bg-neutral-500/10 text-neutral-400 border-neutral-500/20'}`}>
                          {v.status?.replace('_', ' ')}
                        </span>
                      </div>
                    </td>
                    <td className="px-5 py-3">
                      <div className="flex items-center justify-end gap-2">
                        <Link href={`/vouchers/${v.uuid}/edit`} className="text-xs font-medium text-primary-400 hover:text-primary-300">Edit</Link>
                        <button onClick={() => deleteVoucher(v.uuid, v.code)} className="text-xs font-medium text-red-400 hover:text-red-300">Delete</button>
                      </div>
                    </td>
                  </tr>
                )) : (
                  <tr>
                    <td colSpan={7} className="px-5 py-16 text-center text-neutral-500 dark:text-dark-text-secondary">
                      No vouchers yet. Create your first voucher.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </div>

        <Pagination meta={vouchers} onPage={(page) => applyFilters({ page })} className="pb-4" />

        <Modal
          open={emailModal.open}
          onClose={closeEmails}
          size="md"
          title={`Eligible emails — ${emailModal.code}`}
        >
          <div className="space-y-3">
            <input
              type="text"
              value={emailModal.filter}
              onChange={(e) => setEmailModal((m) => ({ ...m, filter: e.target.value }))}
              placeholder="Filter emails…"
              className="input-field w-full"
            />
            {emailModal.loading ? (
              <div className="flex items-center justify-center gap-2 py-8 text-sm text-neutral-500">
                <div className="w-4 h-4 border-2 border-neutral-300 border-t-neutral-500 rounded-full animate-spin" />
                Loading emails…
              </div>
            ) : shownEmails.length > 0 ? (
              <>
                <p className="text-xs text-neutral-500">
                  {shownEmails.length} of {emailModal.emails.length} email{emailModal.emails.length === 1 ? '' : 's'} — only these can redeem this voucher.
                </p>
                <ul className="max-h-72 space-y-1.5 overflow-auto rounded-xl border border-neutral-200 dark:border-white/10 p-2">
                  {shownEmails.map((email) => (
                    <li key={email} className="rounded-lg bg-neutral-50 dark:bg-white/[0.03] px-3 py-1.5 text-sm text-neutral-800 dark:text-white break-all">
                      {email}
                    </li>
                  ))}
                </ul>
              </>
            ) : (
              <p className="py-6 text-center text-sm text-neutral-500">
                {emailModal.emails.length === 0 ? 'No emails found.' : 'No email matches that filter.'}
              </p>
            )}
            <div className="flex justify-end">
              <button type="button" onClick={closeEmails} className="btn-secondary h-10 px-5 text-sm">Close</button>
            </div>
          </div>
        </Modal>
      </div>
    </AppLayout>
  );
}
