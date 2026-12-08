<?php

declare(strict_types=1);

namespace ProductMatching\Matching\Infrastructure\Ingestion;

/**
 * Why a raw row could not become a product.
 */
enum SetAsideReason
{
    case InvalidIdentity;
    case WrongNumberOfFields;
    case UnreadableEncoding;
}
