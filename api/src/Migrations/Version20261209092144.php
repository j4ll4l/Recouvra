<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209092144 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Relances : mode d’envoi des étapes, scénario par défaut, statuts et suspension';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE invoice ADD reminders_suspended_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('ALTER TABLE reminder ADD failure_reason TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE reminder ADD validated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('ALTER TABLE reminder_scenario ADD is_default BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_scenario_default_per_company ON reminder_scenario (company_id) WHERE is_default');
        $this->addSql('ALTER TABLE reminder_step ADD send_mode VARCHAR(20) DEFAULT \'auto\' NOT NULL');
        $this->addSql("UPDATE reminder SET status = 'scheduled' WHERE status = 'pending'");
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE invoice DROP reminders_suspended_at');
        $this->addSql('ALTER TABLE reminder DROP failure_reason');
        $this->addSql('ALTER TABLE reminder DROP validated_at');
        $this->addSql('DROP INDEX uniq_scenario_default_per_company');
        $this->addSql('ALTER TABLE reminder_scenario DROP is_default');
        $this->addSql('ALTER TABLE reminder_step DROP send_mode');
        $this->addSql("UPDATE reminder SET status = 'pending' WHERE status = 'scheduled'");
    }
}
