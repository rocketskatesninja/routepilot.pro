import type { LucideIcon } from '@lucide/vue';

export interface Auth {
    user: User;
    role?: string | null;
    impersonating?: boolean;
    unread?: number;
    counts?: NavCounts; // the sidebar's link numbers (App\Support\NavCounts)
}

export interface NavCounts {
    requests?: number;
    work_orders?: number;
    reports?: number;
}

export interface Tenant {
    id: number;
    name: string;
    slug: string;
    brand_color: string | null;
    logo_path: string | null;
    timezone: string;
    customer_billing: boolean; // bills its customers through RoutePilot (not its own subscription)
    inventory_tracking: boolean; // counts its stock and repair parts in RoutePilot
    landing_page: boolean; // has a public website from RoutePilot
    ai_assistant: boolean; // its people have the AI assistant in the app
    show_prices: boolean; // customers see its service prices (off: "Price on request", priced per pool on approval)
}

/** The parts of RoutePilot a company can switch off. */
export type TenantFeature = 'customer_billing' | 'inventory_tracking' | 'landing_page' | 'ai_assistant' | 'show_prices';

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
    also?: string[]; // other pages this menu item stands for (it stays lit on them and under them)
    badge?: number; // a count shown on the link (hidden at 0)
    note?: string; // a short muted word after the title ("offline"); the link is shown dimmed
}

export interface BillingState {
    status: 'none' | 'trialing' | 'expired' | 'active' | 'past_due' | 'canceled';
    on_trial: boolean;
    subscribed: boolean;
    locked: boolean;
    trial_ends_at: string | null;
    trial_days_left: number;
    usage: {
        base: number;
        overage_total: number;
        estimated_total: number;
        pools: { used: number; included: number; over: number; unit_price: number; overage: number };
        agents: number; // techs: unlimited and free, counted to show company size
    };
}

export interface OnboardingStep {
    key: string;
    label: string;
    href: string;
    done: boolean;
    optional: boolean;
}

export interface Onboarding {
    steps: OnboardingStep[];
    done: number;
    total: number;
    complete: boolean;
    dismissed: boolean;
}

// The index signature matches Inertia's PageProps, which usePage<T>() requires of T.
export interface SharedData {
    [key: string]: unknown;
    name: string;
    sidebarOpen: boolean;
    auth: Auth;
    tenant: Tenant | null;
    billing: BillingState | null;
    flash: { success: string | null; error: string | null };
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export interface User {
    id: number;
    tenant_id: number | null;
    first_name: string;
    last_name: string | null;
    name: string;
    email: string;
    role: string;
    avatar?: string;
    avatar_path?: string | null;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;
