import { Head, usePage } from '@inertiajs/react';
import { Head, usePage, usePoll } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import {
    Boxes,
    Building2,
    ClipboardList,
    Download,
    FileCheck2,
    Gauge,
    Leaf,
    MapPin,
    Menu,
    LayoutDashboard,
    Leaf,
    MapPin,
    Plus,
    Radio,
    ReceiptText,
    Search,
    ShieldCheck,
    SlidersHorizontal,
    Truck,
    WalletCards,
    Warehouse,
    LogOut,
} from 'lucide-react';

import WorkspaceNotifications from '@/components/workspace-notifications';
import WorkspaceHelpButton from '@/components/workspace-help-button';
import WorkspaceSidebar, { WorkspaceMobileNavigation } from '@/components/workspace-sidebar';
import WorkspaceHeader from '@/components/workspace-header';
import ListPagination from '@/components/list-pagination';
import CrudManager from '@/components/crud-manager';
import InventoryAnalyticsCharts from '@/components/inventory-analytics-charts';
import StockMovementDialog from '@/components/stock-movement-dialog';
import StockReceiptDialog from '@/components/stock-receipt-dialog';
import { type SharedData } from '@/types';

const metrics = [
    { key: 'stockOnHand', label: 'Stock on hand (MT)', icon: Boxes, tone: 'bg-[#eff8ff] text-[#175cd3]' },
    { key: 'incomingStock', label: 'Incoming stock (MT)', icon: Package, tone: 'bg-[#ecfdf3] text-[#067647]' },
    { key: 'outgoingStock', label: 'Outgoing stock (MT)', icon: Truck, tone: 'bg-[#fff6ed] text-[#c4320a]' },
    { key: 'reorderAlerts', label: 'Reorder alerts', icon: ShieldCheck, tone: 'bg-[#fff1f0] text-[#d92d20]' },
    { key: 'batchCount', label: 'Stock batches', icon: Truck, tone: 'bg-[#eff4ff] text-[#175cd3]' },
    { key: 'depotCount', label: 'Active depots', icon: RefreshCw, tone: 'bg-[#ecfdf3] text-[#067647]' },
];

function Panel({
    title,
    icon: Icon,
    children,
    className = '',
}: {
    title: string;
    icon: typeof Warehouse;
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <section className={`rounded-lg border border-[#eaecf0] bg-white shadow-[0_1px_2px_rgba(16,24,40,0.04)] ${className}`}>
            <div className="flex items-center gap-2 p-5 text-sm font-semibold text-[#101828]">
                <span className="flex size-8 items-center justify-center rounded-md bg-[#eff4ff] text-[#175cd3]">
                    <Icon className="size-4" />
                </span>
                {title}
            </div>
            {children}
        </section>
    );
}

function EmptyState({ title, description, className = '' }: { title: string; description: string; className?: string }) {
    return (
        <div
            className={`flex flex-col items-center justify-center rounded-md border border-dashed border-[#d0d5dd] bg-[#fbfcfe] px-5 text-center ${className}`}
        >
            <div className="size-2 rounded-full bg-[#b2ddff]" />
            <p className="mt-3 text-sm font-medium text-[#475467]">{title}</p>
            <p className="mt-1 max-w-xs text-xs leading-5 text-[#98a2b3]">{description}</p>
        </div>
    );
}

function ZoneBoundaryEditor({ zones }: { zones: ZoneBoundary[] }) {
    return <section className="mt-4 rounded-lg border border-[#eaecf0] bg-white p-5 shadow-sm">
        <h2 className="text-sm font-semibold text-[#101828]">Davao del Sur service zones</h2>
        <p className="mt-1 text-xs text-[#667085]">Each listed municipality and Digos City has its own administrative boundary. Farmer locations outside these boundaries are rejected.</p>
        <div className="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            {zones.map((zone) => <div key={zone.id} className="rounded-md border border-[#eaecf0] bg-[#f9fafb] px-3 py-2.5 text-xs font-medium text-[#344054]">{zone.name}</div>)}
        </div>
    </section>;
}

function Navigation() {
    return (
        <aside className="hidden min-h-[calc(100vh-4rem)] border-r border-[#eaecf0] bg-white p-3 lg:block">
            <p className="px-3 pt-3 pb-2 text-[10px] font-semibold tracking-[0.12em] text-[#98a2b3] uppercase">Workspace</p>
            <nav className="grid gap-1" aria-label="Primary navigation">
                <Link
                    href={route('dashboard')}
                    className="flex h-10 items-center gap-3 rounded-md px-3 text-sm font-medium text-[#475467] hover:bg-[#f9fafb]"
                >
                    <LayoutDashboard className="size-4" />
                    Overview
                </Link>
                <Link
                    href={route('farmer-registry')}
                    className="flex h-10 items-center gap-3 rounded-md px-3 text-sm font-medium text-[#475467] hover:bg-[#f9fafb]"
                >
                    <Sprout className="size-4" />
                    Farmer registry
                </Link>
                <Link
                    href={route('inventory-warehouses')}
                    className="flex h-10 items-center gap-3 rounded-md bg-[#eff4ff] px-3 text-sm font-medium text-[#175cd3]"
                >
                    <Package className="size-4" />
                    Inventory
                </Link>
                <Link
                    href={route('sales-commodities')}
                    className="flex h-10 items-center gap-3 rounded-md px-3 text-sm font-medium text-[#475467] hover:bg-[#f9fafb]"
                >
                    <Truck className="size-4" />
                    Trade hub
                </Link>
                <Link
                    href={route('finance-impact')}
                    className="flex h-10 items-center gap-3 rounded-md px-3 text-left text-sm font-medium text-[#475467] hover:bg-[#f9fafb]"
                >
                    <WalletCards className="size-4" />
                    Financials
                </Link>
                <Link
                    href={route('hr-workforce')}
                    className="flex h-10 items-center gap-3 rounded-md px-3 text-sm font-medium text-[#475467] hover:bg-[#f9fafb]"
                >
                    <UsersRound className="size-4" />
                    HR & workforce
                </Link>
                <Link
                    href={route('system-admin')}
                    className="flex h-10 items-center gap-3 rounded-md px-3 text-sm font-medium text-[#475467] hover:bg-[#f9fafb]"
                >
                    <Settings className="size-4" />
                    System administration
                </Link>
            </nav>
            <div className="mt-7 border-t border-[#eaecf0] pt-5">
                <Link
                    href={route('system-settings')}
                    className="flex h-10 w-full items-center gap-3 rounded-md px-3 text-sm font-medium text-[#475467] hover:bg-[#f9fafb]"
                >
                    <Settings className="size-4" />
                    System settings
                </Link>
                <Link
                    href={route('logout')}
                    method="post"
                    as="button"
                    className="flex h-10 w-full items-center gap-3 rounded-md px-3 text-sm font-medium text-[#475467] hover:bg-[#f9fafb]"
                >
                    <LogOut className="size-4" />
                    Sign out
                </Link>
            </div>
        </aside>
    );
}

type StockRecord = {
    id: number;
    depot_id: number;
    batch_id: number;
    commodity_id: number;
    sku: string;
    commodity_name: string;
    category: string;
    unit: string;
    depot_name: string;
    lot_no: string;
    supplier_name: string | null;
    received_at: string | null;
    expires_on: string | null;
    on_hand_qty: number;
    capacity_qty: number | null;
    reorder_point: number | null;
    runway_days: number | null;
    status: string | null;
};
type DepotUtilization = { id: number; name: string; capacity_mt: number | null; on_hand_quantity: number };
type ZoneBoundary = { id: number; name: string };
type InventoryEvent = {
    id: number;
    action: 'received' | 'outgoing_recorded' | 'transferred' | 'reconciled';
    target_id: string | null;
    payload: Record<string, unknown>;
    created_at: string;
    user_name: string;
};
type CommodityRecord = {
    id: number;
    sku: string;
    name: string;
    category: string;
    grade: string | null;
    unit: string;
    is_hazardous: boolean;
    is_active: boolean;
    approval_status: string;
};

function exportStockRecords(records: StockRecord[]) {
    const columns: { label: string; value: (record: StockRecord) => string | number }[] = [
        { label: 'SKU', value: (record) => record.sku },
        { label: 'Commodity', value: (record) => record.commodity_name },
        { label: 'Category', value: (record) => record.category },
        { label: 'Batch', value: (record) => record.lot_no },
        { label: 'Depot', value: (record) => record.depot_name },
        { label: 'Unit basis', value: (record) => record.unit },
        { label: 'On hand', value: (record) => record.on_hand_qty },
        { label: 'Capacity', value: (record) => record.capacity_qty ?? '' },
        { label: 'Reorder point', value: (record) => record.reorder_point ?? '' },
        { label: 'Runway (days)', value: (record) => record.runway_days ?? '' },
        { label: 'Received', value: (record) => record.received_at ?? '' },
        { label: 'Expires', value: (record) => record.expires_on ?? '' },
        { label: 'Status', value: (record) => record.status ?? 'available' },
    ];
    const csv = [
        columns.map(({ label }) => `"${label}"`).join(','),
        ...records.map((record) => columns
            .map(({ value }) => `"${String(value(record)).replaceAll('"', '""')}"`)
            .join(',')),
    ].join('\r\n');
    const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    const download = document.createElement('a');
    download.href = url;
    download.download = 'inventory-stock.csv';
    download.click();
    URL.revokeObjectURL(url);
}

function formatUnitTotals(records: StockRecord[]): string {
    const totals = new Map<string, number>();

    for (const record of records) {
        totals.set(record.unit || 'units', (totals.get(record.unit || 'units') ?? 0) + Number(record.on_hand_qty));
    }

    if (totals.size === 0) {
        return '0';
    }

    return Array.from(totals, ([unit, quantity]) => `${quantity.toLocaleString(undefined, { maximumFractionDigits: 2 })} ${unit}`).join(' · ');
}

function isFertilizer(record: StockRecord): boolean {
    return record.category.toLocaleLowerCase().includes('fertil');
}

function parsedDate(value: string): Date {
    if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        const [year, month, day] = value.split('-').map(Number);

        return new Date(year, month - 1, day);
    }

    return new Date(value.replace(' ', 'T'));
}

export default function InventoryWarehouses({
    inventoryMetrics,
    stockRecords,
    depots,
    zoneBoundaries,
    depotUtilization,
    recentInventoryEvents,
    latestReconciliation,
    commodities,
    batches,
    commodityRecords,
}: {
    inventoryMetrics: Record<string, number>;
    stockRecords: StockRecord[];
    depots: { id: number; name: string }[];
    zoneBoundaries: ZoneBoundary[];
    depotUtilization: DepotUtilization[];
    recentInventoryEvents: InventoryEvent[];
    latestReconciliation: { created_at: string; target_id: string | null; user_name: string | null } | null;
    commodities: { id: number; name: string; sku: string; category: string; unit: string }[];
    batches: { id: number; lot_no: string; commodity_id: number }[];
    commodities: { id: number; name: string; sku: string }[];
    batches: { id: number; lot_number: string; commodity_id: number }[];
    commodityRecords: CommodityRecord[];
}) {
    const { auth } = usePage<SharedData>().props;
    const isExecutiveReadOnly = auth.user.role === 'executive';
    const systemName = import.meta.env.VITE_APP_NAME || 'Your System Name';
    const stockColumns = ['Commodity & batch', 'Depot', 'Received / expiry', 'Capacity / reorder', 'On hand', 'Runway / status'];

    usePoll(30_000, {
        only: ['inventoryMetrics', 'stockRecords', 'depotUtilization', 'recentInventoryEvents', 'latestReconciliation'],
    });
    const [workflow, setWorkflow] = useState<'transfer' | 'reconcile' | null>(null);
    const [showReceiptDialog, setShowReceiptDialog] = useState(false);
    const [receiptPeriod, setReceiptPeriod] = useState<'all' | '30' | '90' | 'year'>('all');
    const [search, setSearch] = useState('');
    const [commodityFilter, setCommodityFilter] = useState('');
    const [depotFilter, setDepotFilter] = useState('');
    const [statusFilter, setStatusFilter] = useState('');
    const [showStatusFilter, setShowStatusFilter] = useState(false);
    const receiptCohortRecords = useMemo(() => {
        if (receiptPeriod === 'all') {
            return stockRecords;
        }

        const now = new Date();
        const startDate = receiptPeriod === 'year'
            ? new Date(now.getFullYear(), 0, 1)
            : new Date(now.getFullYear(), now.getMonth(), now.getDate() - Number(receiptPeriod));

        return stockRecords.filter((stock) => {
            if (!stock.received_at) {
                return false;
            }

            const receivedAt = parsedDate(stock.received_at);

            return receivedAt >= startDate && receivedAt <= now;
        });
    }, [receiptPeriod, stockRecords]);
    const [stockPage, setStockPage] = useState(1);
    const filteredStockRecords = useMemo(() => {
        const query = search.trim().toLocaleLowerCase();

        return receiptCohortRecords.filter((stock) => {
            const matchesSearch = !query || [
                stock.sku,
                stock.commodity_name,
                stock.depot_name,
                stock.lot_no,
                stock.category,
                stock.status ?? '',
            ].some((value) => value.toLocaleLowerCase().includes(query));

            return matchesSearch
                && (!commodityFilter || String(stock.commodity_id) === commodityFilter)
                && (!depotFilter || String(stock.depot_id) === depotFilter)
                && (!statusFilter || stock.status === statusFilter);
        });
    }, [commodityFilter, depotFilter, receiptCohortRecords, search, statusFilter]);
    const fertilizerRecords = receiptCohortRecords.filter(isFertilizer);
    const generalStockRecords = receiptCohortRecords.filter((stock) => !isFertilizer(stock));
    const reorderRecords = receiptCohortRecords.filter((stock) => stock.status === 'reorder_due' || stock.status === 'out_of_stock');
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const expiryHorizon = new Date(today);
    expiryHorizon.setDate(expiryHorizon.getDate() + 90);
    const expiredRecords = receiptCohortRecords.filter((stock) => stock.expires_on && parsedDate(stock.expires_on) < today);
    const expiringRecords = receiptCohortRecords.filter((stock) => {
        if (!stock.expires_on) {
            return false;
        }

        const expiresOn = parsedDate(stock.expires_on);

        return expiresOn >= today && expiresOn <= expiryHorizon;
    });
    const totalDepotCapacity = depotUtilization.reduce((total, depot) => total + (depot.capacity_mt ?? 0), 0);
    const totalDepotStock = depotUtilization.reduce((total, depot) => total + depot.on_hand_quantity, 0);
    const networkCapacityPercentage = totalDepotCapacity > 0 ? Math.min((totalDepotStock / totalDepotCapacity) * 100, 100) : null;
    const transferCount = inventoryMetrics.transferCount ?? 0;
    const reconciliationCount = inventoryMetrics.reconciliationCount ?? 0;
    const periodLabel = receiptPeriod === 'all'
        ? 'all receipt dates'
        : receiptPeriod === 'year'
            ? 'this year'
            : `the last ${receiptPeriod} days`;

    return (
        <>
            <Head title="Inventory & warehouses" />
            <div className="min-h-screen bg-[#f6f8fb] text-[#101828]">
                <WorkspaceHeader />
                <header className="hidden">
                    <WorkspaceMobileNavigation />
                    <div className="flex items-center gap-2">
                        <span className="flex size-8 items-center justify-center rounded-md bg-[#0b6b4f] text-white">
                            <Leaf className="size-4" />
                        </span>
                        <span className="font-semibold">{systemName}</span>
                    </div>
                    <label className="relative mx-auto hidden max-w-md flex-1 md:block">
                        <span className="sr-only">Search inventory</span>
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-[#98a2b3]" />
                        <input
                            className="h-9 w-full rounded-md border border-[#eaecf0] bg-[#f9fafb] pr-3 pl-9 text-sm outline-none placeholder:text-[#98a2b3] focus:border-[#175cd3] focus:ring-2 focus:ring-[#175cd3]/15"
                            placeholder="Search inventory, depot, or batch"
                        />
                    </label>
                    <div className="ml-auto flex items-center gap-2">
                        <WorkspaceNotifications />
                        <WorkspaceHelpButton />
                        <div className="flex size-8 items-center justify-center rounded-full bg-[#d1fadf] text-xs font-semibold text-[#067647]">
                            {auth.user.name.slice(0, 2).toUpperCase()}
                        </div>
                    </div>
                </header>
                <div className="lg:grid lg:grid-cols-[232px_minmax(0,1fr)]">
                    <WorkspaceSidebar />
                    <main className="min-w-0 p-4 sm:p-6 lg:p-8">
                        <div className="mb-7 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                            <div>
                                <div className="mb-2 flex gap-2 text-xs font-medium text-[#667085]">
                                    <span>Operations</span>
                                    <span>/</span>
                                    <span className="text-[#175cd3]">Inventory & warehouses</span>
                                </div>
                                <div className="flex flex-wrap items-center gap-3">
                                    <h1 className="text-2xl font-semibold tracking-normal sm:text-3xl">Inventory & warehouse control</h1>
                                    <span className="flex items-center gap-1.5 rounded-full bg-[#ecfdf3] px-2.5 py-1 text-xs font-medium text-[#067647]">
                                        <Radio className="size-3" />
                                        Live stock records
                                    </span>
                                </div>
                                <p className="mt-2 max-w-2xl text-sm leading-6 text-[#667085]">
                                    Receive and track batches, monitor expiry and reorder needs, and review stock transfers across depots.
                                </p>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    hidden={isExecutiveReadOnly}
                                    onClick={() => setWorkflow('transfer')}
                                    className="flex h-9 items-center gap-2 rounded-md border border-[#d0d5dd] bg-white px-3 text-sm font-medium text-[#344054]"
                                >
                                    <Building2 className="size-4" />
                                    Transfer depots
                                </button>
                                <button
                                    type="button"
                                    hidden={isExecutiveReadOnly}
                                    onClick={() => setWorkflow('reconcile')}
                                    className="flex h-9 items-center gap-2 rounded-md border border-[#d0d5dd] bg-white px-3 text-sm font-medium text-[#344054]"
                                >
                                    <ReceiptText className="size-4" />
                                    Reconcile
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setShowReceiptDialog(true)}
                                    hidden={isExecutiveReadOnly}
                                    onClick={() => document.getElementById('add-stock-crud')?.click()}
                                    className="flex h-9 items-center gap-2 rounded-md bg-[#175cd3] px-3 text-sm font-semibold text-white hover:bg-[#1849a9]"
                                >
                                    <Plus className="size-4" />
                                    Receive stock
                                </button>
                            </div>
                        </div>
                        <section className="mb-4 flex flex-col gap-3 rounded-lg border border-[#dbe7f3] bg-[#f8fbff] p-4 sm:flex-row sm:items-center sm:justify-between" aria-label="Inventory reporting period">
                            <div>
                                <p className="text-sm font-semibold text-[#101828]">Inventory reporting period</p>
                                <p className="mt-1 text-xs leading-5 text-[#667085]">
                                    Current on-hand balances for batches received in this period. Totals stay separated by commodity unit.
                                </p>
                            </div>
                            <label className="grid gap-1 text-xs font-medium text-[#475467]">
                                Period
                                <select
                                    value={receiptPeriod}
                                    onChange={(event) => setReceiptPeriod(event.target.value as 'all' | '30' | '90' | 'year')}
                                    className="h-9 min-w-48 rounded-md border border-[#d0d5dd] bg-white px-3 text-sm"
                                >
                                    <option value="all">All receipt dates</option>
                                    <option value="30">Last 30 days</option>
                                    <option value="90">Last 90 days</option>
                                    <option value="year">This year</option>
                                </select>
                            </label>
                        </section>
                        <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Inventory analytics">
                            <article className="rounded-lg border border-[#eaecf0] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
                                <div className="flex items-start justify-between gap-3">
                                    <p className="text-sm font-medium text-[#475467]">Fertilizer stock</p>
                                    <span className="flex size-9 items-center justify-center rounded-md bg-[#ecfdf3] text-[#067647]"><Leaf className="size-4" /></span>
                                </div>
                                <p className="mt-5 break-words text-xl font-semibold text-[#101828]">{formatUnitTotals(fertilizerRecords)}</p>
                                <p className="mt-2 text-xs text-[#98a2b3]">{fertilizerRecords.length} batch balance(s) in period</p>
                            </article>
                            <article className="rounded-lg border border-[#eaecf0] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
                                <div className="flex items-start justify-between gap-3">
                                    <p className="text-sm font-medium text-[#475467]">General stock</p>
                                    <span className="flex size-9 items-center justify-center rounded-md bg-[#eff8ff] text-[#175cd3]"><Boxes className="size-4" /></span>
                                </div>
                                <p className="mt-5 break-words text-xl font-semibold text-[#101828]">{formatUnitTotals(generalStockRecords)}</p>
                                <p className="mt-2 text-xs text-[#98a2b3]">{generalStockRecords.length} batch balance(s) in period</p>
                            </article>
                            <article className="rounded-lg border border-[#eaecf0] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
                                <div className="flex items-start justify-between gap-3">
                                    <p className="text-sm font-medium text-[#475467]">Reorder attention</p>
                                    <span className="flex size-9 items-center justify-center rounded-md bg-[#fff1f0] text-[#d92d20]"><ShieldCheck className="size-4" /></span>
                                </div>
                                <p className="mt-5 text-2xl font-semibold text-[#101828]">{reorderRecords.length.toLocaleString()}</p>
                                <p className="mt-2 text-xs text-[#98a2b3]">Reorder due or out of stock in period</p>
                            </article>
                            <article className="rounded-lg border border-[#eaecf0] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
                                <div className="flex items-start justify-between gap-3">
                                    <p className="text-sm font-medium text-[#475467]">Expiry watch</p>
                                    <span className="flex size-9 items-center justify-center rounded-md bg-[#fffaeb] text-[#b54708]"><Truck className="size-4" /></span>
                                </div>
                                <p className="mt-5 text-2xl font-semibold text-[#101828]">{expiringRecords.length.toLocaleString()}</p>
                                <p className="mt-2 text-xs text-[#98a2b3]">{expiredRecords.length} expired · {expiringRecords.length} due within 90 days</p>
                            </article>
                        </section>
                        <InventoryAnalyticsCharts
                            records={receiptCohortRecords}
                            trendRecords={stockRecords}
                            periodLabel={periodLabel}
                        />
                        <CrudManager
                            id="fertilizer-crud"
                            title="Commodity"
                            records={commodityRecords}
                            createUrl={route('commodities.store')}
                            updateUrl={(id) => route('commodities.update', { commodity: id })}
                            deleteUrl={(id) => route('commodities.destroy', { commodity: id })}
                            emptyMessage="No commodity master records yet."
                            fields={[
                                { name: 'sku', label: 'SKU', readOnly: true, readOnlyOnEdit: true, hideOnCreate: true },
                                { name: 'name', label: 'Fertilizer name', required: true },
                                { name: 'category', label: 'Commodity type', type: 'select', required: true, options: [{ label: 'Fertilizer', value: 'fertilizer' }, { label: 'Sugar product', value: 'sugar_product' }] },
                                { name: 'grade', label: 'Grade' },
                                { name: 'unit', label: 'Unit', required: true },
                                { name: 'is_hazardous', label: 'Hazardous', type: 'checkbox' },
                                { name: 'is_active', label: 'Approved / active', type: 'checkbox', readOnly: true },
                                { name: 'approval_status', label: 'Approval status', readOnly: true, hideOnCreate: true },
                            ]}
                        />
                        <CrudManager
                            id="stock-crud"
                            title="Stock level"
                            records={stockRecords}
                            createUrl={route('stock-levels.store')}
                            updateUrl={(id) => route('stock-levels.update', { stockLevel: id })}
                            deleteUrl={(id) => route('stock-levels.destroy', { stockLevel: id })}
                            canCreate={false}
                            fields={[
                                { name: 'depot_id', label: 'Depot', type: 'select', required: true, displayName: 'depot_name', options: depots.map((depot) => ({ label: depot.name, value: depot.id })) },
                                { name: 'commodity_id', label: 'Commodity', type: 'select', required: true, displayName: 'commodity_name', options: commodities.map((commodity) => ({ label: `${commodity.sku} · ${commodity.name} (${commodity.unit})`, value: commodity.id })) },
                                { name: 'batch_id', label: 'Stock batch', type: 'select', required: true, displayName: 'lot_no', options: batches.map((batch) => ({ label: batch.lot_no, value: batch.id })) },
                                { name: 'on_hand_qty', label: 'On-hand quantity', type: 'number', required: true },
                                { name: 'capacity_qty', label: 'Capacity', type: 'number' },
                                { name: 'reorder_point', label: 'Reorder point', type: 'number' },
                                { name: 'runway_days', label: 'Runway (days)', type: 'number' },
                            ]}
                        />
                        <div className="mt-4 grid gap-4 xl:grid-cols-[minmax(0,1fr)_300px]">
                            <div className="space-y-4">
                                <section className="rounded-lg border border-[#eaecf0] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
                                    <div className="flex flex-col gap-3 lg:flex-row lg:items-center">
                                        <div className="flex min-w-0 flex-1 gap-2">
                                            <select
                                                aria-label="Filter by commodity"
                                                value={commodityFilter}
                                                onChange={(event) => setCommodityFilter(event.target.value)}
                                                className="h-9 max-w-44 rounded-md border border-[#d0d5dd] bg-white px-3 text-xs font-medium text-[#344054]"
                                            >
                                                <option value="">All commodities</option>
                                                {commodities.map((commodity) => <option key={commodity.id} value={commodity.id}>{commodity.name}</option>)}
                                            </select>
                                            <label className="relative min-w-0 flex-1">
                                                <span className="sr-only">Search stock roster</span>
                                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-[#98a2b3]" />
                                                <input
                                                    value={search}
                                                    onChange={(event) => setSearch(event.target.value)}
                                                    className="h-9 w-full rounded-md border border-[#d0d5dd] bg-white pr-3 pl-9 text-sm placeholder:text-[#98a2b3]"
                                                    placeholder="Search stock roster"
                                                />
                                            </label>
                                        </div>
                                        <div className="flex gap-2">
                                            <select
                                                aria-label="Filter by depot"
                                                value={depotFilter}
                                                onChange={(event) => setDepotFilter(event.target.value)}
                                                className="h-9 max-w-44 rounded-md border border-[#d0d5dd] bg-white px-3 text-xs font-medium text-[#344054]"
                                            >
                                                <option value="">All depots</option>
                                                {depots.map((depot) => <option key={depot.id} value={depot.id}>{depot.name}</option>)}
                                            </select>
                                            <button
                                                type="button"
                                                aria-label="Inventory filters"
                                                aria-expanded={showStatusFilter}
                                                onClick={() => setShowStatusFilter((visible) => !visible)}
                                                className="flex size-9 items-center justify-center rounded-md border border-[#d0d5dd] text-[#475467]"
                                            >
                                                <SlidersHorizontal className="size-4" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => exportStockRecords(filteredStockRecords)}
                                                className="flex h-9 items-center gap-2 rounded-md border border-[#d0d5dd] px-3 text-xs font-medium text-[#475467]"
                                            >
                                                <Download className="size-3.5" />
                                                Export
                                            </button>
                                        </div>
                                    </div>
                                    {showStatusFilter && (
                                        <div className="mt-3 flex flex-wrap items-center gap-2 border-t border-[#eaecf0] pt-3">
                                            <label htmlFor="stock-status-filter" className="text-xs font-medium text-[#475467]">Stock status</label>
                                            <select
                                                id="stock-status-filter"
                                                value={statusFilter}
                                                onChange={(event) => setStatusFilter(event.target.value)}
                                                className="h-8 rounded-md border border-[#d0d5dd] bg-white px-2 text-xs"
                                            >
                                                <option value="">All statuses</option>
                                                <option value="optimal">Optimal</option>
                                                <option value="reorder_due">Reorder due</option>
                                                <option value="out_of_stock">Out of stock</option>
                                            </select>
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    setSearch('');
                                                    setCommodityFilter('');
                                                    setDepotFilter('');
                                                    setStatusFilter('');
                                                }}
                                                className="h-8 rounded-md px-2 text-xs font-medium text-[#175cd3] hover:bg-[#eff4ff]"
                                            >
                                                Clear filters
                                            </button>
                                            <span className="ml-auto text-xs text-[#667085]">{filteredStockRecords.length} matching records</span>
                                        </div>
                                    )}
                                </section>
                                <Panel title="Stock roster & depot capacity" icon={Boxes} className="overflow-hidden">
                                    <div className="border-t border-[#eaecf0] px-5 py-3 text-xs text-[#667085]">
                                        Reporting period: {receiptPeriod === 'all' ? 'all receipt dates' : receiptPeriod === 'year' ? 'this year' : `last ${receiptPeriod} days`}. Stock quantities are displayed in each commodity's unit basis.
                                    </div>
                                    <div className="overflow-x-auto">
                                        <table className="w-full min-w-[940px] text-left">
                                    <div className="max-h-[620px] overflow-auto">
                                        <table className="w-full min-w-[760px] text-left">
                                            <thead className="bg-[#f9fafb] text-[10px] font-semibold tracking-[0.08em] text-[#667085] uppercase">
                                                <tr>
                                                    {stockColumns.map((column) => (
                                                        <th key={column} className="px-5 py-3">
                                                            {column}
                                                        </th>
                                                    ))}
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-[#eaecf0]">
                                                {filteredStockRecords.length === 0 ? (
                                                    <tr>
                                                        <td colSpan={6} className="px-5 py-16">
                                                            <EmptyState
                                                                title={stockRecords.length === 0 ? 'No stock records yet' : 'No stock in this period'}
                                                                description={stockRecords.length === 0 ? 'Use Receive stock to record a new batch and depot balance.' : 'Adjust the receipt period or clear the active filters to see more stock.'}
                                                                className="h-36"
                                                            />
                                                        </td>
                                                    </tr>
                                                ) : filteredStockRecords.slice((stockPage - 1) * 20, stockPage * 20).map((stock) => (
                                                    <tr key={stock.id} className="text-xs text-[#475467]">
                                                        <td className="px-5 py-4">
                                                            <p className="font-medium text-[#101828]">{stock.sku} · {stock.commodity_name}</p>
                                                            <p className="mt-1 text-[#98a2b3]">{stock.lot_no} · {isFertilizer(stock) ? 'Fertilizer' : 'General stock'}</p>
                                                        </td>
                                                        <td className="px-5 py-4">{stock.depot_name}</td>
                                                        <td className="px-5 py-4">
                                                            <p>Received {stock.received_at ? parsedDate(stock.received_at).toLocaleDateString() : 'date not recorded'}</p>
                                                            <p className={`mt-1 ${stock.expires_on && parsedDate(stock.expires_on) < today ? 'font-medium text-[#b42318]' : 'text-[#98a2b3]'}`}>
                                                                {stock.expires_on ? `Expires ${parsedDate(stock.expires_on).toLocaleDateString()}` : 'No expiry date'}
                                                            </p>
                                                        </td>
                                                        <td className="px-5 py-4">
                                                            {stock.capacity_qty === null ? '—' : `${Number(stock.capacity_qty).toLocaleString()} ${stock.unit}`}
                                                            <p className="mt-1 text-[#98a2b3]">
                                                                Reorder {stock.reorder_point === null ? '—' : `${Number(stock.reorder_point).toLocaleString()} ${stock.unit}`}
                                                            </p>
                                                        </td>
                                                        <td className="px-5 py-4 font-medium text-[#101828]">{Number(stock.on_hand_qty).toLocaleString()} {stock.unit}</td>
                                                        <td className="px-5 py-4">{stock.runway_days ?? '—'} days · {stock.status ?? 'available'}</td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                    <div className="flex items-center justify-between border-t border-[#eaecf0] px-5 py-4 text-xs text-[#98a2b3]">
                                        <span>{filteredStockRecords.length} of {receiptCohortRecords.length} stock records in this reporting period.</span>
                                    </div>
                                </Panel>
                                <Panel title="Depot capacity & stock movement" icon={MapPin}>
                                    <div className="grid gap-5 px-5 pb-5 lg:grid-cols-2">
                                        <div className="grid gap-3">
                                            <h3 className="text-xs font-semibold text-[#475467]">Depot utilization</h3>
                                            <p className="text-[10px] text-[#98a2b3]">Capacity utilization uses MT-basis stock only.</p>
                                            {depotUtilization.map((depot) => {
                                                const percent = depot.capacity_mt && depot.capacity_mt > 0
                                                    ? Math.min((depot.on_hand_quantity / depot.capacity_mt) * 100, 100)
                                                    : null;

                                                return (
                                                    <div key={depot.id}>
                                                        <div className="mb-1 flex justify-between gap-2 text-xs">
                                                            <span className="truncate text-[#344054]">{depot.name}</span>
                                                            <span className="shrink-0 text-[#667085]">
                                                                {depot.on_hand_quantity.toLocaleString()} MT
                                                                {depot.capacity_mt === null ? '' : ` / ${depot.capacity_mt.toLocaleString()} MT`}
                                                            </span>
                                                        </div>
                                                        <div className="h-2 overflow-hidden rounded-full bg-[#f2f4f7]">
                                                            <div
                                                                className="h-full rounded-full bg-[#175cd3]"
                                                                style={{ width: `${percent ?? 0}%` }}
                                                            />
                                                        </div>
                                                        {percent === null && <p className="mt-1 text-[10px] text-[#98a2b3]">Capacity not configured</p>}
                                                    </div>
                                                );
                                            })}
                                        </div>
                                        <div className="grid content-start gap-3">
                                            <h3 className="text-xs font-semibold text-[#475467]">Recent receipts, transfers and reconciliations</h3>
                                            {recentInventoryEvents.length === 0 ? (
                                                <EmptyState title="No movements recorded" description="Completed transfers and physical counts will appear here." className="min-h-36" />
                                            ) : recentInventoryEvents.map((event) => {
                                                const stockId = Number(event.payload.source_stock_level_id ?? event.target_id);
                                                const stock = stockRecords.find((record) => record.id === stockId);
                                                const unit = stock?.unit ?? 'units';

                                                return (
                                                    <div key={event.id} className="rounded-md border border-[#eaecf0] bg-[#fbfcfe] p-3">
                                                        <div className="flex justify-between gap-2">
                                                            <p className="text-xs font-semibold capitalize text-[#344054]">{event.action}</p>
                                                            <time className="shrink-0 text-[10px] text-[#98a2b3]" dateTime={event.created_at}>
                                                                {new Date(event.created_at).toLocaleDateString()}
                                                            </time>
                                                        </div>
                                                        <p className="mt-1 text-xs text-[#667085]">
                                                            {event.action === 'transferred'
                                                                ? `${String(event.payload.quantity ?? 0)} ${unit} · depot ${String(event.payload.source_depot_id ?? '—')} to ${String(event.payload.destination_depot_id ?? '—')}`
                                                                : event.action === 'received'
                                                                    ? `${String(event.payload.quantity ?? 0)} ${unit} received · lot ${String(event.payload.lot_no ?? '—')}`
                                                                    : `Stock #${event.target_id ?? '—'} · ${String(event.payload.previous_qty ?? 0)} → ${String(event.payload.counted_qty ?? 0)} ${unit}`}
                                                        </p>
                                                        <p className="mt-1 text-[10px] text-[#98a2b3]">By {event.user_name}</p>
                                                    </div>
                                                );
                                            })}
                                                    <p className="mt-1 text-xs text-[#667085]">
                                                        {event.action === 'transferred'
                                                            ? `${String(event.payload.quantity ?? 0)} MT · depot ${String(event.payload.source_depot_id ?? '—')} to ${String(event.payload.destination_depot_id ?? '—')}`
                                                            : event.action === 'outgoing_recorded'
                                                                ? `${String(event.payload.quantity ?? 0)} MT dispatched · delivery ${String(event.payload.delivery_status ?? 'pending')}`
                                                                : event.action === 'received'
                                                                    ? `${String(event.payload.quantity ?? 0)} MT received into stock`
                                                                    : `Stock #${event.target_id ?? '—'} · ${String(event.payload.previous_qty ?? 0)} → ${String(event.payload.counted_qty ?? 0)} MT`}
                                                    </p>
                                                    <p className="mt-1 text-[10px] text-[#98a2b3]">By {event.user_name}</p>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                </Panel>
                            </div>
                            <aside className="grid content-start gap-4">
                                <Panel title="Expiry watch" icon={Truck}>
                                    <div className="px-5 pb-5">
                                        {[...expiredRecords, ...expiringRecords].length === 0 ? (
                                            <EmptyState title="No dated expiry alerts" description="Batches with an expiry date due in the next 90 days will appear here." className="h-36" />
                                        ) : (
                                            <div className="grid gap-2">
                                                {[...expiredRecords, ...expiringRecords].slice(0, 5).map((stock) => (
                                                    <div key={stock.id} className="flex items-center justify-between gap-3 rounded-md bg-[#fffaeb] p-3">
                                                        <div className="min-w-0">
                                                            <p className="truncate text-xs font-medium text-[#344054]">{stock.commodity_name} · {stock.lot_no}</p>
                                                            <p className="mt-1 truncate text-[10px] text-[#667085]">{stock.depot_name} · expires {stock.expires_on ? parsedDate(stock.expires_on).toLocaleDateString() : ''}</p>
                                                        </div>
                                                        <span className="shrink-0 text-xs font-semibold text-[#b54708]">
                                                            {Number(stock.on_hand_qty).toLocaleString()} {stock.unit}
                                                        </span>
                                                    </div>
                                                ))}
                                            </div>
                                        )}
                                    </div>
                                </Panel>
                                <Panel title="Auto-procurement" icon={ClipboardList}>
                                    <div className="px-5 pb-5">
                                        {reorderRecords.length === 0 ? (
                                            <EmptyState title="No reorder alerts" description="All recorded stock is above its reorder threshold." className="h-44" />
                                        ) : (
                                            <div className="grid gap-2">
                                                {reorderRecords.slice(0, 5).map((stock) => (
                                                    <div key={stock.id} className="flex items-center justify-between gap-3 rounded-md bg-[#fffaeb] p-3">
                                                        <div className="min-w-0">
                                                            <p className="truncate text-xs font-medium text-[#344054]">{stock.commodity_name} · {stock.lot_number}</p>
                                                            <p className="mt-1 truncate text-[10px] text-[#667085]">{stock.depot_name}</p>
                                                        </div>
                                                        <span className="shrink-0 text-xs font-semibold text-[#b54708]">{Number(stock.on_hand_qty).toLocaleString()} {stock.unit}</span>
                                                    </div>
                                                ))}
                                                <button
                                                    type="button"
                                                    onClick={() => document.getElementById('stock-crud')?.scrollIntoView({ behavior: 'smooth', block: 'start' })}
                                                    className="mt-1 h-9 rounded-md border border-[#d0d5dd] text-xs font-medium text-[#344054]"
                                                >
                                                    Manage stock levels
                                                </button>
                                            </div>
                                        )}
                                    </div>
                                </Panel>
                                <Panel title="Network capacity" icon={Warehouse}>
                                    <div className="px-5 pb-5">
                                        <p className="text-2xl font-semibold text-[#101828]">
                                            {networkCapacityPercentage === null ? 'Not configured' : `${networkCapacityPercentage.toFixed(1)}%`}
                                        </p>
                                        <p className="mt-2 text-xs text-[#667085]">
                                            {totalDepotStock.toLocaleString()} MT on hand across {depotUtilization.length} depots
                                            {totalDepotCapacity > 0 ? ` · ${totalDepotCapacity.toLocaleString()} MT total capacity` : ''}
                                        </p>
                                    </div>
                                </Panel>
                                <Panel title="Gate-to-gate movement" icon={Truck}>
                                    <div className="px-5 pb-5">
                                        <p className="text-2xl font-semibold text-[#101828]">{transferCount.toLocaleString()}</p>
                                        <p className="mt-2 text-xs text-[#667085]">Completed stock transfers recorded in the audit ledger</p>
                                    </div>
                                </Panel>
                                <Panel title="Reconciliation status" icon={ShieldCheck}>
                                    <div className="px-5 pb-5">
                                        <p className="text-2xl font-semibold text-[#101828]">{reconciliationCount.toLocaleString()}</p>
                                        <p className="mt-2 text-xs text-[#667085]">
                                            {latestReconciliation
                                                ? `Last count ${new Date(latestReconciliation.created_at).toLocaleString()} by ${latestReconciliation.user_name ?? 'System'}`
                                                : 'No physical counts have been reconciled yet'}
                                        </p>
                                    </div>
                                </Panel>
                            </aside>
                        </div>
                    </main>
                </div>
            </div>
            <StockMovementDialog
                workflow={workflow}
                stocks={stockRecords}
                depots={depots}
                onOpenChange={(open) => {
                    if (!open) {
                        setWorkflow(null);
                    }
                }}
            />
            <StockReceiptDialog
                open={showReceiptDialog}
                commodities={commodities}
                depots={depots}
                onOpenChange={setShowReceiptDialog}
            />
        </>
    );
}
