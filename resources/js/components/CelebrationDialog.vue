<script setup lang="ts">
import { computed } from 'vue';
import Mascot from '@/components/Mascot.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { nextMilestone } from '@/lib/milestone';
import type { TodayHabit } from '@/types';

const props = defineProps<{ habits: TodayHabit[] }>();

const open = defineModel<boolean>('open', { required: true });

const best = computed(() => {
    const days = (habit: TodayHabit) =>
        habit.streak * (habit.target_per_week ? 7 : 1);
    const [habit] = [...props.habits].sort((a, b) => days(b) - days(a));

    if (!habit?.streak) {
        return null;
    }

    const unit = habit.target_per_week ? 'minggu' : 'hari';
    const next = nextMilestone(habit.streak, unit);

    return { ...habit, unit, next, left: next - habit.streak };
});

const COLORS = ['#ffd45e', '#ffffff', '#5cc8ff', '#7be0a0', '#ff9ed2'];

const confetti = Array.from({ length: 28 }, (_, index) => ({
    left: `${(index * 37) % 100}%`,
    backgroundColor: COLORS[index % COLORS.length],
    animationDelay: `${(index % 9) * 0.12}s`,
    animationDuration: `${1.8 + (index % 5) * 0.25}s`,
}));
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            :show-close-button="false"
            class="justify-items-center gap-4 overflow-hidden rounded-3xl border-0 bg-brand p-8 text-center text-brand-foreground sm:max-w-sm"
            data-test="celebration"
        >
            <span
                v-for="(piece, position) in confetti"
                :key="position"
                class="pointer-events-none absolute -top-4 h-3 w-2 animate-confetti rounded-xs"
                :style="piece"
                aria-hidden="true"
            />
            <Mascot mood="cheer" class="mt-2 size-32" />
            <DialogTitle class="text-3xl font-black">Semua beres!</DialogTitle>
            <template v-if="best">
                <p class="flex items-baseline gap-2">
                    <span
                        class="animate-pop text-7xl leading-none font-black text-spark tabular-nums"
                        >{{ best.streak }}</span
                    >
                    <span class="text-xl font-extrabold">{{ best.unit }}</span>
                </p>
                <DialogDescription
                    class="text-base font-semibold text-brand-foreground"
                >
                    {{ best.name }} beruntun. {{ best.left }}
                    {{ best.unit }} lagi menuju {{ best.next }}!
                </DialogDescription>
            </template>
            <DialogDescription
                v-else
                class="text-base font-semibold text-brand-foreground"
            >
                Hari pertama sudah aman. Sampai ketemu besok!
            </DialogDescription>
            <Button
                variant="outline"
                size="lg"
                class="relative w-full bg-card! text-foreground"
                @click="open = false"
            >
                Lanjut
            </Button>
        </DialogContent>
    </Dialog>
</template>
