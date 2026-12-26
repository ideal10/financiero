<?php

declare(strict_types=1);

namespace Modules\Planeacion\Documentos;

use Illuminate\Database\Connection;

/**
 * Las actividades que un proyecto tiene en el banco, por indicador.
 */
final readonly class ActividadesBancoQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<array{indicador: string, descripcion: string}>  en el orden en que se escribieron
     */
    public function deProyecto(int $proyecto): array
    {
        return $this->db->table('plan_banco_proyectos_det_actividades')->where('banco_proyecto_id', $proyecto)->orderBy('id')->get(['indicador', 'descripcion'])
            ->map(static fn (\stdClass $fila): array => ['indicador' => (string) $fila->indicador, 'descripcion' => trim((string) $fila->descripcion)])->all();
    }
}
