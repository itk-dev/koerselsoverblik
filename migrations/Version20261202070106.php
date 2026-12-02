<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202070106 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the cancelled trips in time and too late, and the notice limit, to the totals of each cancellation cause. Build the totals again after the migration.';
    }

    public function up(Schema $schema): void
    {
        // The default gives the stored rows the limit -1, so the activity page asks for a build of
        // the totals until app:driving-data:rebuild-totals runs. The stop rows already have the
        // notice, so a read of the copies is not necessary. The entity has no default, so the
        // second statement removes it. A DDL statement and not an UPDATE, because this migration
        // has no transaction.
        $this->addSql('ALTER TABLE cancellation_day_totals ADD cancelled_in_time_trips INT NOT NULL, ADD cancelled_late_trips INT NOT NULL, ADD notice_minutes INT DEFAULT -1 NOT NULL');
        $this->addSql('ALTER TABLE cancellation_day_totals ALTER notice_minutes DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE cancellation_day_totals DROP cancelled_in_time_trips, DROP cancelled_late_trips, DROP notice_minutes');
    }

    /**
     * MariaDB commits before each DDL statement, so a transaction has no effect here.
     */
    public function isTransactional(): bool
    {
        return false;
    }
}
