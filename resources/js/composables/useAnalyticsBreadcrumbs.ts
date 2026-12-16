import { setLayoutProps } from '@inertiajs/vue3';
import { watchEffect } from 'vue';
import { useTrans } from '@/composables/useTrans';
import { search } from '@/routes/analytics';
import type { BreadcrumbItem } from '@/types';

/** «Аналитика цен › Рынок» in the header of the admin panel for an analytics tab. */
export function useAnalyticsBreadcrumbs(
    tabTitleKey: string,
    href: BreadcrumbItem['href'],
): void {
    const { t } = useTrans();

    watchEffect(() => {
        setLayoutProps({
            breadcrumbs: [
                { title: t('analytics.title'), href: search() },
                { title: t(tabTitleKey), href },
            ],
        });
    });
}
