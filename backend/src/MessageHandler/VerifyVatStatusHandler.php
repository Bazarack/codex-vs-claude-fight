<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Entity\VatVerificationLog;
use App\Message\VerifyVatStatusMessage;
use App\Repository\ContractorRepository;
use App\Service\VatWhiteListService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler]
final class VerifyVatStatusHandler
{
    public function __construct(
        private readonly ContractorRepository $contractorRepository,
        private readonly VatWhiteListService $vatWhiteListService,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(VerifyVatStatusMessage $message): void
    {
        $contractor = $this->contractorRepository->find(Uuid::fromString($message->getContractorId()));

        if ($contractor === null) {
            $this->logger->warning('Kontrahent nie znaleziony: {id}', [
                'id' => $message->getContractorId(),
            ]);

            return;
        }

        $nip = $contractor->getNip();

        try {
            $result = $this->vatWhiteListService->verifyNip($nip, new \DateTimeImmutable());

            $status = $result['status'] ?? 'unknown';

            $log = new VatVerificationLog();
            $log->setContractor($contractor);
            $log->setNip($nip);
            $log->setVerificationDate(new \DateTimeImmutable());
            $log->setStatus($status);
            $log->setResponse($result);

            $contractor->setVatStatus($status);
            $contractor->setUpdatedAt(new \DateTimeImmutable());

            $this->entityManager->persist($log);
            $this->entityManager->flush();

            $this->logger->info('Weryfikacja VAT zakończona dla NIP {nip}: {status}', [
                'nip' => $nip,
                'status' => $status,
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('Błąd weryfikacji VAT dla NIP {nip}: {error}', [
                'nip' => $nip,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
