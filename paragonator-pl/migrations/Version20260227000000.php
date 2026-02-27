<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260227000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Initial schema for Paragonator PL';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform), 'Migration can only be executed safely on postgresql.');

        $this->addSql('CREATE TABLE app_user (id SERIAL NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, api_token VARCHAR(64) DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_user_email ON app_user (email)');
        $this->addSql('CREATE UNIQUE INDEX uniq_user_api_token ON app_user (api_token)');

        $this->addSql('CREATE TABLE contractor (id SERIAL NOT NULL, owner_id INT NOT NULL, nip VARCHAR(10) NOT NULL, regon VARCHAR(14) DEFAULT NULL, name VARCHAR(255) NOT NULL, address TEXT DEFAULT NULL, vat_status VARCHAR(50) DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_contractor_owner ON contractor (owner_id)');
        $this->addSql('CREATE INDEX idx_contractor_nip ON contractor (nip)');
        $this->addSql('CREATE UNIQUE INDEX uniq_owner_nip ON contractor (owner_id, nip)');
        $this->addSql('ALTER TABLE contractor ADD CONSTRAINT fk_contractor_owner FOREIGN KEY (owner_id) REFERENCES app_user (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('CREATE TABLE document (id SERIAL NOT NULL, owner_id INT NOT NULL, contractor_id INT NOT NULL, document_date DATE NOT NULL, currency VARCHAR(3) NOT NULL, net_amount NUMERIC(12, 2) NOT NULL, vat_amount NUMERIC(12, 2) NOT NULL, gross_amount NUMERIC(12, 2) NOT NULL, category VARCHAR(120) NOT NULL, status VARCHAR(20) NOT NULL, exchange_rate NUMERIC(12, 6) DEFAULT NULL, pln_net_amount NUMERIC(12, 2) DEFAULT NULL, pln_vat_amount NUMERIC(12, 2) DEFAULT NULL, pln_gross_amount NUMERIC(12, 2) DEFAULT NULL, source_hash VARCHAR(64) DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_document_owner ON document (owner_id)');
        $this->addSql('CREATE INDEX idx_document_contractor ON document (contractor_id)');
        $this->addSql('CREATE INDEX idx_document_date ON document (document_date)');
        $this->addSql('CREATE INDEX idx_document_category ON document (category)');
        $this->addSql('CREATE UNIQUE INDEX uniq_owner_source_hash ON document (owner_id, source_hash)');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT fk_document_owner FOREIGN KEY (owner_id) REFERENCES app_user (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT fk_document_contractor FOREIGN KEY (contractor_id) REFERENCES contractor (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('CREATE TABLE document_item (id SERIAL NOT NULL, document_id INT NOT NULL, name VARCHAR(255) NOT NULL, quantity NUMERIC(10, 2) NOT NULL, unit_price_net NUMERIC(12, 2) NOT NULL, vat_rate NUMERIC(5, 2) NOT NULL, line_net NUMERIC(12, 2) NOT NULL, line_vat NUMERIC(12, 2) NOT NULL, line_gross NUMERIC(12, 2) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_document_item_document ON document_item (document_id)');
        $this->addSql('ALTER TABLE document_item ADD CONSTRAINT fk_document_item_document FOREIGN KEY (document_id) REFERENCES document (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('CREATE TABLE vat_verification_log (id SERIAL NOT NULL, contractor_id INT NOT NULL, document_id INT DEFAULT NULL, nip VARCHAR(10) NOT NULL, status VARCHAR(80) NOT NULL, checked_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, request_payload JSON NOT NULL, response_payload JSON NOT NULL, source VARCHAR(60) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_vat_contractor ON vat_verification_log (contractor_id)');
        $this->addSql('CREATE INDEX idx_vat_document ON vat_verification_log (document_id)');
        $this->addSql('CREATE INDEX idx_vat_checked_at ON vat_verification_log (checked_at)');
        $this->addSql('ALTER TABLE vat_verification_log ADD CONSTRAINT fk_vat_contractor FOREIGN KEY (contractor_id) REFERENCES contractor (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE vat_verification_log ADD CONSTRAINT fk_vat_document FOREIGN KEY (document_id) REFERENCES document (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('CREATE TABLE monthly_report (id SERIAL NOT NULL, owner_id INT NOT NULL, month DATE NOT NULL, total_gross NUMERIC(12, 2) NOT NULL, category_breakdown JSON NOT NULL, generated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_monthly_owner ON monthly_report (owner_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_owner_month ON monthly_report (owner_id, month)');
        $this->addSql('ALTER TABLE monthly_report ADD CONSTRAINT fk_monthly_owner FOREIGN KEY (owner_id) REFERENCES app_user (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(!($this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform), 'Migration can only be executed safely on postgresql.');

        $this->addSql('DROP TABLE monthly_report');
        $this->addSql('DROP TABLE vat_verification_log');
        $this->addSql('DROP TABLE document_item');
        $this->addSql('DROP TABLE document');
        $this->addSql('DROP TABLE contractor');
        $this->addSql('DROP TABLE app_user');
    }
}
