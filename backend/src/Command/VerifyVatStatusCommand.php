<?php

declare(strict_types=1);

namespace App\Command;

use App\Message\VerifyVatStatusMessage;
use App\Repository\ContractorRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(
    name: 'app:verify-vat-status',
    description: 'Codzienna weryfikacja statusu VAT kontrahentów',
)]
final class VerifyVatStatusCommand extends Command
{
    public function __construct(
        private readonly ContractorRepository $contractorRepository,
        private readonly MessageBusInterface $messageBus,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Weryfikacja statusu VAT kontrahentów');

        $contractors = $this->contractorRepository->findAllForVatVerification();
        $count = count($contractors);

        if ($count === 0) {
            $io->warning('Brak kontrahentów do weryfikacji.');

            return Command::SUCCESS;
        }

        $io->info(sprintf('Znaleziono %d kontrahentów do weryfikacji.', $count));

        $progressBar = new ProgressBar($output, $count);
        $progressBar->start();

        $dispatched = 0;

        foreach ($contractors as $contractor) {
            $this->messageBus->dispatch(
                new VerifyVatStatusMessage($contractor->getId()->toRfc4122())
            );

            $dispatched++;
            $progressBar->advance();
        }

        $progressBar->finish();
        $io->newLine(2);

        $io->success(sprintf('Wysłano %d wiadomości do weryfikacji VAT.', $dispatched));

        return Command::SUCCESS;
    }
}
