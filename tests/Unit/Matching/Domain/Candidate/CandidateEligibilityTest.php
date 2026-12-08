<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Candidate;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Candidate\CandidateEligibility;
use ProductMatching\Tests\Builder\ProductBuilder;

final class CandidateEligibilityTest extends TestCase
{
    public function testOnlyAnActivePublicProductMayBecomeACandidate(): void
    {
        // The Michelin Protek Max tyres of store 28843 are inactive: about one public row in 400 in the sample.
        $tyre = ProductBuilder::aProduct()->withIdentity('28843', '281888')->withBrand('Michelin');
        $eligibility = new CandidateEligibility();

        self::assertTrue($eligibility->isSatisfiedBy($tyre->buildPublic()));
        self::assertFalse($eligibility->isSatisfiedBy($tyre->inactive()->buildPublic()));
    }
}
