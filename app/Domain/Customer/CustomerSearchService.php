<?php

declare(strict_types=1);

namespace App\Domain\Customer;

use App\Domain\Cursor\CursorPayload;
use App\Domain\Shared\ValidationException;

final class CustomerSearchService
{
    public function __construct(
        private readonly CustomerRepository $customers,
        private readonly CustomerSearchValidator $validator,
    ) {
    }

    public function search(array $input, int $defaultLimit): CustomerSearchResult
    {
        $criteria = $this->validator->fromArray($input, $defaultLimit);
        $cursor = $this->cursor($criteria);
        $rows = $this->customers->search($criteria, $cursor);
        // fetch one extra row to detect more pages
        $hasMore = count($rows) > $criteria->limit;

        if ($hasMore) {
            array_pop($rows);
        }

        if ($criteria->direction === 'prev') {
            // db reads prev page in reverse order for index speed
            $rows = array_reverse($rows);
        }

        $nextCursor = null;
        $previousCursor = null;
        if ($rows !== []) {
            $first = $rows[0];
            $last = $rows[array_key_last($rows)];

            if ($criteria->direction === 'prev') {
                $previousCursor = $hasMore ? $this->encode($criteria, $first, 'prev') : null;
                $nextCursor = $cursor === null ? null : $this->encode($criteria, $last, 'next');
            } else {
                $previousCursor = $cursor === null ? null : $this->encode($criteria, $first, 'prev');
                $nextCursor = $hasMore ? $this->encode($criteria, $last, 'next') : null;
            }
        }

        return new CustomerSearchResult($rows, $nextCursor, $previousCursor, $criteria);
    }

    private function cursor(CustomerSearchCriteria $criteria): ?CursorPayload
    {
        if ($criteria->cursorId === null) {
            return null;
        }

        $createdAt = $criteria->cursorCreatedAt;
        if ($createdAt === null) {
            // load boundary date from id for api paging
            $cursorCustomer = $this->customers->findById($criteria->cursorId);
            if ($cursorCustomer === null) {
                throw new ValidationException(['page-index' => 'Page index was not found']);
            }

            $createdAt = (string) $cursorCustomer['created_at'];
        }

        $values = [
            'i' => $criteria->cursorId,
            'd' => $criteria->direction === 'prev' ? 'p' : 'n',
            'n' => $createdAt,
        ];

        return new CursorPayload('customers', $criteria->sort, $criteria->filterHash(), $values);
    }

    private function encode(CustomerSearchCriteria $criteria, array $row, string $direction): array
    {
        $values = [
            'i' => (int) $row['id'],
            'd' => $direction === 'prev' ? 'p' : 'n',
        ];

        $values['n'] = (string) $row['created_at'];

        return $values;
    }
}
