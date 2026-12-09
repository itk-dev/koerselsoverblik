<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207103041 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the table of the driver changes of each route and day. Run app:driving-data:rebuild-totals after the migration.';
    }

    public function up(Schema $schema): void
    {
        // The new table is empty until app:driving-data:rebuild-totals runs. The deploy runs it.
        $this->addSql('CREATE TABLE driver_change_day_totals (id INT AUTO_INCREMENT NOT NULL, service_date DATE NOT NULL, regular_trips INT NOT NULL, fixed_driver_trips INT NOT NULL, driver_changes INT NOT NULL, min_trips INT NOT NULL, min_percent INT NOT NULL, route_id INT NOT NULL, INDEX IDX_8C3B380164DD8396 (service_date), UNIQUE INDEX UNIQ_8C3B380134ECB4E664DD8396 (route_id, service_date), INDEX IDX_8C3B380134ECB4E6 (route_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE driver_change_day_totals ADD CONSTRAINT FK_8C3B380134ECB4E6 FOREIGN KEY (route_id) REFERENCES route (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE driver_change_day_totals DROP FOREIGN KEY FK_8C3B380134ECB4E6');
        $this->addSql('DROP TABLE driver_change_day_totals');
    }

    /**
     * MariaDB commits before each DDL statement, so a transaction has no effect here.
     */
    public function isTransactional(): bool
    {
        return false;
    }
}
