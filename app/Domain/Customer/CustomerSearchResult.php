<?php

declare(strict_types=1);

namespace App\Domain\Customer;

final class CustomerSearchResult
{
    public function __construct(
        public readonly array $customers,
        public readonly ?array $nextCursor,
        public readonly ?array $previousCursor,
        public readonly CustomerSearchCriteria $criteria,
    ) {
    }
}
