import { useDiscountLabel } from '@/composables/useDiscountLabel';
import { useTrans } from '@/composables/useTrans';
import { formatShortDate } from '@/lib/format';
import { notify } from '@/lib/notifier';
import type { XlsxCell } from '@/lib/spreadsheet';
import { downloadBlob, xlsxBlob } from '@/lib/spreadsheet';
import type { CheapestVariant, SearchOffer } from '@/types';

/** Characters Windows does not allow in a file name («амоксициллин 250мг/5мл»). */
const FORBIDDEN_IN_FILE_NAME = /[\\/:*?"<>|]+/g;

/**
 * Saves the found variants as an Excel file, one row per pharmacy. The page already holds everything
 * the file needs, so it is made in the browser.
 */
export function useCheapestPricesExport(): (
    query: string,
    variants: CheapestVariant[],
    pricesDate: string | null,
) => void {
    const { t } = useTrans();
    const discountLabel = useDiscountLabel();

    function discounts(offer: SearchOffer): string {
        return [
            ...(offer.goods_discount_percent
                ? [
                      discountLabel({
                          type: 'goods',
                          percent: offer.goods_discount_percent,
                      }),
                  ]
                : []),
            ...(offer.sheet_discounts ?? []).map((discount) =>
                discountLabel({
                    type: discount.type,
                    percent: discount.percent,
                    minSum: discount.min_sum,
                    conditional: discount.is_conditional,
                }),
            ),
        ].join('; ');
    }

    /** Each column: its heading, its width in Excel and its value. */
    function columns(
        date: string,
    ): [
        string,
        number,
        (variant: CheapestVariant, offer: SearchOffer) => XlsxCell,
    ][] {
        return [
            [t('search.col.drug'), 28, (variant) => variant.drug_name],
            [
                t('cheapest.filter.form'),
                14,
                (variant) => variant.dosage_form_label,
            ],
            [t('cheapest.filter.dose'), 18, (variant) => variant.dose_label],
            [t('cheapest.filter.pack'), 13, (variant) => variant.pack_count],
            [t('cheapest.export.place'), 9, (_, offer) => offer.place],
            [
                t('search.col.pharmacy'),
                24,
                (_, offer) => offer.pharmacy?.name ?? null,
            ],
            [
                t('cheapest.export.price'),
                12,
                (_, offer) => Number(offer.effective_price),
            ],
            [
                t('cheapest.export.dearer'),
                18,
                (_, offer) => Number(offer.price_difference ?? 0),
            ],
            [
                t('cheapest.export.full_price'),
                22,
                (_, offer) => Number(offer.price),
            ],
            [t('search.col.discounts'), 36, (_, offer) => discounts(offer)],
            [t('search.col.original'), 50, (_, offer) => offer.raw_name],
            [
                t('search.col.manufacturer'),
                28,
                (_, offer) => offer.manufacturer,
            ],
            [
                t('cheapest.export.phones'),
                36,
                (_, offer) =>
                    (offer.pharmacy?.phones ?? [])
                        .map((phone) => phone.display)
                        .join(', '),
            ],
            [
                t('cheapest.address'),
                36,
                (_, offer) => offer.pharmacy?.address ?? null,
            ],
            [
                t('cheapest.export.pharmacies'),
                22,
                (variant) => variant.pharmacies_count,
            ],
            [t('cheapest.export.date'), 14, () => date],
        ];
    }

    return (query, variants, pricesDate) => {
        // Browsers have no Turkmen dates and would fall back to their own order («10/26/2026»).
        const date = formatShortDate(pricesDate, 'ru');
        const table = columns(date);
        const name = `${query} ${date}`
            .replace(FORBIDDEN_IN_FILE_NAME, ' ')
            .trim();

        downloadBlob(
            `${name}.xlsx`,
            xlsxBlob(
                t('cheapest.export.sheet'),
                [
                    table.map(([heading]) => heading),
                    ...variants.flatMap((variant) =>
                        variant.offers.map((offer) =>
                            table.map(([, , value]) => value(variant, offer)),
                        ),
                    ),
                ],
                table.map(([, width]) => width),
            ),
        );
        notify.success(t('analytics.exported'));
    };
}
