<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use Modules\Tesoreria\Egreso\FormaPago;

/**
 * Un cambio de banco ya hecho (`tesocambios_banco`): de dónde a dónde, quién,
 * cuándo y por qué.
 */
final readonly class CambioRegistrado
{
    public function __construct(
        public TipoDocumento $type,
        public int $number,
        public int $order,
        public string $changedAt,
        public string $user,
        public string $reason,
        public string $previousAccount,
        public string $newAccount,
        public string $previousNumber,
        public string $newNumber,
        public string $previousMethod,
        public string $newMethod,
        public string $previousReference,
        public string $newReference,
    ) {
    }

    /**
     * @param  string  $user  el nombre de quien lo hizo
     */
    public static function fromRow(object $row, string $user): self
    {
        return new self(
            TipoDocumento::from((string) $row->tipo),
            (int) $row->numero,
            (int) $row->orden,
            (string) $row->fecha,
            $user,
            (string) $row->causa,
            (string) $row->cuenta_ant,
            (string) $row->cuenta_nueva,
            (string) $row->numero_ant,
            (string) $row->numero_nuevo,
            (string) $row->forma_ant,
            (string) $row->forma_nueva,
            (string) $row->referencia_ant,
            (string) $row->referencia_nueva,
        );
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'type_label' => $this->type->ficha()->name,
            'number' => $this->number,
            'order' => $this->order,
            'date' => $this->changedAt,
            'user' => $this->user,
            'reason' => $this->reason,
            'previous_account' => $this->previousAccount,
            'new_account' => $this->newAccount,
            'previous_number' => $this->previousNumber,
            'new_number' => $this->newNumber,
            'previous_payment' => self::payment($this->previousMethod, $this->previousReference),
            'new_payment' => self::payment($this->newMethod, $this->newReference),
        ];
    }

    /** "Cheque 554". */
    private static function payment(string $method, string $reference): string
    {
        return trim(($method === '' ? '' : FormaPago::label($method, '')).' '.$reference);
    }
}
