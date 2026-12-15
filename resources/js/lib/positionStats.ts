import type { PositionOffer, PositionPharmacy, PriceDate } from '@/types';

/** What the pharmacies asked for a position on one date. */
export type DateStats = {
    uploadId: number;
    /** Pharmacies that sold the position. */
    pharmacies: number;
    /** Of the pharmacies with prices that day, in percent. */
    share: number | null;
    min: number | null;
    avg: number | null;
    median: number | null;
    max: number | null;
};

/** A pharmacy's price for the position on one date, or why there is none. */
export type SupplierCell =
    | { kind: 'price'; price: number }
    | { kind: 'missing' }
    | { kind: 'no-upload' };

export type SupplierStatus = 'listed' | 'gone' | 'no-upload' | 'none';

/** Each pharmacy's cheapest price among the offers. */
export function cheapestPerPharmacy(
    offers: PositionOffer[],
): Map<number, number> {
    const cheapest = new Map<number, number>();

    for (const offer of offers) {
        const price = Number(offer.effective_price);
        const known = cheapest.get(offer.pharmacy_id);

        if (price > 0 && (known === undefined || price < known)) {
            cheapest.set(offer.pharmacy_id, price);
        }
    }

    return cheapest;
}

/**
 * Pharmacies, share and prices on every date. Prices are each pharmacy's cheapest offer, so one pharmacy
 * with three spellings of the drug counts once.
 *
 * @param pharmaciesTotal How many pharmacies the share is taken of on each date; null leaves the share out.
 */
export function statsPerDate(
    offers: PositionOffer[],
    dates: PriceDate[],
    pharmaciesTotal: (date: PriceDate) => number | null,
): DateStats[] {
    return dates.map((date) => {
        const dayOffers = offers.filter(
            (offer) => offer.upload_id === date.upload_id,
        );
        const pharmacies = new Set(dayOffers.map((offer) => offer.pharmacy_id))
            .size;
        const prices = [...cheapestPerPharmacy(dayOffers).values()].sort(
            (a, b) => a - b,
        );
        const total = pharmaciesTotal(date);

        return {
            uploadId: date.upload_id,
            pharmacies,
            share: total ? (100 * pharmacies) / total : null,
            min: prices[0] ?? null,
            max: prices.at(-1) ?? null,
            avg: prices.length
                ? prices.reduce((sum, price) => sum + price, 0) / prices.length
                : null,
            median: prices.length
                ? (prices[Math.floor((prices.length - 1) / 2)] +
                      prices[Math.floor(prices.length / 2)]) /
                  2
                : null,
        };
    });
}

/** A pharmacy's history for the position: its price on each date and where it stands on the last one. */
export function supplierHistory(
    pharmacy: PositionPharmacy,
    offers: PositionOffer[],
    dates: PriceDate[],
): { cells: SupplierCell[]; change: number | null; status: SupplierStatus } {
    const own = offers.filter((offer) => offer.pharmacy_id === pharmacy.id);

    const cells = dates.map((date): SupplierCell => {
        if (!pharmacy.upload_ids.includes(date.upload_id)) {
            return { kind: 'no-upload' };
        }

        const price = cheapestPerPharmacy(
            own.filter((offer) => offer.upload_id === date.upload_id),
        ).get(pharmacy.id);

        return price === undefined
            ? { kind: 'missing' }
            : { kind: 'price', price };
    });

    const first = cells[0];
    const last = cells.at(-1);
    const change =
        first?.kind === 'price' && last?.kind === 'price'
            ? (100 * (last.price - first.price)) / first.price
            : null;

    let status: SupplierStatus = 'none';

    if (last?.kind === 'no-upload') {
        status = 'no-upload';
    } else if (last?.kind === 'price') {
        status = 'listed';
    } else if (cells.some((cell) => cell.kind === 'price')) {
        status = 'gone';
    }

    return { cells, change, status };
}
