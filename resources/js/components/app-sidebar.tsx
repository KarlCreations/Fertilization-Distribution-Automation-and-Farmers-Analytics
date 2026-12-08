import { NavMain } from '@/components/nav-main';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { LayoutGrid, Settings, Sprout, UserRound } from 'lucide-react';
import AppLogo from './app-logo';
import { type SharedData } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        url: '/dashboard',
        icon: LayoutGrid,
    },
];

export function AppSidebar() {
    const { auth } = usePage<SharedData>().props;
    const farmerNavigation: NavItem[] = auth.user.role === 'farmer' ? [
        { title: 'Overview', url: route('farmer-dashboard'), icon: LayoutGrid },
        { title: 'Offerings', url: `${route('farmer-dashboard')}?view=offerings`, icon: Sprout },
        { title: 'Profile', url: `${route('farmer-dashboard')}?view=profile`, icon: UserRound },
        { title: 'Settings', url: `${route('farmer-dashboard')}?view=settings`, icon: Settings },
    ] : [];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={auth.user.role === 'farmer' ? route('farmer-dashboard') : '/dashboard'} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={auth.user.role === 'farmer' ? farmerNavigation : mainNavItems} />
            </SidebarContent>

            <SidebarFooter />
        </Sidebar>
    );
}
