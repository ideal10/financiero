<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ProgramacionContable;

use Modules\Contabilidad\ProgramacionContable\ActivoRecorder;
use Modules\Contabilidad\ProgramacionContable\ActivosContables;
use Modules\Contabilidad\ProgramacionContable\TipoActivo;
use mysqli;
use PHPUnit\Framework\TestCase;

final class ActivoRecorderTest extends TestCase
{
    use ProgramacionDatabase;

    private const array CREACION = ['linea' => 0, 'fecha' => '2026-01-01', 'cuenta_activo' => '111005001', 'cuenta_perdida' => '511114001', 'cuenta_recuperacion' => '240101001', 'cuenta_retiro' => '511114001', 'centro' => '01', 'disposicion' => '1'];

    private const array DEPRECIACION = ['linea' => 0, 'fecha' => '2026-01-01', 'cuenta_debito' => '511114001', 'cuenta_credito' => '240101001', 'centro' => '01'];

    public function test_crea_con_el_nombre_del_tipo_de_activo(): void
    {
        $con = $this->activos();

        $this->assertSame(1, $this->crear(TipoActivo::Creacion, '104001', self::CREACION));

        $this->assertSame([['1', 'Edificios', 'S']], $this->filas($con, 'SELECT * FROM acti_activos_cab'));
        $this->assertSame([['1', '1', '2026-01-01', '111005001', '511114001', '240101001', '511114001', '1', '01', 'S', '104001']], $this->filas($con, 'SELECT * FROM acti_activos_det'));
        $this->assertSame(['crear', 'Creación de activos', '1', ['Código' => '1', 'Tipo de activo' => '104001 - Edificios'], ['2026-01-01|111005001|511114001|240101001|511114001|01|1']], $this->auditado($con));
        $this->assertRechaza('Ese tipo de activo ya tiene sus cuentas en el registro 1.', 'tipo', fn () => $this->crear(TipoActivo::Creacion, '104001', self::CREACION));
    }

    /** La página anterior solo mostraba una fila, y al guardar borraba las demás. */
    public function test_muestra_y_conserva_todas_las_filas(): void
    {
        $con = $this->activos();
        $actual = $this->activosContables()->formulario(2);
        $this->assertSame(['104002', 'Colegios', 'S', ['240101001', '249001001']], [$actual['tipo'], $actual['nombre'], $actual['estado'], array_column(array_column($actual['filas'], 'cuenta_credito'), 'code')]);

        $filas = $this->comoEstan(2);
        $this->assertFalse($this->editar(2, '104002', ...$filas));
        $filas[0]['centro'] = '02';
        $this->assertTrue($this->editar(2, '104002', ...$filas));

        // El id del detalle se repite: el del registro 1 no se toca.
        $this->assertSame([['1', '1', '01'], ['1', '2', '02'], ['2', '2', '01']], $this->filas($con, 'SELECT id, id_cab, centro_costos FROM acti_depreciacionactivos_det ORDER BY id_cab, id'));
        $this->assertSame(['Eliminada|2020-01-01|511114001|240101001|01', 'Agregada|2020-01-01|511114001|240101001|02'], $this->auditado($con)[4]);
    }

    public function test_al_cambiar_el_tipo_cambia_el_nombre_y_todas_las_filas(): void
    {
        $con = $this->activos();
        $filas = $this->comoEstan(2);

        $this->assertRechaza('Ese tipo de activo ya tiene sus cuentas en el registro 1.', 'tipo', fn () => $this->editar(2, '104001', ...$filas));
        $this->assertTrue($this->editar(2, '101001', ...[...$filas, ['centro' => '02'] + self::DEPRECIACION]));

        $this->assertSame([['Urbanos']], $this->filas($con, 'SELECT nombre FROM acti_depreciacionactivos_cab WHERE id = 2'));
        $this->assertSame([['101001', '3']], $this->filas($con, 'SELECT tipo, COUNT(*) FROM acti_depreciacionactivos_det WHERE id_cab = 2 GROUP BY tipo'));
        $this->assertSame('104002 - Colegios → 101001 - Urbanos', $this->auditado($con)[3]['Tipo de activo']);
    }

    /** La página anterior cambiaba el estado del activo con el mismo número, no el de la depreciación. */
    public function test_inactiva_el_registro_de_su_propia_tabla(): void
    {
        $con = $this->activos("INSERT INTO acti_activos_cab VALUES (2, 'Edificios', 'S')");

        (new ActivoRecorder($this->throwawayConnection(), TipoActivo::Depreciacion))->cambiarEstado(2, false, $this->auditoria());

        $this->assertSame([['N', 'S']], $this->filas($con, 'SELECT d.estado, a.estado FROM acti_depreciacionactivos_cab d JOIN acti_activos_cab a USING (id)'));
        $this->assertSame(['anular', 'Depreciación de activos', '2'], array_slice($this->auditado($con), 0, 3));
        $this->assertSame([1], array_column($this->activosContables()->buscar('', 'S'), 'id'));
        $this->assertSame([2], array_column($this->activosContables()->buscar('coleg'), 'id'));
        $this->assertSame([1, 2], array_column($this->activosContables()->buscar('104'), 'id'));
    }

    public function test_revisa_las_filas(): void
    {
        $this->activos();
        $rechaza = fn (string $mensaje, array ...$filas) => $this->assertRechaza($mensaje, 'filas', fn () => $this->crear(TipoActivo::Creacion, '104001', ...$filas));

        $rechaza('Agregue al menos una fila de cuentas.');
        $rechaza('Escriba desde qué fecha rige cada fila.', ['fecha' => ''] + self::CREACION);
        $rechaza('Escoja todas las cuentas de cada fila.', ['cuenta_retiro' => ''] + self::CREACION);
        $rechaza('La cuenta 249001001 no existe o está inactiva.', ['cuenta_retiro' => '249001001'] + self::CREACION);
        $rechaza('Escoja un centro de costo activo en cada fila.', ['centro' => '09'] + self::CREACION);
        $rechaza('Escoja la disposición del activo en cada fila.', ['disposicion' => ''] + self::CREACION);
        $rechaza('Hay dos filas con la misma fecha, centro de costo y disposición.', self::CREACION, ['cuenta_retiro' => '240101001'] + self::CREACION);
        $this->assertRechaza('Escoja el tipo de activo.', 'tipo', fn () => $this->crear(TipoActivo::Creacion, '999999', self::CREACION));
    }

    public function test_los_tipos_llevan_su_grupo(): void
    {
        $this->activos();

        $this->assertSame([['101001', 'Urbanos', 'TERRENOS'], ['104001', 'Edificios', 'EDIFICACIONES'], ['104002', 'Colegios', 'EDIFICACIONES']], array_map(static fn (array $tipo): array => [$tipo['codigo'], $tipo['nombre'], $tipo['grupo']], $this->activosContables()->catalogo()));
    }

    private function activos(string ...$filas): mysqli
    {
        return $this->programacionDatabase(
            "INSERT INTO actipo VALUES ('1', 'PROPIEDADES', '1', '0', '0', 'S'), ('01', 'TERRENOS', '2', '1', '0', 'S'), ('04', 'EDIFICACIONES', '2', '1', '0', 'S'), ('001', 'Urbanos', '3', '01', '1', 'S'), ('001', 'Edificios', '3', '04', '1', 'S'), ('002', 'Colegios', '3', '04', '1', 'S')",
            "INSERT INTO acti_disposicionactivos VALUES (1, 'EN SERVICIO', 'S')",
            "INSERT INTO acti_depreciacionactivos_cab VALUES (1, 'Edificios', 'S'), (2, 'Colegios', 'S')",
            "INSERT INTO acti_depreciacionactivos_det VALUES (1, 1, '2020-01-01', '511114001', '240101001', 0, '01', 'S', 104001), (1, 2, '2020-01-01', '511114001', '240101001', 0, '01', 'S', 104002), (2, 2, '2019-01-01', '511114001', '249001001', 0, '01', 'S', 104002)",
            ...$filas,
        );
    }

    private function activosContables(): ActivosContables
    {
        return new ActivosContables($this->throwawayConnection(), TipoActivo::Depreciacion);
    }

    /**
     * @return list<array<string, mixed>>  lo que envía el formulario sin cambiar nada
     */
    private function comoEstan(int $id): array
    {
        return array_map(static fn (array $fila): array => ['cuenta_debito' => $fila['cuenta_debito']['code'], 'cuenta_credito' => $fila['cuenta_credito']['code']] + $fila, $this->activosContables()->formulario($id)['filas']);
    }

    /**
     * @param  array<string, mixed>  ...$filas
     */
    private function crear(TipoActivo $tipo, string $codigo, array ...$filas): int
    {
        return (new ActivoRecorder($this->throwawayConnection(), $tipo))->crear(['tipo' => $codigo, 'filas' => json_encode($filas)], $this->auditoria());
    }

    /**
     * @param  array<string, mixed>  ...$filas
     */
    private function editar(int $id, string $codigo, array ...$filas): bool
    {
        return (new ActivoRecorder($this->throwawayConnection(), TipoActivo::Depreciacion))->editar($id, ['tipo' => $codigo, 'filas' => json_encode($filas)], $this->auditoria());
    }
}
