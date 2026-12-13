import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import {
    CalendarDays,
    Check,
    ChevronDown,
    ClipboardCheck,
    ClipboardList,
    Plus,
    RefreshCw,
    Search,
    Users,
    X,
} from 'lucide-react';
import WorkspaceSidebar from '@/components/workspace-sidebar';
import WorkspaceHeader from '@/components/workspace-header';
import ListPagination, { DEFAULT_PAGE_SIZE } from '@/components/list-pagination';

type Farmer = {
    id: number;
    full_name: string;
    national_id: string;
    zone_id: number | null;
};

type Employee = {
    id: number;
    name: string;
    role: 'field_operations' | 'field_operations_staff';
    zone_id: number | null;
    is_active: boolean;
};

type Activity = {
    id: number;
    farmer_id: number;
    farmer_name: string;
    national_id: string;
    zone_name: string | null;
    assigned_employee_id: number | null;
    assigned_employee_name: string | null;
    activity_type: string;
    lot_title: string | null;
    farm_photo_path: string | null;
    crop_type: string | null;
    farm_area_hectares: number | null;
    farm_latitude: number | null;
    farm_longitude: number | null;
    scheduled_at: string | null;
    status: string;
    inspection_notes: string | null;
    result: string | null;
    season_progress: number | null;
    completed_at: string | null;
};
type EditRequest = { id: number; activity_id: number; inspection_notes: string | null; result: string | null; season_progress: number | null; status: string; requested_by_name: string };

type Props = {
    activities: Activity[];
    farmers: Farmer[];
    employees: Employee[];
    canManageAssignments: boolean;
    canUpdateActivities: boolean;
    period: 'week' | 'month';
    editRequests?: EditRequest[];
};

const activityLabels: Record<string, string> = {
    farmer_verification: 'Farmer Verification',
    farm_inspection: 'Farm Inspection',
    field_visit: 'Field Visit',
};

const statusStyles: Record<string, string> = {
    pending: 'bg-amber-50 text-amber-700',
    in_progress: 'bg-blue-50 text-blue-700',
    completed: 'bg-green-50 text-green-700',
    cancelled: 'bg-gray-100 text-gray-600',
};

const inputClass =
    'w-full rounded-lg border border-[#d0e0d5] bg-white px-3 py-2.5 text-sm text-[#173b2b] outline-none transition focus:border-[#176b45] focus:ring-2 focus:ring-[#176b45]/10';

function normalizeSearch(value: string | null | undefined): string {
    return (value ?? '').trim().toLowerCase();
}

type DropdownOption = {
    value: string;
    label: string;
    detail?: string;
};

function SearchableDropdown({
    id,
    label,
    placeholder,
    searchPlaceholder,
    emptyOptionLabel,
    options,
    value,
    onChange,
}: {
    id: string;
    label: string;
    placeholder: string;
    searchPlaceholder: string;
    emptyOptionLabel: string;
    options: DropdownOption[];
    value: string;
    onChange: (value: string) => void;
}) {
    const [query, setQuery] = useState('');
    const [isOpen, setIsOpen] = useState(false);
    const dropdownRef = useRef<HTMLDivElement>(null);
    const selectedOption = options.find((option) => option.value === value);
    const normalizedQuery = normalizeSearch(query);
    const filteredOptions = options.filter((option) =>
        normalizeSearch(`${option.label} ${option.detail ?? ''}`).includes(normalizedQuery),
    );

    useEffect(() => {
        function closeWhenClickedOutside(event: PointerEvent) {
            if (event.target instanceof Node && !dropdownRef.current?.contains(event.target)) {
                setIsOpen(false);
            }
        }

        function closeOnEscape(event: KeyboardEvent) {
            if (event.key === 'Escape') {
                setIsOpen(false);
            }
        }

        document.addEventListener('pointerdown', closeWhenClickedOutside);
        document.addEventListener('keydown', closeOnEscape);

        return () => {
            document.removeEventListener('pointerdown', closeWhenClickedOutside);
            document.removeEventListener('keydown', closeOnEscape);
        };
    }, []);

    function selectOption(nextValue: string) {
        onChange(nextValue);
        setQuery('');
        setIsOpen(false);
    }

    return (
        <div ref={dropdownRef} className="relative">
            <button
                type="button"
                id={id}
                aria-label={label}
                aria-haspopup="listbox"
                aria-expanded={isOpen}
                aria-controls={`${id}-options-list`}
                onClick={() => {
                    setIsOpen((open) => !open);
                    setQuery('');
                }}
                className={`${inputClass} flex items-center justify-between gap-2 text-left`}
            >
                <span className={selectedOption || !value ? '' : 'text-[#98a2b3]'}>
                    {selectedOption?.label ?? (value ? placeholder : emptyOptionLabel)}
                </span>
                <ChevronDown aria-hidden="true" className={`size-4 shrink-0 text-[#667085] transition-transform ${isOpen ? 'rotate-180' : ''}`} />
            </button>

            {isOpen && (
                <div
                    id={`${id}-options`}
                    className="absolute top-full left-0 z-50 mt-1 w-full overflow-hidden rounded-lg border border-[#d0e0d5] bg-white shadow-lg"
                >
                    <div className="border-b border-[#eaecf0] p-2">
                        <div className="relative">
                            <Search aria-hidden="true" className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-[#98a2b3]" />
                            <input
                                type="search"
                                aria-label={searchPlaceholder}
                                autoFocus
                                value={query}
                                onChange={(event) => setQuery(event.target.value)}
                                placeholder={searchPlaceholder}
                                className="w-full rounded-md border border-[#d0e0d5] bg-white py-2 pr-3 pl-9 text-sm text-[#173b2b] outline-none focus:border-[#176b45] focus:ring-2 focus:ring-[#176b45]/10"
                            />
                        </div>
                    </div>

                    <div id={`${id}-options-list`} role="listbox" aria-label={`${label} options`} className="max-h-56 overflow-y-auto p-1">
                        <button
                            type="button"
                            role="option"
                            aria-selected={!value}
                            onClick={() => selectOption('')}
                            className="flex w-full cursor-pointer items-center justify-between rounded-md px-3 py-2 text-left text-sm text-[#475467] hover:bg-[#f2f7f3] focus:bg-[#f2f7f3] focus:outline-none"
                        >
                            <span>{emptyOptionLabel}</span>
                            {!value && <Check aria-hidden="true" className="size-4 text-[#176b45]" />}
                        </button>

                        {filteredOptions.map((option) => (
                            <button
                                key={option.value}
                                type="button"
                                role="option"
                                aria-selected={value === option.value}
                                onClick={() => selectOption(option.value)}
                                className="flex w-full cursor-pointer items-center justify-between gap-3 rounded-md px-3 py-2 text-left text-sm text-[#173b2b] hover:bg-[#f2f7f3] focus:bg-[#f2f7f3] focus:outline-none"
                            >
                                <span className="min-w-0">
                                    <span className="block truncate">{option.label}</span>
                                    {option.detail && <span className="mt-0.5 block truncate text-xs text-[#667085]">{option.detail}</span>}
                                </span>
                                {value === option.value && <Check aria-hidden="true" className="size-4 shrink-0 text-[#176b45]" />}
                            </button>
                        ))}

                        {filteredOptions.length === 0 && (
                            <p className="px-3 py-4 text-center text-xs text-[#667085]">No matching results.</p>
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}

export default function FieldActivities({
    activities,
    farmers,
    employees,
    canManageAssignments,
    canUpdateActivities,
    period,
    editRequests = [],
}: Props) {
    const [editingActivity, setEditingActivity] =
        useState<Activity | null>(null);
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');
    const [activitiesPage, setActivitiesPage] = useState(1);
    const [isRequestingEdit, setIsRequestingEdit] = useState(false);
    const [viewingActivity, setViewingActivity] = useState<Activity | null>(null);
    const [viewingRequest, setViewingRequest] = useState<EditRequest | null>(null);

    function changePeriod(nextPeriod: 'week' | 'month') {
        setActivitiesPage(1);
        router.get('/field-activities', { period: nextPeriod }, { preserveState: true, replace: true });
    }

    const scheduleForm = useForm({
        farmer_id: '',
        assigned_employee_id: '',
        activity_type: 'farmer_verification',
        scheduled_at: '',
    });

    const updateForm = useForm({
        status: 'in_progress',
        inspection_notes: '',
        result: '',
        season_progress: '',
        lot_title: '',
        crop_type: '',
        farm_area_hectares: '',
        farm_latitude: '',
        farm_longitude: '',
        farm_photo: null as File | null,
    });

    const editRequestForm = useForm({
        inspection_notes: '',
        result: '',
        season_progress: '',
    });

    const reviewForm = useForm<{ status: 'approved' | 'rejected' }>({
        status: 'approved',
    });

    function scheduleActivity(e: React.FormEvent<HTMLFormElement>) {
        e.preventDefault();

        if (scheduleForm.processing) {
            return;
        }

        scheduleForm.post('/field-activities', {
            preserveScroll: true,
            onSuccess: () => {
                scheduleForm.reset();
                scheduleForm.clearErrors();
            },
        });
    }

    function openUpdate(activity: Activity) {
        if (updateForm.processing || editRequestForm.processing) {
            return;
        }

        updateForm.reset();
        updateForm.clearErrors();
        editRequestForm.reset();
        editRequestForm.clearErrors();
        setEditingActivity(activity);
        setIsRequestingEdit(activity.status === 'completed' && !canManageAssignments);

        const inspectionNotes = activity.inspection_notes ?? '';
        const result = activity.result ?? '';
        const seasonProgress = activity.season_progress?.toString() ?? '';

        updateForm.setData({
            status: activity.status,
            inspection_notes: inspectionNotes,
            result,
            season_progress: seasonProgress,
            lot_title: activity.lot_title ?? '',
            crop_type: activity.crop_type ?? '',
            farm_area_hectares: activity.farm_area_hectares?.toString() ?? '',
            farm_latitude: activity.farm_latitude?.toString() ?? '',
            farm_longitude: activity.farm_longitude?.toString() ?? '',
            farm_photo: null,
        });
        editRequestForm.setData({
            inspection_notes: inspectionNotes,
            result,
            season_progress: seasonProgress,
        });
    }

    function resetUpdateModal() {
        setEditingActivity(null);
        setIsRequestingEdit(false);
        updateForm.reset();
        updateForm.clearErrors();
        editRequestForm.reset();
        editRequestForm.clearErrors();
    }

    function closeUpdateModal() {
        if (updateForm.processing || editRequestForm.processing) {
            return;
        }

        resetUpdateModal();
    }

    function saveUpdate(e: React.FormEvent<HTMLFormElement>) {
        e.preventDefault();

        if (
            !editingActivity ||
            updateForm.processing ||
            editRequestForm.processing
        ) {
            return;
        }

        if (isRequestingEdit) {
            editRequestForm.post(
                `/field-activities/${editingActivity.id}/edit-request`,
                {
                    preserveScroll: true,
                    onSuccess: resetUpdateModal,
                },
            );
            return;
        }

        updateForm.transform((data) => ({ ...data, _method: 'patch' }));
        updateForm.post(`/field-activities/${editingActivity.id}`, {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: resetUpdateModal,
        });
    }

    function reviewEditRequest(status: 'approved' | 'rejected') {
        if (!viewingRequest || reviewForm.processing) {
            return;
        }

        reviewForm.clearErrors();
        reviewForm.transform(() => ({ status }));
        reviewForm.patch(
            route('field-activities.edit-request.review', viewingRequest.id),
            {
                preserveScroll: true,
                onSuccess: () => {
                    setViewingRequest(null);
                    reviewForm.reset();
                },
                onFinish: () => {
                    reviewForm.transform((data) => data);
                },
            },
        );
    }

    function closeReviewRequest() {
        if (reviewForm.processing) {
            return;
        }

        setViewingRequest(null);
        reviewForm.reset();
        reviewForm.clearErrors();
    }

    const pendingCount = activities.filter(
        (activity) => activity.status === 'pending',
    ).length;

    const inProgressCount = activities.filter(
        (activity) => activity.status === 'in_progress',
    ).length;

    const completedCount = activities.filter(
        (activity) => activity.status === 'completed',
    ).length;

    const activityQuery = normalizeSearch(search);
    const filteredActivities = activities.filter((activity) => {
        const searchableValues = [
            activity.farmer_name,
            activity.national_id,
            activity.zone_name ?? '',
            activity.assigned_employee_name ?? '',
            activityLabels[activity.activity_type] ??
                activity.activity_type,
        ];

        const matchesSearch = searchableValues.some((value) =>
            normalizeSearch(value).includes(activityQuery),
        );

        const matchesStatus =
            statusFilter === 'all' || activity.status === statusFilter;

        return matchesSearch && matchesStatus;
    });

    const totalActivityPages = Math.max(
        1,
        Math.ceil(filteredActivities.length / DEFAULT_PAGE_SIZE),
    );
    const currentActivitiesPage = Math.min(
        Math.max(activitiesPage, 1),
        totalActivityPages,
    );
    const paginatedActivities = filteredActivities.slice(
        (currentActivitiesPage - 1) * DEFAULT_PAGE_SIZE,
        currentActivitiesPage * DEFAULT_PAGE_SIZE,
    );
    const metrics = [
        {
            label: 'Total Activities',
            value: activities.length,
            icon: ClipboardList,
            description: 'All recorded activities',
        },
        {
            label: 'Pending',
            value: pendingCount,
            icon: CalendarDays,
            description: 'Awaiting action',
        },
        {
            label: 'In Progress',
            value: inProgressCount,
            icon: RefreshCw,
            description: 'Currently ongoing',
        },
        {
            label: 'Completed',
            value: completedCount,
            icon: ClipboardCheck,
            description: 'Successfully completed',
        },
    ];

    return (
        <>
            <Head title="Field Activities" />

        <div className="min-h-screen bg-[#f5f8f6] dark:bg-gray-950">
            <WorkspaceHeader />

            <div className="flex min-h-screen items-start">
                <WorkspaceSidebar />

                <main className="min-w-0 flex-1 px-4 py-4 sm:px-5 lg:px-6">
                    <div className="mx-auto max-w-[1600px] space-y-4">
                        {/* Page heading */}
                        <header className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p className="text-xs font-semibold uppercase tracking-wider text-[#176b45]">
                                    Subsidy Management / Field Operations
                                </p>

                                <h1 className="mt-1 text-2xl font-bold text-[#173b2b]">
                                    Field Activities
                                </h1>

                                <p className="mt-1 text-sm text-[#667085]">
                                    Schedule farmer visits, assign employees,
                                    and monitor field inspection progress.
                                </p>
                            </div>

                            {canManageAssignments && <button
                                type="button"
                                onClick={() =>
                                    document
                                        .getElementById('schedule-activity')
                                        ?.scrollIntoView({
                                            behavior: 'smooth',
                                            block: 'center',
                                        })
                                }
                                className="inline-flex items-center justify-center gap-2 self-start rounded-lg bg-[#176b45] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#125638] focus:outline-none focus:ring-2 focus:ring-[#176b45]/30"
                            >
                                <Plus className="h-4 w-4" />
                                Schedule Activity
                            </button>}
                        </header>

                        {/* Summary cards */}
                        <section className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                            {metrics.map((metric) => {
                                const Icon = metric.icon;

                                return (
                                    <div
                                        key={metric.label}
                                        className="rounded-xl border border-[#dce8df] bg-white p-4 shadow-sm"
                                    >
                                        <div className="flex items-start justify-between gap-2">
                                            <div>
                                                <p className="text-sm font-medium text-[#667085]">
                                                    {metric.label}
                                                </p>

                                                <p className="mt-2 text-2xl font-bold text-[#176b45]">
                                                    {metric.value}
                                                </p>
                                            </div>

                                            <div className="rounded-lg bg-[#e8f5ec] p-2">
                                                <Icon className="h-5 w-5 text-[#176b45]" />
                                            </div>
                                        </div>

                                        <p className="mt-1 text-xs text-[#667085]">
                                            {metric.description}
                                        </p>
                                    </div>
                                );
                            })}
                        </section>

                        {/* Schedule activity */}
                        {canManageAssignments && editRequests.some((request) => request.status === 'pending') && (
                            <section className="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4">
                                <h2 className="font-semibold text-amber-900">Completed activity edit requests</h2>
                                <div className="mt-3 grid gap-3">
                                    {editRequests.filter((request) => request.status === 'pending').map((request) => (
                                        <div key={request.id} className="flex flex-col gap-3 rounded-lg border border-amber-200 bg-white p-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                                            <div><p className="font-semibold text-[#173b2b]">Activity #{request.activity_id} · {request.requested_by_name}</p><p className="mt-1 text-xs text-[#667085]">{request.result || request.inspection_notes || 'Notes and findings edit requested.'}</p></div>
                                            <button type="button" onClick={() => setViewingRequest(request)} className="rounded-md border border-[#b8d7c2] bg-white px-3 py-1.5 text-xs font-semibold text-[#176b45]">Check</button>
                                        </div>
                                    ))}
                                </div>
                            </section>
                        )}

                        {canManageAssignments && <section
                            id="schedule-activity"
                            className="scroll-mt-4 rounded-xl border border-[#dce8df] bg-white shadow-sm"
                        >
                            <div className="flex items-center gap-3 border-b border-[#e0ebe3] px-4 py-3">
                                <div className="rounded-lg bg-[#e8f5ec] p-2">
                                    <Plus className="h-5 w-5 text-[#176b45]" />
                                </div>

                                <div>
                                    <h2 className="font-semibold text-[#173b2b]">
                                        Schedule a Field Activity
                                    </h2>
                                    <p className="text-xs text-[#667085]">
                                        Choose a farmer, activity type, and
                                        assigned employee.
                                    </p>
                                </div>
                            </div>

                            <form
                                onSubmit={scheduleActivity}
                                className="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-4"
                            >
                                <div>
                                    <label htmlFor="schedule-farmer" className="mb-1.5 block text-sm font-medium text-[#344054]">
                                        Farmer *
                                    </label>

                                    <SearchableDropdown
                                        id="schedule-farmer"
                                        label="Farmer"
                                        placeholder="Select farmer"
                                        searchPlaceholder="Search farmers by name or ID..."
                                        emptyOptionLabel="Select farmer"
                                        options={farmers.map((farmer) => ({
                                            value: String(farmer.id),
                                            label: farmer.full_name,
                                            detail: farmer.national_id,
                                        }))}
                                        value={scheduleForm.data.farmer_id}
                                        onChange={(value) => scheduleForm.setData('farmer_id', value)}
                                    />

                                    {scheduleForm.errors.farmer_id && (
                                        <p className="mt-1 text-xs text-red-600">
                                            {scheduleForm.errors.farmer_id}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label className="mb-1.5 block text-sm font-medium text-[#344054]">
                                        Activity Type *
                                    </label>

                                    <select
                                        required
                                        value={scheduleForm.data.activity_type}
                                        onChange={(e) =>
                                            scheduleForm.setData(
                                                'activity_type',
                                                e.target.value,
                                            )
                                        }
                                        className={inputClass}
                                    >
                                        <option value="farmer_verification">
                                            Farmer Verification
                                        </option>
                                        <option value="farm_inspection">
                                            Farm Inspection
                                        </option>
                                        <option value="field_visit">
                                            Field Visit
                                        </option>
                                    </select>

                                    {scheduleForm.errors.activity_type && (
                                        <p className="mt-1 text-xs text-red-600">
                                            {scheduleForm.errors.activity_type}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label htmlFor="schedule-assigned-employee" className="mb-1.5 block text-sm font-medium text-[#344054]">
                                        Assigned Employee
                                    </label>

                                    <SearchableDropdown
                                        id="schedule-assigned-employee"
                                        label="Assigned employee"
                                        placeholder="Select an employee"
                                        searchPlaceholder="Search employees by name..."
                                        emptyOptionLabel="Unassigned"
                                        options={employees.map((employee) => ({
                                            value: String(employee.id),
                                            label: employee.name,
                                            detail: employee.is_active ? 'Active' : 'Inactive',
                                        }))}
                                        value={scheduleForm.data.assigned_employee_id}
                                        onChange={(value) => scheduleForm.setData('assigned_employee_id', value)}
                                    />

                                    {scheduleForm.errors
                                        .assigned_employee_id && (
                                        <p className="mt-1 text-xs text-red-600">
                                            {
                                                scheduleForm.errors
                                                    .assigned_employee_id
                                            }
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <label className="mb-1.5 block text-sm font-medium text-[#344054]">
                                        Scheduled Date and Time
                                    </label>

                                    <input
                                        type="datetime-local"
                                        value={scheduleForm.data.scheduled_at}
                                        onChange={(e) =>
                                            scheduleForm.setData(
                                                'scheduled_at',
                                                e.target.value,
                                            )
                                        }
                                        className={inputClass}
                                    />

                                    {scheduleForm.errors.scheduled_at && (
                                        <p className="mt-1 text-xs text-red-600">
                                            {scheduleForm.errors.scheduled_at}
                                        </p>
                                    )}
                                </div>

                                <div className="sm:col-span-2 xl:col-span-4">
                                    <button
                                        type="submit"
                                        disabled={scheduleForm.processing}
                                        className="inline-flex items-center justify-center gap-2 rounded-lg bg-[#176b45] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#125638] focus:outline-none focus:ring-2 focus:ring-[#176b45]/30 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        <Plus className="h-4 w-4" />

                                        {scheduleForm.processing
                                            ? 'Scheduling...'
                                            : 'Schedule Activity'}
                                    </button>
                                </div>
                            </form>
                        </section>}

                        <div className="flex items-center justify-between rounded-xl border border-[#dce8df] bg-white px-4 py-3 shadow-sm">
                            <div>
                                <p className="text-sm font-semibold text-[#173b2b]">{canManageAssignments ? 'Assignment planning window' : 'My field activities'}</p>
                                <p className="text-xs text-[#667085]">{canManageAssignments ? 'Scheduled during this period, plus activities without a scheduled date.' : 'Your open and undated assignments stay visible; the selected period filters scheduled history.'}</p>
                            </div>
                            <div className="flex gap-2">
                                {(['week', 'month'] as const).map((option) => <button key={option} type="button" onClick={() => changePeriod(option)} className={`rounded-md px-3 py-1.5 text-xs font-semibold capitalize ${period === option ? 'bg-[#176b45] text-white' : 'border border-[#d0e0d5] text-[#42624d]'}`}>{option}</button>)}
                            </div>
                        </div>

                        {/* Activity records */}
                        <section className="overflow-hidden rounded-xl border border-[#dce8df] bg-white shadow-sm">
                            <div className="border-b border-[#e0ebe3] p-4">
                                <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <Users className="h-5 w-5 text-[#176b45]" />

                                            <h2 className="font-semibold text-[#173b2b]">
                                                Field Activity Records
                                            </h2>

                                            <span className="rounded-full bg-[#e8f5ec] px-2.5 py-1 text-xs font-semibold text-[#176b45]">
                                                {filteredActivities.length}
                                            </span>
                                        </div>

                                        <p className="mt-1 text-xs text-[#667085]">
                                            Review visits and update inspection
                                            progress.
                                        </p>
                                    </div>

                                    <div className="flex flex-col gap-2 sm:flex-row">
                                        <div className="relative">
                                            <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[#667085]" />

                                            <input
                                                type="search"
                                                value={search}
                                                onChange={(e) => {
                                                    setSearch(e.target.value);
                                                    setActivitiesPage(1);
                                                }}
                                                placeholder="Search farmer or employee..."
                                                aria-label="Search field activities"
                                                className={`${inputClass} py-2 pl-9 sm:w-64`}
                                            />
                                        </div>

                                        <select
                                            value={statusFilter}
                                            onChange={(e) => {
                                                setStatusFilter(e.target.value);
                                                setActivitiesPage(1);
                                            }}
                                            className={`${inputClass} py-2 sm:w-40`}
                                            aria-label="Filter by status"
                                        >
                                            <option value="all">
                                                All statuses
                                            </option>
                                            <option value="pending">
                                                Pending
                                            </option>
                                            <option value="in_progress">
                                                In Progress
                                            </option>
                                            <option value="completed">
                                                Completed
                                            </option>
                                            <option value="cancelled">
                                                Cancelled
                                            </option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div className="max-h-[620px] overflow-auto">
                                <table className="w-full min-w-[900px] text-left text-sm">
                                    <thead className="bg-[#f0f7f2] text-xs uppercase tracking-wide text-[#426653]">
                                        <tr>
                                            <th className="px-4 py-3 font-semibold">
                                                Farmer
                                            </th>
                                            <th className="px-4 py-3 font-semibold">
                                                Zone
                                            </th>
                                            <th className="px-4 py-3 font-semibold">
                                                Activity
                                            </th>
                                            <th className="px-4 py-3 font-semibold">
                                                Assigned To
                                            </th>
                                            <th className="px-4 py-3 font-semibold">
                                                Schedule
                                            </th>
                                            <th className="px-4 py-3 font-semibold">
                                                Status
                                            </th>
                                            <th className="px-4 py-3 font-semibold">
                                                Action
                                            </th>
                                        </tr>
                                    </thead>

                                    <tbody className="divide-y divide-[#e6eee8]">
                                        {paginatedActivities.map((activity) => (
                                            <tr
                                                key={activity.id}
                                                className="transition-colors hover:bg-[#f5faf6]"
                                            >
                                                <td className="px-4 py-3">
                                                    <p className="font-semibold text-[#173b2b]">
                                                        {activity.farmer_name}
                                                    </p>
                                                    <p className="mt-0.5 text-xs text-[#667085]">
                                                        {activity.national_id}
                                                    </p>
                                                </td>

                                                <td className="px-4 py-3 text-[#667085]">
                                                    {activity.zone_name ??
                                                        'Unassigned'}
                                                </td>

                                                <td className="px-4 py-3 text-[#344054]">
                                                    {activityLabels[
                                                        activity.activity_type
                                                    ] ?? activity.activity_type}
                                                </td>

                                                <td className="px-4 py-3 text-[#667085]">
                                                    {activity.assigned_employee_name ??
                                                        'Unassigned'}
                                                </td>

                                                <td className="px-4 py-3 text-[#667085]">
                                                    {activity.scheduled_at
                                                        ? new Date(
                                                              activity.scheduled_at.replace(
                                                                  ' ',
                                                                  'T',
                                                              ),
                                                          ).toLocaleString()
                                                        : 'Not scheduled'}
                                                </td>

                                                <td className="px-4 py-3">
                                                    <span
                                                        className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${
                                                            statusStyles[
                                                                activity.status
                                                            ] ??
                                                            statusStyles.pending
                                                        }`}
                                                    >
                                                        {activity.status.replace(
                                                            '_',
                                                            ' ',
                                                        )}
                                                    </span>
                                                </td>

                                                <td className="px-4 py-3">
                                                    <div className="flex gap-2">
                                                        {canManageAssignments && (
                                                            <button
                                                                type="button"
                                                                onClick={() => setViewingActivity(activity)}
                                                                className="rounded-lg border border-[#b8d7c2] bg-white px-3 py-1.5 text-xs font-semibold text-[#176b45] transition hover:bg-[#e8f5ec]"
                                                            >
                                                                Check
                                                            </button>
                                                        )}
                                                        {canUpdateActivities && activity.status !== 'completed' ? <button
                                                            type="button"
                                                            onClick={() => openUpdate(activity)}
                                                            className="rounded-lg border border-[#b8d7c2] bg-white px-3 py-1.5 text-xs font-semibold text-[#176b45] transition hover:bg-[#e8f5ec]"
                                                        >
                                                            Update
                                                        </button> : null}
                                                        {canUpdateActivities && activity.status === 'completed' && !canManageAssignments && <button
                                                            type="button"
                                                            onClick={() => openUpdate(activity)}
                                                            className="rounded-lg border border-[#b8d7c2] bg-white px-3 py-1.5 text-xs font-semibold text-[#176b45] transition hover:bg-[#e8f5ec]"
                                                        >
                                                            File
                                                        </button>}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}

                                        {filteredActivities.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={7}
                                                    className="px-4 py-12 text-center"
                                                >
                                                    <div className="mx-auto flex max-w-sm flex-col items-center">
                                                        <div className="rounded-full bg-[#e8f5ec] p-3">
                                                            <ClipboardList className="h-6 w-6 text-[#176b45]" />
                                                        </div>

                                                        <p className="mt-3 font-semibold text-[#173b2b]">
                                                            No activities found
                                                        </p>

                                                        <p className="mt-1 text-sm text-[#667085]">
                                                            {activities.length ===
                                                            0
                                                                ? 'Schedule your first field activity using the form above.'
                                                                : 'Try another search term or select a different status.'}
                                                        </p>
                                                    </div>
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>

                            <div className="border-t border-[#e0ebe3] px-4 py-3">
                                <p className="text-xs text-[#667085]">
                                    Showing {paginatedActivities.length} of{' '}
                                    {filteredActivities.length} activities
                                </p>
                                <ListPagination
                                    total={filteredActivities.length}
                                    page={currentActivitiesPage}
                                    pageSize={DEFAULT_PAGE_SIZE}
                                    onPageChange={setActivitiesPage}
                                />
                            </div>
                        </section>
                    </div>
                </main>
            </div>
            </div>

            {viewingActivity && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-[#10271b]/50 p-4 backdrop-blur-[2px]" onClick={(event) => event.target === event.currentTarget && setViewingActivity(null)}>
                    <div className="w-full max-w-lg rounded-2xl border border-[#dce8df] bg-white shadow-2xl">
                        <div className="flex items-center justify-between border-b border-[#e0ebe3] p-5">
                            <div>
                                <h2 className="font-semibold text-[#173b2b]">Completed Activity Findings</h2>
                                <p className="mt-1 text-sm text-[#667085]">{viewingActivity.farmer_name} · Activity #{viewingActivity.id}</p>
                            </div>
                            <button type="button" onClick={() => setViewingActivity(null)} className="rounded-lg p-2 text-[#667085] hover:bg-[#f0f7f2]" aria-label="Close findings"><X className="h-5 w-5" /></button>
                        </div>
                        <div className="max-h-[70vh] space-y-4 overflow-y-auto p-5">
                            {viewingActivity.farm_photo_path && (
                                <div>
                                    <p className="text-xs font-semibold uppercase tracking-wide text-[#667085]">Farm photo</p>
                                    <img
                                        src={`/storage/${viewingActivity.farm_photo_path}`}
                                        alt={`Farm inspection for ${viewingActivity.farmer_name}`}
                                        className="mt-2 max-h-64 w-full rounded-xl border border-[#dce8df] object-cover"
                                    />
                                </div>
                            )}
                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="rounded-lg bg-[#f8fbf9] p-3"><p className="text-xs font-semibold uppercase tracking-wide text-[#667085]">Lot title</p><p className="mt-1 text-sm text-[#344054]">{viewingActivity.lot_title || 'Not recorded'}</p></div>
                                <div className="rounded-lg bg-[#f8fbf9] p-3"><p className="text-xs font-semibold uppercase tracking-wide text-[#667085]">Crop type</p><p className="mt-1 text-sm text-[#344054]">{viewingActivity.crop_type || 'Not recorded'}</p></div>
                                <div className="rounded-lg bg-[#f8fbf9] p-3"><p className="text-xs font-semibold uppercase tracking-wide text-[#667085]">Farm area</p><p className="mt-1 text-sm text-[#344054]">{viewingActivity.farm_area_hectares ? `${viewingActivity.farm_area_hectares} hectares` : 'Not recorded'}</p></div>
                                <div className="rounded-lg bg-[#f8fbf9] p-3"><p className="text-xs font-semibold uppercase tracking-wide text-[#667085]">GPS coordinates</p><p className="mt-1 text-sm text-[#344054]">{viewingActivity.farm_latitude != null && viewingActivity.farm_longitude != null ? `${viewingActivity.farm_latitude}, ${viewingActivity.farm_longitude}` : 'Not recorded'}</p></div>
                            </div>
                            <div><p className="text-xs font-semibold uppercase tracking-wide text-[#667085]">Inspection notes</p><p className="mt-1 whitespace-pre-wrap rounded-lg bg-[#f8fbf9] p-3 text-sm text-[#344054]">{viewingActivity.inspection_notes || 'No inspection notes recorded.'}</p></div>
                            <div><p className="text-xs font-semibold uppercase tracking-wide text-[#667085]">Findings</p><p className="mt-1 whitespace-pre-wrap rounded-lg bg-[#f8fbf9] p-3 text-sm text-[#344054]">{viewingActivity.result || 'No findings recorded.'}</p></div>
                        </div>
                    </div>
                </div>
            )}

            {viewingRequest && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-[#10271b]/50 p-4 backdrop-blur-[2px]" onClick={(event) => event.target === event.currentTarget && closeReviewRequest()}>
                    <div className="w-full max-w-lg rounded-2xl border border-[#dce8df] bg-white shadow-2xl">
                        <div className="flex items-center justify-between border-b border-[#e0ebe3] p-5">
                            <div><h2 className="font-semibold text-[#173b2b]">Review Edit Request</h2><p className="mt-1 text-sm text-[#667085]">Activity #{viewingRequest.activity_id} · {viewingRequest.requested_by_name}</p></div>
                            <button type="button" onClick={closeReviewRequest} className="rounded-lg p-2 text-[#667085] hover:bg-[#f0f7f2]" aria-label="Close request review"><X className="h-5 w-5" /></button>
                        </div>
                        <div className="space-y-4 p-5"><div><p className="text-xs font-semibold uppercase tracking-wide text-[#667085]">Requested inspection notes</p><p className="mt-1 whitespace-pre-wrap rounded-lg bg-[#f8fbf9] p-3 text-sm text-[#344054]">{viewingRequest.inspection_notes || 'No inspection notes provided.'}</p></div><div><p className="text-xs font-semibold uppercase tracking-wide text-[#667085]">Requested findings</p><p className="mt-1 whitespace-pre-wrap rounded-lg bg-[#f8fbf9] p-3 text-sm text-[#344054]">{viewingRequest.result || 'No findings provided.'}</p></div></div>
                        <div className="flex justify-end gap-2 border-t border-[#e0ebe3] p-5"><button type="button" onClick={() => reviewEditRequest('rejected')} disabled={reviewForm.processing} className="rounded-md border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700">Reject</button><button type="button" onClick={() => reviewEditRequest('approved')} disabled={reviewForm.processing} className="rounded-md bg-[#176b45] px-3 py-1.5 text-xs font-semibold text-white">Approve</button></div>
                    </div>
                </div>
            )}

            {/* Update activity modal */}
                                                        {canUpdateActivities && editingActivity && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-[#10271b]/50 p-4 backdrop-blur-[2px]"
                    onClick={(e) => {
                        if (e.target === e.currentTarget) {
                            closeUpdateModal();
                        }
                    }}
                >
                    <div className="my-auto max-h-[calc(100dvh-2rem)] w-full max-w-lg overflow-y-auto rounded-2xl border border-[#dce8df] bg-white shadow-2xl">
                        <div className="flex items-center justify-between border-b border-[#e0ebe3] p-5">
                            <div>
                                <h2 className="font-semibold text-[#173b2b]">
                                    {isRequestingEdit ? 'File Edit Request' : 'Update Field Activity'}
                                </h2>

                                <p className="mt-1 text-sm text-[#667085]">
                                    {editingActivity.farmer_name}
                                </p>
                            </div>

                            <button
                                type="button"
                                onClick={closeUpdateModal}
                                className="rounded-lg p-2 text-[#667085] transition hover:bg-[#f0f7f2] hover:text-[#176b45]"
                                aria-label="Close update form"
                            >
                                <X className="h-5 w-5" />
                            </button>
                        </div>

                        <form
                            onSubmit={saveUpdate}
                            className="space-y-4 p-5"
                        >
                            {Object.values(updateForm.errors).some(Boolean) && (
                                <div role="alert" className="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                                    <p className="font-semibold">The inspection could not be saved. Please correct these fields:</p>
                                    <ul className="mt-1 list-inside list-disc">
                                        {Object.entries(updateForm.errors).map(([field, message]) => message && (
                                            <li key={field}>{field.replaceAll('_', ' ')}: {message}</li>
                                        ))}
                                    </ul>
                                </div>
                            )}

                            {!isRequestingEdit && <div>
                                <label className="mb-1.5 block text-sm font-medium text-[#344054]">
                                    Status *
                                </label>

                                <select
                                    required
                                    value={updateForm.data.status}
                                    onChange={(e) =>
                                        updateForm.setData(
                                            'status',
                                            e.target.value,
                                        )
                                    }
                                    className={inputClass}
                                >
                                    <option value="pending">Pending</option>
                                    <option value="in_progress">
                                        In Progress
                                    </option>
                                    <option value="completed">Completed</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>

                                {updateForm.errors.status && (
                                    <p className="mt-1 text-xs text-red-600">
                                        {updateForm.errors.status}
                                    </p>
                                )}
                            </div>}

                            {!isRequestingEdit && <div className="rounded-lg border border-[#d0e0d5] bg-[#f8fbf9] p-4">
                                <p className="mb-3 text-sm font-semibold text-[#173b2b]">Farm inspection details</p>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div><label className="mb-1.5 block text-sm font-medium text-[#344054]">Lot title</label><input value={updateForm.data.lot_title} onChange={(e) => updateForm.setData('lot_title', e.target.value)} className={inputClass} placeholder="e.g. North Field Lot A" />{updateForm.errors.lot_title && <p className="mt-1 text-xs text-red-600">{updateForm.errors.lot_title}</p>}</div>
                                    <div><label className="mb-1.5 block text-sm font-medium text-[#344054]">Crop type</label><input value={updateForm.data.crop_type} onChange={(e) => updateForm.setData('crop_type', e.target.value)} className={inputClass} placeholder="e.g. Sugarcane" />{updateForm.errors.crop_type && <p className="mt-1 text-xs text-red-600">{updateForm.errors.crop_type}</p>}</div>
                                    <div><label className="mb-1.5 block text-sm font-medium text-[#344054]">Farm area (hectares)</label><input type="number" min="0" step="0.01" value={updateForm.data.farm_area_hectares} onChange={(e) => updateForm.setData('farm_area_hectares', e.target.value)} className={inputClass} placeholder="0.00" />{updateForm.errors.farm_area_hectares && <p className="mt-1 text-xs text-red-600">{updateForm.errors.farm_area_hectares}</p>}</div>
                                    <div><label className="mb-1.5 block text-sm font-medium text-[#344054]">Farm photo</label><input type="file" accept="image/jpeg,image/png,image/webp" onChange={(e) => updateForm.setData('farm_photo', e.target.files?.[0] ?? null)} className="w-full text-sm text-[#344054] file:mr-3 file:rounded-md file:border-0 file:bg-[#176b45] file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white" />{updateForm.errors.farm_photo && <p className="mt-1 text-xs text-red-600">{updateForm.errors.farm_photo}</p>}</div>
                                    <div><label className="mb-1.5 block text-sm font-medium text-[#344054]">Latitude</label><input type="number" min="-90" max="90" step="0.0000001" value={updateForm.data.farm_latitude} onChange={(e) => updateForm.setData('farm_latitude', e.target.value)} className={inputClass} placeholder="Optional GPS latitude" />{updateForm.errors.farm_latitude && <p className="mt-1 text-xs text-red-600">{updateForm.errors.farm_latitude}</p>}</div>
                                    <div><label className="mb-1.5 block text-sm font-medium text-[#344054]">Longitude</label><input type="number" min="-180" max="180" step="0.0000001" value={updateForm.data.farm_longitude} onChange={(e) => updateForm.setData('farm_longitude', e.target.value)} className={inputClass} placeholder="Optional GPS longitude" />{updateForm.errors.farm_longitude && <p className="mt-1 text-xs text-red-600">{updateForm.errors.farm_longitude}</p>}</div>
                                </div>
                            </div>}

                            <div>
                                <label className="mb-1.5 block text-sm font-medium text-[#344054]">
                                    Inspection Notes
                                </label>

                                <textarea
                                    rows={3}
                                    value={updateForm.data.inspection_notes}
                                    onChange={(e) => {
                                        updateForm.setData(
                                            'inspection_notes',
                                            e.target.value,
                                        );
                                        if (isRequestingEdit) {
                                            editRequestForm.setData(
                                                'inspection_notes',
                                                e.target.value,
                                            );
                                        }
                                    }}
                                    className={inputClass}
                                    placeholder="Record observations from the visit..."
                                />

                                {(isRequestingEdit
                                    ? editRequestForm.errors.inspection_notes
                                    : updateForm.errors.inspection_notes) && (
                                    <p className="mt-1 text-xs text-red-600">
                                        {isRequestingEdit
                                            ? editRequestForm.errors.inspection_notes
                                            : updateForm.errors.inspection_notes}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label className="mb-1.5 block text-sm font-medium text-[#344054]">
                                    Result / Findings
                                </label>

                                <textarea
                                    rows={3}
                                    value={updateForm.data.result}
                                    onChange={(e) => {
                                        updateForm.setData(
                                            'result',
                                            e.target.value,
                                        );
                                        if (isRequestingEdit) {
                                            editRequestForm.setData(
                                                'result',
                                                e.target.value,
                                            );
                                        }
                                    }}
                                    className={inputClass}
                                    placeholder="Record verification results or findings..."
                                />

                                {(isRequestingEdit
                                    ? editRequestForm.errors.result
                                    : updateForm.errors.result) && (
                                    <p className="mt-1 text-xs text-red-600">
                                        {isRequestingEdit
                                            ? editRequestForm.errors.result
                                            : updateForm.errors.result}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label className="mb-1.5 block text-sm font-medium text-[#344054]">
                                    Season progress (%)
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    max="100"
                                    value={updateForm.data.season_progress}
                                    onChange={(e) => {
                                        updateForm.setData('season_progress', e.target.value);
                                        if (isRequestingEdit) {
                                            editRequestForm.setData('season_progress', e.target.value);
                                        }
                                    }}
                                    className={inputClass}
                                    placeholder="Record crop progress during inspection"
                                />
                                {(isRequestingEdit
                                    ? editRequestForm.errors.season_progress
                                    : updateForm.errors.season_progress) && (
                                    <p className="mt-1 text-xs text-red-600">
                                        {isRequestingEdit
                                            ? editRequestForm.errors.season_progress
                                            : updateForm.errors.season_progress}
                                    </p>
                                )}
                            </div>

                            <div className="flex justify-end gap-3 border-t border-[#e0ebe3] pt-4">
                                <button
                                    type="button"
                                    onClick={closeUpdateModal}
                                    className="rounded-lg border border-[#d0e0d5] px-4 py-2 text-sm font-medium text-[#344054] transition hover:bg-[#f5faf6]"
                                >
                                    Cancel
                                </button>

                                <button
                                    type="submit"
                                    disabled={isRequestingEdit ? editRequestForm.processing : updateForm.processing}
                                    className="rounded-lg bg-[#176b45] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#125638] disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {(isRequestingEdit
                                        ? editRequestForm.processing
                                        : updateForm.processing)
                                        ? 'Saving...'
                                        : 'Save Changes'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </>
    );
}
