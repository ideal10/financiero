<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotificacionEmbargo;

use App\Query;
use Modules\Tesoreria\NotificacionEmbargo\InvalidNotificacionEmbargo;
use Modules\Tesoreria\NotificacionEmbargo\NotificacionEmbargoRecorder;
use mysqli;
use PHPUnit\Framework\TestCase;

final class NotificacionEmbargoRecorderTest extends TestCase
{
    use EmbargoTables;

    private const string FILE = '0123456789ab-oficio 045.pdf';

    public function test_registra_el_oficio_con_su_auditoria(): void
    {
        $con = $this->embargoDatabase();
        $number = (new NotificacionEmbargoRecorder($con))->create($this->data(), self::FILE, '123', $this->context());

        $embargo = $this->repository()->find($number);
        $this->assertSame(
            ['900', '2026-03-10', 'JUZGADO 2 CIVIL', '045', '50001-2026', 1500000.5, 'Consignar al Banco Agrario', self::FILE, 'S', '123'],
            [$embargo->thirdParty, $embargo->date, $embargo->entity, $embargo->office, $embargo->process, $embargo->limit, $embargo->concept, $embargo->file, $embargo->status, $embargo->user],
        );
        [$action, $detail] = $this->lastAudit($con);
        $this->assertSame('crear', $action);
        $this->assertContains('Lo ordena|JUZGADO 2 CIVIL', $detail);
        $this->assertContains('Valor|1,500,000.50', $detail);
        $this->assertContains('PDF|oficio 045.pdf', $detail);
    }

    public function test_no_registra_sin_pdf_ni_a_un_tercero_que_no_existe(): void
    {
        $recorder = new NotificacionEmbargoRecorder($this->embargoDatabase());

        $this->assertRefused(NotificacionEmbargoRecorder::FILE_REQUIRED, fn () => $recorder->create($this->data(), null, '', $this->context()));
        $this->assertRefused('El tercero 555 no existe.', fn () => $recorder->create($this->data(['tercero' => '555']), self::FILE, '', $this->context()));
    }

    public function test_no_registra_dos_veces_el_mismo_oficio(): void
    {
        $con = $this->embargoDatabase();
        $recorder = new NotificacionEmbargoRecorder($con);
        $first = $recorder->create($this->data(), self::FILE, '', $this->context());

        $this->assertRefused("La notificación {$first} ya registra ese oficio", fn () => $recorder->create($this->data(), self::FILE, '', $this->context()));
        $second = $recorder->create($this->data(['oficio' => '046']), self::FILE, '', $this->context());
        $this->assertRefused("La notificación {$first} ya registra ese oficio", fn () => $recorder->update($second, $this->data(), null, $this->version($second), $this->context()));

        // Levantado el primero, sí; pero ese ya no se puede reactivar.
        $recorder->changeStatus($first, 'Oficio 90', $this->version($first), $this->context());
        $recorder->update($second, $this->data(), null, $this->version($second), $this->context());
        $this->assertRefused("La notificación {$second} ya registra ese oficio", fn () => $recorder->changeStatus($first, 'Error', $this->version($first), $this->context()));
    }

    /** La pantalla anterior cambiaba el nombre del PDF aunque no se subiera otro, y se perdía. */
    public function test_al_editar_sin_otro_pdf_conserva_el_que_tiene(): void
    {
        $con = $this->embargoDatabase();
        $recorder = new NotificacionEmbargoRecorder($con);
        $recorder->update(1, $this->data(['tercero' => '901', 'observacion' => 'Retener el 30%']), null, $this->version(1), $this->context());

        $this->assertSame('notificacion_1_901_2024-02-01.pdf', $this->repository()->find(1)->file);
        [$action, $detail] = $this->lastAudit($con);
        $this->assertSame('editar', $action);
        $this->assertContains('Observación|Retener el 20% → Retener el 30%', $detail);
        $this->assertSame([], array_filter($detail, static fn (string $line): bool => str_starts_with($line, 'PDF')));

        $recorder->update(1, $this->data(['tercero' => '901']), self::FILE, $this->version(1), $this->context());
        $this->assertSame(self::FILE, $this->repository()->find(1)->file);
    }

    public function test_no_edita_si_nada_cambio_si_otro_la_cambio_o_si_esta_levantado(): void
    {
        $con = $this->embargoDatabase();
        $recorder = new NotificacionEmbargoRecorder($con);
        $number = $recorder->create($this->data(), self::FILE, '', $this->context());
        $seen = $this->version($number);

        $this->assertRefused(NotificacionEmbargoRecorder::UNCHANGED, fn () => $recorder->update($number, $this->data(), null, $seen, $this->context()));
        $recorder->update($number, $this->data(['proceso' => '9']), null, $seen, $this->context());
        $this->assertRefused(NotificacionEmbargoRecorder::STALE, fn () => $recorder->update($number, $this->data(['proceso' => '10']), null, $seen, $this->context()));
        $this->assertRefused(NotificacionEmbargoRecorder::STALE, fn () => $recorder->changeStatus($number, 'Oficio 90', $seen, $this->context()));
        $recorder->changeStatus($number, 'Oficio 90', $this->version($number), $this->context());
        $this->assertRefused(NotificacionEmbargoRecorder::NOT_ACTIVE, fn () => $recorder->update($number, $this->data(), null, $this->version($number), $this->context()));
        $this->assertRefused('La notificación 99 no existe.', fn () => $recorder->update(99, $this->data(), null, '', $this->context()));
    }

    public function test_levanta_y_reactiva_con_su_causa(): void
    {
        $con = $this->embargoDatabase();
        $recorder = new NotificacionEmbargoRecorder($con);

        $this->assertRefused('Escriba la causa', fn () => $recorder->changeStatus(1, '  ', $this->version(1), $this->context()));
        $lifted = $recorder->changeStatus(1, 'Oficio 90', $this->version(1), $this->context());
        $this->assertSame(['N', 'Oficio 90', '2026-12-27 10:00:00'], [$lifted->status, $lifted->statusReason, $lifted->statusDate]);
        [$action, $detail] = $this->lastAudit($con);
        $this->assertSame('anular', $action);
        $this->assertContains('Estado|Activo → Levantado', $detail);
        $this->assertContains('Causa|Oficio 90', $detail);

        $this->assertTrue($recorder->changeStatus(1, 'Se levantó por error', $lifted->version(), $this->context())->isActive());
        $this->assertSame('editar', $this->lastAudit($con)[0]);
    }

    private function version(int $number): string
    {
        return $this->repository()->find($number)->version();
    }

    private function assertRefused(string $message, callable $write): void
    {
        try {
            $write();
        } catch (InvalidNotificacionEmbargo $e) {
            $this->assertStringContainsString($message, $e->getMessage());

            return;
        }
        $this->fail("Se guardó y debía decir: {$message}");
    }

    /**
     * @return array{0: string, 1: list<string>}  la acción y su cabecera
     */
    private function lastAudit(mysqli $con): array
    {
        $row = Query::select($con, 'SELECT accion, detalle FROM auditoria ORDER BY id DESC LIMIT 1')[0];

        return [$row['accion'], json_decode($row['detalle'], true)['cabecera']];
    }
}
