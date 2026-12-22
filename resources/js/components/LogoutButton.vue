<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { LogOut } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { logout } from '@/routes';

const handleLogout = () => {
    router.flushAll();
    // Cache offline berisi data pribadi.
    void window.caches?.delete('pages');
};
</script>

<template>
    <Button as-child variant="outline">
        <Link
            :href="logout()"
            as="button"
            data-test="logout-button"
            @click="handleLogout"
        >
            <LogOut /> Keluar
        </Link>
    </Button>
</template>
