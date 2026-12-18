<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Factory, MapPin, Pencil, Phone, Trophy } from '@lucide/vue';
import { useResizeObserver } from '@vueuse/core';
import { computed, nextTick, ref, useTemplateRef } from 'vue';
import EditOfferDialog from '@/components/cheapest/EditOfferDialog.vue';
import CountryFlag from '@/components/CountryFlag.vue';
import PharmacyName from '@/components/PharmacyName.vue';
import DiscountBadge from '@/components/search/DiscountBadge.vue';
import { Button } from '@/components/ui/button';
import { useTrans } from '@/composables/useTrans';
import { formatPrice } from '@/lib/format';
import type { SearchOffer } from '@/types';

const props = defineProps<{
    offer: SearchOffer;
}>();

const page = usePage();
const { t, locale } = useTrans();
const expanded = ref(false);

const cheapest = computed(() => props.offer.place === 1);
const discounted = computed(
    () => Number(props.offer.effective_price) < Number(props.offer.price),
);
const difference = computed(() => Number(props.offer.price_difference ?? 0));

/** A long name is cut to two lines; «ещё» shows the rest. Whether it fits depends on the card's width. */
const nameElement = useTemplateRef<HTMLElement>('name');
const toggleElement = useTemplateRef<HTMLElement>('toggle');
const nameIsCut = ref(false);

useResizeObserver(nameElement, ([{ target }]) => {
    if (!expanded.value) {
        nameIsCut.value = target.scrollHeight > target.clientHeight;
    }
});

/** «ещё» and «свернуть» are two buttons in different places of the text: the focus goes from one to the other. */
async function toggleName(): Promise<void> {
    expanded.value = !expanded.value;
    await nextTick();
    toggleElement.value?.focus({ preventScroll: true });
}

const discounts = computed(() => props.offer.sheet_discounts ?? []);
const phones = computed(() => props.offer.pharmacy?.phones ?? []);
</script>

<template>
    <!-- Two rows shared with the neighbouring cards: the contacts start at one level in all of them. -->
    <article
        class="row-span-2 grid grid-rows-subgrid gap-3 rounded-2xl border bg-card p-4 text-card-foreground"
        :class="
            cheapest ? 'border-2 border-primary shadow-sm' : 'border-border'
        "
        :aria-label="
            t('cheapest.card_label', {
                place: offer.place,
                pharmacy: offer.pharmacy?.name ?? '',
            })
        "
    >
        <div class="flex min-w-0 flex-col gap-3">
            <div class="flex items-start justify-between gap-2">
                <h3 class="text-base leading-snug font-semibold">
                    <PharmacyName :name="offer.pharmacy?.name ?? ''" />
                </h3>
                <span
                    v-if="cheapest"
                    class="inline-flex shrink-0 items-center gap-1 rounded-full bg-primary px-2.5 py-1 text-xs font-semibold text-primary-foreground"
                >
                    <Trophy class="size-3.5" aria-hidden="true" />
                    {{ t('cheapest.cheapest') }}
                </span>
                <span
                    v-else
                    class="shrink-0 rounded-full border px-2.5 py-1 text-xs font-medium text-muted-foreground"
                >
                    {{ t('cheapest.place', { place: offer.place }) }}
                </span>
            </div>

            <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                <p
                    class="text-3xl leading-none font-bold tracking-tight tabular-nums"
                >
                    {{ formatPrice(offer.effective_price, locale()) }}
                    <span class="text-base font-medium text-muted-foreground">{{
                        t('cheapest.manat')
                    }}</span>
                </p>
                <p
                    v-if="discounted"
                    class="text-sm text-muted-foreground tabular-nums"
                >
                    <span class="sr-only">{{ t('search.old_price') }}</span>
                    <s>{{ formatPrice(offer.price, locale()) }}</s>
                </p>
                <p
                    v-if="!cheapest && difference > 0"
                    class="text-sm font-medium text-muted-foreground tabular-nums"
                >
                    {{
                        t('cheapest.dearer_by', {
                            price: formatPrice(difference, locale()),
                        })
                    }}
                </p>
                <EditOfferDialog
                    v-if="page.props.auth.can.editPrices"
                    :offer="offer"
                >
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        class="-my-1 ml-auto self-center text-muted-foreground"
                        :title="t('cheapest.edit.button')"
                        :aria-label="`${t('cheapest.edit.button')}: ${offer.pharmacy?.name ?? ''}`"
                    >
                        <Pencil aria-hidden="true" />
                    </Button>
                </EditOfferDialog>
            </div>

            <div class="space-y-2 text-sm">
                <!-- The invisible float pushes «ещё» down to the second line, so the text is cut right before it. -->
                <div class="flex">
                    <p
                        ref="name"
                        class="min-w-0 flex-1 leading-5 break-words before:float-right"
                        :class="{
                            'line-clamp-2': !expanded,
                            'before:h-[calc(100%-1.25rem)]':
                                nameIsCut && !expanded,
                        }"
                    >
                        <button
                            v-if="nameIsCut && !expanded"
                            ref="toggle"
                            type="button"
                            class="float-right clear-both ml-1.5 leading-5 font-medium text-primary underline-offset-4 hover:underline focus-visible:underline focus-visible:outline-none"
                            aria-expanded="false"
                            @click="toggleName"
                        >
                            {{ t('cheapest.more') }}
                        </button>
                        {{ offer.raw_name }}
                        <button
                            v-if="expanded"
                            ref="toggle"
                            type="button"
                            class="leading-5 font-medium text-primary underline-offset-4 hover:underline focus-visible:underline focus-visible:outline-none"
                            aria-expanded="true"
                            @click="toggleName"
                        >
                            {{ t('cheapest.less') }}
                        </button>
                    </p>
                </div>
                <div
                    v-if="offer.manufacturer"
                    class="flex items-start gap-2 rounded-lg bg-muted px-2.5 py-1.5 font-medium"
                >
                    <span class="flex h-5 shrink-0 items-center gap-1">
                        <CountryFlag
                            v-for="code in offer.manufacturer_countries"
                            :key="code"
                            :code="code"
                        />
                        <Factory
                            v-if="!offer.manufacturer_countries.length"
                            class="size-4 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </span>
                    <p class="min-w-0 break-words">
                        <span class="sr-only"
                            >{{ t('search.col.manufacturer') }}: </span
                        >{{ offer.manufacturer }}
                    </p>
                </div>
            </div>

            <div
                v-if="offer.goods_discount_percent || discounts.length"
                class="flex flex-wrap gap-2"
            >
                <DiscountBadge
                    v-if="offer.goods_discount_percent"
                    type="goods"
                    :percent="offer.goods_discount_percent"
                    :details="offer.discount_note"
                />
                <DiscountBadge
                    v-for="discount in discounts"
                    :key="discount.id"
                    :type="discount.type"
                    :percent="discount.percent"
                    :min-sum="discount.min_sum"
                    :conditional="discount.is_conditional"
                    :details="discount.raw_text"
                />
            </div>
        </div>

        <div
            v-if="offer.pharmacy?.address || phones.length"
            class="min-w-0 space-y-2 border-t pt-3 text-sm"
        >
            <p
                v-if="offer.pharmacy?.address"
                class="flex gap-2 text-muted-foreground"
            >
                <MapPin class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                <span>
                    <span class="sr-only">{{ t('cheapest.address') }}: </span
                    >{{ offer.pharmacy.address }}</span
                >
            </p>
            <div
                v-if="phones.length"
                class="grid grid-cols-[repeat(auto-fill,minmax(9.5rem,1fr))] gap-2"
            >
                <a
                    v-for="phone in phones"
                    :key="phone.dial"
                    :href="`tel:${phone.dial}`"
                    class="flex min-h-11 items-center gap-1.5 rounded-xl border px-2 font-medium whitespace-nowrap tabular-nums hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                    :aria-label="t('search.call', { phone: phone.display })"
                >
                    <Phone
                        class="size-3.5 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    {{ phone.display }}
                </a>
            </div>
        </div>
    </article>
</template>
