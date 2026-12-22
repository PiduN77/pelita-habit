<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DatePicker from '@/components/DatePicker.vue';
import IconPicker from '@/components/IconPicker.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Field,
    FieldContent,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { destroy, store, update } from '@/routes/activities';
import type { Activity } from '@/types';

const props = defineProps<{
    activity?: Activity | null;
    defaultDate: string;
}>();

const open = defineModel<boolean>('open', { required: true });
const confirming = ref(false);

const form = useForm({
    title: '',
    description: '',
    activity_date: '',
    activity_time: '',
    icon: 'pin',
    is_highlight: false,
});

const editing = computed(() => Boolean(props.activity));

watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    form.clearErrors();
    form.title = props.activity?.title ?? '';
    form.description = props.activity?.description ?? '';
    form.activity_date = props.activity?.activity_date ?? props.defaultDate;
    form.activity_time = props.activity?.activity_time ?? '';
    form.icon = props.activity?.icon ?? 'pin';
    form.is_highlight = props.activity?.is_highlight ?? false;
});

function submit(): void {
    form.submit(props.activity ? update(props.activity.id) : store(), {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}

function remove(): void {
    if (props.activity) {
        router.delete(destroy(props.activity.id), {
            preserveScroll: true,
            onSuccess: () => (open.value = false),
        });
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{
                    editing ? 'Edit kegiatan' : 'Kegiatan baru'
                }}</DialogTitle>
                <DialogDescription>
                    Aktivitas sekali di tanggal tertentu.
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="submit">
                <FieldGroup class="gap-5">
                    <Field :data-invalid="Boolean(form.errors.title)">
                        <FieldLabel for="title">Judul</FieldLabel>
                        <Input
                            id="title"
                            v-model="form.title"
                            maxlength="150"
                            placeholder="Contoh: Lari 5K pertama"
                            required
                        />
                        <FieldError v-if="form.errors.title">{{
                            form.errors.title
                        }}</FieldError>
                    </Field>

                    <div class="grid grid-cols-2 gap-3">
                        <Field
                            :data-invalid="Boolean(form.errors.activity_date)"
                        >
                            <FieldLabel for="activity_date">Tanggal</FieldLabel>
                            <DatePicker
                                id="activity_date"
                                v-model="form.activity_date"
                            />
                            <FieldError v-if="form.errors.activity_date">{{
                                form.errors.activity_date
                            }}</FieldError>
                        </Field>
                        <Field
                            :data-invalid="Boolean(form.errors.activity_time)"
                        >
                            <FieldLabel for="activity_time"
                                >Jam (opsional)</FieldLabel
                            >
                            <Input
                                id="activity_time"
                                v-model="form.activity_time"
                                type="time"
                            />
                            <FieldError v-if="form.errors.activity_time">{{
                                form.errors.activity_time
                            }}</FieldError>
                        </Field>
                    </div>

                    <IconPicker
                        v-model="form.icon"
                        :name="form.title"
                        fallback="pin"
                        :locked="editing"
                        :error="form.errors.icon"
                    />

                    <Field :data-invalid="Boolean(form.errors.description)">
                        <FieldLabel for="activity_description"
                            >Deskripsi (opsional)</FieldLabel
                        >
                        <Textarea
                            id="activity_description"
                            v-model="form.description"
                            maxlength="2000"
                        />
                        <FieldError v-if="form.errors.description">{{
                            form.errors.description
                        }}</FieldError>
                    </Field>

                    <Field orientation="horizontal">
                        <FieldContent>
                            <FieldLabel for="is_highlight"
                                >Momen penting</FieldLabel
                            >
                            <FieldDescription
                                >Tampil di Year in Review.</FieldDescription
                            >
                        </FieldContent>
                        <Switch id="is_highlight" v-model="form.is_highlight" />
                    </Field>

                    <DialogFooter>
                        <Button
                            v-if="editing"
                            type="button"
                            variant="outline"
                            class="text-destructive sm:mr-auto"
                            @click="confirming = true"
                        >
                            Hapus
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            <Spinner v-if="form.processing" />
                            Simpan
                        </Button>
                    </DialogFooter>
                </FieldGroup>
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        v-model:open="confirming"
        title="Hapus kegiatan ini?"
        description="Kegiatan yang dihapus tidak bisa dikembalikan."
        @confirm="remove"
    />
</template>
