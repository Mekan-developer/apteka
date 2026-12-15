<?php

namespace App\Support;

/**
 * Pharmacy phones as the pages show them: one way of writing every number, however the sheet wrote it.
 */
final class PhoneNumber
{
    /**
     * @param  list<string>|null  $dials  Numbers to dial, e.g. «+99365635639».
     * @return list<array{display: string, dial: string}>
     */
    public static function list(?array $dials): array
    {
        return array_map(fn (string $dial): array => [
            'display' => self::display($dial),
            'dial' => $dial,
        ], $dials ?? []);
    }

    /**
     * «+99365635639» → «+993 65 63 56 39».
     */
    public static function display(string $dial): string
    {
        if (preg_match('/^\+993(\d{2})(\d{2})(\d{2})(\d{2})$/', $dial, $parts) !== 1) {
            return $dial;
        }

        return "+993 {$parts[1]} {$parts[2]} {$parts[3]} {$parts[4]}";
    }
}
