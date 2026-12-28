<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CodigoNotaBancaria;

use Modules\Tesoreria\NotaBancaria\GastoBancario;

/**
 * `tesogastosbancarios.tipo`: lo que cobra el banco o lo que abona.
 */
enum TipoCodigo: string
{
    case Gasto = GastoBancario::EXPENSE;
    case Ingreso = 'I';

    /**
     * Como lo trata la nota: todo lo que no es gasto es ingreso.
     */
    public static function de(string $type): self
    {
        return self::tryFrom($type) ?? self::Ingreso;
    }

    public function label(): string
    {
        return match ($this) {
            self::Gasto => 'Gasto (lo cobra el banco)',
            self::Ingreso => 'Ingreso (lo abona el banco)',
        };
    }
}
