<?php

declare(strict_types=1);

/*
 * Configuration of the Anti-Corruption Layer (see docs/data-quality.md).
 *
 * key_mapping: what each attribute key means. The brand key, and the trust level of each GTIN key:
 * explicit, source-derived or inferred. Any other key, such as EAN_INVALID or MPN, is ignored.
 * When a product carries the derived-from-REF marker, every GTIN it has is derived from REF, the lowest trust.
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
];
