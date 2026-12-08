import { Link, router, usePage } from '@inertiajs/react';
import {
    Activity,
    Bell,
    CalendarClock,
    Check,
    CheckCircle2,
    ChevronRight,
    CircleHelp,
    Leaf,
    Menu,
    MapPinned,
    Moon,
    Search,
    ShieldCheck,
    Sun,
    UserRound,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

import { useAppearance } from '@/hooks/use-appearance';
import { workspaceLinks, WorkspaceMobileNavigation } from '@/components/workspace-sidebar';
import { type SharedData } from '@/types';

const hrNavigationShortcuts = [
    { label: 'My HR dashboard', routeName: 'hr-dashboard', params: {}, icon: UsersRound, keywords: 'dashboard overview home' },
    { label: 'HR & workforce management', routeName: 'hr-workforce', params: {}, icon: UsersRound, keywords: 'employees roster shifts zones' },
    {
        label: 'Daily attendance & auto-record',
        routeName: 'hr-attendance-leave',
        params: { tab: 'attendance' },
        icon: CalendarClock,
        keywords: 'attendance clock in out automate schedule',
    },
    {
        label: 'Leave requests management',
        routeName: 'hr-attendance-leave',
        params: { tab: 'leaves' },
        icon: CalendarClock,
        keywords: 'leave approve reject requests',
    },
    { label: 'My profile', routeName: 'hr-profile', params: {}, icon: UserRound, keywords: 'profile employment details' },
    { label: 'HR settings & notifications', routeName: 'hr-settings', params: {}, icon: Settings, keywords: 'settings password photo preferences' },
];

export default function WorkspaceHeader() {
    const { auth, hrWorkspace } = usePage<SharedData>().props;
    const systemName = import.meta.env.VITE_APP_NAME || 'Fertilization & Farmers Analytics';
    const isHrRole = auth.user.role === 'hr' || auth.user.role === 'hr_employee';

    const [searchQuery, setSearchQuery] = useState('');
    const [isSearchOpen, setIsSearchOpen] = useState(false);
    const [isNotifOpen, setIsNotifOpen] = useState(false);
    const [isHelpOpen, setIsHelpOpen] = useState(false);

    const readStorageKey = `hr_read_notifications_${auth.user.id}`;
    const [readIds, setReadIds] = useState<string[]>(() => {
        if (typeof window === 'undefined') return [];
        try {
            const raw = localStorage.getItem(readStorageKey);
            if (!raw) return [];
            const parsed: unknown = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed.filter((id): id is string => typeof id === 'string') : [];
        } catch {
            return [];
        }
    });

    const searchRef = useRef<HTMLDivElement>(null);
    const notifRef = useRef<HTMLDivElement>(null);
    const helpRef = useRef<HTMLDivElement>(null);

    const notifications = (hrWorkspace?.notifications ?? []).map((n) => ({
        ...n,
        read: readIds.includes(n.id),
    }));

    const persistedNotifications = auth.user.role === 'farmer' ? workspaceNotifications?.items ?? [] : [];
    const unreadCount = auth.user.role === 'farmer'
        ? workspaceNotifications?.unreadCount ?? 0
        : notifications.filter((n) => !n.read).length;

    useEffect(() => {
        const handleClickOutside = (event: MouseEvent) => {
            if (searchRef.current && !searchRef.current.contains(event.target as Node)) {
                setIsSearchOpen(false);
            }
            if (notifRef.current && !notifRef.current.contains(event.target as Node)) {
                setIsNotifOpen(false);
            }
            if (helpRef.current && !helpRef.current.contains(event.target as Node)) {
                setIsHelpOpen(false);
            }
        };
        const handleEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setIsSearchOpen(false);
                setIsNotifOpen(false);
                setIsHelpOpen(false);
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        document.addEventListener('keydown', handleEscape);
        return () => {
            document.removeEventListener('mousedown', handleClickOutside);
            document.removeEventListener('keydown', handleEscape);
        };
    }, []);

    const persistReadIds = (nextIds: string[]) => {
        setReadIds(nextIds);
        try {
            localStorage.setItem(readStorageKey, JSON.stringify(nextIds));
        } catch {
            // Ignore storage errors
        }
    };

    const markAllRead = () => {
        const allIds = Array.from(new Set([...readIds, ...notifications.map((n) => n.id)]));
        persistReadIds(allIds);
    };

    const handleNotificationClick = (id: string, href?: string) => {
        if (!readIds.includes(id)) {
            persistReadIds([...readIds, id]);
        }
        setIsNotifOpen(false);
        if (href) {
            router.visit(href);
        }
    };

    const term = searchQuery.trim().toLowerCase();

    const filteredNavigation = isHrRole
        ? hrNavigationShortcuts.filter(
              (item) =>
                  !term ||
                  item.label.toLowerCase().includes(term) ||
                  item.keywords.toLowerCase().includes(term),
          )
        : [];

    const filteredEmployees = isHrRole
        ? (hrWorkspace?.employees ?? [])
              .filter(
                  (emp) =>
                      term.length > 0 &&
                      (emp.name.toLowerCase().includes(term) ||
                          emp.employee_code.toLowerCase().includes(term) ||
                          (emp.department && emp.department.toLowerCase().includes(term)) ||
                          (emp.position && emp.position.toLowerCase().includes(term))),
              )
              .slice(0, 5)
        : [];

        if (auth.user.role === 'farmer') {
            router.post(route('notifications.read-all'), {}, { preserveScroll: true });
            return;
        }
        setNotifications((prev) => prev.map((n) => ({ ...n, read: true })));
    };

    const toggleNotif = (id: number) => {
        if (auth.user.role === 'farmer') {
            router.post(route('notifications.read', { event: id }), {}, { preserveScroll: true });
            return;
        }
        setNotifications((prev) => prev.map((n) => (n.id === id ? { ...n, read: true } : n)));
    };

    const initials = auth.user.name
        ? auth.user.name
              .split(' ')
              .map((n) => n[0])
              .join('')
              .toUpperCase()
              .slice(0, 2)
        : 'HR';

    const profileRoute = ['executive', 'admin', 'operations_director'].includes(String(auth.user.role))
        ? 'system-settings'
        : ['hr', 'hr_employee'].includes(String(auth.user.role))
          ? 'hr-profile'
          : 'employee-settings.profile';

    const roleNavigation = workspaceLinks
        .filter(({ roles }) => roles.includes(String(auth.user.role)))
        .map(({ label, routeName, icon }) => ({ label, routeName, icon, searchText: label }));
    const navigationShortcuts = [
        ...roleNavigation,
        { label: 'My profile', routeName: profileRoute, icon: UserRound, searchText: 'profile account personal settings' },
    ];
    const filteredNavigation = navigationShortcuts.filter((item) =>
        `${item.label} ${item.searchText}`.toLowerCase().includes(searchQuery.toLowerCase()),
    );

    const { appearance, updateAppearance } = useAppearance();
    const isDark =
        appearance === 'dark' ||
        (appearance === 'system' && typeof window !== 'undefined' && window.matchMedia('(prefers-color-scheme: dark)').matches);

    const toggleTheme = () => {
        updateAppearance(isDark ? 'light' : 'dark');
    };

    const toggleMobileDrawer = () => {
        window.dispatchEvent(new CustomEvent('workspace-mobile-nav-toggle'));
    };

    return (
        <header className="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-[#eaecf0] bg-white dark:bg-gray-900 dark:border-gray-800 px-4 sm:px-6 shadow-sm">
            <WorkspaceMobileNavigation />

            {/* Brand Logo */}
            <div className="flex items-center gap-2">
                <img
                    src="/images/davao-sugar-logo.jpg"
                    alt="Davao Sugar Central Co. logo"
                    className="size-8 rounded-full object-cover ring-1 ring-[#0b6b4f]/20"
                />
                <span className="font-semibold text-sm sm:text-base text-[#101828] dark:text-white">{systemName}</span>
            </div>

            {/* Global Search Bar with Live Results Dropdown */}
            {isHrRole && (
                <div ref={searchRef} className="relative mx-auto hidden max-w-md flex-1 md:block">
                    <label className="relative block">
                        <span className="sr-only">Search workspace</span>
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-[#98a2b3] dark:text-gray-400" />
                        <input
                            value={searchQuery}
                            onFocus={() => setIsSearchOpen(true)}
                            onChange={(e) => {
                                setSearchQuery(e.target.value);
                                setIsSearchOpen(true);
                            }}
                            className="h-9 w-full rounded-md border border-[#eaecf0] bg-[#f9fafb] pr-8 pl-9 text-sm text-[#101828] transition-all outline-none placeholder:text-[#98a2b3] focus:border-[#175cd3] focus:bg-white focus:ring-2 focus:ring-[#175cd3]/15 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-400 dark:focus:bg-gray-900"
                            placeholder="Search employees, attendance, shifts, settings..."
                        />
                        {searchQuery && (
                            <button
                                type="button"
                                aria-label="Clear search"
                                onClick={() => setSearchQuery('')}
                                className="absolute top-1/2 right-2.5 -translate-y-1/2 text-[#98a2b3] hover:text-[#344054] dark:text-gray-400 dark:hover:text-gray-200"
                            >
                                <X className="size-3.5" />
                            </button>
                        )}
                    </label>

                    {/* Search Results Dropdown */}
                    {isSearchOpen && (
                        <div className="absolute top-full left-0 z-50 mt-1.5 w-full rounded-lg border border-[#eaecf0] bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-900">
                            {filteredEmployees.length > 0 && (
                                <div className="mb-2">
                                    <div className="px-3 py-1.5 text-[11px] font-semibold tracking-wider text-[#98a2b3] uppercase dark:text-gray-400">
                                        Employees
                                    </div>
                                    <div className="space-y-1">
                                        {filteredEmployees.map((emp) => (
                                            <Link
                                                key={emp.id}
                                                href={`${route('hr-workforce')}?search=${encodeURIComponent(emp.employee_code)}`}
                                                onClick={() => setIsSearchOpen(false)}
                                                className="flex items-center justify-between rounded-md px-3 py-2 text-xs transition-colors hover:bg-[#eff4ff] dark:hover:bg-gray-800"
                                            >
                                                <div className="min-w-0">
                                                    <p className="truncate font-semibold text-[#101828] dark:text-white">
                                                        {emp.name} <span className="font-normal text-[#667085] dark:text-gray-400">({emp.employee_code})</span>
                                                    </p>
                                                    <p className="truncate text-[11px] text-[#667085] dark:text-gray-400">
                                                        {emp.position || 'Staff'} · {emp.department || 'General'}
                                                    </p>
                                                </div>
                                                <ChevronRight className="size-3.5 shrink-0 text-[#98a2b3]" />
                                            </Link>
                                        ))}
                                    </div>
                                </div>
                            )}

                            <div className="px-3 py-1.5 text-[11px] font-semibold tracking-wider text-[#98a2b3] uppercase dark:text-gray-400">
                                Workspace Shortcuts &amp; Pages
                            </div>
                            <div className="space-y-1">
                                {filteredNavigation.length === 0 && filteredEmployees.length === 0 ? (
                                    <div className="px-3 py-3 text-center text-xs text-[#667085] dark:text-gray-400">
                                        No results found matching &quot;{searchQuery}&quot;
                                    </div>
                                ) : (
                                    filteredNavigation.map(({ label, routeName, params, icon: Icon }) => (
                                        <Link
                                            key={label}
                                            href={route(routeName, params)}
                                            onClick={() => setIsSearchOpen(false)}
                                            className="flex items-center justify-between rounded-md px-3 py-2 text-xs font-medium text-[#344054] transition-colors hover:bg-[#eff4ff] hover:text-[#175cd3] dark:text-gray-200 dark:hover:bg-gray-800 dark:hover:text-blue-400"
                                        >
                                            <div className="flex items-center gap-2.5">
                                                <span className="flex size-6 items-center justify-center rounded bg-[#f2f4f7] text-[#475467] dark:bg-gray-800 dark:text-gray-300">
                                                    <Icon className="size-3.5" />
                                                </span>
                                                <span>{label}</span>
                                            </div>
                                            <ChevronRight className="size-3.5 text-[#98a2b3]" />
                                        </Link>
                                    ))
                                )}
                            </div>
                        </div>
                    )}
                </div>
            )}

            {/* Header Right Actions */}
            <div className="ml-auto flex items-center gap-2">
                {/* Dark Mode Toggle Button */}
                <button
                    type="button"
                    aria-label="Toggle dark mode"
                    onClick={toggleTheme}
                    title={isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode'}
                    className="flex size-9 items-center justify-center rounded-md border border-transparent text-[#475467] transition-colors hover:bg-[#f2f4f7] dark:text-gray-300 dark:hover:bg-gray-800"
                >
                    {isDark ? <Sun className="size-4 text-amber-400" /> : <Moon className="size-4 text-[#475467]" />}
                </button>

                {/* Working Notifications Dropdown */}
                <div ref={notifRef} className="relative">
                    <button
                        type="button"
                        aria-label="Notifications"
                        onClick={() => {
                            setIsNotifOpen(!isNotifOpen);
                            setIsHelpOpen(false);
                        }}
                        className={`relative flex size-9 items-center justify-center rounded-md border transition-colors ${
                            isNotifOpen
                                ? 'border-[#175cd3] bg-[#eff4ff] text-[#175cd3] dark:border-gray-700 dark:bg-gray-800 dark:text-blue-400'
                                : 'border-transparent text-[#475467] hover:bg-[#f2f4f7] dark:text-gray-300 dark:hover:bg-gray-800'
                        }`}
                    >
                        <Bell className="size-4" />
                        {unreadCount > 0 && (
                            <span className="absolute top-1.5 right-1.5 flex size-2.5 items-center justify-center rounded-full bg-[#d92d20] ring-2 ring-white dark:ring-gray-900" />
                        )}
                    </button>

                    {/* Notifications Popover */}
                    {isNotifOpen && (
                        <div className="absolute top-full right-0 z-50 mt-2 w-80 overflow-hidden rounded-xl border border-[#eaecf0] bg-white shadow-2xl sm:w-96 dark:border-gray-700 dark:bg-gray-900">
                            <div className="flex items-center justify-between border-b border-[#eaecf0] bg-[#f9fafb] px-4 py-3 dark:border-gray-700 dark:bg-gray-800">
                                <div className="flex items-center gap-2">
                                    <h3 className="text-xs font-semibold text-[#101828] dark:text-white">Notifications</h3>
                                    {unreadCount > 0 && (
                                        <span className="rounded-full bg-[#eff4ff] px-2 py-0.5 text-[10px] font-bold text-[#175cd3] dark:bg-blue-950 dark:text-blue-300">
                                            {unreadCount} new
                                        </span>
                                    )}
                                </div>
                                {unreadCount > 0 && (
                                    <button
                                        type="button"
                                        onClick={markAllRead}
                                        className="flex items-center gap-1 text-[11px] font-semibold text-[#175cd3] hover:underline dark:text-blue-400"
                                    >
                                        <Check className="size-3" /> Mark all read
                                    </button>
                                )}
                            </div>

                            <div className="max-h-80 overflow-y-auto divide-y divide-[#f2f4f7] dark:divide-gray-800">
                                {(auth.user.role === 'farmer' ? persistedNotifications.map((item) => ({ id: item.id, title: item.title, description: item.description, time: new Date(item.createdAt).toLocaleString(), read: item.isRead, type: item.type === 'farmer' ? 'warning' as const : 'info' as const })) : notifications).map((n) => (
                                    <div
                                        key={n.id}
                                        onClick={() => toggleNotif(n.id)}
                                        className={`flex items-start gap-3 p-3 text-xs transition-colors cursor-pointer ${
                                            n.read
                                                ? 'bg-white dark:bg-gray-900 hover:bg-[#f9fafb] dark:hover:bg-gray-800/60'
                                                : 'bg-[#eff4ff]/40 dark:bg-gray-800/80 hover:bg-[#eff4ff]/70 dark:hover:bg-gray-800'
                                        }`}
                                    >
                                        <span
                                            className={`mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full ${
                                                n.type === 'success'
                                                    ? 'bg-[#ecfdf3] dark:bg-emerald-950/80 text-[#067647] dark:text-emerald-400'
                                                    : n.type === 'warning'
                                                    ? 'bg-[#fffaeb] dark:bg-amber-950/80 text-[#b54708] dark:text-amber-400'
                                                    : 'bg-[#eff4ff] dark:bg-blue-950/80 text-[#175cd3] dark:text-blue-400'
                                            }`}
                                        >
                                            <span
                                                className={`mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full ${
                                                    n.type === 'success'
                                                        ? 'bg-[#ecfdf3] text-[#067647] dark:bg-emerald-950/80 dark:text-emerald-400'
                                                        : n.type === 'warning'
                                                          ? 'bg-[#fffaeb] text-[#b54708] dark:bg-amber-950/80 dark:text-amber-400'
                                                          : 'bg-[#eff4ff] text-[#175cd3] dark:bg-blue-950/80 dark:text-blue-400'
                                                }`}
                                            >
                                                {n.type === 'success' ? (
                                                    <CheckCircle2 className="size-3.5" />
                                                ) : n.type === 'warning' ? (
                                                    <Activity className="size-3.5" />
                                                ) : (
                                                    <ShieldCheck className="size-3.5" />
                                                )}
                                            </span>
                                            <div className="min-w-0 flex-1">
                                                <div className="flex items-center justify-between gap-2">
                                                    <p
                                                        className={`truncate font-semibold ${
                                                            n.read ? 'text-[#344054] dark:text-gray-300' : 'text-[#101828] dark:text-white'
                                                        }`}
                                                    >
                                                        {n.title}
                                                    </p>
                                                    <span className="shrink-0 text-[10px] text-[#98a2b3] dark:text-gray-400">{n.time}</span>
                                                </div>
                                                <p className="mt-0.5 leading-4 text-[#667085] dark:text-gray-400">{n.description}</p>
                                            </div>
                                        </button>
                                    ))
                                )}
                            </div>

                            {isHrRole && (
                                <div className="flex items-center justify-between border-t border-[#eaecf0] bg-[#f9fafb] px-4 py-2.5 dark:border-gray-700 dark:bg-gray-800">
                                    <Link
                                        href={route('hr-settings')}
                                        onClick={() => setIsNotifOpen(false)}
                                        className="text-xs font-medium text-[#667085] hover:underline dark:text-gray-300"
                                    >
                                        Alert settings
                                    </Link>
                                    <Link
                                        href={route('hr-attendance-leave', { tab: 'attendance' })}
                                        onClick={() => setIsNotifOpen(false)}
                                        className="text-xs font-medium text-[#175cd3] hover:underline dark:text-blue-400"
                                    >
                                        Open Attendance &amp; Leave &rarr;
                                    </Link>
                                </div>
                            )}
                        </div>
                    )}
                </div>

                {/* Help Button & Popover */}
                <div ref={helpRef} className="relative hidden sm:block">
                    <button
                        type="button"
                        aria-label="Help"
                        onClick={() => {
                            setIsHelpOpen(!isHelpOpen);
                            setIsNotifOpen(false);
                        }}
                        className={`flex size-9 items-center justify-center rounded-md border transition-colors ${
                            isHelpOpen
                                ? 'border-[#175cd3] bg-[#eff4ff] text-[#175cd3] dark:border-gray-700 dark:bg-gray-800 dark:text-blue-400'
                                : 'border-transparent text-[#475467] hover:bg-[#f2f4f7] dark:text-gray-300 dark:hover:bg-gray-800'
                        }`}
                    >
                        <CircleHelp className="size-4" />
                    </button>

                    {isHelpOpen && (
                        <div className="absolute top-full right-0 z-50 mt-2 w-80 rounded-xl border border-[#eaecf0] bg-white p-4 text-xs shadow-2xl dark:border-gray-700 dark:bg-gray-900">
                            <h3 className="font-semibold text-[#101828] dark:text-white">HR Workspace Quick Guide</h3>
                            <ul className="mt-2.5 space-y-2 leading-5 text-[#475467] dark:text-gray-300">
                                <li>
                                    <strong className="text-[#101828] dark:text-white">Automated Attendance:</strong> Use{' '}
                                    <em>Auto-record from schedule</em> in Attendance &amp; Leave to generate daily logs from shifts and approved
                                    leave.
                                </li>
                                <li>
                                    <strong className="text-[#101828] dark:text-white">Live Clock In/Out:</strong> Employees and HR can stamp live check-in
                                    and check-out times in one click.
                                </li>
                                <li>
                                    <strong className="text-[#101828] dark:text-white">Notification Control:</strong> Manage which HR alerts appear in
                                    Settings &rarr; Notification preferences.
                                </li>
                            </ul>
                        </div>
                    )}
                </div>

                {/* User Avatar */}
                <Link
                    href={route(profileRoute)}
                    className="flex items-center gap-2 rounded-full p-0.5 hover:ring-2 hover:ring-[#175cd3]/30 transition-all"
                    title="View My Profile"
                >
                    {auth.user.avatar ? (
                        <img src={auth.user.avatar} alt={auth.user.name} className="size-8 rounded-full object-cover ring-2 ring-[#067647]" />
                    ) : (
                        <div className="flex size-8 items-center justify-center rounded-full bg-[#d1fadf] text-xs font-semibold text-[#067647] dark:bg-emerald-950 dark:text-emerald-300">
                            {initials}
                        </div>
                    )}
                    <span className="hidden max-w-32 truncate text-sm font-medium text-[#344054] dark:text-gray-200 sm:block">
                        {auth.user.name}
                    </span>
                </Link>
            </div>
        </header>
    );
}
