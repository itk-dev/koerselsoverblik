<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130112035 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Replace the code of a late cancellation with the notice of the cancellation in the stop rows, and add the notice limit to the totals of each route and day. Run app:driving-data:read-copies after the migration.';
    }

    /**
     * MariaDB commits before each DDL statement, so a transaction has no effect.
     */
    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        // The stored stop rows get no notice until a new read of their copies. The default gives
        // the stored totals the limit -1 (RouteDayTotals::NOTICE_NOT_CALCULATED), so the pages ask
        // for that read, not for a build of the totals only. The entity has no default, so the
        // second statement removes it. A DDL statement and not an UPDATE, because this migration
        // has no transaction.
        $this->addSql('ALTER TABLE route_day_totals ADD notice_minutes INT DEFAULT -1 NOT NULL');
        $this->addSql('ALTER TABLE route_day_totals ALTER notice_minutes DROP DEFAULT');
        $this->addSql('ALTER TABLE stop_row ADD cancellation_notice_seconds INT DEFAULT NULL, DROP cancelled_in_time');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE route_day_totals DROP notice_minutes');
        $this->addSql('ALTER TABLE stop_row ADD cancelled_in_time TINYINT DEFAULT NULL, DROP cancellation_notice_seconds');
    }
}
