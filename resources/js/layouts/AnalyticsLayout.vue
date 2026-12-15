<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import { computed } from 'vue';
import AppearanceToggle from '@/components/AppearanceToggle.vue';
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import KpiCards from '@/components/search/KpiCards.vue';
import { TooltipProvider } from '@/components/ui/tooltip';
import { useTrans } from '@/composables/useTrans';
import { formatNumber, formatShortDate } from '@/lib/format';
import { home, login } from '@/routes';
import {
    assortment,
    audit,
    bulk,
    dictionary,
    market,
    trends,
} from '@/routes/analytics';
import { index as matches } from '@/routes/analytics/matches';
import { index as priceUploads } from '@/routes/price-uploads';
import type { PricesOverview } from '@/types';

/**
 * The frame of the analytics tabs: the compared dates, their totals and the tabs themselves.
 * It is a persistent layout, so switching tabs keeps the header in place.
 */
const page = usePage();
const { t, locale } = useTrans();

const overview = computed(
    () => page.props.overview as PricesOverview | undefined,
);

const appInitial = computed(() =>
    String(page.props.name ?? '')
        .charAt(0)
        .toUpperCase(),
);

const datesLine = computed(() =>
    (overview.value?.dates ?? [])
        .map((date) => formatShortDate(date.date, locale()))
        .join(' → '),
);

const kpis = computed(() =>
    overview.value === undefined
        ? []
        : [
              {
                  label: t('search.kpi.rows'),
                  value: formatNumber(overview.value.rows_total, locale()),
              },
              {
                  label: t('search.kpi.pharmacies'),
                  value: formatNumber(
                      overview.value.pharmacies_count,
                      locale(),
                  ),
              },
              {
                  label: t('search.kpi.common'),
                  value: formatNumber(
                      overview.value.common_pharmacies_count,
                      locale(),
                  ),
              },
              {
                  label: t('search.kpi.dates'),
                  value: String(overview.value.dates.length),
              },
          ],
);

const tabs = computed(() => [
    { component: 'Search', label: t('analytics.tabs.search'), href: home() },
    {
        component: 'analytics/Bulk',
        label: t('analytics.tabs.bulk'),
        href: bulk(),
    },
    {
        component: 'analytics/Market',
        label: t('analytics.tabs.market'),
        href: market(),
    },
    {
        component: 'analytics/Trends',
        label: t('analytics.tabs.trends'),
        href: trends(),
    },
    {
        component: 'analytics/Assortment',
        label: t('analytics.tabs.assortment'),
        href: assortment(),
    },
    {
        component: 'analytics/Dictionary',
        label: t('analytics.tabs.dictionary'),
        href: dictionary(),
    },
    ...(page.props.auth.can?.managePrices
        ? [
              {
                  component: 'analytics/Matches',
                  label: t('analytics.tabs.matches'),
                  href: matches(),
              },
          ]
        : []),
    {
        component: 'analytics/Audit',
        label: t('analytics.tabs.audit'),
        href: audit(),
    },
]);
</script>

<template>
    <TooltipProvider>
        <div
            class="theme-analytics min-h-screen bg-background text-sm text-foreground"
        >
            <a
                href="#content"
                class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-foreground"
                >{{ t('analytics.skip_to_content') }}</a
            >

            <header class="border-b bg-card">
                <div
                    class="mx-auto flex max-w-[1450px] flex-wrap items-center gap-3.5 px-5 py-4 sm:py-5"
                >
                    <Link
                        :href="home()"
                        class="grid size-12 shrink-0 place-items-center rounded-xl bg-primary text-3xl font-extrabold text-primary-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        :aria-label="String(page.props.name)"
                        >{{ appInitial }}</Link
                    >
                    <div class="min-w-0 flex-1">
                        <p class="text-xl font-bold sm:text-[22px]">
                            {{ page.props.name }} · {{ t('analytics.title') }}
                        </p>
                        <small class="text-muted-foreground">
                            {{ t('search.subtitle')
                            }}<template v-if="datesLine">
                                · {{ datesLine }}</template
                            >
                        </small>
                    </div>
                    <div class="flex items-center gap-1 sm:gap-2">
                        <LocaleSwitcher />
                        <AppearanceToggle />
                        <Link
                            :href="
                                page.props.auth.user ? priceUploads() : login()
                            "
                            class="hidden min-h-11 items-center rounded-lg px-3 text-muted-foreground hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none sm:inline-flex"
                        >
                            {{
                                page.props.auth.user
                                    ? t('search.admin')
                                    : t('search.sign_in')
                            }}
                        </Link>
                    </div>
                </div>
            </header>

            <div
                class="mx-auto flex max-w-[1450px] flex-col gap-[15px] px-2.5 pt-5 pb-16 sm:px-5"
            >
                <KpiCards v-if="overview?.dates.length" :items="kpis" />

                <div
                    v-if="page.props.pricesStale"
                    role="status"
                    class="analytics-note flex gap-3"
                >
                    <TriangleAlert
                        class="mt-0.5 size-4 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <p>{{ t('search.stale') }}</p>
                </div>

                <nav
                    :aria-label="t('analytics.tabs.label')"
                    class="flex flex-wrap gap-2"
                >
                    <Link
                        v-for="tab in tabs"
                        :key="tab.component"
                        :href="tab.href"
                        :aria-current="
                            page.component === tab.component
                                ? 'page'
                                : undefined
                        "
                        class="analytics-button"
                        :class="
                            page.component === tab.component
                                ? 'analytics-button-primary'
                                : ''
                        "
                        >{{ tab.label }}</Link
                    >
                </nav>

                <main id="content" class="flex scroll-mt-4 flex-col gap-[15px]">
                    <slot />
                </main>
            </div>
        </div>
    </TooltipProvider>
</template>
