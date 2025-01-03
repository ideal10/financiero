<?php
    trait LiquidarTrait{
        public function getHtml(array $arrNovedades){
            $arrNeto = $arrNovedades['neto'];
            $arrNovedades = $arrNovedades['novedades'];
            $arrParafiscales = $arrNovedades['parafiscales'];
            $htmlLiquidacion="";
            $htmlDescuentos="";
            $total = count($arrNovedades);
            for ($i=0; $i < $total; $i++) {
                $arrNovDet = $arrNovedades[$i]['novedades'];
                $arrDescuentos = $arrNovedades[$i]['descuentos'];
                foreach ($arrDescuentos as $desc) {
                    $htmlDescuentos.='
                    <tr>
                        <td>'.$arrNovDet[0]['nombre_tercero'].'</td>
                        <td>'.$arrNovDet[0]['documento'].'</td>
                        <td class="text-center">'.$desc['cuota'].'</td>
                        <td>'.$desc['descripcion'].'</td>
                        <td class="text-right">'.formatNum($desc['valor']).'</td>
                    </tr>
                    ';
                }
                $htmlDescuentos.='
                    <tr class="bg-secondary fw-bold">
                        <td colspan="4" class="fw-bold text-right">Total</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_otros_desc']).'</td>
                    </tr>'
                ;
                foreach ($arrNovDet as $det) {
                    $htmlLiquidacion.='
                    <tr>
                        <td>'.$det['nombre'].'</td>
                        <td>'.$det['nombre_tercero'].'</td>
                        <td>'.$det['documento'].'</td>
                        <td class="text-right">'.formatNum($det['salario']).'</td>
                        <td class="text-center">'.$det['dias'].'</td>
                        <td class="text-right">'.formatNum($det['total']).'</td>
                        <td class="text-right">'.formatNum($det['valor_ibc']).'</td>
                        <td class="text-right">'.formatNum($det['valor_ibc_para']).'</td>
                        <td class="text-right">'.formatNum($det['valor_ibc_arl']).'</td>
                        <td class="text-right">'.formatNum($det['valor_arl']).'</td>
                        <td class="text-right">'.formatNum($det['valor_salud_empleado']).'</td>
                        <td class="text-right">'.formatNum($det['valor_salud_empresa']).'</td>
                        <td class="text-right">'.formatNum($det['valor_total_salud']).'</td>
                        <td class="text-right">'.formatNum($det['valor_pension_empleado']).'</td>
                        <td class="text-right">'.formatNum($det['valor_pension_empresa']).'</td>
                        <td class="text-right">'.formatNum($det['valor_total_pension']).'</td>
                        <td class="text-right">'.formatNum($det['valor_fondo']).'</td>
                        <td class="text-right">'.formatNum($det['valor_retencion']).'</td>
                        <td class="text-right">'.formatNum($det['valor_descuento']).'</td>
                        <td class="text-right">'.formatNum($det['valor_total_descuentos']).'</td>
                        <td class="text-right">'.formatNum($det['valor_neto']).'</td>
                        <td class="text-right">'.formatNum($det['valor_aporte_ccf']).'</td>
                        <td class="text-right">'.formatNum($det['valor_aporte_sena']).'</td>
                        <td class="text-right">'.formatNum($det['valor_aporte_icbf']).'</td>
                        <td class="text-right">'.formatNum($det['valor_aporte_inst']).'</td>
                        <td class="text-right">'.formatNum($det['valor_aporte_esap']).'</td>
                    </tr>
                    ';
                }
                $htmlLiquidacion.='
                    <tr class="bg-secondary fw-bold">
                        <td colspan="5" class="text-right">Total</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_valor']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_base_ibc']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_base_para']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_base_arl']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_arl']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_salud_empleado']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_salud_empresa']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_salud']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_pension_empleado']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_pension_empresa']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_pension']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_fondo']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_retencion']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_otros_desc']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_descuentos']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_neto']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_aporte_ccf']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_aporte_sena']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_aporte_icbf']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_aporte_inst']).'</td>
                        <td class="text-right">'.formatNum($arrNovedades[$i]['totales']['total_aporte_esap']).'</td>
                    </tr>
                ';
            }
            $htmlLiquidacion.='
                <tr class="bg-secondary fw-bold">
                    <td colspan="5" class="text-right">Neto</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_devengado']).'</td>
                    <td class="text-right">-</td>
                    <td class="text-right">-</td>
                    <td class="text-right">-</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_arl']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_salud_empleado']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_salud_empresa']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_total_salud']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_pension_empleado']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_pension_empresa']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_total_pension']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_fsp']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_retencion']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_otros_descuentos']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_total_descuentos']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_total_pagado']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_ccf']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_sena']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_icbf']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_inst']).'</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_esap']).'</td>
                </tr>
            ';
            $htmlParafiscales = '
                <tr>
                    <td>APORTES A CAJAS DE COMPENSACION FAMILIAR</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_ccf']).'</td>
                </tr>
                <tr>
                    <td>APORTES GENERALES AL SISTEMA DE RIESGOS LABORALES</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_arl']).'</td>
                </tr>
                <tr>
                    <td>	APORTES AL ICBF</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_icbf']).'</td>
                </tr>
                <tr>
                    <td>APORTES AL SENA</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_sena']).'</td>
                </tr>
                <tr>
                    <td>APORTES A LA ESAP</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_esap']).'</td>
                </tr>
                <tr>
                    <td>APORTES A ESCUELAS INDUSTRIALES E INSTITUTOS TECNICOS</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_inst']).'</td>
                </tr>
                <tr>
                    <td>TOTAL SALUD</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_total_salud']).'</td>
                </tr>
                <tr>
                    <td>TOTAL PENSION</td>
                    <td class="text-right">'.formatNum($arrNeto['neto_total_pension']).'</td>
                </tr>
            ';
            return array(
                "html_liquidacion"=>$htmlLiquidacion,
                "html_descuentos"=>$htmlDescuentos,
                "html_parafiscales"=>$htmlParafiscales
            );
        }
        public function calcNovedad($det,$arrFondoSolidario){
            $intBaseIBC = 0;
            $intBasePara = 0;
            $intBaseArl = 0;
            $intSaludEmpleado = 0;
            $intSaludEmpresa = 0;
            $intPensionEmpleado = 0;
            $intPensionEmpresa = 0;
            $intTotalSalud = 0;
            $intTotalPension = 0;
            $intFondoSolidario = 0;
            $intAporteCcf=0;
            $intAporteSena = 0;
            $intAporteIcbf = 0;
            $intAporteInst = 0;
            $intAporteEsap = 0;
            $intArl = 0;
            $totalPorcentajeSalud = $det['salud']+$det['salud_empresa'];
            $totalPorcentajePension = $det['pension']+$det['pension_empresa'];

            if($det['pse'] == "S"){
                $intBaseIBC = $det['total'];
                $intTotalSalud = $totalPorcentajeSalud*$intBaseIBC;
                $intSaludEmpleado = $intBaseIBC*$det['salud'];
            }
            if($det['psr']=="S"){
                $intBaseIBC = $det['total'];
                $intTotalSalud = $totalPorcentajeSalud*$intBaseIBC;
                $intSaludEmpresa = $intTotalSalud-$intSaludEmpleado;
            }
            if($det['ppe'] == "S"){
                $intTotalPension = $totalPorcentajePension*$intBaseIBC;
                $intPensionEmpleado = $intBaseIBC*$det['pension'];
                //Fondo Solidario
                $arrPorcentajeFondo = array_values(array_filter($arrFondoSolidario,function($e)use($intBaseIBC){
                    return $intBaseIBC >= $e['rangoinicial'] && $intBaseIBC <= $e['rangofinal'];
                }));
                if(!empty($arrPorcentajeFondo)){
                    $intFondoSolidario = $intBaseIBC*$arrPorcentajeFondo[0]['porcentaje'];
                }
            }
            if($det['ppr'] == "S"){
                $intTotalPension = $totalPorcentajePension*$intBaseIBC;
                $intPensionEmpleado = $intBaseIBC*$det['pension'];
                $intPensionEmpresa = $intTotalPension-$intPensionEmpleado;
            }
            //ARL
            if($det['parl'] =="S"){
                $intBaseArl = $det['total'];
                $intArl = $intBaseArl*$det['arl'];
            }
            //Parafiscales
            if($det['pccf'] =="S" || $det['picbf'] =="S" || $det['psena'] =="S" || $det['pitec'] =="S" || $det['pesap'] =="S"){
                $intBasePara = $det['total'];
                if($det['pccf'] =="S"){$intAporteCcf = $intBasePara*$det['aporte_ccf'];}
                if($det['picbf'] =="S"){$intAporteIcbf = $intBasePara*$det['aporte_icbf'];}
                if($det['psena'] =="S"){$intAporteSena = $intBasePara*$det['aporte_sena'];}
                if($det['pitec'] =="S"){$intAporteInst = $intBasePara*$det['aporte_inst'];}
                if($det['pesap'] =="S"){$intAporteEsap = $intBasePara*$det['aporte_esap'];}
            }
            if(isset($det['novedad'])){
                if($det['pse'] =="S"){
                    $intBaseIBC = ($det['salario']/$det['periodo'])*$det['dias'];
                    $intTotalSalud = $totalPorcentajeSalud*$intBaseIBC;
                    $intSaludEmpleado = $intBaseIBC*$det['salud'];
                    $intTotalSalud = $totalPorcentajeSalud*$intBaseIBC;
                    $intSaludEmpresa = $intTotalSalud-$intSaludEmpleado;
                    $intTotalPension = $totalPorcentajePension*$intBaseIBC;
                    $intPensionEmpleado = $intBaseIBC*$det['pension'];
                    $intTotalPension = $totalPorcentajePension*$intBaseIBC;
                    $intPensionEmpleado = $intBaseIBC*$det['pension'];
                    $intPensionEmpresa = $intTotalPension-$intPensionEmpleado;

                    //Fondo Solidario
                    $arrPorcentajeFondo = array_values(array_filter($arrFondoSolidario,function($e)use($intBaseIBC){
                        return $intBaseIBC >= $e['rangoinicial'] && $intBaseIBC <= $e['rangofinal'];
                    }));
                    if(!empty($arrPorcentajeFondo)){
                        $intFondoSolidario = $intBaseIBC*$arrPorcentajeFondo[0]['porcentaje'];
                    }
                }
                if($det['arl']=="S"){
                    $intBaseArl = ($det['salario']/$det['periodo'])*$det['dias'];
                    $intArl = $det['arl']*$intBaseArl;
                }
                if($det['pccf']=="S"){
                    $intBasePara = ($det['salario']/$det['periodo'])*$det['dias'];
                    //Parafiscales
                    $intAporteCcf = $intBasePara*$det['aporte_ccf'];
                    $intAporteIcbf = $intBasePara*$det['aporte_icbf'];
                    $intAporteSena = $intBasePara*$det['aporte_sena'];
                    $intAporteInst = $intBasePara*$det['aporte_inst'];
                    $intAporteEsap = $intBasePara*$det['aporte_esap'];
                }
            }

            return [
                "base_ibc"=>$intBaseIBC,
                "base_para"=>$intBasePara,
                "base_arl"=>$intBaseArl,
                "valor_arl"=>$intArl,
                "valor_salud_empleado"=>$intSaludEmpleado,
                "valor_salud_empresa"=>$intSaludEmpresa,
                "valor_total_salud"=>$intTotalSalud,
                "valor_pension_empleado"=>$intPensionEmpleado,
                "valor_pension_empresa"=>$intPensionEmpresa,
                "valor_total_pension"=>$intTotalPension,
                "valor_fondo"=>$intFondoSolidario,
                "valor_aporte_ccf"=>$intAporteCcf,
                "valor_aporte_sena"=>$intAporteSena,
                "valor_aporte_icbf"=>$intAporteIcbf,
                "valor_aporte_inst"=>$intAporteInst,
                "valor_aporte_esap"=>$intAporteEsap
            ];
        }
    }

?>
