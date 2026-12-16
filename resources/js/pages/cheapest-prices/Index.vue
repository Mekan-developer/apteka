<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    FileSpreadsheet,
    Store,
    TriangleAlert,
} from '@lucide/vue';
import { computed, ref, watch, watchEffect } from 'vue';
import VariantFilters from '@/components/cheapest/VariantFilters.vue';
import ResultsSkeleton from '@/components/cheapest/ResultsSkeleton.vue';
import ResultsSummary from '@/components/cheapest/ResultsSummary.vue';
import VariantOffers from '@/components/cheapest/VariantOffers.vue';
import Heading from '@/components/Heading.vue';
import EmptyState from '@/components/search/EmptyState.vue';
import SearchCombobox from '@/components/search/SearchCombobox.vue';
import { Button } from '@/components/ui/button';
import { useCheapestPricesExport } from '@/composables/useCheapestPricesExport';
import { useDrugSearch } from '@/composables/useDrugSearch';
import { useTrans } from '@/composables/useTrans';
import { formatDate } from '@/lib/format';
import { cheapestPrices } from '@/routes';
import type { CheapestPrices, CheapestVariant, VariantFilter } from '@/types';

const props = defineProps<{
    query: string;
    minQueryLength: number;
    pricesDate: string | null;
    pricesStale: boolean;
    pharmaciesCount: number;
    popularQueries: string[];
    result: CheapestPrices;
    suggestions: string[];
}>();

/** More variants than this get filter chips. */
const FILTERS_FROM = 5;

/** The first variants are open, the rest collapsed. */
const OPEN_VARIANTS = 3;

const page = usePage();
const { t, tc, locale } = useTrans();
const exportToExcel = useCheapestPricesExport();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [{ title: t('cheapest.title'), href: cheapestPrices() }],
    });
});

const {
    text,
    suggestions: typedSuggestions,
    loadingSuggestions,
    searching,
    failed,
    tooShort,
    search,
    retry,
    clearSuggestions,
} = useDrugSearch(
    () => props.query,
    () => props.minQueryLength,
    (q) => cheapestPrices({ query: { q } }),
);

const emptyFilter = (): VariantFilter => ({
    form: null,
    dose: null,
    pack: null,
});
const filter = ref<VariantFilter>(emptyFilter());
const openVariants = ref<Record<string, boolean>>({});

watch(
    () => props.query,
    () => {
        filter.value = emptyFilter();
        openVariants.value = {};
    },
);

const visibleVariants = computed<CheapestVariant[]>(() =>
    props.result.variants.filter(
        (variant) =>
            (filter.value.form === null ||
                variant.dosage_form === filter.value.form) &&
            (filter.value.dose === null ||
                variant.dose === filter.value.dose) &&
            (filter.value.pack === null ||
                variant.pack_count === filter.value.pack),
    ),
);

function isOpen(variant: CheapestVariant, index: number): boolean {
    return openVariants.value[variant.key] ?? index < OPEN_VARIANTS;
}

const state = computed(() => {
    if (searching.value) {
        return 'loading';
    }

    if (failed.value) {
        return 'error';
    }

    if (props.pricesDate === null) {
        return 'no-prices';
    }

    if (props.query === '') {
        return 'welcome';
    }

    return props.result.variants.length === 0 ? 'not-found' : 'results';
});
</script>

<template>
    <Head :title="query || t('cheapest.title')" />

    <div class="flex w-full max-w-6xl flex-1 flex-col gap-5 p-4">
        <Heading
            :title="t('cheapest.title')"
            :description="t('cheapest.description')"
        />

        <SearchCombobox
            v-model="text"
            :suggestions="typedSuggestions"
            :loading="loadingSuggestions"
            :searching="searching"
            :too-short="tooShort"
            :min-length="minQueryLength"
            :error="page.props.errors.q"
            @search="search"
            @close="clearSuggestions"
        />

        <div
            v-if="pricesDate"
            class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground"
        >
            <span class="inline-flex items-center gap-1.5">
                <CalendarDays class="size-4" aria-hidden="true" />
                {{
                    t('cheapest.prices_date', {
                        date: formatDate(pricesDate, locale()),
                    })
                }}
            </span>
            <span
                v-if="pharmaciesCount"
                class="inline-flex items-center gap-1.5"
            >
                <Store class="size-4" aria-hidden="true" />
                {{ tc('cheapest.pharmacies_total', pharmaciesCount) }}
            </span>
        </div>

        <div
            v-if="pricesStale"
            role="status"
            class="flex gap-3 rounded-2xl border border-warning/40 bg-warning/10 p-4 text-sm"
        >
            <TriangleAlert
                class="mt-0.5 size-5 shrink-0 text-warning"
                aria-hidden="true"
            />
            <p>{{ t('search.stale') }}</p>
        </div>

        <ResultsSkeleton v-if="state === 'loading'" />

        <EmptyState
            v-else-if="state === 'error'"
            variant="error"
            @retry="retry"
        />

        <EmptyState v-else-if="state === 'no-prices'" variant="no-prices" />

        <EmptyState
            v-else-if="state === 'welcome'"
            variant="welcome"
            :names="popularQueries"
            @search="search"
        />

        <EmptyState
            v-else-if="state === 'not-found'"
            variant="not-found"
            :query="query"
            :names="suggestions"
            @search="search"
        />

        <div v-else class="space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <ResultsSummary
                    v-if="result.summary"
                    :query="query"
                    :summary="result.summary"
                    :corrected-to="result.corrected_to"
                    :shown-count="visibleVariants.length"
                />
                <Button
                    variant="outline"
                    class="max-sm:h-11 max-sm:w-full"
                    data-test="export-button"
                    :disabled="visibleVariants.length === 0"
                    @click="exportToExcel(query, visibleVariants, pricesDate)"
                >
                    <FileSpreadsheet aria-hidden="true" />
                    {{ t('cheapest.export.button') }}
                </Button>
            </div>

            <VariantFilters
                v-if="result.variants.length > FILTERS_FROM"
                v-model="filter"
                :variants="result.variants"
            />

            <VariantOffers
                v-for="(variant, index) in visibleVariants"
                :key="variant.key"
                :variant="variant"
                :open="isOpen(variant, index)"
                @update:open="openVariants[variant.key] = $event"
            />
        </div>
    </div>
</template>
