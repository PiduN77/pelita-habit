<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, ChartColumn, ChevronDown } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import Fuse from '@/components/Fuse.vue';
import Heatmap from '@/components/Heatmap.vue';
import MonthBars from '@/components/MonthBars.vue';
import PageSection from '@/components/PageSection.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import YearNav from '@/components/YearNav.vue';
import AppShell from '@/layouts/AppShell.vue';
import { formatNumber, monthName } from '@/lib/date';
import { review } from '@/routes';
import { show } from '@/routes/habits';
import type { YearSummary } from '@/types';

const props = defineProps<{
    year: number;
    firstYear: number;
    today: string;
    summary: YearSummary;
}>();

const bestDays = computed(() => {
    const best = props.summary.best_streak;

    return best ? best.longest_streak * (best.unit === 'minggu' ? 7 : 1) : 0;
});

const filter = ref('all');

const selected = computed(() =>
    props.summary.habits.find((habit) => String(habit.id) === filter.value),
);

const heatmap = computed(() =>
    selected.value
        ? {
              counts: Object.fromEntries(
                  selected.value.dates.map((date) => [date, 1]),
              ),
          }
        : props.summary.heatmap,
);

const rate = computed(() =>
    selected.value ? selected.value.rate : props.summary.average_rate,
);

const row =
    'grid grid-cols-[minmax(0,1fr)_8rem_3.25rem] items-center gap-3 md:grid-cols-[minmax(0,1fr)_24rem_5rem] md:gap-4';

const ranked = computed(() =>
    [...props.summary.habits].sort((a, b) => (b.rate ?? -1) - (a.rate ?? -1)),
);
</script>

<template>
    <AppShell title="Progres">
        <template #actions>
            <YearNav :year="year" :first-year="firstYear" :today="today" />
        </template>

        <EmptyState
            v-if="!summary.habits.length"
            :icon="ChartColumn"
            :title="`Belum ada habit di ${year}`"
            description="Statistik muncul setelah check-in pertamamu."
        />

        <template v-if="summary.habits.length" #band>
            <section class="pb-7" aria-label="Heatmap">
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <button
                            type="button"
                            class="mb-3 flex max-w-full items-center gap-1.5 rounded-sm py-1 text-lg font-extrabold outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            data-test="heatmap-filter"
                        >
                            <span class="truncate">{{
                                selected?.name ?? 'Semua habit'
                            }}</span>
                            <ChevronDown
                                class="size-5 shrink-0 text-spark"
                                aria-label="Pilih habit"
                            />
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="start" class="max-h-80">
                        <DropdownMenuRadioGroup v-model="filter">
                            <DropdownMenuRadioItem value="all"
                                >Semua habit</DropdownMenuRadioItem
                            >
                            <DropdownMenuRadioItem
                                v-for="habit in summary.habits"
                                :key="habit.id"
                                :value="String(habit.id)"
                                >{{ habit.name }}</DropdownMenuRadioItem
                            >
                        </DropdownMenuRadioGroup>
                    </DropdownMenuContent>
                </DropdownMenu>
                <Heatmap
                    :year="year"
                    :today="today"
                    v-bind="heatmap"
                    color="var(--spark)"
                    data-test="heatmap"
                />
                <p class="mt-4 text-lg font-bold">
                    {{ formatNumber(selected?.total ?? summary.total) }}
                    check-in<template v-if="rate !== null"
                        >, {{ rate }}% konsisten</template
                    >
                </p>
            </section>
        </template>

        <template v-if="summary.habits.length">
            <PageSection
                title="Streak terbaik"
                :description="
                    summary.best_streak
                        ? `${summary.best_streak.name}, ${summary.best_streak.longest_streak} ${summary.best_streak.unit}`
                        : 'Belum ada streak'
                "
            >
                <Fuse
                    :value="bestDays"
                    :marks="[7, 30, 100, 365]"
                    unit="hari"
                />
            </PageSection>

            <PageSection title="Konsistensi">
                <div :class="[row, 'pb-1.5']" aria-hidden="true">
                    <span
                        class="col-start-2 flex gap-0.5 text-center text-[10px] text-muted-foreground md:gap-1 md:text-xs"
                        data-test="month-names"
                    >
                        <span
                            v-for="month in 12"
                            :key="month"
                            class="min-w-0 flex-1"
                            >{{ monthName(month, 'short').slice(0, 1)
                            }}<span class="max-md:hidden">{{
                                monthName(month, 'short').slice(1)
                            }}</span></span
                        >
                    </span>
                </div>
                <ul class="border-t">
                    <li v-for="habit in ranked" :key="habit.id">
                        <Link
                            :href="show(habit.id, { query: { year } })"
                            class="min-h-16 border-b py-3 outline-none hover:bg-muted/50 focus-visible:ring-3 focus-visible:ring-ring"
                            :class="row"
                        >
                            <span
                                class="line-clamp-2 leading-tight font-extrabold md:text-lg"
                                >{{ habit.name
                                }}{{ habit.archived ? ' (arsip)' : '' }}</span
                            >
                            <MonthBars
                                :dates="habit.dates"
                                :year="year"
                                :today="today"
                                :per-week="habit.per_week"
                            />
                            <span
                                class="text-right text-xl font-black tabular-nums md:text-2xl"
                                >{{
                                    habit.rate === null ? '–' : `${habit.rate}%`
                                }}</span
                            >
                        </Link>
                    </li>
                </ul>
            </PageSection>

            <Link
                :href="review(year)"
                class="flex items-center justify-between gap-4 border-b-4 border-spark pb-3 text-2xl font-black md:text-3xl"
            >
                Year in Review {{ year }}
                <ArrowRight class="size-7 shrink-0" />
            </Link>
        </template>
    </AppShell>
</template>
