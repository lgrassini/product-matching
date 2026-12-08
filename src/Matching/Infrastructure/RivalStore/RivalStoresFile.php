<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\RivalStore;

/**
 * Reads the rival stores of each private store from the matching configuration file, a PHP file returning an array.
 * A private store with no list of its own follows the default rival stores given by the caller.
 */
final class RivalStoresFile
{
    /**
     * @param list<string> $default
     */
    public static function load(string $path, array $default): InMemoryRivalStores
    {
        $configuration = require $path;
        if (!is_array($configuration) || !is_array($configuration['rival_stores'] ?? null)) {
            throw new \UnexpectedValueException(sprintf('%s has no rival_stores section.', $path));
        }

        $byPrivateStore = [];
        foreach ($configuration['rival_stores'] as $privateStoreId => $rivalStoreIds) {
            if (!is_array($rivalStoreIds) || !array_is_list($rivalStoreIds)) {
                throw new \UnexpectedValueException(sprintf('%s: the rival stores of %s are not a list.', $path, $privateStoreId));
            }
            $byPrivateStore[$privateStoreId] = array_map(
                static fn (mixed $id): string => is_string($id) || is_int($id)
                    ? (string) $id
                    : throw new \UnexpectedValueException(sprintf('%s: a rival store of %s is not a store ID.', $path, $privateStoreId)),
                $rivalStoreIds,
            );
        }

        return new InMemoryRivalStores($byPrivateStore, $default);
    }
}
