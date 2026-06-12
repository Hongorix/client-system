<?php

declare(strict_types=1);

namespace App\Domain\Activity;

use App\Domain\Cursor\CursorPayload;

interface ActivityRepository
{
    public function add(int $customerId, int $activityTypeId, string $details): array;

    public function findById(int $id): ?array;

    public function listForCustomer(int $customerId, int $limit, ?CursorPayload $cursor): array;

    public function listTypes(): array;
}
