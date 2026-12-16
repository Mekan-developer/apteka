<script setup lang="ts">
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import { Star } from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import PharmacyController from '@/actions/App/Http/Controllers/PharmacyController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useTrans } from '@/composables/useTrans';
import { index } from '@/routes/pharmacies';
import type { Pharmacy } from '@/types';

const props = defineProps<{
    pharmacies: Pharmacy[];
}>();

const { t } = useTrans();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [{ title: t('pharmacies.title'), href: index() }],
    });
});

const filter = ref('');

const shown = computed(() => {
    const wanted = filter.value.trim().toLowerCase();

    return props.pharmacies.filter((pharmacy) =>
        pharmacy.name.toLowerCase().includes(wanted),
    );
});

const keyCount = computed(
    () => props.pharmacies.filter((pharmacy) => pharmacy.is_key).length,
);
</script>

<template>
    <Head :title="t('pharmacies.title')" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <Heading
            :title="t('pharmacies.title')"
            :description="t('pharmacies.description')"
        />

        <p v-if="pharmacies.length === 0" class="text-sm text-muted-foreground">
            {{ t('pharmacies.empty') }}
        </p>

        <template v-else>
            <div class="flex max-w-3xl flex-wrap items-center gap-4">
                <Input
                    v-model="filter"
                    type="search"
                    class="max-w-xs"
                    :placeholder="t('pharmacies.filter')"
                    :aria-label="t('pharmacies.filter')"
                />
                <p class="text-sm text-muted-foreground">
                    {{ t('pharmacies.key_count', { count: keyCount }) }}
                </p>
            </div>

            <p v-if="shown.length === 0" class="text-sm text-muted-foreground">
                {{ t('pharmacies.nothing') }}
            </p>

            <div v-else class="max-w-3xl overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            <th class="px-4 py-2 font-medium">
                                {{ t('pharmacies.name') }}
                            </th>
                            <th class="px-4 py-2 font-medium">
                                {{ t('pharmacies.contacts') }}
                            </th>
                            <th class="px-4 py-2" />
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="pharmacy in shown"
                            :key="pharmacy.id"
                            class="border-t"
                            :class="{
                                'bg-amber-50 dark:bg-amber-950/30':
                                    pharmacy.is_key,
                            }"
                        >
                            <td
                                class="px-4 py-2"
                                :class="
                                    pharmacy.is_key
                                        ? 'font-bold'
                                        : 'font-medium'
                                "
                            >
                                {{ pharmacy.name }}
                            </td>
                            <td class="px-4 py-2 text-muted-foreground">
                                {{
                                    [
                                        ...pharmacy.phones.map(
                                            (phone) => phone.display,
                                        ),
                                        pharmacy.address,
                                    ]
                                        .filter(Boolean)
                                        .join(', ') || '—'
                                }}
                            </td>
                            <td class="px-4 py-2 text-right">
                                <Form
                                    v-bind="
                                        PharmacyController.toggleKey.form(
                                            pharmacy.id,
                                        )
                                    "
                                    :options="{ preserveScroll: true }"
                                    v-slot="{ processing }"
                                >
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        type="submit"
                                        :disabled="processing"
                                        :aria-label="`${pharmacy.name}: ${t(pharmacy.is_key ? 'pharmacies.unmark' : 'pharmacies.mark')}`"
                                    >
                                        <Star
                                            :class="
                                                pharmacy.is_key
                                                    ? 'fill-amber-400 text-amber-600 dark:text-amber-400'
                                                    : 'text-muted-foreground'
                                            "
                                            aria-hidden="true"
                                        />
                                        {{
                                            t(
                                                pharmacy.is_key
                                                    ? 'pharmacies.unmark'
                                                    : 'pharmacies.mark',
                                            )
                                        }}
                                    </Button>
                                </Form>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </div>
</template>
