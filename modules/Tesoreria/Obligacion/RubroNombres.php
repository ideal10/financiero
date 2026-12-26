<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Rp\LineaRp;

/**
 * El rubro completo de una línea y sus nombres, como sale en la ejecución de
 * gastos por dependencia.
 */
final readonly class RubroNombres
{
    private CatalogoRubros $catalog;

    public function __construct(Connection $db)
    {
        $this->catalog = new CatalogoRubros($db);
    }

    /**
     * @return array{rubro: string, rubro_name: string, section_name: string, validity_name: string}
     */
    public function of(LineaRp $line): array
    {
        $names = $this->catalog->describir(new LineaModificacion(
            '',
            LineaModificacion::GASTO,
            $line->expenseType,
            $line->budgetSection,
            $line->expenseValidity,
            $line->paymentMethod,
            $line->account,
            $line->source,
            $line->project,
            $line->program,
            $line->goal === '0' ? '' : $line->goal,
            $line->value,
        ), metaDelProyecto: false)->nombres;

        return [
            'rubro' => $names['rubro'],
            'rubro_name' => $names['nombre_rubro'],
            'section_name' => $names['nombre_dependencia'],
            'validity_name' => $names['nombre_vigencia'],
        ];
    }
}
