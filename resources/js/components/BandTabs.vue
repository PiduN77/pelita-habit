<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';

defineProps<{
    label: string;
    items: {
        title: string;
        href: NonNullable<InertiaLinkProps['href']>;
        active: boolean;
    }[];
}>();
</script>

<template>
    <nav class="flex gap-7" :aria-label="label">
        <Link
            v-for="item in items"
            :key="item.title"
            :href="item.href"
            class="border-b-4 pt-1 pb-2.5 text-lg font-extrabold transition-colors outline-none focus-visible:ring-2 focus-visible:ring-ring"
            :class="
                item.active
                    ? 'border-spark'
                    : 'border-transparent text-muted-foreground hover:text-foreground'
            "
            :aria-current="item.active ? 'page' : undefined"
            >{{ item.title }}</Link
        >
    </nav>
</template>
