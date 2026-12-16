<script setup lang="ts">
import { Head, useHttp } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import BulkPriceMatchController from '@/actions/App/Http/Controllers/Api/V1/BulkPriceMatchController';
import DrugLink from '@/components/analytics/DrugLink.vue';
import PharmacyName from '@/components/PharmacyName.vue';
import KpiCards from '@/components/search/KpiCards.vue';
import { useAnalyticsBreadcrumbs } from '@/composables/useAnalyticsBreadcrumbs';
import { useTrans } from '@/composables/useTrans';
import { downloadCsv } from '@/lib/csv';
import { columnName } from '@/lib/excel';
import { formatNumber, formatShortDate } from '@/lib/format';
import { notify } from '@/lib/notifier';
import { bulk as bulkRoute } from '@/routes/analytics';
import type { Spreadsheet, XlsxCell } from '@/lib/spreadsheet';
import {
    downloadBlob,
    readSpreadsheet,
    SpreadsheetError,
    xlsxBlob,
} from '@/lib/spreadsheet';
import type { BulkMatch, BulkStatus, PricesOverview } from '@/types';

const props = defineProps<{
    overview: PricesOverview;
    maxNamesPerRequest: number;
    ownPharmacy: string | null;
}>();

const { t, locale } = useTrans();

useAnalyticsBreadcrumbs('analytics.tabs.bulk', bulkRoute());

/** One request lists at most this many names; the server limits a list to it. */
const MAX_LINES = 20000;
const PER_PAGE = 50;

type Line = { sheet: string; row: number; name: string; choice: string | null };

const lastDate = computed(() =>
    formatShortDate(props.overview.dates.at(-1)?.date ?? null, locale()),
);

const sheets = ref<Spreadsheet[]>([]);
const sheetIndex = ref(0);
const column = ref<number | null>(null);
const hasHeader = ref(true);
const fileInfo = ref('');
const fileInput = ref<HTMLInputElement | null>(null);
const pasted = ref('');
const includeOwn = ref(false);

const lines = ref<Line[]>([]);
const results = ref<BulkMatch[]>([]);
const progress = ref<{ done: number; total: number } | null>(null);
const statusFilter = ref<'all' | BulkStatus>('all');
const query = ref('');
const page = ref(1);

const http = useHttp<
    { items: { name: string; choice: string | null }[]; include_own: boolean },
    { data: BulkMatch[]; message: string }
>({ items: [], include_own: false });

const sheet = computed(() => sheets.value[sheetIndex.value]);

/** A sample of what the column holds, for its label. */
function sample(index: number): string {
    return (
        sheet.value?.rows
            .slice(hasHeader.value ? 1 : 0, 30)
            .map((row) => row.cells[index])
            .find((cell) => cell && /\p{L}/u.test(cell)) ?? ''
    );
}

const columns = computed(() => {
    const rows = sheet.value?.rows ?? [];
    const header = rows[0]?.cells ?? [];
    const indexes = [
        ...new Set(
            rows.flatMap((row) =>
                Object.keys(row.cells).map((index) => Number(index)),
            ),
        ),
    ].sort((a, b) => a - b);

    return indexes.map((index) => ({
        index,
        label: `${columnName(index)} — ${String((hasHeader.value ? header[index] : '') || sample(index)).slice(0, 85)}`,
    }));
});

/** The column of names: by its heading, else the first one holding words. */
function guessColumn(): void {
    const header = sheet.value?.rows[0]?.cells ?? [];
    const byHeading = columns.value.find(({ index }) =>
        /наименован|название|препарат|товар|номенклатур|ady|derman|haryt|product|medicine|drug|name/i.test(
            header[index] ?? '',
        ),
    );

    column.value =
        byHeading?.index ??
        columns.value.find(({ index }) => sample(index))?.index ??
        null;
    fileInfo.value = sheet.value
        ? t('analytics.bulk.file_info', {
              sheet: sheet.value.name,
              count: sheet.value.rows.length,
          })
        : '';
}

watch([sheetIndex, hasHeader], guessColumn);

function reset(): void {
    lines.value = [];
    results.value = [];
    progress.value = null;
    page.value = 1;
}

async function chooseFile(event: Event): Promise<void> {
    const file = (event.target as HTMLInputElement).files?.[0];

    if (!file) {
        return;
    }

    reset();
    sheets.value = [];
    fileInfo.value = t('analytics.bulk.reading');

    try {
        sheets.value = await readSpreadsheet(file);
        sheetIndex.value = 0;
        pasted.value = '';
        guessColumn();
    } catch (error) {
        const code = error instanceof SpreadsheetError ? error.code : 'damaged';
        fileInfo.value = '';
        notify.error(t(`analytics.bulk.errors.${code}`));
    }
}

function clearList(): void {
    reset();
    sheets.value = [];
    pasted.value = '';
    fileInfo.value = '';
    column.value = null;

    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

function collectLines(): Line[] {
    const text = pasted.value.trim();

    if (text !== '') {
        return text
            .split(/\r?\n/)
            .map((name, index) => ({
                sheet: t('analytics.bulk.pasted'),
                row: index + 1,
                name: name.trim(),
                choice: null,
            }))
            .filter((line) => line.name !== '');
    }

    if (sheet.value === undefined || column.value === null) {
        return [];
    }

    const index = column.value;

    return sheet.value.rows
        .slice(hasHeader.value ? 1 : 0)
        .map((row) => ({
            sheet: sheet.value?.name ?? '',
            row: row.row,
            name: String(row.cells[index] ?? '').trim(),
            choice: null,
        }))
        .filter((line) => line.name !== '');
}

async function request(part: Line[]): Promise<BulkMatch[]> {
    http.items = part.map((line) => ({ name: line.name, choice: line.choice }));
    http.include_own = includeOwn.value;

    return (await http.post(BulkPriceMatchController.url())).data;
}

/** Price the list in parts, keeping the order of its lines. */
async function run(): Promise<void> {
    const collected =
        lines.value.length > 0 && progress.value === null
            ? lines.value
            : collectLines();

    if (collected.length === 0) {
        notify.warning(t('analytics.bulk.nothing_to_search'));

        return;
    }

    if (collected.length > MAX_LINES) {
        notify.error(t('analytics.bulk.too_many', { max: MAX_LINES }));

        return;
    }

    lines.value = collected;
    results.value = [];
    page.value = 1;
    progress.value = { done: 0, total: collected.length };

    try {
        for (
            let start = 0;
            start < collected.length;
            start += props.maxNamesPerRequest
        ) {
            const part = collected.slice(
                start,
                start + props.maxNamesPerRequest,
            );
            results.value.push(...(await request(part)));
            progress.value = {
                done: results.value.length,
                total: collected.length,
            };
        }

        notify.success(
            t('analytics.bulk.done', {
                found: counts.value.found,
                total: results.value.length,
            }),
        );
    } catch {
        notify.error(t('analytics.bulk.failed'));
    } finally {
        progress.value = null;
    }
}

/** A new search over the file or the pasted list. */
function start(): void {
    lines.value = [];
    void run();
}

/** The visitor picked one of the drugs that fit a line. */
async function choose(index: number, choice: string): Promise<void> {
    const line = lines.value[index];

    if (line === undefined) {
        return;
    }

    line.choice = choice === '' ? null : choice;

    try {
        const [match] = await request([line]);
        results.value[index] = match;
    } catch {
        notify.error(t('analytics.bulk.failed'));
    }
}

watch(includeOwn, () => {
    if (results.value.length > 0) {
        void run();
    }
});

const counts = computed(() => ({
    found: results.value.filter((match) => match.status === 'found').length,
    review: results.value.filter((match) => match.status === 'review').length,
    missing: results.value.filter((match) => match.status === 'missing').length,
}));

const kpis = computed(() => [
    {
        label: t('analytics.bulk.kpi.lines'),
        value: formatNumber(results.value.length, locale()),
    },
    {
        label: t('analytics.bulk.kpi.found'),
        value: formatNumber(counts.value.found, locale()),
    },
    {
        label: t('analytics.bulk.kpi.review'),
        value: formatNumber(counts.value.review, locale()),
    },
    {
        label: t('analytics.bulk.kpi.missing'),
        value: formatNumber(counts.value.missing, locale()),
    },
]);

const filtered = computed(() => {
    const text = query.value.trim().toLowerCase();

    return results.value
        .map((match, index) => ({ match, index, line: lines.value[index] }))
        .filter(
            ({ match }) =>
                (statusFilter.value === 'all' ||
                    match.status === statusFilter.value) &&
                (text === '' ||
                    `${match.name} ${match.drug?.name ?? ''}`
                        .toLowerCase()
                        .includes(text)),
        );
});

const pages = computed(() =>
    Math.max(1, Math.ceil(filtered.value.length / PER_PAGE)),
);

const shown = computed(() =>
    filtered.value.slice((page.value - 1) * PER_PAGE, page.value * PER_PAGE),
);

watch([statusFilter, query], () => {
    page.value = 1;
});

function exportRows(): XlsxCell[][] {
    return [
        [
            t('analytics.bulk.export.sheet'),
            t('analytics.bulk.export.row'),
            t('analytics.bulk.export.query'),
            t('analytics.csv.drug_id'),
            t('analytics.bulk.col.drug'),
            t('analytics.bulk.export.date'),
            t('analytics.bulk.col.price'),
            t('analytics.bulk.col.pharmacy'),
            t('analytics.bulk.export.offer'),
            t('search.col.manufacturer'),
            t('analytics.bulk.export.offer_row'),
            t('analytics.bulk.col.own', {
                name: props.ownPharmacy ?? t('analytics.assortment.own'),
            }),
            t('analytics.bulk.col.sources'),
            t('analytics.bulk.col.status'),
            t('analytics.bulk.export.other_candidates'),
        ],
        ...results.value.map((match, index) => [
            lines.value[index]?.sheet ?? '',
            lines.value[index]?.row ?? null,
            match.name,
            match.drug?.id ?? null,
            match.drug?.name ?? null,
            lastDate.value,
            match.best === null ? null : Number(match.best.price),
            match.best?.pharmacy ?? null,
            match.best?.raw_name ?? null,
            match.best?.manufacturer ?? null,
            match.best?.source_row ?? null,
            match.own_price,
            match.sources_with_price,
            t(`analytics.bulk.reasons.${match.reason}`),
            Math.max(0, match.candidates.length - (match.drug ? 1 : 0)),
        ]),
    ];
}

const exportName = computed(
    () => `minimum_prices_${props.overview.dates.at(-1)?.date ?? ''}`,
);

function downloadXlsx(): void {
    downloadBlob(
        `${exportName.value}.xlsx`,
        xlsxBlob(
            t('analytics.bulk.export.sheet_name'),
            exportRows(),
            [18, 10, 50, 14, 50, 14, 16, 28, 55, 35, 12, 20, 16, 30, 16],
        ),
    );
}

function downloadCsvFile(): void {
    downloadCsv(`${exportName.value}.csv`, exportRows());
}
</script>

<template>
    <Head :title="t('analytics.tabs.bulk')" />

    <section class="analytics-panel" aria-labelledby="bulk-title">
        <h1 id="bulk-title" class="mb-2 text-lg font-bold">
            {{ t('analytics.bulk.title') }}
        </h1>
        <p class="analytics-note mb-3">
            {{ t('analytics.bulk.note', { date: lastDate }) }}
        </p>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-2.5">
            <label class="inline-flex flex-wrap items-center gap-2">
                {{ t('analytics.bulk.file') }}
                <input
                    ref="fileInput"
                    type="file"
                    accept=".xlsx,.csv,.tsv,.txt"
                    class="max-w-72 text-sm file:mr-2 file:rounded-[7px] file:border file:border-input file:bg-card file:px-3 file:py-1.5"
                    @change="chooseFile"
                />
            </label>
            <label class="inline-flex items-center gap-2">
                {{ t('analytics.bulk.sheet') }}
                <select
                    v-model="sheetIndex"
                    class="analytics-field max-w-60"
                    :disabled="sheets.length === 0"
                >
                    <option
                        v-for="(item, index) in sheets"
                        :key="index"
                        :value="index"
                    >
                        {{ item.name }}
                    </option>
                </select>
            </label>
            <label class="inline-flex items-center gap-2">
                {{ t('analytics.bulk.column') }}
                <select
                    v-model="column"
                    class="analytics-field max-w-80"
                    :disabled="columns.length === 0"
                >
                    <option
                        v-for="item in columns"
                        :key="item.index"
                        :value="item.index"
                    >
                        {{ item.label }}
                    </option>
                </select>
            </label>
            <label class="analytics-check">
                <input
                    v-model="hasHeader"
                    type="checkbox"
                    class="size-4 accent-primary"
                />
                {{ t('analytics.bulk.has_header') }}
            </label>
        </div>
        <p
            v-if="fileInfo"
            class="mt-2 text-muted-foreground"
            aria-live="polite"
        >
            {{ fileInfo }}
        </p>

        <details class="mt-3">
            <summary class="cursor-pointer">
                {{ t('analytics.bulk.paste') }}
            </summary>
            <textarea
                v-model="pasted"
                rows="5"
                class="analytics-field mt-2 h-auto w-full py-2"
                :placeholder="t('analytics.bulk.paste_placeholder')"
                :aria-label="t('analytics.bulk.paste')"
            ></textarea>
        </details>

        <div class="mt-3 flex flex-wrap items-center gap-2.5">
            <label v-if="ownPharmacy" class="analytics-check">
                <input
                    v-model="includeOwn"
                    type="checkbox"
                    class="size-4 accent-primary"
                    :disabled="progress !== null"
                />
                {{ t('analytics.bulk.include_own', { name: ownPharmacy }) }}
            </label>
            <button
                type="button"
                class="analytics-button analytics-button-primary"
                :disabled="progress !== null"
                @click="start"
            >
                {{
                    progress
                        ? t('analytics.bulk.progress', {
                              done: formatNumber(progress.done, locale()),
                              total: formatNumber(progress.total, locale()),
                          })
                        : t('analytics.bulk.run')
                }}
            </button>
            <button
                type="button"
                class="analytics-button"
                :disabled="results.length === 0 || progress !== null"
                @click="downloadXlsx"
            >
                {{ t('analytics.bulk.download_xlsx') }}
            </button>
            <button
                type="button"
                class="analytics-button"
                :disabled="results.length === 0 || progress !== null"
                @click="downloadCsvFile"
            >
                CSV
            </button>
            <button
                type="button"
                class="analytics-button"
                :disabled="progress !== null"
                @click="clearList"
            >
                {{ t('analytics.bulk.clear') }}
            </button>
        </div>
        <p class="mt-2 text-muted-foreground">
            {{ t('analytics.bulk.description') }}
        </p>

        <div class="mt-3 flex flex-wrap items-center gap-2.5">
            <label class="inline-flex items-center gap-2">
                {{ t('analytics.bulk.show') }}
                <select v-model="statusFilter" class="analytics-field">
                    <option value="all">
                        {{ t('analytics.bulk.filters.all') }}
                    </option>
                    <option value="found">
                        {{ t('analytics.bulk.filters.found') }}
                    </option>
                    <option value="review">
                        {{ t('analytics.bulk.filters.review') }}
                    </option>
                    <option value="missing">
                        {{ t('analytics.bulk.filters.missing') }}
                    </option>
                </select>
            </label>
            <input
                v-model="query"
                type="search"
                class="analytics-field w-72"
                :placeholder="t('analytics.bulk.search_results')"
                :aria-label="t('analytics.bulk.search_results')"
            />
        </div>

        <p v-if="results.length === 0" class="mt-3.5 text-muted-foreground">
            {{ t('analytics.bulk.empty') }}
        </p>

        <template v-else>
            <div class="mt-3.5"><KpiCards :items="kpis" /></div>
            <p class="mt-3 text-muted-foreground">
                {{ t('analytics.bulk.results_note', { date: lastDate }) }}
            </p>

            <div
                id="bulk-rows"
                class="mt-3 max-h-[70vh] scroll-mt-4 overflow-auto"
            >
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ t('analytics.bulk.col.line') }}</th>
                            <th>{{ t('analytics.bulk.col.drug') }}</th>
                            <th class="num">
                                {{ t('analytics.bulk.col.price') }}
                            </th>
                            <th>{{ t('analytics.bulk.col.pharmacy') }}</th>
                            <th>{{ t('analytics.bulk.col.offer') }}</th>
                            <th class="num">
                                {{
                                    t('analytics.bulk.col.own', {
                                        name:
                                            ownPharmacy ??
                                            t('analytics.assortment.own'),
                                    })
                                }}
                            </th>
                            <th class="num">
                                {{ t('analytics.bulk.col.sources') }}
                            </th>
                            <th>{{ t('analytics.bulk.col.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="{ match, index, line } in shown"
                            :key="index"
                        >
                            <td class="min-w-48">
                                <small
                                    class="block text-xs text-muted-foreground"
                                    >{{ line?.row }}</small
                                >
                                {{ match.name }}
                            </td>
                            <td>
                                <DrugLink
                                    v-if="match.drug"
                                    :drug="match.drug"
                                />
                                <template v-else>—</template>
                            </td>
                            <td class="num font-semibold text-positive">
                                {{
                                    match.best
                                        ? formatNumber(
                                              Number(match.best.price),
                                              locale(),
                                          )
                                        : '—'
                                }}
                            </td>
                            <td>
                                <PharmacyName
                                    :name="match.best?.pharmacy ?? '—'"
                                />
                            </td>
                            <td class="min-w-60">
                                <template v-if="match.best">
                                    {{ match.best.raw_name }}
                                    <small
                                        class="block text-xs text-muted-foreground"
                                    >
                                        {{
                                            match.best.manufacturer ??
                                            t('search.detail.no_manufacturer')
                                        }}
                                        <template v-if="match.best.source_row">
                                            ·
                                            {{
                                                t('analytics.bulk.offer_row', {
                                                    row: match.best.source_row,
                                                })
                                            }}
                                        </template>
                                    </small>
                                </template>
                                <template v-else>—</template>
                            </td>
                            <td class="num">
                                {{ formatNumber(match.own_price, locale()) }}
                            </td>
                            <td class="num">{{ match.sources_with_price }}</td>
                            <td class="min-w-56">
                                {{
                                    t(`analytics.bulk.reasons.${match.reason}`)
                                }}
                                <select
                                    v-if="
                                        match.candidates.length > 1 ||
                                        (!match.drug && match.candidates.length)
                                    "
                                    class="analytics-field mt-1.5 block max-w-72"
                                    :value="match.drug?.id ?? ''"
                                    :aria-label="
                                        t('analytics.bulk.choose', {
                                            count: match.candidates.length,
                                        })
                                    "
                                    @change="
                                        choose(
                                            index,
                                            ($event.target as HTMLSelectElement)
                                                .value,
                                        )
                                    "
                                >
                                    <option value="">
                                        {{
                                            t('analytics.bulk.choose', {
                                                count: match.candidates.length,
                                            })
                                        }}
                                    </option>
                                    <option
                                        v-for="candidate in match.candidates"
                                        :key="candidate.drug.id"
                                        :value="candidate.drug.id"
                                    >
                                        {{ candidate.drug.name }} ·
                                        {{
                                            candidate.lowest_price === null
                                                ? t('analytics.bulk.no_price')
                                                : formatNumber(
                                                      candidate.lowest_price,
                                                      locale(),
                                                  )
                                        }}
                                    </option>
                                </select>
                            </td>
                        </tr>
                        <tr v-if="shown.length === 0">
                            <td colspan="8" class="text-muted-foreground">
                                {{ t('analytics.nothing') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <nav
                :aria-label="t('analytics.pager.label')"
                class="mt-3 flex flex-wrap items-center gap-3"
            >
                <button
                    type="button"
                    class="analytics-button"
                    :disabled="page <= 1"
                    @click="page--"
                >
                    {{ t('analytics.pager.prev') }}
                </button>
                <small class="text-muted-foreground tabular-nums">
                    {{
                        t('analytics.pager.status', {
                            total: formatNumber(filtered.length, locale()),
                            page,
                            pages,
                        })
                    }}
                </small>
                <button
                    type="button"
                    class="analytics-button"
                    :disabled="page >= pages"
                    @click="page++"
                >
                    {{ t('analytics.pager.next') }}
                </button>
            </nav>
        </template>
    </section>
</template>
