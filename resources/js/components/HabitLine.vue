<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Flame, NotebookPen } from 'lucide-vue-next';
import { computed } from 'vue';
import LightButton from '@/components/LightButton.vue';
import { show } from '@/routes/habits';
import type { TodayHabit } from '@/types';

const props = defineProps<{
    habit: TodayHabit;
    dates: string[];
    date: string;
    columns: string;
}>();

defineEmits<{ toggle: []; note: []; select: [date: string] }>();

const cells = computed(() => {
    const done = props.dates.map((date, position) =>
        date === props.date ? props.habit.done : props.habit.days[position],
    );

    return props.dates.map((date, position) => ({
        date,
        selected: date === props.date,
        done: done[position],
        before: Boolean(done[position] && done[position - 1]),
        after: Boolean(done[position] && done[position + 1]),
    }));
});
</script>

<template>
    <li
        class="day-grid min-h-16 border-b"
        :style="{ gridTemplateColumns: columns }"
        :data-test="`habit-${habit.id}`"
    >
        <div class="min-w-0 self-center py-2.5 pr-3">
            <Link
                :href="show(habit.id)"
                class="line-clamp-3 w-fit leading-tight font-extrabold underline-offset-4 hover:underline md:text-lg"
                >{{ habit.name }}</Link
            >
            <div
                v-if="habit.streak || habit.target_per_week || habit.note"
                class="mt-0.5 flex items-center gap-2.5 text-sm text-muted-foreground"
            >
                <span
                    v-if="habit.streak"
                    class="flex items-center gap-0.5 font-extrabold text-foreground tabular-nums"
                    :title="`Streak ${habit.streak} ${habit.target_per_week ? 'minggu' : 'hari'}`"
                >
                    <Flame
                        class="size-4 fill-flame text-flame"
                        aria-label="Streak"
                    />{{ habit.streak }}
                </span>
                <span v-if="habit.target_per_week" class="whitespace-nowrap"
                    >{{ habit.week_count }} dari {{ habit.target_per_week }}
                    <span class="max-md:sr-only">minggu ini</span></span
                >
                <button
                    v-if="habit.done && habit.note"
                    type="button"
                    class="-my-2 flex min-w-0 items-center gap-1 rounded-sm py-2 pr-2 outline-none hover:text-foreground focus-visible:ring-3 focus-visible:ring-ring"
                    :aria-label="`Catatan ${habit.name}: ${habit.note}`"
                    @click="$emit('note')"
                >
                    <NotebookPen class="size-4 shrink-0" />
                    <span class="truncate">{{ habit.note }}</span>
                </button>
            </div>
        </div>

        <div
            v-for="cell in cells"
            :key="cell.date"
            class="relative flex items-center justify-center"
            :class="cell.selected ? 'bg-column' : 'cursor-pointer'"
            @click="!cell.selected && $emit('select', cell.date)"
        >
            <span
                class="absolute left-0 h-2.5 w-1/2 origin-left bg-primary transition-transform duration-200"
                :class="cell.before ? 'scale-x-100' : 'scale-x-0'"
            />
            <span
                class="absolute right-0 h-2.5 w-1/2 origin-right bg-primary transition-transform duration-200"
                :class="cell.after ? 'scale-x-100' : 'scale-x-0'"
            />
            <LightButton
                v-if="cell.selected"
                :done="habit.done"
                :icon="habit.icon"
                :label="`${habit.name} selesai`"
                @toggle="$emit('toggle')"
            />
            <span
                v-else-if="cell.done !== null"
                class="relative rounded-full"
                :class="cell.done ? 'size-2.5 bg-primary' : 'size-1.5 bg-input'"
            />
        </div>
    </li>
</template>
