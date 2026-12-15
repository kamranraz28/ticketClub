import { Link, router } from '@inertiajs/react';
import { useState, useEffect, useRef } from 'react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import Pagination from '@/Components/UI/Pagination';
import StatusBadge from '@/Components/UI/StatusBadge';

export default function Index({ tickets, filters, stats, events = [] }) {
  const [search, setSearch] = useState(filters.search || '');
  const [statusFilter, setStatusFilter] = useState(filters.status || '');
  const [typeFilter, setTypeFilter] = useState(filters.type || '');
  const [eventFilter, setEventFilter] = useState(filters.event_id || '');
  const [approving, setApproving] = useState(null);
  const initial = useRef(true);

  const approve = (uuid) => {
    setApproving(uuid);
    router.post(route('registrations.approve', uuid), {}, {
      preserveScroll: true,
      onFinish: () => setApproving(null),
    });
  };

  useEffect(() => {
    if (initial.current) { initial.current = false; return; }
    const timeout = setTimeout(() => {
      const params = new URLSearchParams();
      if (search) params.set('search', search);
      if (statusFilter) params.set('status', statusFilter);
      if (typeFilter) params.set('type', typeFilter);
      if (eventFilter) params.set('event_id', eventFilter);
      router.get(appUrl(`/tickets?${params.toString()}`));
    }, 400);
    return () => clearTimeout(timeout);
  }, [search, statusFilter, typeFilter, eventFilter]);

  const fmtDate = (d) => d ? new Date(d).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : '”';

  return (
    <AppLayout>
      <div className="space-y-8">
        <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }} className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div className="min-w-0">
            <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">Tickets</h1>
            <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1">View, download, print, and send tickets</p>
          </div>
        </motion.div>

        <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
          {[
            { label: 'Total', value: stats?.total || 0, color: 'text-dark-text' },
            { label: 'Confirmed', value: stats?.confirmed || 0, color: 'text-green-400' },
            { label: 'Revenue', value: stats?.total_revenue ? `${tickets?.data?.[0]?.currency || 'BDT'} ${Number(stats.total_revenue).toLocaleString()}` : '”', color: 'text-amber-400' },
            { label: 'Redeemed', value: stats?.redeemed || 0, color: 'text-blue-400' },
          ].map((s, i) => (
            <motion.div key={s.label} initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: i * 0.05 }} className="glass-card p-4">
              <p className="text-xs text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider">{s.label}</p>
              <p className={`text-2xl font-bold mt-1 ${s.color}`}>{s.value}</p>
            </motion.div>
          ))}
        </div>

        <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} className="glass-card p-4">
          <div className="flex flex-col sm:flex-row gap-4">
            <div className="flex-1 relative">
              <svg className="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-neutral-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                <path strokeLinecap="round" strokeLinejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
              <input type="text" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search tickets..." className="w-full pl-10 pr-4 py-2.5 input-field" />
            </div>
            <select value={eventFilter} onChange={(e) => setEventFilter(e.target.value)} className="input-field px-4 py-2.5 w-full sm:w-56">
              <option value="">All Events</option>
              {events.map((e) => <option key={e.id} value={e.id}>{e.title}</option>)}
            </select>
            <select value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)} className="input-field px-4 py-2.5 w-full sm:w-44">
              <option value="">All Status</option>
              <option value="confirmed">Confirmed</option>
              <option value="pending_approval">Pending Approval</option>
              <option value="reserved">Reserved</option>
              <option value="redeemed">Redeemed</option>
              <option value="rejected">Rejected</option>
              <option value="cancelled">Cancelled</option>
            </select>
            <select value={typeFilter} onChange={(e) => setTypeFilter(e.target.value)} className="input-field px-4 py-2.5 w-full sm:w-36">
              <option value="">All Types</option>
              <option value="standard">Standard</option>
              <option value="vip">VIP</option>
              <option value="vvip">VVIP</option>
              <option value="premium">Premium</option>
              <option value="free">Free</option>
            </select>
          </div>
        </motion.div>

        {tickets?.data?.length > 0 ? (
          <div className="space-y-2">
            {tickets.data.map((t, i) => (
              <Link key={t.uuid} href={appUrl(`/tickets/${t.uuid}`)}>
                <motion.div initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: i * 0.02 }}
                  className="flex items-center gap-4 p-4 rounded-xl glass-card hover:bg-white/[0.05] transition-all"
                >
                  <div className={`w-10 h-10 rounded-xl flex items-center justify-center text-sm font-bold ${
                    t.status === 'confirmed' || t.status === 'redeemed' ? 'bg-green-500/10 text-green-400' :
                    t.status === 'rejected' || t.status === 'cancelled' ? 'bg-red-500/10 text-red-400' :
                    'bg-amber-500/10 text-amber-400'
                  }`}>
                    <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                      <path strokeLinecap="round" strokeLinejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
                    </svg>
                  </div>
                  <div className="flex-1 min-w-0">
                    <div className="flex items-center gap-2">
                      <p className="text-sm font-medium text-neutral-700 dark:text-dark-text">{t.customer?.first_name} {t.customer?.last_name}</p>
                      <StatusBadge status={t.status} />
                    </div>
                    <p className="text-xs text-neutral-500 dark:text-dark-text-secondary mt-0.5">
                      {t.event?.title} Â· {t.ticket_type} Â· {fmtDate(t.registered_at)}
                    </p>
                  </div>
                  <span className="text-xs text-neutral-500">{t.currency} {t.price > 0 ? Number(t.price).toFixed(2) : 'Free'}</span>
                  {t.status === 'confirmed' && (
                    <a href={appUrl(`/tickets/${t.uuid}/download`)} onClick={(e) => e.stopPropagation()}
                      className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-sm font-medium
                        bg-primary-500/10 border border-primary-500/20 text-primary-400 hover:bg-primary-500/20 transition-all"
                    >
                      <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}><path strokeLinecap="round" strokeLinejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                      Download
                    </a>
                  )}
                  {t.status === 'pending_approval' && (
                    <button onClick={(e) => { e.preventDefault(); e.stopPropagation(); approve(t.uuid); }}
                      disabled={approving === t.uuid}
                      className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-medium
                        bg-green-500/10 border border-green-500/20 text-green-400 hover:bg-green-500/20
                        disabled:opacity-50 disabled:cursor-not-allowed transition-all"
                    >
                      {approving === t.uuid ? (
                        <svg className="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" /><path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" /></svg>
                      ) : (
                        <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}><path strokeLinecap="round" strokeLinejoin="round" d="M5 13l4 4L19 7" /></svg>
                      )}
                      Approve
                    </button>
                  )}
                  <svg className="w-4 h-4 text-neutral-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                    <path strokeLinecap="round" strokeLinejoin="round" d="M9 5l7 7-7 7" />
                  </svg>
                </motion.div>
              </Link>
            ))}
          </div>
        ) : (
          <div className="flex flex-col items-center justify-center py-12 sm:py-20 text-center">
            <div className="w-16 h-16 rounded-2xl bg-neutral-100 dark:bg-white/[0.03] border border-neutral-200 dark:border-white/10 flex items-center justify-center mb-4">
              <svg className="w-8 h-8 text-neutral-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1}>
                <path strokeLinecap="round" strokeLinejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
              </svg>
            </div>
            <h3 className="text-lg font-semibold text-neutral-900 dark:text-white mb-1">No tickets found</h3>
            <p className="text-sm text-neutral-500 dark:text-dark-text-secondary">Tickets appear once registrations are approved.</p>
          </div>
        )}

        <Pagination meta={tickets} linkFor={(page) => `/tickets?page=${page}`} />
      </div>
    </AppLayout>
  );
}
