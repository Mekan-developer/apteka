<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import PriceUploadController from '@/actions/App/Http/Controllers/PriceUploadController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTrans } from '@/composables/useTrans';
import type { PriceUpload } from '@/types';

/** Changes the name the upload is shown under. The slot is the button that opens the dialog. */
defineProps<{
    upload: PriceUpload;
}>();

const { t } = useTrans();
const open = ref(false);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <slot />
        </DialogTrigger>
        <DialogContent>
            <Form
                v-bind="PriceUploadController.update.form(upload.id)"
                :options="{ preserveScroll: true }"
                class="space-y-6"
                v-slot="{ errors, processing }"
                @success="open = false"
            >
                <DialogHeader class="space-y-3">
                    <DialogTitle class="pr-6">{{
                        t('price_uploads.rename_title')
                    }}</DialogTitle>
                    <DialogDescription>{{
                        t('price_uploads.rename_description')
                    }}</DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <Label :for="`upload-name-${upload.id}`">{{
                        t('price_uploads.rename_label')
                    }}</Label>
                    <Input
                        :id="`upload-name-${upload.id}`"
                        name="original_filename"
                        :default-value="upload.original_filename"
                        maxlength="255"
                        autocomplete="off"
                        required
                    />
                    <InputError :message="errors.original_filename" />
                </div>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">{{
                            t('price_uploads.cancel')
                        }}</Button>
                    </DialogClose>
                    <Button type="submit" :disabled="processing">{{
                        t('common.save')
                    }}</Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
