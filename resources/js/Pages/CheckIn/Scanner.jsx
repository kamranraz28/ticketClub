import { useState, useRef, useCallback } from 'react';
import { Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import ScannerCamera from '@/Components/CheckIn/ScannerCamera';
import speak from '@/Utils/speak';

export default function Scanner({ auth, events, stats, activeEvent, attendance, scannerBeepEnabled: initialBeep = true }) {
  const [cameraActive, setCameraActive] = useState(true);
  const [selectedEvent, setSelectedEvent] = useState(activeEvent || (events?.[0]?.id || ''));
  const [manualQr, setManualQr] = useState('');
  const [scanning, setScanning] = useState(false);
  const [lastResult, setLastResult] = useState(null);
  const [scannerBeepEnabled, setScannerBeepEnabled] = useState(initialBeep);
  const [voiceEnabled, setVoiceEnabled] = useState(() => {
    try { return localStorage.getItem('scanner_voice') !== 'off'; } catch (e) { return true; }
  });
  const scanTimeoutRef = useRef(null);
  const csrfTokenRef = useRef(document.querySelector('meta[name="csrf-token"]')?.content);

  const scanUrl = () => window.route ? route('checkin.scan') : appUrl('/check-in/scan');

  const getCsrfHeaders = () => {
    const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
    const cookieToken = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='))?.split('=')[1];
    if (cookieToken) headers['X-XSRF-TOKEN'] = decodeURIComponent(cookieToken);
    if (csrfTokenRef.current) headers['X-CSRF-TOKEN'] = csrfTokenRef.current;
    return headers;
  };

  const refreshCsrfToken = async () => {
    try {
      const html = await (await fetch(window.location.href, { headers: { 'Cache-Control': 'no-cache' }, credentials: 'same-origin' })).text();
      const match = html.match(/<meta[^>]*name="csrf-token"[^>]*content="([^"]+)"/);
      if (match) {
        csrfTokenRef.current = match[1];
        return true;
      }
    } catch (e) { }
    return false;
  };

  const submitScan = useCallback(async (qrCode) => {
    if (!selectedEvent || scanning) return;
    setScanning(true); setManualQr('');
    const payload = {
      qr_code: qrCode,
      event_id: Number(selectedEvent),
    };
    try {
      const res = await fetch(scanUrl(), {
        method: 'POST',
        headers: getCsrfHeaders(),
        body: JSON.stringify(payload),
      });
      if (res.status === 419) {
        const recovered = await refreshCsrfToken();
        const retry = recovered
          ? await fetch(scanUrl(), {
              method: 'POST',
              headers: getCsrfHeaders(),
              body: JSON.stringify(payload),
            })
          : null;
        if (retry && retry.status !== 419) {
          const retryData = await retry.json();
          setLastResult(retryData);
          if (voiceEnabled && retryData.message) speak(retryData.message);
          if (retry.ok && retryData.success) { if ('vibrate' in navigator) navigator.vibrate(200); if (scannerBeepEnabled) playBeep(true); }
          else { if (scannerBeepEnabled) playBeep(false); }
          return;
        }
        setLastResult({ success: false, code: 'SESSION_EXPIRED', message: 'Session expired. Please refresh.', data: null });
        if (scannerBeepEnabled) playBeep(false);
        if (voiceEnabled) speak('Session expired. Please refresh.');
        return;
      }
      const data = await res.json();
      setLastResult(data);
      if (voiceEnabled && data.message) speak(data.message);
      if (res.ok && data.success) { if ('vibrate' in navigator) navigator.vibrate(200); if (scannerBeepEnabled) playBeep(true); }
      else { if (scannerBeepEnabled) playBeep(false); }
    } catch (e) {
      setLastResult({ success: false, code: 'ERROR', message: 'Connection error. Try again.', data: null });
      if (scannerBeepEnabled) playBeep(false);
      if (voiceEnabled) speak('Connection error. Try again.');
    } finally { setScanning(false); }
  }, [selectedEvent, scanning, scannerBeepEnabled, voiceEnabled]);

  const playBeep = (success) => {
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const osc = ctx.createOscillator(); const gain = ctx.createGain();
      osc.connect(gain); gain.connect(ctx.destination);
      osc.frequency.value = success ? 1200 : 400; osc.type = 'sine';
      gain.gain.setValueAtTime(0.3, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + (success ? 0.15 : 0.3));
      osc.start(ctx.currentTime); osc.stop(ctx.currentTime + (success ? 0.15 : 0.3));
    } catch (e) { }
  };

  const handleScan = useCallback((code) => {
    setManualQr(code);
    setCameraActive(false);
    if (scannerBeepEnabled) playBeep(true);
    if (scanTimeoutRef.current) clearTimeout(scanTimeoutRef.current);
    scanTimeoutRef.current = setTimeout(() => submitScan(code), 300);
  }, [submitScan, scannerBeepEnabled]);

  const handleManualSubmit = (e) => { e.preventDefault(); if (manualQr.trim()) submitScan(manualQr.trim()); };

  const clearResult = () => setLastResult(null);
  const fmtScanDate = (d) => d ? new Date(d).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : '';
  const fmtScanTime = (d) => d ? new Date(d).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }) : '';
  const scheduleLine = (s) => {
    if (!s) return '';
    const when = s.start_time
      ? `${fmtScanDate(s.session_date ?? s.start_time)} · ${fmtScanTime(s.start_time)}${s.end_time ? `–${fmtScanTime(s.end_time)}` : ''}`
      : (s.session_date ? fmtScanDate(s.session_date) : '');
    return [s.hall, when].filter(Boolean).join(' · ');
  };
  const selectedEventObj = events?.find(e => e.id === Number(selectedEvent));
  const readyToScan = !!selectedEvent;

  return (
    <AppLayout>
      <div className="space-y-6">
        <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }} className="flex items-center justify-between gap-3">
          <div className="min-w-0">
            <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">QR Scanner</h1>
            <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1">Scan tickets for entry</p>
          </div>
          <Link href={appUrl("/check-in/history")} className="btn-secondary h-10 px-4 sm:px-5 text-sm shrink-0">History</Link>
        </motion.div>

        <div className="grid grid-cols-3 gap-2 sm:gap-4">
          {[
            { label: 'Today', value: stats?.today || 0, color: 'text-green-400' },
            { label: 'Valid', value: stats?.valid_today || 0, color: 'text-blue-400' },
            { label: 'Unique', value: stats?.unique_customers_today || 0, color: 'text-amber-400' },
          ].map((s, i) => (
            <motion.div key={s.label} initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: i * 0.05 }} className="glass-card p-3 sm:p-4">
              <p className="text-[11px] sm:text-xs text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider truncate">{s.label}</p>
              <p className={`text-xl sm:text-2xl font-bold mt-1 ${s.color}`}>{s.value}</p>
            </motion.div>
          ))}
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-5 gap-6">
          <div className="lg:col-span-3 space-y-4">
            <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} className="glass-card p-4">
              <div className="flex flex-col gap-3 mb-4 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 sm:gap-3">
                  {events?.length > 1 ? (
                    <select value={selectedEvent} onChange={(e) => setSelectedEvent(e.target.value)} className="input-field px-3 py-2 text-sm w-full sm:w-auto min-h-[44px]">
                      <option value="">Select Event</option>
                      {events.map(e => <option key={e.id} value={e.id}>{e.title} — {e.venue_name}</option>)}
                    </select>
                  ) : (
                    <span className="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-neutral-200/70 bg-neutral-50 px-3 text-sm font-medium text-neutral-800 dark:border-white/[0.06] dark:bg-white/[0.03] dark:text-dark-text">
                      <span className="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse" />
                      {selectedEventObj ? selectedEventObj.title : 'No active event'}
                    </span>
                  )}
                  <button onClick={() => setCameraActive(!cameraActive)}
                    className={`w-full sm:w-auto min-h-[44px] px-3 py-2 rounded-xl text-sm font-medium transition-all ${cameraActive ? 'btn-primary' : 'btn-secondary'}`}>
                    {cameraActive ? 'Camera On' : 'Camera Off'}
                  </button>
                </div>
                {attendance && (
                  <div className="text-left text-xs text-neutral-500 sm:text-right">
                    <span className="text-green-400 font-medium">{attendance.attended_tickets ?? attendance.valid_checkins}</span> / {attendance.total_tickets} checked in
                    <span className="ml-2 text-amber-400">({attendance.attendance_rate}%)</span>
                  </div>
                )}
              </div>
              <ScannerCamera onScan={handleScan} active={cameraActive && readyToScan} eventId={selectedEvent} />
              <form onSubmit={handleManualSubmit} className="mt-4">
                <div className="flex gap-2">
                  <input type="text" value={manualQr} onChange={(e) => setManualQr(e.target.value)}
                    placeholder="Or enter QR code manually..." readOnly={scanning}
                    className="flex-1 min-w-0 min-h-[44px] input-field font-mono" />
                  <button type="submit" disabled={!manualQr.trim() || scanning || !readyToScan} className="btn-primary px-4 sm:px-5 min-h-[44px] shrink-0 disabled:opacity-50">
                    {scanning ? 'Scanning...' : 'Check In'}
                  </button>
                </div>
              </form>
            </motion.div>

            {lastResult && (
              <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }}
                className={`glass-card p-4 sm:p-5 text-center ${lastResult.success ? 'border-green-500/20' : 'border-red-500/20'}`}>
                <div className={`mx-auto mb-2 flex h-11 w-11 items-center justify-center rounded-full ${lastResult.success ? 'bg-green-500/15 text-green-400' : 'bg-red-500/15 text-red-400'}`}>
                  {lastResult.success ? (
                    <svg className="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                      <path strokeLinecap="round" strokeLinejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                  ) : (
                    <svg className="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2.5}>
                      <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                  )}
                </div>
                <p className={`text-base sm:text-sm font-semibold mb-3 ${lastResult.success ? 'text-green-400' : 'text-red-400'}`}>{lastResult.message}</p>
                {lastResult.success && lastResult.data?.ticket?.customer && (
                  <div className="mb-3 flex items-center gap-3 rounded-2xl border border-neutral-200 dark:border-white/10 bg-neutral-50 dark:bg-white/[0.03] p-3 text-left">
                    <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-500/15 text-sm font-bold text-primary-500 dark:text-primary-400">
                      {lastResult.data.ticket.customer.initials || '?'}
                    </span>
                    <div className="min-w-0 flex-1">
                      <p className="truncate text-base font-semibold text-neutral-900 dark:text-white">
                        {[lastResult.data.ticket.customer.first_name, lastResult.data.ticket.customer.last_name].filter(Boolean).join(' ') || 'Ticket holder'}
                      </p>
                      <p className="truncate text-xs text-neutral-500 dark:text-dark-text-secondary capitalize">
                        {lastResult.data.ticket.ticket_type || ''}{lastResult.data.ticket.customer.phone ? ` • ${lastResult.data.ticket.customer.phone}` : ''}
                      </p>
                    </div>
                  </div>
                )}
                {lastResult.data?.schedule ? (
                  <div className="mb-3 flex items-center gap-3 rounded-2xl border border-blue-500/20 bg-blue-500/[0.06] p-3 text-left">
                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-500/15 text-blue-400">
                      <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                        <path strokeLinecap="round" strokeLinejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                      </svg>
                    </span>
                    <div className="min-w-0 flex-1">
                      <p className="truncate text-sm font-semibold text-neutral-900 dark:text-white">
                        {lastResult.data.schedule.title || 'Booked room'}
                      </p>
                      {scheduleLine(lastResult.data.schedule) && (
                        <p className="truncate text-xs text-neutral-500 dark:text-dark-text-secondary">
                          {scheduleLine(lastResult.data.schedule)}
                        </p>
                      )}
                    </div>
                  </div>
                ) : (lastResult.success || lastResult.code === 'ALREADY_REDEEMED') && (
                  <p className="mb-3 inline-block rounded-full border border-neutral-300 dark:border-white/10 px-3 py-1 text-xs text-neutral-500 dark:text-dark-text-secondary">
                    General entry — no fixed room
                  </p>
                )}
                <button onClick={() => { setLastResult(null); setCameraActive(true); }}
                  className="btn-primary w-full sm:w-auto px-6 py-2.5 sm:py-1.5 text-base sm:text-sm min-h-[48px] sm:min-h-0">Scan Next</button>
              </motion.div>
            )}

            {attendance && selectedEventObj && (
              <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} className="glass-card p-4">
                <h3 className="text-xs font-semibold text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider mb-3">Attendance — {selectedEventObj.title}</h3>
                <div className="space-y-2">
                  <div className="flex justify-between text-sm"><span className="text-neutral-500">Tickets</span><span className="text-dark-text font-medium">{attendance.total_tickets}</span></div>
                  <div className="flex justify-between text-sm"><span className="text-neutral-500">Holders Checked In</span><span className="text-green-400 font-medium">{attendance.attended_tickets ?? attendance.valid_checkins}</span></div>
                  <div className="flex justify-between text-sm"><span className="text-neutral-500">Remaining</span><span className="text-amber-400 font-medium">{attendance.remaining}</span></div>
                  <div className="flex justify-between text-sm"><span className="text-neutral-500">Duplicates</span><span className="text-red-400 font-medium">{attendance.duplicate_checkins}</span></div>
                  <div className="mt-2 pt-2 border-t border-neutral-100 dark:border-white/[0.04]">
                    <div className="w-full h-2 rounded-full bg-neutral-100 dark:bg-white/[0.05] overflow-hidden">
                      <div className="h-full rounded-full bg-gradient-to-r from-green-500 to-green-400 transition-all duration-500" style={{ width: Math.min(attendance.attendance_rate, 100) + '%' }} />
                    </div>
                    <p className="text-xs text-neutral-500 mt-1 text-right">{attendance.attendance_rate}% attendance rate</p>
                  </div>
                </div>
              </motion.div>
            )}

            {stats?.hourly_breakdown && Object.keys(stats.hourly_breakdown).length > 0 && (
              <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} className="glass-card p-4">
                <h3 className="text-xs font-semibold text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider mb-3">Hourly Check-Ins</h3>
                <div className="space-y-1">
                  {Object.entries(stats.hourly_breakdown).map(([hour, count]) => (
                    <div key={hour} className="flex items-center gap-2 text-xs">
                      <span className="w-6 text-neutral-500">{hour}:00</span>
                      <div className="flex-1 h-3 rounded-full bg-neutral-100 dark:bg-white/[0.03] overflow-hidden">
                        <div className="h-full rounded-full bg-primary-500/40 transition-all" style={{ width: Math.min((count / Math.max(...Object.values(stats.hourly_breakdown))) * 100, 100) + '%' }} />
                      </div>
                      <span className="w-6 text-neutral-500 dark:text-dark-text text-right">{count}</span>
                    </div>
                  ))}
                </div>
              </motion.div>
            )}

            <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} className="glass-card p-4">
              <h3 className="text-xs font-semibold text-neutral-500 dark:text-dark-text-secondary uppercase tracking-wider mb-3">Quick Tips</h3>
              <ul className="text-xs text-neutral-500 dark:text-dark-text-secondary space-y-1.5">
                <li className="flex items-center gap-1.5"><span className="w-1.5 h-1.5 rounded-full bg-green-400" /> Point camera at QR code on ticket</li>
                <li className="flex items-center gap-1.5"><span className="w-1.5 h-1.5 rounded-full bg-green-400" /> Auto-detects QR codes via native BarcodeDetector</li>
                <li className="flex items-center gap-1.5"><span className="w-1.5 h-1.5 rounded-full bg-blue-400" /> Green = success, Red = failed</li>
                <li className="flex items-center gap-1.5"><span className="w-1.5 h-1.5 rounded-full bg-purple-400" /> The result message is spoken aloud</li>
              </ul>
              <div className="mt-4 pt-4 border-t border-neutral-100 dark:border-white/5">
                <label className="flex items-center justify-between cursor-pointer">
                  <div>
                    <p className="text-sm font-medium text-neutral-700 dark:text-dark-text">Voice Announcements</p>
                    <p className="text-xs text-neutral-500">Speak the result message aloud</p>
                  </div>
                  <input type="checkbox" checked={voiceEnabled} onChange={(e) => {
                    const enabled = e.target.checked;
                    setVoiceEnabled(enabled);
                    try { localStorage.setItem('scanner_voice', enabled ? 'on' : 'off'); } catch (err) { }
                    if (enabled) speak('Voice announcements enabled.');
                  }} className="sr-only peer" />
                  <div className="relative w-11 h-6 rounded-full bg-white/[0.08] peer-checked:bg-primary-500 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all" />
                </label>
              </div>
              {auth?.user?.role?.name === 'super-admin' && (
                <div className="mt-4 pt-4 border-t border-neutral-100 dark:border-white/5">
                  <label className="flex items-center justify-between cursor-pointer">
                    <div>
                      <p className="text-sm font-medium text-neutral-700 dark:text-dark-text">Scanner Beep Sound</p>
                      <p className="text-xs text-neutral-500">Play beep on QR detection</p>
                    </div>
                    <input type="checkbox" checked={scannerBeepEnabled} onChange={(e) => {
                      const enabled = e.target.checked;
                      setScannerBeepEnabled(enabled);
                      fetch(route('checkin.toggle-beep'), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content, 'Accept': 'application/json' },
                        body: JSON.stringify({ enabled }),
                      });
                    }} className="sr-only peer" />
                    <div className="relative w-11 h-6 rounded-full bg-white/[0.08] peer-checked:bg-primary-500 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all" />
                  </label>
                </div>
              )}
            </motion.div>
          </div>
        </div>
      </div>
    </AppLayout>
  );
}
