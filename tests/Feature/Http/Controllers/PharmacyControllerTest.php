<?php

use App\Models\Pharmacy;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('admins see every pharmacy, the key ones first', function () {
    Pharmacy::factory()->create(['name' => 'Akrap']);
    Pharmacy::factory()->key()->create(['name' => 'MGA']);

    $this->actingAs(User::factory()->create())
        ->get(route('pharmacies.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('pharmacies/Index')
            ->has('pharmacies', 2)
            ->where('pharmacies.0.name', 'MGA')
            ->where('pharmacies.0.is_key', true)
            ->where('pharmacies.1.name', 'Akrap')
            ->where('pharmacies.1.is_key', false)
        );
});

test('guests can neither see the list nor change the mark', function () {
    $pharmacy = Pharmacy::factory()->create();

    $this->get(route('pharmacies.index'))->assertRedirect(route('login'));
    $this->patch(route('pharmacies.toggle-key', $pharmacy))->assertRedirect(route('login'));

    expect($pharmacy->refresh()->is_key)->toBeFalse();
});

test('an admin marks a pharmacy as key and takes the mark away', function () {
    $pharmacy = Pharmacy::factory()->create(['name' => 'MGA']);
    $this->actingAs(User::factory()->create());

    $this->patch(route('pharmacies.toggle-key', $pharmacy))
        ->assertRedirect(route('pharmacies.index'))
        ->assertSessionHas('notify', ['type' => 'success', 'message' => 'Аптека «MGA» отмечена как ключевая.']);
    expect($pharmacy->refresh()->is_key)->toBeTrue();

    $this->patch(route('pharmacies.toggle-key', $pharmacy))
        ->assertSessionHas('notify', ['type' => 'success', 'message' => 'Аптека «MGA» больше не ключевая.']);
    expect($pharmacy->refresh()->is_key)->toBeFalse();
});

test('the pages get the key pharmacies and a changed mark shows right away', function (string $route) {
    $pharmacy = Pharmacy::factory()->key()->create(['name' => 'MGA']);
    Pharmacy::factory()->create(['name' => 'M YOL ant']);
    $this->actingAs(User::factory()->create());

    $this->get(route($route))->assertInertia(fn (Assert $page) => $page->where('keyPharmacies', ['MGA']));

    $pharmacy->forceFill(['is_key' => false])->save();

    $this->get(route($route))->assertInertia(fn (Assert $page) => $page->where('keyPharmacies', []));
})->with(['cheapest-prices', 'analytics.search', 'analytics.bulk', 'analytics.market', 'analytics.assortment', 'analytics.audit']);

test('the price history marks the key pharmacies too', function () {
    Pharmacy::factory()->key()->create(['name' => 'MGA']);

    $this->actingAs(User::factory()->create())
        ->get(route('price-history'))
        ->assertInertia(fn (Assert $page) => $page->where('keyPharmacies', ['MGA']));
});
