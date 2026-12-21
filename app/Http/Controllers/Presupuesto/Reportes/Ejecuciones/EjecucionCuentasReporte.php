<?php

namespace App\Http\Controllers\Presupuesto\Reportes\Ejecuciones;

class EjecucionCuentasReporte extends EjecucionCuentasFiltro
{
    private $tipo;

    public function __construct($tipo)
    {
        $this->tipo = $tipo;
        parent::__construct($tipo);
    }

    public function getHtml($arrDatos)
    {
        return $this->getHtmlIngresos($arrDatos);
    }

    private function getHtmlIngresos($arrDatos)
    {
        $colspan = 10;
        $arrSecciones = $arrDatos['datos'];
        $html = '
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center bg-blue-water"><th colspan="'.$colspan.'">Ejecución presupuestal de ingresos</th></tr>
                    <tr class="text-center bg-blue-water">
                        <th>Rubro</th>
                        <th>Descripción</th>
                        <th>Inicial</th>
                        <th>Adición</th>
                        <th>Reducción</th>
                        <th>Definitivo</th>
                        <th>Recaudo</th>
                        <th>Saldo por recaudar</th>
                        <th>En ejecución %</th>
                    </tr>
            ';
        $htmlBody = "";
        foreach ($arrSecciones as $seccion) {
            $dependencias = $seccion['dependencias'];
            $htmlBody .= '<tr class="bg-blue-water" ><td colspan="'.$colspan.'">Sección: '.$seccion['codigo']." - ".$seccion['nombre'].'</td></tr>';
            $htmlBody .= '
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total ingresos</td>
                        <td class="text-right" title="Inicial">'.formatNum($seccion['resumen']['inicial'], 2).'</td>
                        <td class="text-right" title="Adiciones">'.formatNum($seccion['resumen']['adicion'], 2).'</td>
                        <td class="text-right" title="Reducciones">'.formatNum($seccion['resumen']['reduccion'], 2).'</td>
                        <td class="text-right" title="Definitivo">'.formatNum($seccion['resumen']['definitivo'], 2).'</td>
                        <td class="text-right" title="Recaudo">'.formatNum($seccion['resumen']['recaudo'], 2).'</td>
                        <td class="text-right" title="Saldo por recaudar">'.formatNum($seccion['resumen']['saldo'], 2).'</td>
                        <td class="text-center" title="En ejecución %">'.$seccion['resumen']['porcentaje_ejecucion'].'</td>
                    </tr>
                ';
            foreach ($dependencias as $dependencia) {
                $htmlBody .= '<tr class="bg-blue-water" ><td colspan="'.$colspan.'">Dependencia: '.$dependencia['codigo']." - ".$dependencia['nombre'].'</td></tr>';
                $htmlBody .= '
                        <tr class="bg-blue-light">
                            <td class="text-start"></td>
                            <td class="text-start">Total ingresos</td>
                            <td class="text-right" title="Inicial">'.formatNum($dependencia['resumen']['inicial'], 2).'</td>
                            <td class="text-right" title="Adiciones">'.formatNum($dependencia['resumen']['adicion'], 2).'</td>
                            <td class="text-right" title="Reducciones">'.formatNum($dependencia['resumen']['reduccion'], 2).'</td>
                            <td class="text-right" title="Definitivo">'.formatNum($dependencia['resumen']['definitivo'], 2).'</td>
                            <td class="text-right" title="Recaudo">'.formatNum($dependencia['resumen']['recaudo'], 2).'</td>
                            <td class="text-right" title="Saldo por recaudar">'.formatNum($dependencia['resumen']['saldo'], 2).'</td>
                            <td class="text-center" title="En ejecución %">'.$dependencia['resumen']['porcentaje_ejecucion'].'</td>
                        </tr>
                    ';
                $detalles = $dependencia['detalle'];

                foreach ($detalles as $detalle) {
                    $estilosTipo = $detalle['tipo'] == "C" ? "bg-white cursor-pointer" : "bg-gray text-black-light fw-bold";
                    $nombre = $detalle['nombre'];
                    $auxiliar = "";

                    if ($detalle['tipo'] == "C") {
                        $auxiliar = 'ondblclick="mypop=window.open('."'".$detalle['auxiliar']."'".','."''".','."''".');mypop.focus();"';
                    }

                    $copiar = $detalle['tipo'] == "C" ?
                    '<button type="button"  onclick="navigator.clipboard.writeText('."'".$detalle['rubro_original']."'".')" class="btn btn-primary">copiar</button>'
                    : "";

                    $resaltar = $this->validarPresupuesto($detalle['definitivo_total'], 0, 0, 0, 0, 0) ? 'bg-warning' : '';
                    $htmlBody .= '
                            <tr onclick="navigator.clipboard.writeText('."'".$detalle['rubro_original']."'".')" class="'.$estilosTipo.' '.$resaltar.'" '.$auxiliar.'>
                                <td class="text-start" title="Rubro">
                                    <div class="d-flex gap-1 align-items-center">
                                        '.$copiar.'
                                        '.$detalle['rubro'].'
                                    </div>
                                </td>
                                <td class="text-start" title="Nombre del rubro">'.$nombre.'</td>
                                <td class="text-right" title="Inicial">'.formatNum($detalle['inicial'], 2).'</td>
                                <td class="text-right" title="Adiciones">'.formatNum($detalle['adicion'], 2).'</td>
                                <td class="text-right" title="Reducciones">'.formatNum($detalle['reduccion'], 2).'</td>
                                <td class="text-right" title="Definitivo">'.formatNum($detalle['definitivo'], 2).'</td>
                                <td class="text-right" title="Recaudo">'.formatNum($detalle['recaudo'], 2).'</td>
                                <td class="text-right" title="Saldo por recaudar">'.formatNum($detalle['saldo'], 2).'</td>
                                <td class="text-center" title="En ejecución %">'.$detalle['porcentaje_ejecucion'].'</td>
                            </tr>
                        ';
                }
            }
        }

        $html .= '</thead>
                <tbody>
                    <tr class="bg-blue-water" ><td colspan="'.$colspan.'">Total general</td></tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total ingresos</td>
                        <td class="text-right" title="Inicial">'.formatNum($arrDatos['resumen']['inicial'], 2).'</td>
                        <td class="text-right" title="Adiciones">'.formatNum($arrDatos['resumen']['adicion'], 2).'</td>
                        <td class="text-right" title="Reducciones">'.formatNum($arrDatos['resumen']['reduccion'], 2).'</td>
                        <td class="text-right" title="Definitivo">'.formatNum($arrDatos['resumen']['definitivo'], 2).'</td>
                        <td class="text-right" title="Recaudo">'.formatNum($arrDatos['resumen']['recaudo'], 2).'</td>
                        <td class="text-right" title="Saldo por recaudar">'.formatNum($arrDatos['resumen']['saldo'], 2).'</td>
                        <td class="text-center" title="En ejecución %">'.$arrDatos['resumen']['porcentaje_ejecucion'].'</td>
                    </tr>
                '.$htmlBody.'
                </tbody>
            </table>';
        return $html;
    }
}
