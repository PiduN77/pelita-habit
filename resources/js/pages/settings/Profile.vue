<script setup lang="ts">
import { Form, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DailyReminder from '@/components/DailyReminder.vue';
import DeleteUser from '@/components/DeleteUser.vue';
import PageSection from '@/components/PageSection.vue';
import { Button } from '@/components/ui/button';
import {
    Field,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { notify } from '@/composables/useToast';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { send } from '@/routes/verification';

defineProps<{
    mustVerifyEmail: boolean;
    status?: string;
    timezones: string[];
    reminder: { time: string | null; key: string; endpoints: string[] } | null;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <SettingsLayout>
        <PageSection title="Profil">
            <Form
                v-bind="ProfileController.update.form()"
                v-slot="{ errors, processing }"
                @success="notify('Profil disimpan.')"
            >
                <FieldGroup class="pt-2">
                    <Field :data-invalid="Boolean(errors.name)">
                        <FieldLabel for="name">Nama</FieldLabel>
                        <Input
                            id="name"
                            name="name"
                            :default-value="user.name"
                            required
                            autocomplete="name"
                        />
                        <FieldError v-if="errors.name">{{
                            errors.name
                        }}</FieldError>
                    </Field>

                    <Field :data-invalid="Boolean(errors.username)">
                        <FieldLabel for="username">Username</FieldLabel>
                        <Input
                            id="username"
                            name="username"
                            :default-value="user.username ?? ''"
                            maxlength="30"
                            autocomplete="off"
                            autocapitalize="none"
                            spellcheck="false"
                        />
                        <FieldDescription
                            >Bisa dipakai untuk masuk, selain
                            email.</FieldDescription
                        >
                        <FieldError v-if="errors.username">{{
                            errors.username
                        }}</FieldError>
                    </Field>

                    <Field :data-invalid="Boolean(errors.email)">
                        <FieldLabel for="email">Email</FieldLabel>
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            :default-value="user.email"
                            required
                            autocomplete="username"
                        />
                        <FieldDescription
                            v-if="mustVerifyEmail && !user.email_verified_at"
                        >
                            Email kamu belum diverifikasi.
                            <Link :href="send()" as="button" class="underline"
                                >Kirim ulang email verifikasi.</Link
                            >
                            <span v-if="status === 'verification-link-sent'">
                                Tautan baru sudah dikirim.
                            </span>
                        </FieldDescription>
                        <FieldError v-if="errors.email">{{
                            errors.email
                        }}</FieldError>
                    </Field>

                    <Field :data-invalid="Boolean(errors.timezone)">
                        <FieldLabel for="timezone">Zona waktu</FieldLabel>
                        <NativeSelect
                            id="timezone"
                            name="timezone"
                            class="w-full"
                            :model-value="user.timezone"
                        >
                            <NativeSelectOption
                                v-for="timezone in timezones"
                                :key="timezone"
                                :value="timezone"
                                >{{ timezone }}</NativeSelectOption
                            >
                        </NativeSelect>
                        <FieldDescription
                            >Menentukan kapan hari berganti untuk
                            check-in.</FieldDescription
                        >
                        <FieldError v-if="errors.timezone">{{
                            errors.timezone
                        }}</FieldError>
                    </Field>

                    <Field :data-invalid="Boolean(errors.week_starts_on)">
                        <FieldLabel for="week_starts_on"
                            >Awal minggu</FieldLabel
                        >
                        <NativeSelect
                            id="week_starts_on"
                            name="week_starts_on"
                            class="w-full"
                            :model-value="user.week_starts_on"
                        >
                            <NativeSelectOption :value="1"
                                >Senin</NativeSelectOption
                            >
                            <NativeSelectOption :value="0"
                                >Minggu</NativeSelectOption
                            >
                        </NativeSelect>
                        <FieldError v-if="errors.week_starts_on">{{
                            errors.week_starts_on
                        }}</FieldError>
                    </Field>

                    <Button
                        type="submit"
                        class="w-fit"
                        :disabled="processing"
                        data-test="update-profile-button"
                    >
                        <Spinner v-if="processing" />
                        Simpan
                    </Button>
                </FieldGroup>
            </Form>
        </PageSection>

        <DailyReminder
            v-if="reminder"
            :time="reminder.time"
            :public-key="reminder.key"
            :endpoints="reminder.endpoints"
        />

        <DeleteUser />
    </SettingsLayout>
</template>
