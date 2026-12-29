/*
 * Timebox
 * Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

import type { Ref } from 'vue';
import { ref } from 'vue';

/**
 * Whether the drawer is open on a narrow screen (below 1024px), where it slides over the page instead of sitting
 * next to it (AppLayout). Shared, so a page's own panel in the drawer can close it.
 */
const visibleOnMobile = ref(false);

/** Close the drawer on a narrow screen, so the page under it can be reached. */
function stepAside(): void {
    visibleOnMobile.value = false;
}

export type UseAppDrawerReturn = {
    /** Whether the drawer is open on a narrow screen, where it slides over the page. */
    visibleOnMobile: Ref<boolean>;
    /** Close the drawer on a narrow screen, for instance while a focus item is dragged out of it. */
    stepAside: () => void;
};

/**
 * The layout's drawer on narrow screens: AppLayout opens and closes it, and the calendar's focus item list closes
 * it when a focus item is dragged out of it, so the item can be dropped anywhere in the calendar.
 *
 * @returns `visibleOnMobile` and `stepAside()`.
 */
export function useAppDrawer(): UseAppDrawerReturn {
    return { visibleOnMobile, stepAside };
}
