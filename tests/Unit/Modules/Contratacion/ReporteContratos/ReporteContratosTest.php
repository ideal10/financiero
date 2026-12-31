<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\ReporteContratos;

use App\Pdf\Issuer;
use Modules\Contratacion\ReporteContratos\AgrupadorContratos;
use Modules\Contratacion\ReporteContratos\AlertaContrato;
use Modules\Contratacion\ReporteContratos\ContratoReportado;
use Modules\Contratacion\ReporteContratos\EstadoContrato;
use Modules\Contratacion\ReporteContratos\FiltrosReporteContratos;
use Modules\Contratacion\ReporteContratos\InvalidReporteContratos;
use Modules\Contratacion\ReporteContratos\RegistroLeido;
use Modules\Contratacion\ReporteContratos\ReporteContratos;
use Modules\Contratacion\ReporteContratos\ReporteContratosPdf;
use Modules\Contratacion\ReporteContratos\ReporteContratosSpreadsheet;
use Modules\Contratacion\ReporteContratos\RpContrato;
use PHPUnit\Framework\TestCase;

/**
 * Las reglas del reporte de contratos sin base de datos: qué es una adición,
 * el estado, las alertas, los filtros, los totales y los archivos.
 */
final class ReporteContratosTest extends TestCase
{
    /**
     * Un registro completo y sin alertas; $datos cambia lo que se prueba.
     *
     * @param  array<string, mixed>  $datos
     */
    private static function registro(int $id, array $datos = []): RegistroLeido
    {
        return new RegistroLeido(...[
            'id' => $id, 'vigencia' => '2026', 'codigo' => (string) $id, 'contrato' => (string) $id, 'fecha' => '2026-01-10', 'cdp' => (string) $id,
            'documento' => '123', 'contratista' => 'JUAN PEREZ', 'objeto' => 'Prestación de servicios', 'valor' => 1000.0, 'inicio' => '2026-02-01',
            'terminacion' => '2026-06-30', 'meses' => '5', 'tipo' => 4, 'supervisor' => '77', 'nombreSupervisor' => 'ANA RUIZ', 'secop' => 'CD 1', ...$datos,
        ]);
    }

    private static function rp(string $numero, float $compromiso, float $obligacion = 0.0, float $pago = 0.0, string $fecha = '2026-01-15', string $documento = '123'): RpContrato
    {
        $rp = new RpContrato('2026', $numero, '1', $fecha, $documento);
        $rp->sumar($compromiso, $obligacion, $pago, '16');

        return $rp;
    }

    /**
     * @param  list<RegistroLeido>  $registros
     * @return list<array{int, list<int>, list<int>}>
     */
    private static function grupos(array $registros): array
    {
        $ids = static fn (array $lista): array => array_map(static fn (RegistroLeido $registro): int => $registro->id, $lista);

        return array_map(static fn (array $grupo): array => [$grupo['principal']->id, $ids($grupo['adiciones']), $ids($grupo['repetidos'])], AgrupadorContratos::agrupar($registros));
    }

    /**
     * @return list<AlertaContrato>
     */
    private static function alertas(ContratoReportado $contrato): array
    {
        return $contrato->alertas();
    }

    public function test_la_adicion_marcada_va_con_su_principal_aunque_este_tambien_sea_una_adicion(): void
    {
        $this->assertSame([[1, [2, 3], []]], self::grupos([
            self::registro(1, ['contrato' => '136']),
            self::registro(2, ['contrato' => '136', 'inicio' => '2026-07-01']),
            self::registro(3, ['contrato' => 'otro', 'inicio' => '2026-08-01', 'esAdicion' => true, 'principal' => 2]),
        ]));
    }

    public function test_reconoce_las_adiciones_sin_marcar_por_el_numero_y_el_contratista(): void
    {
        $this->assertSame([[1, [2, 3], []], [4, [], []]], self::grupos([
            self::registro(3, ['contrato' => 'adición al contrato 045', 'inicio' => '2026-08-01']),
            self::registro(2, ['contrato' => '45', 'inicio' => '2026-07-01']),
            self::registro(1, ['contrato' => '045']),
            self::registro(4, ['contrato' => '045', 'documento' => '999', 'inicio' => '2026-09-01']),
        ]), 'El mismo número con otro contratista es otro contrato si no dice ser una adición.');
    }

    public function test_una_adicion_con_la_cedula_mal_escrita_va_con_el_unico_contrato_de_su_numero(): void
    {
        $adicion = self::registro(2, ['contrato' => '072', 'documento' => '1234', 'objeto' => '"ADICION No. 1 AL CONTRATO 072', 'inicio' => '2026-07-01']);
        $contrato = self::registro(1, ['contrato' => '072']);

        $this->assertSame([[1, [2], []]], self::grupos([$contrato, $adicion]));
        $this->assertCount(3, self::grupos([$contrato, $adicion, self::registro(3, ['contrato' => '072', 'documento' => '555'])]), 'Con dos contratos posibles no adivina.');
        $this->assertSame([[2, [], []]], self::grupos([$adicion]));
    }

    public function test_el_mismo_cdp_registrado_dos_veces_es_un_registro_repetido(): void
    {
        $this->assertSame([[1, [], [2]]], self::grupos([self::registro(1, ['contrato' => '087']), self::registro(2, ['contrato' => '087', 'cdp' => '1', 'inicio' => '2026-02-02'])]));
    }

    public function test_los_actos_sin_numero_no_se_juntan_y_otra_vigencia_es_otro_contrato(): void
    {
        $this->assertCount(4, self::grupos([
            self::registro(1, ['contrato' => '']), self::registro(2, ['contrato' => '']),
            self::registro(3, ['contrato' => '7']), self::registro(4, ['contrato' => '7', 'vigencia' => '2025']),
        ]));
        $this->assertSame(['2026|7' => true], AgrupadorContratos::numerosRepetidos(AgrupadorContratos::agrupar([
            self::registro(1, ['contrato' => '']), self::registro(2, ['contrato' => '']), self::registro(3, ['contrato' => '7']), self::registro(4, ['contrato' => '007', 'documento' => '9']),
        ])));
    }

    public function test_el_estado_es_el_de_la_fecha_de_corte(): void
    {
        $estado = static fn (string $corte, float $saldo = 1.0, bool $rp = true): EstadoContrato => EstadoContrato::en($corte, $rp, '2026-02-01', '2026-06-30', $saldo);

        $this->assertSame(EstadoContrato::SinRp, $estado('2026-03-01', rp: false));
        $this->assertSame(EstadoContrato::SinIniciar, $estado('2026-01-31'));
        $this->assertSame(EstadoContrato::EnEjecucion, $estado('2026-05-30'));
        $this->assertSame(EstadoContrato::PorVencer, $estado('2026-05-31'), 'Faltan 30 días.');
        $this->assertSame(EstadoContrato::PorVencer, $estado('2026-06-30'), 'El último día aún corre.');
        $this->assertSame(EstadoContrato::TerminadoConSaldo, $estado('2026-07-01'));
        $this->assertSame(EstadoContrato::Terminado, $estado('2026-07-01', 0.0));
        $this->assertSame(EstadoContrato::EnEjecucion, EstadoContrato::en('2026-07-01', true, '', '', 1.0));
    }

    public function test_las_cifras_suman_las_adiciones_y_los_rp(): void
    {
        $contrato = new ContratoReportado(
            self::registro(1),
            [self::registro(2, ['valor' => 400.0, 'inicio' => '2026-07-01', 'terminacion' => '2026-08-31', 'esAdicion' => true])],
            [self::registro(3)],
            [self::rp('1', 1000, 600, 500), self::rp('2', 400)],
            '2026-05-16',
        );

        $this->assertSame(['valor' => 1000.0, 'adiciones' => 400.0, 'total' => 1400.0, 'compromiso' => 1400.0, 'obligacion' => 600.0, 'saldo' => 800.0, 'pago' => 500.0, 'por_pagar' => 100.0], $contrato->cifras());
        $this->assertSame('2026-08-31', $contrato->terminacion());
        $this->assertSame([42.9, 49.5], [$contrato->porcentajeEjecutado(), $contrato->porcentajePlazo()]);
        $this->assertSame([AlertaContrato::RegistroRepetido], self::alertas($contrato));
        $this->assertSame(['Contrato', 'Adición', 'Repetido, no suma'], array_column($contrato->toArray()['registros'], 'clase'));
    }

    public function test_un_contrato_en_orden_no_tiene_alertas_y_cada_falla_da_la_suya(): void
    {
        $contrato = static fn (array $datos = [], array $adiciones = [], ?array $rps = null): ContratoReportado => new ContratoReportado(self::registro(1, $datos), $adiciones, [], $rps ?? [self::rp('1', 1000)], '2026-05-16');

        $this->assertSame([], self::alertas($contrato()));
        $this->assertSame([], self::alertas($contrato(['valor' => 1000.9])), 'Un peso de redondeo no avisa.');
        $this->assertSame([AlertaContrato::ValorDistinto], self::alertas($contrato(['valor' => 1200.0])));
        $this->assertSame([AlertaContrato::InicioAntesDelRp], self::alertas($contrato(['inicio' => '2026-01-14'])));
        $this->assertSame([AlertaContrato::ContratistaDistinto], self::alertas($contrato(['documento' => '1234'])));
        $this->assertSame([AlertaContrato::FechasInvertidas], self::alertas($contrato(['terminacion' => '2026-01-31'])));
        $this->assertSame([AlertaContrato::OtraVigencia], self::alertas($contrato(['terminacion' => '2027-01-01'])));
        $this->assertSame([AlertaContrato::SinSupervisor, AlertaContrato::SinSecop], self::alertas($contrato(['supervisor' => '', 'secop' => ''])));
        $this->assertSame([], self::alertas($contrato(['secop' => '', 'esReserva' => true])));
        $this->assertSame([AlertaContrato::AdicionSinPrincipal], self::alertas($contrato(['objeto' => 'ADICION 1 AL CONTRATO 5'])));
        $adicion = static fn (float $valor, bool $marcada = true): array => [self::registro(2, ['valor' => $valor, 'esAdicion' => $marcada])];
        $this->assertSame([], self::alertas($contrato([], $adicion(500), [self::rp('1', 1500)])), 'Hasta el 50 % se puede.');
        $this->assertSame([AlertaContrato::AdicionMayor], self::alertas($contrato([], $adicion(502), [self::rp('1', 1502)])));
        $this->assertSame([AlertaContrato::AdicionSinMarcar], self::alertas($contrato([], $adicion(500, false), [self::rp('1', 1500)])));
        $this->assertSame([AlertaContrato::NumeroRepetido], self::alertas(new ContratoReportado(self::registro(1), [], [], [self::rp('1', 1000)], '2026-05-16', true)));
        $this->assertSame([], self::alertas($contrato(['contrato' => '', 'tipoDocumento' => 2, 'supervisor' => '', 'secop' => '', 'documento' => '9'])), 'A un acto no se le piden los datos de un contrato.');
        foreach (AlertaContrato::cases() as $alerta) {
            $this->assertNotSame('', $alerta->explicacion());
        }
    }

    public function test_los_filtros(): void
    {
        $contrato = new ContratoReportado(self::registro(1, ['contrato' => '045', 'contratista' => 'MARÍA PEÑA', 'cdp' => '88', 'modalidad' => '12']), [], [], [self::rp('301', 1000)], '2026-05-16');
        $admite = static fn (array $filtros): bool => FiltrosReporteContratos::desde($filtros + ['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-05-16'])->admite($contrato);

        $this->assertTrue($admite([]));
        foreach (['45', '045', 'maria pena', 'PRESTACION', 'cdp 88', 'rp 301', 'cd 1'] as $texto) {
            $this->assertTrue($admite(['texto' => $texto]), $texto);
        }
        $this->assertFalse($admite(['texto' => 'maria gomez']));
        $this->assertTrue($admite(['tipo' => ['3', '4'], 'modalidad' => ['12'], 'estado' => ['En ejecución'], 'supervisor' => ['77'], 'dependencia' => ['16']]));
        foreach (['tipo' => '1', 'modalidad' => '13', 'estado' => 'Terminado', 'supervisor' => '7', 'dependencia' => '17', 'alerta' => 'Sin supervisor'] as $lista => $valor) {
            $this->assertFalse($admite([$lista => [$valor]]), $lista);
        }
        $this->assertFalse($admite(['clase' => 'actos']));
        $this->assertFalse($admite(['fecha_inicial' => '2026-01-11']));
        $this->assertSame('Todos · Búsqueda: x · Tipo: Obra', FiltrosReporteContratos::desde(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-01-02', 'clase' => 'todos', 'texto' => 'x', 'tipo' => ['1']])->descripcion(['tipo' => ['1' => 'Obra']]));
    }

    public function test_rechaza_las_fechas_que_no_sirven(): void
    {
        foreach ([['2026-02-30', '2026-03-01', 'fecha_inicial'], ['2026-02-01', '', 'fecha_final'], ['2026-02-02', '2026-02-01', 'fecha_final']] as [$inicial, $final, $campo]) {
            try {
                FiltrosReporteContratos::desde(['fecha_inicial' => $inicial, 'fecha_final' => $final]);
                $this->fail('Debió rechazar '.$inicial.' a '.$final);
            } catch (InvalidReporteContratos $error) {
                $this->assertSame([$campo], array_keys($error->errors));
            }
        }
    }

    private static function reporte(): ReporteContratos
    {
        return new ReporteContratos(FiltrosReporteContratos::desde(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-05-16']), [
            new ContratoReportado(self::registro(1), [self::registro(5, ['valor' => 400.0, 'terminacion' => '2026-08-31'])], [], [self::rp('1', 1400, 600, 500)], '2026-05-16'),
            new ContratoReportado(self::registro(2, ['tipo' => 1, 'valor' => 5000.0, 'documento' => '900', 'contratista' => 'OBRAS SAS', 'nombreModalidad' => 'Licitacion']), [], [], [], '2026-05-16'),
            new ContratoReportado(self::registro(3), [], [], [self::rp('3', 1000)], '2026-05-16'),
        ]);
    }

    public function test_resume_por_contratista_por_tipo_y_por_mes(): void
    {
        $reporte = self::reporte();

        $this->assertSame([7400.0, 2400.0], [$reporte->totales()['total'], $reporte->totales()['compromiso']]);
        $this->assertSame([['900', 1, 5000.0], ['123', 2, 2400.0]], array_map(static fn (array $fila): array => [$fila['documento'], $fila['contratos'], $fila['total']], $reporte->contratistas()));
        $this->assertSame(['Sin RP' => 1, 'En ejecución' => 2], $reporte->conteos()['estados']);
        $this->assertSame([['Adición sin marcar', 1]], array_map(static fn (array $fila): array => [$fila['nombre'], $fila['cantidad']], $reporte->conteos()['alertas']));
        $graficas = $reporte->graficas();
        $this->assertSame(['Obra', 'Prestacion de servicios profesionales'], array_column($graficas['tipos'], 'nombre'));
        $this->assertSame(['Licitacion', 'Sin modalidad'], array_column($graficas['modalidades'], 'nombre'));
        $this->assertSame([['mes' => '02/2026', 'inician' => 3, 'terminan' => 0], ['mes' => '06/2026', 'inician' => 0, 'terminan' => 2], ['mes' => '08/2026', 'inician' => 0, 'terminan' => 1]], $graficas['meses']);
    }

    public function test_cada_conteo_mira_los_demas_filtros_y_no_el_suyo(): void
    {
        $admitidos = self::reporte()->contratos;
        $filtros = FiltrosReporteContratos::desde(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-05-16', 'estado' => ['Sin RP']]);
        $reporte = new ReporteContratos($filtros, array_values(array_filter($admitidos, $filtros->admite(...))), [], $admitidos);

        $this->assertCount(1, $reporte->contratos);
        $this->assertSame(['Sin RP' => 1, 'En ejecución' => 2], $reporte->conteos()['estados'], 'Los otros estados siguen a la vista.');
        $this->assertSame([], $reporte->conteos()['alertas'], 'Las alertas son las de los contratos sin RP.');
    }

    public function test_el_pdf_y_el_excel_se_arman_y_el_total_no_suma_las_adiciones_dos_veces(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');
        $this->assertStringStartsWith('%PDF', (new ReporteContratosPdf($issuer, self::reporte()))->build()->render()->Output('', 'S'));

        $hoja = (new ReporteContratosSpreadsheet($issuer, self::reporte(), '22/12/2026 10:00'))->build()->getActiveSheet();
        $filas = [];
        foreach ($hoja->getRowIterator() as $fila) {
            $indice = $fila->getRowIndex();
            $filas[] = array_map(static fn (string $columna): string => (string) $hoja->getCell($columna.$indice)->getValue(), ['A', 'B', 'O', 'P', 'Q', 'R', 'S', 'T', 'U']);
        }
        $this->assertContains(['Contrato', '1', '1', 'En ejecución', 'Adición sin marcar', '1000', '400', '1400', '1400'], $filas);
        $this->assertContains(['Adición', '5', '', '', 'Adición sin marcar', '', '400', '', ''], $filas);
        $this->assertContains(['TOTAL', '', '', '', '', '7000', '400', '7400', '2400'], $filas);
        $this->assertSame('reporte-contratos-2026-01-01-a-2026-05-16.xlsx', self::reporte()->nombreArchivo('xlsx'));
    }

    public function test_el_plazo_se_lee_en_meses_y_dias(): void
    {
        $plazo = static fn (string $meses, int $dias): string => self::registro(1, ['meses' => $meses, 'dias' => $dias])->plazo();

        $this->assertSame(['1 mes 10 días', '4,5 meses', '1 día', ''], [$plazo('1', 10), $plazo('4.5', 0), $plazo('', 1), $plazo('0', 0)]);
    }
}
