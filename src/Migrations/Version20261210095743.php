<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261210095743 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE community_case_pattern (id INT AUTO_INCREMENT NOT NULL, community_case_id INT NOT NULL, dark_pattern_id INT NOT NULL, INDEX IDX_530EB11AEBD5BDA6 (community_case_id), INDEX IDX_530EB11A72D3AF6A (dark_pattern_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE community_case_pattern_characteristic (id INT AUTO_INCREMENT NOT NULL, community_case_pattern_id INT NOT NULL, characteristic_id INT NOT NULL, INDEX IDX_A992D8EA6D96513B (community_case_pattern_id), INDEX IDX_A992D8EADEE9D12B (characteristic_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE community_case_pattern ADD CONSTRAINT FK_530EB11AEBD5BDA6 FOREIGN KEY (community_case_id) REFERENCES community_case (id)');
        $this->addSql('ALTER TABLE community_case_pattern ADD CONSTRAINT FK_530EB11A72D3AF6A FOREIGN KEY (dark_pattern_id) REFERENCES dark_pattern (id)');
        $this->addSql('ALTER TABLE community_case_pattern_characteristic ADD CONSTRAINT FK_A992D8EA6D96513B FOREIGN KEY (community_case_pattern_id) REFERENCES community_case_pattern (id)');
        $this->addSql('ALTER TABLE community_case_pattern_characteristic ADD CONSTRAINT FK_A992D8EADEE9D12B FOREIGN KEY (characteristic_id) REFERENCES dark_pattern_characteristic (id)');
        // Impedisce di associare due volte lo stesso pattern alla segnalazione
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CASE_PATTERN
    ON community_case_pattern (community_case_id, dark_pattern_id)');

        // Impedisce di associare due volte la stessa caratteristica allo stesso pattern
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CASE_PATTERN_CHARACTERISTIC
    ON community_case_pattern_characteristic (community_case_pattern_id, characteristic_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE community_case_pattern DROP FOREIGN KEY FK_530EB11AEBD5BDA6');
        $this->addSql('ALTER TABLE community_case_pattern DROP FOREIGN KEY FK_530EB11A72D3AF6A');
        $this->addSql('ALTER TABLE community_case_pattern_characteristic DROP FOREIGN KEY FK_A992D8EA6D96513B');
        $this->addSql('ALTER TABLE community_case_pattern_characteristic DROP FOREIGN KEY FK_A992D8EADEE9D12B');
        $this->addSql('DROP TABLE community_case_pattern');
        $this->addSql('DROP TABLE community_case_pattern_characteristic');
    }
}
