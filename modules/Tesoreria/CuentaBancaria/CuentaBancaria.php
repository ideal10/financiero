<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CuentaBancaria;

/**
 * Una cuenta bancaria de la entidad (`tesobancosctas`). La identifica su
 * cuenta contable, donde queda todo lo que entra y sale de ella.
 */
final readonly class CuentaBancaria
{
    public function __construct(
        public string $account,
        public string $bank,
        public string $number,
        public string $type,
        public bool $isActive,
    ) {
    }

    /**
     * @param  object  $row  fila de `tesobancosctas`
     */
    public static function fromRow(object $row): self
    {
        return new self((string) $row->cuenta, trim((string) $row->tercero), trim((string) $row->ncuentaban), trim((string) $row->tipo), (string) $row->estado === 'S');
    }

    /**
     * @return array<string, string>  etiqueta => valor, para la auditoría
     */
    public function auditHeader(): array
    {
        return [
            'Cuenta contable' => $this->account,
            'Banco' => $this->bank,
            'Número' => $this->number,
            'Tipo' => $this->type,
            'Estado' => $this->isActive ? 'Activa' : 'Inactiva',
        ];
    }
}
