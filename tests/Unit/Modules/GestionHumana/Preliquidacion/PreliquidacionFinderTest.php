<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Preliquidacion;

use App\Pdf\Issuer;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Preliquidacion\PreliquidacionesSpreadsheet;
use Modules\GestionHumana\Preliquidacion\PreliquidacionFinder;
use Modules\GestionHumana\Preliquidacion\PreliquidacionSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PreliquidacionFinderTest extends TestCase
{
    use TablasPreliquidacion;

    private Connection $db;

    protected function setUp(): void
    {
        $this->db = $this->preliquidacionDatabase();
        $this->db->statement("INSERT INTO hum_novedadespagos_cab (id, fecha, mes, descripcion, vigencia, estado, prenomina, fecha_nueva) VALUES (51, '2026-06-28', '6', 'PRIMA DE JUNIO', '2026', 'S', 0, '2026-06-28'), (52, '2026-05-28', '5', 'NOMINA DE MAYO', '2026', 'N', 0, '2026-05-28')");
        $this->db->statement("INSERT INTO hum_novedadespagos (codigo, tipo, idfun, documento, valord) VALUES (51, '03', 1, '10', 100000), (51, '07', 2, '20', 200000), (52, '01', 1, '10', 500000)");
    }

    /**
     * @param  array<string, string>  $filtros
     * @param  list<int>  $esperadas
     */
    #[DataProvider('filtros')]
    public function test_encuentra_con_los_filtros(array $filtros, array $esperadas): void
    {
        $this->assertSame($esperadas, array_column($this->buscar($filtros)['preliquidaciones'], 'id'));
    }

    /** @return iterable<string, array{array<string, string>, list<int>}> */
    public static function filtros(): iterable
    {
        yield 'todas, la más reciente primero' => [[], [52, 51, 50]];
        yield 'el número no mira lo demás' => [['numero' => '52', 'estado' => 'liquidada', 'fecha_inicial' => '2027-01-01'], [52]];
        yield 'una persona, sin mirar fechas ni tildes' => [['texto' => 'ruiz ana', 'fecha_inicial' => '2027-01-01'], [52, 51]];
        yield 'la descripción' => [['texto' => 'nomina'], [52, 50]];
        yield 'la liquidación' => [['liquidacion' => '90', 'fecha_inicial' => '2027-01-01'], [50]];
        yield 'lo que paga' => [['variable' => '07'], [51]];
        yield 'el mes que se paga' => [['mes' => '2026-06'], [51]];
        yield 'el valor' => [['valor' => '300000'], [51]];
        yield 'las fechas' => [['fecha_inicial' => '2026-06-01', 'fecha_final' => '2026-06-30'], [51]];
        yield 'el estado' => [['estado' => 'pendiente'], [51]];
        yield 'la página' => [['por_pagina' => '20', 'pagina' => '2'], []];
    }

    public function test_cuenta_los_estados_sin_el_escogido(): void
    {
        $busqueda = $this->buscar(['estado' => 'anulada']);

        $this->assertSame([1, 1], [$busqueda['total'], $busqueda['paginas']]);
        $this->assertSame(['anulada' => ['count' => 1, 'amount' => 500000.0], 'pendiente' => ['count' => 1, 'amount' => 300000.0], 'liquidada' => ['count' => 1, 'amount' => 2700000.0]], $busqueda['estados']);
        $this->assertSame(['id' => 51, 'fecha' => '2026-06-28', 'mes' => '2026-06', 'descripcion' => 'PRIMA DE JUNIO', 'liquidacion' => null, 'pagos' => 'GASTOS DE REPRESENTACION, BONIFICACION', 'personas' => 2, 'total' => 300000.0, 'estado' => 'pendiente'], $this->buscar(['numero' => '51'])['preliquidaciones'][0]->fila());
    }

    public function test_el_excel_dice_los_filtros_y_trae_lo_encontrado(): void
    {
        $search = PreliquidacionSearch::fromInput(['mes' => '2026-06', 'por_pagina' => '']);
        $this->assertSame('Mes: 06/2026', $search->label());

        $libro = (new PreliquidacionesSpreadsheet(new Issuer('ALCALDIA', '800'), $search, $this->buscar(['mes' => '2026-06'])['preliquidaciones'], '31/12/2026 10:00'))->build();
        $texto = json_encode($libro->getActiveSheet()->toArray(), JSON_UNESCAPED_UNICODE);
        foreach (['PRIMA DE JUNIO', 'Pendiente de pago', '06\/2026'] as $dato) {
            $this->assertStringContainsString($dato, (string) $texto);
        }
        $libro->disconnectWorksheets();
    }

    /**
     * @param  array<string, string>  $filtros
     * @return array{preliquidaciones: list<\Modules\GestionHumana\Preliquidacion\PreliquidacionEncontrada>, total: int, paginas: int, estados: array<string, array{count: int, amount: float}>}
     */
    private function buscar(array $filtros): array
    {
        return (new PreliquidacionFinder($this->db))->buscar(PreliquidacionSearch::fromInput($filtros));
    }
}
