<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Domain\Decision;

final class AmbiguousConnections extends \DomainException
{
    public static function inStore(string $storeId): self
    {
        return new self(sprintf('Rival store %s has connections that are not equivalent offers of each other.', $storeId));
    }
}
