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

/** Asks before making the upload the one search uses. The slot is the button that opens the dialog. */
defineProps<{
    upload: PriceUpload;
    sheetsToReview: number;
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
                v-bind="PriceUploadController.activate.form(upload.id)"
                :options="{ preserveScroll: true }"
                class="space-y-6"
                v-slot="{ processing }"
                @success="open = false"
            >
                <DialogHeader class="space-y-3">
                    <DialogTitle class="pr-6">{{
                        t('price_uploads.activate_title')
                    }}</DialogTitle>
                    <p class="text-sm font-medium break-words">
                        {{ upload.original_filename }}
                    </p>
                    <DialogDescription>{{
                        t('price_uploads.activate_description')
                    }}</DialogDescription>
                    <p
                        v-if="sheetsToReview > 0"
                        class="text-sm text-amber-600 dark:text-amber-400"
                    >
                        {{
                            t('price_uploads.activate_review_warning', {
                                count: sheetsToReview,
                            })
                        }}
                    </p>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">{{
                            t('price_uploads.cancel')
                        }}</Button>
                    </DialogClose>
                    <Button
                        type="submit"
                        :disabled="processing"
                        data-test="confirm-activate-button"
                        >{{ t('price_uploads.activate') }}</Button
                    >
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
