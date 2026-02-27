<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Contractor;
use App\Entity\Document;
use App\Entity\VatVerificationLog;
use Doctrine\ORM\EntityManagerInterface;

class VatVerificationService
{
    public function __construct(
        private readonly VatWhiteListClient $vatWhiteListClient,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function verifyAndLog(Contractor $contractor, \DateTimeImmutable $date, ?Document $document = null): VatVerificationLog
    {
        $result = $this->vatWhiteListClient->checkNip($contractor->getNip(), $date);

        $log = (new VatVerificationLog())
            ->setContractor($contractor)
            ->setDocument($document)
            ->setNip($contractor->getNip())
            ->setStatus((string) ($result['status'] ?? 'unknown'))
            ->setCheckedAt(new \DateTimeImmutable())
            ->setRequestPayload([
                'nip' => $contractor->getNip(),
                'date' => $date->format('Y-m-d'),
            ])
            ->setResponsePayload($result)
            ->setSource('white_list');

        $contractor->setVatStatus((string) ($result['status'] ?? 'unknown'));
        $contractor->touch();

        $this->entityManager->persist($log);
        $this->entityManager->flush();

        return $log;
    }
}
