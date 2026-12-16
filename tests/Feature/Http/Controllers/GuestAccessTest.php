<?php

use App\Models\PriceUpload;

test('the site address leads guests to the login page', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

test('guests are sent to sign in instead of seeing prices', function (string $route) {
    $this->get(route($route, ['q' => 'цитрамон']))->assertRedirect(route('login'));
})->with([
    'cheapest-prices',
    'analytics.search',
    'analytics.bulk',
    'analytics.market',
    'analytics.trends',
    'analytics.assortment',
    'analytics.dictionary',
    'analytics.audit',
    'analytics.matches.index',
]);

test('guests cannot change how positions are matched', function () {
    $this->post(route('analytics.matches.store'))->assertRedirect(route('login'));
});

test('guests get no prices or drug names from the api', function () {
    offer(PriceUpload::factory()->active()->create(), 'Kamat', 'Цитрамон таб №6', 1.5);

    $this->getJson(route('api.v1.drug-suggestions', ['q' => 'ци']))
        ->assertUnauthorized()
        ->assertJsonMissingPath('data');
    $this->postJson(route('api.v1.bulk-price-matches'), ['items' => [['name' => 'Цитрамон таб №6']]])
        ->assertUnauthorized()
        ->assertJsonMissingPath('data');
});
