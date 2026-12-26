<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Illuminate\Database\Connection;

/**
 * La primera fecha que admite un CDP nuevo de una vigencia por los CDP que ya
 * tiene. La usan el guardado, para rechazar, y la pantalla, para mostrarla.
 * Las dos reglas son distintas desde el legacy (ver docs/es/presupuesto/cdp-solicitud.md).
 */
final readonly class FechaMinimaCdp
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * CDP básico y de nómina: la del último CDP activo o completo, solo si la
     * entidad restringe las fechas (`configbasica.restriccion_fechas`).
     *
     * @return string|null Y-m-d, o null si la vigencia no tiene límite
     */
    public function restricted(string $fiscalYear): ?string
    {
        if ($this->db->table('configbasica')->value('restriccion_fechas') !== 'S') {
            return null;
        }
        $latest = $this->db->table('ccpetcdp')
            ->where('vigencia', $fiscalYear)
            ->whereIn('estado', ['S', 'C'])
            ->where('tipo_mov', '201')
            ->max('fecha');

        return $latest === null ? null : (string) $latest;
    }

    /**
     * CDP de una solicitud: la del último CDP no anulado, se restrinjan o no
     * las fechas. Aparte está la fecha de la solicitud.
     *
     * @return string|null Y-m-d, o null si la vigencia no tiene límite
     */
    public function forRequest(string $fiscalYear): ?string
    {
        $latest = $this->db->table('ccpetcdp')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->where('estado', '!=', 'N')
            ->max('fecha');

        return $latest === null ? null : (string) $latest;
    }
}
