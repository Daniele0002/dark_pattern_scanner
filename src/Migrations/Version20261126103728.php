<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261126103728 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE pattern_regulation_link (id INT AUTO_INCREMENT NOT NULL, relevance VARCHAR(30) NOT NULL, rationale LONGTEXT NOT NULL, conditions LONGTEXT DEFAULT NULL, limitations LONGTEXT DEFAULT NULL, dark_pattern_id INT NOT NULL, provision_id INT NOT NULL, INDEX IDX_FAB1EA4272D3AF6A (dark_pattern_id), INDEX IDX_FAB1EA423EC01A31 (provision_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE pattern_regulation_link ADD CONSTRAINT FK_FAB1EA4272D3AF6A FOREIGN KEY (dark_pattern_id) REFERENCES dark_pattern (id)');
        $this->addSql('ALTER TABLE pattern_regulation_link ADD CONSTRAINT FK_FAB1EA423EC01A31 FOREIGN KEY (provision_id) REFERENCES normative_provision (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE pattern_regulation_link DROP FOREIGN KEY FK_FAB1EA4272D3AF6A');
        $this->addSql('ALTER TABLE pattern_regulation_link DROP FOREIGN KEY FK_FAB1EA423EC01A31');
        $this->addSql('DROP TABLE pattern_regulation_link');
    }
}
