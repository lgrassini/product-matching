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

        // A comma between two digits is a decimal point ("42,5" becomes "42.5").
        $value = preg_replace('/(?<=\d),(?=\d)/', '.', $value) ?? '';

        // A point or spaces between a whole size and its fraction are dropped ("40.2/3" and "40 2/3" become "402/3").
        $value = preg_replace('/(?<=\d)(?:\.|\s+)(?=\d\/\d)/', '', $value) ?? '';

        // A dash between two numbers, with or without spaces around it, is a range ("4 - 6" becomes "4-6").
        $value = preg_replace('/(?<=\d)\s*-\s*(?=\d)/', '-', $value) ?? '';

        // Drop every character that is not a letter or a digit, except "." and "-" between two digits,
        // and "/" between two letters or digits (the fraction "2/3", the size range "XS/S").
        $value = preg_replace(
            '/(?:(?<!\d)[.-]|[.-](?!\d)|(?<![\p{L}\p{N}])\/|\/(?![\p{L}\p{N}])|[^\p{L}\p{N}.\/-])+/u',
            '',
            $value,
        ) ?? '';
        if ($value === '') {
            throw InvalidVariant::noLettersOrDigits($spelling);
        }

        $this->value = $value;
    }
}
