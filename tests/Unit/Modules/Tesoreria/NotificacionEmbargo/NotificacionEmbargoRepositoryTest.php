<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotificacionEmbargo;

use App\Pdf\Issuer;
use Modules\Tesoreria\NotificacionEmbargo\NotificacionEmbargoRecorder;
use Modules\Tesoreria\NotificacionEmbargo\NotificacionEmbargoSearch;
use Modules\Tesoreria\NotificacionEmbargo\NotificacionEmbargoSpreadsheet;
use PHPUnit\Framework\TestCase;

final class NotificacionEmbargoRepositoryTest extends TestCase
{
    use EmbargoTables;

    protected function setUp(): void
    {
        // 1: de la pantalla anterior, del 901; 2: activo del 900; 3: del 900, levantado.
        $con = $this->embargoDatabase();
        $recorder = new NotificacionEmbargoRecorder($con);
        $recorder->create($this->data(), 'a.pdf', '', $this->context());
        $recorder->create($this->data(['fecha' => '2026-05-01', 'oficio' => '', 'proceso' => '', 'limite' => '', 'entidad' => 'DIAN', 'observacion' => '100% de la cuenta']), 'b.pdf', '', $this->context());
        $recorder->changeStatus(3, 'Oficio 90', $this->repository()->find(3)->version(), $this->context());
    }

    public function test_busca_por_cada_filtro(): void
    {
        $numbers = fn (array $input): array => array_column($this->repository()->search(NotificacionEmbargoSearch::fromInput($input))['rows'], 'number');

        $this->assertSame([3, 2, 1], $numbers([]));
        $this->assertSame([3, 2], $numbers(['fecha_inicial' => '2026-01-01']));
        $this->assertSame([1], $numbers(['fecha_final' => '2024-12-31']));
        $this->assertSame([1], $numbers(['numero' => '1', 'fecha_inicial' => '2026-01-01', 'estado' => 'N']), 'el número ignora lo demás');
        $this->assertSame([1], $numbers(['texto' => 'ana díaz', 'fecha_inicial' => '2026-01-01']), 'el texto busca en todas las fechas');
        $this->assertSame([3, 2], $numbers(['texto' => 'peña']));
        $this->assertSame([2], $numbers(['texto' => '50001-2026']));
        $this->assertSame([3], $numbers(['texto' => '100%']), 'el % se busca como letra');
        $this->assertSame([2], $numbers(['valor' => '1,500,000.50']));
        $this->assertSame([3], $numbers(['estado' => 'N']));
        $this->assertSame([], $numbers(['texto' => "' OR 1=1 -- "]));
        $this->assertSame([1], $numbers(['por_pagina' => '2', 'pagina' => '2']));
    }

    public function test_cuenta_cada_estado_y_da_los_vecinos(): void
    {
        $this->assertSame(
            ['S' => ['count' => 2, 'amount' => 1500000.5], 'N' => ['count' => 1, 'amount' => 0.0]],
            $this->repository()->statusTotals(new NotificacionEmbargoSearch(status: 'N')),
        );
        $this->assertSame(['previous' => 1, 'next' => 3], $this->repository()->neighbors(2));
        $this->assertSame(['previous' => null, 'next' => 2], $this->repository()->neighbors(1));
        $this->assertNull($this->repository()->find(99));
        $this->assertSame(['ASEO PEÑA S.A.S.', ''], [$this->repository()->thirdPartyName('900'), $this->repository()->thirdPartyName('555')]);
    }

    public function test_solo_los_activos_avisan(): void
    {
        $this->assertSame(['Embargo activo del tercero, notificado el 10/03/2026 por JUZGADO 2 CIVIL, oficio 045, hasta $1,500,000.50: Consignar al Banco Agrario'], $this->repository()->notices('900'));
        $this->assertSame(['Embargo activo del tercero, notificado el 01/02/2024: Retener el 20%'], $this->repository()->notices('901'));
        $this->assertSame([], $this->repository()->notices("900' OR '1'='1"));
        $this->assertSame([], $this->repository()->notices(''));
    }

    public function test_el_excel_suma_solo_los_activos(): void
    {
        $search = NotificacionEmbargoSearch::fromInput(['fecha_inicial' => '2026-01-01', 'por_pagina' => '']);
        $sheet = NotificacionEmbargoSpreadsheet::build(new Issuer('MUNICIPIO', '800'), $search, $this->repository()->search($search)['rows'], '27/12/2026 10:00')->getActiveSheet();
        $cells = array_merge(...$sheet->toArray(formatData: false));

        $this->assertContains('TOTAL ACTIVOS: 1', $cells);
        $this->assertContains('JUZGADO 2 CIVIL', $cells);
        $this->assertContains('Oficio 90', $cells);
        $this->assertSame('Desde 01/01/2026', $search->label());
    }
}
