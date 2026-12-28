<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionRetenciones;

/**
 * De cuál cuenta bancaria salió o a cuál entró el dinero.
 */
final readonly class CuentaOrigen
{
    /** El motivo de la obligación o la nómina que aún no tiene egreso. */
    private const string PENDING = 'Pendiente de pago';

    /**
     * @param  string  $account  el número de la cuenta; '' si no se sabe
     * @param  string  $name  el banco o, sin cuenta, por qué no la hay
     */
    private function __construct(public string $account, public string $name)
    {
    }

    public static function bank(string $account, string $name): self
    {
        return new self($account, $name);
    }

    public static function none(string $reason): self
    {
        return new self('', $reason);
    }

    public static function pending(): self
    {
        return new self('', self::PENDING);
    }

    public function isPending(): bool
    {
        return $this->account === '' && $this->name === self::PENDING;
    }

    public function label(): string
    {
        return $this->account === '' ? $this->name : "{$this->account} - {$this->name}";
    }
}
