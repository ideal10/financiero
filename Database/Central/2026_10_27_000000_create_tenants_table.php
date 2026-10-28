<?php

use App\CentralMigration;

return new class extends CentralMigration
{
    public function up(PDO $db): void
    {
        $db->exec('CREATE TABLE tenants (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            domain VARCHAR(255) NULL,
            db_host VARCHAR(255) NOT NULL,
            db_port SMALLINT UNSIGNED NOT NULL DEFAULT 3306,
            db_database VARCHAR(255) NOT NULL,
            db_username VARCHAR(255) NOT NULL,
            db_password VARCHAR(255) NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NULL,
            updated_at TIMESTAMP NULL,
            UNIQUE KEY tenants_domain_unique (domain),
            UNIQUE KEY tenants_db_host_db_port_db_database_unique (db_host, db_port, db_database)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS tenants');
    }
};
