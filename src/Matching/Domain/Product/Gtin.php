<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

final readonly class Gtin
{
    private const int LENGTH = 14;

    /** Rejects placeholders such as all zeros: the shortest GTIN format, EAN-8, has 8 digits. */
    private const int MINIMUM_SIGNIFICANT_DIGITS = 8;

    public string $value;

    public function __construct(string $value)
    {
        if (!self::isWellFormed($value)) {
            throw InvalidGtin::malformed($value);
        }

        $padded = str_pad($value, self::LENGTH, '0', STR_PAD_LEFT);

        if (self::checkDigit($padded) !== (int) $padded[self::LENGTH - 1]) {
            throw InvalidGtin::wrongCheckDigit($value);
        }

        $this->value = $padded;
    }

    private static function isWellFormed(string $value): bool
    {
        // Only digits, 1 to 14 of them, nothing before or after (D: a trailing newline does not match).
        return preg_match('/^\d{1,' . self::LENGTH . '}$/D', $value) === 1
            && strlen(ltrim($value, '0')) >= self::MINIMUM_SIGNIFICANT_DIGITS;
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
