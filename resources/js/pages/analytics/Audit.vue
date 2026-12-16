<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import PharmacyName from '@/components/PharmacyName.vue';
import { useAnalyticsBreadcrumbs } from '@/composables/useAnalyticsBreadcrumbs';
import { useTrans } from '@/composables/useTrans';
import { formatNumber, formatShortDate } from '@/lib/format';
import { audit as auditRoute } from '@/routes/analytics';
import type { AuditSheet, PricesOverview } from '@/types';

const props = defineProps<{
    overview: PricesOverview;
    sheets: AuditSheet[];
    /** The file of every compared date, by its upload. */
    files: Record<number, string>;
    rows: Record<number, number>;
}>();

const { t, locale } = useTrans();

useAnalyticsBreadcrumbs('analytics.tabs.audit', auditRoute());

const dateOf = (uploadId: number): string =>
    formatShortDate(
        props.overview.dates.find((date) => date.upload_id === uploadId)
            ?.date ?? null,
        locale(),
    );

/** In the order of the dates, then by the name of the sheet. */
const sortedSheets = computed(() => {
    const order = props.overview.dates.map((date) => date.upload_id);

    return [...props.sheets].sort(
        (a, b) =>
            order.indexOf(a.upload_id) - order.indexOf(b.upload_id) ||
            a.sheet_name.localeCompare(b.sheet_name, locale(), {
                numeric: true,
            }),
    );
});
</script>

<template>
    <Head :title="t('analytics.tabs.audit')" />

    <section class="analytics-panel space-y-3" aria-labelledby="audit-title">
        <h1 id="audit-title" class="text-lg font-bold">
            {{ t('analytics.audit.title') }}
        </h1>
        <p>
            {{
                t('analytics.audit.summary', {
                    dates: overview.dates.length,
                    rows: formatNumber(overview.rows_total, locale()),
                })
            }}
        </p>

        <div class="overflow-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('search.col.date') }}</th>
                        <th class="num">{{ t('analytics.audit.col.rows') }}</th>
                        <th class="num">{{ t('search.col.pharmacies') }}</th>
                        <th>{{ t('analytics.audit.col.file') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="date in overview.dates" :key="date.upload_id">
                        <td>{{ formatShortDate(date.date, locale()) }}</td>
                        <td class="num">
                            {{
                                formatNumber(
                                    rows[date.upload_id] ?? null,
                                    locale(),
                                )
                            }}
                        </td>
                        <td class="num">{{ date.pharmacies_count }}</td>
                        <td>{{ files[date.upload_id] ?? '—' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <ul class="analytics-note list-disc space-y-1 pl-8">
            <li v-for="index in 6" :key="index">
                {{ t(`analytics.audit.method.${index}`) }}
            </li>
        </ul>

        <h2 class="mt-4 text-[15px] font-bold">
            {{ t('analytics.audit.sources_title') }}
        </h2>
        <p class="text-muted-foreground">
            {{ t('analytics.audit.sources_description') }}
        </p>

        <div class="max-h-[70vh] overflow-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('search.col.date') }}</th>
                        <th>{{ t('analytics.audit.col.sheet') }}</th>
                        <th>{{ t('analytics.audit.col.name_column') }}</th>
                        <th>{{ t('analytics.audit.col.price_column') }}</th>
                        <th>
                            {{
                                t('analytics.audit.col.discounted_price_column')
                            }}
                        </th>
                        <th class="num">
                            {{ t('analytics.audit.col.header_row') }}
                        </th>
                        <th class="num">
                            {{ t('analytics.audit.col.parsed') }}
                        </th>
                        <th>{{ t('analytics.audit.col.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="sheet in sortedSheets" :key="sheet.id">
                        <td class="whitespace-nowrap">
                            {{ dateOf(sheet.upload_id) }}
                        </td>
                        <td><PharmacyName :name="sheet.sheet_name" /></td>
                        <td>{{ sheet.name_column ?? '—' }}</td>
                        <td>{{ sheet.price_column ?? '—' }}</td>
                        <td>{{ sheet.discounted_price_column ?? '—' }}</td>
                        <td class="num">{{ sheet.header_row ?? '—' }}</td>
                        <td class="num">
                            {{ formatNumber(sheet.rows_parsed, locale()) }}
                        </td>
                        <td>
                            {{
                                t(
                                    `price_uploads.sheet_statuses.${sheet.status}`,
                                )
                            }}
                            <small
                                v-if="sheet.error"
                                class="block text-xs text-muted-foreground"
                                >{{ sheet.error }}</small
                            >
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
