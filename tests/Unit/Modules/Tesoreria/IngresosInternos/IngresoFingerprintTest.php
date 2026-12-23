<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\IngresosInternos;

use Modules\Tesoreria\IngresosInternos\IngresoFingerprint;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IngresoFingerprintTest extends TestCase
{
    use LiquidacionTables;

    /**
     * @param  list<string>  $changed
     */
    #[DataProvider('changes')]
    public function test_only_the_incomes_whose_parameters_changed_get_another_fingerprint(string $sql, array $changed): void
    {
        $con = $this->settlementDatabase();
        $before = $this->fingerprints();

        $con->query($sql);

        $this->assertSame($changed, array_map(strval(...), array_keys(array_diff_assoc($this->fingerprints(), $before))));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function changes(): iterable
    {
        yield 'la causación' => ["UPDATE tesoingresos SET gravado = 'S' WHERE codigo = '14'", ['14']];
        yield 'el rubro' => ["UPDATE tesoingresos_det SET cuentapres = '1.1.02.04' WHERE codigo = '13'", ['13']];
        yield 'el reparto' => ["UPDATE tesoingresos_det SET porcentaje = '50' WHERE codigo = '16'", ['16']];
        yield 'una fuente' => ["UPDATE tesoingresos_fuentes SET estado = 'N' WHERE codigo = '13'", ['13']];
        yield 'las cuentas de un concepto, en los ingresos que lo usan' => ["UPDATE conceptoscontables_det SET cuenta = '1399' WHERE codigo = '102' AND cuenta = '1306'", ['13', '16']];
        yield 'las cuentas de un concepto de otro módulo' => ["INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra) VALUES ('102', 'C', 'N', '1', '01', 'S', 'N', 'S', '3', '2026-01-01', '', '')", []];
    }

    public function test_saving_the_income_again_without_changes_keeps_the_fingerprint(): void
    {
        $con = $this->settlementDatabase();
        $before = $this->fingerprints();

        // Como guarda la pantalla: borra las líneas y las vuelve a escribir.
        $con->query("CREATE TEMPORARY TABLE copia AS SELECT * FROM tesoingresos_det WHERE codigo = '16'");
        $con->query("DELETE FROM tesoingresos_det WHERE codigo = '16'");
        $con->query('INSERT INTO tesoingresos_det SELECT id_det + 100, codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente, seccion FROM copia');

        $this->assertSame($before, $this->fingerprints());
    }

    public function test_without_incomes_there_is_nothing_to_read(): void
    {
        $this->settlementDatabase();

        $this->assertSame([], (new IngresoFingerprint($this->throwawayConnection()))->incomes([]));
    }

    /**
     * @return array<string, string>
     */
    private function fingerprints(): array
    {
        return array_column((new IngresoFingerprint($this->throwawayConnection()))->incomes($this->catalog()->incomes()), 'fingerprint', 'code');
    }
}
