<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ProgramacionContable;

use Modules\Contabilidad\ProgramacionContable\Concepto;
use Modules\Contabilidad\ProgramacionContable\ConceptoRecorder;
use Modules\Contabilidad\ProgramacionContable\ConceptosContables;
use Modules\Contabilidad\ProgramacionContable\CuentasLinea;
use Modules\Contabilidad\ProgramacionContable\TipoConcepto;
use mysqli;
use PHPUnit\Framework\TestCase;

final class ConceptoRecorderTest extends TestCase
{
    use ProgramacionDatabase;

    private const string DETALLE = 'SELECT id_det, codigo, modulo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, fechainicial, destino_compra, asociado_a FROM conceptoscontables_det ORDER BY id_det';

    private const array BANCO = ['linea' => 0, 'fecha' => '2026-01-01', 'lado' => 'D', 'cuenta' => '111005001', 'centro' => '01'];

    private const array CREDITO = ['linea' => 0, 'fecha' => '2026-01-01', 'lado' => 'C', 'cuenta' => '240101001', 'centro' => '01'];

    private const array DEBITO = ['linea' => 0, 'fecha' => '2026-01-01', 'lado' => 'D', 'cuenta' => '511114001', 'centro' => '01', 'destino' => '01', 'asociada' => '240101001'];

    public function test_crea_con_el_codigo_que_sigue(): void
    {
        $con = $this->programacionDatabase(
            "INSERT INTO conceptoscontables VALUES ('09', 'PREDIAL', '4', 'C', 'N', 0), ('P17', 'OTRO', '4', 'C', 'N', 0), ('80', 'DE OTRO TIPO', '4', 'GB', 'N', 0)",
        );

        $this->assertSame('10', $this->crear('tesoreria-ingresos', ['nombre' => ' Industria  y comercio', 'filas' => [self::BANCO]]));

        $this->assertSame([['10', 'INDUSTRIA Y COMERCIO', '4', 'C', 'N', '0']], $this->filas($con, "SELECT * FROM conceptoscontables WHERE codigo = '10'"));
        $this->assertSame([['1', '10', '4', 'C', 'N', '111005001', '01', 'S', 'N', 'S', '2026-01-01', '', '']], $this->filas($con, self::DETALLE));
        $this->assertSame(['crear', 'Programación contable', '10', ['Tipo' => 'Ingresos', 'Código' => '10', 'Nombre' => 'INDUSTRIA Y COMERCIO'], ['2026-01-01|Débito|111005001|01||']], $this->auditado($con));
    }

    public function test_el_primero_es_el_01_y_el_iva_lleva_su_porcentaje(): void
    {
        $con = $this->programacionDatabase();

        $this->assertSame('01', $this->crear('tesoreria-iva-generado', ['nombre' => 'IVA 19', 'porcentaje' => '19', 'filas' => []]));
        $this->assertSame([['19']], $this->filas($con, 'SELECT porcentaje FROM conceptoscontables'));
        foreach (['', '101', '1.5', '-1'] as $porcentaje) {
            $this->assertRechaza('El porcentaje es un número entero de 0 a 100.', 'porcentaje', fn () => $this->crear('tesoreria-iva-generado', ['nombre' => 'OTRO', 'porcentaje' => $porcentaje, 'filas' => []]));
        }
    }

    /** Lo que no se cambia queda como estaba: el tipo de cuenta B, la fila sin cuenta y la cuenta que ya no existe. */
    public function test_al_editar_solo_toca_las_filas_que_cambian(): void
    {
        $con = $this->conceptoAntiguo();
        $antes = $this->filas($con, self::DETALLE);

        $this->assertFalse($this->editar('tesoreria-notas-bancarias', 'A01', $this->comoEsta('tesoreria-notas-bancarias', 'A01')));
        $this->assertSame([['0']], $this->filas($con, 'SELECT COUNT(*) FROM auditoria'));

        $entrada = $this->comoEsta('tesoreria-notas-bancarias', 'A01');
        $entrada['filas'][] = ['linea' => 0, 'fecha' => '2027-01-01', 'lado' => 'C', 'cuenta' => '240101001', 'centro' => '02'];
        $this->assertTrue($this->editar('tesoreria-notas-bancarias', 'A01', $entrada));

        $this->assertSame([...$antes, ['4', 'A01', '4', 'GB', 'N', '240101001', '02', 'N', 'S', 'S', '2027-01-01', '', '']], $this->filas($con, self::DETALLE));
        $this->assertSame([['Comisión']], $this->filas($con, 'SELECT nombre FROM conceptoscontables'));
        $this->assertSame(['editar', 'Programación contable', 'A01', ['Tipo' => 'Ingresos y gastos bancarios', 'Concepto' => 'A01 - Comisión'], ['Agregada|2027-01-01|Crédito|240101001|02||']], $this->auditado($con));
    }

    public function test_cambia_y_quita_filas(): void
    {
        $con = $this->conceptoAntiguo();
        $entrada = $this->comoEsta('tesoreria-notas-bancarias', 'A01');
        $quitada = array_search('999999999', array_column($entrada['filas'], 'cuenta'), true);
        unset($entrada['filas'][$quitada]);
        $entrada['filas'] = array_values($entrada['filas']);
        $entrada['filas'][0]['centro'] = '02';

        $this->assertTrue($this->editar('tesoreria-notas-bancarias', 'A01', $entrada));

        $this->assertSame([['1', '111005001', '02', 'B'], ['3', '', '', 'N']], $this->filas($con, 'SELECT id_det, cuenta, cc, tipocuenta FROM conceptoscontables_det ORDER BY id_det'));
        $this->assertSame(['Eliminada|2020-01-01|Débito|111005001|01||', 'Eliminada|Sin fecha|Crédito|999999999|01||', 'Agregada|2020-01-01|Débito|111005001|02||'], $this->auditado($con)[4]);
    }

    public function test_revisa_cada_fila_nueva(): void
    {
        $this->programacionDatabase("INSERT INTO conceptoscontables VALUES ('01', 'COMPRAS', '5', 'AE', 'N', 0)");
        $rechaza = fn (string $mensaje, array ...$filas) => $this->assertRechaza($mensaje, 'filas', fn () => $this->crear('almacen-entradas', ['nombre' => 'Nueva', 'filas' => $filas]));

        $rechaza('El concepto no puede guardarse sin cuentas.');
        $rechaza('Escoja la cuenta de cada fila.', ['cuenta' => ''] + self::BANCO);
        $rechaza('Cuenta 111005001: escriba desde qué fecha rige.', ['fecha' => '2026-02-30'] + self::BANCO);
        $rechaza('Cuenta 111005001: escoja si es débito o crédito.', ['lado' => ''] + self::BANCO);
        $rechaza('Cuenta 111005001: escoja un centro de costo activo.', ['centro' => '09'] + self::BANCO);
        $rechaza('La cuenta 5501 no es auxiliar.', ['cuenta' => '5501'] + self::BANCO);
        $rechaza('La cuenta 249001001 no existe o está inactiva.', ['cuenta' => '249001001'] + self::BANCO);
        $rechaza('La cuenta 111005001 está repetida con los mismos datos.', self::BANCO, self::BANCO);
        $rechaza('Las cuentas del concepto cambiaron mientras lo editaba. Vuelva a abrirlo.', ['linea' => 8] + self::BANCO);
        $this->assertRechaza('Ya existe un concepto de este tipo con ese nombre.', 'nombre', fn () => $this->crear('almacen-entradas', ['nombre' => 'Compras', 'filas' => [self::BANCO]]));
        $this->assertRechaza('El concepto contable no existe.', '', fn () => $this->editar('almacen-entradas', '77', ['nombre' => 'X', 'filas' => [self::BANCO]]));
    }

    public function test_en_presupuesto_cada_debito_lleva_su_destino_y_su_credito(): void
    {
        $con = $this->programacionDatabase();
        $rechaza = fn (string $mensaje, array ...$filas) => $this->assertRechaza($mensaje, 'filas', fn () => $this->crear('funcionamiento-bienes-servicios', ['nombre' => 'Papelería', 'filas' => $filas]));

        $rechaza('Agregue al menos una cuenta débito y una crédito.', self::CREDITO);
        $rechaza('Cuenta 511114001: escoja un destino de compra activo.', self::CREDITO, ['destino' => '02'] + self::DEBITO);
        $rechaza('Cuenta 511114001: escoja su cuenta asociada, una de las de crédito.', self::CREDITO, ['asociada' => ''] + self::DEBITO);
        $rechaza('La cuenta 550101001 no está entre las del destino de compra 01.', self::CREDITO, ['cuenta' => '550101001'] + self::DEBITO);
        $rechaza('La cuenta 111005001 no es de naturaleza crédito.', ['cuenta' => '111005001'] + self::CREDITO, self::DEBITO);
        $rechaza('El débito 511114001 está asociado a la cuenta 240102001, que no está entre las de crédito.', self::CREDITO, ['asociada' => '240102001'] + self::DEBITO);

        $this->assertSame('01', $this->crear('funcionamiento-bienes-servicios', ['nombre' => 'Papelería', 'filas' => [['destino' => '01'] + self::CREDITO, self::DEBITO]]));
        $this->assertSame([['Papelería']], $this->filas($con, 'SELECT nombre FROM conceptoscontables'));
        $this->assertSame([['240101001', '', ''], ['511114001', '01', '240101001']], $this->filas($con, 'SELECT cuenta, destino_compra, asociado_a FROM conceptoscontables_det ORDER BY id_det'));
    }

    public function test_no_se_quita_el_credito_de_un_debito(): void
    {
        $this->programacionDatabase();
        $this->crear('funcionamiento-permanente', ['nombre' => 'Sueldos', 'filas' => [self::CREDITO, self::DEBITO]]);
        $entrada = $this->comoEsta('funcionamiento-permanente', '01');
        $entrada['filas'] = array_values(array_filter($entrada['filas'], static fn (array $fila): bool => $fila['lado'] === 'D'));

        $this->assertRechaza('El débito 511114001 está asociado a la cuenta 240101001, que no está entre las de crédito.', 'filas', fn () => $this->editar('funcionamiento-permanente', '01', $entrada));
    }

    /** Los de nómina se programaban también sin destino ni cuenta asociada. */
    public function test_en_nomina_el_destino_es_opcional_pero_va_con_su_credito(): void
    {
        $this->programacionDatabase();
        $solo = ['destino' => '', 'asociada' => ''] + self::DEBITO;

        $this->assertSame('01', $this->crear('inversion-temporal', ['nombre' => 'Sin destino', 'filas' => [$solo]]));
        $this->assertRechaza('Cuenta 511114001: escoja su cuenta asociada, una de las de crédito.', 'filas', fn () => $this->crear('inversion-temporal', ['nombre' => 'Otro', 'filas' => [self::CREDITO, ['destino' => '01'] + $solo]]));
    }

    public function test_busca_y_dice_lo_que_hay_por_revisar(): void
    {
        $this->conceptoAntiguo("INSERT INTO conceptoscontables VALUES ('10', 'INTERESES', '4', 'GB', 'N', 0), ('9', 'SIN NADA', '4', 'GB', 'N', 0)", "INSERT INTO conceptoscontables_det VALUES (NULL, '10', 'GB', 'N', '240101001', '01', 'N', 'S', 'S', '4', '2020-01-01', '', '')");
        $conceptos = new ConceptosContables($this->throwawayConnection(), TipoConcepto::fromRuta('tesoreria-notas-bancarias'));

        $this->assertSame([['A01', 2, ConceptosContables::CUENTAS_MALAS], ['9', 0, ConceptosContables::SIN_CUENTAS], ['10', 1, '']], array_map(static fn (array $fila): array => [$fila['codigo'], $fila['cuentas'], $fila['revision']], $conceptos->buscar()));
        $this->assertSame(['A01', '9'], array_column($conceptos->buscar(soloPorRevisar: true), 'codigo'));
        $this->assertSame(['10'], array_column($conceptos->buscar('inter'), 'codigo'));
        $this->assertSame(['10'], array_column($conceptos->buscar('', '2401'), 'codigo'));
        $this->assertSame([], $conceptos->buscar('%'));
        $this->assertSame(['anterior' => 'A01', 'siguiente' => '10'], $conceptos->vecinos('9'));
        $this->assertSame(['anterior' => null, 'siguiente' => '9'], $conceptos->vecinos('A01'));
        $this->assertSame(['anterior' => '10', 'siguiente' => null], $conceptos->vecinos('otro'));
        $this->assertNull($conceptos->formulario('otro'));
    }

    public function test_ofrece_las_cuentas_de_cada_lado(): void
    {
        $this->programacionDatabase();
        $cuentas = fn (string $tipo, string $lado, string $destino = ''): array => array_column((new CuentasLinea($this->throwawayConnection(), TipoConcepto::fromRuta($tipo)))->buscar('', $lado, $destino), 'code');

        $this->assertSame(['111005001', '240101001', '240102001', '511114001', '550101001'], $cuentas('funcionamiento-permanente', 'D'));
        $this->assertSame(['240101001', '240102001'], $cuentas('deuda-interna', 'C'));
        // 511114001 va después de 5111, pero es de esa cuenta.
        $this->assertSame(['511114001'], $cuentas('deuda-interna', 'D', '01'));
        $this->assertSame([], $cuentas('deuda-interna', 'D', 'XX'));
    }

    private function conceptoAntiguo(string ...$filas): mysqli
    {
        return $this->programacionDatabase(
            "SET SESSION sql_mode = ''",
            "INSERT INTO conceptoscontables VALUES ('A01', 'Comisión', '4', 'GB', 'N', 0)",
            "INSERT INTO conceptoscontables_det VALUES (1, 'A01', 'GB', 'B', '111005001', '01', 'S', 'N', 'S', '4', '2020-01-01', '', ''), (2, 'A01', 'GB', 'N', '999999999', '01', 'N', 'S', 'S', '4', '0000-00-00', '', ''), (3, 'A01', 'GB', 'N', '', '', 'N', 'S', 'S', '4', '2020-01-01', '', '')",
            ...$filas,
        );
    }

    /**
     * Lo que envía el formulario sin cambiar nada.
     *
     * @return array<string, mixed>
     */
    private function comoEsta(string $tipo, string $codigo): array
    {
        $formulario = (new ConceptosContables($this->throwawayConnection(), TipoConcepto::fromRuta($tipo)))->formulario($codigo);
        $formulario['filas'] = array_map(static fn (array $fila): array => ['cuenta' => $fila['cuenta']['code']] + $fila, $formulario['filas']);

        return $formulario;
    }

    /**
     * @param  array<string, mixed>  $entrada
     */
    private function crear(string $ruta, array $entrada): string
    {
        $tipo = TipoConcepto::fromRuta($ruta);

        return (new ConceptoRecorder($this->throwawayConnection(), $tipo))->crear(Concepto::fromInput(['filas' => json_encode($entrada['filas'])] + $entrada, $tipo), $this->auditoria());
    }

    /**
     * @param  array<string, mixed>  $entrada
     */
    private function editar(string $ruta, string $codigo, array $entrada): bool
    {
        $tipo = TipoConcepto::fromRuta($ruta);

        return (new ConceptoRecorder($this->throwawayConnection(), $tipo))->editar($codigo, Concepto::fromInput(['filas' => json_encode($entrada['filas'])] + $entrada, $tipo), $this->auditoria());
    }
}
