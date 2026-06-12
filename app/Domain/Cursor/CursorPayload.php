<?php

declare(strict_types=1);

namespace App\Domain\Cursor;

final class CursorPayload
{
    public function __construct(
        public readonly string $scope,
        public readonly string $sort,
        public readonly string $filterHash,
        public readonly array $values,
        public readonly int $version = 1,
    ) {
    }
}
