import { useEffect, useRef, useState } from 'react';

/**
 * Charts draw into a fixed-width viewBox and let the SVG scale down to fit.
 * That is fine for the geometry, but the type scales with it: an 8px axis
 * label in a 600-unit viewBox lands at about 4px once the chart is squeezed
 * into a phone's column, which is unreadable.
 *
 * Measuring the container and sizing the viewBox to the real pixel width keeps
 * one SVG unit equal to one CSS pixel, so labels stay the size they ask for at
 * any screen width.
 *
 * Returns [ref, width]; width falls back to `initial` until the first measure.
 */
export default function useChartWidth(initial = 600) {
    const ref = useRef(null);
    const [width, setWidth] = useState(initial);

    useEffect(() => {
        const el = ref.current;
        if (!el) return;

        const measure = () => {
            const w = el.getBoundingClientRect().width;
            // Guard against the transient 0 that a hidden/animating parent reports.
            if (w > 0) setWidth(w);
        };

        measure();

        if (typeof ResizeObserver === 'undefined') {
            window.addEventListener('resize', measure);
            return () => window.removeEventListener('resize', measure);
        }

        const ro = new ResizeObserver(measure);
        ro.observe(el);
        return () => ro.disconnect();
    }, []);

    return [ref, Math.round(width)];
}