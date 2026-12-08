<?php

declare(strict_types=1);

/*
 * Configuration of the Anti-Corruption Layer (see docs/data-quality.md).
 *
 * key_mapping: what each attribute key means. The brand key, and the trust level of each GTIN key:
 * explicit, source-derived or inferred. Any other key, such as EAN_INVALID or MPN, is ignored.
 * When a product carries the derived-from-REF marker, every GTIN it has is derived from REF, the lowest trust.
 *
 * vocabulary: the aliases (D-015), each source spelling mapped to the model's spelling. Spellings are compared
 * once normalised, so case and punctuation do not matter. Only aliases seen in the sample data, and never an
 * ambiguous one: a missing alias costs a suggestion, a wrong one costs a false connection.
 * A spelling that is not a valid brand or variant, or one spelling with two meanings, stops the run at load.
 */
return [
    'key_mapping' => [
        'brand_key' => '#brand#',
        'gtin_trust_by_key' => [
            'EAN' => 'explicit',
            'UPC' => 'explicit',
            'EAN_' => 'source-derived',
            'GOOGLE_EAN' => 'source-derived',
            'SEARCH_BOX_EAN' => 'source-derived',
            'EAN_DEDUCTED' => 'inferred',
        ],
        'derived_from_ref_marker' => 'EAN_FROM_REF',
    ],
    'vocabulary' => [
        'brand_aliases' => [
            'Hoka' => 'Hoka One One',
        ],
        'variant_aliases' => [
            'Unique' => 'TU',
            'Taille Unique' => 'TU',
        ],
    ],
];
