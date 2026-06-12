<?php

declare(strict_types=1);

namespace App\Domain\Comment;

interface ActivityCommentRepository
{
    public function add(int $activityId, string $operatorName, string $body): array;
}

