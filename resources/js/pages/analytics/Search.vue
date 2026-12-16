<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import EmptyState from '@/components/search/EmptyState.vue';
import PositionDetail from '@/components/search/PositionDetail.vue';
import PositionsTable from '@/components/search/PositionsTable.vue';
import ResultsSkeleton from '@/components/search/ResultsSkeleton.vue';
import SearchCombobox from '@/components/search/SearchCombobox.vue';
import { useDrugSearch } from '@/composables/useDrugSearch';
import { useAnalyticsBreadcrumbs } from '@/composables/useAnalyticsBreadcrumbs';
import { useTrans } from '@/composables/useTrans';
import { notify } from '@/lib/notifier';
import { formatNumber } from '@/lib/format';
import { search as searchRoute } from '@/routes/analytics';
import type {
    PositionDetail as PositionDetailData,
    PricesOverview,
    SearchResult,
} from '@/types';

const props = defineProps<{
    query: string;
    minQueryLength: number;
    pricesDate: string | null;
    pricesStale: boolean;
    overview: PricesOverview;
    popularQueries: string[];
    result: SearchResult;
    position: PositionDetailData | null;
    suggestions: string[];
}>();

const page = usePage();
const { t, locale } = useTrans();

useAnalyticsBreadcrumbs('analytics.tabs.search', searchRoute());

const {
    text,
    suggestions: typedSuggestions,
    loadingSuggestions,
    searching,
    failed,
    tooShort,
    search,
    retry,
    clearSuggestions,
} = useDrugSearch(
    () => props.query,
    () => props.minQueryLength,
    (q) => searchRoute({ query: { q } }),
);

/** The position whose details are on their way. */
const openingKey = ref<string | null>(null);

function scrollToDetail(): void {
    void nextTick(() =>
        document
            .getElementById('position-detail')
            ?.scrollIntoView({ behavior: 'smooth' }),
    );
}

/** The details are a visit to ?q=…&position=…, so they can be shared and the back button closes them. */
function openPosition(key: string): void {
    router.visit(searchRoute({ query: { q: props.query, position: key } }), {
        only: ['position'],
        preserveState: true,
        preserveScroll: true,
        onStart: () => {
            openingKey.value = key;
        },
        onFinish: () => {
            openingKey.value = null;
        },
        onSuccess: scrollToDetail,
        onHttpException: () => {
            notify.error(t('search.error'));

            return false;
        },
        onNetworkError: () => {
            notify.error(t('search.error'));

            return false;
        },
    });
}

function closePosition(): void {
    router.visit(searchRoute({ query: { q: props.query } }), {
        only: ['position'],
        preserveState: true,
        preserveScroll: true,
    });
}

const state = computed(() => {
    if (searching.value) {
        return 'loading';
    }

    if (failed.value) {
        return 'error';
    }

    if (props.pricesDate === null) {
        return 'no-prices';
    }

    if (props.query === '') {
        return 'welcome';
    }

    return props.result.positions.length === 0 ? 'not-found' : 'results';
});
</script>

<template>
    <Head :title="query || t('search.title')" />

    <div class="flex flex-col gap-[15px]">
        <section
            class="rounded-[11px] border bg-card p-[18px]"
            aria-labelledby="search-panel-title"
        >
            <h1 id="search-panel-title" class="mb-3 text-lg font-bold">
                {{ t('search.panel_title') }}
            </h1>

            <SearchCombobox
                v-model="text"
                :suggestions="typedSuggestions"
                :loading="loadingSuggestions"
                :searching="searching"
                :too-short="tooShort"
                :min-length="minQueryLength"
                :error="page.props.errors.q"
                @search="search"
                @close="clearSuggestions"
            />

            <p class="my-3 leading-relaxed text-muted-foreground">
                {{ t('search.description') }}
            </p>

            <div id="results" class="scroll-mt-24">
                <ResultsSkeleton v-if="state === 'loading'" />

                <EmptyState
                    v-else-if="state === 'error'"
                    variant="error"
                    @retry="retry"
                />

                <EmptyState
                    v-else-if="state === 'no-prices'"
                    variant="no-prices"
                />

                <EmptyState
                    v-else-if="state === 'welcome'"
                    variant="welcome"
                    :names="popularQueries"
                    @search="search"
                />

                <EmptyState
                    v-else-if="state === 'not-found'"
                    variant="not-found"
                    :query="query"
                    :names="suggestions"
                    @search="search"
                />

                <div v-else class="space-y-3" aria-live="polite">
                    <p
                        v-if="result.corrected_to"
                        class="border-l-[3px] border-primary bg-accent px-3 py-2.5"
                    >
                        {{
                            t('search.corrected', {
                                name: result.corrected_to,
                                query,
                            })
                        }}
                    </p>
                    <p class="text-muted-foreground">
                        {{
                            t('search.positions_found', {
                                count: formatNumber(result.total, locale()),
                            })
                        }}
                        <template v-if="result.total > result.positions.length">
                            {{
                                t('search.positions_shown', {
                                    shown: result.positions.length,
                                })
                            }}
                        </template>
                    </p>
                    <PositionsTable
                        :positions="result.positions"
                        :dates="overview.dates"
                        :selected-key="position?.key ?? null"
                        :opening-key="openingKey"
                        @select="openPosition"
                    />
                </div>
            </div>
        </section>

        <PositionDetail
            v-if="position && state === 'results'"
            :key="position.key"
            :position="position"
            :dates="overview.dates"
            :common-pharmacies-count="overview.common_pharmacies_count"
            @close="closePosition"
        />
    </div>
</template>
