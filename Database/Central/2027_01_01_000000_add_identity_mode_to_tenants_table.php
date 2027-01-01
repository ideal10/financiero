<?php

use App\CentralMigration;

/**
 * How the tenant's staff sign in: `idp` (IDEAL.10) or `legacy` (passwords);
 * NULL follows IDENTITY_MODE (see App\Identity\IdentityConfig::mode()).
 */
return new class () extends CentralMigration {
    public function up(PDO $db): void
    {
        $db->exec('ALTER TABLE tenants ADD COLUMN identity_mode VARCHAR(16) NULL AFTER identity_entity_id');
    }

    public function down(PDO $db): void
    {
        $db->exec('ALTER TABLE tenants DROP COLUMN identity_mode');
    }
};
