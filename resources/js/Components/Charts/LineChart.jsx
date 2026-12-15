import { useEffect, useState } from 'react';
import { motion } from 'framer-motion';
import useChartWidth from './useChartWidth';

export default function LineChart({ data, xKey = 'date', series, height = 200, className = '' }) {
  const [animated, setAnimated] = useState(false);
  const [wrapRef, chartWidth] = useChartWidth(600);
  useEffect(() => { setAnimated(true); }, []);

  if (!data || data.length === 0) {
    return (
      <div ref={wrapRef} className="flex items-center justify-center" style={{ height }}>
        <p className="text-xs text-neutral-400">No data available</p>
      </div>
    );
  }

  const padding = { top: 16, right: 12, bottom: 24, left: 34 };
  const chartHeight = height;
  const plotWidth = chartWidth - padding.left - padding.right;
  const plotHeight = chartHeight - padding.top - padding.bottom;

  const allValues = data.flatMap((d) => series.map((s) => d[s.key]));
  const maxVal = Math.max(...allValues, 1);
  const minVal = Math.min(...allValues, 0);
  const range = maxVal - minVal || 1;

  const xScale = (i) => padding.left + (i / Math.max(data.length - 1, 1)) * plotWidth;
  const yScale = (v) => padding.top + plotHeight - ((v - minVal) / range) * plotHeight;

  const colors = ['#E30613', '#3B82F6', '#16A34A', '#FFD54F'];

  return (
    <div ref={wrapRef} className={className}>
      <svg
        viewBox={`0 0 ${chartWidth} ${chartHeight}`}
        width={chartWidth}
        height={chartHeight}
        className="block max-w-full overflow-visible"
      >
        {[0, 0.5, 1].map((ratio) => {
          const y = padding.top + plotHeight * (1 - ratio);
          return (
            <g key={ratio}>
              <line x1={padding.left} y1={y} x2={chartWidth - padding.right} y2={y}
                stroke="currentColor" strokeOpacity={0.06} strokeWidth={1} />
              <text x={padding.left - 6} y={y + 3} textAnchor="end"
                className="text-[10px] fill-neutral-400 dark:fill-dark-text-secondary/60" opacity={0.7}>
                {Math.round(minVal + range * ratio)}
              </text>
            </g>
          );
        })}

        {series.map((s, si) => {
          const points = data.map((d, i) => `${xScale(i)},${yScale(d[s.key])}`).join(' ');
          return (
            <g key={s.key}>
              <motion.path
                d={`M${points}`}
                fill="none"
                stroke={colors[si % colors.length]}
                strokeWidth={2}
                strokeLinecap="round"
                strokeLinejoin="round"
                initial={{ pathLength: 0 }}
                animate={{ pathLength: animated ? 1 : 0 }}
                transition={{ duration: 0.8, delay: si * 0.1, ease: [0.25, 1, 0.5, 1] }}
              />
              {animated && data.map((d, i) => (
                <motion.circle key={i} cx={xScale(i)} cy={yScale(d[s.key])} r={2.5}
                  fill={colors[si % colors.length]} stroke="white" strokeWidth={1.5}
                  initial={{ scale: 0 }} animate={{ scale: 1 }}
                  transition={{ delay: 0.8 + i * 0.02, type: 'spring', stiffness: 200 }}
                />
              ))}
            </g>
          );
        })}

        {data.map((d, i) => {
          const skip = data.length > 12 ? Math.ceil(data.length / 6) : 1;
          if (i % skip !== 0 && i !== data.length - 1) return null;
          return (
            <text key={i} x={xScale(i)} y={chartHeight - 6} textAnchor="middle"
              className="text-[10px] fill-neutral-400 dark:fill-dark-text-secondary/60">{d[xKey]}
            </text>
          );
        })}
      </svg>

      {/* The legend was drawn inside the SVG at a fixed offset from the right
          edge, which ran off the end once the chart got narrow. As HTML it
          reflows instead, and its type is never scaled by the viewBox. */}
      {series.length > 1 && (
        <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1">
          {series.map((s, si) => (
            <span key={s.key} className="inline-flex items-center gap-1.5 text-[11px] text-neutral-500 dark:text-dark-text-secondary">
              <span className="h-2 w-2 flex-shrink-0 rounded-full" style={{ background: colors[si % colors.length] }} />
              {s.label || s.key}
            </span>
          ))}
        </div>
      )}
    </div>
  );
}