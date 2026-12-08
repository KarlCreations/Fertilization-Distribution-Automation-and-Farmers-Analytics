import { LucideIcon } from 'lucide-react';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface HrWorkspaceEmployee {
    id: number;
    name: string;
    employee_code: string;
    department: string | null;
    position: string | null;
}

export interface HrWorkspaceNotification {
    id: string;
    title: string;
    description: string;
    time: string;
    type: 'success' | 'info' | 'warning';
    href: string;
}

export interface HrWorkspaceData {
    employees: HrWorkspaceEmployee[];
    notifications: HrWorkspaceNotification[];
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    hrWorkspace?: HrWorkspaceData | null;
    notifications: {
        unreadCount: number;
        items: {
            id: number;
            title: string;
            description: string;
            href: string;
            createdAt: string;
            isRead: boolean;
            type?: string;
        }[];
    };
    flash: {
        success?: string;
        error?: string;
    };
    [key: string]: unknown;
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    preferences?: {
        default_dashboard?: string;
    } | null;
    [key: string]: unknown; // This allows for additional properties...
}
