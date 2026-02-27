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
use Psr\Log\LoggerInterface;

class DocumentImportService
{
    private const REQUIRED_COLUMNS = [
        'document_number',
        'date',
        'contractor_nip',
        'currency',
        'amount_net',
        'amount_vat',
        'amount_gross',
        'category',
    ];

    public function __construct(
        private readonly DocumentRepository $documentRepository,
        private readonly ContractorRepository $contractorRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Imports documents from a CSV file.
     *
     * Expected CSV columns: document_number, date, contractor_nip, currency,
     * amount_net, amount_vat, amount_gross, category.
     *
     * The import is idempotent: rows whose document_number already exists
     * for the given owner are skipped. If a contractor with the given NIP
     * does not yet exist for the owner, it is created automatically.
     *
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function importCsv(string $filePath, User $owner): array
    {
        $imported = 0;
        $skipped = 0;
        $errors = [];

        if (!file_exists($filePath) || !is_readable($filePath)) {
            $this->logger->error('CSV import: file not found or not readable.', ['filePath' => $filePath]);

            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => [sprintf('File not found or not readable: %s', $filePath)],
            ];
        }

        try {
            $csv = Reader::createFromPath($filePath, 'r');
            $csv->setHeaderOffset(0);
        } catch (\Exception $e) {
            $this->logger->error('CSV import: failed to open CSV file.', [
                'filePath' => $filePath,
                'error' => $e->getMessage(),
            ]);

            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => [sprintf('Failed to parse CSV file: %s', $e->getMessage())],
            ];
        }

        $header = $csv->getHeader();
        $missingColumns = array_diff(self::REQUIRED_COLUMNS, $header);

        if (!empty($missingColumns)) {
            $errorMsg = sprintf('Missing required CSV columns: %s', implode(', ', $missingColumns));
            $this->logger->error('CSV import: missing columns.', ['missing' => $missingColumns]);

            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => [$errorMsg],
            ];
        }

        $rowNumber = 1; // 1-based (header is row 0)

        foreach ($csv->getRecords() as $record) {
            $rowNumber++;

            try {
                $result = $this->processRow($record, $owner, $rowNumber);

                if ($result === 'imported') {
                    $imported++;
                } elseif ($result === 'skipped') {
                    $skipped++;
                }
            } catch (\Exception $e) {
                $errorMsg = sprintf('Row %d: %s', $rowNumber, $e->getMessage());
                $errors[] = $errorMsg;
                $this->logger->warning('CSV import: row processing failed.', [
                    'row' => $rowNumber,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        try {
            $this->entityManager->flush();
        } catch (\Exception $e) {
            $this->logger->error('CSV import: failed to flush changes to database.', [
                'error' => $e->getMessage(),
            ]);
            $errors[] = sprintf('Database error: %s', $e->getMessage());
        }

        $this->logger->info('CSV import completed.', [
            'filePath' => $filePath,
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => count($errors),
        ]);

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * Processes a single CSV row.
     *
     * @return string 'imported' or 'skipped'
     */
    private function processRow(array $record, User $owner, int $rowNumber): string
    {
        $documentNumber = trim($record['document_number'] ?? '');
        $dateString = trim($record['date'] ?? '');
        $contractorNip = trim($record['contractor_nip'] ?? '');
        $currency = strtoupper(trim($record['currency'] ?? 'PLN'));
        $amountNet = trim($record['amount_net'] ?? '0');
        $amountVat = trim($record['amount_vat'] ?? '0');
        $amountGross = trim($record['amount_gross'] ?? '0');
        $category = trim($record['category'] ?? '');

        if ($documentNumber === '') {
            throw new \InvalidArgumentException('document_number is required.');
        }

        if ($dateString === '') {
            throw new \InvalidArgumentException('date is required.');
        }

        if ($contractorNip === '') {
            throw new \InvalidArgumentException('contractor_nip is required.');
        }

        // Idempotency check: skip if this document already exists for the owner.
        $existing = $this->documentRepository->findByDocumentNumberAndOwner($documentNumber, $owner);

        if ($existing !== null) {
            return 'skipped';
        }

        // Parse date.
        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $dateString);

        if ($date === false) {
            throw new \InvalidArgumentException(sprintf('Invalid date format: "%s". Expected Y-m-d.', $dateString));
        }

        // Format and validate NIP.
        $cleanNip = NipValidator::format($contractorNip);

        if (!NipValidator::validate($cleanNip)) {
            throw new \InvalidArgumentException(sprintf('Invalid NIP: "%s".', $contractorNip));
        }

        // Find or create contractor.
        $contractor = $this->findOrCreateContractor($cleanNip, $owner);

        // Create the document.
        $document = new Document();
        $document->setDocumentNumber($documentNumber);
        $document->setDate($date);
        $document->setContractor($contractor);
        $document->setOwner($owner);
        $document->setCurrency($currency);
        $document->setAmountNet($amountNet);
        $document->setAmountVat($amountVat);
        $document->setAmountGross($amountGross);
        $document->setCategory($category);

        $this->entityManager->persist($document);

        return 'imported';
    }

    /**
     * Finds an existing contractor for the given NIP and owner, or creates a new one.
     */
    private function findOrCreateContractor(string $nip, User $owner): Contractor
    {
        $contractor = $this->contractorRepository->findByNipAndOwner($nip, $owner);

        if ($contractor !== null) {
            return $contractor;
        }

        $contractor = new Contractor();
        $contractor->setNip($nip);
        $contractor->setName(sprintf('Kontrahent NIP %s', $nip));
        $contractor->setOwner($owner);

        $this->entityManager->persist($contractor);

        $this->logger->info('CSV import: created new contractor.', [
            'nip' => $nip,
            'ownerId' => $owner->getId()->toRfc4122(),
        ]);

        return $contractor;
    }
}
