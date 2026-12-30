<?php
    use Modules\GestionHumana\Liquidacion\{Retroactivo, RetroactivoRepository};
    use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;

    class NovedadModel extends Mysql{
        private $intConsecutivo;
        private $strFecha;

        public function __construct(){
            parent::__construct();
        }

        public function selectNovedades($intRetroactivo=0){
            $cond="cab.estado ='S' AND cab.prenomina =0";
            if($intRetroactivo){
                $cond = "cab.estado ='S' AND cab.prenomina > 0 AND EXISTS (SELECT 1 FROM hum_novedadespagos det WHERE det.codigo = cab.id AND det.tipo IN ('01','04','05'))";
            }
            $sql = "SELECT
            cab.id,
            cab.vigencia,
            cab.mes,
            cab.descripcion,
            mon.nombre
            FROM hum_novedadespagos_cab cab
            INNER JOIN meses mon ON mon.id = cab.mes
            WHERE $cond ORDER BY cab.id DESC";
            $request = $this->select_all($sql);
            return $request;
        }

        /**
         * @param int $intLiquidacion en la planilla, el retroactivo ya guardado: sale igual aunque el salario haya cambiado después
         */
        public function selectNovedad(int $intConsecutivo,$intRetroactivo = 0,int $intLiquidacion = 0){
            $arrParafiscales = HelperNomina::getParafiscales();

            $this->intConsecutivo = $intConsecutivo;
            $requestRet = [];
            $condicion ="";
            if(!$intRetroactivo){
                //Retenciones
                $sqlRetencion="SELECT 
                det.valorretencion as retencion,
                det.docfuncionario as documento,
                det.tipopago as tipo_pago,
                cab.tipo_retencion,
                concat('RETENCIÓN POR ',re.nombre) as descripcion
                FROM hum_retencionesfun det
                INNER JOIN hum_retencionesfun_cab cab ON cab.id = det.cc
                LEFT JOIN tesoretenciones re ON re.codigo = cab.tipo_retencion
                WHERE cab.estado = 'S' AND cab.novedad_id = $this->intConsecutivo";
                $requestRet = $this->select_all($sqlRetencion);
            }else{
                $condicion = " AND tipo IN ('01','04','05')";
            }
            
            //Novedad
            $sql = "SELECT det.tipo,
            det.idfun as contrato_id,
            det.documento,
            det.valorb as salario,
            det.dias,
            det.valord as total,
            det.pse,
            det.psr,
            det.ppe,
            det.ppr,
            det.parl,
            det.dias_laborados,
            det.pccf,
            det.picbf,
            det.psena,
            det.pitec,
            det.pesap,
            var.nombre,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre_tercero,
            cab.mes,
            cab.vigencia,
            det.dias_vacaciones,
            det.dias_incapacidad,
            cab.fecha_nueva as fecha
            FROM hum_novedadespagos det
            LEFT JOIN hum_novedadespagos_cab cab ON det.codigo = cab.id
            LEFT JOIN terceros t ON det.documento = t.cedulanit
            LEFT JOIN ccpethumvariables var ON var.codigo = det.tipo
            WHERE det.codigo = $this->intConsecutivo $condicion";

            $request = $this->select_all($sql);

            if(empty($request)){
                return [];
            }
            $arrGenerales = HelperNomina::getVariablesGenerales((int) $request[0]['vigencia']);
            $arrRetroactivo = [];
            $arrSalarios = null;
            if($intRetroactivo){
                $repositorio = new RetroactivoRepository(\App\Database::connection());
                $arrRetroactivo = [
                    "variables"=>Retroactivo::variables((new ParametrosNominaRepository(\App\Database::connection()))->actuales()),
                    "nombres"=>array_column($this->select_all("SELECT codigo,nombre FROM ccpethumvariables"),"nombre","codigo"),
                    "pagados"=>$repositorio->pagados($intConsecutivo,$intLiquidacion ?: null)
                ];
                $arrSalarios = $intLiquidacion ? $repositorio->salarios($intLiquidacion) : null;
            }
            $strFecha = $request[0]['fecha'];
            $strMes = $request[0]['mes'];

            $arrTerceros = array_values(array_unique(array_column($request,'documento')));
            $total = count($arrTerceros);
            $arrData = [];

            for ($i=0; $i < $total ; $i++) {
                $tercero = $arrTerceros[$i];

                $arrRetenciones = array_values(array_filter($requestRet,fn($e) => $tercero == $e['documento']));

                $arrNovedades = array_values(array_filter($request,fn($e) => $tercero == $e['documento']));

                $arrComun = $arrNovedades[0];
                $idFuncionario = $arrComun['contrato_id'];
                $contrato = HelperNomina::getContrato($idFuncionario, (int) $arrComun['vigencia']);

                if($arrSalarios !== null && !isset($arrSalarios[$idFuncionario])){
                    continue;
                }
                $floatSalarioNuevo = $arrSalarios[$idFuncionario] ?? (float) $contrato['salario'];

                $seguridad = $contrato['seguridad'];
                $presupuesto = $contrato['presupuesto'];
                $floatPension = floatval($seguridad['pension']);
                $floatSalud = floatval($seguridad['salud']);
                $floatArl = floatval($seguridad['arl']);
                

                $mes = $arrComun['mes'];
                $vigencia = $arrComun['vigencia'];

                //Valida si existe el pago por salario
                $arrNovedades = $this->getNovedades([
                    "mes"=>$mes,
                    "vigencia"=>$vigencia,
                    "tercero"=>$tercero,
                    "contrato"=>$contrato,
                    "novedades"=>$arrNovedades
                ]);

                //Descuentos
                $arrDescuentos= $this->getDescuentos([
                    "mes"=>$mes,
                    "vigencia"=>$vigencia,
                    "tercero"=>$tercero,
                    "retroactivo"=>$intRetroactivo
                ]);

                $isNovedadSalario = empty(is_array($arrNovedades) ? array_filter($arrNovedades,fn($e) => !isset($e['novedad']) && $e['tipo'] == "01") : []);
                $floatMayorSalario = (float) max(array_map(fn($e) => !isset($e['novedad']) && $e['tipo'] == "01" ? $e['salario'] : 0,$arrNovedades));
                $totalNovedades = count(is_countable($arrNovedades) ? $arrNovedades : (array) $arrNovedades);

                for ($j=0; $j < $totalNovedades; $j++) {
                    $novedad = $arrNovedades[$j];
                    $novedad = $this->setDescuentosNovedad([
                        "is_salario"=>$isNovedadSalario,
                        "descuentos"=>$arrDescuentos,
                        "retenciones"=>$arrRetenciones,
                        "novedad"=>$novedad,
                    ]);
                    

                    if(!isset($novedad['novedad']) && in_array($novedad['tipo'],["01","04","05"])){
                        $novedad['dias'] = $novedad['dias_laborados'];
                    }
                    if($intRetroactivo){
                        $novedad = $this->setRetroactivo($novedad,$arrRetroactivo,$floatSalarioNuevo,$floatMayorSalario,(int) $contrato['dias'],$arrGenerales);
                    }

                    $novedad['pension'] = $floatPension/100;
                    $novedad['salud'] = $floatSalud/100;
                    $novedad['arl'] = $floatArl/100;
                    $novedad['salud_empresa'] = $arrParafiscales['salud_empresa']['porcentaje']/100;
                    $novedad['pension_empresa'] = $arrParafiscales['pension_empresa']['porcentaje']/100;
                    $novedad['aporte_ccf'] = $arrParafiscales['aporte_ccf']['porcentaje']/100;
                    $novedad['aporte_sena'] = $arrParafiscales['aporte_sena']['porcentaje']/100;
                    $novedad['aporte_icbf'] = $arrParafiscales['aporte_icbf']['porcentaje']/100;
                    $novedad['aporte_inst'] = $arrParafiscales['aporte_inst']['porcentaje']/100;
                    $novedad['aporte_esap'] = $arrParafiscales['aporte_esap']['porcentaje']/100;
                    $novedad['tipo_fondo'] = $seguridad['tipo_fondo'];
                    $novedad['cesantias'] = $seguridad['cesantias'];
                    $novedad['tercero_afp'] = $seguridad['tercero_afp'];
                    $novedad['tercero_arl'] = $seguridad['tercero_arl'];
                    $novedad['tercero_eps'] = $seguridad['tercero_eps'];
                    $novedad['tercero_fondo'] = $seguridad['tercero_fondo'];
                    $novedad['ptto_para'] = $presupuesto['ptto_para'];
                    $novedad['ptto_salario'] = $presupuesto['ptto_salario'];
                    $novedad['ptto_pago'] = $presupuesto['ptto_pago'];
                    $novedad['vinculacion'] = $presupuesto['vinculacion'];
                    $novedad['bpin'] = $presupuesto['bpin'];
                    $novedad['indicador'] = $presupuesto['indicador'];
                    $novedad['meta'] = $presupuesto['meta'];
                    $novedad['fuente'] = $presupuesto['fuente'];
                    $novedad['seccion'] = $presupuesto['seccion'];
                    $novedad['centro'] = $presupuesto['centro'];
                    $novedad['periodo'] = $contrato['dias'];
                    $novedad['tipo_contrato'] = $contrato['tipo'];
                    $arrNovedades[$j] = $novedad;

                }

                if($intRetroactivo){
                    $arrNovedades = array_values(array_filter($arrNovedades,fn($e) => $e['total'] > 0 || $e['cotiza_diferencia']));
                    if(empty($arrNovedades)){
                        continue;
                    }
                }

                $arrNovedades = array_values(is_array($arrNovedades) ? array_filter($arrNovedades,fn($e) => $e['total'] > 0 || ((isset($e['novedad']) && is_numeric($e['salario']))
                || $this->validarPagosActivados($e))) : []);
                
                sort($arrNovedades);
                array_push($arrData,[
                    "novedades"=>$arrNovedades,
                    "descuentos"=>$arrDescuentos,
                    "parafiscales"=>$arrParafiscales,
                    "retenciones"=>$arrRetenciones,
                    "fecha"=>$strFecha,
                    "mes"=>$strMes,
                    "vigencia"=>$vigencia,
                    "novedad_id"=>$intConsecutivo,
                    "retroactivo"=>(bool) $intRetroactivo,
                    "documento"=>$contrato['tercero'],
                    "fecha_ingreso"=>$contrato['fecha_ingreso']
                ]);
            }
            return $arrData;
        }

        /**
         * Deja el renglón con lo que falta por pagar. El sueldo y los auxilios van con su variable de retroactivo.
         * Los días de vacaciones no pagan aquí, pero sí cotizan la diferencia.
         */
        private function setRetroactivo(array $novedad,array $arrRetroactivo,float $floatNuevo,float $floatMayor,int $intPeriodo,array $arrGenerales): array{
            $arrPagado = $arrRetroactivo['pagados'][$novedad['contrato_id']] ?? ["salario"=>0,"pagos"=>[]];
            $floatSalario = (float) $novedad['salario'];
            $floatAnterior = max($floatSalario,$arrPagado['salario']);
            if(!isset($novedad['novedad']) && $floatMayor >= $floatNuevo){
                //Ya se pagaron días con el salario actual: el otro es de otro cargo, no del aumento
                $floatAnterior = max($floatAnterior,$floatMayor);
            }
            $retroactivo = new Retroactivo($floatAnterior,$floatNuevo,$intPeriodo);
            $strPago = $novedad['tipo'];
            $strVariable = $arrRetroactivo['variables'][$strPago];
            $novedad['total'] = match(true){
                ($novedad['novedad'] ?? 0) == 2 => 0,
                ($novedad['novedad'] ?? 0) == 1 => $retroactivo->incapacidad((float) $novedad['total'],$floatSalario),
                $strPago == "01" => $retroactivo->sueldo((int) $novedad['dias']),
                default => $retroactivo->auxilio($strPago,$arrGenerales,(int) $novedad['dias'],$novedad['total']+($arrPagado['pagos'][$strVariable] ?? 0))
            };
            $novedad['cotiza_diferencia'] = ($novedad['novedad'] ?? 0) == 2 && $retroactivo->subio() > 0;
            if(!isset($novedad['novedad'])){
                $novedad['tipo'] = $strVariable;
                $novedad['nombre'] = $arrRetroactivo['nombres'][$strVariable] ?? $novedad['nombre'];
            }
            $novedad['salario'] = $floatNuevo;
            $novedad['salario_anterior'] = $floatAnterior;
            return $novedad;
        }

        private function setDescuentosNovedad($data){
            $isSalario = $data['is_salario'];
            $arrDescuentos = $data['descuentos'];
            $arrRetenciones = $data['retenciones'];
            $totalDescuentos = 0;

            $novedad = $data['novedad'];
            $novedad['descuento'] = 0;
            $novedad['retencion'] = 0;

            $arrNovedadDescuento = array_values(is_array($arrDescuentos) ? array_filter($arrDescuentos,fn($e) => $novedad['tipo'] == $e['tipo']) : []);

            foreach ($arrNovedadDescuento as $desc) {$totalDescuentos += $desc['valor'];}

            if(!str_contains($novedad['nombre'],"VACACIONES - SUELDO PERSONAL DE NOMINA") 
            && !str_contains($novedad['nombre'],"INCAPACIDADES - SUELDO PERSONAL DE NOMINA")){

                $novedad['descuento'] = $totalDescuentos;

                if(!empty($arrRetenciones) && $novedad['tipo'] == $arrRetenciones[0]['tipo_pago']){
                    $novedad['retencion'] = $arrRetenciones[0]['retencion'];
                }

            }else if(str_contains($novedad['nombre'],"INCAPACIDADES - SUELDO PERSONAL DE NOMINA") && $isSalario){
                $novedad['descuento'] = $totalDescuentos;
            }

            return $novedad;
        }

        private function getHorasExtras($data){
            $contrato = $data['contrato'];
            $tercero = $contrato['tercero'];
            $idFuncionario = $contrato['contrato_id'];
            $arrNovedades = $data['novedades'];

            $sqlExtra = "SELECT * FROM hum_novedadextras WHERE cab_id = '$this->intConsecutivo' AND contrato_id = '$idFuncionario'";
            $arrExtra = $this->select($sqlExtra);
            if(!empty($arrExtra)){
                $totalHoras = $arrExtra['ord_diurna']+$arrExtra['ord_nocturna']+$arrExtra['rec_dom_diurna']+
                $arrExtra['rec_dom_nocturna']+$arrExtra['rec_nocturna']+$arrExtra['dom_diurna']+$arrExtra['dom_nocturna'];
                $totalDias = ceil($totalHoras/24);
                $arrExtra['documento'] = $tercero;
                $arrExtra['nombre_tercero'] = $arrNovedades[0]['nombre_tercero'];
                $arrExtra['nombre'] = "HORAS EXTRAS, DOMINICALES, FESTIVOS Y RECARGOS";
                $arrExtra['tipo'] ="02";
                $arrExtra['dias'] = $totalDias;
                $arrExtra['contrato_id'] = $idFuncionario;
                array_push($arrNovedades,$arrExtra);
            }

            return $arrNovedades;
        }

        private function getNovedades($data){
            $mes = $data['mes'];
            $vigencia = $data['vigencia'];
            $arrNovedades = $data['novedades'];
            $contrato = $data['contrato'];
            $tercero = $contrato['tercero'];
            $idFuncionario = $contrato['codigo'];

            if(!empty(is_array($arrNovedades) ? array_filter($arrNovedades,fn($e) => $e['tipo'] == "01") : [])){
                $sqlVacaciones = "SELECT COALESCE(SUM(det.dias_vaca),0) as dias,
                COALESCE(SUM(det.valor_total),0) as total,cab.paga_ibc,cab.paga_arl,cab.paga_para,cab.salario
                FROM hum_vacaciones_det det
                LEFT JOIN hum_vacaciones cab ON cab.num_vaca = det.num_vaca
                WHERE det.doc_funcionario = '$tercero' AND det.mes = '$mes'
                AND det.vigencia = '$vigencia' AND cab.estado = 'S'";

                //Incapacidades
                $sqlIncapacidad = "SELECT COALESCE(SUM(det.dias_inca),0) as dias,
                COALESCE(SUM(det.valor_total),0) as total,
                cab.paga_ibc,
                cab.paga_arl,
                cab.paga_para,
                cab.salario,
                cab.tipo_inca
                FROM hum_incapacidades_det det
                LEFT JOIN hum_incapacidades cab ON cab.num_inca = det.num_inca
                WHERE det.doc_funcionario = '$tercero' AND det.mes = '$mes'
                AND det.vigencia = '$vigencia' AND cab.estado = 'S'";

                $arrVacaciones = $this->select($sqlVacaciones);
                $arrIncapacidad = $this->select($sqlIncapacidad);
                $totalDiasNovedad = 0;
                if(!empty($arrVacaciones) && $arrVacaciones['dias'] > 0){
                    $totalDiasNovedad += $arrVacaciones['dias'];
                    $tipoVacaciones = is_array($arrNovedades) ? array_filter($arrNovedades,fn($e) => $e['tipo'] == 40) : [];
                    if(empty($tipoVacaciones)){
                        array_push($arrNovedades,[
                            "documento"=>$tercero,
                            "salario"=>$arrVacaciones['salario'],
                            "nombre_tercero"=>$contrato['nombre'],
                            "nombre"=>"VACACIONES - SUELDO PERSONAL DE NOMINA",
                            "dias"=>$arrVacaciones['dias'],
                            "total"=>round($arrVacaciones['total']),
                            "pse"=>$arrVacaciones['paga_ibc'],
                            "psr"=>$arrVacaciones['paga_ibc'],
                            "ppe"=>$arrVacaciones['paga_ibc'],
                            "ppr"=>$arrVacaciones['paga_ibc'],
                            "parl"=>$arrVacaciones['paga_arl'],
                            "pccf"=>$arrVacaciones['paga_para'],
                            "psena"=>$arrVacaciones['paga_para'],
                            "picbf"=>$arrVacaciones['paga_para'],
                            "pitec"=>$arrVacaciones['paga_para'],
                            "pesap"=>$arrVacaciones['paga_para'],
                            "periodo"=>$contrato['dias'],
                            "tipo_contrato"=>$contrato['tipo'],
                            "novedad"=>2,
                            "tipo"=>"01",
                            "contrato_id"=>$idFuncionario
                        ]);
                    }
                }

                if(!empty($arrIncapacidad) && $arrIncapacidad['dias'] > 0){
                    $totalDiasNovedad += $arrIncapacidad['dias'];
                    array_push($arrNovedades,[
                        "documento"=>$tercero,
                        "salario"=>$arrIncapacidad['salario'],
                        "nombre_tercero"=>$contrato['nombre'],
                        "nombre"=>"INCAPACIDADES - SUELDO PERSONAL DE NOMINA",
                        "dias"=>$arrIncapacidad['dias'],
                        "total"=>round($arrIncapacidad['total']),
                        "pse"=>$arrIncapacidad['paga_ibc'],
                        "psr"=>$arrIncapacidad['paga_ibc'],
                        "ppe"=>$arrIncapacidad['paga_ibc'],
                        "ppr"=>$arrIncapacidad['paga_ibc'],
                        "parl"=>$arrIncapacidad['paga_arl'],
                        "pccf"=>$arrIncapacidad['paga_para'],
                        "psena"=>$arrIncapacidad['paga_para'],
                        "picbf"=>$arrIncapacidad['paga_para'],
                        "pitec"=>$arrIncapacidad['paga_para'],
                        "pesap"=>$arrIncapacidad['paga_para'],
                        "periodo"=>$contrato['dias'],
                        "novedad"=>1,
                        "tipo"=>"01",
                        "contrato_id"=>$idFuncionario
                    ]);
                }
            }

            return $arrNovedades;
        }

        private function getDescuentos($data){
            $intRetroactivo = $data['retroactivo'];
            $mes = $data['mes'];
            $vigencia = $data['vigencia'];
            $tercero = $data['tercero'];
            $arrDescuentos = [];

            if(!$intRetroactivo){
                $mesTemp =$mes < 10 ? "0".$mes : $mes;
                $fechaDescuento = $vigencia."-".$mesTemp;
                $sqlDescuentos = "SELECT
                cab.descripcion,
                cab.id as id_descuento,
                cab.id_retencion,
                cab.idfuncionario,
                det.valor,
                det.cuota,
                det.tipo_pago as tipo
                FROM humretenempleados cab
                INNER JOIN humretenempleados_det det ON cab.id = det.cab_id
                WHERE cab.empleado = '$tercero'
                AND SUBSTR(det.mes,1,7) = '$fechaDescuento' AND cab.estado = 'S' AND det.estado='S'";
                $arrDescuentos = $this->select_all($sqlDescuentos);
            }

            return $arrDescuentos;
        }

        private function validarPagosActivados($det){
            $flag = false;

            if($det["pse"] == "S" 
            || $det["psr"] == "S" 
            || $det["ppe"] == "S" 
            || $det["ppr"] == "S" 
            || $det["parl"] == "S"
            || $det["pccf"] == "S" 
            || $det["picbf"] == "S" 
            || $det["psena"] == "S" 
            || $det["pitec"] == "S" 
            || $det["pesap"] == "S"
            ){
                $flag = true;
            }

            return $flag;
        }
    }
?>
