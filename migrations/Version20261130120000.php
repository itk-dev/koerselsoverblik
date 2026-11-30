<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Change the second delay band of the last drop-offs to 10 minutes, and add the delay bands of all drop-offs to the totals of each route and day. Build the totals again after the migration.';
    }

    public function up(Schema $schema): void
    {
        // The renamed column keeps the counts of the old limit of 15 minutes, and the new columns
        // are 0, until app:driving-data:rebuild-totals runs.
        $this->addSql('ALTER TABLE route_day_totals ADD drop_off_up_to10 INT NOT NULL, ADD drop_off_up_to30 INT NOT NULL, ADD drop_off_over30 INT NOT NULL, CHANGE last_drop_up_to15 last_drop_up_to10 INT NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE route_day_totals DROP drop_off_up_to10, DROP drop_off_up_to30, DROP drop_off_over30, CHANGE last_drop_up_to10 last_drop_up_to15 INT NOT NULL');
    }

    /**
     * MariaDB commits before each DDL statement, so a transaction has no effect here.
     */
    public function isTransactional(): bool
    {
        return false;
    }
}
