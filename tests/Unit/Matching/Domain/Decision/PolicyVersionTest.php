<?php

declare(strict_types=1);

namespace ProductMatching\Tests\Unit\Matching\Domain\Decision;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ProductMatching\Matching\Domain\Decision\InvalidPolicyVersion;
use ProductMatching\Matching\Domain\Decision\PolicyVersion;

final class PolicyVersionTest extends TestCase
{
    #[DataProvider('blank')]
    public function testABlankPolicyVersionIsRejected(string $value): void
    {
        $this->expectException(InvalidPolicyVersion::class);

        new PolicyVersion($value);
    }

    /**
     * A match with no policy version could not be explained after the rules change.
     *
     * @return iterable<string, array{string}>
     */
    public static function blank(): iterable
    {
        yield 'empty' => [''];
        yield 'only spaces' => ['  '];
    }
}
