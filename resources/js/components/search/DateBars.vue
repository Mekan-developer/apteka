<script setup lang="ts">
import { computed } from 'vue';
import { useTrans } from '@/composables/useTrans';
import { formatNumber, formatShortDate } from '@/lib/format';
import type { PriceDate } from '@/types';

const props = defineProps<{
    title: string;
    dates: PriceDate[];
    /** One value per date; null when unknown. */
    values: (number | null)[];
}>();

const { locale } = useTrans();

const largest = computed(() =>
    Math.max(1, ...props.values.map((value) => value ?? 0)),
);
</script>

<template>
    <figure class="space-y-1.5">
        <figcaption class="mt-3.5 mb-2 text-[15px] font-bold">
            {{ title }}
        </figcaption>
        <div
            v-for="(date, index) in dates"
            :key="date.upload_id"
            class="grid grid-cols-[100px_1fr_90px] items-center gap-2"
        >
            <span class="tabular-nums">{{
                formatShortDate(date.date, locale())
            }}</span>
            <div class="h-2.5 rounded-full bg-muted">
                <div
                    class="h-2.5 rounded-full bg-primary"
                    :style="{
                        width: `${(100 * (values[index] ?? 0)) / largest}%`,
                    }"
                />
            </div>
            <b class="tabular-nums">{{
                formatNumber(values[index] ?? null, locale())
            }}</b>
        </div>
    </figure>
</template>
