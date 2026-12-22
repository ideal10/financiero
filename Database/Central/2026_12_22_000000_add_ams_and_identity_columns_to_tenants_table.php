<?php

use App\CentralMigration;

/**
 * Per-tenant settings that used to be one per installation in `.env`. The
 * AMS bridge tokens (`ams_token`: financiero -> AMS; `ams_inbound_token`:
 * AMS -> financiero) override AMS_TOKEN / AMS_INBOUND_TOKEN when set (see
 * ams/Helpers.php). The `identity_*` columns hold the tenant's SSO client
 * against AMS. All are nullable and stored in plain text, like
 * `db_password`.
 */
return new class extends CentralMigration
{
    public function up(PDO $db): void
    {
        $db->exec('ALTER TABLE tenants
            ADD COLUMN ams_token VARCHAR(255) NULL AFTER db_password,
            ADD COLUMN ams_inbound_token VARCHAR(255) NULL AFTER ams_token,
            ADD COLUMN identity_client_id VARCHAR(255) NULL AFTER ams_inbound_token,
            ADD COLUMN identity_client_secret VARCHAR(255) NULL AFTER identity_client_id,
            ADD COLUMN identity_redirect_uri VARCHAR(2048) NULL AFTER identity_client_secret,
            ADD COLUMN identity_entity_id VARCHAR(255) NULL AFTER identity_redirect_uri');
    }

    public function down(PDO $db): void
    {
        $db->exec('ALTER TABLE tenants
            DROP COLUMN ams_token,
            DROP COLUMN ams_inbound_token,
            DROP COLUMN identity_client_id,
            DROP COLUMN identity_client_secret,
            DROP COLUMN identity_redirect_uri,
            DROP COLUMN identity_entity_id');
    }
};
