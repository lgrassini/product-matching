<?php

declare(strict_types=1);

use ProductMatching\Matching\Domain\Evidence\BrandEvidence;
use ProductMatching\Matching\Domain\Evidence\CategoryEvidence;
use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Evidence\TitleEvidence;

/*
 * Configuration of the matching (see docs/matching-strategy.md).
 *
 * matching: the thresholds and limits. They are hand-set, not learned (D-001).
 * Change the policy version whenever any of them changes, so every match tells which rules decided it.
 *
 * rival_stores: the rival stores of each private store, by store ID. A private store not listed here
 * is compared with every public store in the input.
 */
return [
    'matching' => [
        'candidate_limit' => 10,
        'frequent_token_cutoff' => 1000,
        'weights' => [
            GtinEvidence::class => 4.0,
            BrandEvidence::class => 2.0,
            TitleEvidence::class => 3.0,
            CategoryEvidence::class => 1.0,
        ],
        'minimum_score' => 0.5,
        'minimum_trust' => 'source-derived',
        'minimum_title_similarity' => 0.5,
        'equivalence_threshold' => 0.8,
        'suggestion_limit' => 5,
        'policy_version' => '2026-12-08.1',
    ],
    'rival_stores' => [],
];
