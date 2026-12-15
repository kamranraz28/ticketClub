import { Link } from '@inertiajs/react';
import { lazy, Suspense, useState, useMemo } from 'react';
import { motion } from 'framer-motion';

// The picker pulls in all of pdfjs-dist — ~365 kB, the largest chunk in the
// build. Imported eagerly it sits in front of every render of this form, so
// the admin stares at a blank page until it parses. It is only ever needed
// once a template PDF exists, so it loads on demand instead.
const QRPositionPicker = lazy(() => import('@/Components/Events/QRPositionPicker'));

export default function EventForm({ form, event, isEdit, venues = [], guestCategories = [] }) {
  const { data, setData, errors, processing } = form;

  const [qrX, setQrX] = useState(event?.qr_x ?? '');
  const [qrY, setQrY] = useState(event?.qr_y ?? '');
  const [qrSize, setQrSize] = useState(event?.qr_size ?? 40);

  const handleBanner = (e) => { const file = e.target.files[0]; if (!file) return; setData('banner_image', file); };

  const handleTemplate = (e) => {
    const file = e.target.files[0];
    if (!file) return;
    setData('ticket_template', file);
    // Reset QR position when a new template is uploaded
    setQrX('');
    setQrY('');
    setQrSize(40);
    setData('qr_x', '');
    setData('qr_y', '');
    setData('qr_size', 40);
  };

  const bannerPreview = data.banner_image
    ? (typeof data.banner_image === 'string' ? appUrl(`/storage/${data.banner_image}`) : URL.createObjectURL(data.banner_image))
    : (event?.banner_image ? appUrl(`/storage/${event.banner_image}`) : null);

  const rows = data.category_prices || [];
  const setRow = (idx, key, value) => {
    const next = rows.map((r, i) => (i === idx ? { ...r, [key]: value } : r));
    setData('category_prices', next);
  };
  const setBenefit = (idx, key, value) => {
    const next = rows.map((r, i) => (
      i === idx
        ? { ...r, benefits: { ...(r.benefits ?? {}), [key]: value } }
        : r
    ));
    setData('category_prices', next);
  };
  const benefitsOf = (row) => ({
    gift_pack: true,
    tshirt: true,
    meals: true,
    program_access: 'all',
    vip_dinner: false,
    note: '',
    ...(row?.benefits ?? {}),
  });
  const toggleCategory = (cat) => {
    const exists = rows.find((r) => Number(r.guest_category_id) === Number(cat.id));
    if (exists) {
      setData('category_prices', rows.filter((r) => Number(r.guest_category_id) !== Number(cat.id)));
    } else {
      setData('category_prices', [...rows, {
        guest_category_id: cat.id,
        price: '',
        capacity: '',
        benefits: {
          gift_pack: true,
          tshirt: true,
          meals: true,
          program_access: 'all',
          vip_dinner: false,
          note: '',
        },
      }]);
    }
  };

  // PDF preview URL: blob URL for new upload, or storage URL for existing template
  const templatePdfUrl = useMemo(() => {
    if (!isEdit && data.ticket_template) {
      return URL.createObjectURL(data.ticket_template);
    }
    if (isEdit && event?.ticket_template_path) {
      return appUrl(`/storage/${event.ticket_template_path}`);
    }
    return null;
  }, [!isEdit ? data.ticket_template : null, isEdit ? event?.ticket_template_path : null]);

  const sectionClass = "glass-card-premium p-4 sm:p-6 space-y-6";
  const fieldClass = "w-full input-field";
  const errorClass = "border-red-500/50 bg-red-500/5";
  const labelClass = "block text-sm font-medium text-neutral-700 dark:text-dark-text mb-1.5";

  return (
    <div className="max-w-4xl mx-auto space-y-8">
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div className="lg:col-span-2 space-y-6">
          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} className={sectionClass}>
            <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Basic Information</h2>
            <div>
              <label className={labelClass}>Event Title</label>
              <input type="text" value={data.title} onChange={(e) => setData('title', e.target.value)}
                className={`${fieldClass} ${errors.title ? errorClass : ''}`} placeholder="Enter event title" />
              {errors.title && <p className="mt-1 text-xs text-red-400">{errors.title}</p>}
            </div>
            <div>
              <label className={labelClass}>Description</label>
              <textarea value={data.description} onChange={(e) => setData('description', e.target.value)} rows={4}
                className={`${fieldClass} resize-none ${errors.description ? errorClass : ''}`} placeholder="Describe your event..." />
              {errors.description && <p className="mt-1 text-xs text-red-400">{errors.description}</p>}
            </div>
          </motion.div>

          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.1 }} className={sectionClass}>
            <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Date & Time</h2>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label className={labelClass}>Start Date & Time</label>
                <input type="datetime-local" value={data.start_date} onChange={(e) => setData('start_date', e.target.value)}
                  className={`${fieldClass} ${errors.start_date ? errorClass : ''}`} />
                {errors.start_date && <p className="mt-1 text-xs text-red-400">{errors.start_date}</p>}
              </div>
              <div>
                <label className={labelClass}>End Date & Time</label>
                <input type="datetime-local" value={data.end_date} onChange={(e) => setData('end_date', e.target.value)}
                  className={`${fieldClass} ${errors.end_date ? errorClass : ''}`} />
                {errors.end_date && <p className="mt-1 text-xs text-red-400">{errors.end_date}</p>}
              </div>
            </div>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label className={labelClass}>Booking Last Date (Registration Deadline)</label>
                <input type="datetime-local" value={data.registration_deadline} onChange={(e) => setData('registration_deadline', e.target.value)}
                  className={`${fieldClass} ${errors.registration_deadline ? errorClass : ''}`} />
                {errors.registration_deadline && <p className="mt-1 text-xs text-red-400">{errors.registration_deadline}</p>}
                <p className="mt-1 text-xs text-neutral-400 dark:text-dark-text-secondary">No bookings are accepted after this date.</p>
              </div>
            </div>
          </motion.div>

          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.2 }} className={sectionClass}>
            <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Venue Details</h2>
            {venues.length > 0 && (
              <div>
                <label className={labelClass}>Main hall</label>
                <select
                  value={data.venue_id ?? ''}
                  onChange={(e) => {
                    const id = e.target.value;
                    setData('venue_id', id);
                    // The public header reads venue_name, so an empty one would
                    // leave a picked hall invisible on the event page.
                    const picked = venues.find((v) => String(v.id) === String(id));
                    if (picked && !data.venue_name) setData('venue_name', picked.name);
                  }}
                  className={`${fieldClass} ${errors.venue_id ? errorClass : ''}`}
                >
                  <option value="">No main hall selected</option>
                  {venues.map((v) => (
                    <option key={v.id} value={v.id}>
                      {v.label}{v.capacity ? ` — ${v.capacity.toLocaleString()} seats` : ' — open floor'}
                    </option>
                  ))}
                </select>
                {errors.venue_id && <p className="mt-1 text-xs text-red-400">{errors.venue_id}</p>}
                <p className="mt-1 text-xs text-neutral-400 dark:text-dark-text-secondary">
                  Links this event to a room on the shared list, so the hall shows up in usage reporting. The
                  address below is still what the public page prints.
                </p>
              </div>
            )}
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div className="md:col-span-2">
                <label className={labelClass}>Venue Name</label>
                <input type="text" value={data.venue_name || ''} onChange={(e) => setData('venue_name', e.target.value)} className={fieldClass} placeholder="Venue name" />
              </div>
              <div className="md:col-span-2">
                <label className={labelClass}>Venue Address</label>
                <input type="text" value={data.venue_address || ''} onChange={(e) => setData('venue_address', e.target.value)} className={fieldClass} placeholder="Full address" />
              </div>
              <div>
                <label className={labelClass}>Latitude</label>
                <input type="number" step="any" value={data.venue_lat || ''} onChange={(e) => setData('venue_lat', e.target.value)} className={fieldClass} placeholder="40.7128" />
              </div>
              <div>
                <label className={labelClass}>Longitude</label>
                <input type="number" step="any" value={data.venue_lng || ''} onChange={(e) => setData('venue_lng', e.target.value)} className={fieldClass} placeholder="-74.0060" />
              </div>
            </div>
          </motion.div>

          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.3 }} className={sectionClass}>
            <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Capacity</h2>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label className={labelClass}>Max Capacity</label>
                <input type="number" value={data.max_capacity || ''} onChange={(e) => setData('max_capacity', e.target.value)}
                  className={`${fieldClass} ${errors.max_capacity ? errorClass : ''}`} placeholder="Leave empty for unlimited" min="1" />
                {errors.max_capacity && <p className="mt-1 text-xs text-red-400">{errors.max_capacity}</p>}
              </div>
            </div>
          </motion.div>

          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.35 }} className={sectionClass}>
            <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Guest Category Pricing</h2>
            <p className="text-xs text-neutral-500">Tick the categories this event sells to, then set each price, seat limit and the benefits included. Leave the seat limit empty for unlimited.</p>
            {guestCategories.length === 0 && (
              <p className="text-sm text-amber-500">No guest categories yet — <a className="underline" href={appUrl('/guest-categories/create')}>create one</a> first.</p>
            )}
            <div className="space-y-3">
              {guestCategories.map((cat) => {
                const idx = rows.findIndex((r) => Number(r.guest_category_id) === Number(cat.id));
                const active = idx >= 0;
                const row = active ? rows[idx] : null;
                const benefits = active ? benefitsOf(row) : null;
                return (
                  <div key={cat.id} className={`rounded-xl border p-3 ${active ? 'border-primary-500/40 bg-primary-500/[0.04]' : 'border-neutral-200 dark:border-white/10'}`}>
                    <label className="flex items-center gap-2 cursor-pointer">
                      <input type="checkbox" checked={active} onChange={() => toggleCategory(cat)} className="w-4 h-4" />
                      <span className="text-sm font-semibold">{cat.name}</span>
                    </label>
                    {active && (
                      <>
                        <div className="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                          <div>
                            <label className={labelClass}>Price (BDT)</label>
                            <input type="number" step="0.01" min="0" value={row.price ?? ''} onChange={(e) => setRow(idx, 'price', e.target.value)} className={fieldClass} placeholder="0 for free" />
                          </div>
                          <div>
                            <label className={labelClass}>Seat limit</label>
                            <input type="number" min="0" value={row.capacity ?? ''} onChange={(e) => setRow(idx, 'capacity', e.target.value)} className={fieldClass} placeholder="Leave empty for unlimited" />
                          </div>
                        </div>

                        <div className="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                          <div className="rounded-xl border border-neutral-200 dark:border-white/10 p-3 space-y-2">
                            <p className="text-xs font-semibold text-neutral-600 dark:text-dark-text">Included</p>
                            {[
                              ['gift_pack', 'Gift pack'],
                              ['tshirt', 'Festival T-shirt'],
                              ['meals', 'Snacks & lunch'],
                              ['vip_dinner', 'Dinner with special guests'],
                            ].map(([key, label]) => {
                              const isVipCategory = ['vip', 'vip-guest', 'vipguest'].includes(cat.slug)
                                || (cat.name ?? '').trim().toUpperCase() === 'VIP';
                              const vipOnly = key === 'vip_dinner' && !isVipCategory;
                              return (
                                <label key={key} className={`flex items-center gap-2 text-xs text-neutral-700 dark:text-dark-text ${vipOnly ? 'opacity-40' : ''}`}>
                                  <input
                                    type="checkbox"
                                    checked={vipOnly ? false : !!benefits[key]}
                                    disabled={vipOnly}
                                    onChange={(e) => setBenefit(idx, key, e.target.checked)}
                                    className="w-3.5 h-3.5"
                                  />
                                  {label}
                                  {vipOnly && <span className="text-[10px]">(VIP only)</span>}
                                </label>
                              );
                            })}
                          </div>
                          <div className="space-y-3">
                            <div>
                              <label className={labelClass}>Program access</label>
                              <select value={benefits.program_access ?? 'all'} onChange={(e) => setBenefit(idx, 'program_access', e.target.value)} className={fieldClass}>
                                <option value="all">All programs</option>
                                <option value="selected">Selected programs</option>
                                <option value="none">No program access</option>
                              </select>
                            </div>
                            <div>
                              <label className={labelClass}>Note (optional)</label>
                              <input type="text" value={benefits.note ?? ''} onChange={(e) => setBenefit(idx, 'note', e.target.value)} className={fieldClass} placeholder="e.g. Some programs are reserved for professionals" />
                            </div>
                          </div>
                        </div>
                      </>
                    )}
                  </div>
                );
              })}
            </div>
            {errors.category_prices && <p className="mt-1 text-xs text-red-400">{errors.category_prices}</p>}
          </motion.div>
        </div>

        <div className="space-y-6">
          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.15 }} className={sectionClass}>
            <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Status</h2>
            <div className="space-y-3">
              {[
                { value: 'draft', label: 'Draft', desc: 'Not visible to attendees' },
                { value: 'published', label: 'Published', desc: 'Visible and bookable' },
              ].map((opt) => (
                <label key={opt.value} className="flex items-center gap-3 p-3 rounded-xl border border-neutral-200 dark:border-white/10 bg-neutral-50 dark:bg-white/[0.02] cursor-pointer hover:border-neutral-300 dark:hover:border-white/20 transition-all">
                  <input type="radio" checked={data.status === opt.value} onChange={() => setData('status', opt.value)}
                    className="w-4 h-4 text-primary-500 bg-transparent border-neutral-300 dark:border-white/20 focus:ring-primary-500/40" />
                  <div>
                    <span className="block text-sm font-medium text-neutral-700 dark:text-dark-text">{opt.label}</span>
                    <span className="text-xs text-neutral-500">{opt.desc}</span>
                  </div>
                </label>
              ))}
            </div>
          </motion.div>

          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.25 }} className={sectionClass}>
            <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Banner Image</h2>
            <label className="flex flex-col items-center justify-center w-full h-40 rounded-xl border-2 border-dashed border-neutral-200 dark:border-white/10 bg-neutral-50 dark:bg-white/[0.02] cursor-pointer hover:border-primary-500/40 hover:bg-primary-500/5 transition-all overflow-hidden">
              {bannerPreview ? (
                <img src={bannerPreview} alt="Banner preview" className="w-full h-full object-cover" />
              ) : (
                <div className="flex flex-col items-center gap-2">
                  <svg className="w-8 h-8 text-neutral-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={1.5}>
                    <path strokeLinecap="round" strokeLinejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                  </svg>
                  <span className="text-sm text-neutral-500">Click to upload</span>
                  <span className="text-[10px] text-neutral-400">Max 2MB</span>
                </div>
              )}
              <input type="file" accept="image/*" onChange={handleBanner} className="hidden" />
            </label>
            {errors.banner_image && <p className="text-xs text-red-400">{errors.banner_image}</p>}
          </motion.div>

          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.3 }} className={sectionClass}>
            <h2 className="text-lg font-semibold text-neutral-900 dark:text-white">Ticket Template (PDF)</h2>
            <p className="text-xs text-neutral-500 dark:text-dark-text-secondary">
              Upload a designed ticket PDF. The QR code will be stamped at the position below. Leave blank to use the default template.
            </p>

            {!isEdit && data.ticket_template && (
              <div className="flex items-center justify-between p-3 rounded-xl bg-primary-500/10 border border-primary-500/20">
                <span className="text-xs text-primary-500 font-medium truncate max-w-[220px]">
                  {data.ticket_template?.name}
                </span>
                <button type="button" onClick={() => setData('ticket_template', null)}
                  className="px-3 py-1.5 rounded-lg border border-red-500/20 text-xs font-medium text-red-400 hover:bg-red-500/10 transition-all">
                  Remove
                </button>
              </div>
            )}

            {isEdit && event?.ticket_template_path && (
              <div className="flex items-center justify-between p-3 rounded-xl bg-green-500/10 border border-green-500/20">
                <span className="text-xs text-green-500 font-medium truncate max-w-[220px]">
                  {event.ticket_template_path?.split('/').pop()}
                </span>
              </div>
            )}

            <div className="space-y-3">
              <label className="flex items-center gap-3">
                <input type="file" accept="application/pdf" onChange={handleTemplate}
                  className="w-full min-w-0 flex-1 text-xs text-neutral-500 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-500/10 file:px-3 sm:file:px-4 file:py-2 file:text-xs file:font-medium file:text-primary-500 hover:file:bg-primary-500/20 cursor-pointer" />
              </label>

              {templatePdfUrl && (
                <Suspense
                  fallback={
                    <div className="flex items-center justify-center h-64 rounded-xl border border-neutral-200 dark:border-white/10 bg-neutral-50 dark:bg-white/[0.02]">
                      <div className="flex items-center gap-2 text-xs text-neutral-500">
                        <div className="w-4 h-4 border-2 border-neutral-300 border-t-neutral-500 rounded-full animate-spin" />
                        Loading the template preview…
                      </div>
                    </div>
                  }
                >
                  <QRPositionPicker
                    pdfUrl={templatePdfUrl}
                    qrX={qrX}
                    qrY={qrY}
                    qrSize={qrSize}
                    onChange={({ qr_x, qr_y, qr_size }) => {
                      if (qr_x !== undefined) { setQrX(qr_x); setData('qr_x', qr_x); }
                      if (qr_y !== undefined) { setQrY(qr_y); setData('qr_y', qr_y); }
                      if (qr_size !== undefined) { setQrSize(qr_size); setData('qr_size', qr_size); }
                    }}
                  />
                </Suspense>
              )}
            </div>
          </motion.div>
        </div>
      </div>

      <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} transition={{ delay: 0.4 }}
        className="flex flex-wrap items-center justify-end gap-3 pb-24 lg:pb-8">
        <Link href={event ? appUrl(`/events/${event.uuid}`) : appUrl('/events')} className="btn-secondary h-10 px-6 text-sm inline-flex items-center justify-center">Cancel</Link>
        <button type="submit" disabled={processing} className="btn-primary h-10 px-6 text-sm">
          {processing ? (
            <span className="flex items-center gap-2">
              <div className="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin" />
              Saving...
            </span>
          ) : isEdit ? 'Update Event' : 'Create Event'}
        </button>
      </motion.div>
    </div>
  );
}
