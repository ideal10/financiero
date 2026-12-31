<?php

declare(strict_types=1);

namespace App\Http\Controllers\Contratacion;

use App\Database;
use App\Stylebook\Toolbar;
use Modules\Contratacion\ReporteContratos\FiltrosReporteContratos;
use Modules\Contratacion\Seguimiento\AporteAlPlan;
use Modules\Contratacion\Seguimiento\AportesAlPlanQuery;
use Modules\Contratacion\Seguimiento\ContratoSeguido;
use Modules\Contratacion\Seguimiento\ContratosQuery;
use Modules\Contratacion\Seguimiento\SituacionContrato;

/**
 * Contratación > Tablero: las gráficas de todos los contratos. El servidor da
 * los contratos y la pantalla los agrupa, para que un clic en una gráfica
 * filtre las demás sin volver a consultar.
 */
final class TableroController extends ContratacionController
{
    protected const string OPCION = 'contratacion/tablero';

    public function ver(): void
    {
        $this->exigir();
        $this->pagina('Tablero de contratación', 'Tablero/tablero.js', (new Toolbar(URL.'/contratacion/'))->windows(URL.self::MODULO)->toArray(), [
            'situaciones' => SituacionContrato::opciones(),
            'clases' => FiltrosReporteContratos::CLASES,
            'vigencia' => $this->ahora('Y'),
            'expedientes' => (bool) checkPermiso('r', 'contratacion/contratos/buscar'),
        ]);
    }

    public function datos(): void
    {
        $this->exigir(json: true);
        $this->responderCon(function (): array {
            $hoy = $this->ahora('Y-m-d');
            $contratos = (new ContratosQuery(Database::connection()))->todos($hoy);
            $aportes = (new AportesAlPlanQuery(Database::connection()))->de($contratos, $hoy);
            $dependencias = array_column($this->listas()['dependencia'], 'label', 'value');

            return ['contratos' => array_map(static fn (ContratoSeguido $seguido): array => $seguido->toRow() + [
                'fecha' => $seguido->contrato->principal->fecha,
                'clase' => $seguido->contrato->principal->esContrato() ? FiltrosReporteContratos::CONTRATOS : FiltrosReporteContratos::ACTOS,
                'dependencia' => $dependencias[$seguido->dependencia()] ?? 'Sin dependencia',
                'aportes' => array_map(static fn (AporteAlPlan $aporte): array => ['sector' => $aporte->sector ?: 'Sin sector', 'proyecto' => trim("{$aporte->bpin} - {$aporte->proyecto}", ' -'), 'valor' => $aporte->compromiso], $aportes[$seguido->contrato->principal->id] ?? []),
            ], $contratos)];
        }, 'No se pudo leer el tablero, inténtelo de nuevo.');
    }
}
