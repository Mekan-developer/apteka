import { router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import type { Reactive, Ref } from 'vue';
import { reactive, ref } from 'vue';
import { useTrans } from '@/composables/useTrans';
import { notify } from '@/lib/notifier';

type FilterValue = string | number | boolean | null;

export type UseAnalyticsFiltersReturn<T extends Record<string, FilterValue>> = {
    /** The filters as the visitor edits them. */
    filters: Reactive<T>;
    /** Whether the page is being recalculated with the filters. */
    applying: Ref<boolean>;
    /** Reload the page with the filters, from its first page. */
    apply: () => void;
    /** The same, a moment after the last keystroke. */
    applySoon: () => void;
};

/**
 * The filters of an analytics tab live in the query string, so a filtered tab can be shared
 * and the back button undoes a filter. Booleans travel as 1 / 0 and empty values are left out.
 */
export function useAnalyticsFilters<T extends Record<string, FilterValue>>(
    initial: () => T,
): UseAnalyticsFiltersReturn<T> {
    const { t } = useTrans();
    const filters = reactive({ ...initial() }) as Reactive<T>;
    const applying = ref(false);

    function query(): Record<string, string | number> {
        return Object.fromEntries(
            Object.entries(filters)
                .filter(([, value]) => value !== null && value !== '')
                .map(([name, value]) => [
                    name,
                    typeof value === 'boolean'
                        ? Number(value)
                        : (value as string | number),
                ]),
        );
    }

    function apply(): void {
        router.get(window.location.pathname, query(), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => {
                applying.value = true;
            },
            onFinish: () => {
                applying.value = false;
            },
            onSuccess: (page) => {
                Object.assign(filters, page.props.filters as T);
            },
            onNetworkError: () => {
                notify.error(t('analytics.error'));

                return false;
            },
            onHttpException: () => {
                notify.error(t('analytics.error'));

                return false;
            },
        });
    }

    return { filters, applying, apply, applySoon: useDebounceFn(apply, 400) };
}
