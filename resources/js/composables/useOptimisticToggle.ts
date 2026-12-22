import { router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import { notifyError } from '@/composables/useToast';

type Pending = { done: boolean; token: symbol };

// Berurutan supaya ketukan cepat tidak saling membatalkan.
let queue: Promise<void> = Promise.resolve();

export function useOptimisticToggle() {
    const pending = reactive(new Map<string, Pending>());

    const isDone = (key: string, actual: boolean): boolean =>
        pending.get(key)?.done ?? actual;

    function toggle(
        key: string,
        url: string,
        done: boolean,
        data: Record<string, string> = {},
    ): void {
        const token = Symbol(key);
        pending.set(key, { done, token });

        if (done) {
            navigator.vibrate?.(30);
        }

        queue = queue.then(
            () =>
                new Promise<void>((resolve) => {
                    let saved = false;
                    let message = 'Gagal menyimpan. Coba lagi.';

                    router.post(
                        url,
                        { ...data, done },
                        {
                            async: true,
                            showProgress: false,
                            preserveScroll: true,
                            preserveState: true,
                            onSuccess: () => (saved = true),
                            onError: (errors) => {
                                message = Object.values(errors)[0];
                            },
                            onFinish: () => {
                                if (pending.get(key)?.token === token) {
                                    pending.delete(key);
                                }

                                if (!saved) {
                                    notifyError(message);
                                }

                                resolve();
                            },
                        },
                    );
                }),
        );
    }

    return { isDone, toggle };
}
