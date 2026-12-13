import { useMemo, useState } from 'react';
import { ChartNoAxesCombined, PieChart, type LucideIcon } from 'lucide-react';

type InventoryRecord = {
    category: string;
    unit: string;
    on_hand_qty: number;
    received_at: string | null;
};

type MonthPoint = {
    key: string;
    label: string;
    title: string;
    fertilizer: number;
    general: number;
};

const chartWidth = 720;
const chartHeight = 260;
const chartPadding = { top: 16, right: 16, bottom: 34, left: 56 };

function isFertilizer(category: string): boolean {
    return category.toLocaleLowerCase().includes('fertil');
}

function parseDate(value: string): Date {
    if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        const [year, month, day] = value.split('-').map(Number);

        return new Date(year, month - 1, day);
    }

    return new Date(value.replace(' ', 'T'));
}

function monthKey(date: Date): string {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
}

function formatQuantity(quantity: number): string {
    return quantity.toLocaleString(undefined, { maximumFractionDigits: 2 });
}

function buildTrend(records: InventoryRecord[], unit: string): MonthPoint[] {
    const now = new Date();
    const firstMonth = new Date(now.getFullYear(), now.getMonth() - 11, 1);
    const points = Array.from({ length: 12 }, (_, index) => {
        const date = new Date(firstMonth.getFullYear(), firstMonth.getMonth() + index, 1);

        return {
            key: monthKey(date),
            label: date.toLocaleDateString(undefined, { month: 'short' }),
            title: date.toLocaleDateString(undefined, { month: 'long', year: 'numeric' }),
            fertilizer: 0,
            general: 0,
        };
    });
    const pointByMonth = new Map(points.map((point) => [point.key, point]));

    for (const record of records) {
        if (record.unit !== unit || !record.received_at) {
            continue;
        }

        const receivedAt = parseDate(record.received_at);
        const point = pointByMonth.get(monthKey(receivedAt));

        if (!point || receivedAt > now) {
            continue;
        }

        if (isFertilizer(record.category)) {
            point.fertilizer += Number(record.on_hand_qty);
        } else {
            point.general += Number(record.on_hand_qty);
        }
    }

    return points;
}

function linePath(values: number[], maximum: number): string {
    const plotWidth = chartWidth - chartPadding.left - chartPadding.right;
    const plotHeight = chartHeight - chartPadding.top - chartPadding.bottom;

    return values.map((value, index) => {
        const x = chartPadding.left + (index / Math.max(values.length - 1, 1)) * plotWidth;
        const y = chartPadding.top + (1 - value / maximum) * plotHeight;

        return `${index === 0 ? 'M' : 'L'} ${x} ${y}`;
    }).join(' ');
}

function Panel({
    title,
    icon: Icon,
    children,
}: {
    title: string;
    icon: LucideIcon;
    children: React.ReactNode;
}) {
    return (
        <section className="rounded-lg border border-[#eaecf0] bg-white shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
            <div className="flex items-center gap-2 border-b border-[#eaecf0] px-5 py-4">
                <span className="flex size-8 items-center justify-center rounded-md bg-[#eff4ff] text-[#175cd3]">
                    <Icon className="size-4" />
                </span>
                <h2 className="text-sm font-semibold text-[#101828]">{title}</h2>
            </div>
            <div className="p-5">{children}</div>
        </section>
    );
}

export default function InventoryAnalyticsCharts({
    records,
    trendRecords,
    periodLabel,
    selectedDepotName,
}: {
    records: InventoryRecord[];
    trendRecords: InventoryRecord[];
    periodLabel: string;
    selectedDepotName: string;
}) {
    const availableUnits = useMemo(
        () => Array.from(new Set(trendRecords.map((record) => record.unit || 'units'))).sort(),
        [trendRecords],
    );
    const [selectedUnit, setSelectedUnit] = useState('');
    const unit = availableUnits.includes(selectedUnit) ? selectedUnit : availableUnits[0] ?? '';
    const trend = useMemo(() => buildTrend(trendRecords, unit), [trendRecords, unit]);
    const fertilizerQuantity = records
        .filter((record) => (record.unit || 'units') === unit && isFertilizer(record.category))
        .reduce((total, record) => total + Number(record.on_hand_qty), 0);
    const generalQuantity = records
        .filter((record) => (record.unit || 'units') === unit && !isFertilizer(record.category))
        .reduce((total, record) => total + Number(record.on_hand_qty), 0);
    const totalQuantity = fertilizerQuantity + generalQuantity;
    const maximum = Math.max(1, ...trend.flatMap((point) => [point.fertilizer, point.general]));
    const fertilizerShare = totalQuantity > 0 ? (fertilizerQuantity / totalQuantity) * 100 : 0;
    const pieBackground = totalQuantity > 0
        ? `conic-gradient(#067647 0% ${fertilizerShare}%, #175cd3 ${fertilizerShare}% 100%)`
        : '#eaecf0';
    const plotHeight = chartHeight - chartPadding.top - chartPadding.bottom;
    const plotWidth = chartWidth - chartPadding.left - chartPadding.right;
    const fertilizerPath = linePath(trend.map((point) => point.fertilizer), maximum);
    const generalPath = linePath(trend.map((point) => point.general), maximum);

    return (
        <section className="mt-4 grid gap-4 xl:grid-cols-[minmax(0,1.7fr)_minmax(280px,0.8fr)]" aria-label="Inventory charts">
            <Panel title={`Current stock by receipt month${selectedDepotName ? ` · ${selectedDepotName}` : ''}`} icon={ChartNoAxesCombined}>
                <div className="mb-3 flex flex-wrap items-start justify-between gap-3">
                    <p className="max-w-xl text-xs leading-5 text-[#667085]">
                        Current balances grouped by batch received date over the last 12 months. This is a receipt-cohort view, not a historical balance snapshot.
                    </p>
                    <label className="grid gap-1 text-xs font-medium text-[#475467]">
                        Unit basis
                        <select
                            aria-label="Chart unit basis"
                            value={unit}
                            onChange={(event) => setSelectedUnit(event.target.value)}
                            disabled={availableUnits.length === 0}
                            className="h-9 min-w-24 rounded-md border border-[#d0d5dd] bg-white px-2 text-sm disabled:text-[#98a2b3]"
                        >
                            {availableUnits.length === 0 ? <option value="">No units</option> : availableUnits.map((availableUnit) => (
                                <option key={availableUnit} value={availableUnit}>{availableUnit}</option>
                            ))}
                        </select>
                    </label>
                </div>
                {availableUnits.length === 0 ? (
                    <div className="flex h-56 items-center justify-center rounded-md border border-dashed border-[#d0d5dd] text-sm text-[#667085]">
                        Receive stock to populate the trend.
                    </div>
                ) : (
                    <>
                        <div className="overflow-x-auto">
                            <svg
                                className="h-60 min-w-[600px] w-full"
                                viewBox={`0 0 ${chartWidth} ${chartHeight}`}
                                role="img"
                                aria-label={`Line chart of current fertilizer and general stock by receipt month in ${unit}`}
                            >
                                {[0, 0.25, 0.5, 0.75, 1].map((fraction) => {
                                    const y = chartPadding.top + fraction * plotHeight;
                                    const value = maximum * (1 - fraction);

                                    return (
                                        <g key={fraction}>
                                            <line x1={chartPadding.left} x2={chartWidth - chartPadding.right} y1={y} y2={y} stroke="#eaecf0" strokeDasharray="3 4" />
                                            <text x={chartPadding.left - 8} y={y + 4} textAnchor="end" fill="#667085" fontSize="10">
                                                {formatQuantity(value)}
                                            </text>
                                        </g>
                                    );
                                })}
                                <path d={fertilizerPath} fill="none" stroke="#067647" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round" />
                                <path d={generalPath} fill="none" stroke="#175cd3" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round" />
                                {trend.map((point, index) => {
                                    const x = chartPadding.left + (index / Math.max(trend.length - 1, 1)) * plotWidth;
                                    const fertilizerY = chartPadding.top + (1 - point.fertilizer / maximum) * plotHeight;
                                    const generalY = chartPadding.top + (1 - point.general / maximum) * plotHeight;

                                    return (
                                        <g key={point.key}>
                                            <circle cx={x} cy={fertilizerY} r="3.5" fill="#067647">
                                                <title>{point.title}: {formatQuantity(point.fertilizer)} {unit} fertilizer</title>
                                            </circle>
                                            <circle cx={x} cy={generalY} r="3.5" fill="#175cd3">
                                                <title>{point.title}: {formatQuantity(point.general)} {unit} general stock</title>
                                            </circle>
                                            {index % 2 === 0 && (
                                                <text x={x} y={chartHeight - 8} textAnchor="middle" fill="#667085" fontSize="10">
                                                    {point.label}
                                                </text>
                                            )}
                                        </g>
                                    );
                                })}
                            </svg>
                        </div>
                        <div className="mt-3 flex flex-wrap gap-4 text-xs text-[#475467]">
                            <span className="flex items-center gap-2"><span className="size-2.5 rounded-full bg-[#067647]" />Fertilizer · {unit}</span>
                            <span className="flex items-center gap-2"><span className="size-2.5 rounded-full bg-[#175cd3]" />General stock · {unit}</span>
                            <span className="text-[#98a2b3]">Batches without a receipt date are not plotted.</span>
                        </div>
                    </>
                )}
            </Panel>
            <Panel title="Fertilizer vs general stock" icon={PieChart}>
                <p className="text-xs leading-5 text-[#667085]">
                    Composition for {periodLabel.toLocaleLowerCase()}, using one unit basis at a time.
                </p>
                <div className="mt-5 flex flex-col items-center gap-5 sm:flex-row xl:flex-col 2xl:flex-row">
                    <div
                        className="flex size-40 shrink-0 items-center justify-center rounded-full"
                        style={{ background: pieBackground }}
                        role="img"
                        aria-label={`Donut chart showing fertilizer ${formatQuantity(fertilizerQuantity)} ${unit} and general stock ${formatQuantity(generalQuantity)} ${unit}`}
                    >
                        <div className="flex size-24 flex-col items-center justify-center rounded-full bg-white text-center">
                            <span className="text-lg font-semibold text-[#101828]">{formatQuantity(totalQuantity)}</span>
                            <span className="text-xs text-[#667085]">{unit || 'units'}</span>
                        </div>
                    </div>
                    <div className="grid w-full gap-3">
                        <div className="flex items-center justify-between gap-3">
                            <span className="flex items-center gap-2 text-xs text-[#475467]"><span className="size-2.5 rounded-full bg-[#067647]" />Fertilizer</span>
                            <span className="text-right text-xs font-semibold text-[#101828]">{formatQuantity(fertilizerQuantity)} {unit}</span>
                        </div>
                        <div className="flex items-center justify-between gap-3">
                            <span className="flex items-center gap-2 text-xs text-[#475467]"><span className="size-2.5 rounded-full bg-[#175cd3]" />General stock</span>
                            <span className="text-right text-xs font-semibold text-[#101828]">{formatQuantity(generalQuantity)} {unit}</span>
                        </div>
                        {totalQuantity === 0 && <p className="text-xs text-[#98a2b3]">No balances in this period for the selected unit basis.</p>}
                    </div>
                </div>
            </Panel>
        </section>
    );
}
