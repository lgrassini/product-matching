<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * The candidates of one private product: the union of every pass, each public product once, in the order found.
 */
final readonly class Candidates
{
    /** @var list<PublicProduct> */
    private array $candidates;

    public function __construct(PublicProduct ...$found)
    {
        $unique = [];
        foreach ($found as $product) {
            $unique[self::keyOf($product->identity)] ??= $product;
        }

        $this->candidates = array_values($unique);
    }

    /**
     * @return list<PublicProduct>
     */
    public function toList(): array
    {
        return $this->candidates;
    }

    private static function keyOf(ProductIdentity $identity): string
    {
        return json_encode([$identity->storeId, $identity->code, $identity->subCode], JSON_THROW_ON_ERROR);
    }
}
