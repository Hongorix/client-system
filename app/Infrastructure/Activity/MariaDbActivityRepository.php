<?php

declare(strict_types=1);

namespace App\Infrastructure\Activity;

use App\Domain\Activity\ActivityRepository;
use App\Domain\Cursor\CursorPayload;
use PDO;

final class MariaDbActivityRepository implements ActivityRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function add(int $customerId, int $activityTypeId, string $details): array
    {
        $statement = $this->pdo->prepare('INSERT INTO customer_activities (customer_id, activity_type_id, details, created_at) VALUES (:customer_id, :activity_type_id, :details, NOW())');
        $statement->execute([
            'customer_id' => $customerId,
            'activity_type_id' => $activityTypeId,
            'details' => $details,
        ]);

        $statement = $this->pdo->prepare('SELECT a.id, a.customer_id, a.details, a.created_at, t.code AS activity_type, t.label AS activity_label FROM customer_activities a INNER JOIN activity_types t ON t.id = a.activity_type_id WHERE a.id = :id LIMIT 1');
        $statement->execute(['id' => (int) $this->pdo->lastInsertId()]);
        $row = $statement->fetch();
        if ($row === false) {
            throw new \RuntimeException('Inserted activity could not be loaded');
        }

        $row['comments'] = [];
        return $row;
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, customer_id, activity_type_id, details, created_at FROM customer_activities WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function listForCustomer(int $customerId, int $limit, ?CursorPayload $cursor): array
    {
        $params = ['customer_id' => $customerId];
        $where = ['a.customer_id = :customer_id'];

        if ($cursor !== null) {
            $where[] = '(a.created_at < :cursor_created_at_1 OR (a.created_at = :cursor_created_at_2 AND a.id < :cursor_id))';
            $createdAt = (string) ($cursor->values['created_at'] ?? '');
            $params['cursor_created_at_1'] = $createdAt;
            $params['cursor_created_at_2'] = $createdAt;
            $params['cursor_id'] = (int) ($cursor->values['id'] ?? 0);
        }

        $sql = 'SELECT a.id, a.customer_id, a.details, a.created_at, t.code AS activity_type, t.label AS activity_label FROM customer_activities a INNER JOIN activity_types t ON t.id = a.activity_type_id WHERE ' . implode(' AND ', $where) . ' ORDER BY a.created_at DESC, a.id DESC LIMIT ' . ($limit + 1);
        $statement = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value);
        }
        $statement->execute();
        $activities = $statement->fetchAll();

        if ($activities === []) {
            return [];
        }

        // load comments in one query to avoid per activity queries
        $commentMap = $this->commentsFor(array_column($activities, 'id'));
        foreach ($activities as &$activity) {
            $activity['comments'] = $commentMap[(int) $activity['id']] ?? [];
        }
        unset($activity);

        return $activities;
    }

    public function listTypes(): array
    {
        return $this->pdo->query('SELECT id, code, label FROM activity_types ORDER BY id ASC')->fetchAll();
    }

    private function commentsFor(array $activityIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $activityIds)));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $statement = $this->pdo->prepare("SELECT id, activity_id, operator_name, body, created_at FROM activity_comments WHERE activity_id IN ({$placeholders}) ORDER BY activity_id ASC, created_at ASC, id ASC");
        foreach ($ids as $index => $id) {
            $statement->bindValue($index + 1, $id, PDO::PARAM_INT);
        }
        $statement->execute();

        $map = [];
        foreach ($statement->fetchAll() as $row) {
            $map[(int) $row['activity_id']][] = $row;
        }

        return $map;
    }
}
