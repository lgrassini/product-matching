<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Candidate;

use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Candidate\CandidateSource;
use ProductMatching\Matching\Domain\Candidate\InvalidCandidateSource;

final class CandidateSourceTest extends TestCase
{
    public function testASourceWithNoPassIsRejected(): void
    {
        // Every candidate is found by at least one pass; a source naming none would hide where it came from.
        $this->expectException(InvalidCandidateSource::class);

        new CandidateSource();
    }
}
