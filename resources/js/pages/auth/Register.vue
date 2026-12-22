<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthBase from '@/layouts/AuthLayout.vue';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{ open: boolean; codeRequired: boolean; code: string }>();
</script>

<template>
    <AuthBase :title="open ? 'Buat akun' : 'Pendaftaran ditutup'">
        <Head title="Daftar" />

        <p v-if="!open" class="text-muted-foreground">
            Sudah punya akun? <TextLink :href="login()">Masuk</TextLink>
        </p>

        <Form
            v-else
            v-bind="store.form()"
            :reset-on-success="['password', 'password_confirmation']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-6"
        >
            <div class="grid gap-6">
                <div v-if="codeRequired" class="grid gap-2">
                    <Label for="invite_code">Kode undangan</Label>
                    <Input
                        id="invite_code"
                        type="text"
                        required
                        :tabindex="1"
                        :default-value="code"
                        autocomplete="off"
                        autocapitalize="none"
                        spellcheck="false"
                        name="invite_code"
                        placeholder="Minta ke pemilik situs ini"
                    />
                    <InputError :message="errors.invite_code" />
                </div>

                <div class="grid gap-2">
                    <Label for="name">Nama</Label>
                    <Input
                        id="name"
                        type="text"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="name"
                        name="name"
                        placeholder="Nama lengkap"
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="username">Username (opsional)</Label>
                    <Input
                        id="username"
                        type="text"
                        :tabindex="2"
                        autocomplete="username"
                        autocapitalize="none"
                        spellcheck="false"
                        name="username"
                        maxlength="30"
                        placeholder="Untuk masuk tanpa email"
                    />
                    <InputError :message="errors.username" />
                </div>

                <div class="grid gap-2">
                    <Label for="email">Email</Label>
                    <Input
                        id="email"
                        type="email"
                        required
                        :tabindex="3"
                        autocomplete="email"
                        name="email"
                        placeholder="email@example.com"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Kata sandi</Label>
                    <PasswordInput
                        id="password"
                        required
                        :tabindex="4"
                        autocomplete="new-password"
                        name="password"
                        placeholder="Kata sandi"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation">Ulangi kata sandi</Label>
                    <PasswordInput
                        id="password_confirmation"
                        required
                        :tabindex="5"
                        autocomplete="new-password"
                        name="password_confirmation"
                        placeholder="Ulangi kata sandi"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>

                <Button
                    type="submit"
                    class="mt-2 w-full"
                    tabindex="6"
                    :disabled="processing"
                    data-test="register-user-button"
                >
                    <Spinner v-if="processing" />
                    Buat akun
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                Sudah punya akun?
                <TextLink
                    :href="login()"
                    class="underline underline-offset-4"
                    :tabindex="7"
                    >Masuk</TextLink
                >
            </div>
        </Form>
    </AuthBase>
</template>
