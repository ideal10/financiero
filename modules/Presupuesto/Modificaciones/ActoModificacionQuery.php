<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use Illuminate\Database\Connection;

/**
 * Los actos administrativos a los que se les registra una modificación, como
 * los listaba ModificacionesModel::selectActosAdministrativos(): de la
 * vigencia, que no sean de presupuesto inicial y con valor para esa
 * modificación, del más reciente al más antiguo. Los de Planeación salen de
 * `plan_acuerdos` con las mismas reglas.
 */
final readonly class ActoModificacionQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  bool  $soloActivos  true: solo los activos (para registrar);
     *                             false: también los finalizados (para consultar)
     * @return list<ActoModificable>
     */
    public function actos(TipoModificacion $tipo, string $vigencia, bool $soloActivos, bool $planeacion = false): array
    {
        $query = $this->db->table($planeacion ? 'plan_acuerdos' : 'ccpetacuerdos')
            ->where('vigencia', $vigencia)
            ->where('tipo', '!=', 'I')
            ->where($tipo->columnaValor(), '>', 0)
            ->orderByDesc('id_acuerdo');
        $soloActivos ? $query->where('estado', ActoModificable::ACTIVO) : $query->where('estado', '!=', ActoModificable::ANULADO);

        return array_values($query->get()->map(fn (object $fila): ActoModificable => ActoModificable::fromRow($fila))->all());
    }

    /**
     * Los actos de Planeación que se pueden enlazar: de la vigencia y con
     * valor para esa modificación, activos o finalizados (Planeación los
     * finaliza al terminar), como los listaba getActoDetalle(). El que el
     * acto ya tiene enlazado va siempre, aunque no cumpla las reglas, para
     * poder mostrar su nombre.
     *
     * @return list<ActoModificable>
     */
    public function actosPlaneacion(TipoModificacion $tipo, string $vigencia, int $enlazado = 0): array
    {
        $actos = $this->actos($tipo, $vigencia, soloActivos: false, planeacion: true);
        if ($enlazado > 0 && ! in_array($enlazado, array_map(fn (ActoModificable $acto): int => $acto->id, $actos), true)) {
            $acto = $this->find($enlazado, planeacion: true);
            if ($acto !== null) {
                $actos[] = $acto;
            }
        }

        return $actos;
    }

    public function find(int $id, bool $planeacion = false): ?ActoModificable
    {
        $fila = $this->db->table($planeacion ? 'plan_acuerdos' : 'ccpetacuerdos')->where('id_acuerdo', $id)->first();

        return $fila === null ? null : ActoModificable::fromRow($fila);
    }
}
