<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { useEventListener, useOnline } from '@vueuse/core';
import {
    ArrowLeft,
    CalendarDays,
    ChartColumn,
    Flame,
    List,
    WifiOff,
} from 'lucide-vue-next';
import { computed, onMounted, watch } from 'vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';
import { getInitials } from '@/composables/useInitials';
import { notify } from '@/composables/useToast';
import { dashboard, stats } from '@/routes';
import { index as habits } from '@/routes/habits';
import { edit as profile } from '@/routes/profile';

defineProps<{
    title: string;
    description?: string;
    back?: NonNullable<InertiaLinkProps['href']>;
    flush?: boolean;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const path = computed(() => page.url.split('?')[0]);
const online = useOnline();

const navigation = [
    {
        label: 'Hari Ini',
        href: dashboard(),
        icon: CalendarDays,
        match: /^\/$/,
    },
    {
        label: 'Kelola',
        href: habits(),
        icon: List,
        match: /^\/(habits|activities)/,
    },
    {
        label: 'Progres',
        href: stats(),
        icon: ChartColumn,
        match: /^\/stats/,
    },
];

const showFlash = () =>
    page.props.flash?.success && notify(page.props.flash.success);

onMounted(showFlash);
watch(() => page.props.flash, showFlash);

// Muat data terbaru saat aplikasi dibuka lagi.
let hiddenAt = 0;
useEventListener(document, 'visibilitychange', () => {
    if (document.hidden) {
        hiddenAt = Date.now();
    } else if (hiddenAt && Date.now() - hiddenAt > 30_000 && navigator.onLine) {
        router.reload();
    }
});
</script>

<template>
    <Head :title="title" />

    <div class="flex min-h-svh flex-col">
        <header class="band pt-[env(safe-area-inset-top)]">
            <div class="mx-auto w-full max-w-5xl px-4 md:px-6">
                <div class="flex h-14 items-center gap-8 md:h-16">
                    <Link
                        :href="dashboard()"
                        class="flex items-center gap-1.5 font-extrabold"
                    >
                        <Flame
                            class="size-6 fill-spark text-spark"
                            aria-hidden="true"
                        />
                        {{ page.props.name }}
                    </Link>
                    <nav class="flex gap-6 max-md:hidden" aria-label="Utama">
                        <Link
                            v-for="item in navigation"
                            :key="item.label"
                            :href="item.href"
                            class="py-2 font-bold transition-colors"
                            :class="
                                item.match.test(path)
                                    ? 'text-spark'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            :aria-current="
                                item.match.test(path) ? 'page' : undefined
                            "
                            >{{ item.label }}</Link
                        >
                    </nav>
                    <Button
                        as-child
                        variant="ghost"
                        size="icon"
                        class="-mr-2 ml-auto size-11 rounded-full"
                    >
                        <Link
                            :href="profile()"
                            aria-label="Profil dan pengaturan"
                            data-test="profile-link"
                        >
                            <Avatar>
                                <AvatarFallback>{{
                                    getInitials(user.name)
                                }}</AvatarFallback>
                            </Avatar>
                        </Link>
                    </Button>
                </div>

                <p
                    v-if="!online"
                    class="flex items-center gap-2 pb-2 text-sm font-bold text-spark"
                    role="status"
                >
                    <WifiOff class="size-4 shrink-0" />
                    Kamu sedang offline. Check-in belum bisa disimpan.
                </p>

                <div class="flex items-center gap-2 pt-2 pb-5 md:pt-6">
                    <Button
                        v-if="back"
                        as-child
                        variant="ghost"
                        size="icon"
                        class="-ml-2 shrink-0"
                    >
                        <Link :href="back" aria-label="Kembali"
                            ><ArrowLeft class="size-5"
                        /></Link>
                    </Button>
                    <div class="min-w-0 flex-1">
                        <h1
                            class="line-clamp-2 text-2xl leading-tight font-black break-words md:text-4xl"
                        >
                            {{ title }}
                        </h1>
                        <p v-if="description" class="text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                    <slot name="actions" />
                </div>

                <slot name="band" />
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-10 px-4 pt-6 pb-[calc(6rem+env(safe-area-inset-bottom))] md:px-6 md:pt-8 md:pb-14"
            :class="{ 'pt-0!': flush }"
        >
            <slot />
        </main>

        <nav
            class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-3 border-t bg-background pb-[env(safe-area-inset-bottom)] md:hidden"
            aria-label="Utama"
        >
            <Link
                v-for="item in navigation"
                :key="item.label"
                :href="item.href"
                class="flex h-15 flex-col items-center justify-center gap-0.5 text-xs"
                :class="
                    item.match.test(path)
                        ? 'font-extrabold text-primary'
                        : 'font-bold text-muted-foreground'
                "
                :aria-current="item.match.test(path) ? 'page' : undefined"
            >
                <component
                    :is="item.icon"
                    class="size-6"
                    :stroke-width="item.match.test(path) ? 2.75 : 2"
                />
                {{ item.label }}
            </Link>
        </nav>

        <Toaster position="top-center" />
    </div>
</template>
