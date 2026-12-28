<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CertificadoRetencion;

/**
 * Un certificado de retención como se expidió.
 */
final readonly class CertificadoRetencionDetail
{
    /** `tesocertificados_retencion.estado` => nombre. */
    public const array STATUSES = ['S' => 'Vigente', 'N' => 'Anulado'];

    /**
     * @param  string  $date  cuándo se expidió (Y-m-d)
     * @param  string  $verificationDigit  del NIT; '' si no tiene
     * @param  string  $city  donde se consignó lo retenido
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $status,
        public ConsultaRetenciones $request,
        public string $verificationDigit,
        public string $thirdPartyName,
        public string $city,
        public string $user,
        public RetencionesPracticadas $withheld,
    ) {
    }

    public function isActive(): bool
    {
        return $this->status === 'S';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** El documento del tercero, con su dígito de verificación. */
    public function identification(): string
    {
        return $this->request->thirdParty.($this->verificationDigit === '' ? '' : '-'.$this->verificationDigit);
    }

    /** "2026", o "2025 y 2026" si el periodo pasa de un año. */
    public function fiscalYear(): string
    {
        $years = range((int) substr($this->request->from, 0, 4), (int) substr($this->request->until, 0, 4));

        return count($years) === 1 ? (string) $years[0] : implode(', ', array_slice($years, 0, -1)).' y '.end($years);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'type' => $this->request->type->value,
            'type_label' => $this->request->type->label(),
            'third_party' => $this->request->thirdParty,
            'identification' => $this->identification(),
            'third_party_name' => $this->thirdPartyName,
            'from' => $this->request->from,
            'until' => $this->request->until,
            'fiscal_year' => $this->fiscalYear(),
            'is_single_retention' => $this->request->retention !== 0,
            'city' => $this->city,
            'user' => $this->user,
            ...$this->withheld->toArray(),
        ];
    }
}
