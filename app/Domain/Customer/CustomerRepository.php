<?php

declare(strict_types=1);

namespace App\Domain\Customer;

use App\Domain\Cursor\CursorPayload;

interface CustomerRepository
{
    public function add(string $firstName, string $lastName, string $nickname, string $email, bool $active): array;

    public function search(CustomerSearchCriteria $criteria, ?CursorPayload $cursor): array;

    public function findById(int $id): ?array;

    public function countCustomers(): int;
}
