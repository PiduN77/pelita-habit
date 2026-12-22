<script setup lang="ts">
import HabitForm from '@/components/HabitForm.vue';
import AppShell from '@/layouts/AppShell.vue';
import { index } from '@/routes/habits';

defineProps<{ today: string }>();
</script>

<template>
    <AppShell title="Habit baru" :back="index()">
        <HabitForm :today="today" />
    </AppShell>
</template>
