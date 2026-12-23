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
};

/** A page-specific panel shown in the app drawer below the navigation (see AppLayout). */
export type DrawerPanel = {
    title: string;
    /** A Material Icons name, shown in the collapsed icon strip. */
    icon: string;
};
