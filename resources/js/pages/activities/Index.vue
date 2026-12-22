<script setup lang="ts">
import { Flag, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import ActivityFormDialog from '@/components/ActivityFormDialog.vue';
import ActivityRow from '@/components/ActivityRow.vue';
import BandTabs from '@/components/BandTabs.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageSection from '@/components/PageSection.vue';
import { Button } from '@/components/ui/button';
import { useOptimisticToggle } from '@/composables/useOptimisticToggle';
import AppShell from '@/layouts/AppShell.vue';
import { formatMonth } from '@/lib/date';
import { index, toggle as toggleRoute } from '@/routes/activities';
import { index as habits } from '@/routes/habits';
import type { Activity } from '@/types';

const props = defineProps<{
    today: string;
    overdue: Activity[];
    upcoming: Activity[];
    done: Activity[];
}>();

const { isDone, toggle } = useOptimisticToggle();
const showDone = ref(false);
const formOpen = ref(false);
const editing = ref<Activity | null>(null);

function openForm(activity: Activity | null = null): void {
    editing.value = activity;
    formOpen.value = true;
}

const activityDone = (activity: Activity) =>
    isDone(`activity-${activity.id}`, activity.completed_at !== null);

const send = (activity: Activity) =>
    toggle(
        `activity-${activity.id}`,
        toggleRoute(activity.id).url,
        !activityDone(activity),
    );

type Group = {
    title: string;
    description?: string;
    items: Activity[];
};

const groups = computed<Group[]>(() => {
    const months = new Map<string, Activity[]>();

    for (const activity of props.done) {
        const label = formatMonth(activity.activity_date);
        months.set(label, [...(months.get(label) ?? []), activity]);
    }

    return [
        {
            title: 'Terlewat',
            items: props.overdue,
        },
        { title: 'Mendatang', items: props.upcoming },
        ...(showDone.value ? [...months] : []).map(([month, items]) => ({
            title: 'Selesai',
            description: month,
            items,
        })),
    ].filter((group) => group.items.length);
});
</script>

<template>
    <AppShell title="Kelola">
        <template #actions>
            <Button @click="openForm()"><Plus /> Tambah</Button>
        </template>

        <template #band>
            <BandTabs
                label="Kelola"
                :items="[
                    { title: 'Habit', href: habits(), active: false },
                    { title: 'Kegiatan', href: index(), active: true },
                ]"
            />
        </template>

        <EmptyState
            v-if="!groups.length && !done.length"
            :icon="Flag"
            title="Belum ada kegiatan"
            description="Catat lomba pertama, ujian, atau perjalanan. Momen penting akan tampil di Year in Review."
        />

        <PageSection
            v-for="group in groups"
            :key="`${group.title}-${group.description}`"
            :title="group.title"
            :description="group.description"
        >
            <ul class="border-t">
                <ActivityRow
                    v-for="activity in group.items"
                    :key="activity.id"
                    :activity="activity"
                    :done="activityDone(activity)"
                    show-date
                    @toggle="send(activity)"
                    @edit="openForm(activity)"
                />
            </ul>
        </PageSection>

        <Button
            v-if="done.length"
            variant="ghost"
            class="-ml-3 w-fit text-muted-foreground"
            @click="showDone = !showDone"
        >
            {{
                showDone
                    ? 'Sembunyikan yang selesai'
                    : `Lihat yang selesai (${done.length})`
            }}
        </Button>

        <ActivityFormDialog
            v-model:open="formOpen"
            :activity="editing"
            :default-date="today"
        />
    </AppShell>
</template>
