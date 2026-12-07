<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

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
}
