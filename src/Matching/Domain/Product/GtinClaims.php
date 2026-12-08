<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Product;

/**
 * The GTIN claims of one product: one claim per GTIN, the most trusted one.
 * On equal trust, the first claim is kept. Claims keep the order in which their GTIN first appeared.
 *
 * @implements \IteratorAggregate<int, GtinClaim>
 */
final readonly class GtinClaims implements \IteratorAggregate
{
    /** @var list<GtinClaim> */
    private array $claims;

    public function __construct(GtinClaim ...$claims)
    {
        $byGtin = [];
        foreach ($claims as $claim) {
            $kept = $byGtin[$claim->gtin->value] ?? null;
            if ($kept === null || !$kept->trustLevel->isAtLeast($claim->trustLevel)) {
                $byGtin[$claim->gtin->value] = $claim;
            }
        }

        $this->claims = array_values($byGtin);
    }

    /**
     * The claims whose GTIN is globally unique: restricted circulation numbers are left out (D-014).
     */
    public function withoutRestrictedCirculationNumbers(): self
    {
        return new self(...array_values(array_filter(
            $this->claims,
            static fn (GtinClaim $claim): bool => !$claim->gtin->isRestrictedCirculationNumber(),
        )));
    }

    /**
     * True when the two products have a GTIN in common. Restricted circulation numbers are not globally unique,
     * so sharing one does not count (D-014).
     */
    public function sharesAGtinWith(self $other): bool
    {
        $gtins = array_map(
            static fn (GtinClaim $claim): string => $claim->gtin->value,
            $this->withoutRestrictedCirculationNumbers()->claims,
        );
        foreach ($other->withoutRestrictedCirculationNumbers() as $claim) {
            if (in_array($claim->gtin->value, $gtins, true)) {
                return true;
            }
        }

        return false;
    }

    public function isEmpty(): bool
    {
        return $this->claims === [];
    }

    /**
     * @return \Iterator<int, GtinClaim>
     */
    public function getIterator(): \Iterator
    {
        return new \ArrayIterator($this->claims);
    }
}
