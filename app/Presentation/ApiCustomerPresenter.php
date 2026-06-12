<?php

declare(strict_types=1);

namespace App\Presentation;

use App\Domain\Customer\CustomerSearchService;
use App\Domain\Shared\ValidationException;

final class ApiCustomerPresenter extends BasePresenter
{
    private const DEFAULT_LIMIT = 25;

    public function __construct(private readonly CustomerSearchService $customerSearch)
    {
        parent::__construct();
    }

    public function actionSearch(): void
    {
        try {
            $result = $this->customerSearch->search($this->getHttpRequest()->getQuery(), self::DEFAULT_LIMIT);
            $customers = array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'first_name' => $row['first_name'],
                'last_name' => $row['last_name'],
                'nickname' => $row['nickname'],
                'email' => $row['email'],
                'active' => (bool) $row['is_active'],
                'created_at' => $row['created_at'],
            ], $result->customers);

            $this->sendJson([
                'data' => $customers,
                'paging' => [
                    'previous_params' => $this->pageParams($result->previousCursor),
                    'next_params' => $this->pageParams($result->nextCursor),
                    'limit' => $result->criteria->limit,
                    'page_count' => count($result->customers),
                ],
                'filters' => [
                    'search-by' => $result->criteria->searchType,
                    'search' => $result->criteria->search,
                    'active' => $result->criteria->active,
                    'ordering-date' => $result->criteria->sort === 'created_asc' ? 'asc' : 'desc',
                ],
            ]);
        } catch (ValidationException $exception) {
            $this->getHttpResponse()->setCode(422);
            $this->sendJson(['errors' => $exception->errors()]);
        }
    }

    private function pageParams(?array $cursor): ?array
    {
        if ($cursor === null) {
            return null;
        }

        return [
            'page-index' => (int) $cursor['i'],
            'page-direction' => ($cursor['d'] ?? 'n') === 'p' ? 'previous' : 'next',
        ];
    }
}
