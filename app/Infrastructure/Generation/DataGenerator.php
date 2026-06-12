<?php

declare(strict_types=1);

namespace App\Infrastructure\Generation;

use App\Infrastructure\Database\PdoFactory;
use PDO;

final class DataGenerator
{
    public function __construct(private readonly PdoFactory $pdoFactory)
    {
    }

    public function customerCount(): int
    {
        $row = $this->pdo()->query('SELECT COUNT(*) AS total FROM customers')->fetch();

        return (int) ($row['total'] ?? 0);
    }

    public function generate(int $customers, int $activitiesPerCustomer, int $commentsPerActivity, int $batch, callable $logger): void
    {
        // db procedures generate rows faster than php loops
        $customerBatch = 0;
        while ($this->maxId('customers') < $customers) {
            $before = $this->maxId('customers');
            $this->call('generate_customers', [$customers, $batch]);
            $after = $this->maxId('customers');
            ++$customerBatch;
            $logger(sprintf('customers batch %d: %d/%d (+%d)', $customerBatch, min($after, $customers), $customers, max(0, $after - $before)));

            if ($after <= $before) {
                throw new \RuntimeException('Customer generation did not make progress');
            }
        }

        if ($activitiesPerCustomer > 0) {
            $activityBatch = 0;
            $targetCustomerId = $this->maxId('customers');
            // high water loops allow safe resume after stop
            while ($this->stateValue('activities_customer_high_water') < $targetCustomerId) {
                $before = $this->stateValue('activities_customer_high_water');
                $this->call('generate_activities', [$activitiesPerCustomer, $batch]);
                $after = $this->stateValue('activities_customer_high_water');
                ++$activityBatch;
                $processed = max(0, $after - $before);
                $logger(sprintf(
                    'activities batch %d: customers %d/%d (+%d), rows +%d',
                    $activityBatch,
                    min($after, $targetCustomerId),
                    $targetCustomerId,
                    $processed,
                    $processed * $activitiesPerCustomer,
                ));

                if ($after <= $before) {
                    throw new \RuntimeException('Activity generation did not make progress');
                }
            }
        }

        if ($commentsPerActivity > 0) {
            $commentBatch = 0;
            $targetActivityId = $this->maxId('customer_activities');
            // high water loops allow safe resume after stop
            while ($this->stateValue('comments_activity_high_water') < $targetActivityId) {
                $before = $this->stateValue('comments_activity_high_water');
                $this->call('generate_comments', [$commentsPerActivity, $batch]);
                $after = $this->stateValue('comments_activity_high_water');
                ++$commentBatch;
                $processed = max(0, $after - $before);
                $logger(sprintf(
                    'comments batch %d: activities %d/%d (+%d), rows +%d',
                    $commentBatch,
                    min($after, $targetActivityId),
                    $targetActivityId,
                    $processed,
                    $processed * $commentsPerActivity,
                ));

                if ($after <= $before) {
                    throw new \RuntimeException('Comment generation did not make progress');
                }
            }
        }
    }

    private function maxId(string $table): int
    {
        // whitelist table names before building progress sql
        if (!in_array($table, ['customers', 'customer_activities'], true)) {
            throw new \InvalidArgumentException("Unsupported progress table {$table}");
        }

        $row = $this->pdo()->query("SELECT COALESCE(MAX(id), 0) AS value FROM {$table}")->fetch();

        return (int) ($row['value'] ?? 0);
    }

    private function stateValue(string $key): int
    {
        $statement = $this->pdo()->prepare('SELECT CAST(state_value AS UNSIGNED) AS value FROM generation_state WHERE state_key = :key');
        $statement->execute(['key' => $key]);
        $row = $statement->fetch();

        return (int) ($row['value'] ?? 0);
    }

    private function call(string $procedure, array $arguments): void
    {
        // procedure names stay internal to avoid sql injection
        $placeholders = implode(', ', array_fill(0, count($arguments), '?'));
        $statement = $this->pdo()->prepare("CALL {$procedure}({$placeholders})");
        foreach ($arguments as $index => $argument) {
            $statement->bindValue($index + 1, $argument, PDO::PARAM_INT);
        }
        $statement->execute();
        $statement->closeCursor();
    }

    private function pdo(): PDO
    {
        static $pdo = null;
        if (!$pdo instanceof PDO) {
            $pdo = $this->pdoFactory->create();
        }

        return $pdo;
    }
}
