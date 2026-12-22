<script setup lang="ts">
defineProps<{ title: string; description?: string }>();
</script>

<template>
    <section class="grid min-w-0 gap-3">
        <header class="flex min-h-9 items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-extrabold">{{ title }}</h2>
                <p v-if="description" class="text-sm text-muted-foreground">
                    {{ description }}
                </p>
            </div>
            <slot name="action" />
        </header>
        <div class="min-w-0">
            <slot />
        </div>
    </section>
</template>
