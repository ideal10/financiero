<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Aprobacion;

use Modules\GestionHumana\Aprobacion\AprobacionRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class AprobacionRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    /** Otro año repite los números de CDP y RP; un RP anulado o reversado no cuenta. */
    public function test_lee_los_totales_de_su_vigencia(): void
    {
        $liquidacion = $this->repositorio()->porAprobar(5);

        $this->assertNotNull($liquidacion);
        $this->assertSame([1000.0, 1000.0, 1000.0, '2026-04-10'], [$liquidacion->totalSolicitud, $liquidacion->totalCdp, $liquidacion->totalRp, $liquidacion->fechaRp]);
        $this->assertSame([5, 1, 'ABRIL', 4, 2026, 3, 7], [$liquidacion->nomina, $liquidacion->tipo, $liquidacion->descripcion, $liquidacion->mes, $liquidacion->vigencia, $liquidacion->solicitud, $liquidacion->cdp]);
        $this->assertSame([['rp' => 20, 'tercero' => '11'], ['rp' => 21, 'tercero' => '12']], $liquidacion->rps);
        $this->assertNull($liquidacion->impedimento('2026-04-10'));
    }

    #[DataProvider('noAprobables')]
    public function test_las_que_no_se_pueden_aprobar(string $cambio): void
    {
        $this->assertNull($this->repositorio($cambio)->porAprobar(5));
    }

    /** @return iterable<string, array{string}> */
    public static function noAprobables(): iterable
    {
        yield 'ya aprobada' => ["INSERT INTO humnomina_aprobado VALUES (90, 5, '2026-04-11', 'S', '201', '11')"];
        yield 'liquidación anulada' => ["UPDATE humnomina SET estado = 'N'"];
        yield 'solicitud anulada' => ["UPDATE ccpet_solicitudnomina_cdp_cab SET estado = 'N'"];
        yield 'sin CDP' => ['UPDATE hum_nom_cdp_rp SET cdp = 0'];
    }

    public function test_una_anulada_se_puede_volver_a_aprobar(): void
    {
        $repositorio = $this->repositorio("INSERT INTO humnomina_aprobado VALUES (90, 5, '2026-04-11', 'N', '201', '11')");

        $this->assertNotNull($repositorio->porAprobar(5));
        $this->assertNull($repositorio->activa(90));
    }

    public function test_la_aprobacion_que_se_anula(): void
    {
        $repositorio = $this->repositorio("INSERT INTO humnomina_aprobado VALUES (90, 5, '2026-04-11', 'S', '201', '11')");

        $this->assertSame(['nomina' => 5, 'fecha' => '2026-04-11', 'tercero' => '11'], $repositorio->activa(90));
        $this->assertNull($repositorio->activa(91));
    }

    private function repositorio(string $cambio = ''): AprobacionRepository
    {
        $this->throwawayDatabase();
        $db = $this->throwawayConnection();
        $db->unprepared("CREATE TABLE humnomina (id_nom INT, estado VARCHAR(1), tipo TINYINT, descripcion VARCHAR(50), mes INT);
            CREATE TABLE hum_nom_cdp_rp (id INT AUTO_INCREMENT PRIMARY KEY, nomina INT, cdp INT, rp INT, vigencia INT, estado VARCHAR(2), solicitud INT);
            CREATE TABLE ccpetcdp (consvigencia INT, vigencia INT, tipo_mov VARCHAR(3), valor DOUBLE);
            CREATE TABLE ccpet_solicitudnomina_cdp_cab (consecutivo INT, vigencia INT, estado VARCHAR(1), total DOUBLE);
            CREATE TABLE ccpetrp (consvigencia INT, idcdp INT, vigencia INT, tipo_mov VARCHAR(3), estado VARCHAR(1), valor DOUBLE, fecha DATE, tercero VARCHAR(20));
            CREATE TABLE humnomina_aprobado (id_aprob INT, id_nom INT, fecha DATE, estado VARCHAR(1), tipo_mov VARCHAR(3), tercero VARCHAR(20));
            INSERT INTO humnomina VALUES (5, 'S', 1, 'ABRIL', 4);
            INSERT INTO hum_nom_cdp_rp (nomina, cdp, rp, vigencia, estado, solicitud) VALUES (5, 7, 20, 2026, 'S', 3), (5, 7, 21, 2026, 'S', 3);
            INSERT INTO ccpetcdp VALUES (7, 2026, '201', 1000), (7, 2025, '201', 5), (7, 2026, '401', 6);
            INSERT INTO ccpet_solicitudnomina_cdp_cab VALUES (3, 2026, 'S', 1000), (3, 2025, 'S', 8);
            INSERT INTO ccpetrp VALUES (20, 7, 2026, '201', 'S', 600, '2026-04-09', '11'), (21, 7, 2026, '201', 'S', 400, '2026-04-10', '12'),
                (22, 7, 2026, '201', 'N', 50, '2026-04-30', '13'), (20, 7, 2025, '201', 'S', 70, '2025-04-09', '14'), (20, 7, 2026, '401', 'R', 80, '2026-05-09', '11')");
        if ($cambio !== '') {
            $db->unprepared($cambio);
        }

        return new AprobacionRepository($db);
    }
}
