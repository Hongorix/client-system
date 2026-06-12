<?php

declare(strict_types=1);

namespace App\Infrastructure\Comment;

use App\Domain\Comment\ActivityCommentRepository;
use PDO;

final class MariaDbCommentRepository implements ActivityCommentRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function add(int $activityId, string $operatorName, string $body): array
    {
        $statement = $this->pdo->prepare('INSERT INTO activity_comments (activity_id, operator_name, body, created_at) VALUES (:activity_id, :operator_name, :body, NOW())');
        $statement->execute([
            'activity_id' => $activityId,
            'operator_name' => $operatorName,
            'body' => $body,
        ]);

        $id = (int) $this->pdo->lastInsertId();
        $select = $this->pdo->prepare('SELECT id, activity_id, operator_name, body, created_at FROM activity_comments WHERE id = :id LIMIT 1');
        $select->execute(['id' => $id]);

        return $select->fetch();
    }
}
