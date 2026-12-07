<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

final readonly class Gtin
{
    private const int LENGTH = 14;

    /** Rejects placeholders such as all zeros: the shortest GTIN format, EAN-8, has 8 digits. */
    private const int MINIMUM_SIGNIFICANT_DIGITS = 8;

    /**
     * GS1 ranges for internal use, as prefixes of the 14-digit value:
     * EAN-13 starting with 2, EAN-13 starting with 02 or 04 (UPC-12 starting with 2 or 4),
     * and EAN-8 starting with 2. EAN-8 starting with 0 is already malformed.
     */
    private const array RESTRICTED_CIRCULATION_PREFIXES = ['02', '002', '004', '0000002'];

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

    /**
     * Valid, but only unique within one company: never evidence that two products are the same.
     */
    public function isRestrictedCirculationNumber(): bool
    {
        foreach (self::RESTRICTED_CIRCULATION_PREFIXES as $prefix) {
            if (str_starts_with($this->value, $prefix)) {
                return true;
            }
        }

        return false;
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
