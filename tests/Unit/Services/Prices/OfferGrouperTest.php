<?php

use App\Enums\DosageForm;
use App\Models\PriceItem;
use App\Services\Prices\OfferGrouper;
use App\Services\Prices\Parsing\NameNormalizer;
use App\Services\Prices\PricePosition;
use Illuminate\Database\Eloquent\Collection;

/**
 * An offer as the repository returns it: normalized like on import, with its search score.
 */
function foundOffer(int $pharmacyId, string $name, float $price, float $score = 1.0, int $uploadId = 1): PriceItem
{
    static $id = 0;
    $normalized = (new NameNormalizer)->normalize($name);

    return (new PriceItem)->forceFill([
        'id' => ++$id,
        'price_upload_id' => $uploadId,
        'pharmacy_id' => $pharmacyId,
        'raw_name' => $name,
        'base_name' => $normalized->baseName,
        'dose' => $normalized->dose,
        'dosage_form' => $normalized->dosageForm,
        'pack_count' => $normalized->packCount,
        'price' => $price,
        'effective_price' => $price,
        'score' => $score,
    ]);
}

/**
 * @param  list<PriceItem>  $offers
 * @param  list<int>  $uploadIds
 * @return list<PricePosition>
 */
function groupOffers(array $offers, ?DosageForm $form = null, ?string $dose = null, array $uploadIds = [1]): array
{
    return (new OfferGrouper)->group(new Collection($offers), $uploadIds, $form, $dose);
}

/**
 * @param  list<PricePosition>  $positions
 * @return list<string>
 */
function variantKeys(array $positions): array
{
    return array_map(fn (PricePosition $position): string => $position->key(), $positions);
}

test('different doses and dosage forms of one drug are never compared', function () {
    $positions = groupOffers([
        foundOffer(1, 'Азитромицин таб 500мг №3', 12),
        foundOffer(2, 'Азитромицин Авексима 250 мг таб. №6', 9),
        foundOffer(3, 'Азитромицин Лек 200мг/5мл суспензия 200мл', 30),
        foundOffer(4, 'Азитромицин Сандоз 500мг таблетки №3', 13),
    ]);

    expect(variantKeys($positions))->toEqualCanonicalizing(['tablets|500мг|3', 'tablets|250мг|6', 'suspension|200мг 5мл 200мл|'])
        ->and($positions[0]->key())->toBe('tablets|500мг|3')
        ->and($positions[0]->offers->pluck('pharmacy_id')->all())->toBe([1, 4]);
});

test('a name without its form or dose joins the only variant it fits', function () {
    $positions = groupOffers([
        foundOffer(1, 'Азитромицин таб 500мг №3', 12),
        foundOffer(2, 'Азитромицин 500 мг. №3', 11),
        foundOffer(3, 'Азитромицин таб. №3', 14),
    ]);

    expect(variantKeys($positions))->toBe(['tablets|500мг|3'])
        ->and($positions[0]->offers->pluck('pharmacy_id')->all())->toBe([2, 1, 3]);
});

test('a name that fits several variants stays apart instead of being compared with the wrong one', function () {
    $positions = groupOffers([
        foundOffer(1, 'Азитромицин таб 500мг №6', 12),
        foundOffer(2, 'Азитромицин таб 250мг №6', 8),
        foundOffer(3, 'Азитромицин таб. №6', 5),
    ]);

    expect(variantKeys($positions))->toEqualCanonicalizing(['tablets|500мг|6', 'tablets|250мг|6', 'tablets||6']);
});

test('different pack sizes are never merged', function () {
    $positions = groupOffers([
        foundOffer(1, 'Цитрамон П №10', 2.6),
        foundOffer(2, 'Цитрамон-Боримед таб №6', 1.5),
    ]);

    expect(variantKeys($positions))->toBe(['tablets||6', '||10']);
});

test('a position keeps every offer of every upload cheapest first and counts each pharmacy once per upload', function () {
    [$position] = groupOffers([
        foundOffer(1, 'Цитрамон таб 240мг №6', 1.5, uploadId: 2),
        foundOffer(1, 'Цитрамон таб. №6', 1.1, uploadId: 2),
        foundOffer(2, 'Цитрамон таб 240мг №6', 1.35, uploadId: 2),
        foundOffer(1, 'Цитрамон таб 240мг №6', 1.4, uploadId: 1),
    ], uploadIds: [1, 2]);

    expect($position->offers->pluck('effective_price')->map(fn (mixed $price): float => (float) $price)->all())->toBe([1.1, 1.35, 1.4, 1.5])
        ->and($position->pharmaciesPerUpload())->toBe([1, 2])
        ->and($position->pharmaciesCount())->toBe(2)
        ->and($position->currentLowestPrice())->toBe('1.10')
        ->and($position->spellings())->toBe([
            ['name' => 'Цитрамон таб 240мг №6', 'offers_count' => 3],
            ['name' => 'Цитрамон таб. №6', 'offers_count' => 1],
        ])
        ->and($position->commonName())->toBe('Цитрамон таб 240мг №6');
});

test('a position sold only in older uploads has no current price', function () {
    [$position] = groupOffers([foundOffer(1, 'Цитрамон таб 240мг №6', 1.5, uploadId: 1)], uploadIds: [1, 2]);

    expect($position->pharmaciesPerUpload())->toBe([1, 0])
        ->and($position->currentLowestPrice())->toBeNull();
});

test('positions are ordered by relevance, then by how many pharmacies sell them now, then by pack size', function () {
    $positions = groupOffers([
        foundOffer(1, 'Аналгин таб 500мг №20', 3, score: 0.6),
        foundOffer(2, 'Аналгин таб 500мг №10', 2),
        foundOffer(3, 'Аналгин таб 500мг №6', 1.5),
        foundOffer(4, 'Аналгин таб 500мг №6', 1.4),
        foundOffer(5, 'Аналгин таб 500мг №4', 1),
    ]);

    expect(array_map(fn (PricePosition $position): ?int => $position->packCount, $positions))->toBe([6, 4, 10, 20]);
});

test('the form and dose named in the query leave out the other variants', function () {
    $offers = [
        foundOffer(1, 'Азитромицин таб 500мг №3', 12),
        foundOffer(2, 'Азитромицин Лек 200мг/5мл суспензия 200мл', 30),
        foundOffer(3, 'Азитромицин Авексима 250 мг таб. №6', 9),
    ];

    expect(variantKeys(groupOffers($offers, form: DosageForm::Suspension)))->toBe(['suspension|200мг 5мл 200мл|'])
        ->and(variantKeys(groupOffers($offers, dose: '500мг')))->toBe(['tablets|500мг|3']);
});

test('the drug name is what the names of a variant share', function () {
    [$group] = groupOffers([
        foundOffer(1, 'Азитромицин Сандоз 500мг таблетки №3', 13),
        foundOffer(2, 'Азитромицин Велфарм таб п/п/о 500мг №3', 12),
    ]);

    expect($group->drugName)->toBe('азитромицин');
});

test('the active ingredient is named only when most offers give it', function () {
    $offer = fn (int $pharmacyId, ?string $ingredient): PriceItem => foundOffer($pharmacyId, 'Энап таб 5мг №60', 30)
        ->forceFill(['active_ingredient' => $ingredient]);

    [$position] = groupOffers([$offer(1, 'эналаприл'), $offer(2, 'эналаприл'), $offer(3, null)]);
    [$noisy] = groupOffers([$offer(1, 'рус'), $offer(2, null), $offer(3, null)]);

    expect($position->activeIngredient())->toBe('эналаприл')
        ->and($noisy->activeIngredient())->toBeNull();
});
