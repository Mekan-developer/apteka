<?php

use App\Enums\PriceUploadStatus;
use App\Models\DiscountRule;
use App\Models\Pharmacy;
use App\Models\PriceUpload;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('the page opens empty', function () {
    $this->get(route('cheapest-prices'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cheapest-prices/Index')
            ->where('query', '')
            ->where('result.variants', [])
            ->where('pricesDate', null)
        );
});

test('offers are grouped by pack size because only the same pack can be compared', function () {
    $upload = PriceUpload::factory()->active()->create();
    offer($upload, 'Kamat', 'Цитрамон П №10', 2.6);
    offer($upload, 'Gumry', 'Цитрамон-Боримед таб №6', 1.5);

    $this->get(route('cheapest-prices', ['q' => 'цитрамон']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('result.variants', 2)
            ->where('result.variants.0.pack_count', 6)
            ->where('result.variants.0.offers.0.price', '1.50')
            ->where('result.variants.1.pack_count', 10)
            ->where('result.variants.1.offers.0.price', '2.60')
        );
});

test('each variant shows the three cheapest pharmacies, cheapest first, with one offer per pharmacy', function () {
    $upload = PriceUpload::factory()->active()->create();
    offer($upload, 'Kamat', 'Цитрамон-Боримед таб №6', 1.5);
    offer($upload, 'Kamat', 'ЦИТРАМОН-П (бумажном/упаковке) таблетки № 6', 1.1);
    offer($upload, 'ASDS', 'Цитрамон - Боримед таблетки 200мг №6 Беларусь', 1.2);
    offer($upload, 'Gumry', 'Цитрамон таб №6', 2.0);
    offer($upload, 'Enejan', 'Цитрамон таб №6', 1.8);

    $this->get(route('cheapest-prices', ['q' => 'цитрамон']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('result.variants', 1)
            ->has('result.variants.0.offers', 3)
            ->where('result.variants.0.offers.0.pharmacy.name', 'Kamat')
            ->where('result.variants.0.offers.0.price', '1.10')
            ->where('result.variants.0.offers.0.place', 1)
            ->where('result.variants.0.offers.1.pharmacy.name', 'ASDS')
            ->where('result.variants.0.offers.2.pharmacy.name', 'Enejan')
            ->where('result.variants.0.offers.2.place', 3)
        );
});

test('offers are ranked by the price after an unconditional discount and carry the sheet discount notes', function () {
    $upload = PriceUpload::factory()->active()->create();
    offer($upload, 'Rahmet', 'Бетасерк 16мг таб №30', 100, ['effective_price' => 90]);
    offer($upload, 'Ashgabat', 'Бетасерк 16мг таб №30', 96);
    $ashgabat = Pharmacy::query()->where('name', 'Ashgabat')->sole();
    DiscountRule::factory()->price()->for($upload)->for($ashgabat)->create([
        'min_sum' => 10000,
        'is_conditional' => true,
        'raw_text' => 'От суммы выше 10тыс манат финансовая скидка 5% на все',
    ]);

    $this->get(route('cheapest-prices', ['q' => 'бетасерк']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('result.variants.0.offers.0.pharmacy.name', 'Rahmet')
            ->where('result.variants.0.offers.0.effective_price', '90.00')
            ->where('result.variants.0.offers.0.price', '100.00')
            ->where('result.variants.0.offers.1.pharmacy.name', 'Ashgabat')
            ->where('result.variants.0.offers.1.sheet_discounts.0.min_sum', '10000.00')
            ->where('result.variants.0.offers.0.sheet_discounts', [])
        );
});

test('an offer names the countries of its manufacturer', function () {
    $upload = PriceUpload::factory()->active()->create();
    offer($upload, 'M YOL', 'Анальгин таб 500мг №10', 3.15, ['manufacturer' => 'БЗМП, БЕЛАРУСЬ']);
    offer($upload, 'TUT', 'Анальгин таб 500мг №10', 3.2, ['manufacturer' => null]);

    $this->get(route('cheapest-prices', ['q' => 'анальгин']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('result.variants.0.offers.0.manufacturer', 'БЗМП, БЕЛАРУСЬ')
            ->where('result.variants.0.offers.0.manufacturer_countries', ['BY'])
            ->where('result.variants.0.offers.1.manufacturer_countries', [])
        );
});

test('only the active upload is searched', function () {
    offer(PriceUpload::factory()->archived()->create(), 'Old', 'Цитрамон таб №6', 0.5);
    offer(PriceUpload::factory()->create(['status' => PriceUploadStatus::NeedsReview]), 'Next', 'Цитрамон таб №6', 0.7);
    offer(PriceUpload::factory()->active()->create(), 'Kamat', 'Цитрамон таб №6', 1.5);

    $this->get(route('cheapest-prices', ['q' => 'цитрамон']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('result.variants.0.offers', 1)
            ->where('result.variants.0.offers.0.pharmacy.name', 'Kamat')
        );
});

test('a pack size in the query narrows the search to that pack', function () {
    $upload = PriceUpload::factory()->active()->create();
    offer($upload, 'Kamat', 'Цитрамон П №10', 2.6);
    offer($upload, 'Gumry', 'Цитрамон таб №6', 1.5);

    $this->get(route('cheapest-prices', ['q' => 'цитрамон №10']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('result.variants', 1)
            ->where('result.variants.0.pack_count', 10)
        );
});

test('a search that finds nothing suggests close product names', function () {
    config(['prices.search.similarity_threshold' => 0.95]);
    $upload = PriceUpload::factory()->active()->create();
    offer($upload, 'Kamat', 'Аспирин таб 500мг №10', 5);

    $this->get(route('cheapest-prices', ['q' => 'аспирн']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('result.variants', [])
            ->where('suggestions', ['аспирин'])
        );
});

test('nothing is searched before prices are published', function () {
    offer(PriceUpload::factory()->create(['status' => PriceUploadStatus::NeedsReview]), 'Kamat', 'Цитрамон таб №6', 1.5);

    $this->get(route('cheapest-prices', ['q' => 'цитрамон']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('pricesDate', null)
            ->where('result.variants', [])
            ->where('suggestions', [])
        );
});

test('variants of a drug with another dose or dosage form are separate variants with readable labels', function () {
    $upload = PriceUpload::factory()->active()->create();
    offer($upload, 'Kamat', 'Азитромицин таб 500мг №3', 12);
    offer($upload, 'ASDS', 'Азитромицин Сандоз 500мг таблетки №3', 13);
    offer($upload, 'Gumry', 'Азитромицин Лек 200мг/5мл суспензия 200мл', 30);

    $this->get(route('cheapest-prices', ['q' => 'азитромицин']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('result.variants', 2)
            ->where('result.variants.0.drug_name', 'Азитромицин')
            ->where('result.variants.0.dosage_form_label', 'таблетки')
            ->where('result.variants.0.dose_label', '500 мг')
            ->where('result.variants.0.pack_count', 3)
            ->where('result.variants.0.pharmacies_count', 2)
            ->where('result.variants.0.offers.1.price_difference', '1.00')
            ->where('result.variants.1.dosage_form_label', 'суспензия')
            ->where('result.variants.1.dose_label', '200 мг, 5 мл, 200 мл')
            ->where('result.summary', ['variants_count' => 2, 'pharmacies_count' => 3, 'lowest_price' => '12.00'])
            ->where('result.corrected_to', null)
        );
});

test('a dosage form named in the query shows only that form', function () {
    $upload = PriceUpload::factory()->active()->create();
    offer($upload, 'Kamat', 'Азитромицин таб 500мг №3', 12);
    offer($upload, 'Gumry', 'Азитромицин Лек 200мг/5мл суспензия 200мл', 30);

    $this->get(route('cheapest-prices', ['q' => 'азитромицин суспензия']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('result.variants', 1)
            ->where('result.variants.0.dosage_form', 'suspension')
        );
});

test('a misspelt query says which drug the results are for', function () {
    $upload = PriceUpload::factory()->active()->create();
    offer($upload, 'ASDS', 'Анальгин таб 500мг №10 Беларусь', 3.1);

    $this->get(route('cheapest-prices', ['q' => 'анолгин']))
        ->assertInertia(fn (Assert $page) => $page->where('result.corrected_to', 'Аналгин'));
});

test('the empty search page tells how many pharmacies the prices cover and offers popular queries', function () {
    $upload = PriceUpload::factory()->active()->create(['activated_at' => now()->subDays(2)]);
    offer($upload, 'Kamat', 'Цитрамон таб №6', 1.5);
    offer($upload, 'ASDS', 'Цитрамон таб №6', 1.4);
    offer($upload, 'ASDS', 'Аналгин таб №10', 2.1);

    $this->get(route('cheapest-prices'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('pharmaciesCount', 2)
            ->where('pricesStale', false)
            ->where('minQueryLength', 2)
            ->where('popularQueries', config('prices.search.popular'))
            ->where('result.summary', null)
        );
});

test('prices published more than a week ago are flagged as stale', function () {
    PriceUpload::factory()->active()->create(['activated_at' => now()->subDays(8)]);

    $this->get(route('cheapest-prices'))->assertInertia(fn (Assert $page) => $page->where('pricesStale', true));
});

test('each offer shows the pharmacy phones in one format and its address', function () {
    $upload = PriceUpload::factory()->active()->create();
    Pharmacy::factory()->create(['name' => 'Altyn Dag', 'phones' => ['+99312229830', '+99365974444'], 'address' => 'ул. Огузхан, дом 106']);
    offer($upload, 'Altyn Dag', 'Цитрамон таб №6', 1.5);

    $this->get(route('cheapest-prices', ['q' => 'цитрамон']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('result.variants.0.offers.0.pharmacy', [
                'name' => 'Altyn Dag',
                'phones' => [
                    ['display' => '+993 12 22 98 30', 'dial' => '+99312229830'],
                    ['display' => '+993 65 97 44 44', 'dial' => '+99365974444'],
                ],
                'address' => 'ул. Огузхан, дом 106',
            ])
        );
});
