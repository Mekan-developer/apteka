<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import DrugLink from '@/components/analytics/DrugLink.vue';
import RowsPager from '@/components/analytics/RowsPager.vue';
import KpiCards from '@/components/search/KpiCards.vue';
import { useAnalyticsExport } from '@/composables/useAnalyticsExport';
import { useAnalyticsFilters } from '@/composables/useAnalyticsFilters';
import { useKeyPharmacies } from '@/composables/useKeyPharmacies';
import { useAnalyticsBreadcrumbs } from '@/composables/useAnalyticsBreadcrumbs';
import { useTrans } from '@/composables/useTrans';
import { formatDayMonth, formatNumber, formatSigned } from '@/lib/format';
import { assortment as assortmentRoute } from '@/routes/analytics';
import type {
    AssortmentFilter,
    AssortmentReport,
    AssortmentRow,
    PaginatedRows,
    PricesOverview,
} from '@/types';

const props = defineProps<{
    overview: PricesOverview;
    suppliers: { id: number; name: string }[];
    ownPharmacy: string | null;
    filters: { pharmacy: number | null; q: string; change: AssortmentFilter };
    report: AssortmentReport | null;
    rows: PaginatedRows<AssortmentRow>;
}>();

const { t, locale } = useTrans();

useAnalyticsBreadcrumbs('analytics.tabs.assortment', assortmentRoute());
const { isKey } = useKeyPharmacies();

const supplierGroups = computed(() =>
    [
        {
            label: t('pharmacies.key_group'),
            star: '★ ',
            suppliers: props.suppliers.filter(({ name }) => isKey(name)),
        },
        {
            label: t('pharmacies.other_group'),
            star: '',
            suppliers: props.suppliers.filter(({ name }) => !isKey(name)),
        },
    ].filter((group) => group.suppliers.length > 0),
);

const { filters, applying, apply, applySoon } = useAnalyticsFilters(() => ({
    ...props.filters,
}));

const changes: AssortmentFilter[] = [
    'all',
    'changed',
    'new',
    'gone',
    'price',
    'same',
    'own',
];

const dayOf = (uploadId: number | null | undefined): string =>
    formatDayMonth(
        props.overview.dates.find((date) => date.upload_id === uploadId)
            ?.date ?? null,
        locale(),
    );

const before = computed(() => dayOf(props.report?.before_upload_id));
const now = computed(() => dayOf(props.report?.now_upload_id));
const own = computed(() => props.ownPharmacy ?? t('analytics.assortment.own'));

const kpis = computed(() => {
    const counts = props.report?.counts;
    const comparable = props.report?.comparable ?? false;
    const shown = (value: number | undefined): string =>
        comparable ? formatNumber(value ?? 0, locale()) : '—';

    return [
        {
            label: t('analytics.assortment.kpi.total'),
            value: formatNumber(counts?.total ?? 0, locale()),
        },
        { label: t('analytics.assortment.kpi.new'), value: shown(counts?.new) },
        {
            label: t('analytics.assortment.kpi.gone'),
            value: shown(counts?.gone),
        },
        {
            label: t('analytics.assortment.kpi.price'),
            value: shown(counts?.price),
        },
        {
            label: t('analytics.assortment.kpi.own', {
                name: own.value,
                date: now.value,
            }),
            value: formatNumber(counts?.own ?? 0, locale()),
        },
    ];
});

const { exporting, download } = useAnalyticsExport<AssortmentRow>(
    () => 'assortment.csv',
    (rows) => [
        [
            t('analytics.csv.drug_id'),
            t('analytics.csv.drug'),
            t('analytics.assortment.supplier'),
            t('analytics.assortment.col.change'),
            t('analytics.assortment.col.supplier_on', { date: before.value }),
            t('analytics.assortment.col.supplier_on', { date: now.value }),
            t('analytics.assortment.col.own_on', {
                name: own.value,
                date: before.value,
            }),
            t('analytics.assortment.col.own_on', {
                name: own.value,
                date: now.value,
            }),
            t('analytics.assortment.col.difference', { date: now.value }),
        ],
        ...rows.map((row) => [
            row.drug.id,
            row.drug.name,
            props.report?.pharmacy_name ?? '',
            t(`analytics.assortment.changes.${row.change}`),
            row.supplier_before,
            row.supplier_now,
            row.own_before,
            row.own_now,
            row.difference,
        ]),
    ],
);
</script>

<template>
    <Head :title="t('analytics.tabs.assortment')" />

    <section class="analytics-panel" aria-labelledby="assortment-title">
        <h1 id="assortment-title" class="mb-3 text-lg font-bold">
            {{ t('analytics.assortment.title', { name: own }) }}
            <template v-if="report"> · {{ before }} → {{ now }}</template>
        </h1>

        <form
            class="mb-3.5 flex flex-wrap items-center gap-2.5"
            @submit.prevent="apply"
        >
            <select
                v-model="filters.pharmacy"
                class="analytics-field max-w-80"
                :aria-label="t('analytics.assortment.supplier')"
                @change="apply"
            >
                <optgroup
                    v-for="group in supplierGroups"
                    :key="group.label"
                    :label="group.label"
                >
                    <option
                        v-for="supplier in group.suppliers"
                        :key="supplier.id"
                        :value="supplier.id"
                    >
                        {{ group.star }}{{ supplier.name }}
                    </option>
                </optgroup>
            </select>
            <input
                v-model="filters.q"
                type="search"
                class="analytics-field w-72"
                :placeholder="t('analytics.drug_placeholder')"
                :aria-label="t('analytics.drug_placeholder')"
                @input="applySoon"
            />
            <select
                v-model="filters.change"
                class="analytics-field"
                :aria-label="t('analytics.assortment.col.change')"
                @change="apply"
            >
                <option v-for="change in changes" :key="change" :value="change">
                    {{
                        t(`analytics.assortment.filters.${change}`, {
                            date: now,
                        })
                    }}
                </option>
            </select>
            <button
                type="button"
                class="analytics-button"
                :disabled="exporting || rows.meta.total === 0"
                @click="download"
            >
                {{ t('analytics.export_csv') }}
            </button>
        </form>

        <p v-if="report === null" class="text-muted-foreground">
            {{ t('analytics.assortment.no_suppliers') }}
        </p>

        <template v-else>
            <p v-if="!report.comparable" class="analytics-note mb-3">
                {{ t('analytics.assortment.single') }}
            </p>
            <p class="mb-3 text-muted-foreground">
                {{
                    t('analytics.assortment.note', {
                        supplier: report.pharmacy_name,
                        name: own,
                    })
                }}
            </p>

            <KpiCards :items="kpis" />

            <div
                id="assortment-rows"
                class="mt-3.5 max-h-[70vh] scroll-mt-4 overflow-auto"
                :aria-busy="applying"
            >
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ t('search.col.drug') }}</th>
                            <th>{{ t('analytics.assortment.col.change') }}</th>
                            <th class="num">
                                {{
                                    t('analytics.assortment.col.supplier_on', {
                                        date: before,
                                    })
                                }}
                            </th>
                            <th class="num">
                                {{
                                    t('analytics.assortment.col.supplier_on', {
                                        date: now,
                                    })
                                }}
                            </th>
                            <th class="num">
                                {{
                                    t('analytics.assortment.col.own_on', {
                                        name: own,
                                        date: before,
                                    })
                                }}
                            </th>
                            <th class="num">
                                {{
                                    t('analytics.assortment.col.own_on', {
                                        name: own,
                                        date: now,
                                    })
                                }}
                            </th>
                            <th class="num">
                                {{
                                    t('analytics.assortment.col.difference', {
                                        date: now,
                                    })
                                }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in rows.data" :key="row.drug.id">
                            <td><DrugLink :drug="row.drug" /></td>
                            <td>
                                {{
                                    t(
                                        `analytics.assortment.changes.${row.change}`,
                                    )
                                }}
                            </td>
                            <td class="num">
                                {{
                                    formatNumber(row.supplier_before, locale())
                                }}
                            </td>
                            <td class="num">
                                {{ formatNumber(row.supplier_now, locale()) }}
                            </td>
                            <td class="num">
                                {{ formatNumber(row.own_before, locale()) }}
                            </td>
                            <td class="num">
                                {{ formatNumber(row.own_now, locale()) }}
                            </td>
                            <td class="num">
                                {{ formatSigned(row.difference, locale()) }}
                            </td>
                        </tr>
                        <tr v-if="rows.data.length === 0">
                            <td colspan="7" class="text-muted-foreground">
                                {{ t('analytics.nothing') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <RowsPager :rows="rows" anchor="assortment-rows" />
        </template>
    </section>
</template>
