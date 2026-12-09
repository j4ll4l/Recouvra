<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209104702 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Étapes de relance : unicité sur le délai au lieu de la position';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX uniq_step_scenario_position');
        $this->addSql('ALTER TABLE reminder_step DROP "position"');
        $this->addSql('CREATE UNIQUE INDEX uniq_step_scenario_delay ON reminder_step (scenario_id, delay_days)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX uniq_step_scenario_delay');
        $this->addSql('ALTER TABLE reminder_step ADD "position" INT NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_step_scenario_position ON reminder_step (scenario_id, "position")');
    }
}
