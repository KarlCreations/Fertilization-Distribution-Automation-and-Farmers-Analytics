import { ChartNoAxesCombined } from 'lucide-react';
import { useId, useState } from 'react';

export type ChartDatum = { label: string; values: number[] };
export type ChartSeries = { label: string; color?: string };

type DashboardChartProps = {
    title: string;
    description?: string;
    type?: 'bar' | 'line' | 'donut';
    data: ChartDatum[];
    series: ChartSeries[];
    unit?: string;
    emptyMessage?: string;
    className?: string;
};

const palette = ['#2563eb', '#0d9488', '#d97706', '#7c3aed', '#e11d48', '#0891b2'];
const numberFormat = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
const axisFormat = new Intl.NumberFormat('en-US', { notation: 'compact', maximumFractionDigits: 1 });

export default function DashboardChart({
    title,
    description,
    type = 'bar',
    data,
    series,
    unit,
    emptyMessage = 'No records available for this chart yet.',
    className = '',
}: DashboardChartProps) {
    const id = useId();
    const [active, setActive] = useState<{ row: number; series: number } | null>(null);
    const rows = data.filter((row) => series.length > 0 && series.every((_, index) => Number.isFinite(row.values[index])));
    const values = rows.flatMap((row) => row.values.slice(0, series.length));
    const total = rows.reduce((sum, row) => sum + row.values[0], 0);
    const hasAnyNonZeroValue = values.some((value) => value !== 0);
    const isEmpty = rows.length === 0 || !hasAnyNonZeroValue || (type === 'donut' && (total <= 0 || rows.some((row) => row.values[0] < 0)));
    const format = (value: number) => `${numberFormat.format(value)}${unit ? ` ${unit}` : ''}`;
    const color = (index: number) => series[index]?.color ?? palette[index % palette.length];
    const activeRow = active ? rows[active.row] : undefined;
    const activeValue = activeRow && active ? activeRow.values[active.series] : undefined;
    const width = Math.max(560, rows.length * (type === 'line' ? 30 : Math.max(64, series.length * 24)));
    const left = 64;
    const right = width - 20;
    const top = 20;
    const bottom = 220;
    const minimum = Math.min(0, ...values);
    const maximum = Math.max(0, ...values);
    const range = maximum - minimum || 1;
    const y = (value: number) => bottom - ((value - minimum) / range) * (bottom - top);
    const slot = (right - left) / Math.max(rows.length, 1);
    const x = (index: number) => left + slot * (index + 0.5);
    const barWidth = Math.min(32, (slot * 0.72) / Math.max(series.length, 1));
    const labelStep = Math.max(1, Math.ceil(rows.length / 10));
    const circumference = 2 * Math.PI * 76;
    let donutOffset = 0;

    const pointProps = (row: number, seriesIndex: number) => ({
        tabIndex: 0,
        'aria-label': `${rows[row].label}, ${series[seriesIndex].label}: ${format(rows[row].values[seriesIndex])}`,
        onMouseEnter: () => setActive({ row, series: seriesIndex }),
        onMouseLeave: () => setActive(null),
        onFocus: () => setActive({ row, series: seriesIndex }),
        onBlur: () => setActive(null),
        onClick: () => setActive({ row, series: seriesIndex }),
        className: 'outline-none focus:stroke-slate-900 focus:stroke-2 dark:focus:stroke-white',
    });

    return (
        <section
            aria-labelledby={`${id}-title`}
            className={`min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900 ${className}`}
        >
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <h2 id={`${id}-title`} className="text-sm font-semibold text-slate-900 dark:text-white">
                        {title}
                    </h2>
                    {description && <p className="mt-1 text-xs leading-5 text-slate-500 dark:text-gray-400">{description}</p>}
                </div>
                {unit && (
                    <span className="shrink-0 rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                        {unit}
                    </span>
                )}
            </div>
            {isEmpty ? (
                <div className="mt-5 flex min-h-56 flex-col items-center justify-center gap-3 rounded-lg bg-slate-50 p-5 text-center text-sm text-slate-500 dark:bg-gray-800/50 dark:text-gray-400">
                    <ChartNoAxesCombined className="size-7" aria-hidden="true" />
                    <p>{emptyMessage}</p>
                </div>
            ) : (
                <>
                    {type === 'donut' ? (
                        <div className="mt-5 flex flex-col items-center gap-4 sm:flex-row sm:justify-center">
                            <svg viewBox="0 0 220 220" className="size-56 shrink-0" role="img" aria-label={title}>
                                <circle cx="110" cy="110" r="76" fill="none" strokeWidth="25" className="stroke-slate-100 dark:stroke-gray-800" />
                                {rows.map((row, index) => {
                                    const length = (row.values[0] / total) * circumference;
                                    const offset = donutOffset;
                                    donutOffset += length;

                                    return (
                                        row.values[0] > 0 && (
                                            <circle
                                                key={`${row.label}-${index}`}
                                                cx="110"
                                                cy="110"
                                                r="76"
                                                fill="none"
                                                stroke={palette[index % palette.length]}
                                                strokeWidth={active?.row === index ? 30 : 25}
                                                strokeDasharray={`${length} ${circumference - length}`}
                                                strokeDashoffset={-offset}
                                                transform="rotate(-90 110 110)"
                                                {...pointProps(index, 0)}
                                            >
                                                <title>
                                                    {row.label}: {format(row.values[0])} ({((row.values[0] / total) * 100).toFixed(1)}%)
                                                </title>
                                            </circle>
                                        )
                                    );
                                })}
                                <text x="110" y="107" textAnchor="middle" className="fill-slate-900 text-xl font-semibold dark:fill-white">
                                    {axisFormat.format(total)}
                                </text>
                                <text x="110" y="129" textAnchor="middle" className="fill-slate-500 text-xs dark:fill-gray-400">
                                    Total{unit ? ` (${unit})` : ''}
                                </text>
                            </svg>
                            <ul className="grid w-full min-w-0 gap-2 text-xs sm:w-auto">
                                {rows.map((row, index) => (
                                    <li key={`${row.label}-${index}`} className="flex items-start gap-2 text-slate-600 dark:text-gray-300">
                                        <span
                                            className="mt-0.5 size-2.5 shrink-0 rounded-full"
                                            style={{ backgroundColor: palette[index % palette.length] }}
                                        />
                                        <span className="min-w-0 break-words">
                                            {row.label}: <strong>{format(row.values[0])}</strong> ({((row.values[0] / total) * 100).toFixed(1)}%)
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ) : (
                        <>
                            <ul className="mt-4 flex flex-wrap gap-4 text-xs text-slate-600 dark:text-gray-300" aria-label="Chart legend">
                                {series.map((item, index) => (
                                    <li key={item.label} className="flex items-center gap-2">
                                        <span className="size-2.5 rounded-full" style={{ backgroundColor: color(index) }} />
                                        {item.label}
                                    </li>
                                ))}
                            </ul>
                            <div
                                className="mt-3 overflow-x-auto"
                                tabIndex={0}
                                role="region"
                                aria-label={`${title}, scroll horizontally to see all categories`}
                            >
                                <svg viewBox={`0 0 ${width} 285`} style={{ minWidth: width }} className="block w-full" role="img" aria-label={title}>
                                    {[0, 1, 2, 3, 4].map((step) => {
                                        const value = minimum + (range * step) / 4;
                                        return (
                                            <g key={step}>
                                                <line
                                                    x1={left}
                                                    x2={right}
                                                    y1={y(value)}
                                                    y2={y(value)}
                                                    className="stroke-slate-100 dark:stroke-gray-800"
                                                />
                                                <text
                                                    x={left - 8}
                                                    y={y(value) + 4}
                                                    textAnchor="end"
                                                    className="fill-slate-500 text-[11px] dark:fill-gray-400"
                                                >
                                                    {axisFormat.format(value)}
                                                </text>
                                            </g>
                                        );
                                    })}
                                    <line x1={left} x2={right} y1={y(0)} y2={y(0)} className="stroke-slate-300 dark:stroke-gray-600" />
                                    {series.map((item, seriesIndex) => (
                                        <g key={item.label}>
                                            {type === 'line' && (
                                                <polyline
                                                    fill="none"
                                                    stroke={color(seriesIndex)}
                                                    strokeWidth="2.5"
                                                    points={rows.map((row, index) => `${x(index)},${y(row.values[seriesIndex])}`).join(' ')}
                                                />
                                            )}
                                            {rows.map((row, index) => {
                                                const value = row.values[seriesIndex];
                                                const tooltip = (
                                                    <title>
                                                        {row.label}, {item.label}: {format(value)}
                                                    </title>
                                                );
                                                return type === 'line' ? (
                                                    <circle
                                                        key={`${row.label}-${index}`}
                                                        cx={x(index)}
                                                        cy={y(value)}
                                                        r={active?.row === index && active.series === seriesIndex ? 6 : 4}
                                                        fill={color(seriesIndex)}
                                                        {...pointProps(index, seriesIndex)}
                                                    >
                                                        {tooltip}
                                                    </circle>
                                                ) : (
                                                    <rect
                                                        key={`${row.label}-${index}`}
                                                        x={x(index) - (series.length * barWidth) / 2 + seriesIndex * barWidth}
                                                        y={Math.min(y(value), y(0))}
                                                        width={barWidth - 2}
                                                        height={Math.abs(y(value) - y(0))}
                                                        rx="2"
                                                        fill={color(seriesIndex)}
                                                        opacity={active && (active.row !== index || active.series !== seriesIndex) ? 0.5 : 1}
                                                        {...pointProps(index, seriesIndex)}
                                                    >
                                                        {tooltip}
                                                    </rect>
                                                );
                                            })}
                                        </g>
                                    ))}
                                    {rows.map(
                                        (row, index) =>
                                            (index % labelStep === 0 || index === rows.length - 1) && (
                                                <text
                                                    key={`${row.label}-${index}`}
                                                    x={x(index)}
                                                    y={bottom + 20}
                                                    textAnchor="end"
                                                    transform={`rotate(-25 ${x(index)} ${bottom + 20})`}
                                                    className="fill-slate-500 text-[11px] dark:fill-gray-400"
                                                >
                                                    <title>{row.label}</title>
                                                    {row.label.length > 19 ? `${row.label.slice(0, 17)}…` : row.label}
                                                </text>
                                            ),
                                    )}
                                </svg>
                            </div>
                        </>
                    )}
                    <p className="mt-2 min-h-8 text-xs leading-4 text-slate-600 dark:text-gray-300">
                        {activeRow && activeValue !== undefined && active
                            ? `${activeRow.label} · ${series[active.series].label}: ${format(activeValue)}`
                            : 'Hover, tap, or focus a chart mark to inspect its value.'}
                    </p>
                    <details className="mt-2 text-xs text-slate-600 dark:text-gray-300">
                        <summary className="w-fit cursor-pointer rounded font-medium focus-visible:outline-2 focus-visible:outline-blue-600">
                            View chart data
                        </summary>
                        <div className="mt-3 max-h-60 overflow-auto">
                            <table className="w-full text-left">
                                <caption className="sr-only">
                                    {title}
                                    {unit ? ` (${unit})` : ''}
                                </caption>
                                <thead>
                                    <tr>
                                        <th scope="col" className="p-2">
                                            Category
                                        </th>
                                        {series.map((item) => (
                                            <th key={item.label} scope="col" className="p-2 text-right">
                                                {item.label}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {rows.map((row, index) => (
                                        <tr key={`${row.label}-${index}`} className="border-t border-slate-100 dark:border-gray-800">
                                            <th scope="row" className="p-2 font-normal">
                                                {row.label}
                                            </th>
                                            {series.map((item, seriesIndex) => (
                                                <td key={item.label} className="p-2 text-right tabular-nums">
                                                    {format(row.values[seriesIndex])}
                                                </td>
                                            ))}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </details>
                </>
            )}
        </section>
    );
}
