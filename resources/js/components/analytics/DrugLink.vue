<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { search } from '@/routes/analytics';
import type { CatalogueDrug } from '@/types';

const props = defineProps<{
    drug: CatalogueDrug;
}>();

/** «5 мг · таблетки · №60»: what tells apart the positions of one name. */
const characteristics = computed(() =>
    [
        props.drug.dose_label,
        props.drug.dosage_form_label,
        props.drug.pack_count === null ? null : `№${props.drug.pack_count}`,
    ]
        .filter(Boolean)
        .join(' · '),
);
</script>

<template>
    <div class="min-w-56">
        <Link
            :href="search({ query: drug.search })"
            class="analytics-link font-medium"
            >{{ drug.name }}</Link
        >
        <small
            v-if="characteristics"
            class="block text-xs text-muted-foreground"
            >{{ characteristics }}</small
        >
    </div>
</template>
