<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\RevisionRecaudo;

use Modules\Presupuesto\AuxiliarPresupuestal\AuxiliarIngresosQuery;
use Modules\Presupuesto\RevisionRecaudo\FiltrosRevision;
use Modules\Presupuesto\RevisionRecaudo\InvalidRevisionRecaudo;
use Modules\Presupuesto\RevisionRecaudo\OrigenRecaudo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FiltrosRevisionTest extends TestCase
{
    public function test_sin_estado_lista_lo_que_hay_que_revisar(): void
    {
        $filtros = FiltrosRevision::desde(['fecha_inicial' => '2025-12-01', 'fecha_final' => '2026-01-31', 'origen' => 'tesoreciboscaja']);

        $this->assertSame(['tesoreciboscaja', FiltrosRevision::POR_REVISAR, ['2025', '2026']], [$filtros->origen, $filtros->estado, $filtros->vigencias()]);
        $this->assertSame('Del 01/12/2025 al 31/01/2026 · Recibo de caja · Solo lo que hay que revisar', $filtros->descripcion());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidos(): array
    {
        $fechas = ['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31'];

        return [
            'sin fechas' => [[], 'Escoja la fecha inicial y la final.'],
            'una fecha que no existe' => [['fecha_final' => '2026-02-30'] + $fechas, 'Escoja la fecha inicial y la final.'],
            'al revés' => [['fecha_final' => '2025-01-01'] + $fechas, 'La fecha final es anterior a la inicial.'],
            'otro origen' => [['origen' => 'terceros'] + $fechas, 'El origen del recaudo no existe.'],
            'otro estado' => [['estado' => 'x'] + $fechas, 'El estado de la revisión no existe.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $entrada
     */
    #[DataProvider('invalidos')]
    public function test_rechaza_lo_que_no_sirve(array $entrada, string $mensaje): void
    {
        $this->expectExceptionObject(new InvalidRevisionRecaudo($mensaje));

        FiltrosRevision::desde($entrada);
    }

    /** Un recaudo nuevo en la ejecución de ingresos tiene que entrar a la revisión. */
    public function test_revisa_todos_los_recaudos_de_la_ejecucion(): void
    {
        $this->assertSame([], array_diff(array_column(AuxiliarIngresosQuery::RECAUDOS, 'cabecera'), array_keys(OrigenRecaudo::CABECERAS)));
    }
}
