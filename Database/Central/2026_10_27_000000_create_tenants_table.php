<?php

use App\CentralMigration;

/**
 * The tenant registry. `id` is a ULID (also the tenant's storage root:
 * storage/<id>/); `legacy_domain_code` is the pre-tenancy `codigo_dominio`
 * (inizxy.txt), which names the files copied from the legacy clones.
 */
return new class extends CentralMigration
{
    public function up(PDO $db): void
    {
        $db->exec('CREATE TABLE tenants (
            id CHAR(26) NOT NULL PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            domain VARCHAR(255) NULL,
            legacy_domain_code VARCHAR(32) NULL,
            db_host VARCHAR(255) NOT NULL,
            db_port SMALLINT UNSIGNED NOT NULL DEFAULT 3306,
            db_database VARCHAR(255) NOT NULL,
            db_username VARCHAR(255) NOT NULL,
            db_password VARCHAR(255) NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NULL,
            updated_at TIMESTAMP NULL,
            UNIQUE KEY tenants_domain_unique (domain),
            UNIQUE KEY tenants_legacy_domain_code_unique (legacy_domain_code),
            UNIQUE KEY tenants_db_host_db_port_db_database_unique (db_host, db_port, db_database)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS tenants');
    }
};
