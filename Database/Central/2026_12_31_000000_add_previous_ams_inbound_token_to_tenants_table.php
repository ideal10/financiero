<?php

use App\CentralMigration;

/**
 * The inbound token a rotation replaced, which AMS may still present until it
 * has the new one (see ams_inbound_token_refusal() in ams/Helpers.php).
 * `_until` is in UTC.
 */
return new class extends CentralMigration
{
    public function up(PDO $db): void
    {
        $db->exec('ALTER TABLE tenants
            ADD COLUMN ams_inbound_token_previous VARCHAR(255) NULL AFTER ams_inbound_token,
            ADD COLUMN ams_inbound_token_previous_until DATETIME NULL AFTER ams_inbound_token_previous');
    }

    public function down(PDO $db): void
    {
        $db->exec('ALTER TABLE tenants
            DROP COLUMN ams_inbound_token_previous,
            DROP COLUMN ams_inbound_token_previous_until');
    }
};
