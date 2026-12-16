<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useTrans } from '@/composables/useTrans';
import type { VariantFilter, CheapestVariant } from '@/types';

const props = defineProps<{
    variants: CheapestVariant[];
}>();

const filter = defineModel<VariantFilter>({ required: true });

const { t } = useTrans();

/** More chips than this in one row hide behind «ещё». */
const VISIBLE_CHIPS = 6;

type Dimension = keyof VariantFilter;

type Chip = {
    value: string | number;
    label: string;
    count: number;
};

/** The values of one dimension among the variants, the most common first. */
function chips(
    variants: CheapestVariant[],
    value: (variant: CheapestVariant) => string | number | null,
    label: (variant: CheapestVariant) => string | null,
): Chip[] {
    const found = new Map<string | number, Chip>();

    for (const variant of variants) {
        const key = value(variant);

        if (key === null) {
            continue;
        }

        const chip = found.get(key) ?? {
            value: key,
            label: label(variant) ?? String(key),
            count: 0,
        };
        chip.count++;
        found.set(key, chip);
    }

    return [...found.values()].sort((a, b) => b.count - a.count);
}

const matchesForm = (variant: CheapestVariant): boolean =>
    filter.value.form === null || variant.dosage_form === filter.value.form;
const matchesDose = (variant: CheapestVariant): boolean =>
    filter.value.dose === null || variant.dose === filter.value.dose;

// Each row narrows the next: the doses of the chosen form, the pack sizes of the chosen form and dose.
const rows = computed(() =>
    (
        [
            [
                'form',
                t('cheapest.filter.form'),
                chips(
                    props.variants,
                    (variant) => variant.dosage_form,
                    (variant) => variant.dosage_form_label,
                ),
            ],
            [
                'dose',
                t('cheapest.filter.dose'),
                chips(
                    props.variants.filter(matchesForm),
                    (variant) => variant.dose,
                    (variant) => variant.dose_label,
                ),
            ],
            [
                'pack',
                t('cheapest.filter.pack'),
                chips(
                    props.variants.filter(
                        (variant) =>
                            matchesForm(variant) && matchesDose(variant),
                    ),
                    (variant) => variant.pack_count,
                    (variant) =>
                        variant.pack_count === null
                            ? null
                            : `№${variant.pack_count}`,
                ).sort((a, b) => Number(a.value) - Number(b.value)),
            ],
        ] as [Dimension, string, Chip[]][]
    ).filter(([, , values]) => values.length > 1),
);

// A choice the narrower rows no longer offer is dropped, so the filter never hides every variant.
watch(rows, (current) => {
    for (const dimension of ['dose', 'pack'] as const) {
        const row = current.find(([name]) => name === dimension);

        if (
            filter.value[dimension] !== null &&
            !row?.[2].some((chip) => chip.value === filter.value[dimension])
        ) {
            filter.value = { ...filter.value, [dimension]: null };
        }
    }
});

const expanded = ref<Partial<Record<Dimension, boolean>>>({});

function visible(dimension: Dimension, values: Chip[]): Chip[] {
    if (expanded.value[dimension] || values.length <= VISIBLE_CHIPS) {
        return values;
    }

    const shown = values.slice(0, VISIBLE_CHIPS);
    const selected = values.find(
        (chip) => chip.value === filter.value[dimension],
    );

    return selected && !shown.includes(selected) ? [...shown, selected] : shown;
}

function choose(dimension: Dimension, value: string | number | null): void {
    filter.value = {
        ...filter.value,
        [dimension]: filter.value[dimension] === value ? null : value,
    };
}

function chipClass(selected: boolean): string {
    return selected
        ? 'border-primary bg-primary text-primary-foreground'
        : 'border-border bg-card hover:bg-accent';
}
</script>

<template>
    <div v-if="rows.length" class="space-y-3">
        <div
            v-for="[dimension, label, values] in rows"
            :key="dimension"
            role="group"
            :aria-label="label"
            class="-mx-4 flex items-center gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0 sm:pb-0"
        >
            <span
                class="shrink-0 pr-1 text-sm text-muted-foreground"
                aria-hidden="true"
                >{{ label }}:</span
            >
            <button
                type="button"
                class="min-h-11 shrink-0 rounded-full border px-4 text-sm font-medium transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                :class="chipClass(filter[dimension] === null)"
                :aria-pressed="filter[dimension] === null"
                @click="choose(dimension, null)"
            >
                {{ t('cheapest.filter.all') }}
            </button>
            <button
                v-for="chip in visible(dimension, values)"
                :key="chip.value"
                type="button"
                class="min-h-11 shrink-0 rounded-full border px-4 text-sm font-medium transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                :class="chipClass(filter[dimension] === chip.value)"
                :aria-pressed="filter[dimension] === chip.value"
                @click="choose(dimension, chip.value)"
            >
                {{ chip.label }}
                <span class="ml-1 opacity-70">{{ chip.count }}</span>
            </button>
            <button
                v-if="values.length > VISIBLE_CHIPS"
                type="button"
                class="min-h-11 shrink-0 rounded-full px-3 text-sm font-medium text-primary underline-offset-4 hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                :aria-expanded="expanded[dimension] ?? false"
                @click="expanded[dimension] = !expanded[dimension]"
            >
                {{
                    expanded[dimension]
                        ? t('cheapest.less')
                        : t('cheapest.more_count', {
                              count: values.length - VISIBLE_CHIPS,
                          })
                }}
            </button>
        </div>
    </div>
</template>
