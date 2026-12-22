<script setup lang="ts">
import { computed } from 'vue';
import Mascot from '@/components/Mascot.vue';
import { formatMedium, formatWeekday } from '@/lib/date';

type Day = { date: string; done: number; total: number };

const props = defineProps<{
    date: string;
    done: number;
    total: number;
    week: Day[];
    columns: string;
}>();

defineEmits<{ select: [date: string] }>();

const complete = computed(() => props.total > 0 && props.done === props.total);

const mood = computed(() => {
    if (complete.value) {
        return 'cheer';
    }

    return props.done ? 'happy' : 'sleepy';
});

const message = computed(() => {
    if (complete.value) {
        return 'Semua menyala!';
    }

    return props.done
        ? `${props.total - props.done} lagi, terus jalan.`
        : 'Ketuk ikon di bawah untuk menyalakan.';
});
</script>

<template>
    <section aria-label="Progres">
        <div class="flex items-end gap-4 md:gap-8" data-test="progress">
            <div class="min-w-0 flex-1">
                <p class="flex items-baseline gap-2">
                    <span
                        :key="done"
                        class="animate-pop text-7xl leading-none font-black tabular-nums md:text-8xl"
                        >{{ done }}</span
                    >
                    <span class="font-extrabold whitespace-nowrap md:text-xl"
                        >dari {{ total }} menyala</span
                    >
                </p>
                <div
                    class="mt-4 flex gap-1"
                    role="progressbar"
                    aria-label="Habit selesai"
                    aria-valuemin="0"
                    :aria-valuenow="done"
                    :aria-valuemax="total"
                >
                    <span
                        v-for="step in total"
                        :key="step"
                        class="h-2.5 flex-1 overflow-hidden rounded-full bg-muted"
                    >
                        <span
                            class="block h-full origin-left rounded-full bg-spark transition-transform duration-500 ease-out"
                            :class="step <= done ? 'scale-x-100' : 'scale-x-0'"
                        />
                    </span>
                </div>
            </div>
            <Mascot :mood="mood" class="size-22 shrink-0 md:size-32" />
        </div>

        <div class="mt-4 day-grid" :style="{ gridTemplateColumns: columns }">
            <p
                class="self-center pr-3 text-sm leading-snug font-bold md:text-base"
                aria-live="polite"
            >
                {{ message }}
            </p>
            <button
                v-for="day in week"
                :key="day.date"
                type="button"
                class="grid justify-items-center gap-0.5 rounded-t-lg pt-2 pb-2.5 text-xs leading-tight outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset md:text-sm"
                :class="
                    day.date === date
                        ? 'bg-column text-column-foreground'
                        : 'text-muted-foreground hover:text-foreground'
                "
                :aria-label="`${formatMedium(day.date)}, ${day.done} dari ${day.total} habit`"
                :aria-current="day.date === date ? 'date' : undefined"
                @click="$emit('select', day.date)"
            >
                <span
                    >{{ formatWeekday(day.date).slice(0, 1)
                    }}<span :class="{ 'max-md:hidden': day.date !== date }">{{
                        formatWeekday(day.date).slice(1)
                    }}</span></span
                >
                <span
                    class="font-extrabold tabular-nums md:text-xl"
                    :class="{
                        'text-lg': day.date === date,
                        'text-sm': day.date !== date,
                        'text-spark':
                            day.date !== date &&
                            day.total &&
                            day.done >= day.total,
                    }"
                    >{{ Number(day.date.slice(8)) }}</span
                >
            </button>
        </div>
    </section>
</template>
