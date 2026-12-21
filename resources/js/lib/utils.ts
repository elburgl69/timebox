import type { InertiaLinkProps } from '@inertiajs/vue3';
import { router } from '@inertiajs/vue3';

export function toUrl(href: NonNullable<InertiaLinkProps['href']>) {
    return typeof href === 'string' ? href : href?.url;
}

/**
 * Click handler for Quasar items and buttons rendered as links (`tag="a"` / `:href`):
 * visits the page through Inertia, but leaves ctrl/cmd/shift/middle clicks to the
 * browser so links can still be opened in a new tab.
 */
export function visitLink(
    event: Event,
    href: NonNullable<InertiaLinkProps['href']>,
): void {
    if (
        event instanceof MouseEvent &&
        (event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey ||
            event.button !== 0)
    ) {
        return;
    }

    event.preventDefault();
    router.visit(href);
}
