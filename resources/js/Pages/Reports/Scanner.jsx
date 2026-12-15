import { useState, useEffect } from 'react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import { StatCard, BarChart, LineChart } from '@/Components/Charts';
import PageBreadcrumb from '@/Components/UI/PageBreadcrumb';

export default function ScannerReport({ report, filters, events }) {
  const [eventFilter, setEventFilter] = useState(filters.event_id || '');
  const [dateFrom, setDateFrom] = useState(filters.date_from || '');
  const [dateTo, setDateTo] = useState(filters.date_to || '');

  useEffect(() => {
    const params = new URLSearchParams();
    if (eventFilter) params.set('event_id', eventFilter);
    if (dateFrom) params.set('date_from', dateFrom);
    if (dateTo) params.set('date_to', dateTo);
    window.location.href = appUrl(`/reports/scanner?${params.toString()}`);
  }, [eventFilter, dateFrom, dateTo]);

  const s = report?.summary || {};

  return (
    <AppLayout>
      <div className="space-y-6">
        <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div className="min-w-0">
            <PageBreadcrumb items={[{ label: 'Reports', href: appUrl("/reports") }, { label: 'Scanner' }]} className="mb-2" />
            <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">Scanner Report</h1>
            <p className="text-xs text-neutral-500 mt-1">{s.period}</p>
          </div>
          <div className="flex flex-wrap items-center gap-2">
            <a href={appUrl(`/reports/export/scanner/csv${window.location.search}`)} className="btn-secondary h-10 px-4 text-sm flex-1 sm:flex-none">Export CSV</a>
            <a href={appUrl(`/reports/export/scanner/pdf${window.location.search}`)} className="btn-secondary h-10 px-4 text-sm flex-1 sm:flex-none">Export PDF</a>
            <button onClick={() => window.print()} className="btn-secondary h-10 px-4 text-sm flex-1 sm:flex-none">Print</button>
          </div>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-5 gap-4">
          <StatCard label="Total Scans" value={s.total_scans || 0} icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" color="primary" />
          <StatCard label="Active Scanners" value={s.active_scanners || 0} icon="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" color="blue" />
          <StatCard label="Devices" value={s.unique_devices || 0} icon="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" color="amber" />
          <StatCard label="QR Scans" value={s.qr_scans || 0} icon="M12 4v16m8-8H4" color="green" />
          <StatCard label="Manual" value={s.manual_scans || 0} icon="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" color="primary" />
        </div>

        <div className="glass-card p-4">
          <div className="flex flex-wrap gap-3">
            <select value={eventFilter} onChange={(e) => setEventFilter(e.target.value)} className="input-field px-3 py-2 text-sm !w-full flex-1 min-w-[calc(50%-0.375rem)] sm:flex-none sm:!w-auto sm:min-w-0">
              <option value="">All Events</option>
              {events?.map(e => <option key={e.id} value={e.id}>{e.title}</option>)}
            </select>
            <input type="date" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} className="input-field px-3 py-2 text-sm !w-full flex-1 min-w-[calc(50%-0.375rem)] sm:flex-none sm:!w-auto sm:min-w-0" />
            <input type="date" value={dateTo} onChange={(e) => setDateTo(e.target.value)} className="input-field px-3 py-2 text-sm !w-full flex-1 min-w-[calc(50%-0.375rem)] sm:flex-none sm:!w-auto sm:min-w-0" />
          </div>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} className="glass-card p-5">
            <h3 className="text-xs font-semibold text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider mb-3">Scanner Staff Performance</h3>
            <div className="space-y-2">
              {(report?.by_scanner || []).map((sc, i) => {
                const max = Math.max(...(report?.by_scanner || []).map(s => s.total_scans), 1);
                return (
                  <div key={i} className="text-xs">
                    <div className="flex items-center justify-between mb-1">
                      <span className="text-neutral-700 dark:text-dark-text">{sc.name}</span>
                      <div className="flex items-center gap-2 text-neutral-500">
                        <span className="text-green-400">{sc.valid_scans}</span>
                        <span className="text-red-400">{sc.invalid_scans}</span>
                        <span className="text-neutral-700 dark:text-dark-text font-medium">{sc.total_scans}</span>
                      </div>
                    </div>
                    <div className="h-1.5 rounded-full bg-neutral-100 dark:bg-white/[0.05] overflow-hidden">
                      <div className="h-full rounded-full bg-blue-500/60" style={{ width: (sc.total_scans / max) * 100 + '%' }} />
                    </div>
                  </div>
                );
              })}
              {(!report?.by_scanner || report.by_scanner.length === 0) && <p className="text-xs text-neutral-500 text-center py-4">No scanner data</p>}
            </div>
          </motion.div>
          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.05 }} className="glass-card p-5">
            <h3 className="text-xs font-semibold text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider mb-3">By Device</h3>
            <BarChart data={report?.by_device || []} xKey="device" valueKey="count" height={140} color="#8B5CF6" />
          </motion.div>
        </div>

        <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.1 }} className="glass-card p-5">
          <h3 className="text-xs font-semibold text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider mb-3">Daily Scan Trend</h3>
          <LineChart data={report?.daily_trend || []} xKey="date" series={[{ key: 'count', label: 'Scans' }]} height={160} />
        </motion.div>

        <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.15 }} className="glass-card p-5">
          <h3 className="text-xs font-semibold text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider mb-3">Scanner Staff Details</h3>
          <div className="sm:hidden divide-y divide-neutral-100/[0.03] dark:divide-white/[0.02] -mx-1">
            {(report?.by_scanner || []).map((sc, i) => (
              <div key={i} className="px-1 py-2.5">
                <div className="flex items-start justify-between gap-2">
                  <p className="min-w-0 text-sm font-medium text-neutral-800 dark:text-dark-text break-words">{sc.name}</p>
                  <span className="shrink-0 text-xs tabular-nums text-neutral-500">
                    {sc.total_scans} scan{sc.total_scans === 1 ? '' : 's'}
                  </span>
                </div>
                <dl className="mt-1.5 grid grid-cols-3 gap-x-3 gap-y-1 text-xs">
                  {[
                    { label: 'Valid', value: sc.valid_scans, cls: 'text-green-400' },
                    { label: 'Invalid', value: sc.invalid_scans, cls: 'text-red-400' },
                    { label: 'QR', value: sc.qr_scans, cls: 'text-neutral-500' },
                    { label: 'Manual', value: sc.manual_scans, cls: 'text-neutral-500' },
                    { label: 'Events', value: sc.unique_events, cls: 'text-neutral-500' },
                  ].map((f) => (
                    <div key={f.label}>
                      <dt className="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-dark-text-secondary/70">{f.label}</dt>
                      <dd className={`tabular-nums ${f.cls}`}>{f.value ?? 0}</dd>
                    </div>
                  ))}
                </dl>
                {sc.last_scan_at && (
                  <p className="mt-1 text-[11px] text-neutral-400">Last {new Date(sc.last_scan_at).toLocaleString()}</p>
                )}
              </div>
            ))}
            {(!report?.by_scanner || report.by_scanner.length === 0) && (
              <p className="py-8 text-center text-sm text-neutral-500">No scanner data found.</p>
            )}
          </div>

          <div className="hidden sm:block overflow-x-auto">
            <table className="w-full text-xs">
              <thead>
                <tr className="border-b border-neutral-100 dark:border-white/5 text-neutral-500 uppercase tracking-wider text-[10px]">
                  <th className="text-left py-2 px-2">Scanner</th><th className="text-right py-2 px-2">Total</th><th className="text-right py-2 px-2">Valid</th><th className="text-right py-2 px-2">Invalid</th><th className="text-right py-2 px-2">QR</th><th className="text-right py-2 px-2">Manual</th><th className="text-right py-2 px-2">Events</th><th className="text-right py-2 px-2">Last Scan</th>
                </tr>
              </thead>
              <tbody>
                {(report?.by_scanner || []).map((sc, i) => (
                  <tr key={i} className="border-b border-neutral-100/[0.03] dark:border-white/[0.02] hover:bg-white/[0.02]">
                    <td className="py-2 px-2 text-neutral-700 dark:text-dark-text">{sc.name}</td>
                    <td className="py-2 px-2 text-neutral-700 dark:text-dark-text text-right">{sc.total_scans}</td>
                    <td className="py-2 px-2 text-green-400 text-right">{sc.valid_scans}</td>
                    <td className="py-2 px-2 text-red-400 text-right">{sc.invalid_scans}</td>
                    <td className="py-2 px-2 text-neutral-500 text-right">{sc.qr_scans}</td>
                    <td className="py-2 px-2 text-neutral-500 text-right">{sc.manual_scans}</td>
                    <td className="py-2 px-2 text-neutral-500 text-right">{sc.unique_events}</td>
                    <td className="py-2 px-2 text-neutral-500 text-right">{sc.last_scan_at ? new Date(sc.last_scan_at).toLocaleString() : ''}</td>
                  </tr>
                ))}
                {(!report?.by_scanner || report.by_scanner.length === 0) && <tr><td colSpan={8} className="text-center py-8 text-neutral-500">No scanner data found.</td></tr>}
              </tbody>
            </table>
          </div>
        </motion.div>
      </div>
    </AppLayout>
  );
}
