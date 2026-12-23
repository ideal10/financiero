<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

/**
 * De quién es un acto administrativo: los del presupuesto (`ccpetacuerdos`) o
 * los que Planeación registra antes para modificar sus proyectos
 * (`plan_acuerdos`), con las mismas columnas menos el enlace a Planeación.
 */
enum OrigenActo
{
    case Presupuesto;
    case Planeacion;

    public function tabla(): string
    {
        return $this === self::Presupuesto ? 'ccpetacuerdos' : 'plan_acuerdos';
    }

    /**
     * Las tablas con los rubros de sus modificaciones, por el nombre del valor
     * del acto que las autoriza.
     *
     * @return array{Adición: string, Reducción: string, Traslado: string}
     */
    public function tablasModificaciones(): array
    {
        $prefijo = $this === self::Presupuesto ? 'ccpet' : 'plan';

        return ['Adición' => $prefijo.'_adiciones', 'Reducción' => $prefijo.'_reducciones', 'Traslado' => $prefijo.'_traslados'];
    }
}
