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

import { onBeforeUnmount } from 'vue';

/** How far a horizontal scroll goes for one day: about one notch of a mouse wheel. */
const PIXELS_PER_DAY = 100;

/** How long scrolling has to stop before the days in between are skipped and the new days load. */
const SETTLE_MS = 300;

/** A touch swipe: quick (a slow drag is a selection or a time box being moved) and mostly sideways. */
const SWIPE_MIN_PIXELS = 50;
const SWIPE_MAX_MS = 500;

/**
 * Move the calendar by days with a horizontal scroll (a trackpad, or Shift with the mouse wheel) or a touch
 * swipe. The calendar follows each day at once, and loads the days it ended on once the scrolling stops.
 *
 * @param options.dayWidth - The width of one day column in pixels, by which a swipe is measured.
 * @param options.step - Move the calendar by this many days (negative goes back), for every day scrolled.
 * @param options.settle - Load the days the calendar ended on, once the scrolling has stopped.
 * @returns The calendar wrapper's listeners `onWheel`, `onTouchStart` and `onTouchEnd`; `cancel()`, which forgets
 *     a pending move; and `isPending()`.
 */
export function useDayScroll(options: {
    dayWidth: () => number;
    step: (days: number) => void;
    settle: () => void;
}) {
    let pixels = 0;
    let settleTimer: ReturnType<typeof setTimeout> | undefined;
    let touchStart: { x: number; y: number; time: number } | null = null;

    /**
     * Move the calendar now, and settle once no further move follows within SETTLE_MS.
     *
     * @param days - The days to move; negative goes back.
     */
    function move(days: number): void {
        options.step(days);
        clearTimeout(settleTimer);
        settleTimer = setTimeout(() => {
            settleTimer = undefined;
            pixels = 0;
            options.settle();
        }, SETTLE_MS);
    }

    /**
     * Move by days on a sideways scroll: a trackpad's horizontal scroll, or the mouse wheel with Shift. Scrolling
     * that is mostly vertical is left to the browser.
     */
    function onWheel(event: WheelEvent): void {
        const sideways =
            event.deltaX !== 0
                ? event.deltaX
                : event.shiftKey
                  ? event.deltaY
                  : 0;

        if (
            sideways === 0 ||
            (!event.shiftKey && Math.abs(sideways) < Math.abs(event.deltaY))
        ) {
            return;
        }

        // Keep the browser from going back or forward in its history on a trackpad swipe.
        event.preventDefault();

        const scale =
            event.deltaMode === WheelEvent.DOM_DELTA_LINE
                ? 40
                : event.deltaMode === WheelEvent.DOM_DELTA_PAGE
                  ? 800
                  : 1;
        pixels += sideways * scale;

        const days = Math.trunc(pixels / PIXELS_PER_DAY);

        if (days !== 0) {
            pixels -= days * PIXELS_PER_DAY;
            move(days);
        }
    }

    /** Remember where and when a one-finger touch starts, to tell a swipe from a drag. */
    function onTouchStart(event: TouchEvent): void {
        const touch = event.touches[0];
        touchStart =
            event.touches.length === 1
                ? { x: touch.clientX, y: touch.clientY, time: event.timeStamp }
                : null;
    }

    /**
     * Move by as many days as a quick, mostly sideways swipe covered. Swiping to the left shows later days.
     */
    function onTouchEnd(event: TouchEvent): void {
        const start = touchStart;
        const touch = event.changedTouches[0];
        touchStart = null;

        if (!start || !touch || event.timeStamp - start.time > SWIPE_MAX_MS) {
            return;
        }

        const dx = touch.clientX - start.x;
        const dy = touch.clientY - start.y;

        if (
            Math.abs(dx) < SWIPE_MIN_PIXELS ||
            Math.abs(dx) < 2 * Math.abs(dy)
        ) {
            return;
        }

        // Swiping to the left shows later days, like turning a page.
        const days = Math.max(1, Math.round(Math.abs(dx) / options.dayWidth()));
        move(dx < 0 ? days : -days);
    }

    /** Forget a pending move, e.g. when a toolbar button moves the calendar instead. */
    function cancel(): void {
        clearTimeout(settleTimer);
        settleTimer = undefined;
        pixels = 0;
    }

    /** Whether the calendar was moved and its days haven't been loaded yet. */
    function isPending(): boolean {
        return settleTimer !== undefined;
    }

    onBeforeUnmount(cancel);

    return { onWheel, onTouchStart, onTouchEnd, cancel, isPending };
}
