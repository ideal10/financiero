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
}
