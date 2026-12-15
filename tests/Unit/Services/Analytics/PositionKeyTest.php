<?php

use App\Enums\DosageForm;
use App\Services\Analytics\PositionKey;

test('a key survives a round trip through its text', function () {
    $key = PositionKey::parse('энап|tablets|10мг|20');

    expect($key->baseName)->toBe('энап')
        ->and($key->dosageForm)->toBe(DosageForm::Tablets)
        ->and($key->dose)->toBe('10мг')
        ->and($key->packCount)->toBe(20)
        ->and($key->toString())->toBe('энап|tablets|10мг|20')
        ->and($key->searchKey())->toBe('tablets|10мг|20');
});

test('a text that is not a key is refused', function () {
    expect(PositionKey::parse('энап'))->toBeNull();
});

test('positions are compatible only with the same pack and no conflicting form or dose', function (string $other, bool $compatible) {
    expect(PositionKey::parse('энап|tablets|10мг|20')->isCompatibleWith(PositionKey::parse($other)))->toBe($compatible);
})->with([
    'the same characteristics' => ['энап н|tablets|10мг|20', true],
    'an unknown form' => ['энап н||10мг|20', true],
    'an unknown dose' => ['энап н|tablets||20', true],
    'another pack' => ['энап н|tablets|10мг|10', false],
    'another form' => ['энап н|capsules|10мг|20', false],
    'another dose' => ['энап н|tablets|20мг|20', false],
]);
