<script setup lang="ts">
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import { iconFor } from '@/lib/icons';
import { cn } from '@/lib/utils';

const props = defineProps<{
    name: string;
    class?: HTMLAttributes['class'];
}>();

const icon = computed(() => iconFor(props.name));
</script>

<template>
    <component
        :is="icon"
        :class="cn('size-7 shrink-0 text-primary', props.class)"
        aria-hidden="true"
    />
</template>
