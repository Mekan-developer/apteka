<script setup lang="ts">
import { Download, X } from '@lucide/vue';
import { computed, ref, useId } from 'vue';
import DateBars from '@/components/search/DateBars.vue';
import KpiCards from '@/components/search/KpiCards.vue';
import PositionOffersTable from '@/components/search/PositionOffersTable.vue';
import SupplierHistoryTable from '@/components/search/SupplierHistoryTable.vue';
import { Button } from '@/components/ui/button';
import { useKeyPharmacies } from '@/composables/useKeyPharmacies';
import { useTrans } from '@/composables/useTrans';
import { downloadCsv } from '@/lib/csv';
import { formatNumber, formatShortDate } from '@/lib/format';
import { statsPerDate } from '@/lib/positionStats';
import type { PositionDetail, PriceDate } from '@/types';

const props = defineProps<{
    position: PositionDetail;
    dates: PriceDate[];
    /** Pharmacies with prices on every date, over the whole base. */
    commonPharmaciesCount: number;
}>();

const emit = defineEmits<{
    close: [];
}>();

const { t, locale } = useTrans();
const { isKey } = useKeyPharmacies();
const id = useId();

/** Manufacturers are compared exactly as the sheets write them; '' stands for «not given». */
const ALL = '*';

const commonOnly = ref(props.dates.length > 1);
const manufacturer = ref(ALL);
const keyOnly = ref(false);

const manufacturers = computed(() =>
    [
        ...new Set(
            props.position.offers.map((offer) => offer.manufacturer ?? ''),
        ),
    ].sort((a, b) => a.localeCompare(b, locale())),
);

/** Pharmacies with prices on every date: only they show how presence really changed. */
const commonIds = computed(
    () =>
        new Set(
            props.position.pharmacies
                .filter(
                    (pharmacy) =>
                        pharmacy.upload_ids.length === props.dates.length,
                )
                .map((pharmacy) => pharmacy.id),
        ),
);

const keyIds = computed(
    () =>
        new Set(
            props.position.pharmacies
                .filter((pharmacy) => isKey(pharmacy.name))
                .map((pharmacy) => pharmacy.id),
        ),
);

/** What the tables list: a key pharmacy stays in sight even without prices on every date. */
const offers = computed(() =>
    props.position.offers.filter(
        (offer) =>
            (keyIds.value.has(offer.pharmacy_id) ||
                (!keyOnly.value &&
                    (!commonOnly.value ||
                        commonIds.value.has(offer.pharmacy_id)))) &&
            (manufacturer.value === ALL ||
                (offer.manufacturer ?? '') === manufacturer.value),
    ),
);

/** What the figures count: with «common only» a pharmacy missing on some date would read as a change. */
const countedOffers = computed(() =>
    offers.value.filter(
        (offer) => !commonOnly.value || commonIds.value.has(offer.pharmacy_id),
    ),
);

const pharmacies = computed(() => {
    const shown = new Set(offers.value.map((offer) => offer.pharmacy_id));

    return props.position.pharmacies.filter((pharmacy) =>
        shown.has(pharmacy.id),
    );
});

const stats = computed(() =>
    statsPerDate(countedOffers.value, props.dates, (date) => {
        // A share of the key pharmacies alone would say nothing about the market.
        if (keyOnly.value) {
            return null;
        }

        return commonOnly.value
            ? props.commonPharmaciesCount
            : date.pharmacies_count;
    }),
);

const shortDate = (date: PriceDate | undefined): string =>
    formatShortDate(date?.date ?? null, locale()).slice(0, 5);

const kpis = computed(() => [
    ...stats.value.map((day, index) => ({
        label: t('search.kpi.pharmacies_on', {
            date: shortDate(props.dates[index]),
        }),
        value: String(day.pharmacies),
    })),
    {
        label: t('search.kpi.min_price_on', {
            date: shortDate(props.dates.at(-1)),
        }),
        value: formatNumber(stats.value.at(-1)?.min ?? null, locale()),
    },
]);

const title = computed(() =>
    [
        props.position.drug_name,
        props.position.dose_label,
        props.position.dosage_form_label,
        props.position.pack_count === null
            ? null
            : `№${props.position.pack_count}`,
    ]
        .filter(Boolean)
        .join(' · '),
);

const characteristics = computed(() => [
    t('search.detail.dose', {
        value: props.position.dose_label ?? t('search.detail.not_specified'),
    }),
    t('search.detail.form', {
        value:
            props.position.dosage_form_label ??
            t('search.detail.not_specified'),
    }),
    t('search.detail.pack', {
        value:
            props.position.pack_count === null
                ? t('search.detail.not_specified')
                : `№${props.position.pack_count}`,
    }),
]);

function exportOffers(): void {
    const names = new Map(
        props.position.pharmacies.map((pharmacy) => [
            pharmacy.id,
            pharmacy.name,
        ]),
    );
    const dates = new Map(
        props.dates.map((date) => [
            date.upload_id,
            formatShortDate(date.date, locale()),
        ]),
    );

    downloadCsv(`${title.value}.csv`, [
        [
            t('search.col.drug'),
            t('search.col.date'),
            t('search.col.pharmacy'),
            t('search.col.original'),
            t('search.col.price'),
            t('search.col.price_without_discount'),
            t('search.col.manufacturer'),
            t('search.col.row'),
        ],
        ...offers.value.map((offer) => [
            title.value,
            dates.get(offer.upload_id) ?? '',
            names.get(offer.pharmacy_id) ?? '',
            offer.raw_name,
            offer.effective_price,
            offer.price,
            offer.manufacturer,
            offer.source_row,
        ]),
    ]);
}
</script>

<template>
    <section
        id="position-detail"
        class="scroll-mt-4 rounded-[11px] border bg-card p-[18px]"
        :aria-labelledby="`${id}-title`"
    >
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 :id="`${id}-title`" class="text-lg font-bold">
                    {{ title }}
                </h2>
                <small class="text-muted-foreground">{{
                    position.common_name
                }}</small>
            </div>
            <Button
                variant="outline"
                size="sm"
                class="shrink-0"
                @click="emit('close')"
            >
                <X aria-hidden="true" />
                {{ t('search.detail.close') }}
            </Button>
        </div>

        <div class="mt-3 mb-3 flex flex-wrap items-center gap-x-4 gap-y-2">
            <label
                v-if="dates.length > 1"
                class="inline-flex min-h-9 cursor-pointer items-center gap-2"
            >
                <input
                    v-model="commonOnly"
                    type="checkbox"
                    class="size-4 accent-primary"
                />
                {{ t('search.detail.common_only') }}
            </label>
            <label
                v-if="keyIds.size"
                class="inline-flex min-h-9 cursor-pointer items-center gap-2"
            >
                <input
                    v-model="keyOnly"
                    type="checkbox"
                    class="size-4 accent-primary"
                />
                {{ t('search.detail.key_only') }}
            </label>
            <label class="inline-flex flex-wrap items-center gap-2">
                {{ t('search.detail.manufacturer') }}
                <select
                    v-model="manufacturer"
                    class="h-9 max-w-72 rounded-md border border-input bg-card px-3 focus-visible:ring-[3px] focus-visible:ring-ring/40 focus-visible:outline-none"
                >
                    <option :value="ALL">
                        {{ t('search.detail.all_manufacturers') }}
                    </option>
                    <option
                        v-for="name in manufacturers"
                        :key="name"
                        :value="name"
                    >
                        {{ name || t('search.detail.no_manufacturer') }}
                    </option>
                </select>
            </label>
            <Button variant="outline" size="sm" @click="exportOffers">
                <Download aria-hidden="true" />
                {{ t('search.detail.export') }}
            </Button>
        </div>

        <KpiCards :items="kpis" />

        <div class="mt-3 max-h-[560px] overflow-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('search.col.date') }}</th>
                        <th class="num">{{ t('search.col.pharmacies') }}</th>
                        <th class="num">{{ t('search.col.share') }}</th>
                        <th class="num">{{ t('search.col.min') }}</th>
                        <th class="num">{{ t('search.col.avg') }}</th>
                        <th class="num">{{ t('search.col.median') }}</th>
                        <th class="num">{{ t('search.col.max') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(day, index) in stats" :key="day.uploadId">
                        <td class="tabular-nums">
                            {{
                                formatShortDate(
                                    dates[index]?.date ?? null,
                                    locale(),
                                )
                            }}
                        </td>
                        <td class="num">{{ day.pharmacies }}</td>
                        <td class="num">
                            {{
                                day.share === null
                                    ? '—'
                                    : `${formatNumber(day.share, locale())}%`
                            }}
                        </td>
                        <td class="num">
                            {{ formatNumber(day.min, locale()) }}
                        </td>
                        <td class="num">
                            {{ formatNumber(day.avg, locale()) }}
                        </td>
                        <td class="num">
                            {{ formatNumber(day.median, locale()) }}
                        </td>
                        <td class="num">
                            {{ formatNumber(day.max, locale()) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="mt-2 text-xs text-muted-foreground">
            {{ t('search.stats_note') }}
        </p>

        <DateBars
            :title="t('search.detail.presence')"
            :dates="dates"
            :values="stats.map((day) => day.pharmacies)"
        />
        <DateBars
            :title="t('search.detail.price_dynamics')"
            :dates="dates"
            :values="stats.map((day) => day.min)"
        />

        <h3 class="mt-3.5 mb-2 text-[15px] font-bold">
            {{ t('search.detail.suppliers') }}
        </h3>
        <p
            v-if="keyIds.size && commonOnly"
            class="mb-2 text-xs text-muted-foreground"
        >
            {{ t('search.detail.key_note') }}
        </p>
        <SupplierHistoryTable
            :pharmacies="pharmacies"
            :offers="offers"
            :dates="dates"
        />

        <h3 class="mt-3.5 mb-2 text-[15px] font-bold">
            {{ t('search.detail.characteristics') }}
        </h3>
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ t('search.col.trade_name') }}</th>
                    <th>{{ t('search.col.ingredient') }}</th>
                    <th>{{ t('search.col.characteristics') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ position.drug_name }}</td>
                    <td>
                        {{
                            position.active_ingredient ??
                            t('search.detail.ingredient_unknown')
                        }}
                    </td>
                    <td>
                        <span
                            v-for="line in characteristics"
                            :key="line"
                            class="block"
                            >{{ line }}</span
                        >
                    </td>
                </tr>
            </tbody>
        </table>

        <h3 class="mt-3.5 mb-2 text-[15px] font-bold">
            {{ t('search.detail.spellings') }}
        </h3>
        <div class="max-h-[360px] overflow-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('search.col.raw_name') }}</th>
                        <th class="num">{{ t('search.col.offers') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="spelling in position.spellings"
                        :key="spelling.name"
                    >
                        <td>{{ spelling.name }}</td>
                        <td class="num">{{ spelling.offers_count }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <h3 class="mt-3.5 mb-2 text-[15px] font-bold">
            {{ t('search.detail.offers') }}
        </h3>
        <PositionOffersTable
            :offers="offers"
            :pharmacies="position.pharmacies"
            :dates="dates"
        />
    </section>
</template>
