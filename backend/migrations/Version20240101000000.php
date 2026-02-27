<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20240101000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create initial schema: users, contractors, documents, document_items, vat_verification_logs';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE EXTENSION IF NOT EXISTS "uuid-ossp"');

        // Users
        $this->addSql('
            CREATE TABLE app_user (
                id UUID NOT NULL,
                email VARCHAR(180) NOT NULL,
                name VARCHAR(100) NOT NULL,
                roles JSON NOT NULL,
                password VARCHAR(255) NOT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        ');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_88BDF3E9E7927C74 ON app_user (email)');
        $this->addSql("COMMENT ON COLUMN app_user.id IS '(DC2Type:uuid)'");
        $this->addSql("COMMENT ON COLUMN app_user.created_at IS '(DC2Type:datetime_immutable)'");

        // Contractors
        $this->addSql('
            CREATE TABLE contractor (
                id UUID NOT NULL,
                owner_id UUID NOT NULL,
                nip VARCHAR(10) NOT NULL,
                regon VARCHAR(14) DEFAULT NULL,
                name VARCHAR(255) NOT NULL,
                address VARCHAR(500) DEFAULT NULL,
                vat_status VARCHAR(20) DEFAULT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        ');
        $this->addSql("COMMENT ON COLUMN contractor.id IS '(DC2Type:uuid)'");
        $this->addSql("COMMENT ON COLUMN contractor.owner_id IS '(DC2Type:uuid)'");
        $this->addSql("COMMENT ON COLUMN contractor.created_at IS '(DC2Type:datetime_immutable)'");
        $this->addSql("COMMENT ON COLUMN contractor.updated_at IS '(DC2Type:datetime_immutable)'");
        $this->addSql('CREATE INDEX idx_contractor_nip ON contractor (nip)');
        $this->addSql('CREATE INDEX idx_contractor_owner ON contractor (owner_id)');
        $this->addSql('ALTER TABLE contractor ADD CONSTRAINT FK_B93674D77E3C61F9 FOREIGN KEY (owner_id) REFERENCES app_user (id) ON DELETE CASCADE');

        // Documents
        $this->addSql('
            CREATE TABLE document (
                id UUID NOT NULL,
                owner_id UUID NOT NULL,
                contractor_id UUID NOT NULL,
                document_number VARCHAR(100) DEFAULT NULL,
                date DATE NOT NULL,
                currency VARCHAR(3) NOT NULL DEFAULT \'PLN\',
                amount_net NUMERIC(12, 2) NOT NULL,
                amount_vat NUMERIC(12, 2) NOT NULL,
                amount_gross NUMERIC(12, 2) NOT NULL,
                exchange_rate NUMERIC(10, 4) DEFAULT NULL,
                amount_pln NUMERIC(12, 2) DEFAULT NULL,
                category VARCHAR(50) NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT \'draft\',
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        ');
        $this->addSql("COMMENT ON COLUMN document.id IS '(DC2Type:uuid)'");
        $this->addSql("COMMENT ON COLUMN document.owner_id IS '(DC2Type:uuid)'");
        $this->addSql("COMMENT ON COLUMN document.contractor_id IS '(DC2Type:uuid)'");
        $this->addSql("COMMENT ON COLUMN document.date IS '(DC2Type:date_immutable)'");
        $this->addSql("COMMENT ON COLUMN document.created_at IS '(DC2Type:datetime_immutable)'");
        $this->addSql("COMMENT ON COLUMN document.updated_at IS '(DC2Type:datetime_immutable)'");
        $this->addSql('CREATE INDEX idx_document_owner ON document (owner_id)');
        $this->addSql('CREATE INDEX idx_document_contractor ON document (contractor_id)');
        $this->addSql('CREATE INDEX idx_document_date ON document (date)');
        $this->addSql('CREATE INDEX idx_document_status ON document (status)');
        $this->addSql('CREATE INDEX idx_document_category ON document (category)');
        $this->addSql('CREATE UNIQUE INDEX uq_document_number_owner ON document (document_number, owner_id)');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A767E3C61F9 FOREIGN KEY (owner_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A76B0265DC7 FOREIGN KEY (contractor_id) REFERENCES contractor (id)');

        // Document Items
        $this->addSql('
            CREATE TABLE document_item (
                id UUID NOT NULL,
                document_id UUID NOT NULL,
                name VARCHAR(255) NOT NULL,
                quantity NUMERIC(10, 3) NOT NULL,
                unit_price NUMERIC(12, 2) NOT NULL,
                vat_rate NUMERIC(5, 2) NOT NULL,
                PRIMARY KEY(id)
            )
        ');
        $this->addSql("COMMENT ON COLUMN document_item.id IS '(DC2Type:uuid)'");
        $this->addSql("COMMENT ON COLUMN document_item.document_id IS '(DC2Type:uuid)'");
        $this->addSql('CREATE INDEX idx_document_item_document ON document_item (document_id)');
        $this->addSql('ALTER TABLE document_item ADD CONSTRAINT FK_B18F71AEC33F7837 FOREIGN KEY (document_id) REFERENCES document (id) ON DELETE CASCADE');

        // VAT Verification Logs
        $this->addSql('
            CREATE TABLE vat_verification_log (
                id UUID NOT NULL,
                contractor_id UUID NOT NULL,
                nip VARCHAR(10) NOT NULL,
                verification_date DATE NOT NULL,
                status VARCHAR(30) NOT NULL,
                response JSON DEFAULT NULL,
                verified_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        ');
        $this->addSql("COMMENT ON COLUMN vat_verification_log.id IS '(DC2Type:uuid)'");
        $this->addSql("COMMENT ON COLUMN vat_verification_log.contractor_id IS '(DC2Type:uuid)'");
        $this->addSql("COMMENT ON COLUMN vat_verification_log.verification_date IS '(DC2Type:date_immutable)'");
        $this->addSql("COMMENT ON COLUMN vat_verification_log.verified_at IS '(DC2Type:datetime_immutable)'");
        $this->addSql('CREATE INDEX idx_vat_log_contractor ON vat_verification_log (contractor_id)');
        $this->addSql('CREATE INDEX idx_vat_log_date ON vat_verification_log (verified_at)');
        $this->addSql('ALTER TABLE vat_verification_log ADD CONSTRAINT FK_VAT_LOG_CONTRACTOR FOREIGN KEY (contractor_id) REFERENCES contractor (id) ON DELETE CASCADE');

        // Messenger failed transport table
        $this->addSql('
            CREATE TABLE messenger_messages (
                id BIGSERIAL NOT NULL,
                body TEXT NOT NULL,
                headers TEXT NOT NULL,
                queue_name VARCHAR(190) NOT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                available_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                delivered_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
                PRIMARY KEY(id)
            )
        ');
        $this->addSql("COMMENT ON COLUMN messenger_messages.created_at IS '(DC2Type:datetime_immutable)'");
        $this->addSql("COMMENT ON COLUMN messenger_messages.available_at IS '(DC2Type:datetime_immutable)'");
        $this->addSql("COMMENT ON COLUMN messenger_messages.delivered_at IS '(DC2Type:datetime_immutable)'");
        $this->addSql('CREATE INDEX IDX_75EA56E0FB7336F0 ON messenger_messages (queue_name)');
        $this->addSql('CREATE INDEX IDX_75EA56E0E3BD61CE ON messenger_messages (available_at)');
        $this->addSql('CREATE INDEX IDX_75EA56E016BA31DB ON messenger_messages (delivered_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS messenger_messages');
        $this->addSql('DROP TABLE IF EXISTS vat_verification_log');
        $this->addSql('DROP TABLE IF EXISTS document_item');
        $this->addSql('DROP TABLE IF EXISTS document');
        $this->addSql('DROP TABLE IF EXISTS contractor');
        $this->addSql('DROP TABLE IF EXISTS app_user');
    }
}
