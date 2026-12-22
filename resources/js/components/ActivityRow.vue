<script setup lang="ts">
import { Star } from 'lucide-vue-next';
import { computed } from 'vue';
import LightButton from '@/components/LightButton.vue';
import { formatWeekday, monthName } from '@/lib/date';
import type { Activity } from '@/types';

const props = defineProps<{
    activity: Activity;
    done: boolean;
    showDate?: boolean;
}>();

defineEmits<{ toggle: []; edit: [] }>();

const detail = computed(() =>
    [
        props.showDate ? formatWeekday(props.activity.activity_date) : null,
        props.activity.activity_time,
        props.activity.description,
    ]
        .filter(Boolean)
        .join(', '),
);
</script>

<template>
    <li
        class="flex min-h-16 items-stretch border-b"
        :data-test="`activity-${activity.id}`"
    >
        <button
            type="button"
            class="flex min-w-0 flex-1 cursor-pointer items-center gap-4 py-2.5 pr-3 text-left outline-none focus-visible:ring-3 focus-visible:ring-ring"
            :aria-label="`Edit ${activity.title}`"
            @click="$emit('edit')"
        >
            <span
                v-if="showDate"
                class="w-10 shrink-0 leading-none"
                :class="{ 'text-muted-foreground': done }"
            >
                <span class="block text-2xl font-black tabular-nums">{{
                    Number(activity.activity_date.slice(8))
                }}</span>
                <span class="text-sm">{{
                    monthName(
                        Number(activity.activity_date.slice(5, 7)),
                        'short',
                    )
                }}</span>
            </span>
            <span class="min-w-0">
                <span
                    class="flex items-center gap-1.5 leading-tight font-extrabold md:text-lg"
                    :class="{ 'text-muted-foreground': done }"
                >
                    <span class="line-clamp-2">{{ activity.title }}</span>
                    <Star
                        v-if="activity.is_highlight"
                        class="size-3.5 shrink-0 fill-flame text-flame"
                        aria-label="Momen penting"
                    />
                </span>
                <span
                    v-if="detail"
                    class="block truncate text-sm text-muted-foreground"
                    >{{ detail }}</span
                >
            </span>
        </button>
        <span class="relative w-12 shrink-0 md:w-20">
            <LightButton
                :done="done"
                :icon="activity.icon"
                :label="`${activity.title} selesai`"
                @toggle="$emit('toggle')"
            />
        </span>
    </li>
</template>
