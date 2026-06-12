<?php

declare(strict_types=1);

namespace App\Console;

use App\Infrastructure\Generation\DataGenerator;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

final class GenerateDataCommand extends Command
{
    public function __construct(private readonly DataGenerator $generator)
    {
        parent::__construct('app:generate-data');
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Generates customers activities and comments in MariaDB')
            ->addOption('mode', null, InputOption::VALUE_REQUIRED, 'demo or large', 'demo')
            ->addOption('customers', null, InputOption::VALUE_REQUIRED, 'target customer count')
            ->addOption('activities-per-customer', null, InputOption::VALUE_REQUIRED, 'generated activities per customer', '3')
            ->addOption('comments-per-activity', null, InputOption::VALUE_REQUIRED, 'generated comments per activity', '1')
            ->addOption('batch', null, InputOption::VALUE_REQUIRED, 'rows per chunk', '50000')
            ->addOption('skip-if-not-empty', null, InputOption::VALUE_NONE, 'skip generation when customers exist');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ((bool) $input->getOption('skip-if-not-empty') && $this->generator->customerCount() > 0) {
            $output->writeln('database already has customers');
            return Command::SUCCESS;
        }

        $mode = (string) $input->getOption('mode');
        $defaultCustomers = $mode === 'large' ? 50000000 : 5000;
        $customers = $this->positiveInt($input->getOption('customers') ?? $defaultCustomers, 'customers');
        $activitiesPerCustomer = $this->nonNegativeInt($input->getOption('activities-per-customer'), 'activities-per-customer');
        $commentsPerActivity = $this->nonNegativeInt($input->getOption('comments-per-activity'), 'comments-per-activity');
        $batch = min(1000000, $this->positiveInt($input->getOption('batch'), 'batch'));

        $output->writeln("generating mode {$mode}");
        $this->generator->generate(
            $customers,
            $activitiesPerCustomer,
            $commentsPerActivity,
            $batch,
            static fn (string $message) => $output->writeln($message),
        );
        $output->writeln('generation complete');

        return Command::SUCCESS;
    }

    private function positiveInt(mixed $value, string $name): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT);
        if ($int === false || $int < 1) {
            throw new \InvalidArgumentException("{$name} must be positive");
        }

        return $int;
    }

    private function nonNegativeInt(mixed $value, string $name): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT);
        if ($int === false || $int < 0) {
            throw new \InvalidArgumentException("{$name} must be zero or positive");
        }

        return $int;
    }
}
