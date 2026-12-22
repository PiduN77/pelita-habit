<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import Mascot from '@/components/Mascot.vue';

defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage();
</script>

<template>
    <div
        class="grid min-h-svh grid-rows-[auto_1fr] md:grid-cols-2 md:grid-rows-1"
    >
        <div
            class="band flex items-end justify-between gap-4 overflow-hidden px-6 pt-[calc(1.5rem+env(safe-area-inset-top))] md:flex-col md:items-start md:p-12 md:pb-0"
        >
            <p class="pb-6 text-4xl leading-none font-black md:text-7xl">
                {{ page.props.name }}
                <span
                    class="mt-2 block text-base leading-tight font-bold text-muted-foreground md:mt-4 md:text-2xl"
                    >by Nusarerea</span
                >
            </p>
            <Mascot
                mood="happy"
                class="mt-2 -mb-3 size-28 shrink-0 md:-mb-24 md:size-[min(30rem,38vw)] md:self-center"
            />
        </div>
        <main class="flex justify-center px-6 py-10 md:items-center">
            <div class="grid w-full max-w-sm content-start gap-7">
                <div>
                    <h1 class="text-3xl font-black">{{ title }}</h1>
                    <p v-if="description" class="text-muted-foreground">
                        {{ description }}
                    </p>
                </div>
                <slot />
            </div>
        </main>
    </div>
</template>
