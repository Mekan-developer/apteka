<?php

use App\Support\ManufacturerCountry;

test('finds the countries written in a manufacturer', function (string $manufacturer, array $codes) {
    expect(ManufacturerCountry::codes($manufacturer))->toBe($codes);
})->with([
    'only the country' => ['Беларусь', ['BY']],
    'capital letters after a company' => ['БЗМП, БЕЛАРУСЬ', ['BY']],
    'the older name of the country' => ['Белоруссия', ['BY']],
    'small letters' => ['индия', ['IN']],
    'Latin letters' => ['Glow Pharma - INDIA', ['IN']],
    'Turkmen spelling' => ['REYOUNG PHARMACEUTICAL Co., LTD., Hytaý', ['CN']],
    'Turkmenistan is not Turkey' => ['Туркменистан', ['TM']],
    'Turkey in Latin letters' => ['TURKIYE', ['TR']],
    'in brackets' => ['DENTAFILL PLYUS , (UZBEKISTAN)', ['UZ']],
    'two countries in the order they are written' => ['Индия / Германия', ['IN', 'DE']],
    'the same country in two languages' => ['Germany / Германия', ['DE']],
    'a customer in another country is not the maker' => ['Гелтек Пвт.Лтд. (для Эбботт Лабораториз ГмбХ-Германия), Индия', ['IN']],
]);

test('does not guess a country that is not written', function (?string $manufacturer) {
    expect(ManufacturerCountry::codes($manufacturer))->toBe([]);
})->with([
    'no manufacturer' => [null],
    'empty text' => [''],
    'only a company' => ['ОАО "Борисовский завод медицинских препаратов"'],
    'a short name inside another word' => ['Dukat Pharma'],
]);
