<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { useTrans } from '@/composables/useTrans';
import { formatNumber } from '@/lib/format';
import type { PaginatedRows } from '@/types';

const props = defineProps<{
    rows: PaginatedRows<unknown>;
    /** The element to bring into view after turning the page. */
    anchor: string;
}>();

const { t, locale } = useTrans();

function go(url: string | null): void {
    if (url === null) {
        return;
    }

    router.visit(url, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () =>
            document
                .getElementById(props.anchor)
                ?.scrollIntoView({ behavior: 'smooth', block: 'start' }),
    });
}
</script>

<template>
    <nav
        :aria-label="t('analytics.pager.label')"
        class="mt-3 flex flex-wrap items-center gap-3"
    >
        <button
            type="button"
            class="analytics-button"
            :disabled="rows.links.prev === null"
            @click="go(rows.links.prev)"
        >
            {{ t('analytics.pager.prev') }}
        </button>
        <small class="text-muted-foreground tabular-nums">
            {{
                t('analytics.pager.status', {
                    total: formatNumber(rows.meta.total, locale()),
                    page: rows.meta.current_page,
                    pages: rows.meta.last_page,
                })
            }}
        </small>
        <button
            type="button"
            class="analytics-button"
            :disabled="rows.links.next === null"
            @click="go(rows.links.next)"
        >
            {{ t('analytics.pager.next') }}
        </button>
    </nav>
</template>
