<?php

declare(strict_types=1);

namespace App\Domain\Activity;

final class ActivityPage
{
    public function __construct(
        public readonly array $activities,
        public readonly ?string $nextCursor,
    ) {
    }
}

