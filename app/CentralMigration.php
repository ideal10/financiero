<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * A schema change for the central DB (see CentralDatabase). Files under
 * Database/Central return an instance; CentralMigrator runs them in file
 * name order.
 */
abstract class CentralMigration
{
    abstract public function up(PDO $db): void;

    abstract public function down(PDO $db): void;
}
