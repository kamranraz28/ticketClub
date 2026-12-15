/* Sweep driver: audits every URL in _audit-urls.json at a given width and
 * returns a compact, per-page defect summary. */
window.__sweep = async function (opts) {
  opts = opts || {};
  const width = opts.width || 390;
  const urls = await (await fetch('/_audit-urls.json?v=' + Date.now())).json();
  const src = await (await fetch('/_audit.js?v=' + Date.now())).text();
  (0, eval)(src);

  const results = await window.__audit(urls, width, {
    height: opts.height || 844,
    checkOverlap: !!opts.checkOverlap,
  });

  const short = (s, n) => (s || '').replace(/\s+/g, ' ').trim().slice(0, n);

  return results.map((x) => ({
    u: x.url,
    over: x.scrollW - x.vw,
    ov: (x.overflow || []).slice(0, 4).map((o) => o.el.slice(0, 70) + ' [' + o.w + '] ' + short(o.text, 26)),
    tapN: (x.tap || []).length,
    tap: (x.tap || []).slice(0, 4).map((t) => t.el.slice(0, 44) + ' ' + t.w + 'x' + t.h + ' ' + short(t.text, 14)),
    tiny: (x.tinyText || []).slice(0, 3).map((t) => t.fs + 'px ' + short(t.text, 22)),
    clip: (x.clipped || []).map((c) => c.bar.slice(0, 40) + ' x' + c.covers),
    err: x.error,
  }));
};
