<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\SolicitudPaa;

use App\Audit\AuditContext;
use Modules\Almacen\Adquisiciones\CertificadoPaaRecorder;
use Modules\Almacen\Adquisiciones\CertificadoPaaRepository;
use Modules\Almacen\Adquisiciones\DatosPaa;
use Modules\Almacen\Adquisiciones\InvalidPaa;
use Modules\Almacen\Adquisiciones\PaaCatalog;
use Modules\Almacen\Adquisiciones\PaaRepository;
use Modules\Almacen\Adquisiciones\RegistroPaaRecorder;
use Modules\Almacen\SolicitudPaa\AprobacionPaaRecorder;
use Modules\Almacen\SolicitudPaa\DatosModificacionPaa;
use Modules\Almacen\SolicitudPaa\DatosSolicitudCertificado;
use Modules\Almacen\SolicitudPaa\EstadoSolicitudPaa;
use Modules\Almacen\SolicitudPaa\SolicitantePaa;
use Modules\Almacen\SolicitudPaa\SolicitudPaaRecorder;
use Modules\Almacen\SolicitudPaa\SolicitudPaaRepository;
use Modules\Almacen\SolicitudPaa\SolicitudPaaSearch;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Identity\InMemoryUserDirectory;
use Tests\Unit\Modules\Almacen\Adquisiciones\TablasPaa;

/**
 * The requests from the requester (user 3) to the warehouse keeper (user 8),
 * on entry 11 (id 4) of 2026: 1,000 in the year, codes 80111701 and 72154000.
 */
final class SolicitudPaaTest extends TestCase
{
    use TablasPaa;

    private const int REQUESTER = 3;

    private const int KEEPER = 8;

    public function test_a_certificate_request_holds_its_value_until_it_is_returned_or_annulled(): void
    {
        $con = $this->plan();
        $first = $this->requests($con)->create(4, self::certificate(['value' => '700']), self::employee(), self::audit());
        $this->assertSame(['id' => 1, 'number' => '1'], $first);

        $this->assertRefused('El valor a certificar no puede pasar del saldo: el PAA 11 tiene disponibles $300.00.', fn () => $this->requests($con)->create(4, self::certificate(['value' => '300.01']), self::employee(), self::audit(5)));
        $second = $this->requests($con)->create(4, self::certificate(['value' => '300']), self::employee(), self::audit(5));
        $this->assertSame('2', $second['number']);

        $this->reviews($con)->returnToRequester(1, 'Falta el estudio previo', self::audit(self::KEEPER));
        $this->requests($con)->create(4, self::certificate(['value' => '700']), self::employee(), self::audit(5));
        $this->assertRefused('El valor a certificar no puede pasar del saldo: el PAA 11 tiene disponibles $0.00.', fn () => $this->requests($con)->update(1, self::certificate(['value' => '700']), self::employee(), self::audit()));

        $this->requests($con)->annul(2, self::audit(5));
        $this->requests($con)->update(1, self::certificate(['value' => '300']), self::employee(), self::audit());
        $this->assertSame(['P', '300'], $con->query('SELECT estado, valor FROM inve_solicitud_paa WHERE id = 1')->fetch_row());
    }

    public function test_an_approval_issues_the_certificate_with_the_date_requested(): void
    {
        $con = $this->plan();
        $this->requests($con)->create(4, self::certificate(), self::employee(), self::audit());

        $message = $this->reviews($con)->approve(1, ['80111701', '99999999'], self::audit(self::KEEPER, '2026-02-10 08:00:00'));

        $this->assertSame('Solicitud 1 aprobada. Se expidió el certificado 1.', $message);
        $certificate = (new CertificadoPaaRepository($this->throwawayConnection()))->certificate(1);
        $this->assertNotNull($certificate);
        $this->assertSame(['1', '2026-02-03', 200.0, 1000.0, 'Certificado inicial para estudios', 'Contratación directa'], [
            $certificate->number, $certificate->issuedOn, $certificate->requestedValue, $certificate->planValue, $certificate->complement, $certificate->procurementMethod,
        ]);
        $this->assertSame([['code' => '80111701', 'name' => 'Personal', 'entersWarehouse' => true]], $certificate->products);
        $this->assertSame(['A', '8', '2026-02-10 08:00:00', '1'], $con->query('SELECT estado, revisor_id, fecha_revision, certificado_id FROM inve_solicitud_paa')->fetch_row());
        $this->assertSame(['Solicitud de PAA|crear', 'Certificado de PAA|crear', 'Solicitud de PAA|editar'], $this->audited($con));
        $this->assertStringContainsString('Estado|Pendiente → Aprobada', $this->lastDetail($con));

        $this->assertRefused('La solicitud 1 está aprobada.', fn () => $this->reviews($con)->approve(1, [], self::audit(self::KEEPER)));
        $this->assertRefused('La solicitud 1 está aprobada.', fn () => $this->requests($con)->update(1, self::certificate(), self::employee(), self::audit()));
        $this->assertRefused('La solicitud 1 está aprobada.', fn () => $this->requests($con)->annul(1, self::audit()));
    }

    public function test_the_keeper_changes_the_date_and_the_warehouse_codes_of_an_approved_certificate_only(): void
    {
        $con = $this->plan();
        $this->requests($con)->create(4, self::certificate(), self::employee(), self::audit());
        $change = fn (string $date, array $codes = []) => $this->reviews($con)->changeCertificate(1, $date, $codes, self::audit(self::KEEPER));
        $this->assertRefused('La solicitud no tiene un certificado expedido.', fn () => $change('2026-02-20'));
        $this->reviews($con)->approve(1, [], self::audit(self::KEEPER));

        $this->assertRefused('La fecha del certificado debe ser de la vigencia 2026.', fn () => $change('2027-01-01'));
        $change('2026-02-20');

        $this->assertSame('2026-02-20', $con->query('SELECT fecha FROM inve_certificado_paa')->fetch_row()[0]);
        $this->assertSame('2026-02-03', $con->query('SELECT fecha_certificado FROM inve_solicitud_paa')->fetch_row()[0]);
        $this->assertStringContainsString('Fecha|2026-02-03 → 2026-02-20', $this->lastDetail($con));

        $this->assertRefused('No hay cambios por guardar.', fn () => $change('2026-02-20'));
        $change('2026-02-20', ['80111701', '72154000']);
        $this->assertSame('1', $con->query('SELECT GROUP_CONCAT(ingresa_almacen) FROM inve_certificado_paa_det')->fetch_row()[0]);
        $this->assertStringContainsString('Códigos que ingresan al almacén|Ninguno → 80111701', $this->lastDetail($con));
        $change('2026-02-20');
        $this->assertSame('0', $con->query('SELECT GROUP_CONCAT(ingresa_almacen) FROM inve_certificado_paa_det')->fetch_row()[0]);

        $certificates = new CertificadoPaaRecorder($con, new PaaCatalog($con));
        $this->assertRefused('La fecha de este certificado se cambia en Aprobar solicitudes.', fn () => $certificates->changeUnrequestedDate(1, '2026-02-22', self::audit(self::KEEPER)));
        $certificates->annul(1, self::audit(self::KEEPER));
        $this->assertRefused('El certificado 1 está anulado.', fn () => $change('2026-02-21'));
        $this->requests($con)->create(4, self::certificate(['value' => '1000']), self::employee(), self::audit()); // Its value is free again.
    }

    public function test_a_certificate_issued_before_the_requests_takes_another_date(): void
    {
        $con = $this->plan();
        $con->query("INSERT INTO inve_certificado_paa (codigo, codigo_paa, vigencia, fecha, estado, valor_solicitado) VALUES (1, 11, '2026', '2026-01-10', 'S', 100)");

        (new CertificadoPaaRecorder($con, new PaaCatalog($con)))->changeUnrequestedDate(1, '2026-01-12', self::audit());

        $this->assertStringContainsString('Fecha|2026-01-10 → 2026-01-12', $this->lastDetail($con));
    }

    public function test_a_request_keeps_the_employee_who_makes_it(): void
    {
        $con = $this->plan();
        $this->requests($con)->create(4, self::certificate(), self::employee(), self::audit());
        $this->requests($con)->create(4, self::modification(['current_year' => '900']), self::employee(), self::audit());
        $this->assertStringContainsString('Solicita|52001 - LÓPEZ ANA (Secretaria de Hacienda)', $this->lastDetail($con));
        $this->assertEquals(self::employee(), $this->repository()->find(1, null)?->employee);

        $other = SolicitantePaa::fromEmployee(['document' => '70', 'name' => 'RUIZ LUIS', 'position' => 9, 'position_name' => 'Alcalde']);
        foreach ([1 => self::certificate(), 2 => self::modification(['current_year' => '900'])] as $id => $data) {
            $this->requests($con)->update($id, $data, $other, self::audit());
            $this->assertStringContainsString('Solicita|52001 - LÓPEZ ANA (Secretaria de Hacienda) → 70 - RUIZ LUIS (Alcalde)', $this->lastDetail($con));
        }
        $this->assertSame(['document' => '70', 'name' => 'RUIZ LUIS', 'position' => 9, 'position_name' => 'Alcalde'], $this->repository()->find(2, null)?->toArray()['employee']);
        $this->assertSame(2, $this->repository()->search(SolicitudPaaSearch::fromInput(['texto' => 'ruiz'], null))['total']);

        $this->assertRefused('Elija el empleado de la entidad que hace la solicitud.', fn () => SolicitantePaa::fromEmployee(null));
        $con->query("UPDATE inve_solicitud_paa SET solicitante_documento = '' WHERE id = 1");
        $this->assertNull($this->repository()->find(1, null)?->employee); // Made before it was asked for.
    }

    public function test_a_certificate_request_is_checked(): void
    {
        $con = $this->plan();
        foreach ([
            'La fecha del certificado no es válida.' => ['date' => '2026-02-30'],
            'La fecha del certificado debe ser de la vigencia 2026.' => ['date' => '2025-12-31'],
            'El valor a certificar debe ser mayor que cero.' => ['value' => '0'],
            'Elija por lo menos un código UNSPSC.' => ['codes' => ''],
            'No son códigos del PAA: 80111702.' => ['codes' => '80111701 80111702'],
            'La información complementaria admite hasta 500 caracteres.' => ['complement' => str_repeat('ñ', 501)],
        ] as $message => $changes) {
            $this->assertRefused($message, fn () => $this->requests($con)->create(4, self::certificate($changes), self::employee(), self::audit()));
        }
        $con->query("UPDATE contraplancompras SET estado = 'N' WHERE id = 1");
        $con->query("UPDATE admbloqueoanio SET bloqueado = 'S' WHERE anio = '2025'");
        $this->assertRefused('El PAA 9 está anulado.', fn () => $this->requests($con)->create(1, self::certificate(), self::employee(), self::audit()));
        $this->assertRefused('La vigencia 2025 está bloqueada.', fn () => $this->requests($con)->create(3, self::certificate(), self::employee(), self::audit()));
        $this->assertSame([], $this->audited($con));
    }

    public function test_only_its_requester_changes_a_request_and_the_reviewer_may_close_it(): void
    {
        $con = $this->plan();
        $this->requests($con)->create(4, self::certificate(), self::employee(), self::audit());

        $this->assertRefused('La solicitud no existe.', fn () => $this->requests($con)->update(1, self::certificate(), self::employee(), self::audit(5)));
        $this->assertRefused('La solicitud no existe.', fn () => $this->requests($con)->annul(1, self::audit(5)));
        $this->requests($con)->annul(1, self::audit(self::KEEPER), asReviewer: true);

        $this->assertSame('N', $con->query('SELECT estado FROM inve_solicitud_paa')->fetch_row()[0]);
        $this->assertStringContainsString('Estado|Pendiente → Anulada', $this->lastDetail($con));
        $this->assertRefused('La solicitud 1 está anulada.', fn () => $this->reviews($con)->approve(1, [], self::audit(self::KEEPER)));
    }

    public function test_a_returned_request_needs_a_remark_and_goes_back_when_corrected(): void
    {
        $con = $this->plan();
        $this->requests($con)->create(4, self::certificate(), self::employee(), self::audit());
        $this->assertRefused('Escriba qué se debe corregir.', fn () => $this->reviews($con)->returnToRequester(1, ' ', self::audit(self::KEEPER)));
        $this->reviews($con)->returnToRequester(1, 'Falta un código', self::audit(self::KEEPER));
        $this->assertRefused('La solicitud 1 está devuelta.', fn () => $this->reviews($con)->approve(1, [], self::audit(self::KEEPER)));

        $this->requests($con)->update(1, self::certificate(['codes' => '80111701 72154000']), self::employee(), self::audit());

        $detail = $this->lastDetail($con);
        $this->assertStringContainsString('Estado|Devuelta → Pendiente', $detail);
        $this->assertStringContainsString('Agregada|72154000', $detail);
        $this->reviews($con)->approve(1, [], self::audit(self::KEEPER));
        $this->assertSame('2', $con->query('SELECT COUNT(*) FROM inve_certificado_paa_det')->fetch_row()[0]);
    }

    public function test_an_approved_modification_changes_a_certified_entry_but_not_its_certificate(): void
    {
        $con = $this->plan();
        $this->requests($con)->create(4, self::certificate(), self::employee(), self::audit());
        $this->reviews($con)->approve(1, [], self::audit(self::KEEPER));

        $this->requests($con)->create(4, self::modification(['current_year' => '200', 'description' => 'Asesoría jurídica', 'codes' => '80111701']), self::employee(), self::audit());
        $this->assertSame('ASESORÍA', $con->query('SELECT descripcion FROM contraplancompras WHERE id = 4')->fetch_row()[0]);
        $message = $this->reviews($con)->approve(2, [], self::audit(self::KEEPER));

        $this->assertSame('Solicitud 2 aprobada. Se modificó el PAA 11.', $message);
        $this->assertSame(['ASESORÍA JURÍDICA', '200', '80111701', 'S'], $con->query('SELECT descripcion, valorestvigactual, codigosunspsc, estado FROM contraplancompras WHERE id = 4')->fetch_row());
        $certificate = (new CertificadoPaaRepository($this->throwawayConnection()))->certificate(1);
        $this->assertSame(['ASESORÍA', 1000.0], [$certificate?->planDescription, $certificate?->planValue]);

        $edit = $con->query("SELECT detalle FROM auditoria WHERE nombre_funcion = 'Plan anual de adquisiciones' ORDER BY id DESC LIMIT 1")->fetch_row()[0];
        $this->assertStringContainsString('Motivo de la edición|Ajuste', $edit);
        $this->assertStringContainsString('Valor estimado en la vigencia|1,000.00 → 200.00', $edit);

        // It still shows what it changed, not the entry against itself.
        $repository = $this->repository();
        $entry = (new PaaRepository($this->throwawayConnection()))->find(4);
        $request = $repository->find(2, null);
        $this->assertNotNull($entry);
        $this->assertNotNull($request);
        $modification = $repository->modification($request, $entry);
        $this->assertSame(['ASESORÍA', 'ASESORÍA JURÍDICA'], [$modification['before']->description, $modification['after']->description]);
    }

    /** Asked for with one source and approved after the entry took another. */
    public function test_a_certificate_keeps_the_entry_as_it_was_when_requested(): void
    {
        $con = $this->plan();
        $con->query("INSERT INTO plan_fuentes_paa (codigo, nombre) VALUES (4, 'Recursos de crédito')");
        $con->query("UPDATE contraplancompras SET fuente = '4' WHERE id = 4");
        $this->requests($con)->create(4, self::certificate(), self::employee(), self::audit());
        $this->requests($con)->create(4, self::certificate(), self::employee(), self::audit());
        $this->requests($con)->create(4, self::modification(['source' => '1', 'current_year' => '900', 'total' => '1900']), self::employee(), self::audit());
        $this->reviews($con)->approve(3, [], self::audit(self::KEEPER));
        $this->requests($con)->update(2, self::certificate(['value' => '150']), self::employee(), self::audit()); // Saved again: it takes the present entry.

        $this->reviews($con)->approve(1, [], self::audit(self::KEEPER));
        $this->reviews($con)->approve(2, [], self::audit(self::KEEPER));

        $read = function (int $id): array {
            $certificate = (new CertificadoPaaRepository($this->throwawayConnection()))->certificate($id);

            return [$certificate?->fundingSource, $certificate?->planValue, $certificate?->planTotal, $certificate?->planCodes];
        };
        $this->assertSame(['Recursos de crédito', 1000.0, 2000.0, ['80111701', '72154000']], $read(1));
        $this->assertSame(['Recursos propios', 900.0, 1900.0, ['80111701', '72154000']], $read(2));
        $requested = $this->repository()->find(1, null)?->entry;
        $this->assertSame(['4', 1000.0], [$requested?->source, $requested?->currentYear]);
    }

    public function test_a_modification_keeps_what_is_certified_or_requested(): void
    {
        $con = $this->plan();
        $this->requests($con)->create(4, self::certificate(), self::employee(), self::audit());
        $this->reviews($con)->approve(1, [], self::audit(self::KEEPER));
        $this->requests($con)->create(4, self::certificate(['value' => '100', 'codes' => '72154000']), self::employee(), self::audit());

        foreach ([
            'El valor en la vigencia no puede ser menor que $300.00: el PAA tiene $200.00 certificados y $100.00 en solicitudes pendientes.' => ['current_year' => '299.99'],
            'No se pueden quitar códigos ya certificados o en solicitudes pendientes: 72154000.' => ['codes' => '80111701'],
            'Escriba el motivo de la modificación.' => ['reason' => ''],
            'La solicitud no cambia ningún dato del PAA.' => [],
            'El valor en la vigencia no puede ser mayor que el valor total.' => ['current_year' => '9000'],
        ] as $message => $changes) {
            $this->assertRefused($message, fn () => $this->requests($con)->create(4, self::modification($changes), self::employee(), self::audit()));
        }
        $this->requests($con)->create(4, self::modification(['current_year' => '300']), self::employee(), self::audit());
        $this->assertRefused('El PAA 11 ya tiene la modificación 3 en trámite.', fn () => $this->requests($con)->create(4, self::modification(['current_year' => '400']), self::employee(), self::audit(5)));

        // A certificate asked for afterwards makes the pending reduction impossible.
        $this->requests($con)->create(4, self::certificate(['value' => '50']), self::employee(), self::audit());
        try {
            $this->reviews($con)->approve(3, [], self::audit(self::KEEPER));
            $this->fail('The approval was not refused.');
        } catch (InvalidPaa $e) {
            $this->assertStringContainsString('no puede ser menor que $350.00', $e->getMessage());
        }
        $this->assertSame('1000', $con->query('SELECT valorestvigactual FROM contraplancompras WHERE id = 4')->fetch_row()[0]);
    }

    /** Entry 81 of 2026 was certified 49 cents above its value. */
    public function test_an_entry_already_certified_above_its_value_can_keep_it(): void
    {
        $con = $this->plan();
        $con->query("INSERT INTO inve_certificado_paa (codigo, codigo_paa, vigencia, fecha, estado, valor_solicitado) VALUES (1, 11, '2026', '2026-01-10', 'S', 1000.49)");

        $this->requests($con)->create(4, self::modification(['description' => 'Otra']), self::employee(), self::audit());

        $this->assertRefused('El valor a certificar no puede pasar del saldo: el PAA 11 tiene disponibles $0.00.', fn () => $this->requests($con)->create(4, self::certificate(['value' => '1']), self::employee(), self::audit()));
    }

    public function test_an_entry_with_an_open_request_is_not_edited_directly(): void
    {
        $con = $this->plan();
        $this->requests($con)->create(4, self::certificate(), self::employee(), self::audit());
        $plan = new RegistroPaaRecorder($con, new PaaCatalog($con));

        $this->assertRefused('El PAA 11 está en uso: tiene 1 solicitud en trámite.', fn () => $plan->annul(4, self::audit(self::KEEPER)));
        $this->requests($con)->annul(1, self::audit());
        $plan->annul(4, self::audit(self::KEEPER));
        $this->assertSame('N', $con->query('SELECT estado FROM contraplancompras WHERE id = 4')->fetch_row()[0]);
    }

    public function test_a_requester_finds_only_their_requests(): void
    {
        $con = $this->plan();
        $this->requests($con)->create(4, self::certificate(), self::employee(), self::audit());
        $this->requests($con)->create(4, self::modification(['current_year' => '900']), self::employee(), self::audit(5));
        $repository = $this->repository();

        $mine = $repository->search(SolicitudPaaSearch::fromInput(['vigencia' => '2026'], self::REQUESTER));
        $this->assertSame([1, ['1']], [$mine['total'], array_column($mine['rows'], 'number')]);
        $this->assertSame(['2', '1'], array_column($repository->search(SolicitudPaaSearch::fromInput(['texto' => 'asesor'], null))['rows'], 'number'));
        $this->assertSame(['2'], array_column($repository->search(SolicitudPaaSearch::fromInput(['tipo' => 'M', 'estado' => 'P'], null))['rows'], 'number'));
        $this->assertSame([['2'], ['User 5']], [
            array_column($repository->search(SolicitudPaaSearch::fromInput(['texto' => 'user 5'], null))['rows'], 'number'),
            array_column($repository->search(SolicitudPaaSearch::fromInput(['texto' => 'user 5'], null))['rows'], 'requester'),
        ]);
        $this->assertSame(['User 5', ''], [$repository->find(2, null)?->requesterName, $repository->find(2, null)?->reviewerName]);
        $this->assertNull($repository->find(2, self::REQUESTER));
        $this->assertSame(EstadoSolicitudPaa::Pending, $repository->find(2, null)?->status);
        $this->assertSame(['P' => ['count' => 2]], $repository->statusTotals(SolicitudPaaSearch::fromInput(['estado' => 'A'], null)));
        $this->assertSame(['P' => ['count' => 1]], $repository->statusTotals(SolicitudPaaSearch::fromInput([], self::REQUESTER)));
        $this->assertSame([2, null], [$repository->idOf('2026', '2', null), $repository->idOf('2026', '2', self::REQUESTER)]);
        $this->assertSame(['previous' => null, 'next' => 2], $repository->neighbors($repository->find(1, null) ?? $this->fail(), null));
        $this->assertSame(['previous' => null, 'next' => null], $repository->neighbors($repository->find(1, null) ?? $this->fail(), self::REQUESTER));
        $this->assertSame([['11', 1000.0, 800.0]], array_map(static fn (array $row): array => [$row['number'], $row['current_year'], $row['available']], $repository->entries('2026', 'asesoría', 50)));
    }

    private function assertRefused(string $message, callable $change): void
    {
        try {
            $change();
        } catch (InvalidPaa $e) {
            $this->assertSame($message, $e->getMessage());

            return;
        }
        $this->fail('It was not refused: '.$message);
    }

    private function plan(): mysqli
    {
        $con = $this->database();
        (new RegistroPaaRecorder($con, new PaaCatalog($con)))->create(DatosPaa::fromInput(self::entry()), '2026', '123', self::audit());
        $con->query('DELETE FROM auditoria');

        return $con;
    }

    /**
     * @return array<string, string>
     */
    private static function entry(): array
    {
        return [
            'registered_on' => '2026-01-08', 'start_date' => '2026-02-15', 'codes' => '80111701 72154000', 'description' => 'Asesoría', 'months' => '3', 'days' => '10', 'method' => '12',
            'source' => '1', 'total' => '2000', 'current_year' => '1000', 'future_years' => 'No', 'future_status' => 'NA', 'responsible_name' => 'Ana Ruiz', 'responsible_position' => 'Hacienda',
        ];
    }

    /**
     * @param  array<string, string>  $changes
     */
    private static function certificate(array $changes = []): DatosSolicitudCertificado
    {
        return DatosSolicitudCertificado::fromInput(['date' => '2026-02-03', 'value' => '200', 'complement' => 'Certificado inicial para estudios', 'codes' => '80111701', ...$changes]);
    }

    /**
     * @param  array<string, string>  $changes
     */
    private static function modification(array $changes = []): DatosModificacionPaa
    {
        return DatosModificacionPaa::fromInput([...self::entry(), 'reason' => 'Ajuste', ...$changes]);
    }

    private static function employee(): SolicitantePaa
    {
        return new SolicitantePaa('52001', 'LÓPEZ ANA', 4, 'Secretaria de Hacienda');
    }

    private function repository(): SolicitudPaaRepository
    {
        return new SolicitudPaaRepository($this->throwawayConnection(), new InMemoryUserDirectory(
            InMemoryUserDirectory::user(self::REQUESTER),
            InMemoryUserDirectory::user(5),
            InMemoryUserDirectory::user(self::KEEPER),
        ));
    }

    private function requests(mysqli $con): SolicitudPaaRecorder
    {
        return new SolicitudPaaRecorder($con, new PaaCatalog($con));
    }

    private function reviews(mysqli $con): AprobacionPaaRecorder
    {
        return new AprobacionPaaRecorder($con, new PaaCatalog($con));
    }

    private static function audit(int $userId = self::REQUESTER, string $at = '2026-02-01 08:00:00'): AuditContext
    {
        return new AuditContext(1, 2, $userId, '127.0.0.1', $at);
    }

    /**
     * @return list<string>
     */
    private function audited(mysqli $con): array
    {
        return array_column($con->query("SELECT CONCAT(nombre_funcion, '|', accion) AS hecho FROM auditoria ORDER BY id")->fetch_all(MYSQLI_ASSOC), 'hecho');
    }

    private function lastDetail(mysqli $con): string
    {
        return (string) $con->query('SELECT detalle FROM auditoria ORDER BY id DESC LIMIT 1')->fetch_row()[0];
    }
}
