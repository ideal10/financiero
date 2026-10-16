<?php 
    HelperVarios::getFile("/Controladores/Presupuesto/Reportes/Ejecuciones/EjecucionCuentasFiltro");
    class EjecucionCuentasReporte extends EjecucionCuentasFiltro{
        private $tipo;

        public function __construct($tipo){
            $this->tipo = $tipo;
            parent::__construct($tipo);
        }

        public function getHtml($arrDatos){
            $html ="";
            if($this->tipo == "gastos"){
                $html = $this->getHtmlGastos($arrDatos);
            }else{
                $html = $this->getHtmlIngresos($arrDatos);
            }

            return $html;
        }

        private function getHtmlIngresos($arrDatos){
            $colspan=10;
            $arrSecciones = $arrDatos['datos'];
            $html='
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
            $htmlBody="";
            foreach ($arrSecciones as $seccion) {
                $dependencias = $seccion['dependencias'];
                $htmlBody.='<tr class="bg-blue-water" ><td colspan="'.$colspan.'">Sección: '.$seccion['codigo']." - ".$seccion['nombre'].'</td></tr>';
                $htmlBody.='
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total ingresos</td>
                        <td class="text-right">'.formatNum($seccion['resumen']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['resumen']['total_adicion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['resumen']['total_reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['resumen']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['resumen']['recaudo'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['resumen']['saldo'],2).'</td>
                        <td class="text-center">'.$seccion['resumen']['porcentaje_ejecucion'].'</td>
                    </tr>
                ';
                foreach ($dependencias as $dependencia) {
                    $htmlBody.='<tr class="bg-blue-water" ><td colspan="'.$colspan.'">Dependencia: '.$dependencia['codigo']." - ".$dependencia['nombre'].'</td></tr>';
                    $htmlBody.='
                        <tr class="bg-blue-light">
                            <td class="text-start"></td>
                            <td class="text-start">Total ingresos</td>
                            <td class="text-right">'.formatNum($dependencia['resumen']['inicial'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['resumen']['total_adicion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['resumen']['total_reduccion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['resumen']['definitivo'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['resumen']['recaudo'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['resumen']['saldo'],2).'</td>
                            <td class="text-center">'.$dependencia['resumen']['porcentaje_ejecucion'].'</td>
                        </tr>
                    ';
                    $detalles = $dependencia['detalle'];

                    foreach ($detalles as $detalle) {
                        $estilosTipo = $detalle['tipo'] =="C" ? "bg-white cursor-pointer" : "bg-gray text-black-light fw-bold";
                        $nombre = $detalle['nombre'];
                        $fuente ="";
                        $auxiliar ="";

                        if($detalle['tipo']=="C"){
                            $auxiliar = 'ondblclick="mypop=window.open('."'".$detalle['auxiliar']."'".','."''".','."''".');mypop.focus();"';
                        }

                        $copiar = $detalle['tipo']=="C" ? 
                        '<button type="button"  onclick="navigator.clipboard.writeText('."'".$detalle['rubro_original']."'".')" class="btn btn-primary">copiar</button>' 
                        : "";

                        if($this->validarPresupuesto($detalle['definitivo'],0,0,0,0,0)){$resaltar = 'bg-warning';}
                        $htmlBody.='
                            <tr onclick="navigator.clipboard.writeText('."'".$detalle['rubro_original']."'".')" class="'.$estilosTipo.' '.$resaltar.'" '.$auxiliar.'>
                                <td class="text-start">
                                    <div class="d-flex gap-1 align-items-center">
                                        '.$copiar.'
                                        '.$detalle['rubro'].'
                                    </div>
                                </td>
                                <td class="text-start">'.$nombre.'</td>
                                <td class="text-right">'.formatNum($detalle['inicial'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['total_adicion'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['total_reduccion'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['definitivo'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['recaudo'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['saldo'],2).'</td>
                                <td class="text-center">'.$detalle['porcentaje_ejecucion'].'</td>
                            </tr>
                        ';
                    }
                }
            }

            $html.='</thead>
                <tbody>
                    <tr class="bg-blue-water" ><td colspan="'.$colspan.'">Total general</td></tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total ingresos</td>
                        <td class="text-right">'.formatNum($arrDatos['resumen']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['resumen']['adicion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['resumen']['reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['resumen']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['resumen']['recaudo'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['resumen']['saldo'],2).'</td>
                        <td class="text-center">'.$arrDatos['resumen']['porcentaje_ejecucion'].'</td>
                    </tr>
                '.$htmlBody.'
                </tbody>
            </table>';
            return $html;
        }

        private function getHtmlGastos($arrDatos){
            $colspan=19;
            $arrSecciones = $arrDatos['datos'];
            $html='
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center bg-blue-water"><th colspan="'.$colspan.'">Ejecución presupuestal de gastos</th></tr>
                    <tr class="text-center bg-blue-water">
                        <th>Rubro</th>
                        <th>Descripción</th>
                        <th>Inicial</th>
                        <th>Adición</th>
                        <th>Reducción</th>
                        <th>Crédito</th>
                        <th>Contracrédito</th>
                        <th>Definitivo</th>
                        <th>Disponibilidad</th>
                        <th>Compromisos</th>
                        <th>% Compromisos</th>
                        <th>Obligaciones</th>
                        <th>Pagos</th>
                        <th>% Pagos</th>
                        <th>Saldo por disponer</th>
                        <th>Saldo por comprometer</th>
                        <th>Compromisos por ejecutar</th>
                        <th>Cuentas por pagar</th>
                    </tr>
            ';
            $htmlBody="";
            foreach ($arrSecciones as $seccion) {
                $dependencias = $seccion['dependencias'];
                $htmlBody.='<tr class="bg-blue-water" ><td colspan="'.$colspan.'">Sección: '.$seccion['codigo']." - ".$seccion['nombre'].'</td></tr>';
                $htmlBody.='
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['total_adicion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['total_reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['total_credito'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['total_contracredito'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['disponibilidad_actual'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['compromisos_actual'],2).'</td>
                        <td class="text-center">'.$seccion['gastos']['porcentaje_ejecucion'].'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['obligacion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['pagos'],2).'</td>
                        <td class="text-center">'.$seccion['gastos']['porcentaje_pagos'].'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['saldo_por_obligar'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['saldo_por_pagar'],2).'</td>
                    </tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos funcionamiento</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['total_adicion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['total_reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['total_credito'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['total_contracredito'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['disponibilidad_actual'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['compromisos_actual'],2).'</td>
                        <td class="text-center">'.$seccion['funcionamiento']['porcentaje_ejecucion'].'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['obligacion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['pagos'],2).'</td>
                        <td class="text-center">'.$seccion['funcionamiento']['porcentaje_pagos'].'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['saldo_por_obligar'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['saldo_por_pagar'],2).'</td>
                    </tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos inversión</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['total_adicion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['total_reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['total_credito'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['total_contracredito'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['disponibilidad_actual'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['compromisos_actual'],2).'</td>
                        <td class="text-center">'.$seccion['inversion']['porcentaje_ejecucion'].'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['obligacion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['pagos'],2).'</td>
                        <td class="text-center">'.$seccion['inversion']['porcentaje_pagos'].'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['saldo_por_obligar'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['saldo_por_pagar'],2).'</td>
                    </tr>
                ';
                foreach ($dependencias as $dependencia) {
                    $htmlBody.='<tr class="bg-blue-water" ><td colspan="'.$colspan.'">Dependencia: '.$dependencia['codigo']." - ".$dependencia['nombre'].'</td></tr>';
                    $htmlBody.='
                        <tr class="bg-blue-light">
                            <td class="text-start"></td>
                            <td class="text-start">Total gastos</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['inicial'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['total_adicion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['total_reduccion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['total_credito'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['total_contracredito'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['definitivo'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['disponibilidad_actual'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['compromisos_actual'],2).'</td>
                            <td class="text-center">'.$dependencia['gastos']['porcentaje_ejecucion'].'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['obligacion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['pagos'],2).'</td>
                            <td class="text-center">'.$dependencia['gastos']['porcentaje_pagos'].'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['saldo_por_apropiar'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['saldo_por_comprometer'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['saldo_por_obligar'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['saldo_por_pagar'],2).'</td>
                        </tr>
                        <tr class="bg-blue-light">
                            <td class="text-start"></td>
                            <td class="text-start">Total gastos funcionamiento</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['inicial'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['total_adicion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['total_reduccion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['total_credito'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['total_contracredito'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['definitivo'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['disponibilidad_actual'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['compromisos_actual'],2).'</td>
                            <td class="text-center">'.$dependencia['funcionamiento']['porcentaje_ejecucion'].'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['obligacion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['pagos'],2).'</td>
                            <td class="text-center">'.$dependencia['funcionamiento']['porcentaje_pagos'].'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['saldo_por_apropiar'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['saldo_por_comprometer'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['saldo_por_obligar'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['saldo_por_pagar'],2).'</td>
                        </tr>
                        <tr class="bg-blue-light">
                            <td class="text-start"></td>
                            <td class="text-start">Total gastos inversión</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['inicial'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['total_adicion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['total_reduccion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['total_credito'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['total_contracredito'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['definitivo'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['disponibilidad_actual'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['compromisos_actual'],2).'</td>
                            <td class="text-center">'.$dependencia['inversion']['porcentaje_ejecucion'].'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['obligacion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['pagos'],2).'</td>
                            <td class="text-center">'.$dependencia['inversion']['porcentaje_pagos'].'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['saldo_por_apropiar'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['saldo_por_comprometer'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['saldo_por_obligar'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['saldo_por_pagar'],2).'</td>
                        </tr>
                    ';
                    $detalles = $dependencia['detalle'];
                    foreach ($detalles as $detalle) {
                        $estilosTipo = $detalle['tipo'] =="C" ? "bg-white cursor-pointer" : "bg-gray text-black-light fw-bold";
                        $nombre = $detalle['nombre'];
                        $auxiliar ="";
                        if($detalle['tipo']=="C"){

                            $auxiliar = 'ondblclick="mypop=window.open('."'".$detalle['auxiliar']."'".','."''".','."''".');mypop.focus();"';
                        }else{
                            $detalle['tipo_inversion'] = $detalle['tipo_inversion'] == "programatico" ? "indicador" : $detalle['tipo_inversion'];
                            $nombre = isset($detalle['tipo_inversion']) ? "$detalle[tipo_inversion]: $detalle[nombre]" : $nombre; 
                        }

                        $resaltar = $this->validarPresupuesto(
                            $detalle['definitivo'],
                            $detalle['total_disponibilidad_definitivo'],
                            $detalle['total_compromisos_definitivo'],
                            $detalle['total_obligaciones'],
                            $detalle['total_pagos'],
                            $detalle['definitivo']-$detalle['total_disponibilidad_definitivo']
                        );

                        $copiar = $detalle['tipo']=="C" ? 
                        '<button type="button"  onclick="navigator.clipboard.writeText('."'".$detalle['rubro_original']."'".')" class="btn btn-primary">copiar</button>' 
                        : "";

                        if($resaltar){$resaltar = 'bg-warning';}

                        $htmlBody.='
                            <tr onclick="navigator.clipboard.writeText('."'".$detalle['rubro_original']."'".')" class="'.$estilosTipo.' '.$resaltar.'" '.$auxiliar.'>
                                <td class="text-start">
                                    <div class="d-flex gap-1 align-items-center">
                                        '.$copiar.'
                                        '.$detalle['rubro'].'
                                    </div>
                                </td>
                                <td class="text-start">'.$nombre.'</td>
                                <td class="text-right">'.formatNum($detalle['inicial'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['total_adicion'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['total_reduccion'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['total_credito'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['total_contracredito'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['definitivo'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['disponibilidad_actual'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['compromisos_actual'],2).'</td>
                                <td class="text-center">'.$detalle['porcentaje_ejecucion'].'</td>
                                <td class="text-right">'.formatNum($detalle['obligacion'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['pagos'],2).'</td>
                                <td class="text-center">'.$detalle['porcentaje_pagos'].'</td>
                                <td class="text-right">'.formatNum($detalle['saldo_por_apropiar'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['saldo_por_comprometer'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['saldo_por_obligar'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['saldo_por_pagar'],2).'</td>
                            </tr>
                        ';
                    }
                }
            }

            $html.='</thead>
                <tbody>
                    <tr class="bg-blue-water" ><td colspan="'.$colspan.'">Total general</td></tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['total_adicion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['total_reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['total_credito'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['total_contracredito'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['disponibilidad_actual'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['compromisos_actual'],2).'</td>
                        <td class="text-center">'.$arrDatos['gastos']['porcentaje_ejecucion'].'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['obligacion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['pagos'],2).'</td>
                        <td class="text-center">'.$arrDatos['gastos']['porcentaje_pagos'].'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['saldo_por_obligar'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['saldo_por_pagar'],2).'</td>
                    </tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos funcionamiento</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['total_adicion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['total_reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['total_credito'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['total_contracredito'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['disponibilidad_actual'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['compromisos_actual'],2).'</td>
                        <td class="text-center">'.$arrDatos['funcionamiento']['porcentaje_ejecucion'].'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['obligacion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['pagos'],2).'</td>
                        <td class="text-center">'.$arrDatos['funcionamiento']['porcentaje_pagos'].'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['saldo_por_obligar'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['saldo_por_pagar'],2).'</td>
                    </tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos inversión</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['total_adicion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['total_reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['total_credito'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['total_contracredito'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['disponibilidad_actual'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['compromisos_actual'],2).'</td>
                        <td class="text-center">'.$arrDatos['inversion']['porcentaje_ejecucion'].'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['obligacion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['pagos'],2).'</td>
                        <td class="text-center">'.$arrDatos['inversion']['porcentaje_pagos'].'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['saldo_por_obligar'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['saldo_por_pagar'],2).'</td>
                    </tr>
                '.$htmlBody.'
                </tbody>
            </table>';
            return $html;
        }
    }
?>