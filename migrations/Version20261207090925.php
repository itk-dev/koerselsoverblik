<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207090925 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the driver id and the driver type to the stop rows. Run app:driving-data:read-copies after the migration.';
    }

    public function up(Schema $schema): void
    {
        // The stored rows get the values when the copies are read again through the mapping.
        $this->addSql('ALTER TABLE stop_row ADD driver_id VARCHAR(255) DEFAULT NULL, ADD driver_type VARCHAR(32) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE stop_row DROP driver_id, DROP driver_type');
    }

    /**
     * MariaDB commits before each DDL statement, so a transaction has no effect here.
     */
    public function isTransactional(): bool
    {
        return false;
    }
}
