<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ConstitucionCierre;

use App\Pdf\Issuer;
use Modules\Presupuesto\ConstitucionCierre\ConstitucionPdf;
use Modules\Presupuesto\ConstitucionCierre\ConstitucionRecorder;
use Modules\Presupuesto\ConstitucionCierre\ConstitucionRepository;
use Modules\Presupuesto\ConstitucionCierre\ConstitucionSpreadsheet;
use Modules\Presupuesto\ConstitucionCierre\InvalidConstitucion;
use Modules\Presupuesto\ConstitucionCierre\SaldosCierreQuery;
use Modules\Presupuesto\ConstitucionCierre\TipoConstitucion;
use PHPUnit\Framework\TestCase;

/**
 * Constituir, buscar, imprimir y anular (ver ConstitucionDatabase).
 */
final class ConstitucionRecorderTest extends TestCase
{
    use ConstitucionDatabase;

    protected function setUp(): void
    {
        $this->constitucionDatabase();
    }

    public function test_guarda_las_lineas_elegidas_y_la_auditoria(): void
    {
        $lineas = array_slice($this->lineas(TipoConstitucion::Reservas), 0, 2);
        $id = (new ConstitucionRecorder($this->db))->constituir(self::nueva(TipoConstitucion::Reservas, $lineas), self::auditoria());

        $repositorio = new ConstitucionRepository($this->db);
        $guardada = $repositorio->buscarPorId(TipoConstitucion::Reservas, $id);
        $this->assertNotNull($guardada);
        $this->assertSame([1, '2025', 750.0, 'Decreto 004 del 15/01/2026', 'ANA RUIZ', false], [$guardada->consecutivo, $guardada->vigencia(), $guardada->valor, $guardada->acto(), $guardada->usuario, $guardada->anulada]);
        $this->assertSame([450.0, 300.0], array_column($guardada->lineas, 'valor'));
        $this->assertSame($lineas[0]->con('Fuerza mayor en la obra')->toArray(), $guardada->lineas[0]->toArray(), 'La línea se lee como se constituyó.');
        $this->assertSame(['clase' => ['Funcionamiento' => 750.0], 'fuente' => ['1.2.1' => 750.0]], $guardada->resumen());
        $this->assertNull($repositorio->buscarPorId(TipoConstitucion::CuentasPorPagar, $id), 'Una reserva no se abre como cuenta por pagar.');

        $auditoria = $this->db->table('auditoria')->first();
        $this->assertSame(['crear', '2025-1', 'Constitución de reservas de apropiación'], [$auditoria->accion, $auditoria->consecutivo, $auditoria->nombre_funcion]);
        $detalle = json_decode((string) $auditoria->detalle, true);
        $this->assertContains('Valor|750.00', $detalle['cabecera']);
        $this->assertSame(['1|2.1.1.01-1.2.1|450.00', '1|2.1.1.02-1.2.1|300.00'], $detalle['detalle']['contenido']);
    }

    public function test_lo_constituido_no_se_ofrece_otra_vez_y_lo_demas_si(): void
    {
        $recorder = new ConstitucionRecorder($this->db);
        [$primera, $segunda] = $this->lineas(TipoConstitucion::CuentasPorPagar);
        $repetida = self::nueva(TipoConstitucion::CuentasPorPagar, [$primera]);
        $recorder->constituir($repetida, self::auditoria());

        $saldos = (new SaldosCierreQuery($this->db))->saldos(TipoConstitucion::CuentasPorPagar, '2025');
        $this->assertSame(['5'], array_column($saldos['lineas'], 'rp'));
        $this->assertSame(['cantidad' => 1, 'valor' => 150.0], $saldos['constituidas']);

        try {
            $recorder->constituir($repetida, self::auditoria());
            $this->fail('Constituyó dos veces el mismo saldo.');
        } catch (InvalidConstitucion $error) {
            $this->assertStringContainsString('Los saldos cambiaron', $error->getMessage());
        }
        $id = $recorder->constituir(self::nueva(TipoConstitucion::CuentasPorPagar, [$segunda]), self::auditoria());
        $this->assertSame(2, (new ConstitucionRepository($this->db))->buscarPorId(TipoConstitucion::CuentasPorPagar, $id)?->consecutivo);
    }

    /**
     * Entre abrir la pantalla y guardar, se pagó parte del RP 2.
     */
    public function test_no_guarda_si_un_saldo_cambio(): void
    {
        $nueva = self::nueva(TipoConstitucion::CuentasPorPagar, $this->lineas(TipoConstitucion::CuentasPorPagar));
        $this->db->table('tesoegresosnomina_det')->where('tipo', 'SR')->update(['valordevengado' => 500]);

        try {
            (new ConstitucionRecorder($this->db))->constituir($nueva, self::auditoria());
            $this->fail('Guardó un total que ya no es.');
        } catch (InvalidConstitucion) {
            $this->assertSame([0, 0], [$this->db->table('ccpet_cierre_constitucion')->count(), $this->db->table('auditoria')->count()]);
        }
    }

    public function test_anular_pide_motivo_libera_los_saldos_y_queda_en_la_auditoria(): void
    {
        $recorder = new ConstitucionRecorder($this->db);
        $id = $recorder->constituir(self::nueva(TipoConstitucion::CuentasPorPagar, $this->lineas(TipoConstitucion::CuentasPorPagar)), self::auditoria());
        $rechazo = function (string $motivo) use ($recorder, $id): string {
            try {
                $recorder->anular(TipoConstitucion::CuentasPorPagar, $id, $motivo, self::auditoria());

                return '';
            } catch (InvalidConstitucion $error) {
                return $error->getMessage();
            }
        };

        $this->assertStringContainsString('Escriba el motivo', $rechazo('corto'));
        $this->assertSame('', $rechazo('El decreto tenía otro valor'));
        $this->assertStringContainsString('ya está anulada', $rechazo('El decreto tenía otro valor'));

        $this->assertCount(2, $this->lineas(TipoConstitucion::CuentasPorPagar));
        $anulada = (new ConstitucionRepository($this->db))->buscarPorId(TipoConstitucion::CuentasPorPagar, $id);
        $this->assertSame([true, 'El decreto tenía otro valor', 2], [$anulada?->anulada, $anulada?->motivoAnulacion, count($anulada->lineas ?? [])]);
        $auditoria = $this->db->table('auditoria')->orderByDesc('id')->first();
        $this->assertSame('anular', $auditoria->accion);
        $cabecera = json_decode((string) $auditoria->detalle, true)['cabecera'];
        $this->assertContains('Estado|Activa → Anulada', $cabecera);
        $this->assertContains('Motivo de la anulación|El decreto tenía otro valor', $cabecera);
    }

    public function test_busca_por_vigencia_estado_y_texto_y_propone_los_ultimos_firmantes(): void
    {
        $repositorio = new ConstitucionRepository($this->db);
        $this->assertSame('Jefe de presupuesto', $repositorio->firmantes(TipoConstitucion::Reservas)['responsable_cargo']);
        (new ConstitucionRecorder($this->db))->constituir(self::nueva(TipoConstitucion::Reservas, $this->lineas(TipoConstitucion::Reservas)), self::auditoria());

        $cuantas = static fn (string $vigencia = '', string $estado = '', string $texto = ''): int => count($repositorio->buscar(TipoConstitucion::Reservas, $vigencia, $estado, $texto));
        $this->assertSame([1, 1, 0, 1, 0], [$cuantas(), $cuantas('2025'), $cuantas('2024'), $cuantas('', 'S'), $cuantas('', 'N')]);
        $this->assertSame([1, 1, 1, 0, 0], [$cuantas(texto: '004'), $cuantas(texto: 'perez'), $cuantas(texto: '5'), $cuantas(texto: '77'), $cuantas(texto: '%')]);
        $this->assertSame([], $repositorio->buscar(TipoConstitucion::CuentasPorPagar));
        $this->assertSame(['LUIS MORA', 'EVA DIAZ'], [$repositorio->firmantes(TipoConstitucion::Reservas)['ordenador'], $repositorio->firmantes(TipoConstitucion::Reservas)['responsable']]);
    }

    public function test_el_acta_y_el_excel_se_arman_con_los_dos_tipos(): void
    {
        $emisor = new Issuer('MUNICIPIO', '800000000');
        foreach (TipoConstitucion::cases() as $tipo) {
            $id = (new ConstitucionRecorder($this->db))->constituir(self::nueva($tipo, $this->lineas($tipo)), self::auditoria());
            $constitucion = (new ConstitucionRepository($this->db))->buscarPorId($tipo, $id);
            $this->assertNotNull($constitucion);

            $this->assertStringStartsWith('%PDF', (new ConstitucionPdf($emisor, $constitucion, ['1.2.1' => 'ICLD']))->render()->Output('', 'S'));
            $hoja = (new ConstitucionSpreadsheet($emisor, $tipo, '2025', $constitucion->lineas, '15/01/2026'))->build()->getActiveSheet();
            $total = $hoja->getHighestRow('T');
            $this->assertEquals($constitucion->valor, $hoja->getCell('T'.$total)->getValue());
        }
    }
}
