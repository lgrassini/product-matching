<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

final class InvalidSuggestionLimit extends \DomainException
{
    public static function belowOne(int $limit): self
    {
        return new self(sprintf('Suggestion limit %d is below 1.', $limit));
    }
}
