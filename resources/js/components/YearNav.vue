<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{ year: number; firstYear: number; today: string }>();

const lastYear = computed(() => Number(props.today.slice(0, 4)));

const go = (year: number) =>
    router.get(
        window.location.pathname,
        { year },
        { preserveScroll: true, preserveState: true },
    );
</script>

<template>
    <div class="flex items-center">
        <Button
            variant="ghost"
            size="icon"
            aria-label="Tahun sebelumnya"
            :disabled="year <= firstYear"
            @click="go(year - 1)"
        >
            <ChevronLeft />
        </Button>
        <span class="font-extrabold tabular-nums">{{ year }}</span>
        <Button
            variant="ghost"
            size="icon"
            aria-label="Tahun berikutnya"
            :disabled="year >= lastYear"
            @click="go(year + 1)"
        >
            <ChevronRight />
        </Button>
    </div>
</template>
