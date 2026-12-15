import { router } from '@inertiajs/vue3';
import type { Ref } from 'vue';
import { ref } from 'vue';
import { useTrans } from '@/composables/useTrans';
import type { CsvCell } from '@/lib/csv';
import { downloadCsv } from '@/lib/csv';
import { notify } from '@/lib/notifier';

export type UseAnalyticsExportReturn = {
    exporting: Ref<boolean>;
    download: () => void;
};

/**
 * Every row of a tab, not just its page, arrives as the optional «export» prop of the same
 * address and is saved as CSV for Excel.
 */
export function useAnalyticsExport<T>(
    filename: () => string,
    rows: (all: T[]) => CsvCell[][],
): UseAnalyticsExportReturn {
    const { t } = useTrans();
    const exporting = ref(false);

    function download(): void {
        router.reload({
            only: ['export'],
            onStart: () => {
                exporting.value = true;
            },
            onFinish: () => {
                exporting.value = false;
            },
            onSuccess: (page) => {
                downloadCsv(filename(), rows((page.props.export ?? []) as T[]));
                notify.success(t('analytics.exported'));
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

    return { exporting, download };
}
