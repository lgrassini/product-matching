<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

final readonly class Gtin
{
    private const int LENGTH = 14;

    public string $value;

    public function __construct(string $value)
    {
        $this->value = str_pad($value, self::LENGTH, '0', STR_PAD_LEFT);
    }
}
