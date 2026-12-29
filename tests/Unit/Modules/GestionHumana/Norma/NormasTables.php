<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Norma;

use mysqli;
use Tests\Unit\RunsMigration;
use Tests\Unit\ThrowawayDatabase;

/** `hum_normas` como la dejan sus migraciones, con las doce primeras normas. */
trait NormasTables
{
    use RunsMigration;
    use ThrowawayDatabase;

    private function normasDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->set_charset('utf8mb4');
        $this->migrate($con, '2026_12_29_000145_create_hum_normas');
        $this->migrate($con, '2026_12_29_000146_alter_hum_normas_copia');

        return $con;
    }
}
