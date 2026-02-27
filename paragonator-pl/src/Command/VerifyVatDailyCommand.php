<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\ContractorRepository;
use App\Service\VatVerificationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:verify-vat-daily', description: 'Codzienna weryfikacja statusu VAT kontrahentow')]
class VerifyVatDailyCommand extends Command
{
    public function __construct(
        private readonly ContractorRepository $contractorRepository,
        private readonly VatVerificationService $vatVerificationService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $today = new \DateTimeImmutable('today');
        $contractors = $this->contractorRepository->findAll();
        $ok = 0;
        $fail = 0;

        foreach ($contractors as $contractor) {
            try {
                $this->vatVerificationService->verifyAndLog($contractor, $today);
                $ok++;
            } catch (\Throwable $e) {
                $fail++;
                $output->writeln(sprintf('<error>%s (%s): %s</error>', $contractor->getName(), $contractor->getNip(), $e->getMessage()));
            }
        }

        $output->writeln(sprintf('VAT check completed. OK=%d FAIL=%d', $ok, $fail));

        return Command::SUCCESS;
    }
}
