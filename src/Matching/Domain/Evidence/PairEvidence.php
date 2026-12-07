<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Evidence;

/**
 * All the evidence collected for one pair, searchable by kind.
 */
final readonly class PairEvidence
{
    /** @var list<Evidence> */
    private array $evidence;

    public function __construct(Evidence ...$evidence)
    {
        $kinds = [];
        foreach ($evidence as $piece) {
            if (isset($kinds[$piece::class])) {
                throw InvalidPairEvidence::duplicateKind($piece::class);
            }
            $kinds[$piece::class] = true;
        }

        $this->evidence = array_values($evidence);
    }

    /**
     * @template T of Evidence
     * @param class-string<T> $kind
     * @return T
     */
    public function get(string $kind): Evidence
    {
        foreach ($this->evidence as $evidence) {
            if ($evidence instanceof $kind) {
                return $evidence;
            }
        }

        throw InvalidPairEvidence::missingKind($kind);
    }
}
