import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import GalleryUploader from '@/Components/Events/GalleryUploader';
import QRPositionPicker from '@/Components/Events/QRPositionPicker';
import ProgrammeNav from '@/Components/Programme/ProgrammeNav';
import { categoryStyle } from '@/Components/Schedule/programStyles';
import PageBreadcrumb from '@/Components/UI/PageBreadcrumb';

const money = (value) => (Number(value ?? 0) > 0 ? `BDT ${Number(value).toLocaleString()}` : 'Free');

/**
 * The programme at a glance.
 *
 * An event is a shell until it has modules and rooms, and the failure mode is
 * silent: everything renders, the public page just has nothing bookable in it.
 * So this states the three numbers that decide whether the event is ready —
 * strands, bookable rooms, seats — and links straight to the two editors that
 * fix whichever of them is wrong.
 */
function ProgrammeCard({ event, programme, canEdit }) {
  const stats = programme?.stats ?? {};
  const modules = programme?.modules ?? [];
  const rooms = programme?.rooms ?? [];
  const empty = (stats.sessions ?? 0) === 0;

  return (
    <motion.div
      initial={{ opacity: 0, y: 20 }}
      animate={{ opacity: 1, y: 0 }}
      transition={{ delay: 0.15 }}
      className="glass-card p-4 sm:p-6 space-y-4"
    >
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Programme</h2>
        {canEdit && (
          <Link href={appUrl(`/events/${event.uuid}/schedule`)} className="tap-target text-xs font-medium text-primary-500 hover:text-primary-400">
            Edit schedule
          </Link>
        )}
      </div>

      <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
        {[
          { label: 'Modules', value: stats.modules ?? 0 },
          { label: 'Rooms', value: stats.sessions ?? 0 },
          { label: 'Bookable', value: stats.bookable_sessions ?? 0 },
          { label: 'Seats', value: (stats.seats ?? 0).toLocaleString() },
        ].map((s) => (
          <div key={s.label} className="rounded-xl border border-neutral-200 dark:border-white/[0.06] bg-neutral-50 dark:bg-white/[0.02] px-3 py-2.5">
            <p className="text-[10px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-text-secondary">{s.label}</p>
            <p className="mt-0.5 text-xl font-bold tabular-nums text-neutral-900 dark:text-white">{s.value}</p>
          </div>
        ))}
      </div>

      {empty ? (
        <div className="rounded-xl border border-dashed border-amber-500/30 bg-amber-500/[0.05] p-4">
          <p className="text-sm font-medium text-neutral-900 dark:text-white">Nothing is bookable yet</p>
          <p className="text-xs text-neutral-500 dark:text-dark-text-secondary mt-0.5">
            The public page renders, but it has no rooms to sell. Add a module, then schedule rooms into it.
          </p>
          {canEdit && (
            <Link href={appUrl(`/events/${event.uuid}/modules`)} className="inline-flex items-center gap-1.5 btn-primary h-9 px-4 text-xs mt-3">
              Set up the programme
              <svg className="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                <path strokeLinecap="round" strokeLinejoin="round" d="M13 7h8m0 0v8m0-8L10.5 17.5M5 5h5" />
              </svg>
            </Link>
          )}
        </div>
      ) : (
        <>
          {modules.length > 0 && (
            <div>
              <p className="text-[10px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-text-secondary mb-2">Modules</p>
              <div className="flex flex-wrap gap-1.5">
                {modules.map((module) => {
                  const style = categoryStyle(module.category);

                  return (
                    <span
                      key={module.id}
                      className={`inline-flex items-center gap-1.5 rounded-lg border px-2 py-0.5 text-[11px] font-medium ${style.chip}`}
                    >
                      <span className={`h-1.5 w-1.5 rounded-full ${style.dot}`} />
                      {module.code ? `${module.code} · ` : ''}{module.name}
                      <span className="opacity-70">{money(module.price)}</span>
                    </span>
                  );
                })}
              </div>
            </div>
          )}

          {rooms.length > 0 && (
            <div>
              <p className="text-[10px] font-bold uppercase tracking-wider text-neutral-500 dark:text-dark-text-secondary mb-2">
                Halls in use ({stats.rooms ?? rooms.length})
              </p>
              <div className="flex flex-wrap gap-1.5">
                {rooms.map((room) => (
                  <span
                    key={room.id}
                    className="rounded-lg border border-neutral-200 dark:border-white/[0.07] px-2 py-0.5 text-[11px] text-neutral-600 dark:text-neutral-300"
                  >
                    {room.short_name || room.name}
                    {room.capacity ? ` · ${room.capacity.toLocaleString()}` : ''}
                  </span>
                ))}
              </div>
            </div>
          )}
        </>
      )}
    </motion.div>
  );
}

function TicketTemplateCard({ event }) {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
  const [qlX, setQlX] = useState(event.qr_x ?? '');
  const [qlY, setQlY] = useState(event.qr_y ?? '');
  const [qlSize, setQlSize] = useState(event.qr_size ?? 40);

  const onSubmit = (e) => {
    e.preventDefault();
    const form = e.target;
    form.qr_x.value = qlX;
    form.qr_y.value = qlY;
    form.qr_size.value = qlSize;
    form.submit();
  };

  return (
    <motion.div
      initial={{ opacity: 0, y: 20 }}
      animate={{ opacity: 1, y: 0 }}
      transition={{ delay: 0.25 }}
      className="glass-card p-4 sm:p-6 space-y-3"
    >
      <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Ticket Template (PDF)</h2>
      <p className="text-xs text-neutral-500 dark:text-dark-text-secondary">
        Upload a designed ticket PDF for this event. The customer's ticket will be generated from this
        template with the QR code stamped at the position below. Leave blank to use the default template.
      </p>

      {event.ticket_template_path && (
        <div className="flex items-center justify-between gap-2 p-3 rounded-xl bg-green-500/10 border border-green-500/20">
          <span className="min-w-0 truncate text-xs font-medium text-green-500">
            {event.ticket_template_path?.split('/').pop()}
          </span>
          <form method="POST" action={appUrl(`/events/${event.uuid}/ticket-template`)} className="inline">
            <input type="hidden" name="_method" value="DELETE" />
            <input type="hidden" name="_token" value={csrf} />
            <button type="submit"
              className="shrink-0 px-3 py-1.5 rounded-lg border border-red-500/20 text-xs font-medium text-red-400 hover:bg-red-500/10 transition-all">
              Remove
            </button>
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
            <button type="submit" className="btn-primary h-9 px-4 text-xs">
              Save Position
            </button>
          </form>
        </div>
      )}

      <form method="POST" action={appUrl(`/events/${event.uuid}/ticket-template`)} encType="multipart/form-data" onSubmit={onSubmit} className="space-y-3">
        <input type="hidden" name="_token" value={csrf} />
        <input type="hidden" name="qr_x" value={qlX} />
        <input type="hidden" name="qr_y" value={qlY} />
        <input type="hidden" name="qr_size" value={qlSize} />

        <div className="flex flex-col sm:flex-row sm:items-center gap-3">
          <input type="file" name="template" accept="application/pdf"
            className="w-full flex-1 min-w-0 text-xs text-neutral-500 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-500/10 file:px-4 file:py-2 file:text-xs file:font-medium file:text-primary-500 hover:file:bg-primary-500/20 cursor-pointer" />
          <button type="submit" className="btn-primary h-10 px-4 text-sm w-full sm:w-auto flex-shrink-0">
            Upload
          </button>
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

const typeIcons = { live: '\uD83D\uDCCD', virtual: '\uD83D\uDCBB', hybrid: '\uD83D\uDD04' };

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
        <p className={`text-sm mt-0.5 break-words ${highlight ? 'text-primary-400 font-medium' : 'text-neutral-700 dark:text-dark-text'}`}>{value || '\u2014'}</p>
      </div>
    </div>
  );
}

export default function Show({ event, programme, canEdit }) {
  const { flash } = usePage().props;
  const status = statusConfig[event.status] || statusConfig.draft;
  const fillPercent = event.max_capacity
    ? Math.round(((event.confirmed_tickets || 0) / event.max_capacity) * 100)
    : 0;

  const canPublish = event.status === 'draft' && new Date(event.start_date) > new Date();
  const canCancel = ['draft', 'published'].includes(event.status) && new Date(event.start_date) > new Date();

  return (
    <AppLayout>
      <div className="space-y-6 lg:space-y-8">
        <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }}>
          <PageBreadcrumb
              items={[{ label: 'Events', href: appUrl("/events") }, { label: event.title }]}
              className="mb-4"
          />

          <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div className="flex items-center gap-3 sm:gap-4 min-w-0">
              <div className="flex shrink-0 items-center justify-center w-12 h-12 rounded-xl bg-primary-500/10 text-2xl">
                {typeIcons[event.event_type] || '\uD83D\uDCCD'}
              </div>
              <div className="min-w-0">
                <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white break-words">{event.title}</h1>
                <div className="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1">
                  <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border ${status.classes}`}>
                    {status.label}
                  </span>
                  <span className="text-xs text-neutral-500 dark:text-dark-text-secondary">
                    by {event.creator?.name || 'Unknown'}
                  </span>
                </div>
              </div>
            </div>

            <div className="flex flex-wrap items-stretch gap-2">
              {canPublish && (
                <form method="POST" action={appUrl(`/events/${event.uuid}/publish`)} className="flex-1 sm:flex-none">
                  <input type="hidden" name="_token" value={document.querySelector('meta[name="csrf-token"]')?.content} />
                  <button type="submit"
                    className="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-gradient-to-r from-green-600 to-green-500 text-sm font-semibold text-white shadow-lg shadow-green-500/25 hover:from-green-500 hover:to-green-400 transition-all">
                    Publish
                  </button>
                </form>
              )}
              {canCancel && (
                <form method="POST" action={appUrl(`/events/${event.uuid}/cancel`)} className="flex-1 sm:flex-none">
                  <input type="hidden" name="_token" value={document.querySelector('meta[name="csrf-token"]')?.content} />
                  <button type="submit" onClick={(e) => { if (!confirm('Cancel this event?')) e.preventDefault(); }}
                    className="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl border border-red-500/20 text-sm font-medium text-red-400 hover:bg-red-500/10 transition-all">
                    Cancel Event
                  </button>
                </form>
              )}
              <form method="POST" action={appUrl(`/events/${event.uuid}/duplicate`)} className="flex-1 sm:flex-none">
                <input type="hidden" name="_token" value={document.querySelector('meta[name="csrf-token"]')?.content} />
                <button type="submit"
                  className="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl border border-neutral-200 dark:border-white/[0.06] text-sm font-medium text-neutral-500 dark:text-dark-text-secondary hover:bg-neutral-100 dark:hover:bg-white/[0.03] transition-all">
                  Duplicate
                </button>
              </form>
              <Link
                href={appUrl(`/events/${event.uuid}/edit`)}
                className="flex-1 sm:flex-none min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl btn-primary text-sm"
              >
                Edit Event
              </Link>
            </div>
          </div>
        </motion.div>

        <ProgrammeNav
          event={event}
          active="overview"
          counts={{ modules: programme?.stats?.modules ?? 0, sessions: programme?.stats?.sessions ?? 0 }}
        />

        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6 lg:gap-8">
          <div className="lg:col-span-2 space-y-6 min-w-0">
            <ProgrammeCard event={event} programme={programme} canEdit={canEdit} />

            <motion.div
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: 0.1 }}
              className="glass-card p-4 sm:p-6"
            >
              <h2 className="text-lg font-semibold text-neutral-900 dark:text-white mb-4">Description</h2>
              <p className="text-sm text-neutral-500 dark:text-dark-text-secondary leading-relaxed whitespace-pre-wrap">
                {event.description || 'No description provided.'}
              </p>
            </motion.div>

            {event.banner_image && (
              <motion.div
                initial={{ opacity: 0, y: 20 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ delay: 0.15 }}
                className="rounded-2xl overflow-hidden border border-neutral-200 dark:border-white/[0.06]"
              >
                <img src={appUrl(`/storage/${event.banner_image}`)} alt={event.title} className="w-full h-48 sm:h-64 object-cover" />
              </motion.div>
            )}

            <motion.div
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: 0.2 }}
              className="glass-card p-4 sm:p-6 space-y-4"
            >
              <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Sessions</h2>
              {event.sessions?.length > 0 ? (
                <div className="space-y-3">
                  {event.sessions.map((session, i) => (
                    <div key={session.id} className="flex items-center gap-3 sm:gap-4 p-3 sm:p-4 rounded-xl bg-neutral-50 dark:bg-white/[0.02] border border-neutral-100 dark:border-white/[0.04]">
                      <div className="flex shrink-0 items-center justify-center w-10 h-10 rounded-lg bg-blue-500/10 text-blue-400 text-sm font-bold">
                        {i + 1}
                      </div>
                      <div className="flex-1 min-w-0">
                        <p className="text-sm font-medium text-neutral-900 dark:text-white break-words">{session.title}</p>
                        <p className="text-xs text-neutral-500 dark:text-dark-text-secondary mt-0.5">
                          {formatDate(session.start_time)} &middot; {formatTime(session.start_time)} - {formatTime(session.end_time)}
                        </p>
                        {session.location && <p className="text-xs text-neutral-500 dark:text-dark-text-secondary mt-0.5 break-words">{session.location}</p>}
                      </div>
                      {session.capacity && (
                        <span className="shrink-0 text-xs text-neutral-500 dark:text-dark-text-secondary">Cap: {session.capacity}</span>
                      )}
                    </div>
                  ))}
                </div>
              ) : (
                <p className="text-sm text-neutral-500 dark:text-dark-text-secondary">No sessions scheduled.</p>
              )}
            </motion.div>

            <motion.div
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: 0.25 }}
              className="glass-card p-4 sm:p-6"
            >
              <GalleryUploader
                eventId={event.uuid}
                gallery={event.gallery || []}
              />
            </motion.div>
          </div>

          <div className="space-y-6">
            <motion.div
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: 0.1 }}
              className="glass-card p-4 sm:p-6"
            >
              <h2 className="text-xs font-semibold text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider mb-1">Capacity</h2>
              <div className="flex items-baseline gap-2 mb-1">
                <span className="text-3xl font-bold text-neutral-900 dark:text-white">{event.confirmed_tickets || 0}</span>
                <span className="text-sm text-neutral-500 dark:text-dark-text-secondary">/ {event.max_capacity ?? '\u221E'}</span>
              </div>
              <p className="text-xs text-neutral-500 dark:text-dark-text-secondary mb-3">
                {event.checked_in_count || 0} checked in
              </p>
              {event.max_capacity && (
                <div className="relative h-2 rounded-full bg-neutral-100 dark:bg-white/[0.04] overflow-hidden">
                  <motion.div
                    initial={{ width: 0 }}
                    animate={{ width: `${Math.min(fillPercent, 100)}%` }}
                    transition={{ duration: 1, ease: 'easeOut', delay: 0.5 }}
                    className={`absolute inset-y-0 left-0 rounded-full ${
                      fillPercent >= 80 ? 'bg-primary-500' : fillPercent >= 50 ? 'bg-amber-500' : 'bg-green-500'
                    }`}
                  />
                </div>
                )}
            </motion.div>

            <TicketTemplateCard event={event} />

            <motion.div
                initial={{ opacity: 0, y: 20 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ delay: 0.15 }}
                className="glass-card p-4 sm:p-6"
            >
                <h2 className="text-xs font-semibold text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider mb-4">Details</h2>
              <div className="space-y-1">
                <DetailRow icon="📅" label="Start Date" value={`${formatDate(event.start_date)} at ${formatTime(event.start_date)}`} />
                <DetailRow icon="⏰" label="End Date" value={`${formatDate(event.end_date)} at ${formatTime(event.end_date)}`} />
                <DetailRow icon="🔔" label="Booking Last Date" value={event.registration_deadline ? formatDate(event.registration_deadline) : 'None'} />
                <DetailRow icon="💳" label="Pricing" value="Configured per guest category" />
                <DetailRow icon="📍" label="Event Type" value={event.event_type?.charAt(0).toUpperCase() + event.event_type?.slice(1)} />
                <DetailRow icon="🏛️" label="Venue" value={event.venue_name} />
                <DetailRow icon="📮" label="Address" value={event.venue_address} />
              </div>
            </motion.div>

            {event.creator && (
              <motion.div
                initial={{ opacity: 0, y: 20 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ delay: 0.2 }}
                className="glass-card p-4 sm:p-6"
              >
                <h2 className="text-xs font-semibold text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider mb-4">Created By</h2>
                <div className="flex items-center gap-3">
                  <div className="w-10 h-10 rounded-xl bg-primary-500/10 flex items-center justify-center text-sm font-bold text-primary-400">
                    {event.creator.name?.charAt(0)?.toUpperCase() || '?'}
                  </div>
                  <div>
                    <p className="text-sm font-medium text-neutral-900 dark:text-white">{event.creator.name}</p>
                    <p className="text-xs text-neutral-500 dark:text-dark-text-secondary">{event.creator.email}</p>
                  </div>
                </div>
              </motion.div>
            )}

            <motion.div
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: 0.25 }}
              className="glass-card p-4 sm:p-6"
            >
              <h2 className="text-xs font-semibold text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider mb-4">Quick Actions</h2>
              <div className="space-y-2">
                <Link href={appUrl(`/events/${event.uuid}/edit`)}
                  className="flex items-center gap-3 p-3 rounded-xl bg-neutral-50 dark:bg-white/[0.02] hover:bg-neutral-100 dark:hover:bg-white/[0.04] border border-neutral-100 dark:border-white/[0.04] transition-all">
                  <svg className="w-4 h-4 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                    <path strokeLinecap="round" strokeLinejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                  </svg>
                  <span className="text-sm text-neutral-700 dark:text-dark-text">Edit Event</span>
                </Link>
                <div className="flex items-center gap-3 p-3 rounded-xl bg-neutral-50 dark:bg-white/[0.02] hover:bg-neutral-100 dark:hover:bg-white/[0.04] border border-neutral-100 dark:border-white/[0.04] transition-all cursor-pointer">
                  <svg className="w-4 h-4 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                    <path strokeLinecap="round" strokeLinejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path strokeLinecap="round" strokeLinejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                  <span className="text-sm text-neutral-700 dark:text-dark-text">View Public Page</span>
                </div>
                <Link href={appUrl("/events")}
                  className="flex items-center gap-3 p-3 rounded-xl bg-neutral-50 dark:bg-white/[0.02] hover:bg-neutral-100 dark:hover:bg-white/[0.04] border border-neutral-100 dark:border-white/[0.04] transition-all">
                  <svg className="w-4 h-4 text-neutral-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                    <path strokeLinecap="round" strokeLinejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                  </svg>
                  <span className="text-sm text-neutral-700 dark:text-dark-text">Back to Events</span>
                </Link>
              </div>
            </motion.div>
          </div>
        </div>
      </div>
    </AppLayout>
  );
}
