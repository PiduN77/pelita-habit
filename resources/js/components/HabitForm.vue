<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { Minus, Plus } from 'lucide-vue-next';
import { computed } from 'vue';
import DatePicker from '@/components/DatePicker.vue';
import IconPicker from '@/components/IconPicker.vue';
import { Button } from '@/components/ui/button';
import { ButtonGroup, ButtonGroupText } from '@/components/ui/button-group';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { index, show, store, update } from '@/routes/habits';
import type { Habit } from '@/types';

const props = defineProps<{
    habit?: Habit;
    today?: string;
}>();

const form = useForm({
    name: props.habit?.name ?? '',
    description: props.habit?.description ?? '',
    icon: props.habit?.icon ?? 'circle-check',
    frequency_type: props.habit?.frequency_type ?? 'daily',
    target_per_week: props.habit?.target_per_week ?? 3,
    start_date: props.habit?.start_date ?? props.today ?? '',
});

const newYear = computed(() =>
    props.today?.slice(5, 7) === '12'
        ? `${Number(props.today.slice(0, 4)) + 1}-01-01`
        : null,
);

/** Nilainya kosong saat pilihan aktif ditekan lagi. */
const setFrequency = (value: unknown) => {
    if (value === 'daily' || value === 'weekly') {
        form.frequency_type = value;
    }
};

const step = (amount: number) => {
    form.target_per_week = Math.min(
        7,
        Math.max(1, form.target_per_week + amount),
    );
};

const submit = () =>
    form.submit(props.habit ? update(props.habit.id) : store());
</script>

<template>
    <form @submit.prevent="submit">
        <FieldGroup class="md:grid md:grid-cols-2 md:items-start md:gap-x-14">
            <Field :data-invalid="Boolean(form.errors.name)">
                <FieldLabel for="name">Nama</FieldLabel>
                <Input
                    id="name"
                    v-model="form.name"
                    maxlength="100"
                    placeholder="Contoh: Baca buku"
                    required
                />
                <FieldError v-if="form.errors.name">{{
                    form.errors.name
                }}</FieldError>
            </Field>

            <IconPicker
                v-model="form.icon"
                :name="form.name"
                fallback="circle-check"
                :locked="Boolean(habit)"
                :error="form.errors.icon"
            />

            <Field>
                <FieldLabel as="span">Frekuensi</FieldLabel>
                <ToggleGroup
                    type="single"
                    variant="outline"
                    class="w-full"
                    aria-label="Frekuensi"
                    :model-value="form.frequency_type"
                    @update:model-value="setFrequency"
                >
                    <ToggleGroupItem value="daily" class="flex-1"
                        >Setiap hari</ToggleGroupItem
                    >
                    <ToggleGroupItem value="weekly" class="flex-1"
                        >Per minggu</ToggleGroupItem
                    >
                </ToggleGroup>
                <FieldDescription
                    v-if="habit && form.frequency_type !== habit.frequency_type"
                >
                    Streak dan konsistensi lama akan dihitung ulang dengan
                    frekuensi baru.
                </FieldDescription>
            </Field>

            <Field
                v-if="form.frequency_type === 'weekly'"
                orientation="horizontal"
                :data-invalid="Boolean(form.errors.target_per_week)"
            >
                <FieldLabel as="span">Target per minggu</FieldLabel>
                <ButtonGroup>
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        aria-label="Kurangi target"
                        :disabled="form.target_per_week <= 1"
                        @click="step(-1)"
                    >
                        <Minus />
                    </Button>
                    <ButtonGroupText
                        class="min-w-14 justify-center border-2 border-input tabular-nums"
                        aria-live="polite"
                        >{{ form.target_per_week }}x</ButtonGroupText
                    >
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        aria-label="Tambah target"
                        :disabled="form.target_per_week >= 7"
                        @click="step(1)"
                    >
                        <Plus />
                    </Button>
                </ButtonGroup>
                <FieldError v-if="form.errors.target_per_week">{{
                    form.errors.target_per_week
                }}</FieldError>
            </Field>

            <Field :data-invalid="Boolean(form.errors.start_date)">
                <FieldLabel for="start_date">Mulai tanggal</FieldLabel>
                <DatePicker id="start_date" v-model="form.start_date" />
                <Button
                    v-if="newYear && form.start_date !== newYear"
                    type="button"
                    variant="link"
                    class="h-auto w-fit! justify-start p-0"
                    @click="form.start_date = newYear"
                >
                    Mulai 1 Januari {{ newYear.slice(0, 4) }}
                </Button>
                <FieldError v-if="form.errors.start_date">{{
                    form.errors.start_date
                }}</FieldError>
            </Field>

            <Field :data-invalid="Boolean(form.errors.description)">
                <FieldLabel for="description">Deskripsi (opsional)</FieldLabel>
                <Textarea
                    id="description"
                    v-model="form.description"
                    maxlength="255"
                />
                <FieldError v-if="form.errors.description">{{
                    form.errors.description
                }}</FieldError>
            </Field>
        </FieldGroup>

        <div class="mt-8 flex gap-2">
            <Button type="submit" :disabled="form.processing">
                <Spinner v-if="form.processing" />
                Simpan
            </Button>
            <Button as-child variant="outline">
                <Link :href="habit ? show(habit.id) : index()">Batal</Link>
            </Button>
        </div>
    </form>
</template>
