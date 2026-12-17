<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad;

use Modules\Contabilidad\VigenciaUsuario;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class VigenciaUsuarioTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_reads_the_users_permission_row_the_last_one_winning(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(50), valor_inicial VARCHAR(50), valor_final VARCHAR(50), tipo VARCHAR(10))');
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '1001', '2025-01-01', '2025'), ('PERMISO_MODIFICA_DOC', '1001', '2026-01-01', '2026'), ('OTRO', '2002', '', '2020')");

        $fiscalYear = new VigenciaUsuario($con);

        $this->assertSame('2026', $fiscalYear->of('1001'));
        $this->assertSame('', $fiscalYear->of('2002'));
    }
}
