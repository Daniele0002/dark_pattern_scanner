<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210113000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Aggiunge vincoli univoci alle associazioni Community.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE UNIQUE INDEX UNIQ_CASE_PATTERN
            ON community_case_pattern (community_case_id, dark_pattern_id)'
        );

        $this->addSql(
            'CREATE UNIQUE INDEX UNIQ_CASE_PATTERN_CHARACTERISTIC
            ON community_case_pattern_characteristic (community_case_pattern_id, characteristic_id)'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'DROP INDEX UNIQ_CASE_PATTERN ON community_case_pattern'
        );

        $this->addSql(
            'DROP INDEX UNIQ_CASE_PATTERN_CHARACTERISTIC ON community_case_pattern_characteristic'
        );
    }
}
