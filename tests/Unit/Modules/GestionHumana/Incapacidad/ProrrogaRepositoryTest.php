<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Incapacidad;

use DateTimeImmutable;
use Modules\GestionHumana\Incapacidad\Licencia;
use Modules\GestionHumana\Incapacidad\ProrrogaRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class ProrrogaRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_suma_la_cadena_de_prorrogas_del_mismo_empleado_y_tipo(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE hum_incapacidades (num_inca DOUBLE PRIMARY KEY, doc_funcionario VARCHAR(30), tipo_inca VARCHAR(4), fecha_ini DATE, fecha_fin DATE, estado VARCHAR(2))');
        $con->query("INSERT INTO hum_incapacidades VALUES
            (1, '10', 'EG', '2026-01-01', '2026-01-30', 'S'), (2, '10', 'EG', '2026-01-31', '2026-02-09', 'S'),
            (3, '10', 'EG', '2026-02-10', '2026-02-12', 'N'), (4, '20', 'EG', '2026-02-01', '2026-02-09', 'S'),
            (5, '30', 'LM', '2026-02-01', '2026-02-09', 'S')");
        $previos = fn (string $documento, Licencia $tipo, string $desde, int $excepto = 0): array => (new ProrrogaRepository($this->throwawayConnection()))->previos($documento, $tipo, new DateTimeImmutable($desde), $excepto);

        $this->assertSame(['dias' => 40, 'anterior' => 2], $previos('10', Licencia::EnfermedadGeneral, '2026-02-10'));
        $nada = ['dias' => 0, 'anterior' => 0];
        $this->assertSame($nada, $previos('10', Licencia::EnfermedadGeneral, '2026-02-13'), 'la 3 está inactiva');
        $this->assertSame($nada, $previos('10', Licencia::EnfermedadGeneral, '2026-02-11'), 'no es seguida');
        $this->assertSame($nada, $previos('10', Licencia::EnfermedadLaboral, '2026-02-10'), 'es de otro tipo');
        $this->assertSame($nada, $previos('10', Licencia::EnfermedadGeneral, '2026-02-10', 2), 'es la que se edita');
        $this->assertSame($nada, $previos('30', Licencia::Maternidad, '2026-02-10'), 'la maternidad no acumula');
    }
}
