<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import DrugLink from '@/components/analytics/DrugLink.vue';
import PharmacyName from '@/components/PharmacyName.vue';
import RowsPager from '@/components/analytics/RowsPager.vue';
import { useAnalyticsExport } from '@/composables/useAnalyticsExport';
import { useAnalyticsFilters } from '@/composables/useAnalyticsFilters';
import { useKeyPharmacies } from '@/composables/useKeyPharmacies';
import { useAnalyticsBreadcrumbs } from '@/composables/useAnalyticsBreadcrumbs';
import { useTrans } from '@/composables/useTrans';
import {
    formatDayMonth,
    formatNumber,
    formatPercent,
    formatShortDate,
    formatSigned,
} from '@/lib/format';
import { market as marketRoute } from '@/routes/analytics';
import type {
    MarketFilters,
    MarketMode,
    MarketRow,
    PaginatedRows,
    PricesOverview,
} from '@/types';

const props = defineProps<{
    overview: PricesOverview;
    filters: MarketFilters;
    counts: Partial<Record<MarketMode, number>>;
    ownPharmacy: string | null;
    rows: PaginatedRows<MarketRow>;
}>();

const { t, locale } = useTrans();

useAnalyticsBreadcrumbs('analytics.tabs.market', marketRoute());
const { keyFirst } = useKeyPharmacies();

const { filters, applying, apply } = useAnalyticsFilters(() => ({
    ...props.filters,
}));

const modes: MarketMode[] = [
    'gone',
    'reduced',
    'shortage',
    'priceup',
    'pricedown',
    'new',
    'expanded',
    'returned',
    'import',
    'all',
];

const dates = computed(() => props.overview.dates);

const dayOf = (uploadId: number | null): string =>
    formatDayMonth(
        dates.value.find((date) => date.upload_id === uploadId)?.date ?? null,
        locale(),
    );

const datesChain = computed(() =>
    dates.value.map((date) => formatDayMonth(date.date, locale())).join(' → '),
);

/** Every pair of dates, the latest periods first, as in the design. */
const periods = computed(() => {
    const options: { value: string; label: string }[] = [];

    for (let to = dates.value.length - 1; to > 0; to--) {
        for (let from = to - 1; from >= 0; from--) {
            options.push({
                value: `${dates.value[from].upload_id},${dates.value[to].upload_id}`,
                label: `${formatDayMonth(dates.value[from].date, locale())} → ${formatDayMonth(dates.value[to].date, locale())}`,
            });
        }
    }

    return options;
});

const period = computed({
    get: () => `${filters.from},${filters.to}`,
    set: (value: string) => {
        const [from, to] = value.split(',').map(Number);
        filters.from = from;
        filters.to = to;
        apply();
    },
});

function chooseMode(mode: MarketMode): void {
    filters.mode = mode;
    apply();
}

const priceList = (prices: (number | null)[]): string =>
    prices.map((price) => formatNumber(price, locale())).join(' → ');

/** What follows the pharmacy's name: «: 12,50». */
const lostPrice = (lost: MarketRow['lost'][number]): string =>
    `: ${lost.price === null ? t('analytics.market.price_unknown') : formatNumber(lost.price, locale())}` +
    (lost.has_upload ? '' : ` (${t('analytics.market.no_upload')})`);

const currentPrice = (current: MarketRow['current'][number]): string =>
    `: ${current.price === null ? t('analytics.market.without_price') : formatNumber(current.price, locale())}`;

const lostList = (row: MarketRow): string =>
    row.lost.map((lost) => lost.pharmacy + lostPrice(lost)).join('; ');

const currentList = (row: MarketRow): string =>
    row.current
        .map((current) => current.pharmacy + currentPrice(current))
        .join('; ');

const { exporting, download } = useAnalyticsExport<MarketRow>(
    () => `market_${filters.mode}.csv`,
    (rows) => [
        [
            t('analytics.csv.drug_id'),
            t('analytics.csv.drug'),
            t('analytics.csv.period_from'),
            t('analytics.csv.period_to'),
            ...dates.value.map((date) =>
                t('analytics.csv.sources_on', {
                    date: formatShortDate(date.date, locale()),
                }),
            ),
            t('analytics.market.col.sources_change'),
            t('analytics.market.col.sources_change_percent'),
            ...dates.value.map((date) =>
                t('analytics.csv.price_on', {
                    date: formatShortDate(date.date, locale()),
                }),
            ),
            t('analytics.market.col.price_change'),
            t('analytics.market.col.price_change_percent'),
            t('analytics.market.col.current'),
            t('analytics.market.col.lost'),
            ...(props.ownPharmacy === null
                ? []
                : dates.value.map((date) =>
                      t('analytics.csv.own_on', {
                          name: props.ownPharmacy ?? '',
                          date: formatShortDate(date.date, locale()),
                      }),
                  )),
        ],
        ...rows.map((row) => [
            row.drug.id,
            row.drug.name,
            dayOf(filters.from),
            dayOf(filters.to),
            ...row.sources,
            row.sources_change,
            row.sources_change_percent,
            ...row.prices,
            row.price_change,
            row.price_change_percent,
            currentList(row),
            lostList(row),
            ...(props.ownPharmacy === null ? [] : row.own_prices),
        ]),
    ],
);
</script>

<template>
    <Head :title="t('analytics.tabs.market')" />

    <section class="analytics-panel" aria-labelledby="market-title">
        <h1 id="market-title" class="mb-1 text-lg font-bold">
            {{ t('analytics.market.title') }}
        </h1>
        <p class="text-muted-foreground">
            {{
                ownPharmacy
                    ? t('analytics.market.subtitle_own', { name: ownPharmacy })
                    : t('analytics.market.subtitle')
            }}
        </p>

        <div
            class="my-3.5 flex flex-wrap gap-2"
            role="group"
            :aria-label="t('analytics.market.signal')"
        >
            <button
                v-for="mode in modes"
                :key="mode"
                type="button"
                class="analytics-button"
                :class="mode === filters.mode ? 'analytics-button-primary' : ''"
                :aria-pressed="mode === filters.mode"
                @click="chooseMode(mode)"
            >
                {{ t(`analytics.market.modes.${mode}`) }}
                <span
                    class="rounded-[10px] bg-muted px-1.5 py-0.5 text-xs text-foreground tabular-nums"
                    >{{ formatNumber(counts[mode] ?? 0, locale()) }}</span
                >
            </button>
        </div>

        <form class="space-y-2" @submit.prevent="apply">
            <div class="flex flex-wrap items-center gap-2.5">
                <input
                    v-model="filters.q"
                    type="search"
                    class="analytics-field w-72"
                    :placeholder="t('analytics.drug_placeholder')"
                    :aria-label="t('analytics.drug_placeholder')"
                />
                <label class="inline-flex items-center gap-2">
                    {{ t('analytics.market.period') }}
                    <select v-model="period" class="analytics-field">
                        <option
                            v-for="option in periods"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                </label>
                <label class="inline-flex items-center gap-2">
                    {{ t('analytics.market.metric') }}
                    <select
                        v-model="filters.metric"
                        class="analytics-field"
                        @change="apply"
                    >
                        <option
                            v-for="metric in ['min', 'med', 'avg', 'max']"
                            :key="metric"
                            :value="metric"
                        >
                            {{ t(`analytics.market.metrics.${metric}`) }}
                        </option>
                    </select>
                </label>
                <label class="inline-flex items-center gap-2">
                    {{ t('analytics.market.sort') }}
                    <select
                        v-model="filters.sort"
                        class="analytics-field"
                        @change="apply"
                    >
                        <option
                            v-for="sort in [
                                'auto',
                                'pct',
                                'abs',
                                'sources',
                                'share',
                                'name',
                            ]"
                            :key="sort"
                            :value="sort"
                        >
                            {{ t(`analytics.market.sorts.${sort}`) }}
                        </option>
                    </select>
                </label>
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
            </div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <label class="analytics-check">
                    <input
                        v-model="filters.common"
                        type="checkbox"
                        class="size-4 accent-primary"
                        @change="apply"
                    />
                    {{
                        t('analytics.common_sources', {
                            count: dates.length,
                        })
                    }}
                </label>
                <label class="analytics-check">
                    <input
                        v-model="filters.paired"
                        type="checkbox"
                        class="size-4 accent-primary"
                        @change="apply"
                    />
                    {{ t('analytics.market.paired') }}
                </label>
                <label
                    v-if="ownPharmacy"
                    class="inline-flex items-center gap-2"
                >
                    {{ t('analytics.market.own') }}
                    <select
                        v-model="filters.own"
                        class="analytics-field"
                        @change="apply"
                    >
                        <option value="all">
                            {{ t('analytics.market.own_all') }}
                        </option>
                        <option value="yes">
                            {{
                                t('analytics.market.own_yes', {
                                    date: dayOf(
                                        dates.at(-1)?.upload_id ?? null,
                                    ),
                                })
                            }}
                        </option>
                        <option value="no">
                            {{
                                t('analytics.market.own_no', {
                                    date: dayOf(
                                        dates.at(-1)?.upload_id ?? null,
                                    ),
                                })
                            }}
                        </option>
                    </select>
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
            </div>
        </form>

        <p class="analytics-note mt-3.5">
            {{
                t('analytics.market.note', {
                    from: dayOf(filters.from),
                    to: dayOf(filters.to),
                    metric: t(
                        `analytics.market.metrics.${filters.metric}`,
                    ).toLowerCase(),
                })
            }}
            {{
                filters.common
                    ? t('analytics.market.note_common')
                    : t('analytics.market.note_all')
            }}
            {{ filters.paired ? t('analytics.market.note_paired') : '' }}
            {{ t('analytics.market.note_caveat') }}
        </p>

        <div
            id="market-rows"
            class="mt-3.5 max-h-[70vh] scroll-mt-4 overflow-auto"
            :aria-busy="applying"
        >
            <table class="data-table min-w-[1460px]">
                <thead>
                    <tr>
                        <th>{{ t('search.col.drug') }}</th>
                        <th class="num">
                            {{
                                t('analytics.market.col.sources', {
                                    dates: datesChain,
                                })
                            }}
                        </th>
                        <th class="num">
                            {{ t('analytics.market.col.sources_change') }}
                        </th>
                        <th class="num">
                            {{
                                t('analytics.market.col.sources_change_percent')
                            }}
                        </th>
                        <th class="num">
                            {{
                                t('analytics.market.col.prices', {
                                    dates: datesChain,
                                })
                            }}
                        </th>
                        <th class="num">
                            {{ t('analytics.market.col.price_change') }}
                        </th>
                        <th class="num">
                            {{ t('analytics.market.col.price_change_percent') }}
                        </th>
                        <th>{{ t('analytics.market.col.lost') }}</th>
                        <th>{{ t('analytics.market.col.current') }}</th>
                        <th v-if="ownPharmacy" class="num">
                            {{
                                t('analytics.market.col.own', {
                                    name: ownPharmacy,
                                })
                            }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in rows.data" :key="row.drug.id">
                        <td><DrugLink :drug="row.drug" /></td>
                        <td class="num">{{ row.sources.join(' → ') }}</td>
                        <td class="num">
                            {{ formatSigned(row.sources_change, locale()) }}
                        </td>
                        <td class="num">
                            {{
                                formatPercent(
                                    row.sources_change_percent,
                                    locale(),
                                )
                            }}
                        </td>
                        <td class="num">{{ priceList(row.prices) }}</td>
                        <td
                            class="num"
                            :class="{
                                'text-negative': (row.price_change ?? 0) > 0,
                                'text-positive': (row.price_change ?? 0) < 0,
                            }"
                        >
                            {{ formatSigned(row.price_change, locale()) }}
                        </td>
                        <td
                            class="num"
                            :class="{
                                'text-negative': (row.price_change ?? 0) > 0,
                                'text-positive': (row.price_change ?? 0) < 0,
                            }"
                        >
                            {{
                                formatPercent(
                                    row.price_change_percent,
                                    locale(),
                                )
                            }}
                        </td>
                        <td
                            class="max-w-[340px] min-w-[220px] [overflow-wrap:anywhere]"
                        >
                            <template
                                v-for="(source, index) in keyFirst(
                                    row.lost,
                                    (item) => item.pharmacy,
                                )"
                                :key="source.pharmacy"
                                ><template v-if="index">; </template
                                ><PharmacyName :name="source.pharmacy" />{{
                                    lostPrice(source)
                                }}</template
                            >
                            <template v-if="!row.lost.length">—</template>
                        </td>
                        <td
                            class="max-w-[340px] min-w-[220px] [overflow-wrap:anywhere]"
                        >
                            <template
                                v-for="(source, index) in keyFirst(
                                    row.current,
                                    (item) => item.pharmacy,
                                )"
                                :key="source.pharmacy"
                                ><template v-if="index">; </template
                                ><PharmacyName :name="source.pharmacy" />{{
                                    currentPrice(source)
                                }}</template
                            >
                            <template v-if="!row.current.length">—</template>
                        </td>
                        <td v-if="ownPharmacy" class="num">
                            {{ priceList(row.own_prices) }}
                        </td>
                    </tr>
                    <tr v-if="rows.data.length === 0">
                        <td
                            :colspan="ownPharmacy ? 10 : 9"
                            class="text-muted-foreground"
                        >
                            {{ t('analytics.nothing') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <RowsPager :rows="rows" anchor="market-rows" />
    </section>
</template>
