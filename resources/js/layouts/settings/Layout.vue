<script setup lang="ts">
import BandTabs from '@/components/BandTabs.vue';
import LogoutButton from '@/components/LogoutButton.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import AppShell from '@/layouts/AppShell.vue';
import { toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

const tabs = [
    { title: 'Profil', href: editProfile() },
    { title: 'Keamanan', href: editSecurity() },
    { title: 'Tampilan', href: editAppearance() },
];

const { currentUrl } = useCurrentUrl();
</script>

<template>
    <AppShell title="Pengaturan">
        <template #actions><LogoutButton /></template>
        <template #band>
            <BandTabs
                label="Pengaturan"
                :items="
                    tabs.map((tab) => ({
                        ...tab,
                        active: toUrl(tab.href) === currentUrl,
                    }))
                "
            />
        </template>
        <div class="grid w-full max-w-xl gap-10">
            <slot />
        </div>
    </AppShell>
</template>
