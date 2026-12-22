<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use Illuminate\Database\Connection;

/**
 * El número del próximo RP (201) de una vigencia. reserve() bloquea las
 * filas del año y tiene que ser lo primero que lee la transacción: así, un
 * guardado que espera a otro revisa después la fecha y los saldos con ese
 * RP ya guardado (ver Modules\Presupuesto\Cdp\ConsecutivoCdp).
 */
final readonly class ConsecutivoRp
{
    public function __construct(private Connection $db)
    {
    }

    public function reserve(string $fiscalYear): int
    {
        return 1 + (int) $this->db->table('ccpetrp')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->lockForUpdate()
            ->max('consvigencia');
    }
}
