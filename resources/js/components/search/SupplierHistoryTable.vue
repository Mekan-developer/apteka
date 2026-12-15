<script setup lang="ts">
import { computed } from 'vue';
import PharmacyName from '@/components/PharmacyName.vue';
import { useKeyPharmacies } from '@/composables/useKeyPharmacies';
import { useTrans } from '@/composables/useTrans';
import { formatNumber, formatShortDate, formatSigned } from '@/lib/format';
import { supplierHistory } from '@/lib/positionStats';
import type { PositionOffer, PositionPharmacy, PriceDate } from '@/types';

const props = defineProps<{
    pharmacies: PositionPharmacy[];
    offers: PositionOffer[];
    dates: PriceDate[];
}>();

const { t, locale } = useTrans();
const { isKey, keyFirst } = useKeyPharmacies();

const rows = computed(() =>
    keyFirst(props.pharmacies, (pharmacy) => pharmacy.name).map((pharmacy) => ({
        pharmacy,
        ...supplierHistory(pharmacy, props.offers, props.dates),
    })),
);

const firstDate = computed(() =>
    formatShortDate(props.dates[0]?.date ?? null, locale()).slice(0, 5),
);
const lastDate = computed(() =>
    formatShortDate(props.dates.at(-1)?.date ?? null, locale()).slice(0, 5),
);
</script>

<template>
    <div class="max-h-[560px] overflow-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ t('search.col.pharmacy') }}</th>
                    <th v-for="date in dates" :key="date.upload_id" class="num">
                        {{ formatShortDate(date.date, locale()) }}
                    </th>
                    <th class="num">
                        {{
                            t('search.col.change', {
                                from: firstDate,
                                to: lastDate,
                            })
                        }}
                    </th>
                    <th>{{ t('search.col.status', { date: lastDate }) }}</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="row in rows"
                    :key="row.pharmacy.id"
                    :class="{ 'bg-accent': isKey(row.pharmacy.name) }"
                >
                    <td class="min-w-44">
                        <PharmacyName :name="row.pharmacy.name" />
                        <small
                            v-if="row.pharmacy.phones.length"
                            class="mt-0.5 flex flex-wrap gap-x-2 text-muted-foreground"
                        >
                            <a
                                v-for="phone in row.pharmacy.phones"
                                :key="phone.dial"
                                :href="`tel:${phone.dial}`"
                                class="whitespace-nowrap hover:text-link hover:underline"
                                :aria-label="
                                    t('search.call', { phone: phone.display })
                                "
                                >{{ phone.display }}</a
                            >
                        </small>
                        <small
                            v-if="row.pharmacy.address"
                            class="block text-muted-foreground"
                            >{{ row.pharmacy.address }}</small
                        >
                    </td>
                    <td
                        v-for="(cell, index) in row.cells"
                        :key="dates[index]?.upload_id ?? index"
                        class="num"
                        :class="
                            cell.kind === 'price' ? '' : 'text-muted-foreground'
                        "
                    >
                        {{
                            cell.kind === 'price'
                                ? formatNumber(cell.price, locale())
                                : t(`search.cell.${cell.kind}`)
                        }}
                    </td>
                    <td
                        class="num"
                        :class="
                            row.change === null || row.change === 0
                                ? ''
                                : row.change > 0
                                  ? 'text-negative'
                                  : 'text-positive'
                        "
                    >
                        {{
                            row.change === null
                                ? '—'
                                : `${formatSigned(Math.round(row.change), locale())}%`
                        }}
                    </td>
                    <td class="whitespace-nowrap">
                        {{ t(`search.status.${row.status}`) }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
