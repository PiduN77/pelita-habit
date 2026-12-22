<script setup lang="ts">
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import PageSection from '@/components/PageSection.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
</script>

<template>
    <SettingsLayout>
        <PageSection title="Tampilan">
            <AppearanceTabs />
        </PageSection>
    </SettingsLayout>
</template>
