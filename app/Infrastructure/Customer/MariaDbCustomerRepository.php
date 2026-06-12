<?php

declare(strict_types=1);

namespace App\Infrastructure\Customer;

use App\Domain\Cursor\CursorPayload;
use App\Domain\Customer\CustomerRepository;
use App\Domain\Customer\CustomerSearchCriteria;
use App\Domain\Shared\LikeEscaper;
use PDO;

final class MariaDbCustomerRepository implements CustomerRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function add(string $firstName, string $lastName, string $nickname, string $email, bool $active): array
    {
        $statement = $this->pdo->prepare('INSERT INTO customers (first_name, last_name, nickname, email, is_active, created_at) VALUES (:first_name, :last_name, :nickname, :email, :active, NOW())');
        $statement->execute([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'nickname' => $nickname,
            'email' => $email,
            'active' => $active ? 1 : 0,
        ]);

        $customer = $this->findById((int) $this->pdo->lastInsertId());
        if ($customer === null) {
            throw new \RuntimeException('Inserted customer could not be loaded');
        }

        return $customer;
    }

    public function search(CustomerSearchCriteria $criteria, ?CursorPayload $cursor): array
    {
        $params = [];
        $where = $this->filters($criteria, $params);
        $cursorWhere = $this->cursorWhere($criteria->sort, $cursor, $criteria->direction, $params);
        if ($cursorWhere !== null) {
            $where[] = $cursorWhere;
        }

        $from = 'customers' . $this->indexHint($criteria);
        // keep wide rows out of the index scan
        $innerSql = 'SELECT id FROM ' . $from;
        if ($where !== []) {
            $innerSql .= ' WHERE ' . implode(' AND ', $where);
        }
        $innerSql .= ' ORDER BY ' . $this->orderBy($criteria->sort, $criteria->direction === 'prev');
        $innerSql .= ' LIMIT ' . ($criteria->limit + 1);

        $sql = $this->selectSql('c')
            . " INNER JOIN ({$innerSql}) page ON page.id = c.id"
            . ' ORDER BY ' . $this->orderBy($criteria->sort, $criteria->direction === 'prev', 'c.');

        $statement = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value);
        }
        $statement->execute();

        return $statement->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare($this->selectSql() . ' WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function countCustomers(): int
    {
        $row = $this->pdo->query('SELECT COUNT(*) AS total FROM customers')->fetch();

        return (int) ($row['total'] ?? 0);
    }

    private function selectSql(?string $alias = null): string
    {
        if ($alias === null) {
            return 'SELECT id, first_name, last_name, nickname, email, is_active, created_at, first_name_norm, last_name_norm, nickname_norm FROM customers';
        }

        return "SELECT {$alias}.id, {$alias}.first_name, {$alias}.last_name, {$alias}.nickname, {$alias}.email, {$alias}.is_active, {$alias}.created_at, {$alias}.first_name_norm, {$alias}.last_name_norm, {$alias}.nickname_norm FROM customers {$alias}";
    }

    private function indexHint(?CustomerSearchCriteria $criteria): string
    {
        if ($criteria === null) {
            return '';
        }

        // force matching index to avoid bad plans on large tables
        $index = match (true) {
            $criteria->email !== null => $this->emailSearchIndex(),
            $criteria->nickname !== null => $this->nicknameSearchIndex(),
            $criteria->firstName !== null && $criteria->lastName !== null => $this->nameSearchIndex(),
            default => 'idx_customers_created_id',
        };

        return " FORCE INDEX ({$index})";
    }

    private function nameSearchIndex(): string
    {
        return 'idx_customers_name_status_created_id';
    }

    private function emailSearchIndex(): string
    {
        return 'idx_customers_email_status_created_id';
    }

    private function nicknameSearchIndex(): string
    {
        return 'idx_customers_nickname_status_created_id';
    }

    private function filters(CustomerSearchCriteria $criteria, array &$params): array
    {
        $where = [];

        if ($criteria->active !== null) {
            $where[] = 'is_active = :active';
            $params['active'] = $criteria->active ? 1 : 0;
        }

        if ($criteria->firstName !== null) {
            // prefix search keeps index range scans usable
            $where[] = "first_name_norm LIKE :first_name ESCAPE '\\\\'";
            $params['first_name'] = LikeEscaper::escapePrefix($criteria->firstName);
        }

        if ($criteria->lastName !== null) {
            $where[] = "last_name_norm LIKE :last_name ESCAPE '\\\\'";
            $params['last_name'] = LikeEscaper::escapePrefix($criteria->lastName);
        }

        if ($criteria->nickname !== null) {
            $where[] = "nickname_norm LIKE :nickname ESCAPE '\\\\'";
            $params['nickname'] = LikeEscaper::escapePrefix($criteria->nickname);
        }

        if ($criteria->email !== null) {
            $where[] = "email LIKE :email ESCAPE '\\\\'";
            $params['email'] = LikeEscaper::escapePrefix($criteria->email);
        }

        return $where;
    }

    private function orderBy(string $sort, bool $reverse = false, string $prefix = ''): string
    {
        if ($reverse) {
            return match ($sort) {
                'created_asc' => "{$prefix}created_at DESC, {$prefix}id DESC",
                default => "{$prefix}created_at ASC, {$prefix}id ASC",
            };
        }

        return match ($sort) {
            'created_asc' => "{$prefix}created_at ASC, {$prefix}id ASC",
            default => "{$prefix}created_at DESC, {$prefix}id DESC",
        };
    }

    private function cursorWhere(string $sort, ?CursorPayload $cursor, string $direction, array &$params): ?string
    {
        if ($cursor === null) {
            return null;
        }

        $cursorDirection = (string) ($cursor->values['d'] ?? $cursor->values['direction'] ?? $direction);
        $before = $cursorDirection === 'p' || $cursorDirection === 'prev';

        // flip comparison when moving backward
        return match ($sort) {
            'created_asc' => $this->createdCursor($cursor, $params, $before ? '<' : '>'),
            default => $this->createdCursor($cursor, $params, $before ? '>' : '<'),
        };
    }

    private function createdCursor(CursorPayload $cursor, array &$params, string $operator): string
    {
        $createdAt = (string) ($cursor->values['n'] ?? $cursor->values['c'] ?? $cursor->values['created_at'] ?? '');
        $params['cursor_created_at_1'] = $createdAt;
        $params['cursor_created_at_2'] = $createdAt;
        $params['cursor_id'] = (int) ($cursor->values['i'] ?? $cursor->values['id'] ?? 0);

        return "(created_at {$operator} :cursor_created_at_1 OR (created_at = :cursor_created_at_2 AND id {$operator} :cursor_id))";
    }


}
