<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use Illuminate\Database\Connection;

/**
 * La primera fecha que admite un RP nuevo de una vigencia por los RP que ya
 * tiene. La usan el guardado, para rechazar, y la pantalla, para mostrarla.
 */
final readonly class FechaMinimaRp
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * La del último RP no anulado ni reversado, solo si la entidad restringe
     * las fechas (`configbasica.restriccion_fechas`).
     *
     * @return string|null Y-m-d, o null si la vigencia no tiene límite
     */
    public function restricted(string $fiscalYear): ?string
    {
        if ($this->db->table('configbasica')->value('restriccion_fechas') !== 'S') {
            return null;
        }
        $latest = $this->db->table('ccpetrp')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->whereNotIn('estado', ['N', 'R'])
            ->max('fecha');

        return $latest === null ? null : (string) $latest;
    }
}
