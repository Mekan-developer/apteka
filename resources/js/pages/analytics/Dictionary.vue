<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import DrugLink from '@/components/analytics/DrugLink.vue';
import RowsPager from '@/components/analytics/RowsPager.vue';
import { useAnalyticsExport } from '@/composables/useAnalyticsExport';
import { useAnalyticsFilters } from '@/composables/useAnalyticsFilters';
import { useAnalyticsBreadcrumbs } from '@/composables/useAnalyticsBreadcrumbs';
import { useTrans } from '@/composables/useTrans';
import { formatDayMonth } from '@/lib/format';
import { dictionary as dictionaryRoute } from '@/routes/analytics';
import type {
    CatalogueDrug,
    DictionaryEntry,
    PaginatedRows,
    PricesOverview,
} from '@/types';

const props = defineProps<{
    overview: PricesOverview;
    filters: { q: string };
    rows: PaginatedRows<DictionaryEntry>;
}>();

const { t, locale } = useTrans();

useAnalyticsBreadcrumbs('analytics.tabs.dictionary', dictionaryRoute());

const { filters, applying, apply, applySoon } = useAnalyticsFilters(() => ({
    ...props.filters,
}));

const lastDay = computed(() =>
    formatDayMonth(props.overview.dates.at(-1)?.date ?? null, locale()),
);

/** «10 мг · таблетки · №20» */
const characteristics = (drug: CatalogueDrug): string =>
    [
        drug.dose_label,
        drug.dosage_form_label,
        drug.pack_count === null ? null : `№${drug.pack_count}`,
    ]
        .filter(Boolean)
        .join(' · ') || t('search.detail.not_specified');

const { exporting, download } = useAnalyticsExport<DictionaryEntry>(
    () => 'drug_dictionary.csv',
    (rows) => [
        [
            t('analytics.csv.drug_id'),
            t('analytics.dictionary.col.standard_name'),
            t('search.col.original'),
            t('analytics.dictionary.col.dose'),
            t('analytics.dictionary.col.form'),
            t('analytics.dictionary.col.pack'),
        ],
        ...rows.flatMap((row) =>
            row.spellings.map((spelling) => [
                row.drug.id,
                row.drug.name,
                spelling,
                row.drug.dose_label,
                row.drug.dosage_form_label,
                row.drug.pack_count,
            ]),
        ),
    ],
);
</script>

<template>
    <Head :title="t('analytics.tabs.dictionary')" />

    <section class="analytics-panel" aria-labelledby="dictionary-title">
        <h1 id="dictionary-title" class="mb-1 text-lg font-bold">
            {{ t('analytics.dictionary.title') }}
        </h1>
        <p class="mb-3 text-muted-foreground">
            {{ t('analytics.dictionary.description') }}
        </p>

        <form
            class="mb-3.5 flex flex-wrap items-center gap-2.5"
            @submit.prevent="apply"
        >
            <input
                v-model="filters.q"
                type="search"
                class="analytics-field w-80"
                :placeholder="t('analytics.drug_placeholder')"
                :aria-label="t('analytics.drug_placeholder')"
                @input="applySoon"
            />
            <button
                type="button"
                class="analytics-button"
                :disabled="exporting || rows.meta.total === 0"
                @click="download"
            >
                {{ t('analytics.dictionary.export') }}
            </button>
        </form>

        <div
            id="dictionary-rows"
            class="max-h-[70vh] scroll-mt-4 overflow-auto"
            :aria-busy="applying"
        >
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('analytics.dictionary.col.drug') }}</th>
                        <th>
                            {{ t('analytics.dictionary.col.characteristics') }}
                        </th>
                        <th>{{ t('analytics.dictionary.col.spellings') }}</th>
                        <th class="num">
                            {{ t('analytics.dictionary.col.positions') }}
                        </th>
                        <th class="num">
                            {{
                                t('analytics.dictionary.col.sources_on', {
                                    date: lastDay,
                                })
                            }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in rows.data" :key="row.drug.id">
                        <td><DrugLink :drug="row.drug" /></td>
                        <td class="whitespace-nowrap">
                            {{ characteristics(row.drug) }}
                        </td>
                        <td class="min-w-72">
                            <details>
                                <summary class="cursor-pointer">
                                    {{
                                        t(
                                            'analytics.dictionary.spellings_count',
                                            {
                                                count: row.spellings.length,
                                            },
                                        )
                                    }}
                                </summary>
                                <ul class="mt-1.5 list-disc space-y-0.5 pl-5">
                                    <li
                                        v-for="spelling in row.spellings"
                                        :key="spelling"
                                    >
                                        {{ spelling }}
                                    </li>
                                </ul>
                            </details>
                        </td>
                        <td class="num">{{ row.positions.length }}</td>
                        <td class="num">{{ row.sources_now }}</td>
                    </tr>
                    <tr v-if="rows.data.length === 0">
                        <td colspan="5" class="text-muted-foreground">
                            {{ t('analytics.nothing') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <RowsPager :rows="rows" anchor="dictionary-rows" />
    </section>
</template>
