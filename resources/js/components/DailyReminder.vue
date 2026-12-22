<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import PageSection from '@/components/PageSection.vue';
import { Button } from '@/components/ui/button';
import { Field, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import { notifyError } from '@/composables/useToast';
import { destroy, test, update } from '@/routes/reminder';

const props = defineProps<{
    time: string | null;
    /** Kunci publik VAPID. */
    publicKey: string;
    endpoints: string[];
}>();

const busy = ref(false);
const endpoint = ref<string | null>(null);
const problem = ref('');

const active = computed(() => props.time !== null);
const here = computed(
    () => endpoint.value !== null && props.endpoints.includes(endpoint.value),
);

async function registration(): Promise<ServiceWorkerRegistration | null> {
    return 'serviceWorker' in navigator && 'PushManager' in window
        ? ((await navigator.serviceWorker.getRegistration()) ?? null)
        : null;
}

onMounted(async () => {
    const worker = await registration();

    if (!worker) {
        problem.value = /iPhone|iPad/.test(navigator.userAgent)
            ? 'Di iPhone, pasang Pelita ke layar utama dulu, lalu buka dari sana.'
            : 'Browser ini belum mendukung pengingat.';

        return;
    }

    endpoint.value =
        (await worker.pushManager.getSubscription())?.endpoint ?? null;
});

async function subscribe(): Promise<string | null> {
    const worker = await registration();

    if (!worker) {
        notifyError(problem.value || 'Muat ulang halaman, lalu coba lagi.');

        return null;
    }

    if ((await Notification.requestPermission()) !== 'granted') {
        notifyError('Izinkan notifikasi Pelita di pengaturan browser dulu.');

        return null;
    }

    const options = {
        userVisibleOnly: true,
        applicationServerKey: props.publicKey,
    };

    try {
        return (await worker.pushManager.subscribe(options)).endpoint;
    } catch {
        // Langganan lama memakai kunci server yang berbeda.
        await (await worker.pushManager.getSubscription())?.unsubscribe();

        return (await worker.pushManager.subscribe(options)).endpoint;
    }
}

const options = {
    preserveScroll: true,
    onError: (errors: Record<string, string>) =>
        notifyError(Object.values(errors)[0]),
    onFinish: () => (busy.value = false),
};

async function enable(): Promise<void> {
    busy.value = true;

    try {
        endpoint.value = await subscribe();
    } catch (error) {
        endpoint.value = null;
        notifyError(
            `Pengingat gagal diaktifkan di perangkat ini. (${error instanceof Error ? `${error.name}: ${error.message}` : error})`,
        );
    }

    if (endpoint.value) {
        router.put(
            update().url,
            { time: props.time ?? '20:00', endpoint: endpoint.value },
            options,
        );
    } else {
        busy.value = false;
    }
}

function disable(): void {
    busy.value = true;
    router.delete(destroy().url, options);
}

function changeTime(event: Event): void {
    const time = (event.target as HTMLInputElement).value;

    if (time && time !== props.time) {
        router.put(update().url, { time }, options);
    }
}

const tryNow = () => router.post(test().url, {}, options);
</script>

<template>
    <PageSection
        title="Pengingat harian"
        description="Hanya dikirim kalau masih ada habit yang belum menyala."
    >
        <template #action>
            <Switch
                :model-value="active"
                :disabled="busy || (!active && problem !== '')"
                aria-label="Pengingat harian"
                data-test="reminder-switch"
                @update:model-value="active ? disable() : enable()"
            />
        </template>
        <p v-if="problem" class="text-sm text-muted-foreground">
            {{ problem }}
        </p>
        <p
            v-if="busy && !here"
            class="text-sm text-muted-foreground"
            role="status"
        >
            Menghubungkan perangkat ini...
        </p>
        <div v-if="active" class="flex flex-wrap items-end gap-3 pt-2">
            <Field class="w-36">
                <FieldLabel for="reminder_time">Jam</FieldLabel>
                <Input
                    id="reminder_time"
                    type="time"
                    :model-value="time ?? ''"
                    @change="changeTime"
                />
            </Field>
            <Button v-if="here" variant="outline" @click="tryNow"
                >Coba sekarang</Button
            >
            <Button
                v-else-if="!problem"
                variant="outline"
                :disabled="busy"
                @click="enable"
                >Aktifkan di perangkat ini</Button
            >
        </div>
    </PageSection>
</template>
