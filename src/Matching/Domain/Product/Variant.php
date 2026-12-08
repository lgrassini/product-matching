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
        $value = self::letterSizeRangesWithASlash($value);
        $value = self::tightenRanges($value);
        $value = self::dropSeparators($value);
        if ($value === '') {
            throw InvalidVariant::noLettersOrDigits($spelling);
        }

        $this->value = $value;
    }

    /**
     * True when the two variants are clearly different options: two different numbers ("47" and "41.5"), or letter
     * size ranges that cannot overlap ("xs/s" and "l/xl"). Anything else that differs cannot be compared, so it is
     * not a conflict ("m/l" and "l/xl" overlap; "tu" and "xl" are two words with no known alias).
     */
    public function conflictsWith(self $other): bool
    {
        if ($this->value === $other->value) {
            return false;
        }

        if ($this->isNumber() && $other->isNumber()) {
            return true;
        }

        $sizes = $this->letterSizeRange();
        $otherSizes = $other->letterSizeRange();

        return $sizes !== null && $otherSizes !== null && !$sizes->overlaps($otherSizes);
    }

    /**
     * A size written as a number: whole, decimal or with a fraction joined to it ("47", "41.5", "391/3" for 39⅓).
     */
    public function isNumber(): bool
    {
        // Digits, optionally followed by either a point and more digits, or a one-digit fraction ("1/3"), and nothing else.
        return preg_match('/^\d+(?:\.\d+|\d\/\d)?$/D', $this->value) === 1;
    }

    /**
     * The international letter sizes this variant covers: one size ("xl", "3xl"), or a range written
     * going up ("xs/s", "l/xl"). Null when the variant is not written that way, including two sizes
     * going down ("xl/s": a size and a short leg length, not a range).
     */
    public function letterSizeRange(): ?LetterSizeRange
    {
        $sizes = explode('/', $this->value);
        $positions = array_map(self::letterSizePosition(...), $sizes);
        if (count($positions) > 2 || in_array(null, $positions, true)) {
            return null;
        }

        $smallest = $positions[0];
        $largest = $positions[count($positions) - 1];
        if (count($positions) === 2 && $smallest >= $largest) {
            return null;
        }

        return new LetterSizeRange($smallest, $largest);
    }

    /**
     * The position of one letter size: "m" is 0, each step towards "l", "xl", "xxl" adds one,
     * each step towards "s", "xs", "xxs" takes one away. Null for anything else.
     */
    private static function letterSizePosition(string $size): ?int
    {
        if ($size === 'm') {
            return 0;
        }

        // "s" or "l", after either one digit and an "x" ("3xl", "2xs") or any number of x's ("xl", "xxs"), and nothing else.
        if (preg_match('/^(?:(\d)x|(x*))([sl])$/D', $size, $parts) !== 1) {
            return null;
        }

        $extraSteps = $parts[1] !== '' ? (int) $parts[1] : strlen($parts[2]);

        return $parts[3] === 'l' ? 1 + $extraSteps : -1 - $extraSteps;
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

    private static function letterSizeRangesWithASlash(string $value): string
    {
        // Two letter sizes ("m", "xl", "3xl", "xs") joined by a dash, and nothing else, are a range ("m-l" becomes "m/l").
        return preg_replace('/^(\d?x*[sl]|m)-(\d?x*[sl]|m)$/D', '$1/$2', $value) ?? '';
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
