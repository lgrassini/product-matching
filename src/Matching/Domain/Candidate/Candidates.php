<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Candidate;

/**
 * The candidates of one private product: the union of every pass, each public product once, in the order found.
 * A public product found by several passes names them all as its source.
 */
final readonly class Candidates
{
    /** @var list<Candidate> */
    private array $candidates;

    public function __construct(Candidate ...$found)
    {
        $unique = [];
        foreach ($found as $candidate) {
            $key = $candidate->publicProduct->identity->key();
            $unique[$key] = isset($unique[$key]) ? $unique[$key]->alsoFoundBy($candidate->source) : $candidate;
        }

        $this->candidates = array_values($unique);
    }

    /**
     * @return list<Candidate>
     */
    public function toList(): array
    {
        return $this->candidates;
    }
}
