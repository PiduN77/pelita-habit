<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    dates: string[];
    year: number;
    today: string;
    perWeek: number;
}>();

const months = computed(() =>
    Array.from({ length: 12 }, (_, index) => {
        const key = `${props.year}-${String(index + 1).padStart(2, '0')}`;
        const count = props.dates.filter((date) => date.startsWith(key)).length;
        const days = props.today.startsWith(key)
            ? Number(props.today.slice(8))
            : new Date(Date.UTC(props.year, index + 1, 0)).getUTCDate();

        return Math.min(1, count / ((days * props.perWeek) / 7));
    }),
);
</script>

<template>
    <span class="flex h-8 items-end gap-0.5 md:gap-1" aria-hidden="true">
        <span
            v-for="(part, index) in months"
            :key="index"
            class="flex-1 rounded-t-xs"
            :class="part ? 'bg-primary' : 'bg-(--heat-empty)'"
            :style="{ height: part ? `${Math.max(12, part * 100)}%` : '3px' }"
        />
    </span>
</template>
