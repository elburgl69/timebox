import { router } from '@inertiajs/vue3';
import { Notify } from 'quasar';
import type { FlashToast } from '@/types/ui';

const notifyTypes: Record<FlashToast['type'], string> = {
    success: 'positive',
    info: 'info',
    warning: 'warning',
    error: 'negative',
};

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        Notify.create({
            type: notifyTypes[data.type],
            message: data.message,
            // Long enough to read: Quasar's 5 seconds, or more for a longer message.
            timeout: Math.max(5000, data.message.length * 60),
        });
    });
}
