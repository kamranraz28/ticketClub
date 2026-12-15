import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import GalleryUploader from '@/Components/Events/GalleryUploader';
import QRPositionPicker from '@/Components/Events/QRPositionPicker';
import PageBreadcrumb from '@/Components/UI/PageBreadcrumb';

const money = (value) => (Number(value ?? 0) > 0 ? `BDT ${Number(value).toLocaleString()}` : 'Free');

function TicketTemplateCard({ event }) {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
  const [qlX, setQlX] = useState(event.qr_x ?? '');
  const [qlY, setQlY] = useState(event.qr_y ?? '');
  const [qlSize, setQlSize] = useState(event.qr_size ?? 40);

  return (
    <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.2 }} className="glass-card p-4 sm:p-6 space-y-3">
      <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Ticket Template (PDF)</h2>
      <p className="text-xs text-neutral-500 dark:text-dark-text-secondary">
        Upload a designed ticket PDF for this event. The customer's ticket is generated from this template with the QR code stamped at the selected position. Leave blank to use the default ticket.
      </p>

      {event.ticket_template_path && (
        <div className="flex items-center justify-between gap-2 p-3 rounded-xl bg-green-500/10 border border-green-500/20">
          <span className="min-w-0 truncate text-xs font-medium text-green-500">{event.ticket_template_path?.split('/').pop()}</span>
          <form method="POST" action={appUrl(`/events/${event.uuid}/ticket-template`)} className="inline">
            <input type="hidden" name="_method" value="DELETE" />
            <input type="hidden" name="_token" value={csrf} />
            <button type="submit" className="shrink-0 px-3 py-1.5 rounded-lg border border-red-500/20 text-xs font-medium text-red-400 hover:bg-red-500/10 transition-all">Remove</button>
          </form>
        </div>
      )}

      {event.ticket_template_path && (
        <div className="space-y-3">
          <QRPositionPicker
            pdfUrl={appUrl(`/storage/${event.ticket_template_path}`)}
            qrX={qlX}
            qrY={qlY}
            qrSize={qlSize}
            onChange={({ qr_x, qr_y, qr_size }) => {
              if (qr_x !== undefined) setQlX(qr_x);
              if (qr_y !== undefined) setQlY(qr_y);
              if (qr_size !== undefined) setQlSize(qr_size);
            }}
          />
          <form method="POST" action={appUrl(`/events/${event.uuid}/qr-position`)} className="flex justify-end">
            <input type="hidden" name="_token" value={csrf} />
            <input type="hidden" name="qr_x" value={qlX} />
            <input type="hidden" name="qr_y" value={qlY} />
            <input type="hidden" name="qr_size" value={qlSize} />
            <button type="submit" className="btn-primary h-9 px-4 text-xs">Save Position</button>
          </form>
        </div>
      )}

      <form method="POST" action={appUrl(`/events/${event.uuid}/ticket-template`)} encType="multipart/form-data" className="space-y-3">
        <input type="hidden" name="_token" value={csrf} />
        <input type="hidden" name="qr_x" value={qlX} />
        <input type="hidden" name="qr_y" value={qlY} />
        <input type="hidden" name="qr_size" value={qlSize} />
        <div className="flex flex-col sm:flex-row sm:items-center gap-3">
          <input type="file" name="template" accept="application/pdf" required
            className="w-full flex-1 min-w-0 text-xs text-neutral-500 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-500/10 file:px-4 file:py-2 file:text-xs file:font-medium file:text-primary-500 hover:file:bg-primary-500/20 cursor-pointer" />
          <button type="submit" className="btn-primary h-10 px-4 text-sm w-full sm:w-auto flex-shrink-0">Upload</button>
        </div>
      </form>
    </motion.div>
  );
}

const statusConfig = {
  published: { label: 'Published', classes: 'bg-green-500/10 text-green-400 border-green-500/20' },
  draft: { label: 'Draft', classes: 'bg-amber-500/10 text-amber-400 border-amber-500/20' },
  cancelled: { label: 'Cancelled', classes: 'bg-red-500/10 text-red-400 border-red-500/20' },
};

function formatDate(dateStr) {
  return new Date(dateStr).toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
}

function formatTime(dateStr) {
  return new Date(dateStr).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
}

function DetailRow({ icon, label, value, highlight }) {
  return (
    <div className="flex items-start gap-3 py-3 border-b border-neutral-100 dark:border-white/[0.04] last:border-0">
      <span className="text-lg mt-0.5 shrink-0">{icon}</span>
      <div className="min-w-0">
        <p className="text-xs font-medium text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider">{label}</p>
        <p className={`text-sm mt-0.5 break-words ${highlight ? 'text-primary-400 font-medium' : 'text-neutral-700 dark:text-dark-text'}`}>{value || '—'}</p>
      </div>
    </div>
  );
}

export default function Show({ event, stats, canEdit }) {
  const { flash } = usePage().props;
  const status = statusConfig[event.status] || statusConfig.draft;
  const fillPercent = event.max_capacity ? Math.round(((event.confirmed_tickets || 0) / event.max_capacity) * 100) : 0;
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

  const canPublish = event.status === 'draft' && new Date(event.start_date) > new Date();
  const canCancel = ['draft', 'published'].includes(event.status) && new Date(event.start_date) > new Date();

  return (
    <AppLayout>
      <div className="space-y-6 lg:space-y-8">
        <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }}>
          <PageBreadcrumb items={[{ label: 'Events', href: appUrl('/events') }, { label: event.title }]} className="mb-4" />

          <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div className="flex items-center gap-3 sm:gap-4 min-w-0">
              <div className="flex shrink-0 items-center justify-center w-12 h-12 rounded-xl bg-primary-500/10 text-sm font-bold text-primary-500">
                {(event.title || 'E').slice(0, 2).toUpperCase()}
              </div>
              <div className="min-w-0">
                <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white break-words">{event.title}</h1>
                <div className="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1">
                  <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border ${status.classes}`}>{status.label}</span>
                  <span className="text-xs text-neutral-500 dark:text-dark-text-secondary">by {event.creator?.name || 'Unknown'}</span>
                </div>
              </div>
            </div>

            <div className="flex flex-wrap items-stretch gap-2">
              {canPublish && (
                <form method="POST" action={appUrl(`/events/${event.uuid}/publish`)}>
                  <input type="hidden" name="_token" value={csrf} />
                  <button type="submit" className="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-green-600 text-sm font-semibold text-white hover:bg-green-500 transition-all">Publish</button>
                </form>
              )}
              {canCancel && (
                <form method="POST" action={appUrl(`/events/${event.uuid}/cancel`)}>
                  <input type="hidden" name="_token" value={csrf} />
                  <button type="submit" onClick={(e) => { if (!confirm('Cancel this event?')) e.preventDefault(); }} className="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl border border-red-500/20 text-sm font-medium text-red-400 hover:bg-red-500/10 transition-all">Cancel Event</button>
                </form>
              )}
              <form method="POST" action={appUrl(`/events/${event.uuid}/duplicate`)}>
                <input type="hidden" name="_token" value={csrf} />
                <button type="submit" className="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl border border-neutral-200 dark:border-white/[0.06] text-sm font-medium text-neutral-500 dark:text-dark-text-secondary hover:bg-neutral-100 dark:hover:bg-white/[0.03] transition-all">Duplicate</button>
              </form>
              {canEdit && (
                <Link href={appUrl(`/events/${event.uuid}/edit`)} className="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl btn-primary text-sm">Edit Event</Link>
              )}
            </div>
          </div>
        </motion.div>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          {[
            { label: 'Tickets Sold', value: event.confirmed_tickets || 0 },
            { label: 'Total Tickets', value: event.total_tickets || 0 },
            { label: 'Checked In', value: event.checked_in_count || 0 },
            { label: 'Revenue', value: money(stats?.revenue ?? 0) },
          ].map((s) => (
            <div key={s.label} className="glass-card p-4">
              <p className="text-[10px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-text-secondary">{s.label}</p>
              <p className="mt-0.5 text-xl font-bold tabular-nums text-neutral-900 dark:text-white">{s.value}</p>
            </div>
          ))}
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6 lg:gap-8">
          <div className="lg:col-span-2 space-y-6 min-w-0">
            <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.1 }} className="glass-card p-4 sm:p-6">
              <h2 className="text-lg font-semibold text-neutral-900 dark:text-white mb-4">Description</h2>
              <p className="text-sm text-neutral-500 dark:text-dark-text-secondary leading-relaxed whitespace-pre-wrap">{event.description || 'No description provided.'}</p>
            </motion.div>

            {event.banner_image && (
              <div className="rounded-2xl overflow-hidden border border-neutral-200 dark:border-white/[0.06]">
                <img src={appUrl(`/storage/${event.banner_image}`)} alt={event.title} className="w-full h-48 sm:h-64 object-cover" />
              </div>
            )}

            <div className="glass-card p-4 sm:p-6 space-y-4">
              <div className="flex items-center justify-between gap-2">
                <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Ticket Categories</h2>
                {canEdit && <Link href={appUrl(`/events/${event.uuid}/edit`)} className="text-xs font-medium text-primary-500 hover:text-primary-400">Manage pricing</Link>}
              </div>
              {event.category_prices?.length > 0 ? (
                <div className="space-y-2">
                  {event.category_prices.map((row) => (
                    <div key={row.id} className="flex flex-wrap items-center justify-between gap-2 p-3 rounded-xl bg-neutral-50 dark:bg-white/[0.02] border border-neutral-100 dark:border-white/[0.04]">
                      <div>
                        <p className="text-sm font-semibold text-neutral-900 dark:text-white">{row.category?.name || 'Category'}</p>
                        <p className="text-xs text-neutral-500 dark:text-dark-text-secondary">
                          {row.capacity ? `${row.seats_taken} / ${row.capacity} sold` : `${row.seats_taken} sold · unlimited`}
                        </p>
                      </div>
                      <span className="text-sm font-bold text-primary-500">{money(row.price)}</span>
                    </div>
                  ))}
                </div>
              ) : (
                <p className="text-sm text-neutral-500 dark:text-dark-text-secondary">No ticket categories configured yet.</p>
              )}
            </div>

            <div className="glass-card p-4 sm:p-6">
              <GalleryUploader eventId={event.uuid} gallery={event.gallery || []} />
            </div>
          </div>

          <div className="space-y-6">
            <div className="glass-card p-4 sm:p-6">
              <h2 className="text-xs font-semibold text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider mb-1">Capacity</h2>
              <div className="flex items-baseline gap-2 mb-1">
                <span className="text-3xl font-bold text-neutral-900 dark:text-white">{event.confirmed_tickets || 0}</span>
                <span className="text-sm text-neutral-500 dark:text-dark-text-secondary">/ {event.max_capacity ?? '∞'}</span>
              </div>
              <p className="text-xs text-neutral-500 dark:text-dark-text-secondary mb-3">{event.checked_in_count || 0} checked in</p>
              {event.max_capacity && (
                <div className="relative h-2 rounded-full bg-neutral-100 dark:bg-white/[0.04] overflow-hidden">
                  <div className={`absolute inset-y-0 left-0 rounded-full ${fillPercent >= 80 ? 'bg-primary-500' : fillPercent >= 50 ? 'bg-amber-500' : 'bg-green-500'}`} style={{ width: `${Math.min(fillPercent, 100)}%` }} />
                </div>
              )}
            </div>

            <div className="glass-card p-4 sm:p-6">
              <h2 className="text-xs font-semibold text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider mb-4">Details</h2>
              <div className="space-y-1">
                <DetailRow icon="📅" label="Start Date" value={`${formatDate(event.start_date)} at ${formatTime(event.start_date)}`} />
                <DetailRow icon="⏱️" label="End Date" value={`${formatDate(event.end_date)} at ${formatTime(event.end_date)}`} />
                <DetailRow icon="🛒" label="Booking Last Date" value={event.registration_deadline ? formatDate(event.registration_deadline) : 'None'} />
                <DetailRow icon="🏷️" label="Event Type" value={event.event_type?.charAt(0).toUpperCase() + event.event_type?.slice(1)} />
                <DetailRow icon="📍" label="Venue" value={event.venue_name} />
                <DetailRow icon="🗺️" label="Address" value={event.venue_address} />
                <DetailRow icon="🎫" label="Vouchers" value={`${stats?.vouchers ?? 0} total · ${stats?.vouchers_active ?? 0} active`} />
                <DetailRow icon="📷" label="Scanners" value={`${stats?.scanners ?? 0} assigned`} />
              </div>
            </div>

            <TicketTemplateCard event={event} />

            <div className="glass-card p-4 sm:p-6">
              <h2 className="text-xs font-semibold text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider mb-4">Quick Actions</h2>
              <div className="space-y-2">
                <Link href={appUrl(`/browse/${event.uuid}`)} className="block p-3 rounded-xl bg-neutral-50 dark:bg-white/[0.02] hover:bg-neutral-100 dark:hover:bg-white/[0.04] border border-neutral-100 dark:border-white/[0.04] text-sm text-neutral-700 dark:text-dark-text">View Public Page</Link>
                <Link href={appUrl(`/registrations?event_id=${event.id}`)} className="block p-3 rounded-xl bg-neutral-50 dark:bg-white/[0.02] hover:bg-neutral-100 dark:hover:bg-white/[0.04] border border-neutral-100 dark:border-white/[0.04] text-sm text-neutral-700 dark:text-dark-text">Registrations</Link>
                <Link href={appUrl(`/tickets?event_id=${event.id}`)} className="block p-3 rounded-xl bg-neutral-50 dark:bg-white/[0.02] hover:bg-neutral-100 dark:hover:bg-white/[0.04] border border-neutral-100 dark:border-white/[0.04] text-sm text-neutral-700 dark:text-dark-text">Tickets</Link>
                <Link href={appUrl(`/vouchers?event_id=${event.id}`)} className="block p-3 rounded-xl bg-neutral-50 dark:bg-white/[0.02] hover:bg-neutral-100 dark:hover:bg-white/[0.04] border border-neutral-100 dark:border-white/[0.04] text-sm text-neutral-700 dark:text-dark-text">Vouchers</Link>
                <Link href={appUrl('/events')} className="block p-3 rounded-xl bg-neutral-50 dark:bg-white/[0.02] hover:bg-neutral-100 dark:hover:bg-white/[0.04] border border-neutral-100 dark:border-white/[0.04] text-sm text-neutral-700 dark:text-dark-text">Back to Events</Link>
              </div>
            </div>
          </div>
        </div>
      </div>
    </AppLayout>
  );
}
