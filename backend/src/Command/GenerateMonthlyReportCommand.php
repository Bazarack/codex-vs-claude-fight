<?php

declare(strict_types=1);

namespace App\Command;

use App\Message\GenerateMonthlyReportMessage;
use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(
    name: 'app:generate-monthly-report',
    description: 'Generowanie raportów miesięcznych',
)]
final class GenerateMonthlyReportCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly MessageBusInterface $messageBus,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $previousMonth = new \DateTimeImmutable('first day of previous month');

        $this
            ->addOption('year', null, InputOption::VALUE_REQUIRED, 'Rok raportu', (string) (int) $previousMonth->format('Y'))
            ->addOption('month', null, InputOption::VALUE_REQUIRED, 'Miesiąc raportu', (string) (int) $previousMonth->format('m'));
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $year = (int) $input->getOption('year');
        $month = (int) $input->getOption('month');

        if ($month < 1 || $month > 12) {
            $io->error('Miesiąc musi być liczbą od 1 do 12.');

            return Command::FAILURE;
        }

        if ($year < 2000 || $year > 2100) {
            $io->error('Rok musi być liczbą od 2000 do 2100.');

            return Command::FAILURE;
        }

        $io->title(sprintf('Generowanie raportów miesięcznych za %d-%02d', $year, $month));

        $users = $this->userRepository->findAll();
        $count = count($users);

        if ($count === 0) {
            $io->warning('Brak użytkowników w systemie.');

            return Command::SUCCESS;
        }

        $io->info(sprintf('Znaleziono %d użytkowników.', $count));

        $dispatched = 0;

        foreach ($users as $user) {
            $this->messageBus->dispatch(
                new GenerateMonthlyReportMessage(
                    $user->getId()->toRfc4122(),
                    $year,
                    $month,
                )
            );

            $dispatched++;
        }

        $io->success(sprintf('Wysłano %d wiadomości do generowania raportów za %d-%02d.', $dispatched, $year, $month));

        return Command::SUCCESS;
    }
}
