<?php

declare(strict_types=1);

namespace App\Domain\Customer;

use App\Domain\Shared\ValidationException;

final class CustomerSearchValidator
{
    private const SEARCH_TYPES = ['name', 'email', 'nickname'];

    private const SORTS = [
        'created_asc',
        'created_desc',
    ];

    public function fromArray(array $input, int $defaultLimit = 25): CustomerSearchCriteria
    {
        $errors = [];
        $input = $this->normalizeAliases($input);
        $searchType = is_string($input['search_type'] ?? null) ? $input['search_type'] : null;
        $search = $this->text($input['search'] ?? null, 255, 'search', $errors);
        [$searchType, $search] = $this->legacySearch($input, $searchType, $search, $errors);
        [$firstName, $lastName, $nickname, $email] = $this->searchValues($searchType, $search, $errors);
        $active = $this->active($input['active'] ?? null, $errors);
        $sort = is_string($input['sort'] ?? null) ? $input['sort'] : 'created_desc';
        $limit = $this->limit($input['limit'] ?? null, $defaultLimit, $errors);
        $direction = $this->direction($input['d'] ?? null, $errors);
        $cursorId = $this->optionalPositiveInt($input['i'] ?? null, 'i', $errors);
        $cursorFirstName = null;
        $cursorLastName = null;
        $cursorCreatedAt = $this->text($input['n'] ?? null, 40, 'n', $errors);
        $cursorEmail = null;

        if (!in_array($sort, self::SORTS, true)) {
            $errors['sort'] = 'Unsupported sort';
            $sort = 'created_desc';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return new CustomerSearchCriteria(
            $firstName,
            $lastName,
            $nickname,
            $email,
            $searchType,
            $search,
            $active,
            $sort,
            $limit,
            $direction,
            $cursorId,
            $cursorFirstName,
            $cursorLastName,
            $cursorCreatedAt,
            $cursorEmail,
        );
    }

    private function normalizeAliases(array $input): array
    {
        // api names map to html search names
        if (!isset($input['search_type']) && isset($input['search-by'])) {
            $input['search_type'] = is_string($input['search-by']) ? mb_strtolower($input['search-by']) : $input['search-by'];
        }

        if (!isset($input['sort']) && isset($input['ordering-date'])) {
            $orderingDate = is_string($input['ordering-date']) ? mb_strtolower($input['ordering-date']) : $input['ordering-date'];
            $input['sort'] = match ($orderingDate) {
                'asc' => 'created_asc',
                'desc' => 'created_desc',
                default => $orderingDate,
            };
        }

        if (!isset($input['i']) && isset($input['page-index'])) {
            $input['i'] = $input['page-index'];
        }

        if (!isset($input['d']) && isset($input['page-direction'])) {
            $pageDirection = is_string($input['page-direction']) ? mb_strtolower($input['page-direction']) : $input['page-direction'];
            $input['d'] = match ($pageDirection) {
                'previous', 'prev' => 'p',
                'next' => 'n',
                default => $pageDirection,
            };
        }

        return $input;
    }

    private function legacySearch(array $input, ?string $searchType, ?string $search, array &$errors): array
    {
        if ($searchType !== null && !in_array($searchType, self::SEARCH_TYPES, true)) {
            $errors['search_type'] = 'Unsupported search type';
            $searchType = 'name';
        }

        if ($searchType !== null || $search !== null) {
            return [$searchType ?? 'name', $search];
        }

        $firstName = $this->text($input['first_name'] ?? null, 80, 'first_name', $errors);
        $lastName = $this->text($input['last_name'] ?? null, 80, 'last_name', $errors);
        $nickname = $this->text($input['nickname'] ?? null, 120, 'nickname', $errors);
        $email = $this->text($input['email'] ?? null, 255, 'email', $errors);

        if ($email !== null) {
            return ['email', $email];
        }

        if ($nickname !== null) {
            return ['nickname', $nickname];
        }

        if ($firstName !== null || $lastName !== null) {
            return ['name', trim(($firstName ?? '') . ' ' . ($lastName ?? '')) ?: null];
        }

        return ['name', null];
    }

    private function searchValues(string $searchType, ?string $search, array &$errors): array
    {
        if ($search === null) {
            return [null, null, null, null];
        }

        if ($searchType === 'email') {
            if (mb_strlen($search) > 255) {
                $errors['search'] = 'Email search is too long';
            }

            return [null, null, null, $search];
        }

        if ($searchType === 'nickname') {
            if (mb_strlen($search) > 120) {
                $errors['search'] = 'Nickname search is too long';
            }

            return [null, null, $search, null];
        }

        // name search uses both names to match composite index
        $parts = preg_split('/\s+/', $search, 2, PREG_SPLIT_NO_EMPTY);
        if ($parts === false || count($parts) !== 2) {
            $errors['search'] = 'Enter first and last name';
            return [null, null, null, null];
        }

        if (mb_strlen($parts[0]) > 80 || mb_strlen($parts[1]) > 80) {
            $errors['search'] = 'Name search is too long';
            return [null, null, null, null];
        }

        return [$parts[0], $parts[1], null, null];
    }

    private function text(mixed $value, int $maxLength, string $field, array &$errors): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_string($value) && !is_numeric($value)) {
            $errors[$field] = 'Invalid value';
            return null;
        }

        $normalized = mb_strtolower(trim((string) $value));
        if ($normalized === '') {
            return null;
        }

        if (mb_strlen($normalized) > $maxLength) {
            $errors[$field] = 'Value is too long';
            return null;
        }

        return $normalized;
    }

    private function active(mixed $value, array &$errors): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $value = mb_strtolower($value);
        }

        if ($value === '1' || $value === 1 || $value === true || $value === 'true') {
            return true;
        }

        if ($value === '0' || $value === 0 || $value === false || $value === 'false') {
            return false;
        }

        $errors['active'] = 'Invalid active filter';
        return null;
    }

    private function limit(mixed $value, int $defaultLimit, array &$errors): int
    {
        if ($value === null || $value === '') {
            return $defaultLimit;
        }

        $limit = filter_var($value, FILTER_VALIDATE_INT);
        if ($limit === false || $limit < 1 || $limit > 100) {
            $errors['limit'] = 'Limit must be between 1 and 100';
            return $defaultLimit;
        }

        return $limit;
    }

    private function optionalPositiveInt(mixed $value, string $name, array &$errors): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $int = filter_var($value, FILTER_VALIDATE_INT);
        if ($int === false || $int < 1) {
            $errors[$name] = 'Invalid cursor value';
            return null;
        }

        return $int;
    }

    private function direction(mixed $value, array &$errors): string
    {
        if ($value === null || $value === '') {
            return 'next';
        }

        if ($value === 'n') {
            return 'next';
        }

        if ($value === 'p') {
            return 'prev';
        }

        $errors['d'] = 'Unsupported direction';
        return 'next';
    }
}
