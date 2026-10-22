<?php
    require_once BASE_URL."/Librerias/core/Mysql.php";
    trait LiquidacionTrait{
        private $con;
        
        public function getDataT(array $arrNovedades){
            $arrNeto = $arrNovedades['neto'];
            $arrParafiscales = $arrNovedades['parafiscales'];
            $arrNewParafiscales[0] = $arrParafiscales['aporte_ccf'];
            $arrNewParafiscales[1] = $arrParafiscales['aporte_esap'];
            $arrNewParafiscales[2] = $arrParafiscales['aporte_icbf'];
            $arrNewParafiscales[3] = $arrParafiscales['aporte_inst'];
            $arrNewParafiscales[4] = $arrParafiscales['aporte_sena'];
            $arrNewParafiscales[5] = $arrParafiscales['aporte_arl'];
            $arrNewParafiscales[6] = $arrParafiscales['pension_empresa'];
            $arrNewParafiscales[7] = $arrParafiscales['salud_empresa'];
            $arrNovedades = $arrNovedades['novedades'];
            $arrLiquidacion = [];
            $arrDescuentos = [];
            $arrRetenciones = [];
            $total = count(is_array($arrNovedades ?? null) ? $arrNovedades : []);
            for ($i=0; $i < $total; $i++) {
                $arrNovDet = $arrNovedades[$i]['novedades'];
                $arrTempDescuentos = $arrNovedades[$i]['descuentos'];
                $arrTempRetenciones = $arrNovedades[$i]['retenciones'];
                $totalDescuento = 0;
                foreach ($arrTempDescuentos as $det) {
                    $totalDescuento+=$det['valor'];
                    array_push($arrDescuentos,array(
                        "nombre"=>$arrNovDet[0]['nombre_tercero'],
                        "documento"=>$arrNovDet[0]['documento'],
                        "cuota"=>$det['cuota'],
                        "descripcion"=>$det['descripcion'],
                        "valor"=>$det['valor'],
                        "tipo_pago"=>$det['tipo'],
                        "contrato_id"=>$arrNovDet[0]['contrato_id'],
                        "id_descuento"=>$det['id_descuento'],
                        "tipo_retencion"=>$det['id_retencion'],
                        "type"=>"valor"
                    ));
                }
                foreach ($arrTempRetenciones as $det) {
                    array_push($arrRetenciones,array(
                        "nombre"=>$arrNovDet[0]['nombre_tercero'],
                        "documento"=>$arrNovDet[0]['documento'],
                        "descripcion"=>$det['descripcion'],
                        "valor"=>$det['retencion'],
                        "tipo_pago"=>$det['tipo_pago'],
                        "contrato_id"=>$arrNovDet[0]['contrato_id'],
                        "tipo_retencion"=>$det['tipo_retencion'],
                    ));
                }
                if($totalDescuento > 0){
                    array_push($arrDescuentos,array(
                        "valor"=>$totalDescuento,
                        "type"=>"total"
                    ));
                }
                foreach ($arrNovDet as $det) {
                    array_push($arrLiquidacion,array(
                        "type"=>"det",
                        "tipo_pago"=>$det['tipo'],
                        "id"=>$det['contrato_id'],
                        "nombre"=>$det['nombre'],
                        "nombre_tercero"=>$det['nombre_tercero'],
                        "documento"=>$det['documento'],
                        "salario"=>$det['salario'],
                        "dias"=>$det['dias'],
                        "total"=>$det['total'],
                        "valor_ibc"=>$det['valor_ibc'],
                        "valor_ibc_para"=>$det['valor_ibc_para'],
                        "valor_ibc_arl"=>$det['valor_ibc_arl'],
                        "valor_arl"=>$det['valor_arl'],
                        "valor_salud_empleado"=>$det['valor_salud_empleado'],
                        "valor_salud_empresa"=>$det['valor_salud_empresa'],
                        "valor_total_salud"=>$det['valor_total_salud'],
                        "valor_pension_empleado"=>$det['valor_pension_empleado'],
                        "valor_pension_empresa"=>$det['valor_pension_empresa'],
                        "valor_total_pension"=>$det['valor_total_pension'],
                        "valor_fondo"=>$det['valor_fondo'],
                        "valor_retencion"=>$det['valor_retencion'],
                        "valor_descuento"=>$det['valor_descuento'],
                        "valor_total_descuentos"=>$det['valor_total_descuentos'],
                        "valor_neto"=>$det['valor_neto'],
                        "valor_aporte_ccf"=>$det['valor_aporte_ccf'],
                        "valor_aporte_sena"=>$det['valor_aporte_sena'],
                        "valor_aporte_icbf"=>$det['valor_aporte_icbf'],
                        "valor_aporte_inst"=>$det['valor_aporte_inst'],
                        "valor_aporte_esap"=>$det['valor_aporte_esap'],
                        "tipo_fondo"=>$det['tipo_fondo'] != "" ? $det['tipo_fondo'] :"",
                        "cesantias"=>$det['cesantias'],
                        "tercero_afp"=>$det['tercero_afp'],
                        "tercero_arl"=>$det['tercero_arl'],
                        "tercero_eps"=>$det['tercero_eps'],
                        "tercero_fondo"=>$det['tercero_fondo'],
                        "vinculacion"=>$det['vinculacion'],
                        "ptto_para"=>$det['ptto_para'],
                        "ptto_pago"=>$det['ptto_pago'],
                        "ptto_salario"=>$det['ptto_salario'],
                        "bpin"=>$det['bpin'],
                        "indicador"=>$det['indicador'],
                        "fuente"=>$det['fuente'],
                        "centro"=>$det['centro'],
                        "seccion"=>$det['seccion'],
                        "tipo_contrato"=>$det['tipo_contrato'],
                        "valor_arl_formato"=>formatNum($det['valor_arl'],0,",","."),
                        "valor_salud_empleado_formato"=>formatNum($det['valor_salud_empleado'],0,",","."),
                        "valor_salud_empresa_formato"=>formatNum($det['valor_salud_empresa'],0,",","."),
                        "valor_pension_empleado_formato"=>formatNum($det['valor_pension_empleado'],0,",","."),
                        "valor_pension_empresa_formato"=>formatNum($det['valor_pension_empresa'],0,",","."),
                        "valor_fondo_formato"=>formatNum($det['valor_fondo'],0,",","."),
                        "valor_aporte_ccf_formato"=>formatNum($det['valor_aporte_ccf'],0,",","."),
                        "valor_aporte_sena_formato"=>formatNum($det['valor_aporte_sena'],0,",","."),
                        "valor_aporte_icbf_formato"=>formatNum($det['valor_aporte_icbf'],0,",","."),
                        "valor_aporte_inst_formato"=>formatNum($det['valor_aporte_inst'],0,",","."),
                        "valor_aporte_esap_formato"=>formatNum($det['valor_aporte_esap'],0,",","."),
                    ));
                }
                if($arrNovedades[$i]['totales']['total_valor'] > 0){
                    $id = $arrNovedades[$i]['novedades'][0]['contrato_id'];
                    $documento = $arrNovedades[$i]['novedades'][0]['documento'];
                    array_push($arrLiquidacion,array("type"=>"total","total"=>$arrNovedades[$i]['totales'],"id"=>$id,"documento"=>$documento));
                }
            }
            return array(
                "descuentos"=>$arrDescuentos,
                "liquidacion"=>$arrLiquidacion,
                "parafiscales"=>$arrNewParafiscales,
                "retenciones"=>$arrRetenciones,
                "neto"=>$arrNeto
            );
        }

        public function getCalcRetencionesT(array $arrNovedades,array $arrPorcentajes,array $arrRetencionesGen,int $uvt){
            $arrNovedades = $arrNovedades['novedades'];
            $arrRetenciones = [];
            $total = count(is_array($arrNovedades ?? null) ? $arrNovedades : []);
            foreach ($arrNovedades as $nov){
                $constitutivos = 0;
                $totalFactor = 0;
                $arrNovDet = $nov['novedades'];
                if(!empty($arrNovDet)){
                    $strDocumento = $nov['documento'];
                    $strMes = $nov['mes'];
                    
                    $porcentajeFijo = array_values(array_filter(is_array($arrPorcentajes ?? null) ? $arrPorcentajes : [],function($e)use($strDocumento){
                        return $e['documento'] == $strDocumento;
                    }))[0]['porcentaje_fijo'];
    
                    $dependiente = array_values(array_filter(is_array($arrRetencionesGen ?? null) ? $arrRetencionesGen : [],function($e)use($strDocumento){return $e['documento'] == $strDocumento;}));
                    $dependiente = empty($dependiente) ? "N" : $dependiente[0]['dependiente'];
                    $arrTotales = $nov['totales'];
                    $arrVariables = [];
                    foreach ($arrNovDet as $det) {
                        if(strpos($det['nombre'],"VACACIONES - SUELDO PERSONAL DE NOMINA") === false && strpos($det['nombre'],"INCAPACIDADES - SUELDO PERSONAL DE NOMINA") === false){
                            array_push($arrVariables,array("codigo"=>$det['tipo'],"nombre"=>$det['nombre']));
                        }
                        if($det['tipo'] != "06" || $det['tipo'] != "17"){$constitutivos+=$det['total'];}
                        if($det['tipo'] =="05" || $det['tipo'] =="04" || $det['tipo'] =="01"){$totalFactor += $det['total'];}
                    }
                    $noConstitutivos = $arrTotales['total_salud_empleado']+$arrTotales['total_pension_empleado']+$arrTotales['total_fondo'];
                    $deducciones = $arrTotales['total_otros_desc'];
                    $subtotal = $constitutivos-$noConstitutivos;
                    $total = $constitutivos-($noConstitutivos+$deducciones);
                    $rentaExenta = 0;
                    if(($total*0.25) < ($uvt*790)/12){
                        $rentaExenta = $total * 0.25;
                    }else{
                        $rentaExenta = ($uvt*790)/12;
                    }
                    
                    if($dependiente == "S"){
                        $valorDependientesPorcentaje = 0.1*$constitutivos;
                        $valorDependientesUvt = $uvt*32;
                        $deducciones += min($valorDependientesPorcentaje,$valorDependientesUvt);
                    }

                    $limite = $subtotal*0.4;
                    $minimo = min($limite,($rentaExenta+$deducciones));
                    $baseGravable = $total-$minimo;
                    $totalUvt = round($baseGravable/$uvt);
                    
                    //El mínimo uvt para aplicar retenciones es de 95, sin embargo se quita la condición para que digiten manualmente
        
                    $totalRetenido = round($baseGravable*$porcentajeFijo);
                    if($totalRetenido >= 0){
                        sort($arrVariables);
                        array_push($arrRetenciones,
                            array(
                                "id"=>$arrNovDet[0]['contrato_id'],
                                "nombre"=>$arrNovDet[0]['nombre_tercero'],
                                "documento"=>$arrNovDet[0]['documento'],
                                "devengado"=>$constitutivos,
                                "factor"=>$totalFactor,
                                "salud"=>$arrTotales['total_salud_empleado'],
                                "pension"=>$arrTotales['total_pension_empleado'],
                                "fsp"=>$arrTotales['total_fondo'],
                                "uvt"=>$totalUvt,
                                "total_no_constitutivo"=>$noConstitutivos,
                                "total_ingreso_neto"=>$subtotal,
                                "deducciones"=>$deducciones,
                                "total_neto"=>$total,
                                "renta_exenta"=>round($rentaExenta),
                                "limite"=>round($minimo),
                                "base_retencion"=>round($baseGravable),
                                "total_retenido"=>round($totalRetenido),
                                "retencion"=>round($totalRetenido),
                                "porcentaje"=>round($porcentajeFijo*100,2),
                                "variables"=>$arrVariables,
                                "dependiente"=>$dependiente,
                                "mes"=>$strMes
                            )
                        );
                    }
                }
            }
            return $arrRetenciones;
        }

        public function calcPorcentajeRet($uvt){
            $totalUvt = 0;
            if($uvt > 95 && $uvt<=150){
                $totalUvt =($uvt-95)*0.19;
            }else if($uvt > 150 && $uvt<=360){
                $totalUvt =($uvt-150)*0.28+10;
            }else if($uvt > 360 && $uvt<=640){
                $totalUvt =($uvt-360)*0.33+69;
            }else if($uvt > 640 && $uvt<=945){
                $totalUvt =($uvt-640)*0.35+162;
            }else if($uvt > 945 && $uvt<=2300){
                $totalUvt =($uvt-945)*0.37+268;
            }else if($uvt > 2300){
                $totalUvt =($uvt-2300)*0.39+770;
            }
            return $totalUvt;
        }

        public function calcNovedad($det,$arrFondoSolidario,$arrVariablesGenerales,$intRetroactivo=0,$intTipo=1){
            $intDias = $det['dias'];
            $intSalario = 0;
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

            

            if(($det['tipo'] == "01" || $det['tipo'] == "05" || $det['tipo'] == "04") && $det['dias_vacaciones']>0 && !isset($det['novedad'])){
                $intDiasMes = date('t', mktime(0, 0, 0, $det['mes'], 1, $det['vigencia']));
                /* if($intDiasMes > 30){
                    $intDias++;
                } */
            }
            if($det['tipo_contrato'] != 4 || $det['salario'] >= $arrVariablesGenerales['salario']){
                $intSalario = $det['salario'];
            }else{
                $intSalario = $arrVariablesGenerales['salario'];
            }
            $baseIBCDias = ($intSalario/$det['periodo'])*$intDias;
            $baseIBCTotal = $det['total'];

            //Calculo de IBC para pagos
            if($det['tipo'] == "01" || $det['tipo'] == "40"){
                $intBaseIBC = $baseIBCDias;
            }else{
                $intBaseIBC = $baseIBCTotal;
            }

            if($intRetroactivo){
                $intSalario = $det['total'] > 0 ? $det['salario_nuevo'] : 0;
                $intBaseIBC = $baseIBCTotal;
            }
            
            //Calculo de seguirdad social
            if($det['pse'] == "S"){
                $intTotalSalud = $totalPorcentajeSalud*$intBaseIBC;
                $intSaludEmpleado = $intBaseIBC*$det['salud'];
            }

            if($det['psr']=="S"){
                $intTotalSalud = $totalPorcentajeSalud*$intBaseIBC;
                $intSaludEmpresa = $intTotalSalud-$intSaludEmpleado;
            }

            //Calculo de pensión y fondo solidario
            if($det['ppe'] == "S"){
                $intTotalPension = $totalPorcentajePension*$intBaseIBC;
                $intPensionEmpleado = $intBaseIBC*$det['pension'];
                $arrPorcentajeFondo = array_values(array_filter(is_array($arrFondoSolidario ?? null) ? $arrFondoSolidario : [],function($e)use($intBaseIBC){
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
                $intBaseArl = $baseIBCDias;
                $intArl = $intBaseArl*$det['arl'];
            }
            
            //Parafiscales
            if($det['pccf'] =="S" || $det['picbf'] =="S" || $det['psena'] =="S" || $det['pitec'] =="S" || $det['pesap'] =="S"){
                $intBasePara = $det['tipo_contrato'] != 4 ? $intBaseIBC : $intSalario;
                if($det['pccf'] =="S"){$intAporteCcf = $intBasePara*$det['aporte_ccf'];}
                if($det['picbf'] =="S"){$intAporteIcbf = $intBasePara*$det['aporte_icbf'];}
                if($det['psena'] =="S"){$intAporteSena = $intBasePara*$det['aporte_sena'];}
                if($det['pitec'] =="S"){$intAporteInst = $intBasePara*$det['aporte_inst'];}
                if($det['pesap'] =="S"){$intAporteEsap = $intBasePara*$det['aporte_esap'];}
            }
            
            //Calculo de seguridad social y para fiscales cuando hay novedades como vacaciones e incapacidades
            if(isset($det['novedad'])){
                if($det['pse'] =="S"){
                    $intBaseIBC = $baseIBCDias;
                    if($det['novedad'] == 2){
                        $intSaludEmpleado = 0;
                        $intPensionEmpleado = 0;
                    }
                    $intTotalSalud = $totalPorcentajeSalud*$intBaseIBC;
                    $intSaludEmpresa = $intTotalSalud;
                    $intTotalPension = $totalPorcentajePension*$intBaseIBC;
                    $intTotalPension = $totalPorcentajePension*$intBaseIBC;
                    $intPensionEmpresa = $intTotalPension;

                    //Fondo Solidario
                    $arrPorcentajeFondo = array_values(array_filter(is_array($arrFondoSolidario ?? null) ? $arrFondoSolidario : [],function($e)use($intBaseIBC){
                        return $intBaseIBC >= $e['rangoinicial'] && $intBaseIBC <= $e['rangofinal'];
                    }));
                    if(!empty($arrPorcentajeFondo)){
                        $intFondoSolidario = $intBaseIBC*$arrPorcentajeFondo[0]['porcentaje'];
                    }
                }
                if($det['parl']=="S"){
                    $intBaseArl = $baseIBCDias;
                    $intArl = $det['parl']*$intBaseArl;
                }
                if($det['pccf']=="S"){
                    $intBasePara = $baseIBCDias;
                    //Parafiscales
                    $intAporteCcf = $intBasePara*$det['aporte_ccf'];
                    $intAporteIcbf = $intBasePara*$det['aporte_icbf'];
                    $intAporteSena = $intBasePara*$det['aporte_sena'];
                    $intAporteInst = $intBasePara*$det['aporte_inst'];
                    $intAporteEsap = $intBasePara*$det['aporte_esap'];
                }
            }

            $intSaludEmpleado = ceil($intSaludEmpleado/100)*100;
            $intPensionEmpleado = ceil($intPensionEmpleado/100)*100;
            $intFondoSolidario = ceil($intFondoSolidario/100)*100;

            $intSaludEmpresa = ceil($intSaludEmpresa/100)*100;
            $intPensionEmpresa = ceil($intPensionEmpresa/100)*100;
            $intArl = ceil($intArl/100)*100;
            $intAporteCcf = ceil($intAporteCcf/100)*100;
            $intAporteSena = ceil($intAporteSena/100)*100;
            $intAporteIcbf = ceil($intAporteIcbf/100)*100;
            $intAporteInst = ceil($intAporteInst/100)*100;
            $intAporteEsap = ceil($intAporteEsap/100)*100;
            return [
                "base_ibc"=>round($intBaseIBC),
                "base_para"=>round($intBasePara),
                "base_arl"=>round($intBaseArl),
                "valor_arl"=>$intArl,
                "valor_salud_empleado"=>$intSaludEmpleado,
                "valor_salud_empresa"=>$intSaludEmpresa,
                "valor_total_salud"=>$intSaludEmpleado+$intSaludEmpresa,
                "valor_pension_empleado"=>$intPensionEmpleado,
                "valor_pension_empresa"=>$intPensionEmpresa,
                "valor_total_pension"=>$intPensionEmpleado+$intPensionEmpresa,
                "valor_fondo"=>$intFondoSolidario,
                "valor_aporte_ccf"=>$intAporteCcf,
                "valor_aporte_sena"=>$intAporteSena,
                "valor_aporte_icbf"=>$intAporteIcbf,
                "valor_aporte_inst"=>$intAporteInst,
                "valor_aporte_esap"=>$intAporteEsap
            ];
        }

        public function getCalcNovedadesT(array $arrNovedades,$intRetroactivo=0,$intTipo=1){
            $arrVariablesGenerales = HelperNomina::getVariablesGenerales();
            $arrFondoSolidario = HelperNomina::getFondoSolidario();

            $arrParafiscales = $arrNovedades[0]['parafiscales'];
            $arrRetenciones = $arrNovedades[0]['retenciones'];
            $netoAporteCcf = 0;
            $netoAporteArl = 0;
            $netoAporteIcbf = 0;
            $netoAporteSena = 0;
            $netoAporteEsap = 0;
            $netoAporteIns = 0;
            $netoValor = 0;
            $netoFsp = 0;
            $netoSaludEmpleado = 0;
            $netoSaludEmpresa = 0;
            $netoTotalSalud = 0;
            $netoPensionEmpleado = 0;
            $netoPensionEmpresa = 0;
            $netoPensionTotal = 0;
            $netoRetencion = 0;
            $netoOtrosDescuentos = 0;
            $netoTotalDescuentos = 0;
            $netoTotalPagado = 0;
            $total = count(is_array($arrNovedades ?? null) ? $arrNovedades : []);
            for ($i=0; $i < $total; $i++) {
                $totalValor = 0;
                $totalBaseIBC = 0;
                $totalBasePara = 0;
                $totalBaseArl = 0;
                $totalSaludEmpleado = 0;
                $totalSaludEmpresa = 0;
                $totalPensionEmpleado = 0;
                $totalPensionEmpresa = 0;
                $totalSalud = 0;
                $totalPension = 0;
                $totalFondoSolidario = 0;
                $totalArl = 0;
                $totalRetencion = 0;
                $totalOtroDesc = 0;
                $totalDescuentos = 0;
                $totalNeto = 0;
                $totalAporteCcf=0;
                $totalAporteSena = 0;
                $totalAporteIcbf = 0;
                $totalAporteInst = 0;
                $totalAporteEsap = 0;
                $arrNovDet = $arrNovedades[$i]['novedades'];
                $totalDet = count(is_array($arrNovDet ?? null) ? $arrNovDet : []);
                for ($j=0; $j < $totalDet; $j++) {
                    $det = $arrNovDet[$j];
                    $intDescuento = $det['descuento'];
                    $intValor = $det['total'];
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
                    $intRetencion = $det['retencion'];
                    $intAporteCcf=0;
                    $intAporteSena = 0;
                    $intAporteIcbf = 0;
                    $intAporteInst = 0;
                    $intAporteEsap = 0;
                    $intArl = 0;

                    $data = $this->calcNovedad($det,$arrFondoSolidario,$arrVariablesGenerales,$intRetroactivo,$intTipo);
                    
                    $intBaseArl =  $data['base_arl'];
                    $intBaseIBC = $data['base_ibc'];
                    $intBasePara = $data['base_para'];
                    $intArl = $data['valor_arl'];
                    $intSaludEmpleado = $data['valor_salud_empleado'];
                    $intSaludEmpresa = $data['valor_salud_empresa'];
                    $intTotalSalud = $data['valor_total_salud'];
                    $intPensionEmpleado = $data['valor_pension_empleado'];
                    $intPensionEmpresa = $data['valor_pension_empresa'];
                    $intTotalPension = $data['valor_total_pension'];
                    $intFondoSolidario = $data['valor_fondo'];
                    $intAporteCcf = $data['valor_aporte_ccf'];
                    $intAporteIcbf = $data['valor_aporte_icbf'];
                    $intAporteSena = $data['valor_aporte_sena'];
                    $intAporteInst = $data['valor_aporte_inst'];
                    $intAporteEsap = $data['valor_aporte_esap'];

                    $intTotalDescuentos = $intDescuento+$intFondoSolidario+$intSaludEmpleado+$intPensionEmpleado+$intRetencion;
                    if(isset($det['novedad']) && $det['novedad'] == 2){
                        $intValor = 0;
                        $intNeto = $intValor-$intTotalDescuentos;
                        $totalNeto+=0;
                    }else{
                        //$intValor = $det['tipo'] == "40" ? $intValor : $intValor;
                        $intNeto = $intValor-$intTotalDescuentos;
                        $totalNeto+=$intNeto;
                    }
                    $totalBaseIBC+=$intBaseIBC;
                    $totalBasePara +=$intBasePara;
                    $totalBaseArl +=$intBaseArl;
                    $totalSaludEmpleado +=$intSaludEmpleado;
                    $totalSaludEmpresa +=$intSaludEmpresa;
                    $totalSalud +=$intTotalSalud;
                    $totalPensionEmpleado +=$intPensionEmpleado;
                    $totalPensionEmpresa +=$intPensionEmpresa;
                    $totalPension +=$intTotalPension;
                    $totalFondoSolidario +=$intFondoSolidario;
                    $totalArl+=$intArl;
                    $totalOtroDesc+=$intDescuento;
                    $totalRetencion+=$intRetencion;
                    $totalDescuentos+=$intTotalDescuentos;
                    $totalAporteCcf+=$intAporteCcf;
                    $totalAporteEsap+=$intAporteEsap;
                    $totalAporteIcbf+=$intAporteIcbf;
                    $totalAporteInst+=$intAporteInst;
                    $totalAporteSena+=$intAporteSena;

                    $totalValor+=$intValor;
                    $det['valor_ibc'] = $intBaseIBC;
                    $det['valor_ibc_para'] = $intBasePara;
                    $det['valor_ibc_arl'] = $intBaseArl;
                    $det['valor_salud_empleado'] = $intSaludEmpleado;
                    $det['valor_salud_empresa'] = $intSaludEmpresa;
                    $det['valor_total_salud'] = $intTotalSalud;
                    $det['valor_pension_empleado'] = $intPensionEmpleado;
                    $det['valor_pension_empresa'] = $intPensionEmpresa;
                    $det['valor_total_pension'] = $intTotalPension;
                    $det['valor_fondo'] = $intFondoSolidario;
                    $det['valor_descuento'] = $intDescuento;
                    $det['valor_retencion'] = $intRetencion;
                    $det['valor_total_descuentos'] = $intTotalDescuentos;
                    $det['valor_aporte_ccf'] = $intAporteCcf;
                    $det['valor_aporte_sena'] = $intAporteSena;
                    $det['valor_aporte_icbf'] = $intAporteIcbf;
                    $det['valor_aporte_inst'] = $intAporteInst;
                    $det['valor_aporte_esap'] = $intAporteEsap;
                    $det['valor_arl'] = $intArl;
                    $det['valor_neto'] = $intNeto;
                    $arrNovDet[$j] = $det;
                }

                $netoAporteCcf += $totalAporteCcf;
                $netoAporteArl += $totalArl;
                $netoAporteIcbf += $totalAporteIcbf;
                $netoAporteSena += $totalAporteSena;
                $netoAporteEsap += $totalAporteEsap;
                $netoAporteIns += $totalAporteInst;
                $netoValor += $totalValor;
                $netoSaludEmpleado += $totalSaludEmpleado;
                $netoSaludEmpresa += $totalSaludEmpresa;
                $netoTotalSalud += $totalSalud;
                $netoPensionEmpleado += $totalPensionEmpleado;
                $netoPensionEmpresa += $totalPensionEmpresa;
                $netoPensionTotal += $totalPension;
                $netoRetencion += $totalRetencion;
                $netoOtrosDescuentos += $totalOtroDesc;
                $netoTotalDescuentos += $totalDescuentos;
                $netoTotalPagado += $totalNeto;
                $netoFsp += $totalFondoSolidario;

                $arrNovedades[$i]['totales']['total_valor'] = $totalValor;
                $arrNovedades[$i]['totales']['total_base_ibc'] = $totalBaseIBC;
                $arrNovedades[$i]['totales']['total_base_para'] = $totalBasePara;
                $arrNovedades[$i]['totales']['total_base_arl'] = $totalBaseArl;
                $arrNovedades[$i]['totales']['total_arl'] = $totalArl;
                $arrNovedades[$i]['totales']['total_salud_empleado'] = $totalSaludEmpleado;
                $arrNovedades[$i]['totales']['total_salud_empresa'] = $totalSaludEmpresa;
                $arrNovedades[$i]['totales']['total_salud'] = $totalSalud;
                $arrNovedades[$i]['totales']['total_pension_empleado'] = $totalPensionEmpleado;
                $arrNovedades[$i]['totales']['total_pension_empresa'] = $totalPensionEmpresa;
                $arrNovedades[$i]['totales']['total_pension'] = $totalPension;
                $arrNovedades[$i]['totales']['total_fondo'] = $totalFondoSolidario;
                $arrNovedades[$i]['totales']['total_retencion'] = $totalRetencion;
                $arrNovedades[$i]['totales']['total_otros_desc'] = $totalOtroDesc;
                $arrNovedades[$i]['totales']['total_descuentos'] = $totalDescuentos;
                $arrNovedades[$i]['totales']['total_neto'] = $totalNeto;
                $arrNovedades[$i]['totales']['total_aporte_ccf'] = $totalAporteCcf;
                $arrNovedades[$i]['totales']['total_aporte_sena'] = $totalAporteSena;
                $arrNovedades[$i]['totales']['total_aporte_icbf'] = $totalAporteIcbf;
                $arrNovedades[$i]['totales']['total_aporte_inst'] = $totalAporteInst;
                $arrNovedades[$i]['totales']['total_aporte_esap'] = $totalAporteEsap;
                $arrNovedades[$i]['novedades'] = $arrNovDet;
            }
            $arrParafiscales['aporte_ccf']['valor'] = $netoAporteCcf;
            $arrParafiscales['aporte_sena']['valor'] = $netoAporteSena;
            $arrParafiscales['aporte_icbf']['valor'] = $netoAporteIcbf;
            $arrParafiscales['aporte_inst']['valor'] = $netoAporteIns;
            $arrParafiscales['aporte_esap']['valor'] = $netoAporteEsap;
            $arrParafiscales['salud_empresa']['valor'] = $netoTotalSalud;
            $arrParafiscales['pension_empresa']['valor'] = $netoPensionTotal;
            $arrParafiscales['aporte_arl']['nombre'] = "APORTES GENERALES AL SISTEMA DE RIESGOS LABORALES";
            $arrParafiscales['aporte_arl']['valor'] = $netoAporteArl;
            $arrData=array(
                "neto"=>[
                    "neto_ccf"=>$netoAporteCcf,
                    "neto_arl"=>$netoAporteArl,
                    "neto_icbf"=>$netoAporteIcbf,
                    "neto_sena"=>$netoAporteSena,
                    "neto_esap"=>$netoAporteEsap,
                    "neto_inst"=>$netoAporteIns,
                    "neto_devengado"=>$netoValor,
                    "neto_salud_empleado"=>$netoSaludEmpleado,
                    "neto_salud_empresa"=>$netoSaludEmpresa,
                    "neto_total_salud"=>$netoTotalSalud,
                    "neto_pension_empleado"=>$netoPensionEmpleado,
                    "neto_pension_empresa"=>$netoPensionEmpresa,
                    "neto_total_pension"=>$netoPensionTotal,
                    "neto_fsp"=>$netoFsp,
                    "neto_retencion"=>$netoRetencion,
                    "neto_otros_descuentos"=>$netoOtrosDescuentos,
                    "neto_total_descuentos"=>$netoTotalDescuentos,
                    "neto_total_pagado"=>$netoTotalPagado
                ],
                "parafiscales"=>$arrParafiscales,
                "novedades"=>$arrNovedades,
                "retenciones"=>$arrRetenciones
            );
            return $arrData;
        }

        public function selectGeneralesT(){
            $this->con = new Mysql();
            $sql = "SELECT salario,transporte,alimentacion,uvt FROM admfiscales ORDER BY vigencia DESC";
            $request = $this->con->select($sql);
            return $request;
        }

        public function selectFondoSolidarioT(){
            $this->con = new Mysql();
            $salario = $this->selectGeneralesT()['salario'];
            $sql = "SELECT * FROM humfondosoli WHERE estado = 'S'";
            $request = $this->con->select_all($sql);
            return array_map(function($e)use($salario){
                $e['rangoinicial'] = $e['rangoinicial']*$salario;
                $e['rangofinal'] = $e['rangofinal']*$salario;
                $e['porcentaje'] = $e['porcentaje']/100;
                return $e;
            },$request);
        }
    }

?>
