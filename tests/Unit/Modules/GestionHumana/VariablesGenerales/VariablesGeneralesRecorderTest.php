<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\VariablesGenerales;

use Modules\GestionHumana\VariablesGenerales\InvalidVariablesGenerales;
use Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRecorder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VariablesGeneralesRecorderTest extends TestCase
{
    use VariablesGeneralesTables;

    public function test_crear_guarda_cada_valor_en_su_columna_y_audita_todos(): void
    {
        $con = $this->variablesDatabase();

        $id = $this->recorder()->crear($this->variables(['vigencia' => '2027', 'uvt' => '55673', 'inst' => '899', 'horas_mensuales' => '190']), $this->auditoria());

        $this->assertSame(
            ['3', '2027', '55673', '1750905', '249095', '105857', '5694000', '2968261', '3501810', 'S', '899', '899', '899', '899', '899', '860', 'N', 'N', '190', '2968262', '53', '38', '3'],
            $con->query("SELECT * FROM admfiscales WHERE id = {$id}")->fetch_row(),
        );
        [$accion, $consecutivo, $detalle] = $con->query('SELECT accion, consecutivo, detalle FROM auditoria')->fetch_row();
        $this->assertSame(['crear', '3'], [$accion, $consecutivo]);
        $this->assertSame([
            'Vigencia|2027', 'UVT|55,673.00', 'Salario mínimo|1,750,905.00', 'Auxilio de transporte|249,095.00', 'Tope de auxilio de transporte|3,501,810.00',
            'Subsidio de alimentación|105,857.00', 'Tope de subsidio de alimentación|2,968,261.00', 'Base del fondo de solidaridad|5,694,000.00', 'Tope de la bonificación por servicios|2,968,262.00',
            'Bonificación por servicios hasta el tope|53 %', 'Bonificación por servicios desde el tope|38 %', 'Días de la bonificación de recreación|3', 'Horas mensuales|190',
            'ARL|860', 'ICBF|899', 'SENA|899', 'Institutos técnicos|899', 'Caja de compensación|899', 'ESAP|899',
        ], json_decode($detalle, true)['cabecera']);
    }

    /** El tercero 604 no existe, pero ya estaba: no impide corregir otro valor. */
    public function test_editar_audita_solo_lo_que_cambio_y_no_revisa_el_tercero_que_ya_estaba(): void
    {
        $con = $this->variablesDatabase();

        $this->assertTrue($this->recorder()->editar(1, $this->variables(['uvt' => '52374', 'horas_mensuales' => '190']), $this->auditoria()));

        $this->assertSame([['1', '52374', '604'], ['2', '49799', '899']], $con->query('SELECT id, uvt, iti FROM admfiscales ORDER BY id')->fetch_all());
        $this->assertSame(
            [['editar', 'Variables generales de nómina', '1', '{"cabecera":["Variables de|2026","UVT|47.00 → 52,374.00","Horas mensuales|230 → 190"],"detalle":{"columnas":[],"contenido":[]}}']],
            $con->query('SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria')->fetch_all(),
        );
    }

    public function test_sin_cambios_no_escribe_ni_audita(): void
    {
        $con = $this->variablesDatabase();

        $this->assertFalse($this->recorder()->editar(1, $this->variables(), $this->auditoria()));

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM auditoria')->fetch_row()[0]);
    }

    /**
     * @param  array<string, string>  $cambios
     */
    #[DataProvider('rechazadas')]
    public function test_lo_que_no_se_puede_guardar_no_escribe_nada(int $id, array $cambios, string $campo, string $mensaje): void
    {
        $con = $this->variablesDatabase();
        $estado = static fn (): array => [$con->query('SELECT * FROM admfiscales')->fetch_all(), $con->query('SELECT * FROM auditoria')->fetch_all()];
        $antes = $estado();

        try {
            $id === 0 ? $this->recorder()->crear($this->variables($cambios), $this->auditoria()) : $this->recorder()->editar($id, $this->variables($cambios), $this->auditoria());
            $this->fail('Se guardó.');
        } catch (InvalidVariablesGenerales $error) {
            $this->assertSame([$campo, $mensaje], [$error->campo, $error->getMessage()]);
        }
        $this->assertSame($antes, $estado());
    }

    /**
     * @return iterable<string, array{int, array<string, string>, string, string}>
     */
    public static function rechazadas(): iterable
    {
        yield 'crear una vigencia que ya existe' => [0, [], 'vigencia', 'La vigencia 2026 ya existe: ábrala desde Buscar para cambiarla.'];
        yield 'pasar a una vigencia que ya existe' => [1, ['vigencia' => '2025'], 'vigencia', 'La vigencia 2025 ya existe: ábrala desde Buscar para cambiarla.'];
        yield 'tercero inactivo' => [1, ['sena' => '903'], 'sena', 'SENA: el tercero no existe o está inactivo.'];
        yield 'tercero que no existe al crear' => [0, ['vigencia' => '2027'], 'inst', 'Institutos técnicos: el tercero no existe o está inactivo.'];
        yield 'no existe' => [9, [], '', 'Las variables generales no existen.'];
    }

    private function recorder(): VariablesGeneralesRecorder
    {
        return new VariablesGeneralesRecorder($this->throwawayConnection());
    }
}
