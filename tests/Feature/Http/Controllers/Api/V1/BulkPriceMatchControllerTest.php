<?php

use App\Models\PriceUpload;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    $before = PriceUpload::factory()->archived()->create(['activated_at' => now()->subWeek()]);
    offer($before, 'Old', 'Энап таб 5мг №60', 10.0);

    $now = PriceUpload::factory()->active()->create();
    offer($now, 'Kamat', 'Энап таб 5мг №60', 35.2);
    offer($now, 'Comuc', 'Энап таб 5мг №60', 33.9);
    offer($now, 'HayyrlyDerman', 'Энап таб 5мг №60', 30.0);
    offer($now, 'Kamat', 'Энап таб 10мг №20', 20.0);
    offer($now, 'Kamat', 'Энап таб 20мг №20', 25.0);
});

test('every line gets the lowest price of the last date from another pharmacy, in the order of the list', function () {
    $this->postJson(route('api.v1.bulk-price-matches'), ['items' => [
        ['name' => 'Энап 5 мг таб №60'],
        ['name' => 'Неизвестный препарат'],
    ]])
        ->assertOk()
        ->assertJsonPath('data.0.status', 'found')
        ->assertJsonPath('data.0.reason', 'dictionary')
        ->assertJsonPath('data.0.best.price', '33.90')
        ->assertJsonPath('data.0.best.pharmacy', 'Comuc')
        ->assertJsonPath('data.0.own_price', 30)
        ->assertJsonPath('data.0.sources_with_price', 2)
        ->assertJsonPath('data.1.status', 'missing')
        ->assertJsonPath('data.1.reason', 'not_found')
        ->assertJsonPath('message', __('messages.bulk_prices_found', ['found' => 1, 'total' => 2]));
});

test('our own price list takes part when asked', function () {
    $this->postJson(route('api.v1.bulk-price-matches'), ['items' => [['name' => 'Энап 5 мг таб №60']], 'include_own' => true])
        ->assertJsonPath('data.0.best.pharmacy', 'HayyrlyDerman');
});

test('a line that fits several drugs waits for a choice, and the choice prices it', function () {
    $response = $this->postJson(route('api.v1.bulk-price-matches'), ['items' => [['name' => 'Энап таб']]])
        ->assertJsonPath('data.0.status', 'review')
        ->assertJsonPath('data.0.reason', 'choose')
        ->assertJsonPath('data.0.best', null);

    $candidates = collect($response->json('data.0.candidates'));
    expect($candidates)->toHaveCount(3);
    $tenMg = $candidates->firstWhere('lowest_price', 20)['drug']['id'];

    $this->postJson(route('api.v1.bulk-price-matches'), ['items' => [['name' => 'Энап таб', 'choice' => $tenMg]]])
        ->assertJsonPath('data.0.status', 'found')
        ->assertJsonPath('data.0.reason', 'manual')
        ->assertJsonPath('data.0.best.price', '20.00');
});

test('the list is validated and limited per request', function () {
    config(['prices.analytics.bulk_max_names' => 2]);

    $this->postJson(route('api.v1.bulk-price-matches'), ['items' => [['name' => 'а'], ['name' => 'б'], ['name' => 'в']]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items');

    $this->postJson(route('api.v1.bulk-price-matches'), ['items' => [['name' => '']]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items.0.name');
});
