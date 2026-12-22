<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { NotebookPen, Pencil } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import Fuse from '@/components/Fuse.vue';
import Heatmap from '@/components/Heatmap.vue';
import Ledger from '@/components/Ledger.vue';
import LightButton from '@/components/LightButton.vue';
import NoteDialog from '@/components/NoteDialog.vue';
import PageSection from '@/components/PageSection.vue';
import { Button } from '@/components/ui/button';
import YearNav from '@/components/YearNav.vue';
import { useOptimisticToggle } from '@/composables/useOptimisticToggle';
import AppShell from '@/layouts/AppShell.vue';
import { formatMedium, formatNumber } from '@/lib/date';
import { nextMilestone } from '@/lib/milestone';
import { edit, index, toggle } from '@/routes/habits';
import type { BestMonth, DayNote, Habit } from '@/types';

const props = defineProps<{
    habit: Habit;
    year: number;
    firstYear: number;
    today: string;
    doneToday: boolean;
    stats: {
        current_streak: number;
        longest_streak: number;
        rate: number | null;
        week_count: number;
        total: number;
        best_month: BestMonth | null;
    };
    counts: Record<string, number>;
    notes: Record<string, string>;
    recent: DayNote[];
}>();

const writing = ref(false);

const weekly = computed(() => props.habit.frequency_type === 'weekly');
const unit = computed(() => (weekly.value ? 'minggu' : 'hari'));

const milestone = computed(() =>
    nextMilestone(props.stats.current_streak, unit.value),
);

const { isDone, toggle: send } = useOptimisticToggle();
const done = computed(() => isDone('today', props.doneToday));
const canCheck = computed(
    () => !props.habit.archived_at && props.habit.start_date <= props.today,
);
const check = () =>
    send('today', toggle(props.habit.id).url, !done.value, {
        date: props.today,
    });

const status = computed(() => {
    if (props.habit.archived_at) {
        return 'Diarsipkan';
    }

    if (props.habit.start_date > props.today) {
        return `Dimulai ${formatMedium(props.habit.start_date)}`;
    }

    if (weekly.value) {
        const count =
            props.stats.week_count +
            Number(done.value) -
            Number(props.doneToday);

        return `${count} dari ${props.habit.target_per_week} minggu ini`;
    }

    return done.value
        ? 'Hari ini sudah menyala'
        : 'Ketuk ikonnya untuk hari ini';
});
</script>

<template>
    <AppShell
        :title="habit.name"
        :description="habit.description ?? undefined"
        :back="index()"
    >
        <template #actions>
            <Button as-child variant="ghost" size="icon" class="-mr-2">
                <Link :href="edit(habit.id)" aria-label="Edit"><Pencil /></Link>
            </Button>
        </template>

        <template #band>
            <section class="pb-7" aria-label="Streak">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="flex items-baseline gap-2">
                            <span
                                :key="stats.current_streak"
                                class="animate-pop text-8xl leading-none font-black tabular-nums md:text-9xl"
                                >{{ stats.current_streak }}</span
                            >
                            <span class="text-xl font-extrabold"
                                >{{ unit }} beruntun</span
                            >
                        </p>
                        <p class="mt-2 font-bold text-muted-foreground">
                            {{ status }}
                        </p>
                        <button
                            v-if="canCheck && recent.length"
                            type="button"
                            class="mt-1 -ml-1 flex min-h-10 items-center gap-1.5 rounded-sm px-1 font-extrabold underline-offset-4 outline-none hover:underline focus-visible:ring-2 focus-visible:ring-ring"
                            data-test="write-note"
                            @click="writing = true"
                        >
                            <NotebookPen class="size-4 text-spark" />
                            Tulis catatan
                        </button>
                    </div>
                    <span v-if="canCheck" class="relative size-24 shrink-0">
                        <LightButton
                            large
                            :done="done"
                            :icon="habit.icon"
                            label="Selesai hari ini"
                            @toggle="check"
                        />
                    </span>
                </div>
                <Fuse
                    v-if="canCheck"
                    class="mt-5"
                    :value="stats.current_streak"
                    :marks="[milestone]"
                    :unit="unit"
                />
            </section>
        </template>

        <PageSection title="Setahun">
            <template #action>
                <YearNav :year="year" :first-year="firstYear" :today="today" />
            </template>
            <Heatmap
                :year="year"
                :today="today"
                :counts="counts"
                :notes="notes"
            />
        </PageSection>

        <Ledger
            :items="[
                {
                    label: 'Streak terpanjang',
                    value: `${stats.longest_streak} ${unit}`,
                },
                {
                    label: 'Konsistensi',
                    value: stats.rate === null ? '–' : `${stats.rate}%`,
                },
                {
                    label: `Check-in ${year}`,
                    value: formatNumber(stats.total),
                },
            ]"
        />

        <PageSection v-if="Object.keys(notes).length" title="Catatan">
            <ul>
                <li
                    v-for="(note, date) in notes"
                    :key="date"
                    class="grid gap-x-6 border-t py-3 md:grid-cols-[8rem_1fr]"
                >
                    <span class="text-sm text-muted-foreground md:text-base">{{
                        formatMedium(String(date))
                    }}</span>
                    <p class="break-words">{{ note }}</p>
                </li>
            </ul>
        </PageSection>

        <NoteDialog v-model:open="writing" :habit="habit" :days="recent" />
    </AppShell>
</template>
