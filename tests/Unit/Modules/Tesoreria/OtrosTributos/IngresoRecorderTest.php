<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos;

use App\Query;
use Modules\Tesoreria\OtrosTributos\IngresoForm;
use Modules\Tesoreria\OtrosTributos\IngresoLinea;
use Modules\Tesoreria\OtrosTributos\IngresoRecorder;
use Modules\Tesoreria\OtrosTributos\InvalidIngreso;
use PHPUnit\Framework\TestCase;

final class IngresoRecorderTest extends TestCase
{
    use OtrosTributosTables;

    /** The lines the receipts post with (ContabilizacionOtrosRecaudos, RecaudoRecorder). */
    private const string POSTED = 'SELECT concepto, porcentaje, cuentapres, fuente, seccion FROM tesoingresos_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = ?) ORDER BY id_det';

    public function test_crear_saves_a_compound_code_with_the_next_number_its_price_and_its_lines_and_audits_it(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '120', 'ULTIMO');
        $this->storeIncome($con, 'P64', 'PREDIAL');

        $code = (new IngresoRecorder($con))->create(self::compound(), $this->incomeAudit());

        $this->assertSame('121', $code);
        $this->assertSame([['121', 'ESTAMPILLA', 'C', 'S', 'M', 'normal', 'S', '2', '2']], $this->rows($con, "SELECT * FROM tesoingresos WHERE codigo = '121'"));
        $this->assertSame([
            ['121', '13', '4', 'C', '60', '1.1.01', 'C-1', 'S', '', '1.2.1', '16'],
            ['121', '14', '4', 'C', '40', '1.9', '', 'S', '', '', '16'],
        ], $this->rows($con, 'SELECT codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente, seccion FROM tesoingresos_det ORDER BY id_det'));
        $this->assertSame([['121', '1500', '2026-12-21 15:30:00', 'S']], $this->rows($con, 'SELECT * FROM tesoingresos_precios'));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM tesoingresos_fuentes'));
        $this->assertSame(
            [['4', '86', '7', 'crear', 'Ingresos otros tributos', '121', '{"cabecera":["Código|121","Nombre|ESTAMPILLA","Tipo|Compuesto","Terceros|No","Destino|MUNICIPAL","Tipo ingreso|Normal","Contabilizar liquidación|Si","Afecta presupuesto|Si","Precio venta|1,500.00","Fuentes|"],"detalle":{"columnas":["Concepto","Cuenta presupuestal","Cuenta clasificadora","Fuente","Sección","Porcentaje"],"contenido":["13|1.1.01|C-1|1.2.1|16|60","14|1.9|||16|40"]}}']],
            $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo, detalle FROM auditoria'),
        );
    }

    public function test_crear_refuses_a_simple_code(): void
    {
        $con = $this->incomeDatabase();

        $this->expectExceptionObject(new InvalidIngreso('Crear solo guarda ingresos compuestos.'));

        (new IngresoRecorder($con))->create(self::simple(), $this->incomeAudit());
    }

    public function test_the_first_code_is_1_and_a_fifth_digit_is_refused(): void
    {
        $this->assertSame('1', IngresoRecorder::nextCode(null));
        $this->expectExceptionObject(new InvalidIngreso('No quedan códigos de ingreso disponibles.'));

        IngresoRecorder::nextCode('9999');
    }

    public function test_editar_deletes_every_line_of_the_code_of_every_year_and_what_is_saved_is_what_gets_posted(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '57', 'CONVENIOS', 'S');
        $this->storeLine($con, '57', '13', '1.9', '2013', type: 'S');
        $this->storeLine($con, '57', '14', '', '2026', type: 'S');
        $this->storeLine($con, '58', '13', '1.9', '2026', type: 'S');

        (new IngresoRecorder($con))->update('57', self::simple(), $this->incomeAudit());

        $this->assertSame([['57', '13', 'S', '100', '1.1.01', 'C-1', '']], $this->rows($con, "SELECT codigo, concepto, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, vigencia FROM tesoingresos_det WHERE codigo = '57'"));
        $this->assertSame([['13', '100', '1.1.01', '', '']], array_map('array_values', Query::select($con, self::POSTED, ['57', '57'])));
        $this->assertSame([['1']], $this->rows($con, "SELECT COUNT(*) FROM tesoingresos_det WHERE codigo = '58'"));
    }

    public function test_editar_keeps_the_state_of_the_code(): void
    {
        // Deliberate difference: the legacy update set estado = 'S'.
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '60', 'INACTIVO', status: 'N');

        (new IngresoRecorder($con))->update('60', self::compound(), $this->incomeAudit());

        $this->assertSame([['N', 'ESTAMPILLA']], $this->rows($con, "SELECT estado, nombre FROM tesoingresos WHERE codigo = '60'"));
    }

    public function test_editar_writes_a_new_price_only_when_it_changes(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '60', 'ESTAMPILLA');
        $con->query("INSERT INTO tesoingresos_precios VALUES ('60', 1500, '2025-01-01 08:00:00', 'S')");
        $recorder = new IngresoRecorder($con);

        $recorder->update('60', self::compound(), $this->incomeAudit());
        $this->assertSame([['1500', '2025-01-01 08:00:00', 'S']], $this->rows($con, 'SELECT precio, fecha, estado FROM tesoingresos_precios'));

        $recorder->update('60', self::compound(price: '2000'), $this->incomeAudit());
        $this->assertSame(
            [['1500', '2025-01-01 08:00:00', 'N'], ['2000', '2026-12-21 15:30:00', 'S']],
            $this->rows($con, 'SELECT precio, fecha, estado FROM tesoingresos_precios ORDER BY fecha'),
        );
    }

    public function test_editar_writes_the_sources_of_a_simple_code_only_when_they_change(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '57', 'CONVENIOS', 'S');
        $con->query("INSERT INTO tesoingresos_fuentes (codigo, fuente, estado) VALUES ('57', '1.2.1', 'S')");
        $recorder = new IngresoRecorder($con);

        $recorder->update('57', self::simple(), $this->incomeAudit());
        $this->assertSame([['1', '1.2.1', 'S']], $this->rows($con, 'SELECT id, fuente, estado FROM tesoingresos_fuentes'));

        $recorder->update('57', self::simple(['1.2.1', '9.9']), $this->incomeAudit());
        $this->assertSame([['1.2.1', 'N'], ['1.2.1', 'S'], ['9.9', 'S']], $this->rows($con, 'SELECT fuente, estado FROM tesoingresos_fuentes ORDER BY id'));
    }

    public function test_editar_leaves_the_sources_of_a_compound_code_or_of_one_that_does_not_post_to_the_budget(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '57', 'CONVENIOS', 'S');
        $this->storeIncome($con, '60', 'ESTAMPILLA');
        $con->query("INSERT INTO tesoingresos_fuentes (codigo, fuente, estado) VALUES ('57', '1.2.1', 'S'), ('60', '1.2.1', 'S')");
        $recorder = new IngresoRecorder($con);

        $recorder->update('57', new IngresoForm('CONVENIOS', 'S', true, 'M', 'normal', 'S', true, '0', [new IngresoLinea('13', '100')]), $this->incomeAudit());
        $recorder->update('60', self::compound(), $this->incomeAudit());

        $this->assertSame([['57', '1.2.1', 'S'], ['60', '1.2.1', 'S']], $this->rows($con, 'SELECT codigo, fuente, estado FROM tesoingresos_fuentes ORDER BY id'));
    }

    public function test_editar_can_turn_a_simple_code_into_a_compound_one_but_not_back(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '57', 'CONVENIOS', 'S');
        $this->storeIncome($con, '60', 'ESTAMPILLA');
        $recorder = new IngresoRecorder($con);

        $recorder->update('57', self::compound(), $this->incomeAudit());
        $this->assertSame([['C']], $this->rows($con, "SELECT tipo FROM tesoingresos WHERE codigo = '57'"));

        $this->expectExceptionObject(new InvalidIngreso('Un ingreso compuesto no se puede cambiar a simple.'));
        $recorder->update('60', self::simple(), $this->incomeAudit());
    }

    public function test_editar_audits_only_what_changed_with_the_lines_added_and_removed(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '60', 'ESTAMPILLA');
        $this->storeLine($con, '60', '13', '1.9', percentage: '60', section: '16');
        $con->query("UPDATE tesoingresos SET tipoIngreso = 'normal', gravado = 'S', terceros = 'M'");
        $con->query("INSERT INTO tesoingresos_precios VALUES ('60', 1500, '2025-01-01 08:00:00', 'S')");

        (new IngresoRecorder($con))->update('60', self::compound(name: 'ESTAMPILLA PRO CULTURA'), $this->incomeAudit());

        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true);
        $this->assertSame(['Código|60', 'Nombre|ESTAMPILLA → ESTAMPILLA PRO CULTURA'], $detail['cabecera']);
        $this->assertNotSame([], $detail['detalle']['contenido']);
    }

    public function test_an_unknown_code_is_refused_and_nothing_is_written(): void
    {
        $con = $this->incomeDatabase();

        try {
            (new IngresoRecorder($con))->update('99', self::compound(), $this->incomeAudit());
            $this->fail('An unknown code was saved.');
        } catch (InvalidIngreso $e) {
            $this->assertSame(IngresoRecorder::NOT_FOUND, $e->getMessage());
        }
        $this->assertSame([['0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesoingresos_det), (SELECT COUNT(*) FROM auditoria)'));
    }

    public function test_a_failure_halfway_leaves_the_stored_lines_as_they_were(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '60', 'ESTAMPILLA');
        $this->storeLine($con, '60', '13', '1.9');
        $con->query('ALTER TABLE tesoingresos_fuentes RENAME TO roto');
        $con->query("UPDATE tesoingresos SET tipo = 'S'");

        try {
            (new IngresoRecorder($con))->update('60', self::simple(), $this->incomeAudit());
            $this->fail('The save did not fail.');
        } catch (\Throwable) {
            $this->assertSame([['60', '13', '1.9']], $this->rows($con, 'SELECT codigo, concepto, cuentapres FROM tesoingresos_det'));
        }
    }

    private static function compound(string $name = 'ESTAMPILLA', string $price = '1500'): IngresoForm
    {
        return new IngresoForm($name, 'C', false, 'M', 'normal', 'S', true, $price, [
            new IngresoLinea('13', '60', '1.1.01', 'C-1', '1.2.1', '16'),
            new IngresoLinea('14', '40', '1.9', '', '', '16'),
        ]);
    }

    /**
     * @param  list<string>  $sources
     */
    private static function simple(array $sources = ['1.2.1']): IngresoForm
    {
        return new IngresoForm('CONVENIOS', 'S', false, 'M', 'normal', 'S', true, '0', [new IngresoLinea('13', '100', '1.1.01', 'C-1')], $sources);
    }
}
