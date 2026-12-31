<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\ReporteContratos;

use App\Pdf\Issuer;
use Modules\Contratacion\ReporteContratos\ContratoReportado;
use Modules\Contratacion\ReporteContratos\ContratoSgp;
use Modules\Contratacion\ReporteContratos\FiltrosReporteContratos;
use Modules\Contratacion\ReporteContratos\RegistroLeido;
use Modules\Contratacion\ReporteContratos\ReporteContratos;
use Modules\Contratacion\ReporteContratos\ReporteContratosSgp;
use Modules\Contratacion\ReporteContratos\ReporteContratosSgpPdf;
use Modules\Contratacion\ReporteContratos\ReporteContratosSgpSpreadsheet;
use Modules\Contratacion\ReporteContratos\RpContrato;
use PHPUnit\Framework\TestCase;

/** La sección SGP del reporte: qué contratos entran, con cuánto y qué se revisa. */
final class ReporteContratosSgpTest extends TestCase
{
    private const string EDUCACION = '1.2.4.1.03';

    private const string PROPOSITO = '1.2.4.3.03';

    private const string BALANCE = '1.3.3.8.01';

    private const string PROPIOS = '1.2.1.0.00';

    /**
     * @param  array<string, array{float, float, float}>  $fuentes  comprometido, ejecutado y pagado por fuente; vacío, sin RP
     */
    private static function contrato(int $id, array $fuentes, string $terminacion = '2026-12-31'): ContratoReportado
    {
        $registro = new RegistroLeido(...[
            'id' => $id, 'vigencia' => '2026', 'codigo' => (string) $id, 'contrato' => (string) $id, 'fecha' => '2026-01-10', 'cdp' => (string) $id, 'documento' => '123', 'contratista' => 'JUAN PEREZ',
            'objeto' => 'Transporte escolar', 'valor' => 1000.0, 'inicio' => '2026-02-01', 'terminacion' => $terminacion, 'meses' => '5', 'tipo' => 4, 'supervisor' => '77', 'nombreSupervisor' => 'ANA RUIZ', 'secop' => 'CD 1',
        ]);
        $rp = new RpContrato('2026', (string) $id, (string) $id, '2026-01-15', '123');
        foreach ($fuentes as $fuente => [$compromiso, $obligacion, $pago]) {
            $rp->sumar($compromiso, $obligacion, $pago, '16', $fuente);
        }

        return new ContratoReportado($registro, [], [], $fuentes === [] ? [] : [$rp], '2026-06-30');
    }

    /**
     * @param  array<string, list<string>>  $filtros
     */
    private static function sgp(array $filtros = []): ReporteContratosSgp
    {
        return new ReporteContratosSgp(new ReporteContratos(FiltrosReporteContratos::desde($filtros + ['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-06-30']), [
            self::contrato(1, [self::PROPOSITO => [600.0, 300.0, 200.0], self::PROPIOS => [400.0, 100.0, 0.0]]),
            self::contrato(2, [self::PROPOSITO => [500.0, 200.0, 200.0], self::EDUCACION => [500.0, 500.0, 500.0]], '2026-05-31'),
            self::contrato(3, [self::PROPIOS => [1000.0, 0.0, 0.0]]),
            self::contrato(4, []),
            self::contrato(5, [self::BALANCE => [50.0, 0.0, 0.0], self::EDUCACION => [0.0, 0.0, 0.0]]),
        ]), [self::PROPOSITO => 'Propósito general libre inversión']);
    }

    /**
     * @return list<int>
     */
    private static function ids(ReporteContratosSgp $sgp): array
    {
        return array_map(static fn (ContratoSgp $contrato): int => $contrato->contrato->principal->id, $sgp->contratos);
    }

    public function test_entran_los_contratos_con_sgp_y_solo_con_lo_del_sgp(): void
    {
        $sgp = self::sgp();

        $this->assertSame([1, 2, 5], self::ids($sgp));
        $this->assertSame(['compromiso' => 1650.0, 'obligacion' => 1000.0, 'saldo' => 650.0, 'pago' => 900.0, 'por_pagar' => 100.0], $sgp->totales());
        $this->assertSame([60.0, 100.0, 100.0], array_map(static fn (ContratoSgp $contrato): ?float => $contrato->parte(), $sgp->contratos));
        $this->assertSame([self::BALANCE], array_column($sgp->contratos[2]->toArray()['fuentes'], 'codigo'), 'Una fuente reversada del todo no sale.');
        $this->assertSame(1, $sgp->sinRp(), 'Sin RP no se sabe la fuente.');
    }

    public function test_los_filtros_dejan_solo_las_cifras_de_esa_fuente(): void
    {
        $educacion = self::sgp(['participacion' => ['educacion']]);
        $this->assertSame([2], self::ids($educacion));
        $this->assertSame([500.0, 50.0], [$educacion->totales()['compromiso'], $educacion->contratos[0]->parte()]);
        $this->assertSame([5], self::ids(self::sgp(['recurso' => ['B']])));
        $this->assertSame([], self::ids(self::sgp(['participacion' => ['educacion'], 'recurso' => ['B']])));
        $this->assertSame(0.0, self::sgp(['participacion' => ['salud']])->totales()['compromiso']);
        $this->assertSame([self::EDUCACION, self::PROPOSITO], array_column(((array) $educacion->toArray()['fuentes'])[2], 'codigo'), 'La ventana del contrato muestra todas las suyas.');
        $this->assertCount(5, self::sgp(['participacion' => ['educacion']])->reporte->contratos, 'Los demás datos no se filtran.');
    }

    public function test_que_se_revisa_y_los_conteos_no_miran_la_alerta_elegida(): void
    {
        $alertas = static fn (ReporteContratosSgp $sgp): array => array_map(static fn (ContratoSgp $contrato): array => $contrato->toArray()['alertas'], $sgp->contratos);
        $this->assertSame([['También con otras fuentes'], ['Varias participaciones', 'Terminado con saldo del SGP'], []], $alertas(self::sgp()));
        $this->assertSame([['Varias participaciones', 'Terminado con saldo del SGP']], $alertas(self::sgp(['participacion' => ['educacion']])), 'Miran todas sus fuentes, no solo la filtrada.');

        $filtrado = self::sgp(['alerta_sgp' => ['Varias participaciones']]);
        $this->assertSame([2], self::ids($filtrado));
        $this->assertSame(['Varias participaciones' => 1, 'También con otras fuentes' => 1, 'Terminado con saldo del SGP' => 1], array_column($filtrado->conteos(), 'cantidad', 'nombre'));
    }

    public function test_agrupa_por_participacion_y_fuente(): void
    {
        $filas = self::sgp()->participaciones();

        $this->assertSame([['Educación', 1, 500.0], ['Propósito general', 3, 1150.0]], array_map(static fn (array $fila): array => [$fila['nombre'], $fila['contratos'], $fila['compromiso']], $filas));
        $this->assertSame([[self::PROPOSITO, 'De la vigencia', 2, 1100.0], [self::BALANCE, 'Del balance', 1, 50.0]], array_map(static fn (array $fuente): array => [$fuente['codigo'], $fuente['recurso'], $fuente['contratos'], $fuente['compromiso']], $filas[1]['fuentes']));
        $this->assertSame([], self::sgp(['participacion' => ['salud']])->participaciones());
    }

    public function test_el_pdf_y_el_excel_llevan_una_fila_por_contrato_y_fuente(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');
        $sgp = self::sgp(['participacion' => ['educacion', 'proposito-general']]);
        $this->assertStringStartsWith('%PDF', (new ReporteContratosSgpPdf($issuer, $sgp))->build()->render()->Output('', 'S'));

        $hoja = (new ReporteContratosSgpSpreadsheet($issuer, $sgp, '31/12/2026 10:00'))->build()->getActiveSheet();
        $filas = [];
        foreach ($hoja->getRowIterator() as $fila) {
            $indice = $fila->getRowIndex();
            $filas[] = array_map(static fn (string $columna): string => (string) $hoja->getCell($columna.$indice)->getValue(), ['A', 'K', 'M', 'P', 'Q', 'R', 'S', 'T']);
        }
        $this->assertContains(['1', 'Propósito general', self::PROPOSITO, '600', '300', '300', '200', '100'], $filas);
        $this->assertContains(['2', 'Educación', self::EDUCACION, '500', '500', '0', '500', '0'], $filas);
        $this->assertContains(['TOTAL', '', '', '1650', '1000', '650', '900', '100'], $filas);
        $this->assertSame('Contratos · Participación: Educación, Propósito general', $sgp->descripcion());
        $this->assertSame('contratos-sgp-2026-01-01-a-2026-06-30.xlsx', $sgp->nombreArchivo('xlsx'));
    }
}
