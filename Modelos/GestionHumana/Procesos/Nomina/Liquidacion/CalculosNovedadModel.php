<?php
    use Modules\GestionHumana\Liquidacion\{AportesDelMes, AportesDelMesRepository, CalculadoraAportes, FondoSolidaridad, RenglonNomina};

    class CalculosNovedadModel extends Mysql{
        private $intConsecutivo;
        private $strFecha;

        public function __construct(){
            parent::__construct();
        }

        public function getOrdenar(array $arrNovedades){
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
            $total = count(is_countable($arrNovedades) ? $arrNovedades : (array) $arrNovedades);
            for ($i=0; $i < $total; $i++) {
                $arrNovDet = $arrNovedades[$i]['novedades'];
                $arrTempDescuentos = $arrNovedades[$i]['descuentos'];
                $arrTempRetenciones = $arrNovedades[$i]['retenciones'];
                $totalDescuento = 0;
                foreach ($arrTempDescuentos as $det) {
                    $totalDescuento+=$det['valor'];
                    array_push($arrDescuentos,[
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
                    ]);
                }
                foreach ($arrTempRetenciones as $det) {
                    array_push($arrRetenciones,[
                        "nombre"=>$arrNovDet[0]['nombre_tercero'],
                        "documento"=>$arrNovDet[0]['documento'],
                        "descripcion"=>$det['descripcion'],
                        "valor"=>$det['retencion'],
                        "tipo_pago"=>$det['tipo_pago'],
                        "contrato_id"=>$arrNovDet[0]['contrato_id'],
                        "tipo_retencion"=>$det['tipo_retencion'],
                    ]);
                }
                if($totalDescuento > 0){
                    array_push($arrDescuentos,[
                        "valor"=>$totalDescuento,
                        "type"=>"total"
                    ]);
                }
                foreach ($arrNovDet as $det) {
                    array_push($arrLiquidacion,[
                        "type"=>"det",
                        "liquidacion_id"=>$det['liquidacion_id'] ?? 0,
                        "fondo_vacaciones"=>$det['fondo_vacaciones'],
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
                        "meta"=>$det['meta'],
                        "tipo_contrato"=>$det['tipo_contrato'],
                        "valor_arl_formato"=>formatNum($det['valor_arl']),
                        "valor_salud_empleado_formato"=>formatNum($det['valor_salud_empleado']),
                        "valor_salud_empresa_formato"=>formatNum($det['valor_salud_empresa']),
                        "valor_pension_empleado_formato"=>formatNum($det['valor_pension_empleado']),
                        "valor_pension_empresa_formato"=>formatNum($det['valor_pension_empresa']),
                        "valor_fondo_formato"=>formatNum($det['valor_fondo']),
                        "valor_aporte_ccf_formato"=>formatNum($det['valor_aporte_ccf']),
                        "valor_aporte_sena_formato"=>formatNum($det['valor_aporte_sena']),
                        "valor_aporte_icbf_formato"=>formatNum($det['valor_aporte_icbf']),
                        "valor_aporte_inst_formato"=>formatNum($det['valor_aporte_inst']),
                        "valor_aporte_esap_formato"=>formatNum($det['valor_aporte_esap']),
                    ]);
                }
                if($arrNovedades[$i]['totales']['total_valor'] > 0){
                    $id = $arrNovedades[$i]['novedades'][0]['contrato_id'];
                    $documento = $arrNovedades[$i]['novedades'][0]['documento'];
                    array_push($arrLiquidacion,["type"=>"total","total"=>$arrNovedades[$i]['totales'],"id"=>$id,"documento"=>$documento]);
                }
            }
            return [
                "descuentos"=>$arrDescuentos,
                "liquidacion"=>$arrLiquidacion,
                "parafiscales"=>$arrNewParafiscales,
                "retenciones"=>$arrRetenciones,
                "neto"=>$arrNeto
            ];
        }

        public function getNovedadesCalculadas(array $arrNovedades){
            $arrAportes = $this->getAportes($arrNovedades);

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
            $total = count($arrNovedades);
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
                $totalDet = count(is_countable($arrNovDet) ? $arrNovDet : (array) $arrNovDet);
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

                    $data = $arrAportes[$i][$j];
                    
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
                        //Los días de vacaciones ya se pagaron: no suman ni restan
                        $intValor = 0;
                        $intNeto = 0;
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
                    $det['fondo_vacaciones'] = $data['fondo_vacaciones'];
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
            $arrData=[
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
            ];
            return $arrData;
        }

        /**
         * Los aportes de cada renglón, con los valores y el salario mínimo de la
         * vigencia de su preliquidación y lo que el empleado ya cotizó en el mes.
         */
        private function getAportes(array $arrNovedades): array{
            $repositorio = new AportesDelMesRepository(\App\Database::connection());
            //Una planilla no cuenta las liquidaciones que une. Un pago, la suya si ya existe; un retroactivo sí cuenta la original.
            $arrLiquidaciones = array_values(array_unique(array_merge(...array_map(fn($e) => $e['liquidaciones_id'] ?? [],$arrNovedades))));
            $arrIds = empty($arrLiquidaciones) ? array_values(array_unique(array_column(array_filter($arrNovedades,fn($e) => !$e['retroactivo']),'novedad_id'))) : [];
            $arrCalculadoras = [];
            $arrOtras = [];
            $arrData = [];
            foreach ($arrNovedades as $empleado) {
                $intVigencia = (int) $empleado['vigencia'];
                $strMes = $intVigencia."-".(int) $empleado['mes'];
                $floatMinimo = HelperNomina::getVariablesGenerales($intVigencia)['salario'];
                $arrCalculadoras[$intVigencia] ??= new CalculadoraAportes($floatMinimo,FondoSolidaridad::fromRows(HelperNomina::getFondoSolidario($intVigencia)));
                $arrOtras[$strMes] ??= $repositorio->otras($intVigencia,(int) $empleado['mes'],$arrIds,$arrLiquidaciones);
                $arrRenglones = array_map(fn($e) => RenglonNomina::fromRow($e,$floatMinimo),array_values($empleado['novedades']));
                $arrData[] = $arrCalculadoras[$intVigencia]->calcular($arrRenglones,$arrOtras[$strMes]['d'.$empleado['documento']] ?? new AportesDelMes());
            }
            return $arrData;
        }
    }
?>
