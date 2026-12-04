<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204064906 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the table of the cancelled stops of each route, day, location, stop type, time band and notice band. Run app:driving-data:rebuild-totals after the migration.';
    }

    public function up(Schema $schema): void
    {
        // The new table is empty until app:driving-data:rebuild-totals runs. The deploy runs it.
        $this->addSql('CREATE TABLE cancellation_breakdown_day_totals (id INT AUTO_INCREMENT NOT NULL, service_date DATE NOT NULL, location_name VARCHAR(255) DEFAULT NULL, stop_type VARCHAR(16) NOT NULL, time_band VARCHAR(32) NOT NULL, notice_band VARCHAR(32) NOT NULL, cancelled_stops INT NOT NULL, notice_minutes INT NOT NULL, route_id INT NOT NULL, INDEX IDX_6E7A6CF164DD8396 (service_date), INDEX IDX_6E7A6CF134ECB4E6 (route_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE cancellation_breakdown_day_totals ADD CONSTRAINT FK_6E7A6CF134ECB4E6 FOREIGN KEY (route_id) REFERENCES route (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE cancellation_breakdown_day_totals DROP FOREIGN KEY FK_6E7A6CF134ECB4E6');
        $this->addSql('DROP TABLE cancellation_breakdown_day_totals');
    }

    /**
     * MariaDB commits before each DDL statement, so a transaction has no effect here.
     */
    public function isTransactional(): bool
    {
        return false;
    }
}
