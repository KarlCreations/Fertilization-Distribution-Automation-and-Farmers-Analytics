import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    Activity,
    AlertTriangle,
    Bell,
    BriefcaseBusiness,
    CalendarClock,
    CheckCircle2,
    CircleAlert,
    CircleHelp,
    Clock,
    Database,
    FileText,
    Leaf,
    LogIn,
    LogOut,
    MapPinned,
    Menu,
    Plus,
    Search,
    ShieldCheck,
    Sparkles,
    UserCheck,
    UsersRound,
    Truck,
    WalletCards,
    Warehouse,
    X,
    XCircle,
} from 'lucide-react';
import { useMemo, useState } from 'react';

import DashboardChart, { type ChartDatum } from '@/components/dashboard-chart';
import WorkspaceHeader from '@/components/workspace-header';
import WorkspaceSidebar from '@/components/workspace-sidebar';
import { type SharedData } from '@/types';

type Role = 'inventory' | 'sales' | 'finance' | 'hr' | 'subsidy' | 'field_operations';

type DashboardData = {
    newRegisteredFarmers?: Array<{ id: number; full_name: string; phone: string | null; created_at: string; zone_name: string | null; profile_complete: boolean; missing_fields: string[] }>;
    customMetrics?: Array<{ label: string; value: number; suffix: string }>;
    alerts?: Array<{ title: string; detail: string; tone: 'critical' | 'warning' }>;
    monthlyDemand?: Array<{ name: string; demandQuantity: number; onHandQuantity: number; status: string }>;
    productTypes?: Array<{ id: number; name: string; category: string; grade: string | null; unit: string }>;
    allocations?: Array<{
        id: number;
        commodity_id: number;
        commodity_name: string;
        unit: string;
        category: string;
        grade: string | null;
        allocated_qty: number;
        disbursed_qty: number;
        remaining_qty: number;
    }>;
    metrics?: {
        workforceRoster: number;
        fieldReadiness: number;
        attendanceActivity: number;
        noPhotoCheckIns?: number;
        openStaffingActions: number;
        attendanceSummary?: {
            activeEmployees: number;
            present: number;
            late: number;
            absent: number;
            onLeave: number;
            restDay?: number;
        };
    };
    myTimeClock?: {
        employee_id: number;
        employee_code: string;
        date: string;
        status: string | null;
        clock_in: string | null;
        clock_out: string | null;
        shift_type: string | null;
    } | null;
    presentEmployees?: Array<{
        id: number;
        employee_code: string;
        employee_name: string;
        department: string | null;
        time_in: string | null;
        status: 'present' | 'late';
    }>;
    employeesWithoutAttendancePhoto?: Array<{
        id: number;
        employee_name: string;
        employee_code: string;
        department: string | null;
        clock_in: string;
    }>;
    pendingLeaveRequests?: Array<{
        id: number;
        employee_name: string;
        employee_code: string;
        leave_type: string;
        start_date: string;
        end_date: string;
        reason: string | null;
    }>;
    upcomingSchedules?: Array<{
        id: number;
        employee_name: string;
        employee_code: string;
        shift_type: string;
        shift_date: string;
        zone_name: string | null;
    }>;
    recentActivity: Array<{
        id: number;
        action: string;
        target_type: string;
        target_id: string;
        created_at: string;
        user_name?: string;
    }>;
    fieldOperations: Array<{
        id: number;
        name: string;
        zone_group: string;
        staff_count: number;
    }>;
    staffingActions: Array<{
        id: number;
        title: string;
        action_type: string;
        status: string;
        details: string;
        created_at: string;
        zone_name?: string;
    }>;
    departmentBreakdown: Array<{
        department: string | null;
        total: number;
        active: number;
    }>;
    zones: Array<{ id: number; name: string; zone_number: number }>;
    depots: Array<{ id: number; name: string; code: string }>;
};

const dashboardContent: Record<Role, { title: string; description: string; metrics: string[]; panels: string[] }> = {
    field_operations: {
        title: 'Field Operations Dashboard',
        description:
            'Coordinate field visits, verify farmer and farm information, monitor fertilizer deliveries, and track field issues.',
        metrics: [
            "Today's Field Visits",
            'Pending Farm Verification',
            'Deliveries to Confirm',
            'Open Field Issues',
        ],
        panels: [
            'Upcoming Field Visits',
            'Farmer Verification Activity',
            'Delivery and Field Issue Monitoring',
        ],
    },
        
    subsidy: {
        title: 'Subsidy Dashboard',
        description: 'Review real product types, categories, and allocation quantities from ERP records.',
        metrics: ['Product types', 'Categories', 'Grades', 'Allocation records'],
        panels: ['Product types and categories', 'Allocation overview'],
    },
    inventory: {
        title: 'Inventory operations dashboard',
        description: 'Monitor stock, warehouse activity, replenishment, and fulfillment from one focused workspace.',
        metrics: ['Stock position', 'Warehouse activity', 'Reorder queue', 'Inbound movement'],
        panels: ['Warehouse activity', 'Stock movement queue', 'Replenishment readiness'],
    },
    sales: {
        title: 'Sales operations dashboard',
        description: 'Track contracts, orders, commodity movement, and commercial activity from current ERP records.',
        metrics: ['Open contracts', 'Order pipeline', 'Shipments in transit', 'Trade activity'],
        panels: ['Active commercial orders', 'Shipment execution', 'Market activity'],
    },
    finance: {
        title: 'Finance operations dashboard',
        description: 'Prepare treasury, disbursement, receivables, and reconciliation workflows for live financial data.',
        metrics: ['Cash position', 'Disbursement queue', 'Receivables', 'Reconciliation status'],
        panels: ['Treasury activity', 'Disbursement queue', 'Reconciliation workspace'],
    },
    hr: {
        title: 'HR operations dashboard',
        description: 'Coordinate workforce records, attendance, field staffing, and compliance from one workspace.',
        metrics: ['Workforce roster', 'Field readiness', 'Attendance activity', 'Open staffing actions'],
        panels: ['Workforce activity', 'Field operations', 'Staffing and compliance'],
    },
};

const metricIcons = [UsersRound, MapPinned, ShieldCheck, FileText];

function RoleCharts({ role, data }: { role: Role; data?: DashboardData }) {
    const attendance = data?.metrics?.attendanceSummary;
    const metricGroups = new Map<string, ChartDatum[]>();
    for (const metric of data?.customMetrics ?? []) {
        const unit = metric.suffix.trim();
        const group = metricGroups.get(unit) ?? [];
        group.push({ label: metric.label, values: [Number(metric.value)] });
        metricGroups.set(unit, group);
    }
    const productCategories = new Map<string, number>();
    for (const product of data?.productTypes ?? []) {
        productCategories.set(product.category, (productCategories.get(product.category) ?? 0) + 1);
    }

    return (
        <section className="mt-6 grid gap-4 xl:grid-cols-2" aria-label={`${dashboardContent[role].title} charts`}>
            {role === 'hr' ? (
                <>
                    <DashboardChart title="Attendance status" description="Attendance counts reported in the current dashboard summary." type="donut" series={[{ label: 'Employees' }]} data={attendance ? [
                        { label: 'Present', values: [attendance.present] },
                        { label: 'Late', values: [attendance.late] },
                        { label: 'Absent', values: [attendance.absent] },
                        { label: 'On leave', values: [attendance.onLeave] },
                        { label: 'Rest day', values: [attendance.restDay ?? 0] },
                    ] : []} />
                    <DashboardChart title="Staffing by zone" description="Assigned employees in the dashboard's zone summary." series={[{ label: 'Employees' }]} data={(data?.fieldOperations ?? []).map((zone) => ({ label: zone.name, values: [Number(zone.staff_count)] }))} />
                    <DashboardChart title="Workforce by department" description="Employee counts by department." series={[{ label: 'Employees' }]} data={(data?.departmentBreakdown ?? []).map((department) => ({ label: department.department || 'Unassigned', values: [Number(department.total)] }))} />
                    <section className="rounded-xl border border-[#eaecf0] bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900 xl:col-span-2" aria-labelledby="present-employees-heading">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 id="present-employees-heading" className="text-sm font-semibold text-[#101828] dark:text-white">Employees present today</h2>
                                <p className="mt-1 text-xs text-[#667085] dark:text-gray-400">Active HR employees marked present or late in today&apos;s attendance records.</p>
                            </div>
                            <span className="rounded-full bg-[#ecfdf3] px-2.5 py-1 text-xs font-semibold text-[#067647] dark:bg-emerald-950/40 dark:text-emerald-300">
                                {(data?.presentEmployees ?? []).length} present
                            </span>
                        </div>
                        {(data?.presentEmployees ?? []).length === 0 ? (
                            <p className="mt-5 rounded-lg border border-dashed border-[#d0d5dd] p-4 text-sm text-[#667085] dark:border-gray-700 dark:text-gray-400">No employees are marked present today.</p>
                        ) : (
                            <div className="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                {(data?.presentEmployees ?? []).map((employee) => (
                                    <article key={employee.id} className="rounded-lg border border-[#eaecf0] p-4 dark:border-gray-800">
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="truncate text-sm font-semibold text-[#101828] dark:text-white">{employee.employee_name}</p>
                                                <p className="mt-1 truncate text-xs text-[#667085] dark:text-gray-400">
                                                    {employee.employee_code} · {employee.department || 'No department'}
                                                </p>
                                            </div>
                                            <span className={`rounded-full px-2 py-1 text-[10px] font-semibold ${employee.status === 'late' ? 'bg-[#fffaeb] text-[#b54708] dark:bg-amber-950/40 dark:text-amber-300' : 'bg-[#ecfdf3] text-[#067647] dark:bg-emerald-950/40 dark:text-emerald-300'}`}>
                                                {employee.status === 'late' ? 'Late' : 'Present'}
                                            </span>
                                        </div>
                                        <p className="mt-3 text-xs text-[#667085] dark:text-gray-400">Time in: {employee.time_in || 'Not recorded'}</p>
                                    </article>
                                ))}
                            </div>
                        )}
                    </section>
                </>
            ) : (
                <>
                    {role !== 'subsidy' && Array.from(metricGroups, ([unit, metrics]) => (
                        <DashboardChart key={unit} title={unit ? `Operational quantities (${unit})` : 'Operational counts'} description="Current dashboard indicators, grouped by measurement unit." unit={unit || undefined} series={[{ label: 'Value' }]} data={metrics} />
                    ))}
                    {role === 'inventory' && <DashboardChart title="Fertilizer demand and available stock" description="Current month's demand compared with stock; quantities are converted to kilograms equivalent." unit="Kg" series={[{ label: 'Demand' }, { label: 'On hand' }]} data={(data?.monthlyDemand ?? []).map((item) => ({ label: item.name, values: [Number(item.demandQuantity), Number(item.onHandQuantity)] }))} />}
                        
                    {role === 'subsidy' && <DashboardChart title="Product types by category" description="Commodity counts grouped by their recorded ERP category." series={[{ label: 'Product types' }]} data={Array.from(productCategories, ([label, value]) => ({ label, values: [value] }))} />}
                    {(role === 'field_operations' || role === 'inventory') && <DashboardChart title="Operational alerts" description="Number of alert notices displayed on this dashboard by severity." type="donut" series={[{ label: 'Alerts' }]} data={data?.alerts ? [
                        { label: 'Critical', values: [data.alerts.filter((alert) => alert.tone === 'critical').length] },
                        { label: 'Warning', values: [data.alerts.filter((alert) => alert.tone === 'warning').length] },
                    ] : []} emptyMessage="No operational alerts to display." />}
                    {!metricGroups.size && role !== 'inventory' && role !== 'subsidy' && role !== 'field_operations' && <DashboardChart title="Operational summary" series={[{ label: 'Records' }]} data={[]} />}
                </>
            )}
        </section>
    );
}

interface FinanceSnapshot {
    metrics: {
        contractValue: number;
        activeContracts: number;
        allocatedKg: number;
        disbursedKg: number;
        remainingKg: number;
        recordedSalesTotal: number;
        outstandingReceivables: number;
        outstandingSalesCount: number;
    };
    quotaLedger: {
        id: number;
        farmer_name: string;
        commodity_name: string;
        cycle_name: string;
        zone_name: string | null;
        allocated_quantity: number | string;
        disbursed_quantity: number | string;
    }[];
    tradeContracts: {
        id: number;
        contract_ref: string;
        contract_type: string;
        status: string;
        volume_quantity: number | string | null;
        counterparty: string | null;
        commodity_name: string;
        unit: string;
        contract_value: number;
    }[];
    financeAuditEvents: {
        id: number;
        action: string;
        created_at: string;
    }[];
}

function FinanceDashboard({ financeData }: { financeData: FinanceSnapshot }) {
    const { auth } = usePage<SharedData>().props;
    const [searchTerm, setSearchTerm] = useState('');
    const [notice, setNotice] = useState('');
    const [isMobileNavigationOpen, setIsMobileNavigationOpen] = useState(false);
    const number = (value: number) => new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 }).format(value);
    const filteredQuotas = useMemo(() => {
        const query = searchTerm.toLowerCase();

        return financeData.quotaLedger.filter((quota) =>
            `${quota.farmer_name} ${quota.commodity_name} ${quota.cycle_name} ${quota.zone_name ?? ''}`.toLowerCase().includes(query),
        );
    }, [financeData.quotaLedger, searchTerm]);
    const filteredContracts = useMemo(() => {
        const query = searchTerm.toLowerCase();

        return financeData.tradeContracts.filter((contract) =>
            `${contract.contract_ref} ${contract.counterparty ?? ''} ${contract.commodity_name}`.toLowerCase().includes(query),
        );
    }, [financeData.tradeContracts, searchTerm]);

    return (
        <>
            <Head title="Finance operations dashboard" />
            <div className="min-h-screen bg-[#f6f8fb] text-[#101828]">
                <WorkspaceHeader />
                <header className="hidden">
                    <button
                        type="button"
                        aria-label="Toggle navigation"
                        aria-expanded={isMobileNavigationOpen}
                        onClick={() => setIsMobileNavigationOpen((open) => !open)}
                        className="flex size-9 items-center justify-center rounded-md border border-[#d0d5dd] text-[#475467] lg:hidden"
                    >
                        <Menu className="size-4" />
                    </button>
                    <div className="flex items-center gap-2">
                        <span className="flex size-8 items-center justify-center rounded-md bg-[#0b6b4f] text-white">
                            <Leaf className="size-4" />
                        </span>
                        <span className="font-semibold">{import.meta.env.VITE_APP_NAME || 'Your System Name'}</span>
                    </div>
                    <label className="relative mx-auto hidden max-w-md flex-1 md:block">
                        <span className="sr-only">Search finance records</span>
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-[#98a2b3]" />
                        <input
                            value={searchTerm}
                            onChange={(event) => setSearchTerm(event.target.value)}
                            className="h-9 w-full rounded-md border border-[#eaecf0] bg-[#f9fafb] pr-3 pl-9 text-sm outline-none focus:border-[#175cd3]"
                            placeholder="Search contracts or quotas"
                        />
                    </label>
                    <div className="ml-auto flex items-center gap-2">
                        <button
                            type="button"
                            aria-label="Finance notifications"
                            onClick={() =>
                                setNotice(
                                    `${financeData.financeAuditEvents.length} recent finance audit events. ${financeData.metrics.remainingKg.toLocaleString()} Kg quota equivalent remains.`,
                                )
                            }
                            className="flex size-9 items-center justify-center rounded-md text-[#475467] hover:bg-[#f2f4f7]"
                        >
                            <Bell className="size-4" />
                        </button>
                        <button
                            type="button"
                            aria-label="Finance dashboard help"
                            onClick={() =>
                                setNotice(
                                    'Contract value is volume × recorded price and has no currency specified. Quota totals are shown as Kg equivalent.',
                                )
                            }
                            className="hidden size-9 items-center justify-center rounded-md text-[#475467] hover:bg-[#f2f4f7] sm:flex"
                        >
                            <CircleHelp className="size-4" />
                        </button>
                        <div className="flex size-8 items-center justify-center rounded-full bg-[#d1fadf] text-xs font-semibold text-[#067647]">
                            {auth.user.name.slice(0, 2).toUpperCase()}
                        </div>
                    </div>
                </header>
                {isMobileNavigationOpen && (
                    <div className="fixed inset-x-0 top-16 z-30 border-b border-[#eaecf0] bg-white p-4 shadow-lg lg:hidden">
                        <Link href={route('finance-impact')} className="block rounded-md px-3 py-2 text-sm font-medium text-[#175cd3]">
                            Finance & impact
                        </Link>
                    </div>
                )}
                <div className="lg:grid lg:grid-cols-[232px_minmax(0,1fr)]">
                    <WorkspaceSidebar />
                    <main className="min-w-0 p-4 sm:p-6 lg:p-8">
                        <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                            <div>
                                <p className="mb-2 text-xs font-medium text-[#667085]">Operations / Finance</p>
                                <h1 className="text-2xl font-semibold sm:text-3xl">Finance operations dashboard</h1>
                                <p className="mt-2 max-w-2xl text-sm text-[#667085]">
                                    Contract, sales, cash exposure, and quota figures from all recorded ERP periods.
                                </p>
                            </div>
                            <div className="flex gap-2">
                                <button
                                    type="button"
                                    onClick={() =>
                                        router.reload({
                                            only: ['financeData'],
                                            onSuccess: () => setNotice('Finance data refreshed.'),
                                        })
                                    }
                                    className="h-9 rounded-md border border-[#d0d5dd] bg-white px-3 text-sm font-medium text-[#344054]"
                                >
                                    Refresh
                                </button>
                                <Link
                                    href={route('finance-impact')}
                                    className="flex h-9 items-center rounded-md bg-[#175cd3] px-3 text-sm font-semibold text-white hover:bg-[#1849a9]"
                                >
                                    Open Financials
                                </Link>
                            </div>
                        </div>
                        <section
                            className="mb-6 grid gap-4 rounded-lg border border-[#fedf89] bg-[#fffaeb] p-5 text-sm text-[#7a2e0e] sm:grid-cols-3"
                            aria-label="Financial reporting context"
                        >
                            <div>
                                <h2 className="font-semibold">Reporting period</h2>
                                <p className="mt-1 text-xs leading-5">
                                    No date filter: totals include all records; tables and charts show up to the latest 200 records.
                                </p>
                            </div>
                            <div>
                                <h2 className="font-semibold">Currency</h2>
                                <p className="mt-1 text-xs leading-5">Not specified in the records. Monetary figures are shown without a currency.</p>
                            </div>
                            <div>
                                <h2 className="font-semibold">How to read contract value</h2>
                                <p className="mt-1 text-xs leading-5">
                                    Estimated volume × recorded price, not recognized revenue. Recorded sales are shown separately; their accounting recognition basis is not specified.
                                </p>
                            </div>
                        </section>
                        <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="Finance metrics">
                            {[
                                ['Estimated contract value', number(financeData.metrics.contractValue), 'Contract volume × recorded price; currency unspecified'],
                                ['Recorded sales total', number(financeData.metrics.recordedSalesTotal), 'ERP sales total; recognition basis unspecified'],
                                [
                                    'Outstanding sales balance',
                                    number(financeData.metrics.outstandingReceivables),
                                    `${number(financeData.metrics.outstandingSalesCount)} unpaid or partially paid sales`,
                                ],
                                ['Active contracts', String(financeData.metrics.activeContracts), 'ERP contract status'],
                                ['Quota allocated (Kg equivalent)', `${number(financeData.metrics.allocatedKg)} Kg`, 'Farmer quota records'],
                                [
                                    'Quota disbursed',
                                    `${number(financeData.metrics.disbursedKg)} Kg`,
                                    `${number(financeData.metrics.remainingKg)} Kg remaining`,
                                ],
                            ].map(([label, value, detail]) => (
                                <article
                                    key={label}
                                    className="rounded-lg border border-[#eaecf0] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]"
                                >
                                    <p className="text-sm font-medium text-[#475467]">{label}</p>
                                    <p className="mt-5 text-2xl font-semibold tracking-tight text-[#101828]">{value}</p>
                                    <p className="mt-2 text-xs text-[#667085]">{detail}</p>
                                </article>
                            ))}
                        </section>
                        <section className="mt-6 grid gap-4 xl:grid-cols-2" aria-label="Finance charts">
                            <DashboardChart title="Quota fulfillment" description="Total quota quantities across all farmer allocations, shown as Kg equivalent." type="donut" unit="Kg" series={[{ label: 'Quantity' }]} data={[
                                { label: 'Disbursed', values: [Number(financeData.metrics.disbursedKg)] },
                                { label: 'Remaining', values: [Number(financeData.metrics.remainingKg)] },
                            ]} />
                            <DashboardChart title="Estimated contract value" description="Estimated volume multiplied by recorded unit price across the displayed contracts; this is not recognized revenue and currency is unspecified." series={[{ label: 'Estimated contract value' }]} data={filteredContracts.map((contract) => ({ label: contract.contract_ref, values: [Number(contract.contract_value)] }))} />
                        </section>
                        <div className="mt-5 grid gap-5 xl:grid-cols-2">
                            <section className="overflow-hidden rounded-lg border border-[#eaecf0] bg-white">
                                <div className="flex items-center justify-between gap-3 p-5">
                                    <h2 className="flex items-center gap-2 text-sm font-semibold">
                                        <WalletCards className="size-4 text-[#175cd3]" /> Farmer quotas
                                    </h2>
                                    <Link href={route('finance-impact')} className="text-xs font-semibold text-[#175cd3]">
                                        Manage
                                    </Link>
                                </div>
                                <div className="overflow-x-auto">
                                    <table className="w-full min-w-[540px] text-left text-xs">
                                        <thead className="bg-[#f9fafb] text-[#667085]">
                                            <tr>
                                                <th className="px-4 py-3">Farmer</th>
                                                <th className="px-4 py-3">Commodity</th>
                                                <th className="px-4 py-3">Allocated</th>
                                                <th className="px-4 py-3">Remaining</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {filteredQuotas.slice(0, 8).map((quota) => (
                                                <tr key={quota.id} className="border-t border-[#eaecf0] text-[#475467]">
                                                    <td className="px-4 py-3 font-medium text-[#101828]">{quota.farmer_name}</td>
                                                    <td className="px-4 py-3">{quota.commodity_name}</td>
                                                    <td className="px-4 py-3">{number(Number(quota.allocated_quantity))} {quota.unit}</td>
                                                    <td className="px-4 py-3">
                                                        {number(Number(quota.allocated_quantity) - Number(quota.disbursed_quantity))} {quota.unit}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                    {filteredQuotas.length === 0 && (
                                        <p className="p-8 text-center text-sm text-[#667085]">No matching quota records.</p>
                                    )}
                                </div>
                            </section>
                            <section className="overflow-hidden rounded-lg border border-[#eaecf0] bg-white">
                                <div className="flex items-center justify-between gap-3 p-5">
                                    <h2 className="flex items-center gap-2 text-sm font-semibold">
                                        <BriefcaseBusiness className="size-4 text-[#175cd3]" /> Trade contracts
                                    </h2>
                                    <Link href={route('finance-impact')} className="text-xs font-semibold text-[#175cd3]">
                                        View all
                                    </Link>
                                </div>
                                <div className="overflow-x-auto">
                                    <table className="w-full min-w-[540px] text-left text-xs">
                                        <thead className="bg-[#f9fafb] text-[#667085]">
                                            <tr>
                                                <th className="px-4 py-3">Reference</th>
                                                <th className="px-4 py-3">Counterparty</th>
                                                <th className="px-4 py-3">Status</th>
                                                <th className="px-4 py-3">Volume</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {filteredContracts.slice(0, 8).map((contract) => (
                                                <tr key={contract.id} className="border-t border-[#eaecf0] text-[#475467]">
                                                    <td className="px-4 py-3 font-medium text-[#101828]">{contract.contract_ref}</td>
                                                    <td className="px-4 py-3">{contract.counterparty || 'Not specified'}</td>
                                                    <td className="px-4 py-3 capitalize">{contract.status}</td>
                                                    <td className="px-4 py-3">
                                                        {contract.volume_quantity === null ? '—' : `${number(Number(contract.volume_quantity))} ${contract.unit}`}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                    {filteredContracts.length === 0 && (
                                        <p className="p-8 text-center text-sm text-[#667085]">No matching trade contracts.</p>
                                    )}
                                </div>
                            </section>
                        </div>
                        <div className="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[#eaecf0] bg-white p-4">
                            <div>
                                <p className="text-sm font-semibold text-[#101828]">Items to review</p>
                                <p className="mt-1 text-xs text-[#667085]">
                                    Expense records expose status and finance audit events are available. This overview does not provide a dedicated expense-approval or reconciliation queue.
                                </p>
                            </div>
                            <Link href={route('finance-impact')} className="shrink-0 text-sm font-semibold text-[#175cd3]">
                                Review expenses and audit trail →
                            </Link>
                        </div>
                    </main>
                </div>
                {notice && (
                    <div
                        role="status"
                        className="fixed right-4 bottom-4 z-40 max-w-sm rounded-lg bg-[#101828] px-4 py-3 text-sm text-white shadow-lg"
                    >
                        {notice}
                        <button type="button" onClick={() => setNotice('')} className="ml-3 text-[#b2ddff] underline">
                            Dismiss
                        </button>
                    </div>
                )}
            </div>
        </>
    );
}

function EmptyPanel({ title, icon: Icon }: { title: string; icon: typeof Database }) {
    return (
        <section className="rounded-lg border border-[#eaecf0] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)] dark:border-gray-800 dark:bg-gray-900">
            <div className="flex items-center gap-2 text-sm font-semibold text-[#101828] dark:text-white">
                <span className="flex size-8 items-center justify-center rounded-md bg-[#eff4ff] text-[#175cd3] dark:bg-gray-800 dark:text-blue-400">
                    <Icon className="size-4" />
                </span>
                {title}
            </div>
            <div className="mt-5 flex min-h-44 flex-col items-center justify-center rounded-md border border-dashed border-[#d0d5dd] bg-[#fbfcfe] px-5 text-center dark:border-gray-700 dark:bg-gray-800/40">
                <span className="size-2 rounded-full bg-[#b2ddff]" />
                <p className="mt-3 text-sm font-medium text-[#475467] dark:text-gray-300">No records loaded</p>
                <p className="mt-1 max-w-sm text-xs leading-5 text-[#98a2b3] dark:text-gray-400">
                    This workspace will populate when its database and analytics API connections are available.
                </p>
            </div>
        </section>
    );
}

export default function RoleDashboard({ role, dashboardData, financeData, metrics: roleMetrics }: { role: Role; dashboardData?: DashboardData; financeData?: FinanceSnapshot; metrics?: Array<{ label: string; value: number | string }> }) {
    const { flash } = usePage<SharedData & { flash?: { success?: string; error?: string } }>().props;
    const content = dashboardContent[role];
    const attendanceSummary = dashboardData?.metrics?.attendanceSummary;
    const activeEmployeeCount = attendanceSummary?.activeEmployees ?? 0;
    const departmentBreakdown = dashboardData?.departmentBreakdown ?? [];
    const largestDepartment = Math.max(...departmentBreakdown.map((department) => department.total), 1);
    const attendanceSegments = [
        { label: 'Present', value: attendanceSummary?.present ?? 0, color: 'bg-[#12b76a]' },
        { label: 'Late', value: attendanceSummary?.late ?? 0, color: 'bg-[#f79009]' },
        { label: 'Absent', value: attendanceSummary?.absent ?? 0, color: 'bg-[#f04438]' },
        { label: 'On leave', value: attendanceSummary?.onLeave ?? 0, color: 'bg-[#7a5af8]' },
        { label: 'Rest day', value: attendanceSummary?.restDay ?? 0, color: 'bg-[#98a2b3]' },
    ];
    const hrMetrics = [
        {
            label: 'Total employees',
            value: dashboardData?.metrics?.workforceRoster ?? 0,
            note: 'Employee profiles in the roster',
            icon: UsersRound,
            tone: 'bg-[#eff4ff] text-[#175cd3]',
            href: route('hr-workforce'),
        },
        {
            label: 'Present today',
            value: attendanceSummary?.present ?? 0,
            note: 'On-time attendance',
            icon: UserCheck,
            tone: 'bg-[#ecfdf3] text-[#067647]',
            href: route('hr-attendance-leave', { tab: 'attendance' }),
        },
        {
            label: 'Absent today',
            value: attendanceSummary?.absent ?? 0,
            note: 'Scheduled employees not present',
            icon: XCircle,
            tone: 'bg-[#fef3f2] text-[#b42318]',
            href: route('hr-attendance-leave', { tab: 'attendance' }),
        },
        {
            label: 'Late today',
            value: attendanceSummary?.late ?? 0,
            note: 'Recorded late arrivals',
            icon: Clock,
            tone: 'bg-[#fffaeb] text-[#b54708]',
            href: route('hr-attendance-leave', { tab: 'attendance' }),
        },
        {
            label: 'On leave today',
            value: attendanceSummary?.onLeave ?? 0,
            note: 'Approved leave requests',
            icon: CalendarClock,
            tone: 'bg-[#f4f3ff] text-[#6938ef]',
            href: route('hr-attendance-leave', { tab: 'attendance' }),
        },
    ];
    const metricCards = dashboardData?.customMetrics ?? roleMetrics?.map((metric) => normalizeMetric(metric.label, metric.value)) ?? (financeData ? [
        { label: 'Recorded sales', value: financeData.metrics.recordedSalesTotal, suffix: 'PHP' },
        { label: 'Disbursement queue', value: financeData.metrics.remainingKg, suffix: 'Kg' },
        { label: 'Receivables', value: financeData.metrics.outstandingReceivables, suffix: 'PHP' },
        { label: 'Finance events', value: financeData.financeAuditEvents.length, suffix: '' },
    ] : []);

    const [showActionModal, setShowActionModal] = useState(false);
    const [reviewingLeaveId, setReviewingLeaveId] = useState<number | null>(null);
    const [clocking, setClocking] = useState(false);
    const [autoRecording, setAutoRecording] = useState(false);
    const [fieldOperationsPage, setFieldOperationsPage] = useState(1);
    const fieldOperationsPageSize = 10;
    const fieldOperations = dashboardData?.fieldOperations ?? [];
    const fieldOperationsPageCount = Math.max(1, Math.ceil(fieldOperations.length / fieldOperationsPageSize));
    const {
        data: actionData,
        setData: setActionData,
        post: postAction,
        processing: actionProcessing,
        reset: resetAction,
        errors: actionErrors,
    } = useForm({
        title: '',
        action_type: 'dispatch',
        zone_id: '',
        details: '',
    });

    if (role === 'finance' && financeData) {
        return <FinanceDashboard financeData={financeData} />;
    }

    const handleCreateAction = (e: React.FormEvent) => {
        e.preventDefault();
        postAction(route('hr.staffing-actions.store'), {
            onSuccess: () => {
                setShowActionModal(false);
                resetAction();
            },
        });
    };

    const handleReviewLeave = (id: number, status: 'approved' | 'rejected') => {
        setReviewingLeaveId(id);
        router.post(
            route('hr.leave-requests.review', id),
            {
                status,
                admin_notes: status === 'approved' ? 'Approved by HR Manager from dashboard.' : 'Rejected from dashboard.',
            },
            {
                preserveScroll: true,
                onFinish: () => setReviewingLeaveId(null),
            },
        );
    };

    const handleSelfClock = (action: 'clock_in' | 'clock_out') => {
        if (!dashboardData?.myTimeClock) return;
        setClocking(true);
        router.post(
            route('hr.attendance.clock'),
            {
                employee_id: dashboardData.myTimeClock.employee_id,
                date: dashboardData.myTimeClock.date,
                action,
            },
            {
                preserveScroll: true,
                onFinish: () => setClocking(false),
            },
        );
    };

    const handleAutoRecordToday = () => {
        const today = new Date().toISOString().split('T')[0];
        setAutoRecording(true);
        router.post(
            route('hr.attendance.auto-record'),
            { date: today, overwrite: false },
            {
                preserveScroll: true,
                onFinish: () => setAutoRecording(false),
            },
        );
    };

    return (
        <>
            <Head title={content.title} />
            <div
                className={`${role === 'hr' ? 'hr-interface' : ''}min-h-screen bg-[#f6f8fb] text-[#101828] transition-colors dark:bg-gray-950 dark:text-gray-100`}
            >
                <WorkspaceHeader />

                <div className="lg:grid lg:grid-cols-[232px_minmax(0,1fr)]">
                    <WorkspaceSidebar />
                    <main className="min-w-0 p-4 sm:p-6 lg:p-8">
                        {flash?.success && (
                            <div className="mb-4 flex items-center gap-2 rounded-md border border-[#abefc6] bg-[#ecfdf3] p-4 text-sm font-medium text-[#067647] dark:border-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300">
                                <CheckCircle2 className="size-5 shrink-0" />
                                <span>{flash.success}</span>
                            </div>
                        )}
                        {flash?.error && (
                            <div className="mb-4 flex items-center gap-2 rounded-md border border-[#fecdca] dark:border-red-800 bg-[#fef3f2] dark:bg-red-950/80 p-4 text-sm font-medium text-[#b42318] dark:text-red-300">
                                <CircleAlert className="size-5 shrink-0" />
                                <span>{flash.error}</span>
                            </div>
                        )}

                        <div className="mb-7 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                            <div>
                                <div className="mb-2 flex gap-2 text-xs font-medium text-[#667085] dark:text-gray-400">
                                    <span>Operations</span>
                                    <span>/</span>
                                    <span className="text-[#175cd3] dark:text-blue-400">Role workspace</span>
                                </div>
                                <h1 className="text-2xl font-semibold text-[#101828] sm:text-3xl dark:text-white">{content.title}</h1>
                                <p className="mt-2 max-w-2xl text-sm leading-6 text-[#667085] dark:text-gray-400">{content.description}</p>
                            </div>
                            {role === 'hr' && (
                                <div className="flex flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        disabled={autoRecording}
                                        onClick={handleAutoRecordToday}
                                        className="flex h-9 items-center gap-2 rounded-md border border-[#d0d5dd] dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-sm font-medium text-[#344054] dark:text-gray-200 hover:bg-[#f9fafb] dark:hover:bg-gray-800 disabled:opacity-60"
                                    >
                                        <Sparkles className="size-4 text-[#175cd3] dark:text-blue-400" />
                                        {autoRecording ? 'Syncing attendance...' : 'Auto-record attendance'}
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setShowActionModal(true)}
                                        className="flex h-9 items-center gap-2 rounded-md bg-[#175cd3] px-3 text-sm font-semibold text-white hover:bg-[#1849a9]"
                                    >
                                        <Plus className="size-4" />
                                        New staffing action
                                    </button>
                                </div>
                            )}
                        </div>

                        {role === 'hr' && dashboardData?.myTimeClock && (
                            <div className="mb-6 flex flex-col gap-3 rounded-lg border border-[#eaecf0] dark:border-gray-800 bg-white dark:bg-gray-900 p-4 shadow-[0_1px_2px_rgba(16,24,40,0.04)] sm:flex-row sm:items-center sm:justify-between">
                                <div className="flex items-center gap-3">
                                    <span className="flex size-10 items-center justify-center rounded-md bg-[#eff4ff] dark:bg-gray-800 text-[#175cd3] dark:text-blue-400">
                                        <Clock className="size-5" />
                                    </span>
                                    <div>
                                        <p className="text-sm font-semibold text-[#101828] dark:text-white">
                                            My Time Clock ({dashboardData.myTimeClock.employee_code})
                                        </p>
                                        <p className="text-xs text-[#667085] dark:text-gray-400">
                                            {dashboardData.myTimeClock.shift_type
                                                ? 'Scheduled: ' + dashboardData.myTimeClock.shift_type.replace('_', ' ') + ' shift · '
                                                : ''}
                                            {dashboardData.myTimeClock.clock_in
                                                ? dashboardData.myTimeClock.clock_out
                                                    ? 'Clocked in at ' + dashboardData.myTimeClock.clock_in + ' · Clocked out at ' + dashboardData.myTimeClock.clock_out
                                                    : 'Clocked in at ' + dashboardData.myTimeClock.clock_in
                                                : 'Not clocked in yet for today'}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    {!dashboardData.myTimeClock.clock_in ? (
                                        <button
                                            type="button"
                                            disabled={clocking}
                                            onClick={() => handleSelfClock('clock_in')}
                                            className="flex h-9 items-center gap-1.5 rounded-md bg-[#067647] px-3 text-xs font-semibold text-white hover:bg-[#05603a] disabled:opacity-60"
                                        >
                                            <LogIn className="size-3.5" /> Clock In Now
                                        </button>
                                    ) : !dashboardData.myTimeClock.clock_out ? (
                                        <button
                                            type="button"
                                            disabled={clocking}
                                            onClick={() => handleSelfClock('clock_out')}
                                            className="flex h-9 items-center gap-1.5 rounded-md bg-[#175cd3] px-3 text-xs font-semibold text-white hover:bg-[#1849a9] disabled:opacity-60"
                                        >
                                            <LogOut className="size-3.5" /> Clock Out Now
                                        </button>
                                    ) : (
                                        <span className="rounded-full bg-[#ecfdf3] dark:bg-emerald-950 px-3 py-1 text-xs font-semibold text-[#067647] dark:text-emerald-300">
                                            Today&apos;s shift completed
                                        </span>
                                    )}
                                </div>
                            </div>
                        )}

                        {/* Top KPI Cards */}
                        <section
                            className={`grid gap-3 sm:grid-cols-2 ${role === 'hr' ? 'lg:grid-cols-3 2xl:grid-cols-5' : 'xl:grid-cols-4'}`}
                            aria-label={role === 'hr' ? 'HR workforce metrics' : 'Dashboard metrics'}
                        >
                            {role === 'hr' && dashboardData ? (
                                hrMetrics.map(({ label, value, note, icon: Icon, tone, href }) => (
                                    <Link
                                        key={label}
                                        href={href}
                                        className="block rounded-lg border border-[#eaecf0] dark:border-gray-800 bg-white dark:bg-gray-900 p-4 shadow-[0_1px_2px_rgba(16,24,40,0.04)] transition hover:border-[#175cd3]"
                                    >
                                        <div className="flex items-start justify-between gap-2">
                                            <p className="text-xs font-semibold tracking-wide text-[#667085] dark:text-gray-400 uppercase">{label}</p>
                                            <span className={`flex size-8 shrink-0 items-center justify-center rounded-md ${tone}`}>
                                                <Icon className="size-4" />
                                            </span>
                                        </div>
                                        <p className="mt-3 text-2xl font-semibold text-[#101828] dark:text-white">{value.toLocaleString()}</p>
                                        <p className="mt-2 text-xs text-[#667085] dark:text-gray-400">{note}</p>
                                    </Link>
                                ))
                            ) : (
                                content.metrics.map((label, index) => {
                                    const Icon = metricIcons[index];
                                    const metric = metricCards[index];
                                    return (
                                        <div
                                            key={label}
                                            className="rounded-lg border border-[#eaecf0] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.04)] dark:border-gray-800 dark:bg-gray-900"
                                        >
                                            <div className="flex items-start justify-between">
                                                <p className="text-xs font-semibold tracking-wide text-[#667085] uppercase dark:text-gray-400">
                                                    {metric?.label ?? label}
                                                </p>
                                                <span className="flex size-8 items-center justify-center rounded-md bg-[#eff4ff] text-[#175cd3] dark:bg-gray-800 dark:text-blue-400">
                                                    <Icon className="size-4" />
                                                </span>
                                            </div>
                                            <p className="mt-5 text-2xl font-semibold text-[#101828] dark:text-white">{metric ? `${Number(metric.value).toLocaleString()}${metric.suffix ? ` ${metric.suffix}` : ''}` : '0'}</p>
                                            <p className="mt-3 text-xs text-[#98a2b3] dark:text-gray-400">{metric?.label ? 'Current ERP data' : 'No matching records yet'}</p>
                                        </div>
                                    );
                                })
                            )}
                        </section>

                        {role === 'hr' && dashboardData && (
                            <section className="mt-6 grid gap-4 xl:grid-cols-3" aria-label="HR workforce analytics">
                                <article className="rounded-lg border border-[#eaecf0] dark:border-gray-800 bg-white dark:bg-gray-900 p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
                                    <div className="flex items-center justify-between gap-3">
                                        <div>
                                            <h2 className="text-sm font-semibold text-[#101828] dark:text-white">Today&apos;s attendance</h2>
                                            <p className="mt-1 text-xs text-[#667085] dark:text-gray-400">
                                                {activeEmployeeCount} active employees
                                            </p>
                                        </div>
                                        <Link
                                            href={route('hr-attendance-leave', { tab: 'attendance' })}
                                            className="text-xs font-semibold text-[#175cd3] hover:underline dark:text-blue-400"
                                        >
                                            View details
                                        </Link>
                                    </div>
                                    <div
                                        className="mt-5 flex h-3 overflow-hidden rounded-full bg-[#f2f4f7] dark:bg-gray-800"
                                        role="img"
                                        aria-label={`Attendance status for ${activeEmployeeCount} active employees`}
                                    >
                                        {activeEmployeeCount > 0 &&
                                            attendanceSegments.map(
                                                (segment) =>
                                                    segment.value > 0 && (
                                                        <span
                                                            key={segment.label}
                                                            className={`h-full ${segment.color}`}
                                                            style={{ width: `${(segment.value / activeEmployeeCount) * 100}%` }}
                                                        />
                                                    ),
                                            )}
                                    </div>
                                    <div className="mt-5 grid grid-cols-2 gap-x-3 gap-y-3 sm:grid-cols-3">
                                        {attendanceSegments.map((segment) => (
                                            <div key={segment.label} className="flex min-w-0 items-center gap-2 text-xs">
                                                <span className={`size-2 shrink-0 rounded-full ${segment.color}`} />
                                                <span className="truncate text-[#667085] dark:text-gray-400">{segment.label}</span>
                                                <span className="font-semibold text-[#101828] dark:text-white">{segment.value}</span>
                                            </div>
                                        ))}
                                    </div>
                                    {activeEmployeeCount === 0 && (
                                        <p className="mt-4 text-xs text-[#667085] dark:text-gray-400">No active employee records for today.</p>
                                    )}
                                </article>

                                <article className="rounded-lg border border-[#eaecf0] dark:border-gray-800 bg-white dark:bg-gray-900 p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
                                    <div className="flex items-center justify-between gap-3">
                                        <div>
                                            <h2 className="text-sm font-semibold text-[#101828] dark:text-white">Department overview</h2>
                                            <p className="mt-1 text-xs text-[#667085] dark:text-gray-400">Active and total employees by department</p>
                                        </div>
                                        <Link href={route('hr-workforce')} className="text-xs font-semibold text-[#175cd3] hover:underline dark:text-blue-400">
                                            Workforce
                                        </Link>
                                    </div>
                                    <div className="mt-4 space-y-4">
                                        {departmentBreakdown.length === 0 ? (
                                            <p className="py-5 text-center text-xs text-[#667085] dark:text-gray-400">No department records available.</p>
                                        ) : (
                                            departmentBreakdown.map((department) => {
                                                const inactiveCount = department.total - department.active;

                                                return (
                                                    <div key={department.department ?? 'unassigned'} className="space-y-2">
                                                        <div className="flex items-center justify-between gap-3 text-xs">
                                                            <span className="truncate font-medium text-[#344054] dark:text-gray-200">
                                                                {department.department || 'Unassigned'}
                                                            </span>
                                                            <span className="shrink-0 text-[#667085] dark:text-gray-400">
                                                                {department.active} / {department.total}
                                                            </span>
                                                        </div>
                                                        <div
                                                            className="flex h-2 overflow-hidden rounded-full bg-[#f2f4f7] dark:bg-gray-800"
                                                            role="img"
                                                            aria-label={`${department.department || 'Unassigned'}: ${department.active} active and ${inactiveCount} inactive employees`}
                                                        >
                                                            <span
                                                                className="h-full bg-[#175cd3]"
                                                                style={{ width: `${(department.active / largestDepartment) * 100}%` }}
                                                            />
                                                            <span
                                                                className="h-full bg-[#d0d5dd]"
                                                                style={{ width: `${(inactiveCount / largestDepartment) * 100}%` }}
                                                            />
                                                        </div>
                                                    </div>
                                                );
                                            })
                                        )}
                                    </div>
                                </article>

                                <article className="rounded-lg border border-[#eaecf0] dark:border-gray-800 bg-white dark:bg-gray-900 p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
                                    <div className="flex items-center gap-2">
                                        <span className="flex size-8 items-center justify-center rounded-md bg-[#eff4ff] dark:bg-gray-800 text-[#175cd3] dark:text-blue-400">
                                            <Activity className="size-4" />
                                        </span>
                                        <h2 className="text-sm font-semibold text-[#101828] dark:text-white">Workforce indicators</h2>
                                    </div>
                                    <div className="mt-4 grid grid-cols-2 gap-3">
                                        {[
                                            {
                                                label: 'Attendance rate',
                                                value: `${dashboardData.metrics.attendanceActivity}%`,
                                            },
                                            { label: 'Active employees', value: activeEmployeeCount.toLocaleString() },
                                            { label: 'Field assigned', value: dashboardData.metrics.fieldReadiness.toLocaleString() },
                                            { label: 'Open actions', value: dashboardData.metrics.openStaffingActions.toLocaleString() },
                                            { label: 'No-photo check-ins', value: (dashboardData.metrics.noPhotoCheckIns ?? 0).toLocaleString() },
                                        ].map((indicator) => (
                                            <div key={indicator.label} className="rounded-md bg-[#f9fafb] p-3 dark:bg-gray-800/60">
                                                <p className="text-xs text-[#667085] dark:text-gray-400">{indicator.label}</p>
                                                <p className="mt-2 text-lg font-semibold text-[#101828] dark:text-white">{indicator.value}</p>
                                            </div>
                                        ))}
                                    </div>
                                </article>
                                <article className="col-span-full rounded-lg border border-[#fedf89] bg-[#fffcf5] p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)] dark:border-amber-900 dark:bg-gray-900">
                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <h2 className="text-sm font-semibold text-[#101828] dark:text-white">Check-ins missing a photo</h2>
                                            <p className="mt-1 text-xs text-[#667085] dark:text-gray-400">Employees are present; ask them to add a photo from My Attendance.</p>
                                        </div>
                                        <span className="rounded-full bg-[#fffaeb] px-2.5 py-1 text-xs font-semibold text-[#b54708] dark:bg-amber-950 dark:text-amber-300">
                                            {dashboardData.metrics.noPhotoCheckIns ?? 0} flagged
                                        </span>
                                    </div>
                                    {(dashboardData.employeesWithoutAttendancePhoto ?? []).length > 0 ? (
                                        <ul className="mt-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                            {dashboardData.employeesWithoutAttendancePhoto?.map((employee) => (
                                                <li key={employee.id} className="flex items-center justify-between gap-3 rounded-md border border-[#fedf89] bg-white px-3 py-2.5 text-xs dark:border-amber-900 dark:bg-gray-800">
                                                    <span className="min-w-0">
                                                        <span className="block truncate font-semibold text-[#344054] dark:text-gray-200">{employee.employee_name}</span>
                                                        <span className="mt-1 block truncate text-[#667085] dark:text-gray-400">{employee.employee_code} · {employee.department || 'Unassigned'}</span>
                                                    </span>
                                                    <span className="shrink-0 text-[#b54708] dark:text-amber-300">{employee.clock_in}</span>
                                                </li>
                                            ))}
                                        </ul>
                                    ) : (
                                        <p className="mt-4 rounded-md border border-dashed border-[#d0d5dd] bg-white p-4 text-center text-xs text-[#667085] dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">All recorded check-ins have a photo.</p>
                                    )}
                                </article>
                            </section>
                        )}

                        <RoleCharts role={role} data={dashboardData} />

                        {role === 'inventory' && dashboardData?.monthlyDemand && (
                            <section className="mt-6 rounded-lg border border-[#eaecf0] bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                                <div className="flex items-start justify-between gap-3">
                                    <div>
                                        <h2 className="text-sm font-semibold text-[#101828] dark:text-white">Top 10 fertilizer demand this month</h2>
                                        <p className="mt-1 text-xs text-[#667085] dark:text-gray-400">Monthly demand summary for replenishment planning. Sales records are not shown.</p>
                                    </div>
                                    <span className="rounded-full bg-[#eff8ff] px-2.5 py-1 text-[10px] font-semibold text-[#175cd3]">Read-only demand signal</span>
                                </div>
                                <div className="mt-4 grid gap-2 md:grid-cols-2">
                                    {dashboardData.monthlyDemand.length === 0 ? <p className="rounded-md border border-dashed border-[#d0d5dd] p-6 text-center text-xs text-[#667085] md:col-span-2">No fertilizer demand recorded this month.</p> : dashboardData.monthlyDemand.map((item, index) => <div key={item.name} className="flex items-center gap-3 rounded-md bg-[#f9fafb] p-3 dark:bg-gray-800/60"><span className="flex size-7 shrink-0 items-center justify-center rounded-full bg-[#eff4ff] text-xs font-semibold text-[#175cd3]">{index + 1}</span><div className="min-w-0 flex-1"><p className="truncate text-xs font-semibold text-[#344054] dark:text-gray-200">{item.name}</p><p className="mt-1 text-[11px] text-[#667085] dark:text-gray-400">{item.demandQuantity.toLocaleString()} Kg equivalent demanded · {item.onHandQuantity.toLocaleString()} Kg equivalent on hand</p></div><span className={`shrink-0 text-[10px] font-semibold ${item.status === 'Reorder recommended' ? 'text-[#b54708]' : 'text-[#067647]'}`}>{item.status}</span></div>)}
                                </div>
                            </section>
                        )}

                        {role === 'subsidy' && dashboardData?.productTypes && dashboardData.allocations && (
                            <div className="mt-6 grid gap-6 xl:grid-cols-2">
                                <section className="rounded-lg border border-[#eaecf0] bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                                    <div className="flex items-center gap-2 text-sm font-semibold text-[#101828] dark:text-white">
                                        <Database className="size-4 text-[#175cd3]" /> Product types and categories
                                    </div>
                                    <div className="mt-4 space-y-3">
                                        {dashboardData.productTypes.length === 0 ? (
                                            <p className="py-6 text-center text-xs text-[#667085] dark:text-gray-400">No product types are recorded.</p>
                                        ) : (
                                            dashboardData.productTypes.map((product) => (
                                                <div key={product.id} className="rounded-md border border-[#eaecf0] bg-[#f9fafb] p-3 text-xs dark:border-gray-800 dark:bg-gray-800/60">
                                                    <p className="font-semibold text-[#101828] dark:text-white">{product.name}</p>
                                                    <p className="mt-1 text-[#667085] dark:text-gray-400">
                                                        Category: {product.category} · Grade: {product.grade || '—'} · Unit: {product.unit}
                                                    </p>
                                                </div>
                                            ))
                                        )}
                                    </div>
                                </section>

                                <section className="overflow-hidden rounded-lg border border-[#eaecf0] bg-white dark:border-gray-800 dark:bg-gray-900">
                                    <div className="flex items-center gap-2 p-5 text-sm font-semibold text-[#101828] dark:text-white">
                                        <WalletCards className="size-4 text-[#175cd3]" /> Allocation overview
                                    </div>
                                    <div className="overflow-x-auto">
                                        <table className="w-full min-w-[680px] text-left text-xs">
                                            <thead className="bg-[#f9fafb] text-[#667085] dark:bg-gray-800 dark:text-gray-400">
                                                <tr>
                                                    <th className="px-4 py-3">Product</th>
                                                    <th className="px-4 py-3">Category / grade</th>
                                                    <th className="px-4 py-3">Allocated</th>
                                                    <th className="px-4 py-3">Disbursed</th>
                                                    <th className="px-4 py-3">Remaining</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {dashboardData.allocations.map((allocation) => (
                                                    <tr key={allocation.id} className="border-t border-[#eaecf0] text-[#475467] dark:border-gray-800 dark:text-gray-300">
                                                        <td className="px-4 py-3 font-medium text-[#101828] dark:text-white">
                                                            <span className="block">{allocation.commodity_name}</span>
                                                            <span className="text-[10px] text-[#98a2b3]">Quota #{allocation.id}</span>
                                                        </td>
                                                        <td className="px-4 py-3">{allocation.category} / {allocation.grade || '—'}</td>
                                                        <td className="px-4 py-3">{allocation.allocated_qty.toLocaleString(undefined, { maximumFractionDigits: 2 })} {allocation.unit}</td>
                                                        <td className="px-4 py-3">{allocation.disbursed_qty.toLocaleString(undefined, { maximumFractionDigits: 2 })} {allocation.unit}</td>
                                                        <td className="px-4 py-3">{allocation.remaining_qty.toLocaleString(undefined, { maximumFractionDigits: 2 })} {allocation.unit}</td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                        {dashboardData.allocations.length === 0 && (
                                            <p className="p-8 text-center text-sm text-[#667085] dark:text-gray-400">No allocation records are available.</p>
                                        )}
                                    </div>
                                </section>
                            </div>
                        )}
                        {role === 'subsidy' && dashboardData?.newRegisteredFarmers && (
                            <section className="mt-6 rounded-lg border border-[#b2ddff] bg-white p-5 shadow-sm dark:border-blue-900 dark:bg-gray-900">
                                <div className="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                                    <div>
                                        <h2 className="flex items-center gap-2 text-sm font-semibold text-[#101828] dark:text-white"><UserCheck className="size-4 text-[#175cd3]" /> New farmer registrations</h2>
                                        <p className="mt-1 text-xs text-[#667085] dark:text-gray-400">Review profiles and alert farmers who still have missing information.</p>
                                    </div>
                                    <span className="rounded-full bg-[#eff8ff] px-2.5 py-1 text-[10px] font-semibold text-[#175cd3]">{dashboardData.newRegisteredFarmers.filter((farmer) => !farmer.profile_complete).length} incomplete</span>
                                </div>
                                <div className="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                                    {dashboardData.newRegisteredFarmers.length === 0 ? <p className="rounded-md border border-dashed border-[#d0d5dd] p-6 text-center text-xs text-[#667085] md:col-span-2 xl:col-span-3">No new farmer registrations require review.</p> : dashboardData.newRegisteredFarmers.map((farmer) => <div key={farmer.id} className="rounded-md border border-[#eaecf0] bg-[#f9fafb] p-3 dark:border-gray-800 dark:bg-gray-800/60"><div className="flex items-start justify-between gap-2"><p className="text-sm font-semibold text-[#101828] dark:text-white">{farmer.full_name}</p><span className={`rounded-full px-2 py-1 text-[10px] font-semibold ${farmer.profile_complete ? 'bg-[#ecfdf3] text-[#067647]' : 'bg-[#fff1f0] text-[#b42318]'}`}>{farmer.profile_complete ? 'Profile complete' : 'Profile incomplete'}</span></div><p className="mt-1 text-xs text-[#667085] dark:text-gray-400">{farmer.phone || 'No phone provided'} · {farmer.zone_name || 'No zone assigned'}</p>{!farmer.profile_complete && <><p className="mt-2 text-[11px] text-[#b42318]">Missing: {farmer.missing_fields.join(', ')}</p><Link as="button" method="post" href={route('farmers.profile-reminder', { farmer: farmer.id })} className="mt-3 inline-flex rounded-md border border-[#fecdca] bg-white px-3 py-1.5 text-xs font-semibold text-[#b42318] hover:bg-[#fff5f4]">Alert farmer to complete profile</Link></>}<p className="mt-2 text-[11px] text-[#98a2b3] dark:text-gray-500">Registered {new Date(farmer.created_at).toLocaleDateString()}</p></div>)}
                                </div>
                            </section>
                        )}

                        {/* Panels section */}
                        {(role === 'inventory' || role === 'field_operations') && dashboardData?.alerts ? (
                            <div className="mt-6 grid gap-6 xl:grid-cols-2">
                                <section className="rounded-lg border border-[#eaecf0] bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                                    <div className="flex items-center gap-2 text-sm font-semibold text-[#101828] dark:text-white">
                                        <AlertTriangle className="size-4 text-[#b54708]" /> Critical alerts
                                    </div>
                                    <div className="mt-4 space-y-3">
                                        {dashboardData.alerts.length === 0 ? <p className="py-6 text-center text-xs text-[#667085]">No critical alerts. Operations are within current thresholds.</p> : dashboardData.alerts.map((alert, index) => (
                                            <div key={`${alert.title}-${index}`} className={`rounded-md border p-3 text-xs ${alert.tone === 'critical' ? 'border-[#fecdca] bg-[#fff5f4]' : 'border-[#fedf89] bg-[#fffaeb]'}`}>
                                                <p className="font-semibold text-[#344054]">{alert.title}</p>
                                                <p className="mt-1 text-[#667085]">{alert.detail}</p>
                                            </div>
                                        ))}
                                    </div>
                                </section>
                                <section className="rounded-lg border border-[#eaecf0] bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                                    <div className="flex items-center gap-2 text-sm font-semibold text-[#101828] dark:text-white">
                                        <Truck className="size-4 text-[#175cd3]" /> Distribution readiness
                                    </div>
                                    <p className="mt-4 text-sm leading-6 text-[#667085]">Use the fulfillment KPI and alert queue to prioritize farmer allocations, dispatches, and depot replenishment before they become service failures.</p>
                                    <Link href={route(role === 'inventory' ? 'inventory-warehouses' : role === 'field_operations' || role === 'subsidy' ? 'field-activities.index' : 'farmer-management-dashboard')} className="mt-4 inline-flex text-xs font-semibold text-[#175cd3] hover:underline">Open operational workspace →</Link>
                                </section>
                            </div>
                        ) : role === 'hr' && dashboardData ? (
                            <div className="mt-6 grid gap-6 xl:grid-cols-2">
                                {/* Pending Leave Requests Panel */}
                                <section className="rounded-lg border border-[#eaecf0] bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                                    <div className="flex items-center justify-between text-sm font-semibold text-[#101828] dark:text-white">
                                        <div className="flex items-center gap-2">
                                            <span className="flex size-8 items-center justify-center rounded-md bg-[#f4f3ff] text-[#6938ef] dark:bg-gray-800 dark:text-purple-400">
                                                <CalendarClock className="size-4" />
                                            </span>
                                            Pending Leave Requests ({dashboardData.pendingLeaveRequests?.length ?? 0})
                                        </div>
                                        <Link
                                            href={route('hr-attendance-leave')}
                                            className="text-xs font-semibold text-[#175cd3] hover:underline dark:text-blue-400"
                                        >
                                            View all &rarr;
                                        </Link>
                                    </div>
                                    <div className="mt-4 space-y-3">
                                        {!dashboardData.pendingLeaveRequests || dashboardData.pendingLeaveRequests.length === 0 ? (
                                            <p className="py-4 text-center text-xs text-[#667085] dark:text-gray-400">
                                                No pending leave requests at this time.
                                            </p>
                                        ) : (
                                            dashboardData.pendingLeaveRequests.map((leave) => (
                                                <div
                                                    key={leave.id}
                                                    className="flex flex-col justify-between gap-3 rounded-md border border-[#eaecf0] bg-[#f9fafb] p-3 text-xs sm:flex-row sm:items-center dark:border-gray-800 dark:bg-gray-800/60"
                                                >
                                                    <div>
                                                        <p className="font-semibold text-[#101828] dark:text-white">
                                                            {leave.employee_name} ({leave.employee_code})
                                                        </p>
                                                        <p className="mt-0.5 text-[#667085] capitalize dark:text-gray-400">
                                                            {leave.leave_type} Leave: {leave.start_date} to {leave.end_date}
                                                        </p>
                                                        {leave.reason && (
                                                            <p className="mt-1 text-[11px] text-[#98a2b3] italic dark:text-gray-400">
                                                                &quot;{leave.reason}&quot;
                                                            </p>
                                                        )}
                                                    </div>
                                                    <div className="flex shrink-0 items-center gap-2">
                                                        <button
                                                            type="button"
                                                            disabled={reviewingLeaveId === leave.id}
                                                            onClick={() => handleReviewLeave(leave.id, 'approved')}
                                                            className="flex items-center gap-1 rounded bg-[#067647] px-2 py-1 text-[10px] font-bold text-white hover:bg-[#05603a] disabled:opacity-60"
                                                        >
                                                            <CheckCircle2 className="size-3" /> {reviewingLeaveId === leave.id ? '...' : 'Approve'}
                                                        </button>
                                                        <button
                                                            type="button"
                                                            disabled={reviewingLeaveId === leave.id}
                                                            onClick={() => handleReviewLeave(leave.id, 'rejected')}
                                                            className="flex items-center gap-1 rounded bg-[#b42318] px-2 py-1 text-[10px] font-bold text-white hover:bg-[#912015] disabled:opacity-60"
                                                        >
                                                            <XCircle className="size-3" /> {reviewingLeaveId === leave.id ? '...' : 'Reject'}
                                                        </button>
                                                    </div>
                                                </div>
                                            ))
                                        )}
                                    </div>
                                </section>

                                {/* Upcoming Schedules Panel */}
                                <section className="rounded-lg border border-[#eaecf0] bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                                    <div className="flex items-center justify-between text-sm font-semibold text-[#101828] dark:text-white">
                                        <div className="flex items-center gap-2">
                                            <span className="flex size-8 items-center justify-center rounded-md bg-[#eff4ff] text-[#175cd3] dark:bg-gray-800 dark:text-blue-400">
                                                <Clock className="size-4" />
                                            </span>
                                            Upcoming Employee Schedules
                                        </div>
                                        <Link
                                            href={route('hr-workforce')}
                                            className="text-xs font-semibold text-[#175cd3] hover:underline dark:text-blue-400"
                                        >
                                            Shift Scheduler &rarr;
                                        </Link>
                                    </div>
                                    <div className="mt-4 space-y-3">
                                        {!dashboardData.upcomingSchedules || dashboardData.upcomingSchedules.length === 0 ? (
                                            <p className="py-4 text-center text-xs text-[#667085] dark:text-gray-400">
                                                No upcoming schedules created.
                                            </p>
                                        ) : (
                                            dashboardData.upcomingSchedules.map((sch) => (
                                                <div
                                                    key={sch.id}
                                                    className="flex items-center justify-between rounded-md border border-[#eaecf0] bg-[#f9fafb] p-3 text-xs dark:border-gray-800 dark:bg-gray-800/60"
                                                >
                                                    <div>
                                                        <p className="font-semibold text-[#101828] dark:text-white">
                                                            {sch.employee_name} ({sch.employee_code})
                                                        </p>
                                                        <p className="mt-0.5 text-[#667085] capitalize dark:text-gray-400">
                                                            {sch.shift_type} Shift · {sch.shift_date}
                                                        </p>
                                                    </div>
                                                    <span className="rounded bg-[#eff4ff] px-2 py-1 text-[10px] font-semibold text-[#175cd3] dark:bg-blue-950 dark:text-blue-300">
                                                        {sch.zone_name || 'All Zones'}
                                                    </span>
                                                </div>
                                            ))
                                        )}
                                    </div>
                                </section>

                                {/* Workforce Activity */}
                                <section className="rounded-lg border border-[#eaecf0] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)] dark:border-gray-800 dark:bg-gray-900">
                                    <div className="flex items-center gap-2 text-sm font-semibold text-[#101828] dark:text-white">
                                        <span className="flex size-8 items-center justify-center rounded-md bg-[#eff4ff] text-[#175cd3] dark:bg-gray-800 dark:text-blue-400">
                                            <Activity className="size-4" />
                                        </span>
                                        Workforce activity
                                    </div>
                                    <div className="mt-4 space-y-3">
                                        {dashboardData.recentActivity.map((act) => (
                                            <div
                                                key={act.id}
                                                className="flex items-start justify-between rounded-md border border-[#eaecf0] bg-[#f9fafb] p-3 text-xs dark:border-gray-800 dark:bg-gray-800/60"
                                            >
                                                <div>
                                                    <p className="font-semibold text-[#101828] dark:text-white">{act.action.replace(/_/g, ' ')}</p>
                                                    <p className="mt-1 text-[#667085] dark:text-gray-400">
                                                        {act.target_type} ({act.target_id}) • By {act.user_name || 'HR Admin'}
                                                    </p>
                                                </div>
                                                <span className="text-[10px] text-[#98a2b3] dark:text-gray-400">
                                                    {new Date(act.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                                                </span>
                                            </div>
                                        ))}
                                    </div>
                                </section>

                                {/* Field Operations */}
                                <section className="rounded-lg border border-[#eaecf0] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)] dark:border-gray-800 dark:bg-gray-900">
                                    <div className="flex items-center gap-2 text-sm font-semibold text-[#101828] dark:text-white">
                                        <span className="flex size-8 items-center justify-center rounded-md bg-[#f4f3ff] text-[#6938ef] dark:bg-gray-800 dark:text-purple-400">
                                            <MapPinned className="size-4" />
                                        </span>
                                        Field operations & zone allocation
                                    </div>
                                    <div className="mt-4 space-y-3">
                                        {fieldOperations.slice((fieldOperationsPage - 1) * fieldOperationsPageSize, fieldOperationsPage * fieldOperationsPageSize).map((zone) => (
                                            <div
                                                key={zone.id}
                                                className="flex items-center justify-between rounded-md border border-[#eaecf0] bg-[#f9fafb] p-3 text-xs dark:border-gray-800 dark:bg-gray-800/60"
                                            >
                                                <div>
                                                    <p className="font-semibold text-[#101828] dark:text-white">{zone.name}</p>
                                                    <p className="mt-1 text-[#667085] dark:text-gray-400">{zone.zone_group || 'Field Region'}</p>
                                                </div>
                                                <span className="rounded-full bg-[#eff4ff] px-2.5 py-1 text-xs font-semibold text-[#175cd3] dark:bg-blue-950 dark:text-blue-300">
                                                    {zone.staff_count} Staff Assigned
                                                </span>
                                            </div>
                                        ))}
                                    </div>
                                    {fieldOperations.length > fieldOperationsPageSize && (
                                        <div className="mt-4 flex items-center justify-between border-t border-[#eaecf0] pt-3 text-xs dark:border-gray-800">
                                            <span className="text-[#667085] dark:text-gray-400">Page {fieldOperationsPage} of {fieldOperationsPageCount}</span>
                                            <div className="flex gap-2">
                                                <button type="button" onClick={() => setFieldOperationsPage((page) => Math.max(1, page - 1))} disabled={fieldOperationsPage === 1} className="rounded-md border border-[#d0d5dd] px-2.5 py-1.5 font-medium disabled:opacity-40 dark:border-gray-700">Previous</button>
                                                <button type="button" onClick={() => setFieldOperationsPage((page) => Math.min(fieldOperationsPageCount, page + 1))} disabled={fieldOperationsPage === fieldOperationsPageCount} className="rounded-md border border-[#d0d5dd] px-2.5 py-1.5 font-medium disabled:opacity-40 dark:border-gray-700">Next</button>
                                            </div>
                                        </div>
                                    )}
                                </section>
                            </div>
                        ) : role === 'subsidy' ? null : (
                            <div className="mt-6 grid gap-6 xl:grid-cols-2">
                                {content.panels.map((title, index) => (
                                    <EmptyPanel key={title} title={title} icon={[Warehouse, Database, ShieldCheck][index]} />
                                ))}
                            </div>
                        )}
                    </main>
                </div>
            </div>

            {/* Staffing Action Modal */}
            {showActionModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-md rounded-lg border border-transparent bg-white p-6 shadow-xl dark:border-gray-800 dark:bg-gray-900">
                        <div className="flex items-center justify-between border-b border-[#eaecf0] pb-3 dark:border-gray-800">
                            <h2 className="text-lg font-semibold text-[#101828] dark:text-white">Create Staffing Action</h2>
                            <button
                                type="button"
                                onClick={() => setShowActionModal(false)}
                                className="text-[#667085] hover:text-[#101828] dark:text-gray-400 dark:hover:text-white"
                            >
                                <X className="size-5" />
                            </button>
                        </div>
                        <form onSubmit={handleCreateAction} className="mt-4 space-y-4">
                            <div>
                                <label className="block text-xs font-semibold text-[#344054] dark:text-gray-300">Action Title</label>
                                <input
                                    type="text"
                                    required
                                    value={actionData.title}
                                    onChange={(e) => setActionData('title', e.target.value)}
                                    placeholder="e.g. Dispatch 4 Field Officers to Zone 1"
                                    className="mt-1 w-full rounded-md border border-[#d0d5dd] bg-white p-2 text-xs text-[#101828] outline-none focus:border-[#175cd3] dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                />
                                {actionErrors.title && <p className="mt-1 text-xs text-red-600">{actionErrors.title}</p>}
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-[#344054] dark:text-gray-300">Action Type</label>
                                <select
                                    value={actionData.action_type}
                                    onChange={(e) => setActionData('action_type', e.target.value)}
                                    className="mt-1 w-full rounded-md border border-[#d0d5dd] bg-white p-2 text-xs text-[#101828] outline-none focus:border-[#175cd3] dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                >
                                    <option value="dispatch">Field Dispatch</option>
                                    <option value="transfer">Zone Transfer</option>
                                    <option value="compliance_check">Compliance Check</option>
                                    <option value="onboarding">Staff Onboarding</option>
                                </select>
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-[#344054] dark:text-gray-300">Target Zone (Optional)</label>
                                <select
                                    value={actionData.zone_id}
                                    onChange={(e) => setActionData('zone_id', e.target.value)}
                                    className="mt-1 w-full rounded-md border border-[#d0d5dd] bg-white p-2 text-xs text-[#101828] outline-none focus:border-[#175cd3] dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                >
                                    <option value="">Select Zone</option>
                                    {dashboardData?.zones.map((z) => (
                                        <option key={z.id} value={z.id}>
                                            {z.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-[#344054] dark:text-gray-300">Details / Instructions</label>
                                <textarea
                                    value={actionData.details}
                                    onChange={(e) => setActionData('details', e.target.value)}
                                    placeholder="Add operational details..."
                                    className="mt-1 h-20 w-full rounded-md border border-[#d0d5dd] bg-white p-2 text-xs text-[#101828] outline-none focus:border-[#175cd3] dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                />
                            </div>
                            <div className="flex justify-end gap-2 border-t border-[#eaecf0] pt-2 dark:border-gray-800">
                                <button
                                    type="button"
                                    onClick={() => setShowActionModal(false)}
                                    className="rounded-md border border-[#d0d5dd] px-4 py-2 text-xs font-medium text-[#344054] hover:bg-[#f9fafb] dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    disabled={actionProcessing}
                                    className="rounded-md bg-[#175cd3] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1849a9]"
                                >
                                    {actionProcessing ? 'Saving...' : 'Submit Action'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </>
    );
}

function normalizeMetric(label: string, rawValue: number | string): { label: string; value: number; suffix: string } {
    const match = String(rawValue).match(/^(-?[\d,.]+)\s*(.*)$/);

    return {
        label,
        value: match ? Number(match[1].replaceAll(',', '')) : 0,
        suffix: match?.[2] ?? '',
    };
}
