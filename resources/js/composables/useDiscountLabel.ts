import { useTrans } from '@/composables/useTrans';
import { formatSum } from '@/lib/format';

export type Discount = {
    /** A price discount lowers the price; a goods discount is extra goods for free. */
    type: 'price' | 'goods';
    percent: string | number;
    minSum?: string | null;
    conditional?: boolean;
};

/** A discount in a few words: «−5% при заказе от 10 000 ман». */
export function useDiscountLabel(): (discount: Discount) => string {
    const { t, locale } = useTrans();

    return ({ type, percent: value, minSum, conditional }) => {
        const percent = Number(value);

        if (minSum) {
            return t(`search.discount.${type}_from_sum`, {
                percent,
                sum: formatSum(minSum, locale()),
            });
        }

        if (conditional) {
            return t(`search.discount.${type}_conditional`, { percent });
        }

        return t(`search.discount.${type}`, { percent });
    };
}
