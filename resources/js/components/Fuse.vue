<script setup lang="ts">
import { Flame } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{ value: number; marks: number[]; unit: string }>();

const progress = computed(() => {
    const next = props.marks.findIndex((mark) => mark > props.value);

    if (next === -1) {
        return 100;
    }

    const from = props.marks[next - 1] ?? 0;
    const part = (props.value - from) / (props.marks[next] - from);

    return ((next + part) / props.marks.length) * 100;
});
</script>

<template>
    <div>
        <div class="relative h-9">
            <div
                class="absolute inset-x-0 top-1/2 h-2.5 -translate-y-1/2 rounded-full bg-(--heat-empty)"
            />
            <div
                class="absolute top-0 left-0 h-9 min-w-9 transition-[width] duration-700"
                :style="{ width: `${progress}%` }"
            >
                <span
                    class="absolute top-1/2 right-2 left-0 h-2.5 -translate-y-1/2 rounded-full bg-primary"
                />
                <span
                    class="absolute right-0 flex size-9 items-center justify-center rounded-full bg-spark text-[#17173a]"
                >
                    <Flame class="size-5 fill-current" aria-hidden="true" />
                </span>
            </div>
        </div>
        <ol
            class="mt-1.5 grid text-right text-sm tabular-nums"
            :style="{ gridTemplateColumns: `repeat(${marks.length}, 1fr)` }"
        >
            <li
                v-for="mark in marks"
                :key="mark"
                :class="
                    value >= mark ? 'font-extrabold' : 'text-muted-foreground'
                "
            >
                {{ mark }} {{ unit }}
                <span v-if="value >= mark" class="sr-only">tercapai</span>
            </li>
        </ol>
    </div>
</template>
