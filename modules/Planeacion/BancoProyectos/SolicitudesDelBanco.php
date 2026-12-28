<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use Illuminate\Database\Connection;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyecto;

/**
 * Qué recursos de un proyecto están en solicitudes sin anular y cuánto se
 * certificó de cada uno: esos no se pueden quitar del banco.
 */
final readonly class SolicitudesDelBanco
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array<string, array{solicitud: int, certificado: float}>  por RecursosBanco::llave(); solicitud es la primera que lo usa
     */
    public function deProyecto(int $proyecto): array
    {
        $usos = [];
        foreach ($this->db->table('plan_solicitud_proyectos_det as d')->join('plan_solicitud_proyectos_cab as s', 's.id', '=', 'd.solicitud_id')
            ->where('d.banco_proyecto_id', $proyecto)->where('s.estado', '<>', 'N')->orderBy('s.id')
            ->select('s.id', 's.fecha_solicitud', 'd.indicador', 'd.meta', 'd.fuente', 'd.medio_pago', 'd.valor')
            ->selectSub($this->db->table('contrasolicitudproyecto as c')->selectRaw('COUNT(*)')->whereColumn('c.solicitud_id', 's.id')->where('c.estado', CertificadoProyecto::VIGENTE), 'certificados')
            ->get() as $fila) {
            $llave = RecursosBanco::llave(['vigencia' => substr((string) $fila->fecha_solicitud, 0, 4)] + (array) $fila);
            $usos[$llave] ??= ['solicitud' => (int) $fila->id, 'certificado' => 0.0];
            $usos[$llave]['certificado'] = round($usos[$llave]['certificado'] + ($fila->certificados > 0 ? (float) $fila->valor : 0.0), 2);
        }

        return $usos;
    }
}
