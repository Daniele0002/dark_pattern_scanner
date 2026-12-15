<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261126095339 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE pattern_guidance (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(30) NOT NULL, title VARCHAR(255) NOT NULL, content LONGTEXT NOT NULL, dark_pattern_id INT NOT NULL, INDEX IDX_A000048B72D3AF6A (dark_pattern_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE pattern_guidance ADD CONSTRAINT FK_A000048B72D3AF6A FOREIGN KEY (dark_pattern_id) REFERENCES dark_pattern (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE pattern_guidance DROP FOREIGN KEY FK_A000048B72D3AF6A');
        $this->addSql('DROP TABLE pattern_guidance');
    }
}
