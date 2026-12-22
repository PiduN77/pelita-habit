<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { parseDate } from '@internationalized/date';
import type { DateValue } from '@internationalized/date';
import { CalendarIcon } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { formatMedium } from '@/lib/date';

defineProps<{ id: string }>();

const model = defineModel<string>({ required: true });

const page = usePage();
const open = ref(false);
const value = computed(() =>
    model.value ? (parseDate(model.value) as DateValue) : undefined,
);

function select(date: DateValue | undefined): void {
    if (date) {
        model.value = date.toString();
        open.value = false;
    }
}
</script>

<template>
    <Popover v-model:open="open">
        <PopoverTrigger as-child>
            <Button
                :id="id"
                type="button"
                variant="outline"
                class="w-full justify-start font-normal"
            >
                <CalendarIcon class="text-muted-foreground" />
                {{ model ? formatMedium(model) : 'Pilih tanggal' }}
            </Button>
        </PopoverTrigger>
        <PopoverContent class="w-auto p-0" align="start">
            <Calendar
                :model-value="value"
                :default-placeholder="value"
                :week-starts-on="page.props.auth.user.week_starts_on"
                weekday-format="short"
                locale="id-ID"
                initial-focus
                @update:model-value="
                    (date) => select(date as DateValue | undefined)
                "
            />
        </PopoverContent>
    </Popover>
</template>
