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

import type { Page, SharedPageProps } from '@inertiajs/core';
import { router, useHttp } from '@inertiajs/vue3';
import { Notify } from 'quasar';
import type { Ref } from 'vue';
import { readonly, ref } from 'vue';
import { __ } from '@/lib/i18n';
import { calendar } from '@/routes';
import {
    destroy as destroySubscription,
    store as storeSubscription,
    test as testSubscription,
} from '@/routes/push-subscriptions';
import type { TimeboxAlarm } from '@/types';

/**
 * The alarm of a started time box: time to write in the focus item's log what was done. The server sends it by web
 * push (`timebox:send-alarms`), which the operating system shows even when Timebox isn't open; while Timebox is open,
 * the page raises it too, on time and without the push service, and opens the log.
 */

/** A time box whose log is to be opened, when its alarm goes or its notification is clicked. */
export type LogRequest = {
    timeboxItemId: number;
    /** The day it is on, YYYY-MM-DD: the calendar opens there when it doesn't show it. */
    date: string;
};

/** Whether alarms reach this device when Timebox isn't open. */
export type PushStatus = 'unavailable' | 'blocked' | 'off' | 'on';

type AppPage = Page<SharedPageProps>;

/** A message from the service worker (resources/js/service-worker/sw.ts). */
type WorkerMessage = {
    type?: string;
    data?: { timeboxItemId?: number; url?: string };
};

/** The alarms already raised on this device, so another tab or the push doesn't raise them again. */
const HANDLED_KEY = 'timebox-handled-alarms';
/** An alarm found this much later, when the page loads, is no longer raised. */
const STALE_AFTER_MS = 30 * 60 * 1000;
/** The toast that says alarms only work while Timebox is open is shown once per session. */
const WHILE_OPEN_KEY = 'timebox-alarms-while-open-told';

/** The log the calendar page is to open; it clears this once it has. */
const logRequest = ref<LogRequest | null>(null);
/** Whether alarms reach this device when Timebox isn't open. */
const pushStatus = ref<PushStatus>('unavailable');

let page: AppPage | null = null;
const timers = new Map<number, ReturnType<typeof setTimeout>>();
const alarms = new Map<number, TimeboxAlarm>();

/** The ids of the alarms already raised on this device. */
function handledAlarms(): number[] {
    try {
        return JSON.parse(
            localStorage.getItem(HANDLED_KEY) ?? '[]',
        ) as number[];
    } catch {
        return [];
    }
}

/** Mark an alarm as raised; false when it already was, by this tab or another. */
function claim(timeboxItemId: number): boolean {
    const handled = handledAlarms();

    if (handled.includes(timeboxItemId)) {
        return false;
    }

    localStorage.setItem(
        HANDLED_KEY,
        JSON.stringify([...handled, timeboxItemId].slice(-50)),
    );

    return true;
}

/** A short two-tone chime, when the browser allows sound without a click. */
function chime(): void {
    try {
        const audio = new AudioContext();

        [880, 660].forEach((frequency, index) => {
            const oscillator = audio.createOscillator();
            const gain = audio.createGain();
            const start = audio.currentTime + index * 0.25;

            oscillator.frequency.value = frequency;
            gain.gain.setValueAtTime(0.15, start);
            gain.gain.exponentialRampToValueAtTime(0.001, start + 0.4);
            oscillator.connect(gain).connect(audio.destination);
            oscillator.start(start);
            oscillator.stop(start + 0.4);
        });

        void audio.resume();
    } catch {
        // No sound: the dialog or the toast still shows.
    }
}

/** Visit the calendar on the time box's day, which opens its log. */
function visitLog(request: LogRequest): void {
    router.visit(
        calendar({ query: { date: request.date, log: request.timeboxItemId } }),
    );
}

/**
 * Open the log of a time box: on the calendar the page opens it, elsewhere a toast offers to.
 *
 * @param request - The time box.
 * @param title - Its title, for the toast.
 */
function openLog(request: LogRequest, title: string): void {
    if (page?.component === 'Calendar') {
        logRequest.value = request;

        return;
    }

    Notify.create({
        type: 'info',
        icon: 'alarm',
        message: __('Time to update the log of :title.', { title }),
        timeout: 0,
        actions: [
            {
                label: __('Open log'),
                color: 'white',
                handler: () => visitLog(request),
            },
            { icon: 'close', color: 'white', 'aria-label': __('Close') },
        ],
    });
}

/** Raise an alarm on this device once: a chime, and the log opens (or a toast offers to open it). */
function raise(alarm: TimeboxAlarm): void {
    if (!claim(alarm.timeboxItemId)) {
        return;
    }

    chime();

    // Without web push, the open page is all there is: say so outside the browser too when it is in the background.
    if (
        document.hidden &&
        pushStatus.value !== 'on' &&
        'Notification' in window &&
        Notification.permission === 'granted'
    ) {
        new Notification(
            __('Time to update the log of :title.', { title: alarm.title }),
            {
                body: __('Write in the log what you got done.'),
                tag: `timebox-alarm-${alarm.timeboxItemId}`,
            },
        );
    }

    openLog(
        { timeboxItemId: alarm.timeboxItemId, date: alarm.date },
        alarm.title,
    );
}

/** Set a timer for every alarm still to go on the page; raise the ones that are due. */
function schedule(next: TimeboxAlarm[]): void {
    timers.forEach((timer) => clearTimeout(timer));
    timers.clear();
    alarms.clear();

    for (const alarm of next) {
        if (!alarm.alarmAt) {
            continue;
        }

        const delay = new Date(alarm.alarmAt).getTime() - Date.now();

        alarms.set(alarm.timeboxItemId, alarm);

        if (delay > -STALE_AFTER_MS) {
            timers.set(
                alarm.timeboxItemId,
                setTimeout(() => raise(alarm), Math.max(delay, 0)),
            );
        }
    }
}

/** Raise the alarms that are due: background tabs are throttled, so their timers can fire late. */
function raiseDue(): void {
    for (const alarm of alarms.values()) {
        const due = alarm.alarmAt ? new Date(alarm.alarmAt).getTime() : NaN;

        if (due <= Date.now() && due > Date.now() - STALE_AFTER_MS) {
            raise(alarm);
        }
    }
}

/** A message from the service worker: a push alarm arrived, or its notification was clicked. */
function workerMessage(event: MessageEvent<WorkerMessage>): void {
    const timeboxItemId = event.data?.data?.timeboxItemId;

    if (!timeboxItemId) {
        return;
    }

    const url = new URL(event.data.data?.url ?? '', window.location.origin);
    const request = {
        timeboxItemId,
        date: url.searchParams.get('date') ?? '',
    };
    const title = alarms.get(timeboxItemId)?.title ?? '';

    if (event.data.type === 'OPEN_TIMEBOX_LOG') {
        claim(timeboxItemId);
        openLog(request, title);
    } else if (event.data.type === 'TIMEBOX_ALARM' && claim(timeboxItemId)) {
        openLog(request, title);
    }
}

/** The public key as the push manager takes it. */
function applicationServerKey(key: string): Uint8Array<ArrayBuffer> {
    const base64 = (key + '='.repeat((4 - (key.length % 4)) % 4))
        .replaceAll('-', '+')
        .replaceAll('_', '/');
    const bytes = atob(base64);

    return Uint8Array.from(bytes, (character) => character.charCodeAt(0));
}

/** The service worker's registration; none while the Vite dev server runs (usePwa). */
async function registration(): Promise<ServiceWorkerRegistration | undefined> {
    return 'serviceWorker' in navigator && 'PushManager' in window
        ? navigator.serviceWorker.getRegistration()
        : undefined;
}

/** Find out whether alarms reach this device when Timebox isn't open. */
async function updatePushStatus(): Promise<void> {
    const worker = await registration();

    if (
        !page?.props.webPushPublicKey ||
        !worker ||
        !('Notification' in window)
    ) {
        pushStatus.value = 'unavailable';
    } else if (Notification.permission === 'denied') {
        pushStatus.value = 'blocked';
    } else {
        pushStatus.value =
            Notification.permission === 'granted' &&
            (await worker.pushManager.getSubscription())
                ? 'on'
                : 'off';
    }
}

/**
 * Subscribe this device to the user's alarms and tell the server, with permission already given. A subscription made
 * with another public key (after the server's keys changed) is replaced.
 */
async function subscribe(key: string): Promise<void> {
    const worker = await registration();

    if (!worker) {
        return;
    }

    const serverKey = applicationServerKey(key);
    let subscription = await worker.pushManager.getSubscription();
    const subscribedKey = subscription?.options.applicationServerKey;

    if (
        subscription &&
        subscribedKey &&
        new Uint8Array(subscribedKey).toString() !== serverKey.toString()
    ) {
        await subscription.unsubscribe();
        subscription = null;
    }

    subscription ??= await worker.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: serverKey,
    });

    const json = subscription.toJSON();

    await useHttp({
        endpoint: json.endpoint ?? '',
        keys: json.keys ?? {},
        contentEncoding:
            PushManager.supportedContentEncodings?.[0] ?? 'aes128gcm',
    }).submit(storeSubscription());

    pushStatus.value = 'on';
}

/** Say once per session that the alarm only works while Timebox is open on this device. */
function tellAlarmsOnlyWhileOpen(): void {
    if (sessionStorage.getItem(WHILE_OPEN_KEY)) {
        return;
    }

    sessionStorage.setItem(WHILE_OPEN_KEY, 'true');
    Notify.create({
        type: 'info',
        message: /iPhone|iPad/.test(navigator.userAgent)
            ? __(
                  'The alarm goes while Timebox is open. Add Timebox to your Home Screen to get it when Timebox is closed too.',
              )
            : __('The alarm goes while Timebox is open on this device.'),
    });
}

/**
 * Turn alarms on for this device: ask for permission to show notifications, and subscribe to the user's alarms. Call
 * it from a click, because browsers only ask for permission after one.
 */
async function enableAlarms(): Promise<void> {
    const key = page?.props.webPushPublicKey;

    if (!key || !('Notification' in window)) {
        tellAlarmsOnlyWhileOpen();

        return;
    }

    const permission =
        Notification.permission === 'default'
            ? await Notification.requestPermission()
            : Notification.permission;

    if (permission !== 'granted') {
        pushStatus.value = 'blocked';
        Notify.create({
            type: 'warning',
            message: __(
                "Notifications are blocked for Timebox. Allow them in your browser's site settings to get the alarm when Timebox is in the background.",
            ),
        });

        return;
    }

    if (!(await registration())) {
        tellAlarmsOnlyWhileOpen();

        return;
    }

    try {
        await subscribe(key);
    } catch {
        tellAlarmsOnlyWhileOpen();
    }
}

/** Send a test alarm to the user's devices (Settings → Timebox). */
async function sendTestAlarm(): Promise<void> {
    await useHttp().submit(testSubscription());
}

/**
 * Stop this device getting the user's alarms, before logging out: on a shared device the next user mustn't get them.
 * Gives up after a few seconds, offline for one, so logging out never waits long.
 */
export async function forgetThisDevice(): Promise<void> {
    const forget = async (): Promise<void> => {
        const subscription = await (
            await registration()
        )?.pushManager.getSubscription();

        if (!subscription) {
            return;
        }

        await useHttp({ endpoint: subscription.endpoint }).submit(
            destroySubscription(),
        );
        await subscription.unsubscribe();
    };

    await Promise.race([
        forget().catch(() => undefined),
        new Promise((resolve) => setTimeout(resolve, 3000)),
    ]);
}

/** Follow a page that arrived: the alarms still to go, and whether this device is subscribed. */
function pageArrived(arrived: AppPage): void {
    const wasLoggedIn = Boolean(page?.props.auth.user);

    page = arrived;
    schedule(arrived.props.timeboxAlarms ?? []);

    // Keep the server's record of this device current, for instance after logging in again.
    if (
        arrived.props.auth.user &&
        !wasLoggedIn &&
        arrived.props.webPushPublicKey &&
        'Notification' in window &&
        Notification.permission === 'granted'
    ) {
        void subscribe(arrived.props.webPushPublicKey)
            .catch(() => undefined)
            .finally(() => void updatePushStatus());
    } else {
        void updatePushStatus();
    }
}

/**
 * Raise the alarms of the user's started time boxes while Timebox is open, and open the log when a push alarm arrives
 * or its notification is clicked. app.ts calls this once.
 */
export function initializeTimeboxAlarms(): void {
    router.on('navigate', (event) => pageArrived(event.detail.page));
    router.on('success', (event) => pageArrived(event.detail.page));

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            raiseDue();
        }
    });

    navigator.serviceWorker?.addEventListener('message', workerMessage);
}

export type UseTimeboxAlarmsReturn = {
    /** The log the calendar page is to open; it calls `logOpened()` once it has. */
    logRequest: Readonly<Ref<LogRequest | null>>;
    logOpened: () => void;
    /** Whether alarms reach this device when Timebox isn't open. */
    pushStatus: Readonly<Ref<PushStatus>>;
    enableAlarms: () => Promise<void>;
    sendTestAlarm: () => Promise<void>;
    /** Visit the calendar on a time box's day, opening its log. */
    visitLog: (request: LogRequest) => void;
};

/**
 * The alarms of started time boxes: turning them on for this device, and the log to open when one goes.
 */
export function useTimeboxAlarms(): UseTimeboxAlarmsReturn {
    return {
        logRequest: readonly(logRequest),
        logOpened: () => (logRequest.value = null),
        pushStatus: readonly(pushStatus),
        enableAlarms,
        sendTestAlarm,
        visitLog,
    };
}
