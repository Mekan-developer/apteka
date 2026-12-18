<?php

use App\Models\Pharmacy;
use App\Models\PriceUpload;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('signing in opens the first page of the role', function (string $role, string $route) {
    $user = User::factory()->create(['role' => $role]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('home'));
    $this->get(route('home'))->assertRedirect(route($route));
})->with([
    'employee' => ['employee', 'cheapest-prices'],
    'chief' => ['chief', 'price-uploads.index'],
    'admin' => ['admin', 'price-uploads.index'],
]);

test('an employee finds where a drug is cheaper', function () {
    offer(PriceUpload::factory()->active()->create(), 'Kamat', 'Цитрамон таб №6', 1.5);

    $this->actingAs(User::factory()->employee()->create())
        ->get(route('cheapest-prices', ['q' => 'цитрамон']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.can.managePrices', false)
            ->where('auth.can.editPrices', false)
            ->where('auth.can.manageAdmins', false)
        );
    $this->getJson(route('api.v1.drug-suggestions', ['q' => 'ци']))->assertOk()->assertJsonCount(1, 'data');
});

test('an employee opens nothing else', function (string $method, Closure $url) {
    $this->actingAs(User::factory()->employee()->create())->{$method}($url())->assertForbidden();
})->with([
    'price history' => ['get', fn () => route('price-history')],
    'price search' => ['get', fn () => route('analytics.search')],
    'bulk search' => ['get', fn () => route('analytics.bulk')],
    'bulk search api' => ['postJson', fn () => route('api.v1.bulk-price-matches')],
    'market' => ['get', fn () => route('analytics.market')],
    'trends' => ['get', fn () => route('analytics.trends')],
    'assortment' => ['get', fn () => route('analytics.assortment')],
    'dictionary' => ['get', fn () => route('analytics.dictionary')],
    'audit' => ['get', fn () => route('analytics.audit')],
    'doubtful matches' => ['get', fn () => route('analytics.matches.index')],
    'merging positions' => ['post', fn () => route('analytics.matches.store')],
    'price uploads' => ['get', fn () => route('price-uploads.index')],
    'uploading prices' => ['post', fn () => route('price-uploads.store')],
    'activating prices' => ['post', fn () => route('price-uploads.activate', PriceUpload::factory()->create())],
    'renaming prices' => ['patch', fn () => route('price-uploads.update', PriceUpload::factory()->create())],
    'deleting prices' => ['delete', fn () => route('price-uploads.destroy', PriceUpload::factory()->create())],
    'synonyms' => ['get', fn () => route('synonyms.index')],
    'adding a synonym' => ['post', fn () => route('synonyms.store')],
    'pharmacies' => ['get', fn () => route('pharmacies.index')],
    'marking a key pharmacy' => ['patch', fn () => route('pharmacies.toggle-key', Pharmacy::factory()->create())],
]);

test('a chief opens everything about prices', function (string $route) {
    $this->actingAs(User::factory()->chief()->create())
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.can.managePrices', true)
            ->where('auth.can.editPrices', false)
            ->where('auth.can.manageAdmins', false)
        );
})->with([
    'cheapest-prices',
    'price-history',
    'analytics.search',
    'analytics.bulk',
    'analytics.market',
    'analytics.trends',
    'analytics.assortment',
    'analytics.dictionary',
    'analytics.audit',
    'analytics.matches.index',
    'price-uploads.index',
    'synonyms.index',
    'pharmacies.index',
]);

test('a chief uses the bulk price search', function () {
    offer(PriceUpload::factory()->active()->create(), 'Kamat', 'Цитрамон таб №6', 1.5);

    $this->actingAs(User::factory()->chief()->create())
        ->postJson(route('api.v1.bulk-price-matches'), ['items' => [['name' => 'Цитрамон таб №6']]])
        ->assertOk();
});
