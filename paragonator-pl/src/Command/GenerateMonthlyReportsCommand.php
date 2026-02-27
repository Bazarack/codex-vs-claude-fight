<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\UserRepository;
use App\Service\MonthlyReportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:generate-monthly-reports', description: 'Generowanie raportow miesiecznych')]
class GenerateMonthlyReportsCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly MonthlyReportService $monthlyReportService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('month', null, InputOption::VALUE_REQUIRED, 'Miesiac raportu (YYYY-MM-01)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $monthOption = $input->getOption('month');
        $month = $monthOption ? new \DateTimeImmutable((string) $monthOption) : new \DateTimeImmutable('first day of this month');

        foreach ($this->userRepository->findAll() as $user) {
            $report = $this->monthlyReportService->generateForUser($user, $month);
            $output->writeln(sprintf('Generated report for %s (%s)', $user->getEmail(), $report->getMonth()->format('Y-m')));
        }

        return Command::SUCCESS;
    }
}
