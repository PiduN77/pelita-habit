<script setup lang="ts">
import HabitForm from '@/components/HabitForm.vue';
import AppShell from '@/layouts/AppShell.vue';
import { show } from '@/routes/habits';
import type { Habit } from '@/types';

defineProps<{ habit: Habit }>();
</script>

<template>
    <AppShell title="Edit habit" :back="show(habit.id)">
        <HabitForm :habit="habit" />
    </AppShell>
</template>
