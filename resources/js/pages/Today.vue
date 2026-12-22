<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Flag, Plus, Repeat, Sprout } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import ActivityFormDialog from '@/components/ActivityFormDialog.vue';
import ActivityRow from '@/components/ActivityRow.vue';
import CelebrationDialog from '@/components/CelebrationDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import HabitLine from '@/components/HabitLine.vue';
import NoteDialog from '@/components/NoteDialog.vue';
import PageSection from '@/components/PageSection.vue';
import TodayBand from '@/components/TodayBand.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useOptimisticToggle } from '@/composables/useOptimisticToggle';
import AppShell from '@/layouts/AppShell.vue';
import { addDays, formatFull, formatMedium, formatShort } from '@/lib/date';
import { dashboard } from '@/routes';
import { toggle as toggleActivityRoute } from '@/routes/activities';
import { create, toggle } from '@/routes/habits';
import type { Activity, Habit, TodayHabit } from '@/types';

const props = defineProps<{
    date: string;
    today: string;
    oldest: string;
    habits: TodayHabit[];
    upcoming_habits: Pick<Habit, 'id' | 'name' | 'icon' | 'start_date'>[];
    activities: Activity[];
    week: { date: string; done: number; total: number }[];
}>();

const { isDone, toggle: send } = useOptimisticToggle();

const title = computed(() => {
    if (props.date === props.today) {
        return 'Hari Ini';
    }

    return props.date === addDays(props.today, -1)
        ? 'Kemarin'
        : formatShort(props.date);
});

const goTo = (date: string) =>
    router.get(dashboard(), date === props.today ? {} : { date }, {
        preserveScroll: true,
        preserveState: true,
    });

const habitKey = (habit: TodayHabit) => `habit-${habit.id}-${props.date}`;

const habits = computed(() =>
    props.habits.map((habit) => {
        const done = isDone(habitKey(habit), habit.done);
        const change = Number(done) - Number(habit.done);
        const weekCount = habit.week_count + change;

        return {
            ...habit,
            done,
            change,
            week_count: weekCount,
            satisfied:
                done ||
                (habit.target_per_week !== null &&
                    weekCount >= habit.target_per_week),
        };
    }),
);

const doneCount = computed(
    () => habits.value.filter((habit) => habit.satisfied).length,
);

const week = computed(() => {
    const change = habits.value.reduce((sum, habit) => sum + habit.change, 0);

    return props.week.map((day) =>
        day.date === props.date ? { ...day, done: day.done + change } : day,
    );
});

const columns = computed(() =>
    [
        'minmax(0, 1fr)',
        ...props.week.map((day) =>
            day.date === props.date ? 'var(--day-on)' : 'var(--day)',
        ),
    ].join(' '),
);

const toggleHabit = (habit: TodayHabit) =>
    send(habitKey(habit), toggle(habit.id).url, !habit.done, {
        date: props.date,
    });

// Menunggu server supaya streak-nya sudah benar.
const celebrating = ref(false);
const allDone = (list: TodayHabit[]) =>
    list.length > 0 &&
    list.every(
        (habit) =>
            habit.done ||
            (habit.target_per_week !== null &&
                habit.week_count >= habit.target_per_week),
    );

watch(
    () => ({ date: props.date, done: allDone(props.habits) }),
    (now, before) => {
        if (
            now.done &&
            !before.done &&
            now.date === before.date &&
            now.date === props.today
        ) {
            setTimeout(() => (celebrating.value = true), 500);
        }
    },
);

const noteFor = ref<TodayHabit | null>(null);
const noteOpen = ref(false);

function openNote(habit: TodayHabit): void {
    noteFor.value = habit;
    noteOpen.value = true;
}

const formOpen = ref(false);
const editing = ref<Activity | null>(null);

function openForm(activity: Activity | null = null): void {
    editing.value = activity;
    formOpen.value = true;
}

const activityDone = (activity: Activity) =>
    isDone(`activity-${activity.id}`, activity.completed_at !== null);

const toggleActivity = (activity: Activity) =>
    send(
        `activity-${activity.id}`,
        toggleActivityRoute(activity.id).url,
        !activityDone(activity),
    );
</script>

<template>
    <AppShell
        :title="title"
        :description="formatFull(date)"
        :flush="habits.length > 0"
    >
        <template #actions>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button
                        size="icon-lg"
                        class="rounded-full"
                        aria-label="Tambah"
                    >
                        <Plus class="size-5" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuItem as-child>
                        <Link :href="create()"><Repeat /> Habit baru</Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem @select="openForm()">
                        <Flag /> Kegiatan baru
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </template>

        <template v-if="habits.length" #band>
            <TodayBand
                :date="date"
                :done="doneCount"
                :total="habits.length"
                :week="week"
                :columns="columns"
                @select="goTo"
            />
        </template>

        <ul v-if="habits.length">
            <HabitLine
                v-for="habit in habits"
                :key="habitKey(habit)"
                :habit="habit"
                :dates="week.map((day) => day.date)"
                :date="date"
                :columns="columns"
                @toggle="toggleHabit(habit)"
                @note="openNote(habit)"
                @select="goTo"
            />
        </ul>

        <EmptyState
            v-else
            :icon="Sprout"
            :title="
                upcoming_habits.length
                    ? 'Belum ada habit yang dimulai'
                    : 'Belum ada habit'
            "
            :description="
                upcoming_habits.length
                    ? `${upcoming_habits[0].name} dimulai ${formatMedium(upcoming_habits[0].start_date)}.`
                    : 'Mulai dari satu kebiasaan kecil yang bisa kamu lakukan setiap hari.'
            "
        >
            <Button as-child>
                <Link :href="create()"><Plus /> Buat habit</Link>
            </Button>
        </EmptyState>

        <PageSection v-if="activities.length" title="Kegiatan">
            <ul class="border-t">
                <ActivityRow
                    v-for="activity in activities"
                    :key="activity.id"
                    :activity="activity"
                    :done="activityDone(activity)"
                    @toggle="toggleActivity(activity)"
                    @edit="openForm(activity)"
                />
            </ul>
        </PageSection>

        <CelebrationDialog v-model:open="celebrating" :habits="props.habits" />
        <NoteDialog
            v-model:open="noteOpen"
            :habit="noteFor"
            :days="[{ date, note: noteFor?.note ?? null }]"
        />
        <ActivityFormDialog
            v-model:open="formOpen"
            :activity="editing"
            :default-date="date"
        />
    </AppShell>
</template>
