<?php

declare(strict_types=1);

namespace App\Infrastructure\Config;

final class AppConfig
{
    public function dbDsn(): string
    {
        return getenv('DB_DSN') ?: 'mysql:host=127.0.0.1;port=3306;dbname=support;charset=utf8mb4';
    }

    public function dbUser(): string
    {
        return getenv('DB_USER') ?: 'support';
    }

    public function dbPassword(): string
    {
        return getenv('DB_PASSWORD') ?: 'support';
    }

    public function appSecret(): string
    {
        return getenv('APP_SECRET') ?: 'local-dev-secret-change-me';
    }
}

