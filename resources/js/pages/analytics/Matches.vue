<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DrugLink from '@/components/analytics/DrugLink.vue';
import RowsPager from '@/components/analytics/RowsPager.vue';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useAnalyticsFilters } from '@/composables/useAnalyticsFilters';
import PharmacyName from '@/components/PharmacyName.vue';
import { useAnalyticsBreadcrumbs } from '@/composables/useAnalyticsBreadcrumbs';
import { useTrans } from '@/composables/useTrans';
import { formatDate } from '@/lib/format';
import {
    destroy,
    importMethod,
    index as matchesRoute,
    store,
    undo,
} from '@/routes/analytics/matches';
import type {
    MatchCandidate,
    MatchDecision,
    MatchDecisionType,
    MatchSide,
    PaginatedRows,
} from '@/types';

const props = defineProps<{
    filters: { q: string; min_score: number };
    candidates: PaginatedRows<MatchCandidate>;
    journal: MatchDecision[];
}>();

const { t, locale } = useTrans();

useAnalyticsBreadcrumbs('analytics.tabs.matches', matchesRoute());

const { filters, applying, apply } = useAnalyticsFilters(() => ({
    ...props.filters,
}));

/** The action waiting for the admin to confirm it. */
const pending = ref<{
    title: string;
    description: string;
    confirm: string;
    run: () => void;
} | null>(null);

const sending = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);

const visit = {
    preserveScroll: true,
    preserveState: true,
    onStart: () => {
        sending.value = true;
    },
    onFinish: () => {
        sending.value = false;
        pending.value = null;
    },
};

function decide(candidate: MatchCandidate, type: MatchDecisionType): void {
    const send = (): void =>
        router.post(
            store.url(),
            {
                type,
                position_a: candidate.position_a,
                position_b: candidate.position_b,
            },
            visit,
        );

    if (type === 'reject') {
        send();

        return;
    }

    pending.value = {
        title: t('analytics.matches.merge_title'),
        description: t('analytics.matches.merge_description', {
            a: candidate.a.drug.name,
            b: candidate.b.drug.name,
        }),
        confirm: t('analytics.matches.merge'),
        run: send,
    };
}

function undoLast(): void {
    router.post(undo.url(), {}, visit);
}

function withdraw(decision: MatchDecision): void {
    router.delete(destroy.url(decision.id), visit);
}

/** The journal in the file this page imports. */
function exportJournal(): void {
    const json = JSON.stringify(
        {
            decisions: [...props.journal].reverse().map((decision) => ({
                type: decision.type,
                a: decision.position_a,
                b: decision.position_b,
            })),
        },
        null,
        2,
    );
    const link = document.createElement('a');
    link.href = URL.createObjectURL(
        new Blob([json], { type: 'application/json' }),
    );
    link.download = 'drug_match_decisions.json';
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 2000);
}

function chooseImport(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (!file) {
        return;
    }

    pending.value = {
        title: t('analytics.matches.import_title'),
        description: t('analytics.matches.import_description', {
            file: file.name,
            count: props.journal.length,
        }),
        confirm: t('analytics.matches.import_confirm'),
        run: () =>
            router.post(
                importMethod.url(),
                { file },
                {
                    ...visit,
                    forceFormData: true,
                    onFinish: () => {
                        visit.onFinish();
                        input.value = '';
                    },
                },
            ),
    };
}

function cancelPending(open: boolean): void {
    if (!open) {
        pending.value = null;

        if (fileInput.value) {
            fileInput.value.value = '';
        }
    }
}

const sideFacts = (side: MatchSide): string =>
    [
        side.drug.dose_label,
        side.drug.dosage_form_label,
        side.drug.pack_count === null ? null : `№${side.drug.pack_count}`,
    ]
        .map((value) => value ?? t('search.detail.not_specified'))
        .join(' | ');
</script>

<template>
    <Head :title="t('analytics.tabs.matches')" />

    <section class="analytics-panel" aria-labelledby="matches-title">
        <h1 id="matches-title" class="mb-3 text-lg font-bold">
            {{ t('analytics.matches.title') }}
        </h1>

        <form
            class="mb-3 flex flex-wrap items-center gap-2.5"
            @submit.prevent="apply"
        >
            <input
                v-model="filters.q"
                type="search"
                class="analytics-field w-72"
                :placeholder="t('analytics.matches.search')"
                :aria-label="t('analytics.matches.search')"
            />
            <label class="inline-flex items-center gap-2">
                {{ t('analytics.matches.min_score') }}
                <input
                    v-model.number="filters.min_score"
                    type="number"
                    min="50"
                    max="100"
                    class="analytics-field w-20"
                />
            </label>
            <button
                type="submit"
                class="analytics-button analytics-button-primary"
                :disabled="applying"
            >
                {{ t('analytics.apply') }}
            </button>
        </form>

        <p class="analytics-note mb-3">{{ t('analytics.matches.note') }}</p>

        <div class="mb-3.5 flex flex-wrap items-center gap-2.5">
            <button
                type="button"
                class="analytics-button"
                :disabled="journal.length === 0"
                @click="exportJournal"
            >
                {{ t('analytics.matches.export') }}
            </button>
            <label class="analytics-button cursor-pointer">
                {{ t('analytics.matches.import') }}
                <input
                    ref="fileInput"
                    type="file"
                    accept=".json,application/json"
                    class="sr-only"
                    @change="chooseImport"
                />
            </label>
            <button
                type="button"
                class="analytics-button"
                :disabled="sending || journal.length === 0"
                @click="undoLast"
            >
                {{ t('analytics.matches.undo') }}
            </button>
        </div>

        <div
            id="match-queue"
            class="scroll-mt-4 space-y-2.5"
            :aria-busy="applying"
        >
            <p
                v-if="candidates.data.length === 0"
                class="text-muted-foreground"
            >
                {{ t('analytics.matches.empty') }}
            </p>
            <article
                v-for="candidate in candidates.data"
                :key="`${candidate.position_a}~${candidate.position_b}`"
                class="rounded-[11px] border p-3.5"
            >
                <div class="mb-2 flex flex-wrap items-baseline gap-3">
                    <b>{{
                        t('analytics.matches.score', { score: candidate.score })
                    }}</b>
                    <small class="text-muted-foreground"
                        >{{ candidate.a.drug.id }} /
                        {{ candidate.b.drug.id }}</small
                    >
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    <div
                        v-for="side in [candidate.a, candidate.b]"
                        :key="side.drug.id"
                        class="space-y-1"
                    >
                        <DrugLink :drug="side.drug" />
                        <p class="text-muted-foreground">
                            {{ sideFacts(side) }}
                        </p>
                        <p class="text-xs">
                            {{ t('analytics.matches.spellings') }}:
                            {{ side.spellings.join('; ') }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{
                                t('analytics.matches.sources', {
                                    count: side.sources_count,
                                })
                            }}
                            <template
                                v-for="(source, index) in side.sources"
                                :key="source"
                                ><template v-if="index">, </template
                                ><PharmacyName :name="source"
                            /></template>
                        </p>
                    </div>
                </div>
                <div class="mt-2.5 flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="analytics-button analytics-button-primary"
                        :disabled="sending"
                        @click="decide(candidate, 'merge')"
                    >
                        {{ t('analytics.matches.merge') }}
                    </button>
                    <button
                        type="button"
                        class="analytics-button"
                        :disabled="sending"
                        @click="decide(candidate, 'reject')"
                    >
                        {{ t('analytics.matches.reject') }}
                    </button>
                </div>
            </article>
        </div>
        <RowsPager :rows="candidates" anchor="match-queue" />

        <h2 class="mt-5 mb-2 text-[15px] font-bold">
            {{ t('analytics.matches.journal') }}
        </h2>
        <div class="max-h-[480px] overflow-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ t('analytics.matches.col.decision') }}</th>
                        <th>{{ t('analytics.matches.col.a') }}</th>
                        <th>{{ t('analytics.matches.col.b') }}</th>
                        <th>{{ t('analytics.matches.col.who') }}</th>
                        <th>{{ t('analytics.matches.col.cancel') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="decision in journal" :key="decision.id">
                        <td>{{ decision.type_label }}</td>
                        <td>{{ decision.name_a ?? decision.position_a }}</td>
                        <td>{{ decision.name_b ?? decision.position_b }}</td>
                        <td class="whitespace-nowrap">
                            {{ decision.user ?? '—' }}
                            <small
                                v-if="decision.created_at"
                                class="block text-xs text-muted-foreground"
                                >{{
                                    formatDate(decision.created_at, locale())
                                }}</small
                            >
                        </td>
                        <td>
                            <button
                                type="button"
                                class="analytics-button"
                                :disabled="sending"
                                @click="withdraw(decision)"
                            >
                                {{ t('analytics.matches.withdraw') }}
                            </button>
                        </td>
                    </tr>
                    <tr v-if="journal.length === 0">
                        <td colspan="5" class="text-muted-foreground">
                            {{ t('analytics.matches.journal_empty') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Dialog :open="pending !== null" @update:open="cancelPending">
            <DialogContent v-if="pending">
                <DialogHeader class="space-y-3">
                    <DialogTitle>{{ pending.title }}</DialogTitle>
                    <DialogDescription>{{
                        pending.description
                    }}</DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <button type="button" class="analytics-button">
                            {{ t('common.cancel') }}
                        </button>
                    </DialogClose>
                    <button
                        type="button"
                        class="analytics-button analytics-button-primary"
                        :disabled="sending"
                        @click="pending.run()"
                    >
                        {{ pending.confirm }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </section>
</template>
