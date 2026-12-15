<script setup lang="ts">
import { Skeleton } from '@/components/ui/skeleton';
import { useTrans } from '@/composables/useTrans';

const { t } = useTrans();
</script>

<template>
    <div class="space-y-3" role="status" :aria-label="t('search.loading')">
        <Skeleton class="h-4 w-72 max-w-full" />
        <div class="overflow-hidden rounded-md border">
            <Skeleton class="h-9 w-full rounded-none" />
            <div
                v-for="row in 6"
                :key="row"
                class="flex items-center gap-6 border-t px-2.5 py-3"
            >
                <div class="flex-1 space-y-1.5">
                    <Skeleton class="h-4 w-2/3 max-w-sm" />
                    <Skeleton class="h-3 w-1/3 max-w-48" />
                </div>
                <Skeleton
                    v-for="cell in 4"
                    :key="cell"
                    class="hidden h-4 w-14 sm:block"
                />
            </div>
        </div>
        <span class="sr-only">{{ t('search.loading') }}</span>
    </div>
</template>
