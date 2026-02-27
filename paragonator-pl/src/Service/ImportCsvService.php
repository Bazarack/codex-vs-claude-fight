<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Contractor;
use App\Entity\Document;
use App\Entity\User;
use App\Repository\ContractorRepository;
use App\Repository\DocumentRepository;
use Doctrine\ORM\EntityManagerInterface;
use League\Csv\Reader;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ImportCsvService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ContractorRepository $contractorRepository,
        private readonly DocumentRepository $documentRepository,
        private readonly NipValidatorService $nipValidator,
        private readonly NbpApiClient $nbpApiClient,
        private readonly DocumentCalculationService $calculationService,
    ) {
    }

    public function import(User $owner, UploadedFile $file): array
    {
        $csv = Reader::createFromPath($file->getRealPath());
        $csv->setHeaderOffset(0);

        $inserted = 0;
        $skipped = 0;

        foreach ($csv->getRecords() as $row) {
            $nip = $this->nipValidator->normalize((string) ($row['nip'] ?? ''));
            if (!$this->nipValidator->isValid($nip)) {
                $skipped++;
                continue;
            }

            $dateString = (string) ($row['date'] ?? date('Y-m-d'));
            $sourceHash = hash('sha256', implode('|', [
                (string) $owner->getId(),
                $dateString,
                $nip,
                (string) ($row['gross'] ?? ''),
                (string) ($row['category'] ?? ''),
            ]));

            if ($this->documentRepository->findBySourceHash($owner, $sourceHash) !== null) {
                $skipped++;
                continue;
            }

            $contractor = $this->contractorRepository->findOneBy(['owner' => $owner, 'nip' => $nip]);
            if (!$contractor) {
                $contractor = (new Contractor())
                    ->setOwner($owner)
                    ->setNip($nip)
                    ->setName((string) ($row['contractor_name'] ?? ('Kontrahent ' . $nip)))
                    ->setAddress($row['contractor_address'] ?? null)
                    ->setRegon($row['regon'] ?? null)
                    ->setVatStatus($row['vat_status'] ?? null);
                $this->entityManager->persist($contractor);
            }

            $document = (new Document())
                ->setOwner($owner)
                ->setContractor($contractor)
                ->setDocumentDate(new \DateTimeImmutable($dateString))
                ->setCurrency((string) ($row['currency'] ?? 'PLN'))
                ->setCategory((string) ($row['category'] ?? 'inne'))
                ->setStatus((string) ($row['status'] ?? Document::STATUS_DRAFT))
                ->setNetAmount(number_format((float) ($row['net'] ?? 0), 2, '.', ''))
                ->setVatAmount(number_format((float) ($row['vat'] ?? 0), 2, '.', ''))
                ->setGrossAmount(number_format((float) ($row['gross'] ?? 0), 2, '.', ''))
                ->setSourceHash($sourceHash);

            if ($document->getCurrency() !== 'PLN') {
                $rate = $this->nbpApiClient->getRateForDate($document->getCurrency(), $document->getDocumentDate());
                $document
                    ->setExchangeRate(number_format($rate, 6, '.', ''))
                    ->setPlnNetAmount($this->calculationService->convertAmount($document->getNetAmount(), $rate))
                    ->setPlnVatAmount($this->calculationService->convertAmount($document->getVatAmount(), $rate))
                    ->setPlnGrossAmount($this->calculationService->convertAmount($document->getGrossAmount(), $rate));
            } else {
                $document
                    ->setExchangeRate('1.000000')
                    ->setPlnNetAmount($document->getNetAmount())
                    ->setPlnVatAmount($document->getVatAmount())
                    ->setPlnGrossAmount($document->getGrossAmount());
            }

            $this->entityManager->persist($document);
            $inserted++;
        }

        $this->entityManager->flush();

        return ['inserted' => $inserted, 'skipped' => $skipped];
    }
}
