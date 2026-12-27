<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use InvalidArgumentException;
use Modules\Tesoreria\Egreso\EgresoParcial;
use Modules\Tesoreria\Egreso\PagosSql;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * Lo que leen los reportes. La orden 1 (dos rubros de 600 y 400) tiene dos
 * pagos parciales, uno anulado y falta una parte; la 2 se pagó con un egreso
 * antiguo, sin detalle; la 3 no se ha pagado.
 */
final class PagosSqlTest extends TestCase
{
    use PagoTables;
    use ThrowawayDatabase;

    private mysqli $base;

    protected function setUp(): void
    {
        $this->base = $this->throwawayDatabase();
        $this->createPagoTables($this->base);
        foreach ([
            'CREATE TABLE tesoordenpago (id_orden DOUBLE, valorpagar DOUBLE, valorretenciones DOUBLE)',
            'CREATE TABLE tesoordenpago_det (id_det FLOAT, id_orden FLOAT, valor DOUBLE, tipo_mov VARCHAR(3))',
            'CREATE TABLE tesoegresos (id_egreso DOUBLE, id_orden DOUBLE, fecha DATE, estado VARCHAR(1), tipo_mov VARCHAR(3), valortotal DOUBLE, valorpago DOUBLE)',
            'INSERT INTO tesoordenpago VALUES (1, 1000, 100), (2, 500, 50), (3, 300, 0)',
            "INSERT INTO tesoordenpago_det VALUES (11, 1, 600, '201'), (12, 1, 400, '201'), (21, 2, 500, '201'), (31, 3, 300, '201')",
            "INSERT INTO tesoegresos VALUES (5, 1, '2026-01-10', 'S', '201', 300, 270), (6, 1, '2026-02-10', 'S', '201', 200, 180), (7, 1, '2026-02-11', 'N', '201', 500, 450), (8, 2, '2026-02-12', 'S', '201', 500, 450)",
            'INSERT INTO tesoegresos_det VALUES (5, 11, 1, 300, 30, 270), (5, 12, 1, 0, 0, 0), (6, 11, 1, 50, 5, 45), (6, 12, 1, 150, 15, 135), (7, 11, 1, 250, 25, 225), (7, 12, 1, 250, 25, 225)',
        ] as $sql) {
            $this->base->query($sql);
        }
    }

    /** @return list<float> */
    private function values(string $sql): array
    {
        return array_map(static fn (array $row): float => (float) $row[0], $this->base->query($sql)->fetch_all());
    }

    public function test_cada_egreso_paga_lo_suyo_y_uno_sin_detalle_la_orden_completa(): void
    {
        $this->assertSame([300.0, 200.0, 500.0], $this->values('SELECT SUM('.PagosSql::rubro('e', 'd').") FROM tesoegresos e JOIN tesoordenpago_det d ON d.id_orden = e.id_orden WHERE e.estado = 'S' GROUP BY e.id_egreso ORDER BY e.id_egreso"));
    }

    public function test_el_saldo_no_cuenta_los_anulados_y_se_puede_cortar_a_una_fecha(): void
    {
        $this->assertSame([500.0, 0.0, 300.0], $this->values('SELECT '.PagosSql::saldo('o').' FROM tesoordenpago o ORDER BY o.id_orden'));
        $this->assertSame([700.0, 500.0, 300.0], $this->values('SELECT '.PagosSql::saldo('o', '2026-01-31').' FROM tesoordenpago o ORDER BY o.id_orden'));
        $this->assertSame([450.0, 0.0, 300.0], $this->values('SELECT '.PagosSql::saldoNeto('o').' FROM tesoordenpago o ORDER BY o.id_orden'));
        $this->assertSame([250.0, 250.0, 0.0, 300.0], $this->values('SELECT '.PagosSql::pendienteRubro('d', '2026-01-01', '2026-12-31').' FROM tesoordenpago_det d ORDER BY d.id_det'));
        $this->assertSame([1.0, 0.0, 0.0], $this->values('SELECT '.PagosSql::pagadaPorPartes('o').' FROM tesoordenpago o ORDER BY o.id_orden'));
    }

    public function test_uno_por_orden_deja_el_ultimo_vigente_y_los_anteriores_sin_detalle(): void
    {
        $this->base->query("INSERT INTO tesoegresos VALUES (9, 2, '2026-02-13', 'S', '201', 500, 450)");

        $this->assertSame([6.0, 8.0, 9.0], $this->values('SELECT e.id_egreso FROM tesoegresos e WHERE '.PagosSql::unoPorOrden('e').' ORDER BY e.id_egreso'));
    }

    public function test_solo_un_pago_por_partes_no_se_puede_reflejar(): void
    {
        $this->base->query("INSERT INTO tesoegresos VALUES (10, 3, '2026-02-13', 'S', '201', 300, 300)");
        $this->base->query('INSERT INTO tesoegresos_det VALUES (10, 31, 3, 300, 0, 300)');

        $this->assertSame([true, false, false], array_map(fn (int $payment): bool => EgresoParcial::is($this->base, $payment), [5, 8, 10]));
    }

    /** @return array<string, array{callable(): string}> */
    public static function unsafe(): array
    {
        return [
            'alias' => [static fn (): string => PagosSql::rubro('e', 'd; DROP')],
            'salto de línea' => [static fn (): string => PagosSql::saldo("o\n")],
            'fecha' => [static fn (): string => PagosSql::saldo('o', "2026-01-01' OR 1=1")],
            'rango' => [static fn (): string => PagosSql::pendienteRubro('d', '', '2026-01-01')],
        ];
    }

    #[DataProvider('unsafe')]
    public function test_solo_recibe_alias_y_fechas(callable $sql): void
    {
        $this->expectException(InvalidArgumentException::class);

        $sql();
    }
}
