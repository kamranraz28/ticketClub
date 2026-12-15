import { useRef, useState } from 'react';

/**
 * Eligible-email list for a voucher: type-and-add rows plus a CSV upload
 * (any file with an email column — the first @-address per line wins).
 * Empty list = open voucher, anyone may use it.
 */
export default function VoucherEmails({ value = [], onChange, errors = {} }) {
  const [draft, setDraft] = useState('');
  const [csvMsg, setCsvMsg] = useState('');
  const fileRef = useRef(null);

  const listErrors = Object.entries(errors)
    .filter(([k]) => k === 'emails' || k.startsWith('emails.'))
    .map(([, v]) => v);

  const addDraft = () => {
    const v = draft.trim();
    if (!v) return;
    if (!value.some((e) => e.toLowerCase() === v.toLowerCase())) {
      onChange([...value, v]);
    }
    setDraft('');
  };

  const removeAt = (i) => onChange(value.filter((_, x) => x !== i));

  const handleCsv = (file) => {
    if (!file) return;
    setCsvMsg('');
    const reader = new FileReader();
    reader.onload = () => {
      const text = String(reader.result || '');
      const found = [];
      text.split(/\r?\n/).forEach((line) => {
        line.split(/[,;]/).forEach((cell) => {
          const clean = cell.trim().replace(/^["']|["']$/g, '').trim();
          if (/@.+\..+/.test(clean) && !found.some((e) => e.toLowerCase() === clean.toLowerCase())) {
            found.push(clean);
          }
        });
      });
      if (found.length === 0) {
        setCsvMsg('No email addresses found in that file.');
        return;
      }
      const merged = [...value];
      found.forEach((e) => {
        if (!merged.some((x) => x.toLowerCase() === e.toLowerCase())) merged.push(e);
      });
      onChange(merged);
      setCsvMsg(`${found.length} email${found.length === 1 ? '' : 's'} added from file.`);
    };
    reader.readAsText(file);
    if (fileRef.current) fileRef.current.value = '';
  };

  return (
    <div>
      <div className="flex items-center gap-2">
        <input
          type="email"
          value={draft}
          onChange={(e) => setDraft(e.target.value)}
          onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addDraft(); } }}
          placeholder="name@example.com"
          className="input-field w-full flex-1"
        />
        <button type="button" onClick={addDraft} className="btn-secondary h-10 px-4 text-sm shrink-0">
          Add
        </button>
        <button type="button" onClick={() => fileRef.current?.click()} className="btn-secondary h-10 px-4 text-sm shrink-0">
          Upload CSV
        </button>
        <input
          ref={fileRef}
          type="file"
          accept=".csv,.txt"
          className="hidden"
          onChange={(e) => handleCsv(e.target.files?.[0])}
        />
      </div>
      {csvMsg && <p className="mt-1 text-xs text-neutral-500">{csvMsg}</p>}

      {value.length > 0 ? (
        <ul className="mt-3 max-h-48 space-y-1.5 overflow-auto rounded-xl border border-neutral-200 dark:border-white/10 p-2">
          {value.map((email, i) => (
            <li key={`${email}-${i}`} className="flex items-center justify-between gap-3 rounded-lg bg-neutral-50 dark:bg-white/[0.03] px-3 py-1.5">
              <span className="truncate text-sm text-neutral-800 dark:text-white">{email}</span>
              <button
                type="button"
                onClick={() => removeAt(i)}
                aria-label={`Remove ${email}`}
                className="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-neutral-400 hover:bg-red-500/10 hover:text-red-400"
              >
                <svg className="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth={2}>
                  <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </li>
          ))}
        </ul>
      ) : (
        <p className="mt-2 text-xs text-neutral-500">No emails — this voucher stays open for everyone.</p>
      )}

      {value.length > 0 && (
        <div className="mt-2 flex items-center justify-between">
          <p className="text-xs text-neutral-500">{value.length} eligible email{value.length === 1 ? '' : 's'} — only these can use the voucher.</p>
          <button type="button" onClick={() => onChange([])} className="text-xs font-medium text-neutral-500 hover:text-red-400">
            Clear all
          </button>
        </div>
      )}

      {listErrors.map((msg, i) => (
        <p key={i} className="mt-1 text-xs text-red-400">{msg}</p>
      ))}
    </div>
  );
}
