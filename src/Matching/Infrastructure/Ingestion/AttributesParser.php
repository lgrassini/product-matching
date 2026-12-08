<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Ingestion;

/**
 * Reads the raw Attributes column (`key=>value[|]key=>value[|]…`) into key/value pairs, in order.
 * A key may repeat, so the pairs are a list, not a map. Deciding which keys matter is the key mapping's job.
 */
final class AttributesParser
{
    private const string ENTRY_SEPARATOR = '[|]';
    private const string KEY_SEPARATOR = '=>';

    /**
     * @return list<array{string, string}>
     */
    public function parse(string $attributes): array
    {
        $pairs = [];
        foreach (explode(self::ENTRY_SEPARATOR, $attributes) as $entry) {
            $keyAndValue = explode(self::KEY_SEPARATOR, $entry, 2);
            if (count($keyAndValue) === 2) {
                $pairs[] = [$keyAndValue[0], $keyAndValue[1]];
            }
        }

        return $pairs;
    }
}
