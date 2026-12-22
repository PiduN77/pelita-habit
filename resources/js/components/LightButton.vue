<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { iconFor } from '@/lib/icons';

const props = defineProps<{
    done: boolean;
    label: string;
    icon: string;
    large?: boolean;
}>();

defineEmits<{ toggle: [] }>();

const glyph = computed(() => iconFor(props.icon));

const lit = ref(0);
watch(
    () => props.done,
    (done) => done && lit.value++,
);
</script>

<template>
    <button
        type="button"
        role="checkbox"
        class="group absolute inset-0 flex cursor-pointer items-center justify-center outline-none"
        :aria-checked="done"
        :aria-label="label"
        @click="$emit('toggle')"
    >
        <span
            class="relative isolate flex items-center justify-center overflow-hidden rounded-full border-2 bg-background transition-[transform,border-color,color] duration-200 group-hover:scale-105 group-focus-visible:ring-3 group-focus-visible:ring-ring group-active:scale-90"
            :class="[
                large ? 'size-20 [&>svg]:size-9' : 'size-11 [&>svg]:size-5',
                done
                    ? 'border-spark text-[#17173a]'
                    : 'border-primary text-primary',
            ]"
        >
            <span
                class="absolute -inset-1 -z-10 rounded-full bg-spark transition-transform duration-300 ease-out"
                :class="done ? 'scale-100' : 'scale-0'"
            />
            <component
                :is="glyph"
                :key="lit"
                :class="{ 'animate-pop': lit && done }"
                aria-hidden="true"
            />
        </span>
    </button>
</template>
