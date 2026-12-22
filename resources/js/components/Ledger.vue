<script setup lang="ts">
defineProps<{
    items: { label: string; value: string | number; hint?: string }[];
}>();
</script>

<template>
    <dl class="divide-y border-y">
        <div
            v-for="item in items"
            :key="item.label"
            class="flex items-baseline justify-between gap-4 py-3"
        >
            <dt class="shrink-0 text-muted-foreground">{{ item.label }}</dt>
            <dd class="flex min-w-0 items-baseline gap-3">
                <span v-if="item.hint" class="truncate text-muted-foreground">{{
                    item.hint
                }}</span>
                <span class="shrink-0 text-xl font-black tabular-nums">{{
                    item.value
                }}</span>
            </dd>
        </div>
    </dl>
</template>
