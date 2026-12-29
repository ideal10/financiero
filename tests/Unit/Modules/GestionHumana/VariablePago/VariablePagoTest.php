<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\VariablePago;

use Modules\GestionHumana\Catalogo\InvalidParametroNomina;
use Modules\GestionHumana\VariablePago\VariablePago;
use Modules\GestionHumana\VariablePago\VariablePagoRecorder;
use Modules\GestionHumana\VariablePago\VariablePagoRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\GestionHumana\Catalogo\CatalogoNominaTables;

final class VariablePagoTest extends TestCase
{
    use CatalogoNominaTables;

    /** El fallo de la pantalla anterior: las provisiones de una variable nueva no se guardaban. */
    public function test_crear_guarda_las_provisiones_y_audita_todo(): void
    {
        $con = $this->catalogoDatabase();

        $codigo = $this->recorder()->crear($this->variable(['nombre' => "  Prima   d'Año ", 'salud' => '1', 'provisiona' => '1', 'provisiones' => '["27","07"]', 'servicios' => '27']), $this->auditoria());

        $this->assertSame('51', $codigo);
        $this->assertSame(["Prima d'Año", 'S', 'N', 'S', '01', '0', '27'], $con->query("SELECT nombre, psalud, ppension, estado, funcionamiento, inversion, servicios FROM ccpethumvariables WHERE codigo = '51'")->fetch_row());
        $this->assertSame([['51', '07', 'S'], ['51', '27', 'S']], $con->query('SELECT codigo1, codigo2, estado FROM ccpethumvariables_pro ORDER BY id')->fetch_all());
        $this->assertSame([
            'crear 51', 'Código|51', "Nombre|Prima d'Año", 'Paga salud|Sí', 'Paga pensión|No', 'Paga ARL|No', 'Paga parafiscales|No', 'Provisiona|Sí', 'Funcionamiento|01',
            'Temporal funcionamiento|', 'Inversión|', 'Inversión temporal|', 'Gastos de comercialización|', 'Temporal gastos de comercialización|', 'Viáticos|27', 'Variables que provisiona|07, 27',
        ], $this->auditado($con));
    }

    /** Un concepto vacío conserva la forma antigua: hay lectores que distinguen "" de "0". */
    public function test_editar_escribe_solo_lo_que_cambio(): void
    {
        $con = $this->catalogoDatabase();
        $entrada = ['nombre' => 'SUELDO', 'salud' => '1', 'pension' => '1', 'arl' => '1', 'parafiscales' => '1', 'provisiona' => '1', 'funcionamiento' => '01', 'temp_funcionamiento' => '01'];

        $this->assertFalse($this->recorder()->editar('01', $this->variable($entrada), $this->auditoria()));
        $this->assertTrue($this->recorder()->editar('01', $this->variable(['pension' => '0', 'provisiones' => '["27"]'] + $entrada), $this->auditoria()));

        $this->assertSame(['N', '-1', '0', ''], $con->query("SELECT ppension, inversion, invtemporal, gastoscomerc FROM ccpethumvariables WHERE codigo = '01'")->fetch_row());
        $this->assertSame(['editar 01', 'Variable de pago|01 - SUELDO', 'Paga pensión|Sí → No', 'Variables que provisiona|(vacío) → 27'], $this->auditado($con));

        // Quitar la última también se guarda; antes quedaba.
        $this->assertTrue($this->recorder()->editar('01', $this->variable(['pension' => '0'] + $entrada), $this->auditoria()));
        $this->assertSame(0, $con->query('SELECT 1 FROM ccpethumvariables_pro')->num_rows);
    }

    public function test_inactivar_y_reactivar(): void
    {
        $con = $this->catalogoDatabase();

        $this->recorder()->cambiarEstado('07', false, $this->auditoria());
        $this->recorder()->cambiarEstado('07', true, $this->auditoria());

        $this->assertSame([
            'anular 07', 'Variable de pago|07 - BONIFICACION POR SERVICIOS', 'Estado|Activa → Inactiva',
            'editar 07', 'Variable de pago|07 - BONIFICACION POR SERVICIOS', 'Estado|Inactiva → Activa',
        ], $this->auditado($con));

        $this->expectExceptionObject(new InvalidParametroNomina('No se puede inactivar: está en Parámetros de nómina, en Sueldo.'));
        $this->recorder()->cambiarEstado('01', false, $this->auditoria());
    }

    /**
     * @param  array<string, string>  $cambios
     */
    #[DataProvider('rechazadas')]
    public function test_lo_que_no_se_puede_guardar_no_escribe_nada(string $codigo, array $cambios, string $campo, string $mensaje): void
    {
        $con = $this->catalogoDatabase();
        $estado = static fn (): array => array_map(static fn (string $tabla): array => $con->query("SELECT * FROM {$tabla}")->fetch_all(), ['ccpethumvariables', 'ccpethumvariables_pro', 'auditoria']);
        $antes = $estado();

        try {
            $variable = $this->variable($cambios);
            $codigo === '' ? $this->recorder()->crear($variable, $this->auditoria()) : $this->recorder()->editar($codigo, $variable, $this->auditoria());
            $this->fail('Se guardó.');
        } catch (InvalidParametroNomina $error) {
            $this->assertSame([$campo, $mensaje], [$error->campo, $error->getMessage()]);
        }
        $this->assertSame($antes, $estado());
    }

    /**
     * @return iterable<string, array{string, array<string, string>, string, string}>
     */
    public static function rechazadas(): iterable
    {
        yield 'sin nombre' => ['', ['nombre' => ' '], 'nombre', 'Escriba el nombre.'];
        yield 'nombre repetido' => ['', ['nombre' => 'sueldo'], 'nombre', 'Ya existe una variable de pago con ese nombre.'];
        yield 'concepto de otro módulo' => ['', ['funcionamiento' => '09'], 'funcionamiento', 'Funcionamiento: el concepto no existe.'];
        yield 'provisión inactiva' => ['', ['provisiona' => '1', 'provisiones' => '["50"]'], 'provisiones', 'La variable 50 no existe o está inactiva.'];
        yield 'se provisiona a sí misma' => ['07', ['provisiona' => '1', 'provisiones' => '["07"]'], 'provisiones', 'Una variable no se provisiona a sí misma.'];
        yield 'no existe' => ['88', [], '', 'La variable de pago no existe.'];
    }

    public function test_buscar_por_codigo_o_nombre_y_estado(): void
    {
        $this->catalogoDatabase();
        $repository = new VariablePagoRepository($this->throwawayConnection());

        $this->assertSame(['01', '07', '27', '50'], array_column($repository->buscar(), 'codigo'));
        $this->assertSame(['07'], array_column($repository->buscar('bonif'), 'codigo'));
        $this->assertSame(['50'], array_column($repository->buscar('', 'N'), 'codigo'));
        $this->assertSame([], $repository->buscar('%'));
    }

    /**
     * @param  array<string, string>  $cambios
     */
    private function variable(array $cambios): VariablePago
    {
        return VariablePago::fromInput($cambios + ['nombre' => 'NUEVA', 'funcionamiento' => '01']);
    }

    private function recorder(): VariablePagoRecorder
    {
        return new VariablePagoRecorder($this->throwawayConnection());
    }
}
