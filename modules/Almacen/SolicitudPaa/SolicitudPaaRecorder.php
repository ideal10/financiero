<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use Modules\Almacen\Adquisiciones\CamposPaa;
use Modules\Almacen\Adquisiciones\InvalidPaa;
use Modules\Almacen\Adquisiciones\Paa;
use Modules\Almacen\Adquisiciones\PaaCatalog;
use Modules\Almacen\Adquisiciones\PaaStore;
use Modules\Almacen\Adquisiciones\TransaccionPaa;
use mysqli;

/**
 * Creates, edits and annuls the requests of a user. A request changes until
 * it is approved, and only its requester changes it. One for a certificate
 * keeps the entry as it was when last saved, which is what gets certified.
 */
final readonly class SolicitudPaaRecorder
{
    use TransaccionPaa;

    public const string AUDIT_FUNCTION = 'Solicitud de PAA';

    private const string NOT_FOUND = 'La solicitud no existe.';

    private SolicitudPaaStore $store;

    private ReglasSolicitudPaa $rules;

    private CamposPaa $fields;

    public function __construct(private mysqli $connection, PaaCatalog $catalog)
    {
        $this->store = new SolicitudPaaStore($connection);
        $this->rules = new ReglasSolicitudPaa($connection, $catalog);
        $this->fields = new CamposPaa($catalog);
    }

    /**
     * @return array{id: int, number: string}
     *
     * @throws InvalidPaa
     */
    public function create(int $planId, DatosSolicitudCertificado|DatosModificacionPaa $data, SolicitantePaa $employee, AuditContext $audit): array
    {
        return $this->transaction(function () use ($planId, $data, $employee, $audit): array {
            $entry = $this->rules->lockEntry($planId);
            $this->rules->assertValid($entry, $data, 0);
            $this->assertChanges($entry, $data);
            $id = $this->store->insert($entry->fiscalYear, $planId, $audit->userId, $audit->recordedAt, $data);
            $this->store->saveEmployee($id, $employee);
            $this->keepEntry($id, $planId, $data);
            $saved = $this->store->lock($id) ?? throw new InvalidPaa(self::NOT_FOUND);
            $this->record($audit, AuditAction::Create, $saved, $data instanceof DatosModificacionPaa
                ? $this->changes($saved, $entry, $entry, $data, ['Solicita' => $employee->label(), 'Motivo' => $data->reason])
                : new AuditDetail([...self::context($saved, $entry), 'Solicita' => $employee->label(), ...self::certificateFields($data)], ['Código UNSPSC'], self::lines($data->codes)));

            return ['id' => $id, 'number' => $saved->number];
        });
    }

    /**
     * @throws InvalidPaa
     */
    public function update(int $id, DatosSolicitudCertificado|DatosModificacionPaa $data, SolicitantePaa $employee, AuditContext $audit): void
    {
        $planId = $this->store->find($id)->planId ?? throw new InvalidPaa(self::NOT_FOUND);
        $this->transaction(function () use ($id, $planId, $data, $employee, $audit): void {
            $entry = $this->rules->lockEntry($planId);
            $request = $this->open($id, $audit->userId);
            if (($request->type === TipoSolicitudPaa::Modification) !== $data instanceof DatosModificacionPaa) {
                throw new InvalidPaa('El tipo de una solicitud no se puede cambiar.');
            }
            $this->rules->assertValid($entry, $data, $id);
            $this->assertChanges($entry, $data);

            $askedBy = ['Solicita' => $request->employee?->label() ?? ''];
            $asksNow = ['Solicita' => $employee->label()];
            if ($data instanceof DatosModificacionPaa) {
                $before = $this->store->proposal($request);
                $detail = $this->changes($request, $entry, $entry->withData($before->entry), $data, [], [...$askedBy, 'Motivo' => $before->reason], [...$asksNow, 'Motivo' => $data->reason]);
            } else {
                $before = new DatosSolicitudCertificado($request->certificateDate, $request->value, $request->complement, $this->store->codes($id));
                $detail = AuditDetail::changes(
                    self::context($request, $entry),
                    [...$askedBy, ...self::certificateFields($before)],
                    [...$asksNow, ...self::certificateFields($data)],
                    ['Código UNSPSC'],
                    self::lines($before->codes),
                    self::lines($data->codes),
                );
            }
            if ($request->status === EstadoSolicitudPaa::Returned) {
                $detail = new AuditDetail([...$detail->header, 'Estado' => 'Devuelta → Pendiente'], $detail->columns, $detail->rows);
            }
            $this->store->update($id, $data);
            $this->store->saveEmployee($id, $employee);
            $this->keepEntry($id, $planId, $data);
            $this->record($audit, AuditAction::Edit, $request, $detail);
        });
    }

    /**
     * @param  bool  $asReviewer  the reviewer closes a request nobody will correct, whoever made it
     *
     * @throws InvalidPaa
     */
    public function annul(int $id, AuditContext $audit, bool $asReviewer = false): SolicitudPaa
    {
        return $this->transaction(function () use ($id, $audit, $asReviewer): SolicitudPaa {
            $request = $this->open($id, $asReviewer ? null : $audit->userId);
            $this->store->annul($id);
            $this->record($audit, AuditAction::Annul, $request, new AuditDetail([
                'Solicitud' => $request->number,
                'Vigencia' => $request->fiscalYear,
                'Tipo' => $request->type->label(),
                'Estado' => $request->status->label().' → Anulada',
            ]));

            return $request;
        });
    }

    private function keepEntry(int $id, int $planId, DatosSolicitudCertificado|DatosModificacionPaa $data): void
    {
        if ($data instanceof DatosSolicitudCertificado) {
            $this->store->keepRequested($id, (new PaaStore($this->connection))->lock($planId) ?? []);
        }
    }

    /**
     * The request, locked, when that user may still change it.
     *
     * @param  ?int  $userId  null for whoever made it
     *
     * @throws InvalidPaa
     */
    private function open(int $id, ?int $userId): SolicitudPaa
    {
        $request = $this->store->lock($id);
        if ($request === null || ($userId !== null && $request->requesterId !== $userId)) {
            throw new InvalidPaa(self::NOT_FOUND);
        }
        if (! $request->status->isOpen()) {
            throw new InvalidPaa($request->lockReason());
        }

        return $request;
    }

    /**
     * @throws InvalidPaa when a modification leaves the entry as it is
     */
    private function assertChanges(Paa $entry, DatosSolicitudCertificado|DatosModificacionPaa $data): void
    {
        if (! $data instanceof DatosModificacionPaa) {
            return;
        }
        $after = $entry->withData($data->entry);
        if ($this->fields->of($entry) === $this->fields->of($after) && array_diff($entry->codes, $after->codes) === [] && array_diff($after->codes, $entry->codes) === []) {
            throw new InvalidPaa('La solicitud no cambia ningún dato del PAA.');
        }
    }

    /**
     * @param  Paa  $before  the entry, or the proposal being edited
     * @param  array<string, string>  $context
     * @param  array<string, string>  $extraBefore  what else the request had, when it is edited
     * @param  array<string, string>  $extraAfter
     */
    private function changes(SolicitudPaa $request, Paa $entry, Paa $before, DatosModificacionPaa $data, array $context, array $extraBefore = [], array $extraAfter = []): AuditDetail
    {
        $after = $entry->withData($data->entry);

        return AuditDetail::changes(
            [...self::context($request, $entry), ...$context],
            [...$extraBefore, ...$this->fields->of($before)],
            [...$extraAfter, ...$this->fields->of($after)],
            ['Código UNSPSC'],
            CamposPaa::codes($before),
            CamposPaa::codes($after),
        );
    }

    /**
     * @return array<string, string>
     */
    private static function context(SolicitudPaa $request, Paa $entry): array
    {
        return ['Solicitud' => $request->number, 'Vigencia' => $request->fiscalYear, 'Tipo' => $request->type->label(), 'PAA' => $entry->number];
    }

    /**
     * @return array<string, string>
     */
    private static function certificateFields(DatosSolicitudCertificado $data): array
    {
        return ['Fecha del certificado' => $data->date, 'Valor a certificar' => AuditDetail::amount($data->value), 'Información complementaria' => $data->complement];
    }

    /**
     * @param  list<string>  $codes
     * @return list<list<string>>
     */
    private static function lines(array $codes): array
    {
        return array_map(static fn (string $code): array => [$code], $codes);
    }

    private function record(AuditContext $audit, AuditAction $action, SolicitudPaa $request, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, $request->number, $detail));
    }
}
