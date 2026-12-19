<?php

declare(strict_types=1);

namespace Tests\Unit\Audit;

use App\Audit\AuditDetail;
use PHPUnit\Framework\TestCase;

final class AuditDetailTest extends TestCase
{
    public function test_it_is_stored_in_the_format_the_audit_report_reads(): void
    {
        $detail = new AuditDetail(['Egreso' => '858', 'Causa' => 'Cuenta embargada'], ['Dato', 'Anterior', 'Nuevo'], [['Banco', 'BANCO DE BOGOTA', 'BANCOLOMBIA']]);

        $this->assertSame(
            '{"cabecera":["Egreso|858","Causa|Cuenta embargada"],"detalle":{"columnas":["Dato","Anterior","Nuevo"],"contenido":["Banco|BANCO DE BOGOTA|BANCOLOMBIA"]}}',
            $detail->toJson(),
        );
    }

    public function test_a_separator_inside_a_value_does_not_split_its_cell(): void
    {
        $detail = new AuditDetail(['Causa' => 'Embargo | orden 12'], ['Dato'], [['a|b']]);

        $this->assertSame(
            ['cabecera' => ['Causa|Embargo / orden 12'], 'detalle' => ['columnas' => ['Dato'], 'contenido' => ['a/b']]],
            json_decode($detail->toJson(), true),
        );
    }

    public function test_a_detail_without_a_table_keeps_the_table_keys(): void
    {
        $this->assertSame(
            ['cabecera' => ['Número|1'], 'detalle' => ['columnas' => [], 'contenido' => []]],
            json_decode((new AuditDetail(['Número' => '1']))->toJson(), true),
        );
    }

    public function test_an_edit_lists_only_the_fields_that_changed_and_the_lines_added_and_removed(): void
    {
        $detail = AuditDetail::changes(
            ['Registro' => '5'],
            ['Fecha' => '2026-03-01', 'Objeto' => 'Papel', 'Supervisor' => '', 'Cuenta' => '123'],
            ['Fecha' => '2026-03-02', 'Objeto' => 'Papel ', 'Supervisor' => '1006 - LUIS'],
            ['Descripción', 'Valor'],
            [['Resma', '10.00'], ['Tóner', '20.00'], ['Tóner', '20.00']],
            [['Tóner', '20.00'], ['Resma', '12.00'], ['Tóner', '20.00']],
        );

        $this->assertSame([
            'Registro' => '5',
            'Fecha' => '2026-03-01 → 2026-03-02',
            'Supervisor' => '(vacío) → 1006 - LUIS',
            'Cuenta' => '123 → (vacío)',
        ], $detail->header);
        $this->assertSame(['Cambio', 'Descripción', 'Valor'], $detail->columns);
        $this->assertSame([['Eliminada', 'Resma', '10.00'], ['Agregada', 'Resma', '12.00']], $detail->rows);
    }

    public function test_an_edit_without_changes_says_so(): void
    {
        $detail = AuditDetail::changes(['Registro' => '5'], ['Objeto' => 'Papel'], ['Objeto' => 'Papel'], ['Línea'], [['a']], [['a']]);

        $this->assertSame([['Registro' => '5', 'Cambios' => 'Ninguno'], [], []], [$detail->header, $detail->columns, $detail->rows]);
        $this->assertSame('1,234,567.80', AuditDetail::amount(1234567.8));
    }
}
