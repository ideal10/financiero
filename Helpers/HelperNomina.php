<?php
    class HelperNomina{

        public static function getParametrosNomina(){
            $con = getConexion();
            $sql = "SELECT * FROM humparametrosliquida";
            $request = $con->select($sql);
            return $request;
        }

        public static function getParafiscales(){
            $con = getConexion();
            $sql = "SELECT codigo,nombre,tipo,estado,porcentaje FROM humparafiscalesccpet";
            $request = $con->select_all($sql);
            return [
                "salud_empresa"=>array_first(is_array($request) ? array_filter($request,fn($e) => $e['codigo']==26) : []),
                "pension_empresa"=>array_first(is_array($request) ? array_filter($request,fn($e) => $e['codigo']==25) : []),
                "aporte_ccf"=>array_first(is_array($request) ? array_filter($request,fn($e) => $e['codigo']==28) : []),
                "aporte_sena"=>array_first(is_array($request) ? array_filter($request,fn($e) => $e['codigo']==31) : []),
                "aporte_icbf"=>array_first(is_array($request) ? array_filter($request,fn($e) => $e['codigo']==30) : []),
                "aporte_inst"=>array_first(is_array($request) ? array_filter($request,fn($e) => $e['codigo']==33) : []),
                "aporte_esap"=>array_first(is_array($request) ? array_filter($request,fn($e) => $e['codigo']==32) : []),
            ];
        }

        public static function getVariablesPago(){
            $con = getConexion();
			$sql = "SELECT * FROM ccpethumvariables WHERE estado = 'S'";
			$request = $con->select_all($sql);
			if(!empty($request)){
				foreach ($request as &$det) {
					$sql = "SELECT codigo2 as provision FROM ccpethumvariables_pro WHERE codigo1 = '$det[codigo]'";
					$det['provisiones'] = array_values(array_column($con->select_all($sql),"provision"));
					$det['nombre'] = ucfirst(strtolower($det['nombre']));
                    $det['detalle'] = [];
                    $det['is_checked_salud_empleado'] = 1;
                    $det['is_checked_salud_empresa'] = 1;
                    $det['is_checked_pension_empleado'] = 1;
                    $det['is_checked_pension_empresa'] = 1;
                    $det['is_checked_arl'] = 1;
                    $det['is_checked_ccf'] = 1;
                    $det['is_checked_icbf'] = 1;
                    $det['is_checked_sena'] = 1;
                    $det['is_checked_inst_tecnico'] = 1;
                    $det['is_checked_esap'] = 1;
                    $det['nombre'] = ucfirst(strtolower($det['nombre']));
				}
			}
			return $request;
		}

        /** Los rangos del fondo de solidaridad en pesos, con el salario mínimo de esa vigencia. */
        public static function getFondoSolidario(int $vigencia){
            $con = getConexion();
            $salario = HelperNomina::getVariablesGenerales($vigencia)['salario'];
            $sql = "SELECT * FROM humfondosoli WHERE estado = 'S'";
            $request = $con->select_all($sql);
            return array_map(function($e)use($salario){
                $e['rangoinicial'] = $e['rangoinicial']*$salario;
                $e['rangofinal'] = $e['rangofinal']*$salario;
                $e['porcentaje'] = $e['porcentaje']/100;
                return $e;
            },$request);
        }

        /**
         * @return array<string, float> por campo de VariablesGenerales::VALORES
         *
         * @throws \Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales si la vigencia no las tiene
         */
        public static function getVariablesGenerales(int $vigencia): array{
            return (new \Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRepository(\App\Database::connection()))->deVigencia($vigencia)->valores;
        }

        /** Con el salario que el nivel del cargo tiene en esa vigencia. */
        public static function getContrato($id, int $vigencia){
            $con = getConexion();
            $sqlSalario = \Modules\GestionHumana\NivelSalarial\NivelSalarialRepository::valorSql($vigencia);

            $sql = "SELECT
            cab.id as codigo,
            cab.tercero,
            cab.tipo,
            cab.periodo,
            DATE_FORMAT(cab.fecha_inicial,'%d/%m/%Y') as fecha_inicial,
            DATE_FORMAT(cab.fecha_final,'%d/%m/%Y') as fecha_final,
            DATE_FORMAT(cab.fecha_inicial,'%Y-%m-%d') as fecha_ingreso,
            cab.banco,
            cab.cuenta,
            cab.cargo_id,
            cab.estado,
            cab.automatico,
            c.nombrecargo as nombre_cargo,
            $sqlSalario as salario,
            s.id_nivel as escala,
            s.nombre as nivel_salarial,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre,
            b.nombre as nombre_banco,
            p.nombre as nombre_periodo,
            t.direccion,
            t.tipodoc,
            p.dias
            FROM hum_contratos cab
            LEFT JOIN terceros t ON cab.tercero = t.cedulanit
            LEFT JOIN planaccargos c ON cab.cargo_id = c.codcargo
            LEFT JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
            LEFT JOIN humperiodos p ON cab.periodo = p.id_periodo
            LEFT JOIN hum_bancosfun b ON cab.banco = b.codigo
            WHERE cab.id = $id
            ORDER BY cab.id DESC";
            $contrato = $con->select($sql);

            if(!empty($contrato)){
                if($contrato['estado'] =="RENOVADO"){
                    $idContrato = $contrato['codigo'];
                    $sqlRev = "SELECT
                    cab.id,
                    cab.tercero,
                    cab.tipo,
                    cab.periodo,
                    DATE_FORMAT(cab.fecha_inicial,'%d/%m/%Y') as fecha_inicial,
                    DATE_FORMAT(cab.fecha_final,'%d/%m/%Y') as fecha_final,
                    DATE_FORMAT(cab.fecha_inicial,'%Y-%m-%d') as fecha_ingreso,
                    cab.banco,
                    cab.cuenta,
                    cab.cargo_id,
                    cab.novedad_id,
                    cab.jornada,
                    cab.contrato,
                    c.nombrecargo as nombre_cargo,
                    $sqlSalario as salario,
                    s.id_nivel as escala,
                    s.nombre as nivel_salarial,
                    CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                    THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                    ELSE t.razonsocial END AS nombre,
                    b.nombre as nombre_banco,
                    p.nombre as nombre_periodo,
                    t.direccion,
                    t.tipodoc,
                    p.dias
                    FROM hum_contratos_renovacion cab
                    LEFT JOIN terceros t ON cab.tercero = t.cedulanit
                    LEFT JOIN planaccargos c ON cab.cargo_id = c.codcargo
                    LEFT JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
                    LEFT JOIN humperiodos p ON cab.periodo = p.id_periodo
                    LEFT JOIN hum_bancosfun b ON cab.banco = b.codigo
                    LEFT JOIN hum_contratos_novedades nov ON nov.id = cab.novedad_id
                    WHERE nov.contrato_id = $idContrato ORDER BY nov.id DESC LIMIT 1";

                    $arrRev = $con->select($sqlRev);

                    $request[$i]['fecha_inicial'] = $arrRev['fecha_inicial'];
                    $request[$i]['fecha_final'] = $arrRev['fecha_final'];
                    $request[$i]['salario'] = $arrRev['salario'];
                    $request[$i]['nombre_cargo'] = $arrRev['nombre_cargo'];
                    $request[$i]['nombre_periodo'] = $arrRev['nombre_periodo'];
                    $request[$i]['tipo'] = $arrRev['tipo'];

                }

                $sqlSeg = "SELECT seg.pension,seg.salud,arl.tarifa as arl,te.tipoemprse as tipo_fondo,
                seg.cesantias,seg.tercero_eps,seg.tercero_arl,seg.tercero_afp,seg.tercero_fondo
                FROM hum_contratos_seguridad seg
                LEFT JOIN hum_nivelesarl arl ON arl.id = seg.riesgo_id
                LEFT JOIN hum_terceros_emprse te ON seg.tercero_afp = te.numdocumento
                WHERE seg.contrato_id = {$contrato['codigo']} ORDER BY seg.id DESC LIMIT 1";

                $sqlPtto = "SELECT ptto.id,
                ptto.contrato_id,
                ptto.vinculacion,
                ptto.ptto_salario,
                ptto.ptto_pago,
                ptto.ptto_para,
                ptto.fuente,
                ptto.indicador,
                bpin.codigo AS bpin,
                ptto.cc_id as centro,
                ptto.seccion_id as seccion,
                ptto.meta
                FROM hum_contratos_ptto ptto
                LEFT JOIN ccpproyectospresupuesto AS bpin ON ptto.id_bpin = bpin.id
                WHERE contrato_id = {$contrato['codigo']}
                ORDER BY id DESC LIMIT 1";

                $contrato['presupuesto'] =  $con->select($sqlPtto);
                $contrato['seguridad'] = $con->select($sqlSeg);
                $contrato['is_checked'] = 0;
            }

            return $contrato;
        }

        public static function getVariablesParafiscales(){
            $con = getConexion();
			$sql = "SELECT codigo,funcionamiento,inversion,gastoscomerc as comercial,sector
			FROM humparafiscalesccpet_det WHERE estado = 'S'";
			$request = $con->select_all($sql);
			return $request;
		}

        public static function getCargo($cargo,$tercero){
            $con = getConexion();
            $sqlSalario = \Modules\GestionHumana\NivelSalarial\NivelSalarialRepository::valorSql((int) date('Y'));

            $sql = "SELECT
            c.codcargo as codigo,
            c.nombrecargo as nombre,
            c.clasificacion,
            $sqlSalario as valor,
            s.id_nivel as escala,
            s.nombre as nivel_salarial,
            pa.nombrearea as dependencia,
            pt.cedulanit,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre_tercero
            FROM planaccargos c
            LEFT JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
            LEFT JOIN planestructura_terceros pt ON c.codcargo = pt.codcargo AND pt.estado = 'S'
            LEFT JOIN planacareas pa ON pa.codarea = c.dependencia
            LEFT JOIN terceros t ON t.cedulanit = pt.cedulanit
            WHERE c.codcargo = '$cargo' OR pt.cedulanit LIKE '$tercero'";

            $request = $con->select($sql);
            if(!empty($request)){
                //Seleccionar requisitos
                $sql = "SELECT * FROM hum_caracterizacion_funciones ORDER BY orden";
                $arrFunciones = $con->select_all($sql);
                $arrData = [];
                if(!empty($arrFunciones)){
                    $total = count(is_countable($arrFunciones) ? $arrFunciones : (array) $arrFunciones);
                    for ($i=0; $i < $total ; $i++) {
                        $e = $arrFunciones[$i];
                        $idFuncion = $e['id'];
                        $sqlTipos = "SELECT * FROM hum_caracterizacion_tipo WHERE funcion_id = $idFuncion ORDER BY orden ";
                        $arrTipos = $con->select_all($sqlTipos);
                        if(!empty($arrTipos)){
                            $totalTipos = count(is_countable($arrTipos) ? $arrTipos : (array) $arrTipos);
                            for ($j=0; $j < $totalTipos ; $j++) {
                                $idTipo = $arrTipos[$j]['id'];
                                $sqlRequisitos = "SELECT * FROM hum_caracterizacion_requisito WHERE tipo_id = $idTipo";
                                $arrRequisitos = $con->select_all($sqlRequisitos);
                                $totalRequisitos = count(is_countable($arrRequisitos) ? $arrRequisitos : (array) $arrRequisitos);
                                for ($k=0; $k < $totalRequisitos ; $k++) {
                                    $arrRequisitos[$k]['is_checked'] = 0;
                                }
                                $arrTipos[$j]['requisitos'] = $arrRequisitos;
                                $arrTipos[$j]['is_checked'] = 1;
                            }
                            $arrTipos = array_values(is_array($arrTipos) ? array_filter($arrTipos,fn($e) => !empty($e['requisitos'])) : []);
                            $arrFunciones[$i]['tipos'] = $arrTipos;
                            $arrFunciones[$i]['is_checked'] = 0;
                            array_push($arrData,$arrFunciones[$i]);
                        }
                    }
                }

                $dataRequisitos = $arrData;

                $id = $request['codigo'];
                $sql = "SELECT hf.id as funciones_id, ht.id as tipo_id, hr.id as requisito_id
                FROM planaccargos_requisitos pr
                INNER JOIN hum_caracterizacion_requisito hr ON hr.id = pr.requisito_id
                INNER JOIN hum_caracterizacion_tipo ht ON ht.id = hr.tipo_id
                INNER JOIN hum_caracterizacion_funciones hf ON hf.id = ht.funcion_id
                WHERE hr.estado = 'S' AND ht.estado = 'S' AND hf.estado = 'S' AND pr.cargo_id = $id";
                $arrCargoRequisitos = $con->select_all($sql);

                if(!empty($arrCargoRequisitos)){
                    for ($j=0; $j < count($dataRequisitos) ; $j++) {
                        $areas = $dataRequisitos[$j];
                        $tipos = $areas['tipos'];
                        for ($k=0; $k < count(is_countable($tipos) ? $tipos : (array) $tipos) ; $k++) {
                            $tipo = $tipos[$k];
                            $requisitos = $tipo['requisitos'];
                            for ($l=0; $l < count(is_countable($requisitos) ? $requisitos : (array) $requisitos)  ; $l++) {
                                $requisito = $requisitos[$l];
                                $cargoReq = is_array($arrCargoRequisitos) ? array_filter($arrCargoRequisitos,fn($e) => $requisito['id'] == $e['requisito_id'] && $tipo['id'] == $e['tipo_id']
                                && $areas['id'] == $e['funciones_id']) : [];
                                $requisito['is_checked'] = !empty($cargoReq) ? 1 : 0;
                                $requisito['checked'] =1;
                                $requisitos[$l] = $requisito;
                            }
                            $tipos[$k]['requisitos'] = $requisitos;
                            $tipos[$k]['is_checked'] = !empty(is_array($requisitos) ? array_filter($requisitos,fn($e) => $e['is_checked'] == 1) : []) ? 1 : 0;
                        }
                        $dataRequisitos[$j]['tipos'] = $tipos;
                        $dataRequisitos[$j]['is_checked'] = !empty(is_array($tipos) ? array_filter($tipos,fn($e) => $e['is_checked'] == 1) : []) ? 1 : 0;
                    }
                }
                
                $request['requisitos'] = $dataRequisitos;
            }

            return $request;
        }
    }
?>