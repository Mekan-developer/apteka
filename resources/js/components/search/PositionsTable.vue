<script setup lang="ts">
import { useTrans } from '@/composables/useTrans';
import { formatPrice, formatShortDate } from '@/lib/format';
import type { PriceDate, SearchPosition } from '@/types';

defineProps<{
    positions: SearchPosition[];
    dates: PriceDate[];
    /** The position open in detail. */
    selectedKey: string | null;
    /** The position being opened. */
    openingKey: string | null;
}>();

const emit = defineEmits<{
    select: [key: string];
}>();

const { t, locale } = useTrans();

/** «Энап · 10 мг · таблетки · №20» */
function label(position: SearchPosition): string {
    return [
        position.drug_name,
        position.dose_label,
        position.dosage_form_label,
        position.pack_count === null ? null : `№${position.pack_count}`,
    ]
        .filter(Boolean)
        .join(' · ');
}
</script>

<template>
    <div class="max-h-[560px] overflow-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ t('search.col.drug') }}</th>
                    <th class="num">{{ t('search.col.spellings') }}</th>
                    <th v-for="date in dates" :key="date.upload_id" class="num">
                        {{ formatShortDate(date.date, locale()) }}
                    </th>
                    <th class="num">{{ t('search.col.min_price') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="position in positions"
                    :key="position.key"
                    :class="position.key === selectedKey ? 'bg-accent' : ''"
                >
                    <td class="min-w-60">
                        <button
                            type="button"
                            class="text-left text-link underline underline-offset-2 hover:no-underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none disabled:cursor-wait"
                            :aria-current="
                                position.key === selectedKey
                                    ? 'true'
                                    : undefined
                            "
                            :disabled="openingKey !== null"
                            @click="emit('select', position.key)"
                        >
                            {{ label(position) }}
                        </button>
                        <small class="mt-0.5 block text-muted-foreground">{{
                            position.common_name
                        }}</small>
                    </td>
                    <td class="num">{{ position.spellings_count }}</td>
                    <td
                        v-for="(count, index) in position.pharmacies_per_date"
                        :key="dates[index]?.upload_id ?? index"
                        class="num"
                    >
                        {{ count }}
                    </td>
                    <td class="num font-semibold">
                        {{
                            position.lowest_price === null
                                ? '—'
                                : formatPrice(position.lowest_price, locale())
                        }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
