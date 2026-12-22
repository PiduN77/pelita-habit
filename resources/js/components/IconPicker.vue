<script setup lang="ts">
import { ChevronsUpDown } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import HabitIcon from '@/components/HabitIcon.vue';
import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { icons } from '@/lib/icons';
import { suggestIcon } from '@/lib/suggestIcon';

const props = defineProps<{
    name: string;
    fallback: string;
    locked?: boolean;
    error?: string;
}>();

const icon = defineModel<string>({ required: true });
const picked = ref(false);

watch(
    () => props.name,
    (name) => {
        if (!picked.value && !props.locked) {
            icon.value = suggestIcon(name) ?? props.fallback;
        }
    },
);

const open = ref(false);
const search = ref('');
const results = computed(() =>
    Object.entries(icons).filter(([key, option]) =>
        `${key} ${option.label}`
            .toLowerCase()
            .includes(search.value.trim().toLowerCase()),
    ),
);

function select(name: string): void {
    picked.value = true;
    icon.value = name;
    open.value = false;
    search.value = '';
}
</script>

<template>
    <Field :data-invalid="Boolean(error)">
        <FieldLabel for="icon">Ikon</FieldLabel>
        <Popover v-model:open="open">
            <PopoverTrigger as-child>
                <Button
                    id="icon"
                    type="button"
                    variant="outline"
                    class="h-12 justify-start px-2 font-normal"
                    :data-icon="icon"
                >
                    <HabitIcon :key="icon" :name="icon" class="mx-1 size-6" />
                    {{ icons[icon]?.label.split(',')[0] ?? 'Pilih ikon' }}
                    <ChevronsUpDown class="ml-auto text-muted-foreground" />
                </Button>
            </PopoverTrigger>
            <PopoverContent align="start" class="w-72 p-3">
                <Input
                    v-model="search"
                    placeholder="Cari ikon, misalnya buku"
                    aria-label="Cari ikon"
                    @keydown.enter.prevent="results[0] && select(results[0][0])"
                />
                <div
                    class="mt-3 grid max-h-56 grid-cols-6 gap-1 overflow-y-auto"
                >
                    <Button
                        v-for="[key, option] in results"
                        :key="key"
                        type="button"
                        size="icon"
                        :variant="key === icon ? 'default' : 'ghost'"
                        :aria-label="option.label"
                        :aria-pressed="key === icon"
                        :title="option.label"
                        @click="select(key)"
                    >
                        <component :is="option.icon" class="size-5" />
                    </Button>
                </div>
                <p
                    v-if="!results.length"
                    class="py-4 text-center text-sm text-muted-foreground"
                >
                    Ikon tidak ditemukan.
                </p>
            </PopoverContent>
        </Popover>
        <FieldError v-if="error">{{ error }}</FieldError>
    </Field>
</template>
