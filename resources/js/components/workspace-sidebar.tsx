import { Link, usePage } from '@inertiajs/react';
import { CalendarClock, LayoutDashboard, LogOut, Package, Settings, Sprout, Truck, UserCog, UserRound, UsersRound, WalletCards, X } from 'lucide-react';
import { useEffect, useState } from 'react';

import { type SharedData } from '@/types';

const workspaceLinks = [
    { label: 'Overview', icon: LayoutDashboard, routeName: 'dashboard', roles: ['executive', 'admin', 'operations_director'] },
    {
        label: 'Farmer management',
        icon: Sprout,
        routeName: 'farmer-management-dashboard',
        roles: ['subsidy', 'subsidy_staff', 'field_operations', 'field_operations_staff'],
    },
    { label: 'My inventory dashboard', icon: Package, routeName: 'inventory-dashboard', roles: ['inventory', 'inventory_staff'] },
    { label: 'My sales dashboard', icon: Truck, routeName: 'sales-dashboard', roles: ['sales', 'sales_staff'] },
    { label: 'My finance dashboard', icon: WalletCards, routeName: 'finance-dashboard', roles: ['finance', 'finance_staff'] },
    { label: 'My HR dashboard', icon: UsersRound, routeName: 'hr-dashboard', roles: ['hr', 'hr_employee'] },
    {
        label: 'HR & workforce',
        icon: UsersRound,
        routeName: 'hr-workforce',
        roles: ['executive', 'admin', 'operations_director', 'hr', 'hr_employee'],
    },
    { label: 'Attendance & Leave', icon: CalendarClock, routeName: 'hr-attendance-leave', roles: ['hr', 'hr_employee'] },
    { label: 'My profile', icon: UserRound, routeName: 'hr-profile', roles: ['hr', 'hr_employee'] },
    { label: 'Settings', icon: Settings, routeName: 'hr-settings', roles: ['hr', 'hr_employee'] },
    {
        label: 'Farmer registry',
        icon: Sprout,
        routeName: 'farmer-registry',
        roles: ['executive', 'admin', 'operations_director', 'subsidy', 'subsidy_staff', 'field_operations', 'field_operations_staff'],
    },
    {
        label: 'Inventory & condition',
        icon: Package,
        routeName: 'inventory-warehouses',
        roles: [
            'executive',
            'admin',
            'operations_director',
            'inventory',
            'inventory_staff',
            'subsidy',
            'subsidy_staff',
            'field_operations',
            'field_operations_staff',
            'sales',
            'sales_staff',
        ],
    },
    { label: 'Trade hub', icon: Truck, routeName: 'sales-commodities', roles: ['executive', 'admin', 'operations_director', 'sales', 'sales_staff'] },
    {
        label: 'Financials',
        icon: WalletCards,
        routeName: 'finance-impact',
        roles: ['executive', 'admin', 'operations_director', 'finance', 'finance_staff'],
    },
    { label: 'System administration', icon: UserCog, routeName: 'system-admin', roles: ['executive', 'admin', 'operations_director'] },
    { label: 'System settings', icon: Settings, routeName: 'system-settings', roles: ['executive', 'admin', 'operations_director'] },
    {
        label: 'My settings',
        icon: Settings,
        routeName: 'employee-settings',
        roles: [
            'inventory',
            'inventory_staff',
            'sales',
            'sales_staff',
            'finance',
            'finance_staff',
            'subsidy',
            'subsidy_staff',
            'field_operations',
            'field_operations_staff',
        ],
    },
];

function SidebarContent({
    visibleLinks,
    onNavigate,
}: {
    visibleLinks: typeof workspaceLinks;
    onNavigate?: () => void;
}) {
    return (
        <>
            <p className="px-3 pt-3 pb-2 text-[10px] font-semibold tracking-[0.12em] text-[#98a2b3] uppercase dark:text-gray-400">Workspace</p>
            <nav className="grid gap-1" aria-label="Primary navigation">
                {visibleLinks.map(({ label, icon: Icon, routeName }) => {
                    const active = route().current(routeName);

                    return (
                        <Link
                            key={routeName}
                            href={route(routeName)}
                            onClick={onNavigate}
                            className={`flex h-10 items-center gap-3 rounded-md px-3 text-sm font-medium transition-colors ${
                                active
                                    ? 'bg-[#eff4ff] font-semibold text-[#175cd3] dark:bg-gray-800 dark:text-blue-400'
                                    : 'text-[#475467] hover:bg-[#f9fafb] hover:text-[#101828] dark:text-gray-300 dark:hover:bg-gray-800/60 dark:hover:text-white'
                            }`}
                        >
                            <Icon className="size-4 shrink-0" />
                            {label}
                        </Link>
                    );
                })}
            </nav>
            <div className="mt-7 border-t border-[#eaecf0] pt-5 dark:border-gray-800">
                <Link
                    href={route('logout')}
                    method="post"
                    as="button"
                    onClick={onNavigate}
                    className="flex h-10 w-full items-center gap-3 rounded-md px-3 text-sm font-medium text-[#475467] transition-colors hover:bg-[#f9fafb] hover:text-[#101828] dark:text-gray-300 dark:hover:bg-gray-800/60 dark:hover:text-white"
                >
                    <LogOut className="size-4 shrink-0" />
                    Sign out
                </Link>
            </div>
        </>
    );
}

export default function WorkspaceSidebar() {
    const { auth } = usePage<SharedData>().props;
    const visibleLinks = workspaceLinks.filter(({ roles }) => roles.includes(String(auth.user.role)));
    const [mobileOpen, setMobileOpen] = useState(false);

    useEffect(() => {
        const toggleHandler = () => setMobileOpen((prev) => !prev);
        const keyHandler = (event: KeyboardEvent) => {
            if (event.key === 'Escape') setMobileOpen(false);
        };
        window.addEventListener('workspace-mobile-nav-toggle', toggleHandler);
        window.addEventListener('keydown', keyHandler);
        return () => {
            window.removeEventListener('workspace-mobile-nav-toggle', toggleHandler);
            window.removeEventListener('keydown', keyHandler);
        };
    }, []);

    return (
        <>
            <aside className="hidden min-h-[calc(100vh-4rem)] border-r border-[#eaecf0] bg-white p-3 lg:block dark:border-gray-800 dark:bg-gray-900">
                <SidebarContent visibleLinks={visibleLinks} />
            </aside>

            {mobileOpen && (
                <div className="fixed inset-0 z-50 flex lg:hidden">
                    <div className="fixed inset-0 bg-black/50" onClick={() => setMobileOpen(false)} aria-hidden="true" />
                    <aside className="relative z-10 flex w-64 max-w-[80vw] flex-col overflow-y-auto border-r border-[#eaecf0] bg-white p-4 shadow-xl dark:border-gray-800 dark:bg-gray-900">
                        <div className="mb-2 flex items-center justify-between px-2">
                            <span className="text-xs font-semibold tracking-wider text-[#667085] uppercase dark:text-gray-400">Navigation</span>
                            <button
                                type="button"
                                aria-label="Close navigation"
                                onClick={() => setMobileOpen(false)}
                                className="rounded-md p-1 text-[#667085] hover:bg-[#f2f4f7] hover:text-[#101828] dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white"
                            >
                                <X className="size-4" />
                            </button>
                        </div>
                        <SidebarContent visibleLinks={visibleLinks} onNavigate={() => setMobileOpen(false)} />
                    </aside>
                </div>
            )}
        </>
    );
}
