<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref, useTemplateRef, watch } from 'vue';
import {
    addDays,
    formatMedium,
    formatWeekday,
    monthName,
    toDate,
} from '@/lib/date';

type Props = {
    year: number;
    today: string;
    counts: Record<string, number>;
    active?: Record<string, number>;
    markers?: Record<string, string[]>;
    notes?: Record<string, string>;
    color?: string;
};

const props = withDefaults(defineProps<Props>(), {
    active: undefined,
    markers: () => ({}),
    notes: () => ({}),
    color: 'var(--primary)',
});

const page = usePage();
const weekStartsOn = computed(() => page.props.auth.user.week_starts_on);

type Cell = {
    date: string;
    level: number;
    future: boolean;
    marked: boolean;
};

const MIX = ['0%', '30%', '53%', '76%', '100%'];

function level(date: string): number {
    const count = props.counts[date] ?? 0;

    if (count === 0) {
        return 0;
    }

    if (!props.active) {
        return 4;
    }

    return Math.min(4, Math.ceil((count / (props.active[date] || count)) * 4));
}

const weeks = computed<(Cell | null)[][]>(() => {
    const first = `${props.year}-01-01`;
    const last = `${props.year}-12-31`;
    const offset = (toDate(first).getUTCDay() - weekStartsOn.value + 7) % 7;
    const result: (Cell | null)[][] = [];

    for (
        let start = addDays(first, -offset);
        start <= last;
        start = addDays(start, 7)
    ) {
        result.push(
            Array.from({ length: 7 }, (_, day) => {
                const date = addDays(start, day);

                if (date < first || date > last) {
                    return null;
                }

                return {
                    date,
                    level: level(date),
                    future: date > props.today,
                    marked: date in props.markers,
                };
            }),
        );
    }

    return result;
});

const months = computed(() =>
    Array.from({ length: 12 }, (_, index) => {
        const first = `${props.year}-${String(index + 1).padStart(2, '0')}-01`;

        return {
            label: monthName(index + 1, 'short'),
            column:
                weeks.value.findIndex((week) =>
                    week.some((cell) => cell?.date === first),
                ) + 1,
        };
    }),
);

const dayLabels = computed(() =>
    // 4 Januari 2026 adalah hari Minggu.
    Array.from({ length: 7 }, (_, day) =>
        formatWeekday(addDays('2026-01-04', weekStartsOn.value + day)),
    ),
);

const summary = computed(
    () =>
        `Heatmap ${props.year}: ${Object.keys(props.counts).length} hari dengan check-in`,
);

const gridStyle = computed(() => ({
    gridTemplateColumns: `repeat(${weeks.value.length}, minmax(13px, 1fr))`,
}));

const tooltip = ref<{ date: string; x: number; y: number } | null>(null);

function showTooltip(event: Event): void {
    const cell = (event.target as HTMLElement).closest<HTMLElement>(
        '[data-date]',
    );

    if (!cell) {
        tooltip.value = null;

        return;
    }

    const box = cell.getBoundingClientRect();
    tooltip.value = {
        date: cell.dataset.date!,
        x: Math.min(
            Math.max(box.left + box.width / 2, 110),
            window.innerWidth - 110,
        ),
        y: box.top - 6,
    };
}

const tooltipText = computed(() => {
    const date = tooltip.value?.date;

    if (!date) {
        return '';
    }

    const count = props.counts[date] ?? 0;

    if (props.active) {
        return props.active[date]
            ? `${count} dari ${props.active[date]} habit`
            : 'belum ada habit';
    }

    return count > 0 ? 'selesai' : 'tidak ada check-in';
});

const scroller = useTemplateRef<HTMLElement>('scroller');

function scrollToToday(): void {
    const target = scroller.value?.querySelector<HTMLElement>('[data-today]');

    if (scroller.value) {
        scroller.value.scrollLeft = target
            ? target.offsetLeft - scroller.value.clientWidth * 0.75
            : 0;
    }
}

onMounted(scrollToToday);
watch(
    () => props.year,
    () => nextTick(scrollToToday),
);
</script>

<template>
    <div class="flex" :style="{ '--heat': color }">
        <div
            class="mt-5 mr-2 mb-2 grid shrink-0 grid-rows-7 gap-[3px] text-[10px] leading-none text-muted-foreground"
            aria-hidden="true"
        >
            <span
                v-for="(label, index) in dayLabels"
                :key="label"
                class="flex items-center"
                :class="{ invisible: index % 2 === 1 }"
                >{{ label }}</span
            >
        </div>

        <div
            ref="scroller"
            class="relative min-w-0 flex-1 overflow-x-auto pb-2"
            @scroll="tooltip = null"
        >
            <div
                class="grid h-5 w-max min-w-full gap-[3px] text-[10px] text-muted-foreground"
                :style="gridStyle"
                aria-hidden="true"
            >
                <span
                    v-for="month in months"
                    :key="month.label"
                    class="row-start-1 whitespace-nowrap"
                    :style="{ gridColumn: `${month.column} / span 3` }"
                    >{{ month.label }}</span
                >
            </div>

            <div
                role="img"
                :aria-label="summary"
                class="grid w-max min-w-full grid-flow-col grid-rows-7 gap-[3px]"
                :style="gridStyle"
                @pointerover="showTooltip"
                @click="showTooltip"
                @pointerleave="tooltip = null"
            >
                <template v-for="(week, column) in weeks" :key="column">
                    <template v-for="(cell, row) in week" :key="row">
                        <span v-if="!cell" class="aspect-square" />
                        <span
                            v-else-if="cell.future"
                            class="aspect-square rounded-[3px] border border-border/60"
                        />
                        <span
                            v-else
                            class="relative aspect-square rounded-[3px] transition-colors duration-300"
                            :class="{
                                'ring-1 ring-foreground/60':
                                    cell.date === today,
                            }"
                            :style="{
                                backgroundColor: `color-mix(in oklab, var(--heat) ${MIX[cell.level]}, var(--heat-empty))`,
                            }"
                            :data-date="cell.date"
                            :data-level="cell.level"
                            :data-today="cell.date === today ? '' : undefined"
                        >
                            <span
                                v-if="cell.marked"
                                class="absolute top-0 right-0 size-[5px] rounded-full bg-foreground ring-1 ring-card"
                            />
                        </span>
                    </template>
                </template>
            </div>
        </div>

        <Teleport to="body">
            <div
                v-if="tooltip"
                class="pointer-events-none fixed z-50 max-w-52 -translate-x-1/2 -translate-y-full rounded-md bg-foreground px-3 py-1.5 text-center text-xs text-background"
                :style="{ left: `${tooltip.x}px`, top: `${tooltip.y}px` }"
            >
                <strong>{{ formatMedium(tooltip.date) }}</strong> —
                {{ tooltipText }}
                <div v-if="notes[tooltip.date]" class="opacity-80">
                    “{{ notes[tooltip.date] }}”
                </div>
                <div
                    v-for="title in markers[tooltip.date]"
                    :key="title"
                    class="opacity-80"
                >
                    {{ title }}
                </div>
            </div>
        </Teleport>
    </div>
</template>
