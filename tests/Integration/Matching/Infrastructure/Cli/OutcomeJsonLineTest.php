<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Integration\Matching\Infrastructure\Cli;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Candidate\CandidateSource;
use ProductMatching\Matching\Domain\Decision\DecidedCandidate;
use ProductMatching\Matching\Domain\Decision\EquivalenceThreshold;
use ProductMatching\Matching\Domain\Decision\EquivalentOffers;
use ProductMatching\Matching\Domain\Decision\MatchingMethod;
use ProductMatching\Matching\Domain\Decision\MatchingOutcome;
use ProductMatching\Matching\Domain\Decision\MatchingRun;
use ProductMatching\Matching\Domain\Decision\PairDecision;
use ProductMatching\Matching\Domain\Decision\PolicyVersion;
use ProductMatching\Matching\Domain\Decision\ReviewSnapshot;
use ProductMatching\Matching\Domain\Decision\Score;
use ProductMatching\Matching\Domain\Decision\SuggestionLimit;
use ProductMatching\Matching\Domain\Evidence\BrandEvidence;
use ProductMatching\Matching\Domain\Evidence\GtinEvidence;
use ProductMatching\Matching\Domain\Evidence\PairEvidence;
use ProductMatching\Matching\Domain\Product\Gtin;
use ProductMatching\Matching\Domain\Product\GtinClaim;
use ProductMatching\Matching\Domain\Product\ProductIdentity;
use ProductMatching\Matching\Domain\Product\TrustLevel;
use ProductMatching\Matching\Infrastructure\Cli\OutcomeJsonLine;
use ProductMatching\Matching\Infrastructure\Review\InMemoryReviewSnapshots;
use ProductMatching\Tests\Builder\ProductBuilder;

final class OutcomeJsonLineTest extends TestCase
{
    public function testAnOutcomeBecomesOneJsonLineWithEveryFieldOfItsMatches(): void
    {
        // Real fixture rows: the private Moab 3 GTX in 47 and the public one in 47, whose GTIN is only deducted by
        // the rival store. The reason, score, time and policy version are made up.
        $public = ProductBuilder::aProduct()->withIdentity('28349', '165705', '165705-45')->buildPublic();
        $snapshots = new InMemoryReviewSnapshots();
        $snapshots->add($public->identity, new ReviewSnapshot(
            'Merrell - MOAB 3 Gore-Tex',
            'https://www.i-run.fr/chaussures_homme/Randonnee_c1136/Merrell_m290/Merrell-MOAB-3-Gore-Tex-M_Merrell_fiche_133505.html',
            'https://photo.i-run.fr/merrell-moab-3-gore-tex-chaussures-homme-883809-1-z.jpg',
            '160.0',
            'eur',
        ));
        $run = new MatchingRun(new ProductIdentity('77210', '5527b8b0', ''), new \DateTimeImmutable('2026-12-08T10:00:00+00:00'), new PolicyVersion('2026-12-08.1'), $snapshots);
        $suggestion = new DecidedCandidate(
            $public,
            new CandidateSource('same GTIN', 'same brand and title tokens'),
            new PairEvidence(
                GtinEvidence::agree(
                    new GtinClaim(new Gtin('00195021856962'), TrustLevel::Explicit, 'EAN'),
                    new GtinClaim(new Gtin('00195021856962'), TrustLevel::Inferred, 'EAN_DEDUCTED'),
                ),
                BrandEvidence::agree(),
            ),
            PairDecision::suggestion('GTIN agrees but is not trusted enough', MatchingMethod::AutomatedDecision),
            new Score(0.75),
        );
        $outcome = MatchingOutcome::of($run, new SuggestionLimit(5), new EquivalentOffers(new EquivalenceThreshold(0.8)), ['28349', '28843'], $suggestion);

        $line = OutcomeJsonLine::of($outcome);

        self::assertStringEndsWith("\n", $line);
        self::assertSame(1, substr_count($line, "\n"), 'One line per private product, so the output streams.');
        self::assertSame([
            'private' => ['storeId' => '77210', 'code' => '5527b8b0', 'subCode' => ''],
            'connections' => [],
            'suggestions' => [[
                'public' => ['storeId' => '28349', 'code' => '165705', 'subCode' => '165705-45'],
                'decision' => 'Suggestion',
                'reason' => 'GTIN agrees but is not trusted enough',
                'method' => 'AutomatedDecision',
                'score' => 0.75,
                'source' => ['same GTIN', 'same brand and title tokens'],
                'evidence' => [
                    'gtin' => [
                        'agreement' => 'Agree',
                        'trustLevel' => 'Inferred',
                        'privateClaim' => ['gtin' => '00195021856962', 'trustLevel' => 'Explicit', 'provenance' => 'EAN'],
                        'publicClaim' => ['gtin' => '00195021856962', 'trustLevel' => 'Inferred', 'provenance' => 'EAN_DEDUCTED'],
                    ],
                    'brand' => ['agreement' => 'Agree'],
                ],
                'matchedAt' => '2026-12-08T10:00:00+00:00',
                'policyVersion' => '2026-12-08.1',
                'reviewSnapshot' => [
                    'title' => 'Merrell - MOAB 3 Gore-Tex',
                    'url' => 'https://www.i-run.fr/chaussures_homme/Randonnee_c1136/Merrell_m290/Merrell-MOAB-3-Gore-Tex-M_Merrell_fiche_133505.html',
                    'photoUrl' => 'https://photo.i-run.fr/merrell-moab-3-gore-tex-chaussures-homme-883809-1-z.jpg',
                    'price' => '160.0',
                    'currency' => 'eur',
                ],
            ]],
            'rivalStoresWithoutCandidates' => ['28843'],
            'rivalStoresWithOnlyNonMatches' => [],
            'decidedCandidates' => 1,
        ], json_decode($line, true, flags: JSON_THROW_ON_ERROR));
    }
}
