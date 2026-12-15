<script setup lang="ts">
import { computed } from 'vue';
import PharmacyName from '@/components/PharmacyName.vue';
import DiscountBadge from '@/components/search/DiscountBadge.vue';
import { useKeyPharmacies } from '@/composables/useKeyPharmacies';
import { useTrans } from '@/composables/useTrans';
import { formatPrice, formatShortDate } from '@/lib/format';
import type { PositionOffer, PositionPharmacy, PriceDate } from '@/types';

const props = defineProps<{
    /** Cheapest first. */
    offers: PositionOffer[];
    pharmacies: PositionPharmacy[];
    dates: PriceDate[];
}>();

const { t, locale } = useTrans();
const { isKey } = useKeyPharmacies();

const pharmacyNames = computed(
    () =>
        new Map(
            props.pharmacies.map((pharmacy) => [pharmacy.id, pharmacy.name]),
        ),
);
const dateLabels = computed(
    () =>
        new Map(
            props.dates.map((date) => [
                date.upload_id,
                formatShortDate(date.date, locale()),
            ]),
        ),
);
</script>

<template>
    <div class="max-h-[560px] overflow-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ t('search.col.date') }}</th>
                    <th>{{ t('search.col.pharmacy') }}</th>
                    <th>{{ t('search.col.original') }}</th>
                    <th class="num">{{ t('search.col.price') }}</th>
                    <th>{{ t('search.col.manufacturer') }}</th>
                    <th class="num">{{ t('search.col.row') }}</th>
                    <th>{{ t('search.col.discounts') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="offer in offers"
                    :key="offer.id"
                    :class="{
                        'bg-accent': isKey(
                            pharmacyNames.get(offer.pharmacy_id),
                        ),
                    }"
                >
                    <td class="whitespace-nowrap tabular-nums">
                        {{ dateLabels.get(offer.upload_id) }}
                    </td>
                    <td class="whitespace-nowrap">
                        <PharmacyName
                            :name="pharmacyNames.get(offer.pharmacy_id) ?? ''"
                        />
                    </td>
                    <td class="min-w-56">{{ offer.raw_name }}</td>
                    <td class="num">
                        <b>{{
                            formatPrice(offer.effective_price, locale())
                        }}</b>
                        <s
                            v-if="offer.price !== offer.effective_price"
                            class="block text-xs text-muted-foreground"
                            :aria-label="t('search.old_price')"
                            >{{ formatPrice(offer.price, locale()) }}</s
                        >
                    </td>
                    <td>{{ offer.manufacturer ?? '—' }}</td>
                    <td class="num">{{ offer.source_row }}</td>
                    <td>
                        <div class="flex flex-wrap gap-1">
                            <DiscountBadge
                                v-if="offer.goods_discount_percent"
                                type="goods"
                                :percent="offer.goods_discount_percent"
                                :details="offer.discount_note"
                            />
                            <DiscountBadge
                                v-for="discount in offer.sheet_discounts"
                                :key="discount.id"
                                :type="discount.type"
                                :percent="discount.percent"
                                :min-sum="discount.min_sum"
                                :conditional="discount.is_conditional"
                                :details="discount.raw_text"
                            />
                            <span
                                v-if="
                                    !offer.goods_discount_percent &&
                                    !offer.sheet_discounts.length
                                "
                                class="text-muted-foreground"
                                >—</span
                            >
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
