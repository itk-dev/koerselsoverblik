<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201093658 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the channel and the category of a cancellation to the stop rows, and the table of the cancelled trips of each route, day, channel and category. Read the copies again after the migration.';
    }

    public function up(Schema $schema): void
    {
        // The stored rows have no channel and no category, and the new table is empty, until
        // app:driving-data:read-copies runs.
        $this->addSql('CREATE TABLE cancellation_day_totals (id INT AUTO_INCREMENT NOT NULL, service_date DATE NOT NULL, channel VARCHAR(255) DEFAULT NULL, category VARCHAR(255) DEFAULT NULL, cancelled_trips INT NOT NULL, route_id INT NOT NULL, INDEX IDX_C77EC84564DD8396 (service_date), INDEX IDX_C77EC84534ECB4E6 (route_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE cancellation_day_totals ADD CONSTRAINT FK_C77EC84534ECB4E6 FOREIGN KEY (route_id) REFERENCES route (id)');
        $this->addSql('ALTER TABLE stop_row ADD cancellation_channel VARCHAR(255) DEFAULT NULL, ADD cancellation_category VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE cancellation_day_totals DROP FOREIGN KEY FK_C77EC84534ECB4E6');
        $this->addSql('DROP TABLE cancellation_day_totals');
        $this->addSql('ALTER TABLE stop_row DROP cancellation_channel, DROP cancellation_category');
    }

    /**
     * MariaDB commits before each DDL statement, so a transaction has no effect here.
     */
    public function isTransactional(): bool
    {
        return false;
    }
}
