<?php

use App\Models\DiscountRule;
use App\Models\PriceUpload;
use App\Models\User;
use App\Services\Analytics\PriceCatalogueService;
use Inertia\Testing\AssertableInertia as Assert;

test('admins correct the price and the name of a found product', function (User $user) {
    $item = offer(PriceUpload::factory()->active()->create(), 'Sag aman', 'Анальгин таб 500мг №10', 120);

    $this->actingAs($user)
        ->from(route('cheapest-prices', ['q' => 'анальгин']))
        ->patch(route('price-items.update', $item), ['raw_name' => 'Анальгин Форте таб 500мг №20', 'price' => '12,50'])
        ->assertRedirect(route('cheapest-prices', ['q' => 'анальгин']))
        ->assertSessionHas('notify', ['type' => 'success', 'message' => 'Изменения сохранены: «Анальгин Форте таб 500мг №20».']);

    $this->get(route('cheapest-prices', ['q' => 'анальгин форте']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.can.editPrices', true)
            ->where('result.variants.0.pack_count', 20)
            ->where('result.variants.0.offers.0.raw_name', 'Анальгин Форте таб 500мг №20')
            ->where('result.variants.0.offers.0.effective_price', '12.50')
            ->where('result.variants.0.offers.0.price', '12.50')
        );
})->with([
    'admin' => fn () => User::factory()->create(),
    'super admin' => fn () => User::factory()->superAdmin()->create(),
]);

test('the other roles and guests do not correct prices', function () {
    $item = offer(PriceUpload::factory()->active()->create(), 'Kamat', 'Цитрамон таб №6', 1.5);
    $changes = ['raw_name' => 'Аспирин', 'price' => '9'];

    $this->patch(route('price-items.update', $item), $changes)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->chief()->create())->patch(route('price-items.update', $item), $changes)->assertForbidden();
    $this->actingAs(User::factory()->employee()->create())->patch(route('price-items.update', $item), $changes)->assertForbidden();

    expect($item->refresh()->raw_name)->toBe('Цитрамон таб №6')->and($item->price)->toBe('1.50');
});

test('a corrected price is final: the discount of the sheet does not lower it again', function () {
    $upload = PriceUpload::factory()->active()->create();
    $item = offer($upload, 'Rahmet', 'Бетасерк 16мг таб №30', 100, ['price_discounted' => 90, 'effective_price' => 90]);
    DiscountRule::factory()->price()->for($upload)->for($item->pharmacy)->create();

    $this->actingAs(User::factory()->create())
        ->patch(route('price-items.update', $item), ['raw_name' => $item->raw_name, 'price' => "1\u{A0}250,5"]);

    expect($item->refresh())
        ->price->toBe('1250.50')
        ->price_discounted->toBeNull()
        ->effective_price->toBe('1250.50');
});

test('correcting only the name keeps the full price and the discount', function () {
    $item = offer(PriceUpload::factory()->active()->create(), 'Rahmet', 'Бетасерк таб №30', 100, ['price_discounted' => 90, 'effective_price' => 90]);

    $this->actingAs(User::factory()->create())
        ->patch(route('price-items.update', $item), ['raw_name' => "Бетасерк 16мг\n таб №30", 'price' => '90,00']);

    expect($item->refresh())
        ->raw_name->toBe('Бетасерк 16мг таб №30')
        ->dose->toBe('16мг')
        ->price->toBe('100.00')
        ->price_discounted->toBe('90.00')
        ->effective_price->toBe('90.00');
});

test('the cached analytics follow a corrected price', function () {
    $item = offer(PriceUpload::factory()->active()->create(), 'Kamat', 'Цитрамон таб №6', 1.5);
    $lowestPrices = function (): array {
        $this->app->forgetScopedInstances();
        $groups = app()->make(PriceCatalogueService::class)->catalogue()->groups;

        return array_values(array_merge(...array_values(reset($groups)->prices)));
    };

    expect($lowestPrices())->toBe([1.5]);

    $this->travel(1)->minutes();
    $this->actingAs(User::factory()->create())
        ->patch(route('price-items.update', $item), ['raw_name' => $item->raw_name, 'price' => '2']);

    expect($lowestPrices())->toBe([2.0]);
});

test('wrong values are refused with a clear message', function (array $changes, array $errors) {
    $item = offer(PriceUpload::factory()->active()->create(), 'Kamat', 'Цитрамон таб №6', 1.5);

    $this->actingAs(User::factory()->create())
        ->patch(route('price-items.update', $item), ['raw_name' => 'Цитрамон', 'price' => '2', ...$changes])
        ->assertSessionHasErrors($errors);

    expect($item->refresh()->raw_name)->toBe('Цитрамон таб №6')->and($item->price)->toBe('1.50');
})->with([
    'no price' => [['price' => ''], ['price' => 'Поле «Цена» обязательно для заполнения.']],
    'words' => [['price' => 'дорого'], ['price' => 'Укажите цену цифрами, например 12,50.']],
    'zero' => [['price' => '0'], ['price' => 'Поле «Цена» должно быть не меньше 0.01.']],
    'three decimals' => [['price' => '1,255'], ['price' => 'В цене может быть не больше двух цифр после запятой.']],
    'too much' => [['price' => '1000000'], ['price' => 'Поле «Цена» не должно быть больше 999999.99.']],
    'no name' => [['raw_name' => ' '], ['raw_name' => 'Поле «Название лекарства» обязательно для заполнения.']],
    'a name without words' => [['raw_name' => '№10'], ['raw_name' => 'В названии должно быть хотя бы одно слово.']],
    'a number that is too long' => [['raw_name' => 'Цитрамон №99999999999'], ['raw_name' => 'В названии слишком длинное число.']],
    'a name that is too long' => [['raw_name' => str_repeat('а', 501)], ['raw_name' => 'Поле «Название лекарства» не должно превышать 500 символов.']],
]);
