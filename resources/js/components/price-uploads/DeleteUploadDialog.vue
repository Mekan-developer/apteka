<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import PriceUploadController from '@/actions/App/Http/Controllers/PriceUploadController';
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
import { useTrans } from '@/composables/useTrans';
import type { PriceUpload } from '@/types';

/** Asks before deleting the upload for good. The slot is the button that opens the dialog. */
defineProps<{
    upload: PriceUpload;
    /** When it was uploaded, as the list shows it: files often share one name. */
    date: string;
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
                v-bind="PriceUploadController.destroy.form(upload.id)"
                :options="{ preserveScroll: true }"
                class="space-y-6"
                v-slot="{ processing }"
                @success="open = false"
            >
                <DialogHeader class="space-y-3">
                    <DialogTitle class="pr-6 break-words">{{
                        t('price_uploads.delete_title', {
                            name: upload.original_filename,
                        })
                    }}</DialogTitle>
                    <DialogDescription>{{
                        t('price_uploads.delete_description', {
                            date,
                            count: upload.rows_total,
                        })
                    }}</DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">{{
                            t('price_uploads.cancel')
                        }}</Button>
                    </DialogClose>
                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="processing"
                        >{{ t('price_uploads.delete') }}</Button
                    >
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
