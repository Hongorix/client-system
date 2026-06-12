<?php

declare(strict_types=1);

namespace App\Console;

use App\Infrastructure\Migration\MigrationRunner;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class MigrateCommand extends Command
{
    public function __construct(private readonly MigrationRunner $migrations)
    {
        parent::__construct('app:migrate');
    }

    protected function configure(): void
    {
        $this->setDescription('Runs database migrations');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->migrations->run(static fn (string $message) => $output->writeln($message));
        $output->writeln('migrations complete');

        return Command::SUCCESS;
    }
}

