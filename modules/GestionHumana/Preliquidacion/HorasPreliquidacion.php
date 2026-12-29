<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

use Illuminate\Database\Connection;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRepository;

/**
 * Entre cuántas horas se divide el salario de una preliquidación para saber cuánto
 * vale una. Una nueva usa las de su año; una guardada conserva las suyas aunque
 * después cambien las del año (docs/es/gestion-humana/variables-generales.md).
 */
final readonly class HorasPreliquidacion
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  int  $vigencia  el año que se calcula: si a una guardada se le cambia, usa las del nuevo
     * @param  int  $id  0 si es nueva
     *
     * @throws SinVariablesGenerales si el año no tiene horas
     */
    public function de(int $vigencia, int $id = 0): int
    {
        $guardadas = $id === 0 ? 0 : (int) $this->db->table('hum_novedadespagos_cab')
            ->where('id', $id)->where('vigencia', (string) $vigencia)->value('horas_mensuales');
        if ($guardadas > 0) {
            return $guardadas;
        }
        $delAnio = (new VariablesGeneralesRepository($this->db))->deVigencia($vigencia)->horasMensuales;

        return $delAnio > 0 ? $delAnio : throw SinVariablesGenerales::sinHoras($vigencia);
    }
}
