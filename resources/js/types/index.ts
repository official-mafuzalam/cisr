import type { LucideIcon } from 'lucide-vue-next';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
    badge?: number;
}

export interface SharedData {
    [key: string]: unknown;
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    notifications?: {
        unreadCount: number;
        recent: SafeNotification[];
    };
    errors?: Record<string, string>;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export interface SafeNotification {
    id: string;
    ticket_no: string;
    title: string;
    message: string;
    request_id: number;
    read_at: string | null;
    created_at: string | null;
}

export interface User {
    id: number;
    name: string;
    email: string;
    role: 'requester' | 'handler' | 'supervisor' | 'admin';
    requester_type: 'student' | 'faculty' | 'staff' | null;
    university_id: string | null;
    phone: string | null;
    department_id: number | null;
    is_active: boolean;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;
