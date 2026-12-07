<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

/**
 * A purchasable option such as a size, in normalised form so its spellings compare equal
 * ("42,5" and "42.5", "40 2/3" and "402/3", "T U" and "TU"). Numbers and ranges keep their meaning:
 * "4.5" never equals "45", and the range "XS/S" never equals "XSS".
 */
final readonly class Variant
{
    public string $value;

    public function __construct(string $spelling)
    {
        $value = mb_strtolower($spelling);
        $value = self::decimalCommaToPoint($value);
        $value = self::joinFractionsToTheirWholeSize($value);
        $value = self::tightenRanges($value);
        $value = self::dropSeparators($value);
        if ($value === '') {
            throw InvalidVariant::noLettersOrDigits($spelling);
        }

        $this->value = $value;
    }

    /**
     * A size written as a number, whole or decimal ("47", "41.5").
     */
    public function isNumber(): bool
    {
        // Digits, optionally followed by a point and more digits, and nothing else.
        return preg_match('/^\d+(?:\.\d+)?$/D', $this->value) === 1;
    }

    /**
     * An international letter size: "s", "m", "l", with any number of "x" before "s" or "l"
     * ("xs", "xxl"), or a count of "x" ("3xl", "2xs").
     */
    public function isLetterSize(): bool
    {
        // "m" alone, or "s" or "l" after optional x's or after a digit and x's ("xl", "xxs", "3xl"), and nothing else.
        return preg_match('/^(?:m|(?:\dx+|x*)[sl])$/D', $this->value) === 1;
    }

    private static function decimalCommaToPoint(string $value): string
    {
        // A comma between two digits is a decimal point ("42,5" becomes "42.5").
        return preg_replace('/(?<=\d),(?=\d)/', '.', $value) ?? '';
    }

    private static function joinFractionsToTheirWholeSize(string $value): string
    {
        // A point or spaces between a whole size and its fraction are dropped ("40.2/3" and "40 2/3" become "402/3").
        return preg_replace('/(?<=\d)(?:\.|\s+)(?=\d\/\d)/', '', $value) ?? '';
    }

    private static function tightenRanges(string $value): string
    {
        // A dash between two numbers, with or without spaces around it, is a range ("4 - 6" becomes "4-6").
        return preg_replace('/(?<=\d)\s*-\s*(?=\d)/', '-', $value) ?? '';
    }

    private static function dropSeparators(string $value): string
    {
        // Drop every character that is not a letter or a digit, except "." and "-" between two digits,
        // and "/" between two letters or digits (the fraction "2/3", the size range "XS/S").
        return preg_replace(
            '/(?:(?<!\d)[.-]|[.-](?!\d)|(?<![\p{L}\p{N}])\/|\/(?![\p{L}\p{N}])|[^\p{L}\p{N}.\/-])+/u',
            '',
            $value,
        ) ?? '';
    }
}
