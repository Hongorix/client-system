<?php

declare(strict_types=1);

namespace App\Domain\Activity;

use App\Domain\Cursor\CursorCodec;
use App\Domain\Customer\CustomerRepository;
use App\Domain\Shared\ValidationException;

final class CustomerActivityService
{
    public function __construct(
        private readonly CustomerRepository $customers,
        private readonly ActivityRepository $activities,
        private readonly CursorCodec $cursorCodec,
    ) {
    }

    public function customer(int $customerId): ?array
    {
        return $this->customers->findById($customerId);
    }

    public function add(int $customerId, array $input): array
    {
        if ($this->customers->findById($customerId) === null) {
            throw new ValidationException(['customer' => 'Customer not found']);
        }

        $activityTypeId = filter_var($input['activity_type_id'] ?? null, FILTER_VALIDATE_INT);
        if ($activityTypeId === false || $activityTypeId < 1) {
            throw new ValidationException(['activity_type_id' => 'Activity type is required']);
        }

        $details = is_string($input['details'] ?? null) ? trim($input['details']) : '';
        if ($details === '') {
            throw new ValidationException(['details' => 'Details are required']);
        }

        if (mb_strlen($details) > 2000) {
            throw new ValidationException(['details' => 'Details are too long']);
        }

        return $this->activities->add($customerId, $activityTypeId, $details);
    }

    public function activityTypes(): array
    {
        return $this->activities->listTypes();
    }

    public function page(int $customerId, ?string $cursor, int $limit = 20): ActivityPage
    {
        if ($limit < 1 || $limit > 50) {
            throw new ValidationException(['limit' => 'Limit must be between 1 and 50']);
        }

        $filterHash = $this->filterHash($customerId);
        $decoded = $this->cursorCodec->decode($cursor, 'activities', 'created_desc', $filterHash);
        $rows = $this->activities->listForCustomer($customerId, $limit, $decoded);
        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_pop($rows);
        }

        $nextCursor = null;
        if ($hasMore && $rows !== []) {
            $last = $rows[array_key_last($rows)];
            $nextCursor = $this->cursorCodec->encode('activities', 'created_desc', $filterHash, [
                'created_at' => $last['created_at'],
                'id' => (int) $last['id'],
            ]);
        }

        return new ActivityPage($rows, $nextCursor);
    }

    private function filterHash(int $customerId): string
    {
        return hash('sha256', json_encode(['customer_id' => $customerId], JSON_THROW_ON_ERROR));
    }
}
