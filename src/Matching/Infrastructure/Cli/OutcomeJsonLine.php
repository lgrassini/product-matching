<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Cli;

use ProductMatching\Matching\Domain\Decision\MatchingOutcome;
use ProductMatching\Matching\Domain\Decision\ProductMatch;
use ProductMatching\Matching\Domain\Evidence\Evidence;
use ProductMatching\Matching\Domain\Product\ProductIdentity;

/**
 * Writes one matching outcome as one JSON line (D-020). Each piece of evidence is written from its public fields,
 * so a new kind of evidence needs no change here.
 */
final class OutcomeJsonLine
{
    public static function of(MatchingOutcome $outcome): string
    {
        return json_encode([
            'private' => self::identity($outcome->privateIdentity),
            'connections' => array_map(self::match(...), $outcome->connections()),
            'suggestions' => array_map(self::match(...), $outcome->suggestions()),
            'rivalStoresWithoutCandidates' => $outcome->rivalStoresWithoutCandidates(),
            'rivalStoresWithOnlyNonMatches' => $outcome->rivalStoresWithOnlyNonMatches(),
            'decidedCandidates' => $outcome->decidedCandidateCount(),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) . "\n";
    }

    /**
     * @return array<string, mixed>
     */
    private static function match(ProductMatch $match): array
    {
        $evidence = [];
        foreach ($match->evidence->all() as $piece) {
            $evidence[self::evidenceName($piece)] = self::fields($piece);
        }

        return [
            'public' => self::identity($match->identity->publicIdentity),
            'decision' => $match->decision->kind->name,
            'reason' => $match->decision->reason,
            'method' => $match->decision->method->name,
            'score' => $match->score->value,
            'source' => $match->source->passes,
            'evidence' => $evidence,
            'matchedAt' => $match->matchedAt->format(\DateTimeInterface::ATOM),
            'policyVersion' => $match->policyVersion->value,
            'reviewSnapshot' => self::fields($match->reviewSnapshot),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function identity(ProductIdentity $identity): array
    {
        return ['storeId' => $identity->storeId, 'code' => $identity->code, 'subCode' => $identity->subCode];
    }

    /**
     * GtinEvidence is written as "gtin", BrandEvidence as "brand".
     */
    private static function evidenceName(Evidence $evidence): string
    {
        $shortName = new \ReflectionClass($evidence)->getShortName();

        return lcfirst(str_ends_with($shortName, 'Evidence') ? substr($shortName, 0, -strlen('Evidence')) : $shortName);
    }

    /**
     * An object's public fields, each written as plain JSON: an enum by its case name, an object holding a single
     * value by that value.
     */
    private static function fields(object $object): mixed
    {
        $fields = get_object_vars($object);
        if (array_keys($fields) === ['value']) {
            return $fields['value'];
        }

        return array_map(
            static fn (mixed $field): mixed => match (true) {
                $field instanceof \UnitEnum => $field->name,
                is_object($field) => self::fields($field),
                default => $field,
            },
            $fields,
        );
    }
}
