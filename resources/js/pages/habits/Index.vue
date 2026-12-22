<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { useEventListener } from '@vueuse/core';
import {
    Archive,
    ArchiveRestore,
    ArrowDown,
    ArrowUp,
    Ellipsis,
    GripVertical,
    Pencil,
    Plus,
    Sprout,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref, useTemplateRef, watch } from 'vue';
import BandTabs from '@/components/BandTabs.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import HabitIcon from '@/components/HabitIcon.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import AppShell from '@/layouts/AppShell.vue';
import { index as activities } from '@/routes/activities';
import {
    archive,
    create,
    destroy,
    edit,
    index,
    reorder,
    show,
} from '@/routes/habits';
import type { Habit } from '@/types';

const props = defineProps<{ active: Habit[]; archived: Habit[] }>();

const tab = ref<'active' | 'archived'>('active');
const items = ref<Habit[]>([]);
watch(
    () => props.active,
    (active) => (items.value = [...active]),
    { immediate: true },
);

const visible = computed(() =>
    tab.value === 'active' ? items.value : props.archived,
);

const frequency = (habit: Habit) =>
    habit.frequency_type === 'daily'
        ? 'Harian'
        : `${habit.target_per_week}x seminggu`;

const toggleArchive = (habit: Habit) =>
    router.patch(archive(habit.id), {}, { preserveScroll: true });

const deleting = ref<Habit | null>(null);
const confirming = ref(false);

function askDelete(habit: Habit): void {
    deleting.value = habit;
    confirming.value = true;
}

const list = useTemplateRef<HTMLElement>('list');
const dragging = ref<number | null>(null);

function move(from: number, to: number): void {
    if (to < 0 || to >= items.value.length || from === to) {
        return;
    }

    const next = [...items.value];
    next.splice(to, 0, ...next.splice(from, 1));
    items.value = next;
}

function saveOrder(): void {
    const ids = items.value.map((habit) => habit.id);

    if (ids.join() === props.active.map((habit) => habit.id).join()) {
        return;
    }

    router.post(
        reorder(),
        { ids },
        {
            preserveScroll: true,
            preserveState: true,
            onError: () => (items.value = [...props.active]),
        },
    );
}

function moveAndSave(from: number, to: number): void {
    move(from, to);
    saveOrder();
}

function drag(event: PointerEvent): void {
    if (dragging.value === null) {
        return;
    }

    const from = items.value.findIndex((habit) => habit.id === dragging.value);
    const to = [...(list.value?.children ?? [])].findIndex((row) => {
        const box = row.getBoundingClientRect();

        return event.clientY >= box.top && event.clientY <= box.bottom;
    });

    if (to !== -1) {
        move(from, to);
    }
}

function endDrag(): void {
    if (dragging.value !== null) {
        dragging.value = null;
        saveOrder();
    }
}

// Di window supaya drag tidak putus saat urutan berubah.
useEventListener('pointermove', drag);
useEventListener(['pointerup', 'pointercancel'], endDrag);
</script>

<template>
    <AppShell title="Kelola">
        <template #actions>
            <Button as-child>
                <Link :href="create()"><Plus /> Tambah</Link>
            </Button>
        </template>

        <template #band>
            <BandTabs
                label="Kelola"
                :items="[
                    { title: 'Habit', href: index(), active: true },
                    { title: 'Kegiatan', href: activities(), active: false },
                ]"
            />
        </template>

        <h2 v-if="tab === 'archived'" class="text-lg font-extrabold">Arsip</h2>

        <EmptyState
            v-if="!visible.length"
            :icon="tab === 'active' ? Sprout : Archive"
            :title="tab === 'active' ? 'Belum ada habit' : 'Arsip kosong'"
            :description="
                tab === 'active'
                    ? 'Tambahkan kebiasaan pertama yang ingin kamu jaga.'
                    : 'Habit yang diarsipkan tetap dihitung di statistik.'
            "
        />

        <ul v-else ref="list" class="-mt-4">
            <li
                v-for="(habit, position) in visible"
                :key="habit.id"
                class="flex min-h-15 items-center gap-2 border-b bg-background"
                :class="{
                    'relative z-10 shadow-lg': dragging === habit.id,
                }"
                data-test="habit-row"
            >
                <span
                    v-if="tab === 'active'"
                    class="-ml-2 cursor-grab touch-none p-2 text-muted-foreground"
                    aria-hidden="true"
                    data-test="drag-handle"
                    @pointerdown.prevent="dragging = habit.id"
                >
                    <GripVertical class="size-4" />
                </span>
                <Link
                    :href="show(habit.id)"
                    class="flex min-w-0 flex-1 items-center gap-3 self-stretch"
                >
                    <HabitIcon :name="habit.icon" class="size-6" />
                    <span
                        class="line-clamp-2 min-w-0 flex-1 leading-tight font-extrabold md:text-lg"
                        data-test="habit-name"
                        >{{ habit.name }}</span
                    >
                    <span class="shrink-0 text-sm text-muted-foreground">{{
                        frequency(habit)
                    }}</span>
                </Link>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            :aria-label="`Menu ${habit.name}`"
                        >
                            <Ellipsis />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem as-child>
                            <Link :href="edit(habit.id)"><Pencil /> Edit</Link>
                        </DropdownMenuItem>
                        <template v-if="tab === 'active'">
                            <DropdownMenuItem
                                :disabled="position === 0"
                                @select="moveAndSave(position, position - 1)"
                                ><ArrowUp /> Naikkan</DropdownMenuItem
                            >
                            <DropdownMenuItem
                                :disabled="position === items.length - 1"
                                @select="moveAndSave(position, position + 1)"
                                ><ArrowDown /> Turunkan</DropdownMenuItem
                            >
                            <DropdownMenuItem @select="toggleArchive(habit)"
                                ><Archive /> Arsipkan</DropdownMenuItem
                            >
                        </template>
                        <DropdownMenuItem v-else @select="toggleArchive(habit)"
                            ><ArchiveRestore /> Aktifkan lagi</DropdownMenuItem
                        >
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            variant="destructive"
                            @select="askDelete(habit)"
                            ><Trash2 /> Hapus</DropdownMenuItem
                        >
                    </DropdownMenuContent>
                </DropdownMenu>
            </li>
        </ul>

        <Button
            v-if="archived.length || tab === 'archived'"
            variant="ghost"
            class="-ml-3 w-fit text-muted-foreground"
            @click="tab = tab === 'active' ? 'archived' : 'active'"
        >
            <Archive v-if="tab === 'active'" />
            {{
                tab === 'active'
                    ? `Lihat arsip (${archived.length})`
                    : 'Kembali ke habit aktif'
            }}
        </Button>

        <ConfirmDialog
            v-model:open="confirming"
            :title="`Hapus ${deleting?.name}?`"
            description="Semua check-in dan streak-nya ikut terhapus dan tidak bisa dikembalikan. Kalau hanya ingin berhenti sementara, arsipkan saja."
            @confirm="deleting && router.delete(destroy(deleting.id))"
        />
    </AppShell>
</template>
