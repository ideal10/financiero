<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ExogenaTesoreria;

use Modules\Contabilidad\ExogenaTesoreria\ColumnasNomina\ColumnaNominaForm;
use Modules\Contabilidad\ExogenaTesoreria\ColumnasNomina\ColumnaNominaRecorder;
use Modules\Contabilidad\ExogenaTesoreria\ColumnasNomina\ColumnaNominaRepository;
use Modules\Contabilidad\ExogenaTesoreria\InvalidExogenaTesoreria;
use mysqli;
use PHPUnit\Framework\TestCase;

final class ColumnaNominaTest extends TestCase
{
    use TesoreriaTables;

    public function test_creates_with_the_next_number_and_the_payroll_types(): void
    {
        $con = $this->catalog();

        $id = $this->recorder()->create($this->form('102', 'pagos varios', ['02', 'SR']), $this->audit());

        $this->assertSame(2, $id);
        $this->assertSame([['102', 'Pagos Varios', 'S']], $this->rows($con, 'SELECT codigo, nombre, estado FROM contcodigosinternos WHERE idnum = 2'));
        $this->assertSame([['2', '02', 'PRIMA', '02'], ['3', 'SR', 'SALUD EMPLEADOR', '07']], $this->rows($con, 'SELECT iddet, codigo, nombre, concepto FROM contcodigosinternos_det WHERE idnum = 2 ORDER BY iddet'));
        $this->assertSame([['crear', '2']], $this->rows($con, 'SELECT accion, consecutivo FROM auditoria'));
    }

    public function test_refuses_a_repeated_code_or_name(): void
    {
        $this->catalog();

        $this->expectException(InvalidExogenaTesoreria::class);
        $this->recorder()->create($this->form('101', 'Otra', []), $this->audit());
    }

    public function test_an_edit_can_remove_every_payroll_type_and_keeps_the_status(): void
    {
        $con = $this->catalog();
        $con->query("UPDATE contcodigosinternos SET estado = 'N'");

        $this->recorder()->update(1, $this->form('101', 'Sueldo', []), $this->audit());

        $this->assertSame([], $this->rows($con, 'SELECT * FROM contcodigosinternos_det'));
        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM contcodigosinternos'));
    }

    public function test_turns_off_and_deletes_with_audit(): void
    {
        $con = $this->catalog();

        $this->recorder()->setActive(1, false, $this->audit());
        $this->recorder()->delete(1, $this->audit());

        $this->assertSame([], $this->rows($con, 'SELECT * FROM contcodigosinternos'));
        $this->assertSame([['editar'], ['eliminar']], $this->rows($con, 'SELECT accion FROM auditoria'));
    }

    private function catalog(): mysqli
    {
        $con = $this->treasuryDatabase();
        $con->query("INSERT INTO contcodigosinternos VALUES (1, '101', 'Sueldo', 'S')");
        $con->query("INSERT INTO contcodigosinternos_det VALUES (1, 1, '01', 'SUELDO', '01', 'S')");
        $con->query("INSERT INTO ccpethumvariables VALUES ('01', 'SUELDO'), ('02', 'PRIMA')");

        return $con;
    }

    /**
     * @param  list<string>  $variables
     */
    private function form(string $codigo, string $nombre, array $variables): ColumnaNominaForm
    {
        return ColumnaNominaForm::fromInput(['codigo' => $codigo, 'nombre' => $nombre, 'variables' => json_encode($variables)]);
    }

    private function recorder(): ColumnaNominaRecorder
    {
        $db = $this->throwawayConnection();

        return new ColumnaNominaRecorder($db, new ColumnaNominaRepository($db));
    }
}
