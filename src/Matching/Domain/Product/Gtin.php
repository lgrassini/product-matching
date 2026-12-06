<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

final readonly class Gtin
{
    private const int LENGTH = 14;

    public string $value;

    public function __construct(string $value)
    {
        $padded = str_pad($value, self::LENGTH, '0', STR_PAD_LEFT);

        if (self::checkDigit($padded) !== (int) $padded[self::LENGTH - 1]) {
            throw InvalidGtin::wrongCheckDigit($value);
        }

        $this->value = $padded;
    }

    /**
     * GS1 check digit: weights 3 and 1 alternate from the right, starting next to the check digit.
     */
    private static function checkDigit(string $padded): int
    {
        $sum = 0;
        for ($i = 0; $i < self::LENGTH - 1; ++$i) {
            $sum += (int) $padded[$i] * ($i % 2 === 0 ? 3 : 1);
        }

        return (10 - $sum % 10) % 10;
    }
}
