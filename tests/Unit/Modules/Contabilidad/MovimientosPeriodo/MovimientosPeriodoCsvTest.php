<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\MovimientosPeriodo;

use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoCsv;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoEntry;
use Modules\Contabilidad\MovimientosPeriodo\MovimientosPeriodoResult;
use PHPUnit\Framework\TestCase;

final class MovimientosPeriodoCsvTest extends TestCase
{
    public function test_the_csv_is_written_as_the_legacy_screen_wrote_it(): void
    {
        $entry = new MovimientosPeriodoEntry(true, '2026-03-10', '5', 'Recibo', '2', '2', '111005001', 'BANCO UNO', '01', '1001', 'ANA PEREZ', 'Abono; parcial', 0.0, 1000.0, '0.0000000074505805969238', '1000');

        $csv = (new MovimientosPeriodoCsv(new MovimientosPeriodoResult([$entry], 0.0, 1000.0)))->build();

        // NOM CUENTA repeats the account code, nothing is quoted and the amounts are the database's text.
        $this->assertSame(
            "FECHA;TIPO_COMP;N COMP;CUENTA;NOM CUENTA;CC;TERCERO;NOM TERCERO;DETALLE;DEBITO;CREDITO\r\n"
            ."2026-03-10;Recibo;2;111005001;111005001;01;1001;ANA PEREZ;Abono; parcial;0.0000000074505805969238;1000\r\n",
            $csv,
        );
    }

    public function test_an_empty_report_has_only_the_headings(): void
    {
        $this->assertSame(
            "FECHA;TIPO_COMP;N COMP;CUENTA;NOM CUENTA;CC;TERCERO;NOM TERCERO;DETALLE;DEBITO;CREDITO\r\n",
            (new MovimientosPeriodoCsv(new MovimientosPeriodoResult([], 0.0, 0.0)))->build(),
        );
    }
}
