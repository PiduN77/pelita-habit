<script setup lang="ts">
import { Monitor, Moon, Sun } from 'lucide-vue-next';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { useAppearance } from '@/composables/useAppearance';
import type { Appearance } from '@/types';

const { appearance, updateAppearance } = useAppearance();

const options = [
    { value: 'light', icon: Sun, label: 'Terang' },
    { value: 'dark', icon: Moon, label: 'Gelap' },
    { value: 'system', icon: Monitor, label: 'Perangkat' },
];
</script>

<template>
    <ToggleGroup
        type="single"
        variant="outline"
        class="w-full"
        aria-label="Tema"
        :model-value="appearance"
        @update:model-value="
            (value) => value && updateAppearance(value as Appearance)
        "
    >
        <ToggleGroupItem
            v-for="option in options"
            :key="option.value"
            :value="option.value"
            class="flex-1"
        >
            <component :is="option.icon" />
            {{ option.label }}
        </ToggleGroupItem>
    </ToggleGroup>
</template>
