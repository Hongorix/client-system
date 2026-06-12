<?php

declare(strict_types=1);

namespace App\Infrastructure\Migration;

use App\Infrastructure\Database\PdoFactory;
use PDO;

final class MigrationRunner
{
    public function __construct(
        private readonly PdoFactory $pdoFactory,
        private readonly string $migrationPath,
    ) {
    }

    public function run(callable $logger): void
    {
        $pdo = $this->pdo();
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(255) PRIMARY KEY, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $applied = $this->applied();
        $files = glob($this->migrationPath . '/*.sql') ?: [];
        sort($files, SORT_STRING);

        foreach ($files as $file) {
            $version = basename($file);
            if (isset($applied[$version])) {
                $logger("skipping {$version}");
                continue;
            }

            $logger("applying {$version}");
            $sql = file_get_contents($file);
            if ($sql === false) {
                throw new \RuntimeException("Cannot read migration {$version}");
            }

            $pdo->exec($sql);
            $statement = $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (:version)');
            $statement->execute(['version' => $version]);
        }
    }

    private function applied(): array
    {
        $rows = $this->pdo()->query('SELECT version FROM schema_migrations')->fetchAll();
        $applied = [];
        foreach ($rows as $row) {
            $applied[(string) $row['version']] = true;
        }

        return $applied;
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
