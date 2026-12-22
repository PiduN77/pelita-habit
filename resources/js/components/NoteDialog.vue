<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { FieldError } from '@/components/ui/field';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { formatFull, formatWeekday } from '@/lib/date';
import { note as noteRoute } from '@/routes/habits';
import type { DayNote } from '@/types';

const props = defineProps<{
    habit: { id: number; name: string } | null;
    days: DayNote[];
}>();

const open = defineModel<boolean>('open', { required: true });

const form = useForm({ date: '', note: '' });

function choose(date: string): void {
    form.clearErrors();
    form.date = date;
    form.note = props.days.find((day) => day.date === date)?.note ?? '';
}

watch(open, (isOpen) => isOpen && props.days[0] && choose(props.days[0].date));

const choices = computed(() =>
    [...props.days].sort((a, b) => a.date.localeCompare(b.date)),
);

function submit(): void {
    if (props.habit) {
        form.submit(noteRoute(props.habit.id), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => (open.value = false),
        });
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Catatan {{ habit?.name }}</DialogTitle>
                <DialogDescription>{{
                    form.date && formatFull(form.date)
                }}</DialogDescription>
            </DialogHeader>
            <form class="grid min-w-0 gap-4" @submit.prevent="submit">
                <ToggleGroup
                    v-if="choices.length > 1"
                    type="single"
                    variant="outline"
                    class="w-full"
                    aria-label="Hari"
                    :model-value="form.date"
                    @update:model-value="
                        (date) =>
                            typeof date === 'string' && date && choose(date)
                    "
                >
                    <ToggleGroupItem
                        v-for="day in choices"
                        :key="day.date"
                        :value="day.date"
                        class="h-12 min-w-0 flex-1 flex-col gap-0 px-0 text-xs"
                        :aria-label="formatFull(day.date)"
                    >
                        {{ formatWeekday(day.date) }}
                        <span class="text-sm font-extrabold tabular-nums">{{
                            Number(day.date.slice(8))
                        }}</span>
                    </ToggleGroupItem>
                </ToggleGroup>
                <Textarea
                    v-model="form.note"
                    maxlength="255"
                    placeholder="Contoh: selesai bab 3"
                    aria-label="Catatan"
                />
                <FieldError v-if="form.errors.note || form.errors.date">{{
                    form.errors.note ?? form.errors.date
                }}</FieldError>
                <DialogFooter>
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" />
                        Simpan
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
