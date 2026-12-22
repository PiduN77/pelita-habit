<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ChevronDown, Download, Share2 } from 'lucide-vue-next';
import {
    computed,
    onMounted,
    onUnmounted,
    ref,
    useTemplateRef,
    watch,
} from 'vue';
import Mascot from '@/components/Mascot.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { notifyError } from '@/composables/useToast';
import { formatNumber } from '@/lib/date';
import { daysInYear, drawPoster, longestRun, wholeWeeks } from '@/lib/poster';
import type { PosterContent, PosterFormat } from '@/lib/poster';
import type { YearSummary } from '@/types';

const props = defineProps<{
    year: number;
    today: string;
    summary: YearSummary;
}>();

const page = usePage();
const format = ref<PosterFormat>('story');
const filter = ref('all');

const habits = computed(() =>
    props.summary.habits.filter((habit) => habit.total > 0),
);
const selected = computed(() =>
    habits.value.find((habit) => String(habit.id) === filter.value),
);

const content = computed<PosterContent>(() => {
    const habit = selected.value;
    const lit = new Set(
        habit?.dates ?? Object.keys(props.summary.heatmap.counts),
    );
    const weekly = habit?.unit === 'minggu';
    const days = daysInYear(props.year);
    const full = weekly
        ? habit.longest_streak >=
          wholeWeeks(props.year, page.props.auth.user.week_starts_on)
        : lit.size === days;
    const ended = props.today > `${props.year}-12-31`;
    const rate = habit ? habit.rate : props.summary.average_rate;
    const total = habit?.total ?? props.summary.total;

    return {
        year: props.year,
        title: habit?.name ?? 'Kebiasaanku',
        name: page.props.auth.user.name,
        number: weekly ? habit.longest_streak : lit.size,
        unit: weekly
            ? 'minggu beruntun'
            : full || ended
              ? `dari ${days} hari menyala`
              : 'hari menyala sejauh ini',
        lead: full
            ? 'Setahun penuh, tanpa putus.'
            : weekly
              ? `Target ${habit.per_week}x seminggu`
              : `Terpanjang ${longestRun(lit)} hari tanpa putus`,
        detail: [
            `${formatNumber(total)} check-in`,
            rate === null ? null : `${rate}% konsisten`,
        ]
            .filter(Boolean)
            .join(', '),
        lit,
        today: props.today,
    };
});

const holder = useTemplateRef<HTMLElement>('holder');
const file = ref<File | null>(null);
const source = ref('');
let latest = 0;

async function render(): Promise<void> {
    const turn = ++latest;
    const svg = holder.value?.querySelector('svg');

    if (!svg) {
        return;
    }

    try {
        const blob = await drawPoster(content.value, format.value, svg);

        if (turn !== latest) {
            return;
        }

        URL.revokeObjectURL(source.value);
        file.value = new File(
            [blob],
            `pelita-${props.year}-${format.value}.png`,
            { type: 'image/png' },
        );
        source.value = URL.createObjectURL(blob);
    } catch {
        notifyError('Poster gagal dibuat. Muat ulang halaman ini.');
    }
}

onMounted(render);
watch([content, format], render);
onUnmounted(() => {
    latest++;
    URL.revokeObjectURL(source.value);
});

const canShare = computed(
    () =>
        file.value !== null &&
        Boolean(navigator.canShare?.({ files: [file.value] })),
);

async function share(): Promise<void> {
    try {
        await navigator.share({ files: [file.value!] });
    } catch (error) {
        if ((error as Error).name !== 'AbortError') {
            notifyError('Tidak bisa dibagikan. Simpan gambarnya dulu.');
        }
    }
}

const setFormat = (value: unknown) => {
    if (value === 'story' || value === 'feed') {
        format.value = value;
    }
};
</script>

<template>
    <div
        class="grid h-full min-h-0 grid-rows-[minmax(16rem,1fr)_auto] gap-5 md:grid-cols-[minmax(0,1fr)_20rem] md:grid-rows-1 md:items-center md:gap-14"
    >
        <div ref="holder" class="hidden"><Mascot mood="cheer" /></div>

        <div class="flex h-full min-h-0 items-center justify-center">
            <img
                v-if="source"
                :src="source"
                :alt="`Poster ${year}: ${content.title}, ${content.number} ${content.unit}. ${content.lead}`"
                class="max-h-full max-w-full rounded-lg ring-1 ring-white/25"
                data-test="poster"
            />
        </div>

        <div class="grid gap-3 md:gap-5">
            <h2 class="text-3xl leading-tight font-black max-md:sr-only">
                Poster {{ year }}
            </h2>
            <div class="flex items-center justify-between gap-3 md:grid">
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <button
                            type="button"
                            class="flex min-h-10 min-w-0 items-center gap-1.5 rounded-sm font-extrabold outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            data-test="poster-habit"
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
                                v-for="habit in habits"
                                :key="habit.id"
                                :value="String(habit.id)"
                                >{{ habit.name }}</DropdownMenuRadioItem
                            >
                        </DropdownMenuRadioGroup>
                    </DropdownMenuContent>
                </DropdownMenu>
                <ToggleGroup
                    type="single"
                    variant="outline"
                    class="shrink-0"
                    aria-label="Ukuran poster"
                    :model-value="format"
                    @update:model-value="setFormat"
                >
                    <ToggleGroupItem value="story" class="px-4"
                        >Story</ToggleGroupItem
                    >
                    <ToggleGroupItem value="feed" class="px-4"
                        >Feed</ToggleGroupItem
                    >
                </ToggleGroup>
            </div>
            <p v-if="!selected" class="text-sm text-muted-foreground">
                Satu hari menyala kalau minimal satu habit selesai.
            </p>
            <div class="flex gap-2 md:grid">
                <Button v-if="canShare" class="flex-1" size="lg" @click="share">
                    <Share2 /> Bagikan
                </Button>
                <Button
                    v-if="source"
                    as-child
                    size="lg"
                    class="flex-1"
                    :variant="canShare ? 'outline' : 'default'"
                >
                    <a
                        :href="source"
                        :download="file?.name"
                        data-test="poster-save"
                        ><Download /> Simpan gambar</a
                    >
                </Button>
            </div>
        </div>
    </div>
</template>
