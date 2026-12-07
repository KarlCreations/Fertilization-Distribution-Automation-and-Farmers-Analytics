import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    Activity,
    AlertTriangle,
    Bell,
    BriefcaseBusiness,
    CalendarClock,
    CheckCircle2,
    CircleHelp,
    Clock,
    Database,
    FileText,
    Leaf,
    MapPinned,
    Menu,
    Plus,
    Search,
    ShieldCheck,
    Truck,
    UserCheck,
    UsersRound,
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
    customMetrics?: Array<{ label: string; value: number; suffix: string }>;
    alerts?: Array<{ title: string; detail: string; tone: 'critical' | 'warning' }>;
    monthlyDemand?: Array<{ name: string; demandQuantity: number; onHandQuantity: number; status: string }>;
    productTypes?: Array<{ id: number; name: string; category: string; grade: string | null; unit: string }>;
    allocations?: Array<{
        id: number;
        commodity_id: number;
        commodity_name: string;
        category: string;
        grade: string | null;
        unit: string;
        allocated_qty: number;
        disbursed_qty: number;
        remaining_qty: number;
    }>;
    metrics: {
        workforceRoster: number;
        fieldReadiness: number;
        attendanceActivity: number;
        openStaffingActions: number;
        attendanceSummary?: {
            present: number;
            late: number;
            absent: number;
            onLeave: number;
            restDay?: number;
        };
    };
    presentEmployees?: Array<{
        id: number;
        employee_code: string;
        employee_name: string;
        department: string | null;
        time_in: string | null;
        status: 'present' | 'late';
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
        department: string;
        total: number;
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
        description: 'Track contracts, orders, commodity movement, and commercial activity as connected data becomes available.',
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
                    {role === 'inventory' && <DashboardChart title="Fertilizer demand and available stock" description="Current month's demand compared with stock for the commodities listed in the demand summary." unit="units" series={[{ label: 'Demand' }, { label: 'On hand' }]} data={(data?.monthlyDemand ?? []).map((item) => ({ label: item.name, values: [Number(item.demandQuantity), Number(item.onHandQuantity)] }))} />}
                        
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
        allocatedMt: number;
        disbursedMt: number;
        remainingMt: number;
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
                                    `${financeData.financeAuditEvents.length} recent finance audit events. ${financeData.metrics.remainingMt.toLocaleString()} MT quota remains.`,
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
                                    'Contract value is volume × recorded price and has no currency specified. Quota figures are measured in MT.',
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
                                    Live trade contract and fertilizer quota figures sourced from ERP records.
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
                        <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Finance metrics">
                            {[
                                ['Recorded trade value', number(financeData.metrics.contractValue), 'currency unspecified'],
                                ['Active contracts', String(financeData.metrics.activeContracts), 'ERP contract status'],
                                ['Quota allocated', `${number(financeData.metrics.allocatedMt)} MT`, 'Farmer quota records'],
                                [
                                    'Quota disbursed',
                                    `${number(financeData.metrics.disbursedMt)} MT`,
                                    `${number(financeData.metrics.remainingMt)} MT remaining`,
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
                            <DashboardChart title="Quota fulfillment" description="Total quota quantities across all farmer allocations." type="donut" unit="MT" series={[{ label: 'Quantity' }]} data={[
                                { label: 'Disbursed', values: [Number(financeData.metrics.disbursedMt)] },
                                { label: 'Remaining', values: [Number(financeData.metrics.remainingMt)] },
                            ]} />
                            <DashboardChart title="Trade contract value" description="Recorded value of each contract in the current dashboard view; currency unspecified." series={[{ label: 'Contract value' }]} data={filteredContracts.map((contract) => ({ label: contract.contract_ref, values: [Number(contract.contract_value)] }))} />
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
                                                    <td className="px-4 py-3">{number(Number(quota.allocated_quantity))} MT</td>
                                                    <td className="px-4 py-3">
                                                        {number(Number(quota.allocated_quantity) - Number(quota.disbursed_quantity))} MT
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
                                                        {contract.volume_quantity === null ? '—' : `${number(Number(contract.volume_quantity))} MT`}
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
                            <p className="text-sm text-[#475467]">
                                <span className="font-semibold text-[#101828]">{financeData.financeAuditEvents.length}</span> recent finance audit
                                events available
                            </p>
                            <Link href={route('finance-impact')} className="text-sm font-semibold text-[#175cd3]">
                                Review Financials and audit trail →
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

export default function RoleDashboard({ role, dashboardData, financeData }: { role: Role; dashboardData?: DashboardData; financeData?: FinanceSnapshot }) {
    const { flash } = usePage<SharedData & { flash?: { success?: string } }>().props;
    const content = dashboardContent[role];

    const [showActionModal, setShowActionModal] = useState(false);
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
        router.post(
            route('hr.leave-requests.review', id),
            {
                status,
                admin_notes: status === 'approved' ? 'Approved by HR Manager from dashboard.' : 'Rejected from dashboard.',
            },
            { preserveScroll: true },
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

                        <div className="mb-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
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
                                <button
                                    type="button"
                                    onClick={() => setShowActionModal(true)}
                                    className="flex h-9 items-center gap-2 rounded-md bg-[#175cd3] px-3 text-sm font-semibold text-white hover:bg-[#1849a9]"
                                >
                                    <Plus className="size-4" />
                                    New staffing action
                                </button>
                            )}
                        </div>

                        {/* Top KPI Cards */}
                        <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            {(role === 'inventory' || role === 'subsidy' || role === 'field_operations') && dashboardData?.customMetrics ? (
                                dashboardData.customMetrics.map((metric, index) => (
                                    <div key={metric.label} className="rounded-lg border border-[#eaecf0] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.04)] dark:border-gray-800 dark:bg-gray-900">
                                        <div className="flex items-start justify-between">
                                            <p className="text-xs font-semibold tracking-wide text-[#667085] uppercase dark:text-gray-400">{metric.label}</p>
                                            <span className="flex size-8 items-center justify-center rounded-md bg-[#eff4ff] text-[#175cd3] dark:bg-gray-800 dark:text-blue-400">
                                                {[Warehouse, Truck, Activity, Database][index] && (() => { const Icon = [Warehouse, Truck, Activity, Database][index]; return <Icon className="size-4" />; })()}
                                            </span>
                                        </div>
                                        <p className="mt-3 text-2xl font-semibold text-[#101828] dark:text-white">{metric.value.toLocaleString()}{metric.suffix}</p>
                                        <p className="mt-2 text-xs text-[#067647] dark:text-emerald-400">Live from ERP database</p>
                                    </div>
                                ))
                            ) : role === 'hr' && dashboardData ? (
                                <>
                                    <div className="rounded-lg border border-[#eaecf0] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.04)] dark:border-gray-800 dark:bg-gray-900">
                                        <div className="flex items-start justify-between">
                                            <p className="text-xs font-semibold tracking-wide text-[#667085] uppercase dark:text-gray-400">
                                                WORKFORCE ROSTER
                                            </p>
                                            <span className="flex size-8 items-center justify-center rounded-md bg-[#eff4ff] text-[#175cd3] dark:bg-gray-800 dark:text-blue-400">
                                                <UsersRound className="size-4" />
                                            </span>
                                        </div>
                                        <p className="mt-3 text-2xl font-semibold text-[#101828] dark:text-white">
                                            {dashboardData.metrics.workforceRoster}
                                        </p>
                                        <p className="mt-2 text-xs text-[#067647] dark:text-emerald-400">Live from ERP database</p>
                                    </div>

                                    <div className="rounded-lg border border-[#eaecf0] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.04)] dark:border-gray-800 dark:bg-gray-900">
                                        <div className="flex items-start justify-between">
                                            <p className="text-xs font-semibold tracking-wide text-[#667085] uppercase dark:text-gray-400">
                                                FIELD READINESS
                                            </p>
                                            <span className="flex size-8 items-center justify-center rounded-md bg-[#f4f3ff] text-[#6938ef] dark:bg-gray-800 dark:text-purple-400">
                                                <MapPinned className="size-4" />
                                            </span>
                                        </div>
                                        <p className="mt-3 text-2xl font-semibold text-[#101828] dark:text-white">
                                            {dashboardData.metrics.fieldReadiness} Assigned
                                        </p>
                                        <p className="mt-2 text-xs text-[#175cd3] dark:text-blue-400">Zones & depots active</p>
                                    </div>

                                    <div className="rounded-lg border border-[#eaecf0] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.04)] dark:border-gray-800 dark:bg-gray-900">
                                        <div className="flex items-start justify-between">
                                            <p className="text-xs font-semibold tracking-wide text-[#667085] uppercase dark:text-gray-400">
                                                ATTENDANCE SUMMARY
                                            </p>
                                            <span className="flex size-8 items-center justify-center rounded-md bg-[#ecfdf3] text-[#067647] dark:bg-gray-800 dark:text-emerald-400">
                                                <UserCheck className="size-4" />
                                            </span>
                                        </div>
                                        <p className="mt-3 text-2xl font-semibold text-[#101828] dark:text-white">
                                            {dashboardData.metrics.attendanceSummary?.present ?? 0} Present
                                        </p>
                                        <p className="mt-2 text-xs text-[#667085] dark:text-gray-400">
                                            Late: {dashboardData.metrics.attendanceSummary?.late ?? 0} | Absent:{' '}
                                            {dashboardData.metrics.attendanceSummary?.absent ?? 0} | Leave:{' '}
                                            {dashboardData.metrics.attendanceSummary?.onLeave ?? 0} | Rest day:{' '}
                                            {dashboardData.metrics.attendanceSummary?.restDay ?? 0}
                                        </p>
                                    </div>

                                    <div className="rounded-lg border border-[#eaecf0] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.04)] dark:border-gray-800 dark:bg-gray-900">
                                        <div className="flex items-start justify-between">
                                            <p className="text-xs font-semibold tracking-wide text-[#667085] uppercase dark:text-gray-400">
                                                OPEN STAFFING ACTIONS
                                            </p>
                                            <span className="flex size-8 items-center justify-center rounded-md bg-[#fffaeb] text-[#b54708] dark:bg-gray-800 dark:text-amber-400">
                                                <FileText className="size-4" />
                                            </span>
                                        </div>
                                        <p className="mt-3 text-2xl font-semibold text-[#101828] dark:text-white">
                                            {dashboardData.metrics.openStaffingActions}
                                        </p>
                                        <p className="mt-2 text-xs text-[#b54708] dark:text-amber-400">Action required</p>
                                    </div>
                                </>
                            ) : (
                                content.metrics.map((label, index) => {
                                    const Icon = metricIcons[index];
                                    return (
                                        <div
                                            key={label}
                                            className="rounded-lg border border-[#eaecf0] bg-white p-4 shadow-[0_1px_2px_rgba(16,24,40,0.04)] dark:border-gray-800 dark:bg-gray-900"
                                        >
                                            <div className="flex items-start justify-between">
                                                <p className="text-xs font-semibold tracking-wide text-[#667085] uppercase dark:text-gray-400">
                                                    {label}
                                                </p>
                                                <span className="flex size-8 items-center justify-center rounded-md bg-[#eff4ff] text-[#175cd3] dark:bg-gray-800 dark:text-blue-400">
                                                    <Icon className="size-4" />
                                                </span>
                                            </div>
                                            <div className="mt-5 h-7 w-24 animate-pulse rounded bg-[#eef2f6] dark:bg-gray-800" />
                                            <p className="mt-3 text-xs text-[#98a2b3] dark:text-gray-400">Awaiting data connection</p>
                                        </div>
                                    );
                                })
                            )}
                        </section>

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
                                    {dashboardData.monthlyDemand.length === 0 ? <p className="rounded-md border border-dashed border-[#d0d5dd] p-6 text-center text-xs text-[#667085] md:col-span-2">No fertilizer demand recorded this month.</p> : dashboardData.monthlyDemand.map((item, index) => <div key={item.name} className="flex items-center gap-3 rounded-md bg-[#f9fafb] p-3 dark:bg-gray-800/60"><span className="flex size-7 shrink-0 items-center justify-center rounded-full bg-[#eff4ff] text-xs font-semibold text-[#175cd3]">{index + 1}</span><div className="min-w-0 flex-1"><p className="truncate text-xs font-semibold text-[#344054] dark:text-gray-200">{item.name}</p><p className="mt-1 text-[11px] text-[#667085] dark:text-gray-400">{item.demandQuantity.toLocaleString()} units demanded · {item.onHandQuantity.toLocaleString()} on hand</p></div><span className={`shrink-0 text-[10px] font-semibold ${item.status === 'Reorder recommended' ? 'text-[#b54708]' : 'text-[#067647]'}`}>{item.status}</span></div>)}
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
                                                            onClick={() => handleReviewLeave(leave.id, 'approved')}
                                                            className="flex items-center gap-1 rounded bg-[#067647] px-2 py-1 text-[10px] font-bold text-white hover:bg-[#05603a]"
                                                        >
                                                            <CheckCircle2 className="size-3" /> Approve
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => handleReviewLeave(leave.id, 'rejected')}
                                                            className="flex items-center gap-1 rounded bg-[#b42318] px-2 py-1 text-[10px] font-bold text-white hover:bg-[#912015]"
                                                        >
                                                            <XCircle className="size-3" /> Reject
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
