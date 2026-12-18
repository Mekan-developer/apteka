<script setup lang="ts">
import { Pencil, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import ActivateUploadDialog from '@/components/price-uploads/ActivateUploadDialog.vue';
import DeleteUploadDialog from '@/components/price-uploads/DeleteUploadDialog.vue';
import RenameUploadDialog from '@/components/price-uploads/RenameUploadDialog.vue';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/composables/useTrans';
import type { PriceUpload } from '@/types';

/** What can be done with an upload in the list: make it active, rename and delete it. */
const props = defineProps<{
    upload: PriceUpload;
    date: string;
}>();

const { t } = useTrans();

const canActivate = computed(() =>
    ['needs_review', 'archived'].includes(props.upload.status),
);
const canDelete = computed(
    () => !['active', 'processing'].includes(props.upload.status),
);

function label(action: string): string {
    return `${t(action)}: ${props.upload.original_filename}, ${props.date}`;
}
</script>

<template>
    <div class="flex items-center justify-end gap-1">
        <ActivateUploadDialog
            v-if="canActivate"
            :upload="upload"
            :sheets-to-review="upload.sheets_to_review ?? 0"
        >
            <Button
                variant="outline"
                size="sm"
                :aria-label="label('price_uploads.activate')"
                >{{ t('price_uploads.activate') }}</Button
            >
        </ActivateUploadDialog>

        <RenameUploadDialog :upload="upload">
            <Button
                variant="ghost"
                size="icon-sm"
                class="text-muted-foreground"
                :title="t('price_uploads.rename')"
                :aria-label="label('price_uploads.rename')"
            >
                <Pencil aria-hidden="true" />
            </Button>
        </RenameUploadDialog>

        <DeleteUploadDialog v-if="canDelete" :upload="upload" :date="date">
            <Button
                variant="ghost"
                size="icon-sm"
                class="text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                :title="t('price_uploads.delete')"
                :aria-label="label('price_uploads.delete')"
            >
                <Trash2 aria-hidden="true" />
            </Button>
        </DeleteUploadDialog>
        <!-- A disabled button shows no tooltip, so the reason is on its wrapper. -->
        <span
            v-else
            :title="
                upload.status === 'active'
                    ? t('price_uploads.delete_active_hint')
                    : undefined
            "
        >
            <Button
                variant="ghost"
                size="icon-sm"
                class="text-muted-foreground"
                disabled
                :aria-label="label('price_uploads.delete')"
            >
                <Trash2 aria-hidden="true" />
            </Button>
        </span>
    </div>
</template>
