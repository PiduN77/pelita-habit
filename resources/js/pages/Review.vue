<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { useEventListener } from '@vueuse/core';
import { ArrowLeft, ArrowRight, X } from 'lucide-vue-next';
import { computed, ref, useTemplateRef } from 'vue';
import Mascot from '@/components/Mascot.vue';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';
import YearPoster from '@/components/YearPoster.vue';
import { formatNumber, formatShort, monthName } from '@/lib/date';
import { stats } from '@/routes';
import type { Activity, YearSummary } from '@/types';

const props = defineProps<{
    year: number;
    today: string;
    summary: YearSummary;
    activities: { done: number; highlights: Activity[] };
}>();

const lit = computed(() => Object.keys(props.summary.heatmap.counts).length);

const months = computed(() => {
    const totals = Array<number>(12).fill(0);

    for (const [date, count] of Object.entries(props.summary.heatmap.counts)) {
        totals[Number(date.slice(5, 7)) - 1] += count;
    }

    return totals;
});

const ranked = computed(() =>
    props.summary.habits
        .filter((habit) => habit.rate)
        .sort((a, b) => b.rate! - a.rate!)
        .slice(0, 5),
);

const streakRows = computed(() => {
    const best = props.summary.best_streak;
    const days = best
        ? best.longest_streak * (best.unit === 'minggu' ? 7 : 1)
        : 0;

    return Array.from({ length: Math.ceil(days / 30) }, (_, row) =>
        Math.min(30, days - row * 30),
    );
});

const slides = computed(() =>
    [
        { key: 'open', label: 'Pembuka', show: true },
        {
            key: 'streak',
            label: 'Streak terpanjang',
            show: props.summary.best_streak !== null,
        },
        {
            key: 'month',
            label: 'Bulan terbaik',
            show: props.summary.best_month !== null,
        },
        {
            key: 'habits',
            label: 'Paling konsisten',
            show: ranked.value.length > 0,
        },
        {
            key: 'moments',
            label: 'Momen',
            show: props.activities.highlights.length > 0,
        },
        { key: 'poster', label: 'Poster', show: props.summary.total > 0 },
    ].filter((slide) => slide.show),
);

const scroller = useTemplateRef<HTMLElement>('scroller');
const current = ref(0);
const seen = ref(new Set([0]));
const yellow = computed(() => slides.value[current.value].key === 'streak');

function track(): void {
    if (scroller.value) {
        current.value = Math.round(
            scroller.value.scrollLeft / scroller.value.clientWidth,
        );
        seen.value.add(current.value);
    }
}

const go = (index: number) =>
    scroller.value?.scrollTo({ left: index * scroller.value.clientWidth });

useEventListener('keydown', (event) => {
    const target = event.target as HTMLElement;

    if (target.closest('[role=menu], [role=group], [role=radiogroup]')) {
        return;
    }

    if (event.key === 'ArrowRight') {
        go(current.value + 1);
    } else if (event.key === 'ArrowLeft') {
        go(current.value - 1);
    }
});
</script>

<template>
    <Head :title="`Year in Review ${year}`" />

    <div class="band relative h-svh overflow-hidden">
        <header
            class="absolute inset-x-0 top-0 z-10 px-4 pt-[calc(0.5rem+env(safe-area-inset-top))] transition-colors duration-300 md:px-8"
            :class="{ 'text-[#17173a]': yellow }"
        >
            <div class="flex gap-1">
                <button
                    v-for="(slide, index) in slides"
                    :key="slide.key"
                    type="button"
                    class="flex h-6 flex-1 items-center rounded-sm outline-none focus-visible:ring-2 focus-visible:ring-current"
                    :aria-label="slide.label"
                    :aria-current="index === current ? 'step' : undefined"
                    @click="go(index)"
                >
                    <span
                        class="h-1 w-full rounded-full bg-current transition-opacity"
                        :class="index <= current ? '' : 'opacity-30'"
                    />
                </button>
            </div>
            <div class="flex items-center justify-between">
                <h1 class="font-extrabold">Year in Review {{ year }}</h1>
                <Link
                    :href="stats({ query: { year } })"
                    class="-mr-2 flex size-11 items-center justify-center rounded-full outline-none focus-visible:ring-2 focus-visible:ring-current"
                    aria-label="Tutup"
                    ><X class="size-6"
                /></Link>
            </div>
        </header>

        <main
            ref="scroller"
            class="flex h-full snap-x snap-mandatory [scrollbar-width:none] overflow-x-auto overflow-y-hidden motion-safe:scroll-smooth"
            @scroll.passive="track"
        >
            <section
                v-for="(slide, index) in slides"
                :key="slide.key"
                class="h-full w-full shrink-0 snap-center snap-always overflow-y-auto px-6 pt-[calc(6rem+env(safe-area-inset-top))] md:px-12"
                :class="[
                    slide.key === 'streak' && 'bg-spark text-[#17173a]',
                    slide.key === 'poster'
                        ? 'pb-[calc(1.25rem+env(safe-area-inset-bottom))]'
                        : 'pb-[calc(6rem+env(safe-area-inset-bottom))]',
                ]"
                :aria-label="slide.label"
                :data-slide="slide.key"
            >
                <div
                    class="mx-auto flex h-full max-w-4xl flex-col"
                    :class="{ 'justify-center': slide.key !== 'poster' }"
                >
                    <template v-if="slide.key === 'open'">
                        <Mascot
                            :mood="summary.total ? 'cheer' : 'sleepy'"
                            class="size-32 md:size-56"
                        />
                        <template v-if="summary.total">
                            <p
                                class="mt-8 text-[7.5rem] leading-[0.85] font-black tabular-nums md:text-[13rem]"
                            >
                                {{ lit }}
                            </p>
                            <p
                                class="mt-4 text-3xl leading-tight font-black md:text-5xl"
                            >
                                hari kamu menyala di {{ year }}
                            </p>
                            <p class="mt-3 text-lg text-muted-foreground">
                                {{ formatNumber(summary.total) }} check-in<span
                                    v-if="activities.done"
                                    >, {{ activities.done }} kegiatan
                                    selesai</span
                                >
                            </p>
                            <Button
                                variant="outline"
                                class="mt-8 w-fit"
                                @click="go(slides.length - 1)"
                                >Langsung ke poster</Button
                            >
                        </template>
                        <p
                            v-else
                            class="mt-8 max-w-md text-3xl leading-tight font-black"
                        >
                            Belum ada habit yang menyala di {{ year }}.
                        </p>
                    </template>

                    <template
                        v-else-if="
                            slide.key === 'streak' && summary.best_streak
                        "
                    >
                        <p class="text-xl font-extrabold md:text-3xl">
                            Streak terpanjang
                        </p>
                        <p class="mt-4 flex items-baseline gap-3">
                            <span
                                class="text-[9rem] leading-[0.85] font-black tabular-nums md:text-[12rem]"
                                >{{ summary.best_streak.longest_streak }}</span
                            >
                            <span class="text-3xl font-black md:text-5xl">{{
                                summary.best_streak.unit
                            }}</span>
                        </p>
                        <p
                            class="mt-5 text-3xl leading-tight font-black md:text-5xl"
                        >
                            {{ summary.best_streak.name }}
                        </p>
                        <div
                            class="mt-6 grid gap-1 md:gap-1.5"
                            aria-hidden="true"
                        >
                            <span
                                v-for="(days, row) in streakRows"
                                :key="row"
                                class="h-2 origin-left rounded-full bg-[#17173a] transition-transform duration-700 motion-reduce:transition-none"
                                :class="
                                    seen.has(index)
                                        ? 'scale-x-100'
                                        : 'scale-x-0'
                                "
                                :style="{
                                    width: `${(days / 30) * 100}%`,
                                    transitionDelay: `${row * 60}ms`,
                                }"
                            />
                        </div>
                        <p class="mt-3 font-bold">Satu garis penuh = 30 hari</p>
                    </template>

                    <template
                        v-else-if="slide.key === 'month' && summary.best_month"
                    >
                        <p class="text-xl font-extrabold md:text-3xl">
                            Bulan terbaikmu
                        </p>
                        <p
                            class="mt-2 text-6xl leading-none font-black md:text-9xl"
                        >
                            {{ monthName(summary.best_month.month) }}
                        </p>
                        <p class="mt-4 text-lg text-muted-foreground">
                            {{ formatNumber(summary.best_month.count) }}
                            check-in
                        </p>
                        <ol
                            class="mt-10 flex h-56 gap-1.5 md:h-72 md:gap-4"
                            aria-label="Check-in per bulan"
                        >
                            <li
                                v-for="(count, month) in months"
                                :key="month"
                                class="flex min-w-0 flex-1 flex-col items-center gap-2"
                            >
                                <span class="flex w-full flex-1 items-end">
                                    <span
                                        class="w-full origin-bottom rounded-full transition-transform duration-700 motion-reduce:transition-none"
                                        :class="[
                                            month + 1 ===
                                            summary.best_month.month
                                                ? 'bg-spark'
                                                : 'bg-white/30',
                                            seen.has(index)
                                                ? 'scale-y-100'
                                                : 'scale-y-0',
                                        ]"
                                        :style="{
                                            height: `max(4px, ${(count / summary.best_month.count) * 100}%)`,
                                            transitionDelay: `${month * 40}ms`,
                                        }"
                                    />
                                </span>
                                <span
                                    class="text-sm font-bold"
                                    :class="
                                        month + 1 === summary.best_month.month
                                            ? 'text-spark'
                                            : 'text-muted-foreground'
                                    "
                                    ><span aria-hidden="true"
                                        >{{
                                            monthName(month + 1, 'short').slice(
                                                0,
                                                1,
                                            )
                                        }}<span class="max-md:hidden">{{
                                            monthName(month + 1, 'short').slice(
                                                1,
                                            )
                                        }}</span></span
                                    ><span class="sr-only"
                                        >{{ monthName(month + 1) }}
                                        {{ count }}</span
                                    ></span
                                >
                            </li>
                        </ol>
                    </template>

                    <template v-else-if="slide.key === 'habits'">
                        <h2
                            class="text-4xl leading-tight font-black md:text-6xl"
                        >
                            Yang paling kamu jaga
                        </h2>
                        <ol class="mt-8 grid gap-6 md:gap-8">
                            <li v-for="(habit, row) in ranked" :key="habit.id">
                                <p
                                    class="flex items-baseline justify-between gap-4 text-lg font-extrabold md:text-2xl"
                                >
                                    <span class="min-w-0 truncate">{{
                                        habit.name
                                    }}</span>
                                    <span class="font-black tabular-nums"
                                        >{{ habit.rate }}%</span
                                    >
                                </p>
                                <div
                                    class="mt-2 h-3 rounded-full bg-(--heat-empty)"
                                    aria-hidden="true"
                                >
                                    <div
                                        class="h-full origin-left rounded-full transition-transform duration-700 motion-reduce:transition-none"
                                        :class="[
                                            row === 0
                                                ? 'bg-spark'
                                                : 'bg-white/55',
                                            seen.has(index)
                                                ? 'scale-x-100'
                                                : 'scale-x-0',
                                        ]"
                                        :style="{
                                            width: `${habit.rate}%`,
                                            transitionDelay: `${row * 80}ms`,
                                        }"
                                    />
                                </div>
                            </li>
                        </ol>
                    </template>

                    <template v-else-if="slide.key === 'moments'">
                        <h2
                            class="text-4xl leading-tight font-black md:text-6xl"
                        >
                            Momen {{ year }}
                        </h2>
                        <ul class="mt-8 max-h-[60svh] overflow-y-auto border-t">
                            <li
                                v-for="activity in activities.highlights"
                                :key="activity.id"
                                class="flex items-baseline gap-5 border-b py-4"
                            >
                                <span
                                    class="w-16 shrink-0 font-extrabold text-spark md:text-xl"
                                    >{{
                                        formatShort(activity.activity_date)
                                    }}</span
                                >
                                <span
                                    class="min-w-0 text-xl leading-tight font-extrabold break-words md:text-3xl"
                                    >{{ activity.title }}</span
                                >
                            </li>
                        </ul>
                    </template>

                    <YearPoster
                        v-else
                        :year="year"
                        :today="today"
                        :summary="summary"
                    />
                </div>
            </section>
        </main>

        <div
            v-if="slides.length > 1 && slides[current].key !== 'poster'"
            class="absolute right-5 bottom-[calc(1.25rem+env(safe-area-inset-bottom))] flex gap-2 md:right-10"
            :class="{ 'text-[#17173a]': yellow }"
        >
            <button
                v-if="current > 0"
                type="button"
                class="flex size-12 items-center justify-center rounded-full border-2 border-current outline-none focus-visible:ring-3 focus-visible:ring-current"
                aria-label="Sebelumnya"
                @click="go(current - 1)"
            >
                <ArrowLeft class="size-5" />
            </button>
            <button
                type="button"
                class="flex size-12 items-center justify-center rounded-full border-2 border-current outline-none focus-visible:ring-3 focus-visible:ring-current"
                aria-label="Berikutnya"
                data-test="next-slide"
                @click="go(current + 1)"
            >
                <ArrowRight class="size-5" />
            </button>
        </div>
    </div>

    <Toaster position="top-center" />
</template>
