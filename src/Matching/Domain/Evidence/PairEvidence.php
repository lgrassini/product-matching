<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

use ProductMatching\Matching\Domain\Product\PrivateProduct;
use ProductMatching\Matching\Domain\Product\PublicProduct;

/**
 * All the evidence collected for one pair, searchable by kind. Exactly one piece of evidence per kind.
 */
final readonly class PairEvidence
{
    /** @var array<class-string<Evidence>, Evidence> */
    private array $evidenceByKind;

    public function __construct(Evidence ...$evidence)
    {
        $evidenceByKind = [];
        foreach ($evidence as $piece) {
            if (isset($evidenceByKind[$piece::class])) {
                throw InvalidPairEvidence::duplicateKind($piece::class);
            }
            $evidenceByKind[$piece::class] = $piece;
        }

        $this->evidenceByKind = $evidenceByKind;
    }

    /**
     * Runs each comparator given on the pair. Two comparators of the same kind are rejected.
     */
    public static function collect(PrivateProduct $private, PublicProduct $public, Comparator ...$comparators): self
    {
        return new self(...array_map(
            static fn (Comparator $comparator): Evidence => $comparator->compare($private, $public),
            array_values($comparators),
        ));
    }

    /**
     * @template T of Evidence
     * @param class-string<T> $kind
     * @return T
     */
    public function get(string $kind): Evidence
    {
        $evidence = $this->evidenceByKind[$kind] ?? null;
        if (!$evidence instanceof $kind) {
            throw InvalidPairEvidence::missingKind($kind);
        }

        return $evidence;
    }

    /**
     * @return list<Evidence>
     */
    public function all(): array
    {
        return array_values($this->evidenceByKind);
    }
}
