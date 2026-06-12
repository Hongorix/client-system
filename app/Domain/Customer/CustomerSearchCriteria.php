<?php

declare(strict_types=1);

namespace App\Domain\Customer;

final class CustomerSearchCriteria
{
    public function __construct(
        public readonly ?string $firstName,
        public readonly ?string $lastName,
        public readonly ?string $nickname,
        public readonly ?string $email,
        public readonly string $searchType,
        public readonly ?string $search,
        public readonly ?bool $active,
        public readonly string $sort,
        public readonly int $limit,
        public readonly string $direction,
        public readonly ?int $cursorId,
        public readonly ?string $cursorFirstName,
        public readonly ?string $cursorLastName,
        public readonly ?string $cursorCreatedAt,
        public readonly ?string $cursorEmail,
    ) {
    }

    public function filterHash(): string
    {
        return hash('sha256', json_encode([
            'firstName' => $this->firstName,
            'lastName' => $this->lastName,
            'nickname' => $this->nickname,
            'email' => $this->email,
            'searchType' => $this->searchType,
            'search' => $this->search,
            'active' => $this->active,
        ], JSON_THROW_ON_ERROR));
    }

    public function toQueryParams(): array
    {
        return array_filter([
            'search_type' => $this->searchType,
            'search' => $this->search,
            'active' => $this->active === null ? null : ($this->active ? '1' : '0'),
            'sort' => $this->sort,
            'limit' => (string) $this->limit,
        ], static fn ($value): bool => $value !== null && $value !== '');
    }
}
