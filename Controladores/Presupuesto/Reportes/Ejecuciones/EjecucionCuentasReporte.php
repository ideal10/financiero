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
                        <td class="text-right" title="Inicial">'.formatNum($seccion['resumen']['inicial'],2).'</td>
                        <td class="text-right" title="Adiciones">'.formatNum($seccion['resumen']['total_adicion'],2).'</td>
                        <td class="text-right" title="Reducciones">'.formatNum($seccion['resumen']['total_reduccion'],2).'</td>
                        <td class="text-right" title="Definitivo">'.formatNum($seccion['resumen']['definitivo'],2).'</td>
                        <td class="text-right" title="Recaudo">'.formatNum($seccion['resumen']['recaudo'],2).'</td>
                        <td class="text-right" title="Saldo por recaudar">'.formatNum($seccion['resumen']['saldo'],2).'</td>
                        <td class="text-center" title="En ejecución %">'.$seccion['resumen']['porcentaje_ejecucion'].'</td>
                    </tr>
                ';
                foreach ($dependencias as $dependencia) {
                    $htmlBody.='<tr class="bg-blue-water" ><td colspan="'.$colspan.'">Dependencia: '.$dependencia['codigo']." - ".$dependencia['nombre'].'</td></tr>';
                    $htmlBody.='
                        <tr class="bg-blue-light">
                            <td class="text-start"></td>
                            <td class="text-start">Total ingresos</td>
                            <td class="text-right" title="Inicial">'.formatNum($dependencia['resumen']['inicial'],2).'</td>
                            <td class="text-right" title="Adiciones">'.formatNum($dependencia['resumen']['total_adicion'],2).'</td>
                            <td class="text-right" title="Reducciones">'.formatNum($dependencia['resumen']['total_reduccion'],2).'</td>
                            <td class="text-right" title="Definitivo">'.formatNum($dependencia['resumen']['definitivo'],2).'</td>
                            <td class="text-right" title="Recaudo">'.formatNum($dependencia['resumen']['recaudo'],2).'</td>
                            <td class="text-right" title="Saldo por recaudar">'.formatNum($dependencia['resumen']['saldo'],2).'</td>
                            <td class="text-center" title="En ejecución %">'.$dependencia['resumen']['porcentaje_ejecucion'].'</td>
                        </tr>
                    ';
                    $detalles = $dependencia['detalle'];

                    foreach ($detalles as $detalle) {
                        $estilosTipo = $detalle['tipo'] =="C" ? "bg-white cursor-pointer" : "bg-gray text-black-light fw-bold";
                        $nombre = $detalle['nombre'];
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
                                <td class="text-start" title="Rubro">
                                    <div class="d-flex gap-1 align-items-center">
                                        '.$copiar.'
                                        '.$detalle['rubro'].'
                                    </div>
                                </td>
                                <td class="text-start" title="Nombre del rubro">'.$nombre.'</td>
                                <td class="text-right" title="Inicial">'.formatNum($detalle['inicial'],2).'</td>
                                <td class="text-right" title="Adiciones">'.formatNum($detalle['total_adicion'],2).'</td>
                                <td class="text-right" title="Reducciones">'.formatNum($detalle['total_reduccion'],2).'</td>
                                <td class="text-right" title="Definitivo">'.formatNum($detalle['definitivo'],2).'</td>
                                <td class="text-right" title="Recaudo">'.formatNum($detalle['recaudo'],2).'</td>
                                <td class="text-right" title="Saldo por recaudar">'.formatNum($detalle['saldo'],2).'</td>
                                <td class="text-center" title="En ejecución %">'.$detalle['porcentaje_ejecucion'].'</td>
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
                        <td class="text-right" title="Inicial">'.formatNum($arrDatos['resumen']['inicial'],2).'</td>
                        <td class="text-right" title="Adiciones">'.formatNum($arrDatos['resumen']['adicion'],2).'</td>
                        <td class="text-right" title="Reducciones">'.formatNum($arrDatos['resumen']['reduccion'],2).'</td>
                        <td class="text-right" title="Definitivo">'.formatNum($arrDatos['resumen']['definitivo'],2).'</td>
                        <td class="text-right" title="Recaudo">'.formatNum($arrDatos['resumen']['recaudo'],2).'</td>
                        <td class="text-right" title="Saldo por recaudar">'.formatNum($arrDatos['resumen']['saldo'],2).'</td>
                        <td class="text-center" title="En ejecución %">'.$arrDatos['resumen']['porcentaje_ejecucion'].'</td>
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
                        <td class="text-right" title="Inicial">'.formatNum($seccion['gastos']['inicial'],2).'</td>
                        <td class="text-right" title="Adiciones">'.formatNum($seccion['gastos']['total_adicion'],2).'</td>
                        <td class="text-right" title="Reducciones">'.formatNum($seccion['gastos']['total_reduccion'],2).'</td>
                        <td class="text-right" title="Creditos">'.formatNum($seccion['gastos']['total_credito'],2).'</td>
                        <td class="text-right" title="Contracreditos">'.formatNum($seccion['gastos']['total_contracredito'],2).'</td>
                        <td class="text-right" title="Definitivo">'.formatNum($seccion['gastos']['definitivo'],2).'</td>
                        <td class="text-right" title="Disponibilidad">'.formatNum($seccion['gastos']['disponibilidad_actual'],2).'</td>
                        <td class="text-right" title="Compromisos">'.formatNum($seccion['gastos']['compromisos_actual'],2).'</td>
                        <td class="text-center" title="Porcentaje de ejecución">'.$seccion['gastos']['porcentaje_ejecucion'].'</td>
                        <td class="text-right" title="Obligaciones">'.formatNum($seccion['gastos']['obligacion'],2).'</td>
                        <td class="text-right" title="Pagos">'.formatNum($seccion['gastos']['pagos'],2).'</td>
                        <td class="text-center" title="Porcentaje de pagos">'.$seccion['gastos']['porcentaje_pagos'].'</td>
                        <td class="text-right" title="Saldo por disponer">'.formatNum($seccion['gastos']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right" title="Saldo por comprometer">'.formatNum($seccion['gastos']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right" title="Compromisos por ejecutar">'.formatNum($seccion['gastos']['saldo_por_obligar'],2).'</td>
                        <td class="text-right" title="Cuentas por pagar">'.formatNum($seccion['gastos']['saldo_por_pagar'],2).'</td>
                    </tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos funcionamiento</td>
                        <td class="text-right" title="Inicial">'.formatNum($seccion['funcionamiento']['inicial'],2).'</td>
                        <td class="text-right" title="Adiciones">'.formatNum($seccion['funcionamiento']['total_adicion'],2).'</td>
                        <td class="text-right" title="Reducciones">'.formatNum($seccion['funcionamiento']['total_reduccion'],2).'</td>
                        <td class="text-right" title="Creditos">'.formatNum($seccion['funcionamiento']['total_credito'],2).'</td>
                        <td class="text-right" title="Contracreditos">'.formatNum($seccion['funcionamiento']['total_contracredito'],2).'</td>
                        <td class="text-right" title="Definitivo">'.formatNum($seccion['funcionamiento']['definitivo'],2).'</td>
                        <td class="text-right" title="Disponibilidad">'.formatNum($seccion['funcionamiento']['disponibilidad_actual'],2).'</td>
                        <td class="text-right" title="Compromisos">'.formatNum($seccion['funcionamiento']['compromisos_actual'],2).'</td>
                        <td class="text-center" title="Porcentaje de ejecución">'.$seccion['funcionamiento']['porcentaje_ejecucion'].'</td>
                        <td class="text-right" title="Obligaciones">'.formatNum($seccion['funcionamiento']['obligacion'],2).'</td>
                        <td class="text-right" title="Pagos">'.formatNum($seccion['funcionamiento']['pagos'],2).'</td>
                        <td class="text-center" title="Porcentaje de pagos">'.$seccion['funcionamiento']['porcentaje_pagos'].'</td>
                        <td class="text-right" title="Saldo por disponer">'.formatNum($seccion['funcionamiento']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right" title="Saldo por comprometer">'.formatNum($seccion['funcionamiento']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right" title="Compromisos por ejecutar">'.formatNum($seccion['funcionamiento']['saldo_por_obligar'],2).'</td>
                        <td class="text-right" title="Cuentas por pagar">'.formatNum($seccion['funcionamiento']['saldo_por_pagar'],2).'</td>
                    </tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos inversión</td>
                        <td class="text-right" title="Inicial">'.formatNum($seccion['inversion']['inicial'],2).'</td>
                        <td class="text-right" title="Adiciones">'.formatNum($seccion['inversion']['total_adicion'],2).'</td>
                        <td class="text-right" title="Reducciones">'.formatNum($seccion['inversion']['total_reduccion'],2).'</td>
                        <td class="text-right" title="Creditos">'.formatNum($seccion['inversion']['total_credito'],2).'</td>
                        <td class="text-right" title="Contracreditos">'.formatNum($seccion['inversion']['total_contracredito'],2).'</td>
                        <td class="text-right" title="Definitivo">'.formatNum($seccion['inversion']['definitivo'],2).'</td>
                        <td class="text-right" title="Disponibilidad">'.formatNum($seccion['inversion']['disponibilidad_actual'],2).'</td>
                        <td class="text-right" title="Compromisos">'.formatNum($seccion['inversion']['compromisos_actual'],2).'</td>
                        <td class="text-center" title="Porcentaje de ejecución">'.$seccion['inversion']['porcentaje_ejecucion'].'</td>
                        <td class="text-right" title="Obligaciones">'.formatNum($seccion['inversion']['obligacion'],2).'</td>
                        <td class="text-right" title="Pagos">'.formatNum($seccion['inversion']['pagos'],2).'</td>
                        <td class="text-center" title="Porcentaje de pagos">'.$seccion['inversion']['porcentaje_pagos'].'</td>
                        <td class="text-right" title="Saldo por disponer">'.formatNum($seccion['inversion']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right" title="Saldo por comprometer">'.formatNum($seccion['inversion']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right" title="Compromisos por ejecutar">'.formatNum($seccion['inversion']['saldo_por_obligar'],2).'</td>
                        <td class="text-right" title="Cuentas por pagar">'.formatNum($seccion['inversion']['saldo_por_pagar'],2).'</td>
                    </tr>
                ';
                foreach ($dependencias as $dependencia) {
                    $htmlBody.='<tr class="bg-blue-water" ><td colspan="'.$colspan.'">Dependencia: '.$dependencia['codigo']." - ".$dependencia['nombre'].'</td></tr>';
                    $htmlBody.='
                        <tr class="bg-blue-light">
                            <td class="text-start"></td>
                            <td class="text-start">Total gastos</td>
                            <td class="text-right" title="Inicial">'.formatNum($dependencia['gastos']['inicial'],2).'</td>
                            <td class="text-right" title="Adiciones">'.formatNum($dependencia['gastos']['total_adicion'],2).'</td>
                            <td class="text-right" title="Reducciones">'.formatNum($dependencia['gastos']['total_reduccion'],2).'</td>
                            <td class="text-right" title="Creditos">'.formatNum($dependencia['gastos']['total_credito'],2).'</td>
                            <td class="text-right" title="Contracreditos">'.formatNum($dependencia['gastos']['total_contracredito'],2).'</td>
                            <td class="text-right" title="Definitivo">'.formatNum($dependencia['gastos']['definitivo'],2).'</td>
                            <td class="text-right" title="Disponibilidad">'.formatNum($dependencia['gastos']['disponibilidad_actual'],2).'</td>
                            <td class="text-right" title="Compromisos">'.formatNum($dependencia['gastos']['compromisos_actual'],2).'</td>
                            <td class="text-center" title="Porcentaje de ejecución">'.$dependencia['gastos']['porcentaje_ejecucion'].'</td>
                            <td class="text-right" title="Obligaciones">'.formatNum($dependencia['gastos']['obligacion'],2).'</td>
                            <td class="text-right" title="Pagos">'.formatNum($dependencia['gastos']['pagos'],2).'</td>
                            <td class="text-center" title="Porcentaje de pagos">'.$dependencia['gastos']['porcentaje_pagos'].'</td>
                            <td class="text-right" title="Saldo por disponer">'.formatNum($dependencia['gastos']['saldo_por_apropiar'],2).'</td>
                            <td class="text-right" title="Saldo por comprometer">'.formatNum($dependencia['gastos']['saldo_por_comprometer'],2).'</td>
                            <td class="text-right" title="Compromisos por ejecutar">'.formatNum($dependencia['gastos']['saldo_por_obligar'],2).'</td>
                            <td class="text-right" title="Cuentas por pagar">'.formatNum($dependencia['gastos']['saldo_por_pagar'],2).'</td>
                        </tr>
                        <tr class="bg-blue-light">
                            <td class="text-start"></td>
                            <td class="text-start">Total gastos funcionamiento</td>
                            <td class="text-right" title="Inicial">'.formatNum($dependencia['funcionamiento']['inicial'],2).'</td>
                            <td class="text-right" title="Adiciones">'.formatNum($dependencia['funcionamiento']['total_adicion'],2).'</td>
                            <td class="text-right" title="Reducciones">'.formatNum($dependencia['funcionamiento']['total_reduccion'],2).'</td>
                            <td class="text-right" title="Creditos">'.formatNum($dependencia['funcionamiento']['total_credito'],2).'</td>
                            <td class="text-right" title="Contracreditos">'.formatNum($dependencia['funcionamiento']['total_contracredito'],2).'</td>
                            <td class="text-right" title="Definitivo">'.formatNum($dependencia['funcionamiento']['definitivo'],2).'</td>
                            <td class="text-right" title="Disponibilidad">'.formatNum($dependencia['funcionamiento']['disponibilidad_actual'],2).'</td>
                            <td class="text-right" title="Compromisos">'.formatNum($dependencia['funcionamiento']['compromisos_actual'],2).'</td>
                            <td class="text-center" title="Porcentaje de ejecución">'.$dependencia['funcionamiento']['porcentaje_ejecucion'].'</td>
                            <td class="text-right" title="Obligaciones">'.formatNum($dependencia['funcionamiento']['obligacion'],2).'</td>
                            <td class="text-right" title="Pagos">'.formatNum($dependencia['funcionamiento']['pagos'],2).'</td>
                            <td class="text-center" title="Porcentaje de pagos">'.$dependencia['funcionamiento']['porcentaje_pagos'].'</td>
                            <td class="text-right" title="Saldo por disponer">'.formatNum($dependencia['funcionamiento']['saldo_por_apropiar'],2).'</td>
                            <td class="text-right" title="Saldo por comprometer">'.formatNum($dependencia['funcionamiento']['saldo_por_comprometer'],2).'</td>
                            <td class="text-right" title="Compromisos por ejecutar">'.formatNum($dependencia['funcionamiento']['saldo_por_obligar'],2).'</td>
                            <td class="text-right" title="Cuentas por pagar">'.formatNum($dependencia['funcionamiento']['saldo_por_pagar'],2).'</td>
                        </tr>
                        <tr class="bg-blue-light">
                            <td class="text-start"></td>
                            <td class="text-start">Total gastos inversión</td>
                            <td class="text-right" title="Inicial">'.formatNum($dependencia['inversion']['inicial'],2).'</td>
                            <td class="text-right" title="Adiciones">'.formatNum($dependencia['inversion']['total_adicion'],2).'</td>
                            <td class="text-right" title="Reducciones">'.formatNum($dependencia['inversion']['total_reduccion'],2).'</td>
                            <td class="text-right" title="Creditos">'.formatNum($dependencia['inversion']['total_credito'],2).'</td>
                            <td class="text-right" title="Contracreditos">'.formatNum($dependencia['inversion']['total_contracredito'],2).'</td>
                            <td class="text-right" title="Definitivo">'.formatNum($dependencia['inversion']['definitivo'],2).'</td>
                            <td class="text-right" title="Disponibilidad">'.formatNum($dependencia['inversion']['disponibilidad_actual'],2).'</td>
                            <td class="text-right" title="Compromisos">'.formatNum($dependencia['inversion']['compromisos_actual'],2).'</td>
                            <td class="text-center" title="Porcentaje de ejecución">'.$dependencia['inversion']['porcentaje_ejecucion'].'</td>
                            <td class="text-right" title="Obligaciones">'.formatNum($dependencia['inversion']['obligacion'],2).'</td>
                            <td class="text-right" title="Pagos">'.formatNum($dependencia['inversion']['pagos'],2).'</td>
                            <td class="text-center" title="Porcentaje de pagos">'.$dependencia['inversion']['porcentaje_pagos'].'</td>
                            <td class="text-right" title="Saldo por disponer">'.formatNum($dependencia['inversion']['saldo_por_apropiar'],2).'</td>
                            <td class="text-right" title="Saldo por comprometer">'.formatNum($dependencia['inversion']['saldo_por_comprometer'],2).'</td>
                            <td class="text-right" title="Compromisos por ejecutar">'.formatNum($dependencia['inversion']['saldo_por_obligar'],2).'</td>
                            <td class="text-right" title="Cuentas por pagar">'.formatNum($dependencia['inversion']['saldo_por_pagar'],2).'</td>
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
                                <td class="text-start" title="Rubro">
                                    <div class="d-flex gap-1 align-items-center">
                                        '.$copiar.'
                                        '.$detalle['rubro'].'
                                    </div>
                                </td>
                                <td class="text-start" title="Nombre del rubro">'.$nombre.'</td>
                                <td class="text-right" title="Inicial">'.formatNum($detalle['inicial'],2).'</td>
                                <td class="text-right" title="Adición">'.formatNum($detalle['total_adicion'],2).'</td>
                                <td class="text-right" title="Reducción">'.formatNum($detalle['total_reduccion'],2).'</td>
                                <td class="text-right" title="Crédito">'.formatNum($detalle['total_credito'],2).'</td>
                                <td class="text-right" title="Contracrédito">'.formatNum($detalle['total_contracredito'],2).'</td>
                                <td class="text-right" title="Definitivo">'.formatNum($detalle['definitivo'],2).'</td>
                                <td class="text-right" title="Disponibilidad">'.formatNum($detalle['disponibilidad_actual'],2).'</td>
                                <td class="text-right" title="Compromisos">'.formatNum($detalle['compromisos_actual'],2).'</td>
                                <td class="text-center" title="Porcentaje de ejecución">'.$detalle['porcentaje_ejecucion'].'</td>
                                <td class="text-right" title="Obligaciones">'.formatNum($detalle['obligacion'],2).'</td>
                                <td class="text-right" title="Pagos">'.formatNum($detalle['pagos'],2).'</td>
                                <td class="text-center" title="Porcentaje de pagos">'.$detalle['porcentaje_pagos'].'</td>
                                <td class="text-right" title="Saldo por disponer">'.formatNum($detalle['saldo_por_apropiar'],2).'</td>
                                <td class="text-right" title="Saldo por compromenter">'.formatNum($detalle['saldo_por_comprometer'],2).'</td>
                                <td class="text-right" title="Compromisos por ejecutar">'.formatNum($detalle['saldo_por_obligar'],2).'</td>
                                <td class="text-right" title="Cuentas por pagar">'.formatNum($detalle['saldo_por_pagar'],2).'</td>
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
                        <td class="text-right" title="Inicial">'.formatNum($arrDatos['gastos']['inicial'],2).'</td>
                        <td class="text-right" title="Adiciones">'.formatNum($arrDatos['gastos']['total_adicion'],2).'</td>
                        <td class="text-right" title="Reducciones">'.formatNum($arrDatos['gastos']['total_reduccion'],2).'</td>
                        <td class="text-right" title="Creditos">'.formatNum($arrDatos['gastos']['total_credito'],2).'</td>
                        <td class="text-right" title="Contracreditos">'.formatNum($arrDatos['gastos']['total_contracredito'],2).'</td>
                        <td class="text-right" title="Definitivo">'.formatNum($arrDatos['gastos']['definitivo'],2).'</td>
                        <td class="text-right" title="Disponibilidad">'.formatNum($arrDatos['gastos']['disponibilidad_actual'],2).'</td>
                        <td class="text-right" title="Compromisos">'.formatNum($arrDatos['gastos']['compromisos_actual'],2).'</td>
                        <td class="text-center" title="Porcentaje de ejecución">'.$arrDatos['gastos']['porcentaje_ejecucion'].'</td>
                        <td class="text-right" title="Obligaciones">'.formatNum($arrDatos['gastos']['obligacion'],2).'</td>
                        <td class="text-right" title="Pagos">'.formatNum($arrDatos['gastos']['pagos'],2).'</td>
                        <td class="text-center" title="Porcentaje de pagos">'.$arrDatos['gastos']['porcentaje_pagos'].'</td>
                        <td class="text-right" title="Saldo por disponer">'.formatNum($arrDatos['gastos']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right" title="Saldo por comprometer">'.formatNum($arrDatos['gastos']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right" title="Compromisos por ejecutar">'.formatNum($arrDatos['gastos']['saldo_por_obligar'],2).'</td>
                        <td class="text-right" title="Cuentas por pagar">'.formatNum($arrDatos['gastos']['saldo_por_pagar'],2).'</td>
                    </tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos funcionamiento</td>
                        <td class="text-right" title="Inicial">'.formatNum($arrDatos['funcionamiento']['inicial'],2).'</td>
                        <td class="text-right" title="Adiciones">'.formatNum($arrDatos['funcionamiento']['total_adicion'],2).'</td>
                        <td class="text-right" title="Reducciones">'.formatNum($arrDatos['funcionamiento']['total_reduccion'],2).'</td>
                        <td class="text-right" title="Creditos">'.formatNum($arrDatos['funcionamiento']['total_credito'],2).'</td>
                        <td class="text-right" title="Contracreditos">'.formatNum($arrDatos['funcionamiento']['total_contracredito'],2).'</td>
                        <td class="text-right" title="Definitivo">'.formatNum($arrDatos['funcionamiento']['definitivo'],2).'</td>
                        <td class="text-right" title="Disponibilidad">'.formatNum($arrDatos['funcionamiento']['disponibilidad_actual'],2).'</td>
                        <td class="text-right" title="Compromisos">'.formatNum($arrDatos['funcionamiento']['compromisos_actual'],2).'</td>
                        <td class="text-center" title="Porcentaje de ejecución">'.$arrDatos['funcionamiento']['porcentaje_ejecucion'].'</td>
                        <td class="text-right" title="Obligaciones">'.formatNum($arrDatos['funcionamiento']['obligacion'],2).'</td>
                        <td class="text-right" title="Pagos">'.formatNum($arrDatos['funcionamiento']['pagos'],2).'</td>
                        <td class="text-center" title="Porcentaje de pagos">'.$arrDatos['funcionamiento']['porcentaje_pagos'].'</td>
                        <td class="text-right" title="Saldo por disponer">'.formatNum($arrDatos['funcionamiento']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right" title="Saldo por comprometer">'.formatNum($arrDatos['funcionamiento']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right" title="Compromisos por ejecutar">'.formatNum($arrDatos['funcionamiento']['saldo_por_obligar'],2).'</td>
                        <td class="text-right" title="Cuentas por pagar">'.formatNum($arrDatos['funcionamiento']['saldo_por_pagar'],2).'</td>
                    </tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos inversión</td>
                        <td class="text-right" title="Inicial">'.formatNum($arrDatos['inversion']['inicial'],2).'</td>
                        <td class="text-right" title="Adiciones">'.formatNum($arrDatos['inversion']['total_adicion'],2).'</td>
                        <td class="text-right" title="Reducciones">'.formatNum($arrDatos['inversion']['total_reduccion'],2).'</td>
                        <td class="text-right" title="Creditos">'.formatNum($arrDatos['inversion']['total_credito'],2).'</td>
                        <td class="text-right" title="Contracreditos">'.formatNum($arrDatos['inversion']['total_contracredito'],2).'</td>
                        <td class="text-right" title="Definitivo">'.formatNum($arrDatos['inversion']['definitivo'],2).'</td>
                        <td class="text-right" title="Disponibilidad">'.formatNum($arrDatos['inversion']['disponibilidad_actual'],2).'</td>
                        <td class="text-right" title="Compromisos">'.formatNum($arrDatos['inversion']['compromisos_actual'],2).'</td>
                        <td class="text-center" title="Porcentaje de ejecución">'.$arrDatos['inversion']['porcentaje_ejecucion'].'</td>
                        <td class="text-right" title="Obligaciones">'.formatNum($arrDatos['inversion']['obligacion'],2).'</td>
                        <td class="text-right" title="Pagos">'.formatNum($arrDatos['inversion']['pagos'],2).'</td>
                        <td class="text-center" title="Porcentaje de pagos">'.$arrDatos['inversion']['porcentaje_pagos'].'</td>
                        <td class="text-right" title="Saldo por disponer">'.formatNum($arrDatos['inversion']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right" title="Saldo por comprometer">'.formatNum($arrDatos['inversion']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right" title="Compromisos por ejecutar">'.formatNum($arrDatos['inversion']['saldo_por_obligar'],2).'</td>
                        <td class="text-right" title="Cuentas por pagar">'.formatNum($arrDatos['inversion']['saldo_por_pagar'],2).'</td>
                    </tr>
                '.$htmlBody.'
                </tbody>
            </table>';
            return $html;
        }
    }
?>