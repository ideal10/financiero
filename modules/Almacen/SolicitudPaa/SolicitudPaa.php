<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

use Modules\Almacen\Adquisiciones\Paa;

/**
 * A request about one entry of the procurement plan (`inve_solicitud_paa`):
 * to certify part of its value or to modify it.
 */
final readonly class SolicitudPaa
{
    /**
     * @param  int  $planId  `contraplancompras.id`
     * @param  string  $createdAt  Y-m-d H:i:s
     * @param  float  $value  to certify; 0 in a modification
     * @param  string  $certificateDate  Y-m-d, the date asked for the certificate; '' in a modification
     * @param  string  $complement  additional information the certificate prints
     * @param  string  $reason  why the entry is modified
     * @param  string  $remark  what the reviewer answered
     * @param  ?int  $certificateId  the certificate its approval issued
     * @param  ?Paa  $entry  the entry as it was when the certificate was asked for: what the certificate
     *                       prints; null in a modification
     * @param  ?SolicitantePaa  $employee  who asks for it and signs it; $requesterId is the user who typed it
     */
    public function __construct(
        public int $id,
        public string $number,
        public string $fiscalYear,
        public TipoSolicitudPaa $type,
        public int $planId,
        public EstadoSolicitudPaa $status,
        public int $requesterId,
        public string $requesterName,
        public string $createdAt,
        public float $value,
        public string $certificateDate,
        public string $complement,
        public string $reason,
        public string $reviewerName,
        public string $reviewedAt,
        public string $remark,
        public ?int $certificateId,
        public ?Paa $entry = null,
        public ?SolicitantePaa $employee = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  the table's columns, with solicitante and revisor: the users' names
     */
    public static function fromRow(array $row): self
    {
        $entry = is_string($row['paa_datos'] ?? null) ? json_decode($row['paa_datos'], true) : null;

        return new self(
            id: (int) $row['id'],
            number: (string) $row['consecutivo'],
            fiscalYear: (string) $row['vigencia'],
            type: TipoSolicitudPaa::from((string) $row['tipo']),
            planId: (int) $row['paa_id'],
            status: EstadoSolicitudPaa::from((string) $row['estado']),
            requesterId: (int) $row['usuario_id'],
            requesterName: trim((string) ($row['solicitante'] ?? '')),
            createdAt: (string) $row['fecha_registro'],
            value: (float) $row['valor'],
            certificateDate: (string) $row['fecha_certificado'],
            complement: (string) $row['informacion'],
            reason: (string) $row['motivo'],
            reviewerName: trim((string) ($row['revisor'] ?? '')),
            reviewedAt: (string) $row['fecha_revision'],
            remark: (string) $row['observacion'],
            certificateId: $row['certificado_id'] === null ? null : (int) $row['certificado_id'],
            entry: is_array($entry) ? Paa::fromRow($entry) : null,
            employee: SolicitantePaa::fromRow($row),
        );
    }

    /**
     * Why it can be neither edited nor annulled any more, or ''.
     */
    public function lockReason(): string
    {
        return $this->status->isOpen() ? '' : "La solicitud {$this->number} está ".mb_strtolower($this->status->label()).'.';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'year' => $this->fiscalYear,
            'type' => $this->type->value,
            'type_name' => $this->type->label(),
            'plan_id' => $this->planId,
            'status' => $this->status->value,
            'status_name' => $this->status->label(),
            'requester' => $this->requesterName,
            'employee' => $this->employee?->toArray(),
            'created_at' => $this->createdAt,
            'value' => $this->value,
            'certificate_date' => $this->certificateDate,
            'complement' => $this->complement,
            'reason' => $this->reason,
            'reviewer' => $this->reviewerName,
            'reviewed_at' => $this->reviewedAt,
            'remark' => $this->remark,
        ];
    }
}
