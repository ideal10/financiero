<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

/**
 * Un acto administrativo guardado (`ccpetacuerdos`), como lo muestran las
 * pantallas y el PDF. `fromRow()` es el único lugar que lee las columnas
 * legacy.
 */
final readonly class ActoAdministrativo
{
    /** `estado` => como lo llaman las pantallas. */
    public const array STATUS_NAMES = ['S' => 'Activo', 'F' => 'Finalizado', 'N' => 'Anulado'];

    public const string ANNULLED = 'N';

    public const string ACTIVE = 'S';

    public function __construct(
        public int $id,
        public int $number,
        public string $fiscalYear,
        public string $date,
        public int $actType,
        public string $agreementType,
        public string $description,
        public float $initial,
        public float $addition,
        public float $reduction,
        public float $transfer,
        public string $file,
        public string $status,
    ) {
    }

    public static function fromRow(object $row): self
    {
        return new self(
            (int) $row->id_acuerdo,
            (int) $row->consecutivo,
            (string) $row->vigencia,
            (string) $row->fecha,
            (int) $row->tipo_acto_adm,
            (string) $row->tipo,
            (string) $row->numero_acuerdo,
            (float) $row->valorinicial,
            (float) $row->valoradicion,
            (float) $row->valorreduccion,
            (float) $row->valortraslado,
            (string) $row->archivo,
            (string) $row->estado,
        );
    }

    public function actTypeName(): string
    {
        return TipoActo::tryFrom($this->actType)?->label() ?? (string) $this->actType;
    }

    /**
     * Inicial o Modificación; cualquier otro código (algunas filas viejas
     * tienen "F") se muestra tal como está guardado.
     */
    public function agreementTypeName(): string
    {
        return TipoAcuerdo::tryFrom($this->agreementType)?->label() ?? $this->agreementType;
    }

    public function statusName(): string
    {
        return self::STATUS_NAMES[$this->status] ?? $this->status;
    }

    public function isInitial(): bool
    {
        return $this->agreementType === TipoAcuerdo::Inicial->value;
    }

    /**
     * Los campos que leen las pantallas, la búsqueda y el Excel.
     *
     * @return array{id: int, number: int, fiscalYear: string, date: string, actType: int, actTypeName: string, agreementType: string, agreementTypeName: string, description: string, initial: float, addition: float, reduction: float, transfer: float, file: string, status: string, statusName: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id, 'number' => $this->number, 'fiscalYear' => $this->fiscalYear, 'date' => $this->date,
            'actType' => $this->actType, 'actTypeName' => $this->actTypeName(),
            'agreementType' => $this->agreementType, 'agreementTypeName' => $this->agreementTypeName(),
            'description' => $this->description, 'initial' => $this->initial, 'addition' => $this->addition,
            'reduction' => $this->reduction, 'transfer' => $this->transfer, 'file' => $this->file,
            'status' => $this->status, 'statusName' => $this->statusName(),
        ];
    }
}
