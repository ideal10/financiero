<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use Modules\Almacen\Adquisiciones\CamposPaa;
use Modules\Almacen\Adquisiciones\CertificadoPaaRecorder;
use Modules\Almacen\Adquisiciones\InvalidPaa;
use Modules\Almacen\Adquisiciones\Paa;
use Modules\Almacen\Adquisiciones\PaaCatalog;
use Modules\Almacen\Adquisiciones\PaaStore;
use Modules\Almacen\Adquisiciones\RegistroPaaRecorder;
use Modules\Almacen\Adquisiciones\TextoPaa;
use Modules\Almacen\Adquisiciones\TransaccionPaa;
use mysqli;

/**
 * What the warehouse keeper does with a pending request: approve it, which
 * issues the certificate or modifies the entry at once, or return it with a
 * remark. The rules are checked again, since the entry may have changed
 * since the request was made.
 */
final readonly class AprobacionPaaRecorder
{
    use TransaccionPaa;

    public const int REMARK_LENGTH = 500;

    private SolicitudPaaStore $store;

    private ReglasSolicitudPaa $rules;

    private CertificadoPaaRecorder $certificates;

    public function __construct(private mysqli $connection, private PaaCatalog $catalog)
    {
        $this->store = new SolicitudPaaStore($connection);
        $this->rules = new ReglasSolicitudPaa($connection, $catalog);
        $this->certificates = new CertificadoPaaRecorder($connection, $catalog);
    }

    /**
     * @param  list<string>  $warehouseCodes  the certified codes that enter the warehouse
     * @return string what it did, to show
     *
     * @throws InvalidPaa
     */
    public function approve(int $id, array $warehouseCodes, AuditContext $audit): string
    {
        $planId = $this->store->find($id)->planId ?? throw new InvalidPaa('La solicitud no existe.');

        return $this->transaction(function () use ($id, $planId, $warehouseCodes, $audit): string {
            $entry = $this->rules->lockEntry($planId);
            $request = $this->pending($id);
            if ($request->type === TipoSolicitudPaa::Certificate) {
                $certificate = $this->certify($entry, $request, $warehouseCodes, $audit);
                $this->store->review($id, EstadoSolicitudPaa::Approved, $audit->userId, $audit->recordedAt, '', $certificate['id']);
                $this->record($audit, $request, EstadoSolicitudPaa::Approved, ['PAA' => $entry->number, 'Certificado expedido' => (string) $certificate['number']]);

                return "Solicitud {$request->number} aprobada. Se expidió el certificado {$certificate['number']}.";
            }

            $this->modify($entry, $request, $audit);
            $this->store->review($id, EstadoSolicitudPaa::Approved, $audit->userId, $audit->recordedAt, '');
            $this->record($audit, $request, EstadoSolicitudPaa::Approved, ['PAA modificado' => $entry->number]);

            return "Solicitud {$request->number} aprobada. Se modificó el PAA {$entry->number}.";
        });
    }

    /**
     * @param  string  $remark  what the requester has to correct
     *
     * @throws InvalidPaa
     */
    public function returnToRequester(int $id, string $remark, AuditContext $audit): SolicitudPaa
    {
        $remark = TextoPaa::line($remark);
        if ($remark === '') {
            throw new InvalidPaa('Escriba qué se debe corregir.');
        }
        if (mb_strlen($remark) > self::REMARK_LENGTH) {
            throw new InvalidPaa('La observación admite hasta '.self::REMARK_LENGTH.' caracteres.');
        }

        return $this->transaction(function () use ($id, $remark, $audit): SolicitudPaa {
            $request = $this->pending($id);
            $this->store->review($id, EstadoSolicitudPaa::Returned, $audit->userId, $audit->recordedAt, $remark);
            $this->record($audit, $request, EstadoSolicitudPaa::Returned, ['Observación' => $remark]);

            return $request;
        });
    }

    /**
     * Changes the date of the certificate an approved request issued, and
     * which of its codes enter the warehouse. The request keeps the date
     * that was asked for.
     *
     * @param  string  $date  Y-m-d
     * @param  list<string>  $warehouseCodes
     *
     * @throws InvalidPaa
     */
    public function changeCertificate(int $id, string $date, array $warehouseCodes, AuditContext $audit): void
    {
        $request = $this->store->find($id);
        if ($request?->certificateId === null) {
            throw new InvalidPaa('La solicitud no tiene un certificado expedido.');
        }
        $this->certificates->change($request->certificateId, $date, $warehouseCodes, $audit);
    }

    /**
     * Checks it against the entry as it is now and certifies the entry as it
     * was when it was asked for, whatever was modified in between.
     *
     * @param  list<string>  $warehouseCodes
     * @return array{id: int, number: int}
     *
     * @throws InvalidPaa
     */
    private function certify(Paa $entry, SolicitudPaa $request, array $warehouseCodes, AuditContext $audit): array
    {
        $data = new DatosSolicitudCertificado($request->certificateDate, $request->value, $request->complement, $this->store->codes($request->id));
        $this->rules->assertValid($entry, $data, $request->id);

        return $this->certificates->issue($request->entry ?? $entry, $data->date, $data->value, $data->complement, $data->codes, $warehouseCodes, $request->number, $audit);
    }

    /**
     * @throws InvalidPaa
     */
    private function modify(Paa $entry, SolicitudPaa $request, AuditContext $audit): void
    {
        $data = $this->store->proposal($request);
        $this->rules->assertValid($entry, $data, $request->id);

        $plan = new PaaStore($this->connection);
        $this->store->keepPrevious($request->id, $plan->lock($entry->id) ?? []);
        $plan->update($entry->id, $data->entry);
        $after = Paa::fromRow($plan->lock($entry->id) ?? []);
        $fields = new CamposPaa($this->catalog);
        (new AuditLog($this->connection))->record(new AuditEntry($audit, AuditAction::Edit, RegistroPaaRecorder::AUDIT_FUNCTION, $entry->number, AuditDetail::changes(
            ['PAA' => $entry->number, 'Vigencia' => $entry->fiscalYear, 'Solicitud' => $request->number, 'Motivo de la edición' => $request->reason],
            $fields->of($entry),
            $fields->of($after),
            ['Código UNSPSC'],
            CamposPaa::codes($entry),
            CamposPaa::codes($after),
        )));
    }

    /**
     * @throws InvalidPaa
     */
    private function pending(int $id): SolicitudPaa
    {
        $request = $this->store->lock($id) ?? throw new InvalidPaa('La solicitud no existe.');

        return $request->status === EstadoSolicitudPaa::Pending ? $request : throw new InvalidPaa("La solicitud {$request->number} está ".mb_strtolower($request->status->label()).'.');
    }

    /**
     * @param  array<string, string>  $extra
     */
    private function record(AuditContext $audit, SolicitudPaa $request, EstadoSolicitudPaa $status, array $extra): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, AuditAction::Edit, SolicitudPaaRecorder::AUDIT_FUNCTION, $request->number, new AuditDetail([
            'Solicitud' => $request->number,
            'Vigencia' => $request->fiscalYear,
            'Tipo' => $request->type->label(),
            'Estado' => $request->status->label().' → '.$status->label(),
            ...$extra,
        ])));
    }
}
