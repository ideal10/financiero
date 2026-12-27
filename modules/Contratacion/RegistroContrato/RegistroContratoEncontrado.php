<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

/**
 * Una fila de la búsqueda de registros de contratos.
 */
final readonly class RegistroContratoEncontrado
{
    /**
     * @param  string  $principalNumber  el consecutivo del registro que extiende, si es una adición
     * @param  string  $date  d/m/Y
     * @param  string  $rps  los RP vigentes de su CDP, "12, 15"
     */
    public function __construct(
        public int $id,
        public string $fiscalYear,
        public int $number,
        public string $principalNumber,
        public string $date,
        public int $cdp,
        public string $contractNumber,
        public string $actNumber,
        public string $secopCode,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $purpose,
        public float $value,
        public string $status,
        public string $rps = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['vigencia'],
            (int) $row['codigo'],
            (string) ($row['codigo_principal'] ?? ''),
            date('d/m/Y', (int) strtotime((string) $row['fecha'])),
            (int) $row['cdp'],
            (string) $row['contrato'],
            empty($row['numero_acto']) ? '' : (string) $row['numero_acto'],
            (string) ($row['secop_codigo'] ?? ''),
            (string) $row['tercero'],
            (string) preg_replace('/\s+/', ' ', trim((string) ($row['nombre'] ?? ''))),
            (string) $row['objeto'],
            round((float) $row['valor'], 2),
            (string) $row['estado'],
            (string) ($row['rps'] ?? ''),
        );
    }

    public function statusName(): string
    {
        return RegistroContratoSearch::STATUS_NAMES[$this->status] ?? $this->status;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [...get_object_vars($this), 'statusName' => $this->statusName()];
    }
}
