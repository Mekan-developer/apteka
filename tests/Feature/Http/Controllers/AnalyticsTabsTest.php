<?php

use App\Models\Pharmacy;
use App\Models\PriceUpload;
use App\Models\PriceUploadSheet;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Two published dates: a week ago and now. Цитрамон lost a pharmacy and got dearer,
 * Энап disappeared, Анальгин is new; HayyrlyDerman is our own price list.
 *
 * @return array{0: PriceUpload, 1: PriceUpload}
 */
function twoPriceDates(): array
{
    $before = PriceUpload::factory()->archived()->create(['activated_at' => now()->subWeek()]);
    offer($before, 'Kamat', 'Цитрамон таб №6', 1.4);
    offer($before, 'Gumry', 'Цитрамон таб №6', 1.0);
    offer($before, 'Kamat', 'Энап таб 10мг №20', 5.0);
    offer($before, 'HayyrlyDerman', 'Цитрамон таб №6', 1.3);

    $now = PriceUpload::factory()->active()->create();
    offer($now, 'Kamat', 'Цитрамон таб №6', 1.5);
    offer($now, 'Gumry', 'Анальгин таб 500мг №10', 3.0);
    offer($now, 'HayyrlyDerman', 'Цитрамон таб №6', 1.2);

    return [$before, $now];
}

test('every public analytics tab opens without signing in and shares the compared dates', function (string $route, string $component) {
    [$before, $now] = twoPriceDates();

    $this->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('overview.dates', fn ($dates): bool => collect($dates)->pluck('upload_id')->all() === [$before->id, $now->id])
            ->where('auth.can.managePrices', false)
        );
})->with([
    'bulk' => ['analytics.bulk', 'analytics/Bulk'],
    'market' => ['analytics.market', 'analytics/Market'],
    'trends' => ['analytics.trends', 'analytics/Trends'],
    'assortment' => ['analytics.assortment', 'analytics/Assortment'],
    'dictionary' => ['analytics.dictionary', 'analytics/Dictionary'],
    'audit' => ['analytics.audit', 'analytics/Audit'],
]);

test('the tabs open with no prices published yet', function (string $route) {
    $this->get(route($route))->assertOk();
})->with(['analytics.bulk', 'analytics.market', 'analytics.trends', 'analytics.assortment', 'analytics.dictionary', 'analytics.audit']);

test('the market tab shows the drugs that disappeared between the last two dates by default', function () {
    twoPriceDates();

    $this->get(route('analytics.market'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.mode', 'gone')
            ->where('ownPharmacy', 'HayyrlyDerman')
            ->where('counts.gone', 1)
            ->where('counts.new', 1)
            ->has('rows.data', 1)
            ->where('rows.data.0.drug.drug_name', 'Энап')
            ->where('rows.data.0.sources', [1, 0])
            ->where('rows.data.0.lost.0.pharmacy', 'Kamat')
        );
});

test('the market tab leaves our own price list out of the market and shows it apart', function () {
    twoPriceDates();

    $this->get(route('analytics.market', ['mode' => 'reduced']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.drug.drug_name', 'Цитрамон')
            ->where('rows.data.0.sources', [2, 1])
            ->where('rows.data.0.prices', [1, 1.5])
            ->where('rows.data.0.price_change', 0.5)
            ->where('rows.data.0.own_prices', [1.3, 1.2])
        );
});

test('the market tab narrows to the drugs we sell', function () {
    twoPriceDates();

    $this->get(route('analytics.market', ['mode' => 'all', 'own' => 'yes']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.drug.drug_name', 'Цитрамон')
        );
});

test('the market tab exports every row on a partial reload only', function () {
    twoPriceDates();

    $this->get(route('analytics.market', ['mode' => 'all']))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('export')
            ->reloadOnly('export', fn (Assert $reload) => $reload->has('export', 3))
        );
});

test('the market filters are validated', function () {
    $this->get(route('analytics.market', ['mode' => 'cheapest', 'metric' => 'sum', 'min_sources' => 0]))
        ->assertSessionHasErrors(['mode', 'metric', 'min_sources']);
});

test('the trends tab counts the price lists, ours included, listing each drug on every date', function () {
    twoPriceDates();

    $this->get(route('analytics.trends', ['common' => 0]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.rows', 3)
            ->where('summary.grew', 1)
            ->where('summary.shrank', 2)
            ->where('rows.data', fn ($rows): bool => collect($rows)->firstWhere('drug.drug_name', 'Цитрамон')['sources'] === [3, 2])
        );

    $this->get(route('analytics.trends', ['common' => 0, 'direction' => 'new']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.drug.name', 'Анальгин таб 500мг №10')
        );
});

test('the trends filters are validated', function () {
    $this->get(route('analytics.trends', ['direction' => 'sideways']))
        ->assertSessionHasErrors('direction');
});

test('the assortment tab compares a supplier with our own prices', function () {
    twoPriceDates();
    $kamat = Pharmacy::query()->where('name', 'Kamat')->sole();

    $this->get(route('analytics.assortment', ['pharmacy' => $kamat->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('report.pharmacy_name', 'Kamat')
            ->where('report.comparable', true)
            ->where('report.counts.gone', 1)
            ->where('report.counts.price', 1)
            ->where('rows.data', fn ($rows): bool => collect($rows)->firstWhere('drug.drug_name', 'Цитрамон')['difference'] === 0.3)
        );

    $this->get(route('analytics.assortment', ['pharmacy' => $kamat->id, 'change' => 'gone']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.change', 'gone')
            ->where('rows.data.0.drug.drug_name', 'Энап')
        );
});

test('the assortment filters are validated', function () {
    $this->get(route('analytics.assortment', ['change' => 'cheaper']))
        ->assertSessionHasErrors('change');
});

test('the dictionary finds a drug with the names the price sheets give it', function () {
    twoPriceDates();

    $this->get(route('analytics.dictionary', ['q' => 'цитрамон']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.spellings', ['Цитрамон таб №6'])
            ->where('rows.data.0.sources_now', 2)
            ->where('rows.data.0.drug.search.q', 'цитрамон')
        );
});

test('the audit tab lists how every sheet of the compared dates was read', function () {
    [, $now] = twoPriceDates();
    PriceUploadSheet::factory()->for($now)->create(['sheet_name' => 'Kamat']);

    $this->get(route('analytics.audit'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('sheets', 1)
            ->where('sheets.0.sheet_name', 'Kamat')
            ->where("files.{$now->id}", $now->original_filename)
        );
});

test('signed-in admins see the matches tab, guests are sent to sign in', function () {
    $this->get(route('analytics.matches.index'))->assertRedirect(route('login'));
    $this->post(route('analytics.matches.store'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('analytics.matches.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('analytics/Matches')
            ->where('auth.can.managePrices', true)
        );
});

test('the assortment tab lists the key suppliers first and opens the first of them', function () {
    twoPriceDates();
    $key = Pharmacy::query()->where('name', 'Kamat')->sole();
    $key->forceFill(['is_key' => true])->save();

    $this->get(route('analytics.assortment'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('suppliers', fn ($suppliers): bool => collect($suppliers)->pluck('name')->all() === ['Kamat', 'Gumry', 'HayyrlyDerman'])
            ->where('filters.pharmacy', $key->id)
        );
});
