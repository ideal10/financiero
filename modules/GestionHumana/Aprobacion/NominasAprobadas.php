<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/** Qué nóminas de un mes están aprobadas, para que AMS no anule la planilla de la que salieron. */
final readonly class NominasAprobadas
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Las de empleados y las planillas de aportes, por su número. Al anular la
     * aprobación de un empleado la liquidación vuelve a `S`, pero sigue aprobada
     * mientras quede la de otro.
     *
     * @return list<array{id: int, estado: string}>
     */
    public function del(int $vigencia, int $mes): array
    {
        return array_values($this->db->table('humnomina as n')
            ->where('n.vigencia', $vigencia)->where('n.mes', $mes)->where('n.estado', '<>', 'N')
            ->where(static fn (Builder $query) => $query->where('n.estado', 'P')
                ->orWhereExists(static fn (Builder $activa) => $activa->selectRaw('1')->from(AprobacionReader::TABLA.' as a')
                    ->whereColumn('a.id_nom', 'n.id_nom')->where('a.tipo_mov', AprobacionReader::MOVIMIENTO)->where('a.estado', 'S')))
            ->orderBy('n.id_nom')->get(['n.id_nom', 'n.estado'])
            ->map(static fn (object $nomina): array => ['id' => (int) $nomina->id_nom, 'estado' => (string) $nomina->estado])->all());
    }
}
