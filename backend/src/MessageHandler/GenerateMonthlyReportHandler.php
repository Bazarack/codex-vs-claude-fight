<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\GenerateMonthlyReportMessage;
use App\Repository\DocumentRepository;
use App\Repository\UserRepository;
use App\Service\DocumentExportService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler]
final class GenerateMonthlyReportHandler
{
    public function __construct(
        private readonly DocumentRepository $documentRepository,
        private readonly UserRepository $userRepository,
        private readonly DocumentExportService $documentExportService,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(GenerateMonthlyReportMessage $message): void
    {
        $user = $this->userRepository->find(Uuid::fromString($message->getUserId()));

        if ($user === null) {
            $this->logger->warning('Użytkownik nie znaleziony: {id}', [
                'id' => $message->getUserId(),
            ]);

            return;
        }

        $year = $message->getYear();
        $month = $message->getMonth();

        try {
            $monthlySummary = $this->documentRepository->getMonthlyExpenseSummary($user, $year);
            $categorySummary = $this->documentRepository->getCategoryExpenseSummary($user, $year, $month);

            $this->documentExportService->exportMonthlyReportToXlsx($monthlySummary, $categorySummary, $year, $month);

            $this->logger->info('Raport miesięczny wygenerowany dla użytkownika {email} ({year}-{month})', [
                'email' => $user->getEmail(),
                'year' => $year,
                'month' => $month,
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('Błąd generowania raportu dla użytkownika {email}: {error}', [
                'email' => $user->getEmail(),
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
