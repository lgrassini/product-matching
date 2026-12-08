<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

final class InvalidPolicyVersion extends \DomainException
{
    public static function blank(): self
    {
        return new self('A policy version cannot be blank.');
    }
}
