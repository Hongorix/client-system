<?php

declare(strict_types=1);

use Nette\Bootstrap\Configurator;

require dirname(__DIR__) . '/vendor/autoload.php';

$rootDir = dirname(__DIR__);
$debug = filter_var(getenv('APP_DEBUG') ?: '0', FILTER_VALIDATE_BOOL);

$configurator = new Configurator();
$configurator->setDebugMode($debug);
$configurator->enableTracy($rootDir . '/var/log');
$configurator->setTempDirectory($rootDir . '/var/temp');
$configurator->addDynamicParameters([
    'rootDir' => $rootDir,
    'appDir' => __DIR__,
    'wwwDir' => $rootDir . '/www',
]);
$configurator->addConfig($rootDir . '/config/common.neon');

return $configurator->createContainer();

