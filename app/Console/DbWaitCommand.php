<?php

declare(strict_types=1);

namespace App\Console;

use App\Infrastructure\Database\PdoFactory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

final class DbWaitCommand extends Command
{
    public function __construct(private readonly PdoFactory $pdoFactory)
    {
        parent::__construct('app:db-wait');
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Waits for database connectivity')
            ->addOption('timeout', null, InputOption::VALUE_REQUIRED, 'seconds to wait', '60');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $timeout = (int) $input->getOption('timeout');
        $deadline = time() + max(1, $timeout);
        do {
            try {
                $pdo = $this->pdoFactory->create();
                $pdo->query('SELECT 1');
                $output->writeln('database ready');
                return Command::SUCCESS;
            } catch (\Throwable) {
                sleep(1);
            }
        } while (time() < $deadline);

        $output->writeln('database not ready');
        return Command::FAILURE;
    }
}

