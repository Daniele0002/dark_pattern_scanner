<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261126102651 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE normative_provision (id INT AUTO_INCREMENT NOT NULL, article_number VARCHAR(255) NOT NULL, title VARCHAR(255) NOT NULL, content LONGTEXT DEFAULT NULL, source_url VARCHAR(500) DEFAULT NULL, normative_id INT NOT NULL, INDEX IDX_CBD75FE1EEFD2C22 (normative_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE normative_provision ADD CONSTRAINT FK_CBD75FE1EEFD2C22 FOREIGN KEY (normative_id) REFERENCES normative (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE normative_provision DROP FOREIGN KEY FK_CBD75FE1EEFD2C22');
        $this->addSql('DROP TABLE normative_provision');
    }
}
