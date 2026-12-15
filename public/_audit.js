/* Mobile responsiveness audit harness.
 * Loads each page in a same-origin iframe so CSS media queries resolve against
 * the iframe width, then reports layout defects that are invisible at 800px.
 */
(function () {
  const HOST_ID = '__resp_audit_host';

  function clsOf(el) {
    const c = el.className;
    if (typeof c === 'string') return c;
    if (c && typeof c.baseVal === 'string') return c.baseVal;
    return '';
  }

  function label(el) {
    return (
      el.tagName.toLowerCase() +
      (el.id ? '#' + el.id : '') +
      (clsOf(el) ? '.' + clsOf(el).trim().split(/\s+/).slice(0, 6).join('.') : '')
    );
  }

  function textOf(el) {
    const t = (el.textContent || '').trim().replace(/\s+/g, ' ');
    return t.length > 70 ? t.slice(0, 70) + '…' : t;
  }

  /* An element's overflow is "contained" when some ancestor deliberately
   * scrolls or clips horizontally (a table scroller, a marquee, etc.).
   * Those are not bugs, so they are excluded from the offender list. */
  function containedByScroller(el, stop) {
    let p = el.parentElement;
    while (p && p !== stop) {
      const ox = getComputedStyle(p).overflowX;
      if (ox === 'auto' || ox === 'scroll' || ox === 'hidden' || ox === 'clip') return p;
      p = p.parentElement;
    }
    return null;
  }

  function measure(win, width, opts) {
    const doc = win.document;
    const de = doc.documentElement;
    const vw = de.clientWidth;
    const rep = {
      url: win.location.pathname + win.location.search,
      vw,
      scrollW: Math.max(de.scrollWidth, doc.body ? doc.body.scrollWidth : 0),
      hScroll: false,
      overflow: [],
      tinyText: [],
      tap: [],
      clipped: [],
      wideFixed: [],
    };

    if (rep.scrollW > vw + 1) rep.hScroll = true;

    const all = doc.querySelectorAll('body *');

    // --- 1. horizontal overflow, blamed on the outermost offenders ---------
    if (rep.hScroll) {
      for (const el of all) {
        const cs = getComputedStyle(el);
        if (cs.display === 'none' || cs.visibility === 'hidden') continue;
        const r = el.getBoundingClientRect();
        if (r.width === 0 && r.height === 0) continue;
        const over = Math.round(r.right - vw);
        if (r.right > vw + 1 || r.left < -1) {
          if (containedByScroller(el, doc.body)) continue;
          // Blame only the topmost offender: skip if an ancestor also overflows.
          let p = el.parentElement, hasOffendingAncestor = false;
          while (p && p !== doc.body) {
            const pr = p.getBoundingClientRect();
            if (pr.right > vw + 1 || pr.left < -1) { hasOffendingAncestor = true; break; }
            p = p.parentElement;
          }
          if (hasOffendingAncestor) continue;
          rep.overflow.push({
            el: label(el),
            over,
            w: Math.round(r.width),
            l: Math.round(r.left),
            pos: cs.position,
            text: textOf(el),
          });
        }
      }
      rep.overflow.sort((a, b) => b.over - a.over);
      rep.overflow = rep.overflow.slice(0, 8);
    }

    // --- 2. text too small to read on a phone ----------------------------
    for (const el of all) {
      if (el.children.length) continue;
      const t = (el.textContent || '').trim();
      if (!t) continue;
      const cs = getComputedStyle(el);
      if (cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity) < 0.35) continue;
      const fs = parseFloat(cs.fontSize);
      if (fs && fs < 10) {
        rep.tinyText.push({ el: label(el), fs: +fs.toFixed(1), text: textOf(el) });
      }
    }
    rep.tinyText = rep.tinyText.slice(0, 6);

    // --- 3. tap targets below the 40px comfort floor ----------------------
    const TAPPABLE = 'a[href], button, input:not([type=hidden]), select, textarea, [role=button], [onclick]';
    for (const el of doc.querySelectorAll(TAPPABLE)) {
      const cs = getComputedStyle(el);
      if (cs.display === 'none' || cs.visibility === 'hidden') continue;
      if (el.closest('[aria-hidden="true"]')) continue;
      const r = el.getBoundingClientRect();
      if (r.width === 0 && r.height === 0) continue;
      if (el.classList.contains('sr-only') || cs.position === 'absolute' && r.width <= 1) continue;
      if (r.height < 32 || r.width < 32) {
        rep.tap.push({ el: label(el), w: Math.round(r.width), h: Math.round(r.height), text: textOf(el) });
      }
    }
    rep.tap = rep.tap.slice(0, 8);

    // --- 4. content hidden behind a fixed bar (bottom-nav collisions) -----
    if (opts && opts.checkOverlap) {
      const fixed = [];
      for (const el of all) {
        const cs = getComputedStyle(el);
        if (cs.position !== 'fixed' || cs.display === 'none' || cs.pointerEvents === 'none') continue;
        const r = el.getBoundingClientRect();
        if (r.width < 40 || r.height < 20) continue;
        if (cs.opacity && parseFloat(cs.opacity) < 0.05) continue;
        fixed.push({ el, r, z: parseInt(cs.zIndex || '0', 10) });
      }
      for (const f of fixed) {
        // Does the fixed bar sit on top of visible text?
        const hidden = [];
        for (const el of all) {
          if (el === f.el || f.el.contains(el) || el.contains(f.el)) continue;
          if (el.children.length) continue;
          const t = (el.textContent || '').trim();
          if (!t) continue;
          const r = el.getBoundingClientRect();
          if (r.width === 0 || r.height === 0) continue;
          const ix = Math.min(r.right, f.r.right) - Math.max(r.left, f.r.left);
          const iy = Math.min(r.bottom, f.r.bottom) - Math.max(r.top, f.r.top);
          if (ix > 8 && iy > 8) {
            // Confirm the fixed bar is actually painted above this text.
            const at = doc.elementFromPoint(
              Math.max(r.left, f.r.left) + Math.min(ix, 20) / 2,
              Math.max(r.top, f.r.top) + Math.min(iy, 20) / 2
            );
            if (at && f.el.contains(at) && !el.contains(at)) hidden.push(textOf(el));
          }
        }
        if (hidden.length) {
          rep.clipped.push({ bar: label(f.el), covers: hidden.length, sample: hidden.slice(0, 3) });
        }
      }
    }

    return rep;
  }

  function settle(win, ms) {
    // Wait until scrollWidth and body height stop changing (SPA + framer-motion).
    return new Promise((resolve) => {
      let last = -1, stable = 0, waited = 0;
      const tick = setInterval(() => {
        const de = win.document.documentElement;
        const h = de.scrollHeight + '|' + de.scrollWidth;
        if (h === last) stable++; else { stable = 0; last = h; }
        waited += 100;
        if (stable >= 4 || waited >= (ms || 3000)) { clearInterval(tick); resolve(); }
      }, 100);
    });
  }

  function getHost() {
    let h = document.getElementById(HOST_ID);
    if (h) h.remove();
    h = document.createElement('div');
    h.id = HOST_ID;
    h.style.cssText =
      'position:fixed;inset:0;z-index:2147483647;background:#fff;overflow:hidden;margin:0;padding:0;border:0';
    h.innerHTML = '<iframe id="__resp_audit_frame" style="display:block;border:0;height:100%;width:100%;margin:0;padding:0"></iframe>';
    document.body.appendChild(h);
    return h;
  }

  window.__audit = async function (urls, width, opts) {
    opts = opts || {};
    const host = getHost();
    const frame = document.getElementById('__resp_audit_frame');
    frame.style.width = width + 'px';
    frame.style.height = (opts.height || 844) + 'px';
    frame.style.marginLeft = '0';

    const out = [];
    for (const u of urls) {
      const done = new Promise((res) => {
        frame.addEventListener('load', res, { once: true });
      });
      frame.src = u;
      await done;
      // Let Inertia hydrate + animations run.
      await settle(frame.contentWindow, opts.settle || 3500);
      if (opts.extraWait) await new Promise((r) => setTimeout(r, opts.extraWait));
      try {
        out.push(measure(frame.contentWindow, width, opts));
      } catch (e) {
        out.push({ url: u, error: String(e && e.message) });
      }
    }
    return out;
  };

  /* Returns the full chain of overflowing elements (outermost -> innermost)
   * so a wide page can be traced to the leaf that is actually too wide. */
  window.__deep = function (url, width, opts) {
    opts = opts || {};
    return new Promise((resolve) => {
      const host = getHost();
      const frame = document.getElementById('__resp_audit_frame');
      frame.style.width = width + 'px';
      frame.style.height = (opts.height || 844) + 'px';
      frame.addEventListener(
        'load',
        async () => {
          const win = frame.contentWindow;
          await settle(win, opts.settle || 3500);
          const doc = win.document;
          const vw = doc.documentElement.clientWidth;
          const chain = [];
          for (const el of doc.querySelectorAll('body *')) {
            const cs = win.getComputedStyle(el);
            if (cs.display === 'none') continue;
            const r = el.getBoundingClientRect();
            if (r.width === 0) continue;
            if (r.right > vw + 1 && !containedByScroller(el, doc.body)) {
              chain.push({
                el: label(el),
                w: Math.round(r.width),
                sw: el.scrollWidth,
                right: Math.round(r.right),
                minW: cs.minWidth,
                ws: cs.whiteSpace,
                ov: cs.overflowX,
                depth: (function () { let d = 0, p = el; while ((p = p.parentElement)) d++; return d; })(),
              });
            }
          }
          chain.sort((a, b) => a.depth - b.depth);
          resolve({ vw, docScrollW: doc.documentElement.scrollWidth, chain });
        },
        { once: true }
      );
      frame.src = url;
    });
  };

  /* Greedy top-down isolation: hide a subtree, re-measure the document width.
   * Recurses into whichever child still fixes the overflow, so the report ends
   * on the smallest element that is genuinely too wide. */
  window.__bisect = function (url, width, opts) {
    opts = opts || {};
    return new Promise((resolve) => {
      const host = getHost();
      const frame = document.getElementById('__resp_audit_frame');
      frame.style.width = width + 'px';
      frame.style.height = (opts.height || 844) + 'px';
      frame.addEventListener(
        'load',
        async () => {
          const win = frame.contentWindow;
          const doc = win.document;
          await settle(win, opts.settle || 3500);

          const vw = doc.documentElement.clientWidth;
          const base = doc.documentElement.scrollWidth;
          const result = { vw, base, path: [], leaf: null };

          const scrollW = () => Math.max(doc.documentElement.scrollWidth, doc.body.scrollWidth);

          if (scrollW() <= vw + 1) return resolve(result);

          // Candidate subtrees: everything in <main> / <body>, shallowest first.
          const findCulprit = (root) => {
            const kids = Array.from(root.children);
            for (const k of kids) {
              const prev = k.style.display;
              k.style.display = 'none';
              const fixed = scrollW() <= vw + 1;
              k.style.display = prev;
              if (fixed) {
                const cs = win.getComputedStyle(k);
                result.path.push({ el: label(k), w: Math.round(k.getBoundingClientRect().width), ws: cs.whiteSpace });
                if (k.children.length) return findCulprit(k);
                result.leaf = {
                  el: label(k),
                  w: Math.round(k.getBoundingClientRect().width),
                  text: textOf(k),
                  cls: clsOf(k),
                  tag: k.tagName.toLowerCase(),
                };
                return;
              }
            }
            // Nothing at this level isolates it; record self and stop.
            const cs = win.getComputedStyle(root);
            result.leaf = {
              el: label(root),
              w: Math.round(root.getBoundingClientRect().width),
              ws: cs.whiteSpace,
              display: cs.display,
              text: textOf(root),
            };
          };

          const scope = doc.querySelector('main') || doc.body;
          findCulprit(scope);
          resolve(result);
        },
        { once: true }
      );
      frame.src = url;
    });
  };

  window.__auditClose = function () {
    const h = document.getElementById(HOST_ID);
    if (h) h.remove();
  };
})();
