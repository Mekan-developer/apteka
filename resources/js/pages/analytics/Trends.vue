<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import DrugLink from '@/components/analytics/DrugLink.vue';
import RowsPager from '@/components/analytics/RowsPager.vue';
import KpiCards from '@/components/search/KpiCards.vue';
import { useAnalyticsExport } from '@/composables/useAnalyticsExport';
import { useAnalyticsFilters } from '@/composables/useAnalyticsFilters';
import { useAnalyticsBreadcrumbs } from '@/composables/useAnalyticsBreadcrumbs';
import { useTrans } from '@/composables/useTrans';
import {
    formatDayMonth,
    formatNumber,
    formatPercent,
    formatShortDate,
    formatSigned,
} from '@/lib/format';
import { trends as trendsRoute } from '@/routes/analytics';
import type {
    PaginatedRows,
    PricesOverview,
    TrendDirection,
    TrendFilters,
    TrendRow,
} from '@/types';

const props = defineProps<{
    overview: PricesOverview;
    filters: TrendFilters;
    summary: { rows: number; grew: number; shrank: number; sources: number };
    rows: PaginatedRows<TrendRow>;
}>();

const { t, locale } = useTrans();

useAnalyticsBreadcrumbs('analytics.tabs.trends', trendsRoute());

const { filters, applying, apply } = useAnalyticsFilters(() => ({
    ...props.filters,
}));

const directions: TrendDirection[] = ['all', 'down', 'up', 'gone', 'new'];

const days = computed(() =>
    props.overview.dates.map((date) => formatDayMonth(date.date, locale())),
);

const kpis = computed(() => [
    {
        label: t('analytics.trends.kpi.rows'),
        value: formatNumber(props.summary.rows, locale()),
    },
    {
        label: t('analytics.trends.kpi.grew'),
        value: formatNumber(props.summary.grew, locale()),
    },
    {
        label: t('analytics.trends.kpi.shrank'),
        value: formatNumber(props.summary.shrank, locale()),
    },
    {
        label: t('analytics.trends.kpi.sources'),
        value: formatNumber(props.summary.sources, locale()),
    },
]);

const headers = computed(() => [
    ...days.value.map((day) =>
        t('analytics.trends.col.sources_on', { date: day }),
    ),
    ...days.value.slice(1).map((day, index) =>
        t('analytics.trends.col.change', {
            from: days.value[index],
            to: day,
        }),
    ),
    t('analytics.trends.col.net'),
    t('analytics.trends.col.net_percent'),
    ...days.value.map((day) =>
        t('analytics.trends.col.price_on', { date: day }),
    ),
]);

const { exporting, download } = useAnalyticsExport<TrendRow>(
    () => 'trends.csv',
    (rows) => [
        [
            t('analytics.csv.drug_id'),
            t('analytics.csv.drug'),
            ...props.overview.dates.map((date) =>
                t('analytics.csv.sources_on', {
                    date: formatShortDate(date.date, locale()),
                }),
            ),
            ...headers.value.slice(props.overview.dates.length),
        ],
        ...rows.map((row) => [
            row.drug.id,
            row.drug.name,
            ...row.sources,
            ...row.changes,
            row.net_change,
            row.net_change_percent,
            ...row.lowest_prices,
        ]),
    ],
);
</script>

<template>
    <Head :title="t('analytics.tabs.trends')" />

    <section class="analytics-panel" aria-labelledby="trends-title">
        <h1 id="trends-title" class="mb-1 text-lg font-bold">
            {{ t('analytics.trends.title') }} · {{ days.join(' → ') }}
        </h1>
        <p class="mb-3 text-muted-foreground">
            {{ t('analytics.trends.description') }}
        </p>

        <form
            class="mb-3.5 flex flex-wrap items-center gap-2.5"
            @submit.prevent="apply"
        >
            <input
                v-model="filters.q"
                type="search"
                class="analytics-field w-72"
                :placeholder="t('analytics.drug_placeholder')"
                :aria-label="t('analytics.drug_placeholder')"
            />
            <select
                v-model="filters.direction"
                class="analytics-field"
                :aria-label="t('analytics.trends.direction')"
                @change="apply"
            >
                <option
                    v-for="direction in directions"
                    :key="direction"
                    :value="direction"
                >
                    {{ t(`analytics.trends.directions.${direction}`) }}
                </option>
            </select>
            <label class="inline-flex items-center gap-2">
                {{ t('analytics.min_sources') }}
                <input
                    v-model.number="filters.min_sources"
                    type="number"
                    min="1"
                    class="analytics-field w-20"
                    @change="apply"
                />
            </label>
            <label class="analytics-check">
                <input
                    v-model="filters.common"
                    type="checkbox"
                    class="size-4 accent-primary"
                    @change="apply"
                />
                {{ t('analytics.common_sources', { count: days.length }) }}
            </label>
            <button
                type="submit"
                class="analytics-button analytics-button-primary"
                :disabled="applying"
            >
                {{ t('analytics.calculate') }}
            </button>
            <button
                type="button"
                class="analytics-button"
                :disabled="exporting || rows.meta.total === 0"
                @click="download"
            >
                {{ t('analytics.export_csv') }}
            </button>
        </form>

        <KpiCards :items="kpis" />

        <div
            id="trend-rows"
            class="mt-3.5 max-h-[70vh] scroll-mt-4 overflow-auto"
            :aria-busy="applying"
        >
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('search.col.drug') }}</th>
                        <th v-for="header in headers" :key="header" class="num">
                            {{ header }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in rows.data" :key="row.drug.id">
                        <td><DrugLink :drug="row.drug" /></td>
                        <td
                            v-for="(count, index) in row.sources"
                            :key="`s${index}`"
                            class="num"
                        >
                            {{ count }}
                        </td>
                        <td
                            v-for="(change, index) in row.changes"
                            :key="`c${index}`"
                            class="num"
                            :class="{
                                'text-positive': change > 0,
                                'text-negative': change < 0,
                            }"
                        >
                            {{ formatSigned(change, locale()) }}
                        </td>
                        <td class="num font-semibold">
                            {{ formatSigned(row.net_change, locale()) }}
                        </td>
                        <td class="num">
                            {{
                                formatPercent(row.net_change_percent, locale())
                            }}
                        </td>
                        <td
                            v-for="(price, index) in row.lowest_prices"
                            :key="`p${index}`"
                            class="num"
                        >
                            {{ formatNumber(price, locale()) }}
                        </td>
                    </tr>
                    <tr v-if="rows.data.length === 0">
                        <td
                            :colspan="headers.length + 1"
                            class="text-muted-foreground"
                        >
                            {{ t('analytics.nothing') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <RowsPager :rows="rows" anchor="trend-rows" />
    </section>
</template>
