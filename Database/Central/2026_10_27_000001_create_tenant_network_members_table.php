<?php

use App\CentralMigration;

/**
 * Replaces each tenant's local `redglobal`: the tenants (usually including
 * itself) whose DBs a tenant's consolidated reports read from.
 */
return new class extends CentralMigration
{
    public function up(PDO $db): void
    {
        $db->exec("CREATE TABLE tenant_network_members (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tenant_id BIGINT UNSIGNED NOT NULL,
            member_tenant_id BIGINT UNSIGNED NOT NULL,
            code VARCHAR(255) NOT NULL,
            name VARCHAR(255) NOT NULL,
            type ENUM('internal', 'external') NOT NULL,
            in_consolidated_report TINYINT(1) NOT NULL DEFAULT 0,
            in_cuipo_report TINYINT(1) NOT NULL DEFAULT 0,
            in_accounting_consolidation TINYINT(1) NOT NULL DEFAULT 0,
            position INT UNSIGNED NOT NULL DEFAULT 0,
            created_at TIMESTAMP NULL,
            updated_at TIMESTAMP NULL,
            UNIQUE KEY tenant_network_members_tenant_id_member_tenant_id_unique (tenant_id, member_tenant_id),
            UNIQUE KEY tenant_network_members_tenant_id_code_unique (tenant_id, code),
            KEY tenant_network_members_tenant_id_type_index (tenant_id, type),
            CONSTRAINT tenant_network_members_tenant_id_foreign FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
            CONSTRAINT tenant_network_members_member_tenant_id_foreign FOREIGN KEY (member_tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(PDO $db): void
    {
        $db->exec('DROP TABLE IF EXISTS tenant_network_members');
    }
};
