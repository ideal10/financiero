<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use Modules\GestionHumana\Contrato\InvalidContrato;
use Modules\GestionHumana\Contrato\RetiroRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\RunsMigration;
use Tests\Unit\ThrowawayDatabase;

final class RetiroRepositoryTest extends TestCase
{
    use RunsMigration;
    use ThrowawayDatabase;

    private RetiroRepository $retiros;

    protected function setUp(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE hum_contratos (id INT PRIMARY KEY, fecha_inicial DATETIME, estado VARCHAR(20))');
        $con->query("INSERT INTO hum_contratos VALUES (1, '2024-01-02', 'TERMINADO'), (2, '2024-01-02', 'TERMINADO'), (3, '2024-01-02', 'TERMINADO'), (4, '2024-01-02', 'RENOVADO'), (5, '2024-01-02', 'TERMINADO')");
        $con->query('CREATE TABLE hum_contratos_motivos (id INT PRIMARY KEY, motivo VARCHAR(100))');
        $con->query("INSERT INTO hum_contratos_motivos VALUES (1, 'Renuncia')");
        $con->query('CREATE TABLE hum_contratos_novedades (id INT PRIMARY KEY, contrato_id INT, tipo INT, motivo_id INT)');
        $con->query('CREATE TABLE hum_novedadespagos (calculo VARCHAR(400))');
        $con->query('INSERT INTO hum_contratos_novedades VALUES (1, 1, 2, 1), (2, 2, 2, 1), (3, 3, 2, 1), (4, 4, 2, 1), (5, 4, 1, 0), (6, 5, 2, 1)');
        $this->retiros = new RetiroRepository($this->throwawayConnection());
        $this->assertFalse($this->retiros->actualizada());
        $this->assertSame([], $this->retiros->pagables(2026, 9));

        $this->migrate($con, '2026_12_30_000168_add_fecha_retiro_contratos');
        $this->migrate($con, '2026_12_30_000168_add_fecha_retiro_contratos');
        $con->query("UPDATE hum_contratos_novedades SET fecha_retiro = CASE id WHEN 1 THEN '2026-09-18' WHEN 2 THEN '2025-08-31' WHEN 4 THEN '2026-08-01' WHEN 6 THEN '2025-09-01' END");
    }

    /** El 2 se retiró hace más de un año, el 3 no tiene fecha y el 4 se renovó después. */
    public function test_se_puede_pagar_a_los_que_se_retiraron_en_el_ultimo_anio(): void
    {
        $this->assertTrue($this->retiros->actualizada());
        $this->assertSame([1 => '2026-09-18', 5 => '2025-09-01'], $this->retiros->pagables(2026, 9));
        // Antes de irse también sale.
        $this->assertArrayHasKey(1, $this->retiros->pagables(2026, 7));
    }

    public function test_corrige_la_fecha_y_deja_el_cambio_en_la_auditoria(): void
    {
        $antes = $this->retiros->foto(1);
        $this->assertSame(['Contrato' => '1', 'Motivo de retiro' => 'Renuncia', 'Fecha de retiro' => '2026-09-18'], $antes);
        $this->retiros->corregir(1, '2026-09-20');

        $detalle = $this->retiros->auditar(1, $antes)->toJson();
        $this->assertStringContainsString('2026-09-18 → 2026-09-20', $detalle);
        $this->assertStringNotContainsString('Renuncia', $detalle);
        $this->assertStringContainsString('Renuncia', $this->retiros->auditar(1)->toJson());
    }

    public function test_rechaza_una_fecha_que_no_sirve(): void
    {
        foreach ([[1, ''], [1, '2026-02-30'], [1, '2024-01-01'], [99, '2026-09-18']] as [$contrato, $fecha]) {
            try {
                $this->retiros->revisar($contrato, $fecha);
                $this->fail('Debía rechazarla.');
            } catch (InvalidContrato) {
            }
        }
        $this->assertSame('2024-01-02', $this->retiros->revisar(1, '2024-01-02'));

        // La novedad 5 es una renovación.
        $this->expectException(InvalidContrato::class);
        $this->retiros->corregir(5, '2026-09-18');
    }
}
