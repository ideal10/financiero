<?php

declare(strict_types=1);

namespace Modules\Tesoreria\MedioPago;

/**
 * Un medio de pago sin situación de fondos: por dónde se recauda o se paga lo
 * que no pasa por un banco de la entidad (FONPET, ADRES…).
 */
final readonly class MedioPago
{
    public function __construct(
        public UsoMedio $use,
        public int $number,
        public string $name,
        public string $account,
        public string $thirdParty,
        public bool $isActive,
    ) {
    }

    /**
     * @param  object  $row  fila de la tabla del uso
     */
    public static function fromRow(UsoMedio $use, object $row): self
    {
        return new self($use, (int) $row->id, trim((string) $row->nombre), trim((string) $row->cuentacontable), trim((string) $row->tercero), (string) $row->estado === 'S');
    }

    /** El uso y el número: lo que lo identifica entre las dos tablas (T1, N1). */
    public function code(): string
    {
        return $this->use->value.$this->number;
    }

    /**
     * @return array{UsoMedio, int}|null  null si no es un código
     */
    public static function parseCode(string $code): ?array
    {
        return preg_match('/^([TN])(\d{1,6})$/D', $code, $parts) === 1 ? [UsoMedio::from($parts[1]), (int) $parts[2]] : null;
    }

    /**
     * @return array<string, string>  etiqueta => valor, para la auditoría
     */
    public function auditHeader(): array
    {
        return [
            'Uso' => $this->use->label(),
            'Nombre' => $this->name,
            'Cuenta contable' => $this->account,
            'Tercero' => $this->thirdParty,
            'Estado' => $this->isActive ? 'Activo' : 'Inactivo',
        ];
    }
}
