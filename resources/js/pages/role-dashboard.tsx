import { useState } from 'react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    Activity,
    CalendarClock,
    CheckCircle2,
    CircleAlert,
    Clock,
    Database,
    FileText,
    LogIn,
    LogOut,
    MapPinned,
    Plus,
    ShieldCheck,
    Sparkles,
    UserCheck,
    UsersRound,
    Warehouse,
    X,
    XCircle,
} from 'lucide-react';

import WorkspaceSidebar from '@/components/workspace-sidebar';
import WorkspaceHeader from '@/components/workspace-header';
import PowerBiReport from '@/components/power-bi-report';
import { type SharedData } from '@/types';

type Role = 'inventory' | 'sales' | 'finance' | 'hr' | 'subsidy';

type DashboardData = {
    metrics: {
        workforceRoster: number;
        fieldReadiness: number;
        attendanceActivity: number;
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
    zones: Array<{ id: number; name: string; zone_no: number }>;
    depots: Array<{ id: number; name: string; code: string }>;
};

const dashboardContent: Record<Role, { title: string; description: string; metrics: string[]; panels: string[] }> = {
    subsidy: {
        title: 'Farmer management dashboard',
        description:
            'Coordinate farmer registration, field verification, subsidy eligibility, and fertilizer condition visibility for field operations.',
        metrics: ['Registered farmers', 'Verification queue', 'Subsidy readiness', 'Fertilizer condition'],
        panels: ['Farmer verification activity', 'Subsidy and voucher workflow', 'Fertilizer condition overview'],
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

function EmptyPanel({ title, icon: Icon }: { title: string; icon: typeof Database }) {
    return (
        <section className="rounded-lg border border-[#eaecf0] dark:border-gray-800 bg-white dark:bg-gray-900 p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
            <div className="flex items-center gap-2 text-sm font-semibold text-[#101828] dark:text-white">
                <span className="flex size-8 items-center justify-center rounded-md bg-[#eff4ff] dark:bg-gray-800 text-[#175cd3] dark:text-blue-400">
                    <Icon className="size-4" />
                </span>
                {title}
            </div>
            <div className="mt-5 flex min-h-44 flex-col items-center justify-center rounded-md border border-dashed border-[#d0d5dd] dark:border-gray-700 bg-[#fbfcfe] dark:bg-gray-800/40 px-5 text-center">
                <span className="size-2 rounded-full bg-[#b2ddff]" />
                <p className="mt-3 text-sm font-medium text-[#475467] dark:text-gray-300">No records loaded</p>
                <p className="mt-1 max-w-sm text-xs leading-5 text-[#98a2b3] dark:text-gray-400">
                    This workspace will populate when its database and analytics API connections are available.
                </p>
            </div>
        </section>
    );
}

export default function RoleDashboard({ role, dashboardData }: { role: Role; dashboardData?: DashboardData }) {
    const { flash } = usePage<SharedData & { flash?: { success?: string; error?: string } }>().props;
    const content = dashboardContent[role];
    const attendanceSummary = dashboardData?.metrics.attendanceSummary;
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
            value: dashboardData?.metrics.workforceRoster ?? 0,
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

    const [showActionModal, setShowActionModal] = useState(false);
    const [reviewingLeaveId, setReviewingLeaveId] = useState<number | null>(null);
    const [clocking, setClocking] = useState(false);
    const [autoRecording, setAutoRecording] = useState(false);
    const { data: actionData, setData: setActionData, post: postAction, processing: actionProcessing, reset: resetAction, errors: actionErrors } = useForm({
        title: '',
        action_type: 'dispatch',
        zone_id: '',
        details: '',
    });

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
                className={`${role === 'hr' ? 'hr-interface ' : ''}min-h-screen bg-[#f6f8fb] dark:bg-gray-950 text-[#101828] dark:text-gray-100 transition-colors`}
            >
                <WorkspaceHeader />

                <div className="lg:grid lg:grid-cols-[232px_minmax(0,1fr)]">
                    <WorkspaceSidebar />
                    <main className="min-w-0 p-4 sm:p-6 lg:p-8">
                        {flash?.success && (
                            <div className="mb-4 flex items-center gap-2 rounded-md border border-[#abefc6] dark:border-emerald-800 bg-[#ecfdf3] dark:bg-emerald-950/80 p-4 text-sm font-medium text-[#067647] dark:text-emerald-300">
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
                                <h1 className="text-2xl font-semibold sm:text-3xl text-[#101828] dark:text-white">{content.title}</h1>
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
                                                ? `Scheduled: ${dashboardData.myTimeClock.shift_type.replace('_', ' ')} shift · `
                                                : ''}
                                            {dashboardData.myTimeClock.clock_in
                                                ? dashboardData.myTimeClock.clock_out
                                                    ? `Clocked in at ${dashboardData.myTimeClock.clock_in} · Clocked out at ${dashboardData.myTimeClock.clock_out}`
                                                    : `Clocked in at ${dashboardData.myTimeClock.clock_in}`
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
                                    return (
                                        <div
                                            key={label}
                                            className="rounded-lg border border-[#eaecf0] dark:border-gray-800 bg-white dark:bg-gray-900 p-4 shadow-[0_1px_2px_rgba(16,24,40,0.04)]"
                                        >
                                            <div className="flex items-start justify-between">
                                                <p className="text-xs font-semibold tracking-wide text-[#667085] dark:text-gray-400 uppercase">{label}</p>
                                                <span className="flex size-8 items-center justify-center rounded-md bg-[#eff4ff] dark:bg-gray-800 text-[#175cd3] dark:text-blue-400">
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
                                        ].map((indicator) => (
                                            <div key={indicator.label} className="rounded-md bg-[#f9fafb] p-3 dark:bg-gray-800/60">
                                                <p className="text-xs text-[#667085] dark:text-gray-400">{indicator.label}</p>
                                                <p className="mt-2 text-lg font-semibold text-[#101828] dark:text-white">{indicator.value}</p>
                                            </div>
                                        ))}
                                    </div>
                                </article>
                            </section>
                        )}

                        <div className="mt-6">
                            <PowerBiReport title={`${content.title} analytics`} />
                        </div>

                        {/* Panels section */}
                        {role === 'hr' && dashboardData ? (
                            <div className="mt-6 grid gap-6 xl:grid-cols-2">
                                {/* Pending Leave Requests Panel */}
                                <section className="rounded-lg border border-[#eaecf0] dark:border-gray-800 bg-white dark:bg-gray-900 p-5 shadow-sm">
                                    <div className="flex items-center justify-between text-sm font-semibold text-[#101828] dark:text-white">
                                        <div className="flex items-center gap-2">
                                            <span className="flex size-8 items-center justify-center rounded-md bg-[#f4f3ff] dark:bg-gray-800 text-[#6938ef] dark:text-purple-400">
                                                <CalendarClock className="size-4" />
                                            </span>
                                            Pending Leave Requests ({dashboardData.pendingLeaveRequests?.length ?? 0})
                                        </div>
                                        <Link href={route('hr-attendance-leave')} className="text-xs font-semibold text-[#175cd3] dark:text-blue-400 hover:underline">
                                            View all &rarr;
                                        </Link>
                                    </div>
                                    <div className="mt-4 space-y-3">
                                        {!dashboardData.pendingLeaveRequests || dashboardData.pendingLeaveRequests.length === 0 ? (
                                            <p className="text-xs text-[#667085] dark:text-gray-400 py-4 text-center">No pending leave requests at this time.</p>
                                        ) : (
                                            dashboardData.pendingLeaveRequests.map((leave) => (
                                                <div key={leave.id} className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-md border border-[#eaecf0] dark:border-gray-800 bg-[#f9fafb] dark:bg-gray-800/60 p-3 text-xs">
                                                    <div>
                                                        <p className="font-semibold text-[#101828] dark:text-white">{leave.employee_name} ({leave.employee_code})</p>
                                                        <p className="mt-0.5 text-[#667085] dark:text-gray-400 capitalize">{leave.leave_type} Leave: {leave.start_date} to {leave.end_date}</p>
                                                        {leave.reason && <p className="mt-1 text-[11px] text-[#98a2b3] dark:text-gray-400 italic">&quot;{leave.reason}&quot;</p>}
                                                    </div>
                                                    <div className="flex items-center gap-2 shrink-0">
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
                                <section className="rounded-lg border border-[#eaecf0] dark:border-gray-800 bg-white dark:bg-gray-900 p-5 shadow-sm">
                                    <div className="flex items-center justify-between text-sm font-semibold text-[#101828] dark:text-white">
                                        <div className="flex items-center gap-2">
                                            <span className="flex size-8 items-center justify-center rounded-md bg-[#eff4ff] dark:bg-gray-800 text-[#175cd3] dark:text-blue-400">
                                                <Clock className="size-4" />
                                            </span>
                                            Upcoming Employee Schedules
                                        </div>
                                        <Link href={route('hr-workforce')} className="text-xs font-semibold text-[#175cd3] dark:text-blue-400 hover:underline">
                                            Shift Scheduler &rarr;
                                        </Link>
                                    </div>
                                    <div className="mt-4 space-y-3">
                                        {!dashboardData.upcomingSchedules || dashboardData.upcomingSchedules.length === 0 ? (
                                            <p className="text-xs text-[#667085] dark:text-gray-400 py-4 text-center">No upcoming schedules created.</p>
                                        ) : (
                                            dashboardData.upcomingSchedules.map((sch) => (
                                                <div key={sch.id} className="flex items-center justify-between rounded-md border border-[#eaecf0] dark:border-gray-800 bg-[#f9fafb] dark:bg-gray-800/60 p-3 text-xs">
                                                    <div>
                                                        <p className="font-semibold text-[#101828] dark:text-white">{sch.employee_name} ({sch.employee_code})</p>
                                                        <p className="mt-0.5 text-[#667085] dark:text-gray-400 capitalize">{sch.shift_type} Shift · {sch.shift_date}</p>
                                                    </div>
                                                    <span className="rounded bg-[#eff4ff] dark:bg-blue-950 px-2 py-1 text-[10px] font-semibold text-[#175cd3] dark:text-blue-300">
                                                        {sch.zone_name || 'All Zones'}
                                                    </span>
                                                </div>
                                            ))
                                        )}
                                    </div>
                                </section>

                                {/* Workforce Activity */}
                                <section className="rounded-lg border border-[#eaecf0] dark:border-gray-800 bg-white dark:bg-gray-900 p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
                                    <div className="flex items-center gap-2 text-sm font-semibold text-[#101828] dark:text-white">
                                        <span className="flex size-8 items-center justify-center rounded-md bg-[#eff4ff] dark:bg-gray-800 text-[#175cd3] dark:text-blue-400">
                                            <Activity className="size-4" />
                                        </span>
                                        Workforce activity
                                    </div>
                                    <div className="mt-4 space-y-3">
                                        {dashboardData.recentActivity.map((act) => (
                                            <div key={act.id} className="flex items-start justify-between rounded-md border border-[#eaecf0] dark:border-gray-800 bg-[#f9fafb] dark:bg-gray-800/60 p-3 text-xs">
                                                <div>
                                                    <p className="font-semibold text-[#101828] dark:text-white">{act.action.replace(/_/g, ' ')}</p>
                                                    <p className="mt-1 text-[#667085] dark:text-gray-400">
                                                        {act.target_type} ({act.target_id}) • By {act.user_name || 'HR Admin'}
                                                    </p>
                                                </div>
                                                <span className="text-[10px] text-[#98a2b3] dark:text-gray-400">{new Date(act.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</span>
                                            </div>
                                        ))}
                                    </div>
                                </section>

                                {/* Field Operations */}
                                <section className="rounded-lg border border-[#eaecf0] dark:border-gray-800 bg-white dark:bg-gray-900 p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
                                    <div className="flex items-center gap-2 text-sm font-semibold text-[#101828] dark:text-white">
                                        <span className="flex size-8 items-center justify-center rounded-md bg-[#f4f3ff] dark:bg-gray-800 text-[#6938ef] dark:text-purple-400">
                                            <MapPinned className="size-4" />
                                        </span>
                                        Field operations & zone allocation
                                    </div>
                                    <div className="mt-4 space-y-3">
                                        {dashboardData.fieldOperations.map((zone) => (
                                            <div key={zone.id} className="flex items-center justify-between rounded-md border border-[#eaecf0] dark:border-gray-800 bg-[#f9fafb] dark:bg-gray-800/60 p-3 text-xs">
                                                <div>
                                                    <p className="font-semibold text-[#101828] dark:text-white">{zone.name}</p>
                                                    <p className="mt-1 text-[#667085] dark:text-gray-400">{zone.zone_group || 'Field Region'}</p>
                                                </div>
                                                <span className="rounded-full bg-[#eff4ff] dark:bg-blue-950 px-2.5 py-1 text-xs font-semibold text-[#175cd3] dark:text-blue-300">
                                                    {zone.staff_count} Staff Assigned
                                                </span>
                                            </div>
                                        ))}
                                    </div>
                                </section>
                            </div>
                        ) : (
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
                    <div className="w-full max-w-md rounded-lg bg-white dark:bg-gray-900 p-6 shadow-xl border border-transparent dark:border-gray-800">
                        <div className="flex items-center justify-between border-b border-[#eaecf0] dark:border-gray-800 pb-3">
                            <h2 className="text-lg font-semibold text-[#101828] dark:text-white">Create Staffing Action</h2>
                            <button type="button" onClick={() => setShowActionModal(false)} className="text-[#667085] dark:text-gray-400 hover:text-[#101828] dark:hover:text-white">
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
                                    className="mt-1 w-full rounded-md border border-[#d0d5dd] dark:border-gray-700 bg-white dark:bg-gray-800 p-2 text-xs text-[#101828] dark:text-white outline-none focus:border-[#175cd3]"
                                />
                                {actionErrors.title && <p className="mt-1 text-xs text-red-600">{actionErrors.title}</p>}
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-[#344054] dark:text-gray-300">Action Type</label>
                                <select
                                    value={actionData.action_type}
                                    onChange={(e) => setActionData('action_type', e.target.value)}
                                    className="mt-1 w-full rounded-md border border-[#d0d5dd] dark:border-gray-700 bg-white dark:bg-gray-800 p-2 text-xs text-[#101828] dark:text-white outline-none focus:border-[#175cd3]"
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
                                    className="mt-1 w-full rounded-md border border-[#d0d5dd] dark:border-gray-700 bg-white dark:bg-gray-800 p-2 text-xs text-[#101828] dark:text-white outline-none focus:border-[#175cd3]"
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
                                    className="mt-1 h-20 w-full rounded-md border border-[#d0d5dd] dark:border-gray-700 bg-white dark:bg-gray-800 p-2 text-xs text-[#101828] dark:text-white outline-none focus:border-[#175cd3]"
                                />
                            </div>
                            <div className="flex justify-end gap-2 pt-2 border-t border-[#eaecf0] dark:border-gray-800">
                                <button
                                    type="button"
                                    onClick={() => setShowActionModal(false)}
                                    className="rounded-md border border-[#d0d5dd] dark:border-gray-700 px-4 py-2 text-xs font-medium text-[#344054] dark:text-gray-300 hover:bg-[#f9fafb] dark:hover:bg-gray-800"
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
