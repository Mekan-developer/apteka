<script setup lang="ts">
import { Star } from '@lucide/vue';
import { useKeyPharmacies } from '@/composables/useKeyPharmacies';
import { useTrans } from '@/composables/useTrans';

/** A pharmacy's name; a key pharmacy gets a star and bold type. */
defineProps<{
    name: string;
}>();

const { t } = useTrans();
const { isKey } = useKeyPharmacies();
</script>

<template>
    <span v-if="isKey(name)" class="font-bold" :title="t('pharmacies.key')"
        ><Star
            class="mr-1 inline size-3.5 -translate-y-px fill-amber-400 text-amber-600 dark:text-amber-400"
            aria-hidden="true"
        /><span class="sr-only">{{ t('pharmacies.key') }}: </span
        >{{ name }}</span
    >
    <span v-else>{{ name }}</span>
</template>
