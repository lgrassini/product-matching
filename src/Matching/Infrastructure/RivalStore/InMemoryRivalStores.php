<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\RivalStore;

use ProductMatching\Matching\Domain\Candidate\RivalStores;

/**
 * The rival stores of each private store, kept in memory. A private store with no list of its own follows the
 * default ones, e.g. every public store in the input.
 */
final readonly class InMemoryRivalStores implements RivalStores
{
    /**
     * PHP turns a numeric store ID used as a key, such as "77210", into an integer, so keys may be either.
     *
     * @param array<int|string, list<string>> $byPrivateStore private store ID => rival store IDs
     * @param list<string>                     $default        the rival store IDs of a private store with no list
     */
    public function __construct(
        private array $byPrivateStore,
        private array $default,
    ) {
    }

    public function of(string $privateStoreId): array
    {
        return $this->byPrivateStore[$privateStoreId] ?? $this->default;
    }
}
