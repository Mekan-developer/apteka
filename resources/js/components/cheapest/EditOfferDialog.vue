<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import PriceItemController from '@/actions/App/Http/Controllers/PriceItemController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTrans } from '@/composables/useTrans';
import type { SearchOffer } from '@/types';

/** Corrects the price and the name of an offer. The slot is the button that opens the dialog. */
const props = defineProps<{
    offer: SearchOffer;
}>();

const { t } = useTrans();
const open = ref(false);

const discounted = computed(
    () => Number(props.offer.effective_price) < Number(props.offer.price),
);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <slot />
        </DialogTrigger>
        <DialogContent>
            <Form
                v-bind="PriceItemController.update.form(offer.id)"
                :options="{ preserveScroll: true, preserveState: true }"
                class="space-y-6"
                v-slot="{ errors, processing }"
                @success="open = false"
            >
                <DialogHeader class="space-y-3">
                    <DialogTitle class="pr-6">{{
                        t('cheapest.edit.title', {
                            pharmacy: offer.pharmacy?.name ?? '',
                        })
                    }}</DialogTitle>
                    <DialogDescription>{{
                        t('cheapest.edit.description')
                    }}</DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label :for="`offer-price-${offer.id}`">{{
                        t('cheapest.edit.price')
                    }}</Label>
                    <Input
                        :id="`offer-price-${offer.id}`"
                        name="price"
                        inputmode="decimal"
                        autocomplete="off"
                        :default-value="offer.effective_price.replace('.', ',')"
                        :aria-invalid="Boolean(errors.price)"
                        required
                    />
                    <p v-if="discounted" class="text-sm text-muted-foreground">
                        {{ t('cheapest.edit.discount_hint') }}
                    </p>
                    <InputError :message="errors.price" />
                </div>

                <div class="grid gap-2">
                    <Label :for="`offer-name-${offer.id}`">{{
                        t('cheapest.edit.name')
                    }}</Label>
                    <textarea
                        :id="`offer-name-${offer.id}`"
                        name="raw_name"
                        rows="3"
                        maxlength="500"
                        class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm dark:bg-input/30"
                        :value="offer.raw_name"
                        :aria-invalid="Boolean(errors.raw_name)"
                        required
                    ></textarea>
                    <p class="text-sm text-muted-foreground">
                        {{ t('cheapest.edit.name_hint') }}
                    </p>
                    <InputError :message="errors.raw_name" />
                </div>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">{{
                            t('common.cancel')
                        }}</Button>
                    </DialogClose>
                    <Button type="submit" :disabled="processing">{{
                        t('common.save')
                    }}</Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
