<?php

declare(strict_types=1);

use Nette\Application\Application;

$container = require dirname(__DIR__) . '/app/Bootstrap.php';
$container->getByType(Application::class)->run();

