import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export type UseKeyPharmaciesReturn = {
    isKey: (name: string | null | undefined) => boolean;
    keyFirst: <T>(items: T[], nameOf: (item: T) => string) => T[];
};

/** The pharmacies that matter most, from the page prop «keyPharmacies». Pharmacy names are unique. */
export function useKeyPharmacies(): UseKeyPharmaciesReturn {
    const page = usePage<{ keyPharmacies?: string[] }>();
    const names = computed(() => new Set(page.props.keyPharmacies ?? []));

    const isKey = (name: string | null | undefined): boolean =>
        name != null && names.value.has(name);

    /** The key pharmacies first; the order is otherwise kept. */
    const keyFirst = <T>(items: T[], nameOf: (item: T) => string): T[] => [
        ...items.filter((item) => isKey(nameOf(item))),
        ...items.filter((item) => !isKey(nameOf(item))),
    ];

    return { isKey, keyFirst };
}
