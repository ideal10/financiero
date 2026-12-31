<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\SolicitudCdpNomina;

use App\Audit\AuditContext;
use App\Pdf\Issuer;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\GestionHumana\SolicitudCdpNomina\PropuestaSolicitud;
use Modules\GestionHumana\SolicitudCdpNomina\SolicitudEncontrada;
use Modules\GestionHumana\SolicitudCdpNomina\SolicitudesSpreadsheet;
use Modules\GestionHumana\SolicitudCdpNomina\SolicitudFinder;
use Modules\GestionHumana\SolicitudCdpNomina\SolicitudPdf;
use Modules\GestionHumana\SolicitudCdpNomina\SolicitudReader;
use Modules\GestionHumana\SolicitudCdpNomina\SolicitudRecorder;
use Modules\GestionHumana\SolicitudCdpNomina\SolicitudSearch;
use Modules\Presupuesto\Cdp\SolicitudNominaPendienteQuery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\Cdp\CdpBasicoDatabase;
use Tests\Unit\Modules\Presupuesto\Cdp\NominaCdpSeeds;

/** La liquidación 668 de diciembre de 2026: 1.000 de sueldo, 500 de prima y 85 de salud. */
final class SolicitudRecorderTest extends TestCase
{
    use CdpBasicoDatabase;
    use NominaCdpSeeds;

    protected function setUp(): void
    {
        $this->payrollDatabase();
        foreach ([
            "ALTER TABLE humnomina ADD fecha DATE NOT NULL DEFAULT '2026-12-20', ADD mes INT NOT NULL DEFAULT 12, ADD tipo INT NOT NULL DEFAULT 1, ADD descripcion VARCHAR(100) NOT NULL DEFAULT 'NOMINA DE DICIEMBRE'",
            'CREATE TABLE ccpet_solicitudnomina_cdp_det (id INT AUTO_INCREMENT PRIMARY KEY, solicitud_id INT NOT NULL, codigo VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL)',
            'CREATE TABLE firmaspdf_det (iddet INT, idfirmas INT, funcionario VARCHAR(60), nomcargo VARCHAR(60), orden INT, estado VARCHAR(1))',
            "INSERT INTO firmaspdf_det VALUES (12, 1, 'MARTIN', 'Presupuesto', 2, 'S'), (11, 1, 'RICARDO', 'Alcalde', 1, 'S'), (9, 1, 'OTRO', 'Alcalde', 1, 'N')",
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->seed('humnomina', ['id_nom' => 668, 'vigencia' => '2026', 'estado' => 'S']);
        $this->seed('hum_nom_cdp_rp', ['nomina' => 668, 'cdp' => 0, 'rp' => 0, 'codaprobado' => 0, 'vigencia' => 2026, 'estado' => 'S', 'solicitud' => 0]);
        $this->seedPayment(['saludemp' => 85]);
        $this->seedPayment(['tipopago' => '06', 'devendias' => 500]);
    }

    public function test_pide_lo_de_cada_cuenta_y_el_cdp_la_encuentra(): void
    {
        // El id de la tabla ya no va parejo con el consecutivo.
        $this->db->statement('ALTER TABLE ccpet_solicitudnomina_cdp_cab AUTO_INCREMENT = 40');

        $this->assertSame(1, $this->crear());

        $this->assertSame([
            'numero' => 1, 'fecha' => '2026-12-21', 'vigencia' => '2026', 'descripcion' => 'Nómina', 'liquidacion' => 668, 'liquidacion_descripcion' => 'NOMINA DE DICIEMBRE', 'planilla' => false, 'mes' => '2026-12', 'cdp' => null, 'estado' => 'pendiente', 'total' => 1585.0,
            'lineas' => [
                ['codigo' => self::SALARY_ACCOUNT, 'nombre' => 'Sueldo básico', 'valor' => 1000.0],
                ['codigo' => self::BONUS_ACCOUNT, 'nombre' => 'Prima de servicio', 'valor' => 500.0],
                ['codigo' => self::HEALTH_ACCOUNT, 'nombre' => 'Aportes a salud', 'valor' => 85.0],
            ],
        ], $this->lector()->leer(1));
        $pendientes = (new SolicitudNominaPendienteQuery($this->db))->pending();
        $this->assertSame([[1, 668, 1585.0]], array_map(static fn ($una): array => [$una->number, $una->payrollId, $una->total], $pendientes));
        $this->assertStringContainsString('1,585.00', $this->auditado('crear'));
        $this->assertStringContainsString(self::BONUS_ACCOUNT, $this->auditado('crear'));
    }

    public function test_una_liquidacion_solo_tiene_una_solicitud_hasta_que_se_anule(): void
    {
        $this->assertSame([668], array_column($this->lector()->disponibles(), 'id'));
        $this->crear();
        $this->assertSame([], $this->lector()->disponibles());
        $this->rechaza('ya tiene solicitud', fn (): int => $this->crear());

        $this->recorder()->anular(1, $this->auditoria());

        $this->assertSame([668], array_column($this->lector()->disponibles(), 'id'));
        $this->assertSame('anulada', $this->lector()->leer(1)['estado']);
        $this->assertStringContainsString('Activa → Anulada', $this->auditado('anular'));
        $this->rechaza('ya está anulada', fn () => $this->recorder()->anular(1, $this->auditoria()));
        $this->assertSame(2, $this->crear());
        $this->assertSame(['anterior' => 1, 'siguiente' => null], $this->lector()->vecinos(2));
    }

    public function test_cambia_la_fecha_y_el_objeto(): void
    {
        $this->crear();
        $this->assertFalse($this->recorder()->editar(1, '2026-12-21', 'Nómina', $this->auditoria()));

        $this->assertTrue($this->recorder()->editar(1, '2026-12-28', 'Nómina', $this->auditoria()));

        $this->assertSame('2026-12-28', $this->lector()->leer(1)['fecha']);
        $this->assertStringContainsString('2026-12-21 → 2026-12-28', $this->auditado('editar'));
        $this->assertStringNotContainsString('Objeto', $this->auditado('editar'));
        $this->rechaza('debe ser de 2026', fn (): bool => $this->recorder()->editar(1, '2027-01-02', 'Nómina', $this->auditoria()));
    }

    public function test_con_cdp_no_se_cambia_ni_se_anula(): void
    {
        $this->crear();
        $this->db->table('hum_nom_cdp_rp')->update(['cdp' => 42]);

        $this->assertSame(['cdp', 42], [$this->lector()->leer(1)['estado'], $this->lector()->leer(1)['cdp']]);
        $this->rechaza('ya tiene el CDP 42. No se puede cambiar', fn (): bool => $this->recorder()->editar(1, '2026-12-22', 'Otro', $this->auditoria()));
        $this->rechaza('ya tiene el CDP 42. No se puede anular', fn () => $this->recorder()->anular(1, $this->auditoria()));
    }

    #[DataProvider('rechazos')]
    public function test_no_guarda_nada_si_algo_no_sirve(string $motivo, string $fecha = '2026-12-21', string $descripcion = 'Nómina', string $visto = '1585', string $cambio = ''): void
    {
        if ($cambio !== '') {
            $this->db->statement($cambio);
        }

        $this->rechaza($motivo, fn (): int => $this->recorder()->crear(668, $fecha, $descripcion, $visto, $this->auditoria()));

        $this->assertSame([0, 0], [$this->db->table('ccpet_solicitudnomina_cdp_cab')->count(), $this->db->table('auditoria')->count()]);
        $this->assertSame(0, (int) $this->db->table('hum_nom_cdp_rp')->value('solicitud'));
    }

    /** @return iterable<string, array<string, string>> */
    public static function rechazos(): iterable
    {
        yield 'fecha que no existe' => ['motivo' => 'la fecha', 'fecha' => '2026-02-31'];
        yield 'otra vigencia' => ['motivo' => 'debe ser de 2026', 'fecha' => '2027-01-02'];
        yield 'sin objeto' => ['motivo' => 'el objeto', 'descripcion' => ''];
        yield 'cambió desde que se abrió' => ['motivo' => 'cambiaron desde que los abrió', 'visto' => '1500'];
        yield 'anulada' => ['motivo' => 'está anulada', 'cambio' => "UPDATE humnomina SET estado = 'N'"];
        yield 'un pago sin cuenta' => ['motivo' => 'ANA RUIZ PAZ, VACACIONES: Falta parametrizar', 'cambio' => "UPDATE humnomina_det SET tipopago = '40' WHERE tipopago = '06'"];
        yield 'sin valores' => ['motivo' => 'no tiene valores', 'cambio' => 'DELETE FROM humnomina_det'];
    }

    public function test_la_propuesta_dice_lo_que_no_se_puede_pedir(): void
    {
        $this->db->statement("UPDATE humnomina_det SET seccion_presupuestal = '' WHERE tipopago = '06'");

        $propuesta = (new PropuestaSolicitud($this->db))->de(668);

        $this->assertSame([1585.0, 1], [$propuesta['total'], count($propuesta['problemas'])]);
        $this->assertStringContainsString('ANA RUIZ PAZ, PRIMA DE SERVICIO: No tiene sección', $propuesta['problemas'][0]);
    }

    public function test_busca_por_cada_filtro_y_cuenta_por_estado(): void
    {
        $this->crear();
        $this->recorder()->anular(1, $this->auditoria());
        $this->crear();
        // Los RP agregan filas a la misma liquidación: antes cada una contaba.
        $this->db->table('hum_nom_cdp_rp')->update(['cdp' => 42]);
        $this->seed('hum_nom_cdp_rp', ['nomina' => 668, 'cdp' => 42, 'rp' => 8, 'codaprobado' => 0, 'vigencia' => 2026, 'estado' => 'S', 'solicitud' => 2]);

        $buscar = fn (array $filtros): array => (new SolicitudFinder($this->db))->buscar(SolicitudSearch::fromInput($filtros));
        $numeros = static fn (array $busqueda): array => array_map(static fn (SolicitudEncontrada $una): int => $una->numero, $busqueda['solicitudes']);

        $todas = $buscar([]);
        $this->assertSame([[2, 1], 2, 1], [$numeros($todas), $todas['total'], $todas['paginas']]);
        $this->assertSame(['cdp' => ['count' => 1, 'amount' => 1585.0], 'anulada' => ['count' => 1, 'amount' => 1585.0]], $todas['estados']);
        $this->assertSame([1], $numeros($buscar(['numero' => '1', 'fecha_inicial' => '2030-01-01'])));
        $this->assertSame([2], $numeros($buscar(['cdp' => '42', 'fecha_inicial' => '2030-01-01'])));
        $this->assertSame([2, 1], $numeros($buscar(['liquidacion' => '668'])));
        $this->assertSame([1], $numeros($buscar(['estado' => 'anulada'])));
        $this->assertSame([], $numeros($buscar(['fecha_inicial' => '2030-01-01'])));
        $this->assertSame([2, 1], $numeros($buscar(['texto' => 'nomina', 'valor' => '1585'])));
        $this->assertSame([2], $numeros($buscar(['por_pagina' => '1'] + ['texto' => 'nomina', 'estado' => 'cdp'])));

        $excel = (new SolicitudesSpreadsheet(new Issuer('Alcaldía', '800'), SolicitudSearch::fromInput(['estado' => 'cdp']), $buscar(['estado' => 'cdp'])['solicitudes'], '21/12/2026'))->build();
        $this->assertStringContainsString('Con CDP', json_encode($excel->getActiveSheet()->toArray(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public function test_el_pdf_lo_firman_quien_la_pide_y_quien_la_recibe(): void
    {
        $this->crear();
        $firmantes = SolicitudPdf::firmantes($this->db);
        $this->assertSame([['RICARDO', 'Alcalde', 'SOLICITA'], ['MARTIN', 'Presupuesto', 'RECIBE']], array_map(static fn ($una): array => [$una->name, $una->position, $una->band], $firmantes));

        $pdf = (new SolicitudPdf(new Issuer('Alcaldía', '800'), $this->lector()->leer(1), firmantes: $firmantes))->render()->Output('', 'S');
        $this->assertStringStartsWith('%PDF', $pdf);

        $this->db->table('firmaspdf_det')->delete();
        $this->assertSame([['', 'SOLICITA'], ['', 'RECIBE']], array_map(static fn ($una): array => [$una->name, $una->band], SolicitudPdf::firmantes($this->db)));
    }

    private function crear(): int
    {
        return $this->recorder()->crear(668, '2026-12-21', 'Nómina', '1585', $this->auditoria());
    }

    private function recorder(): SolicitudRecorder
    {
        return new SolicitudRecorder($this->db);
    }

    private function lector(): SolicitudReader
    {
        return new SolicitudReader($this->db);
    }

    private function auditoria(): AuditContext
    {
        return new AuditContext(2, 855, 1, '127.0.0.1', '2026-12-31 08:00:00');
    }

    private function auditado(string $accion): string
    {
        return (string) $this->db->table('auditoria')->where('accion', $accion)->orderByDesc('id')->value('detalle');
    }

    private function rechaza(string $motivo, callable $accion): void
    {
        try {
            $accion();
            $this->fail('No lo rechazó.');
        } catch (InvalidLiquidacion $e) {
            $this->assertStringContainsString($motivo, $e->getMessage());
        }
    }
}
