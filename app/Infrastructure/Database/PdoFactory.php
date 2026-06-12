<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use App\Infrastructure\Config\AppConfig;
use PDO;

final class PdoFactory
{
    public function __construct(private readonly AppConfig $config)
    {
    }

    public function create(): PDO
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $multiStatements = defined('Pdo\Mysql::ATTR_MULTI_STATEMENTS')
            ? constant('Pdo\Mysql::ATTR_MULTI_STATEMENTS')
            : constant('PDO::MYSQL_ATTR_MULTI_STATEMENTS');
        $options[$multiStatements] = true;

        return new PDO(
            $this->config->dbDsn(),
            $this->config->dbUser(),
            $this->config->dbPassword(),
            $options,
        );
    }
}
