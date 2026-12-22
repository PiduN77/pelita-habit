<script setup lang="ts">
import type { LucideIcon } from 'lucide-vue-next';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';

defineProps<{ icon: LucideIcon; title: string; description: string }>();
</script>

<template>
    <Empty>
        <EmptyHeader>
            <EmptyMedia variant="icon">
                <component :is="icon" />
            </EmptyMedia>
            <EmptyTitle>{{ title }}</EmptyTitle>
            <EmptyDescription>{{ description }}</EmptyDescription>
        </EmptyHeader>
        <EmptyContent v-if="$slots.default">
            <slot />
        </EmptyContent>
    </Empty>
</template>
