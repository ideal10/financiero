<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Retencion;

use Modules\GestionHumana\Retencion\FilaRetencion;
use Modules\GestionHumana\Retencion\OpcionesRetencion;
use Modules\GestionHumana\Retencion\RetencionActual;
use PHPUnit\Framework\TestCase;

final class RetencionActualTest extends TestCase
{
    public function test_la_calculada_sigue_al_calculo_y_la_escrita_se_conserva(): void
    {
        $actual = RetencionActual::de([$this->fila('1', 'ANA', 900), $this->fila('2', 'LUIS', 900)], [
            ['documento' => '1', 'nombre' => 'ANA', 'calculada' => 500, 'retencion' => 500, 'tipo_pago' => '40'],
            ['documento' => '2', 'nombre' => 'LUIS', 'calculada' => 500, 'retencion' => 700, 'tipo_pago' => '99'],
        ]);

        $this->assertSame([[900, '40'], [700, '01']], array_map(static fn (array $fila): array => [$fila['retencion'], $fila['tipo_pago']], $actual['filas']));
        $this->assertSame(['ANA: la retención calculada pasa de $500 a $900.', 'LUIS: la retención calculada pasa de $500 a $900. Se conserva la que se escribió, $700.'], $actual['cambios']);
    }

    public function test_dice_quien_entro_y_quien_salio(): void
    {
        $actual = RetencionActual::de([$this->fila('1', 'ANA', 900)], [['documento' => '2', 'nombre' => 'LUIS', 'calculada' => 0, 'retencion' => 0, 'tipo_pago' => '01']]);

        $this->assertSame([900], array_column($actual['filas'], 'retencion'));
        $this->assertSame(['ANA no estaba y ahora tiene pagos.', 'LUIS ya no tiene pagos en la preliquidación.'], $actual['cambios']);
    }

    public function test_sin_diferencias_no_hay_cambios_y_una_en_blanco_sigue_en_blanco(): void
    {
        $actual = RetencionActual::de([$this->fila('1', 'ANA', 900), $this->fila('2', 'LUIS', 0)], [
            ['documento' => '1', 'nombre' => 'ANA', 'calculada' => 900.0, 'retencion' => null, 'tipo_pago' => '01'],
            ['documento' => '2', 'nombre' => 'LUIS', 'calculada' => null, 'retencion' => 300.0, 'tipo_pago' => '01'],
        ]);

        $this->assertSame([], $actual['cambios']);
        $this->assertSame([null, 300.0], array_column($actual['filas'], 'retencion'));
    }

    private function fila(string $documento, string $nombre, int $calculada): FilaRetencion
    {
        return new FilaRetencion($documento, $nombre, '3', 10_000, [['codigo' => '01', 'nombre' => 'SUELDO'], ['codigo' => '40', 'nombre' => 'VACACIONES']], new OpcionesRetencion(), 9_000, $calculada, []);
    }
}
