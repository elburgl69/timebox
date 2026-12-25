import type { InertiaLinkProps } from '@inertiajs/vue3';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    /** A Material Icons name, e.g. "calendar_month". */
    icon?: string;
    isActive?: boolean;
    /** The path the item is active for, including the pages below it, when that differs from href. */
    section?: string;
};

/** A page-specific panel shown in the app drawer (see AppLayout). */
export type DrawerPanel = {
    title: string;
    /** A Material Icons name. */
    icon: string;
};
