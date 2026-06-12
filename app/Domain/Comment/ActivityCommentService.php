<?php

declare(strict_types=1);

namespace App\Domain\Comment;

use App\Domain\Activity\ActivityRepository;
use App\Domain\Shared\ValidationException;

final class ActivityCommentService
{
    public function __construct(
        private readonly ActivityRepository $activities,
        private readonly ActivityCommentRepository $comments,
    ) {
    }

    public function add(int $activityId, string $operatorName, string $body): array
    {
        if ($this->activities->findById($activityId) === null) {
            throw new ValidationException(['activity' => 'Activity not found']);
        }

        $cleanBody = trim($body);
        if ($cleanBody === '') {
            throw new ValidationException(['body' => 'Comment is required']);
        }

        if (mb_strlen($cleanBody) > 2000) {
            throw new ValidationException(['body' => 'Comment is too long']);
        }

        return $this->comments->add($activityId, $operatorName, $cleanBody);
    }
}

