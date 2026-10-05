<?php
    class ModificacionesModel extends Mysql{
        private $tablas = [
            1=>"ccpetacuerdos",
            2=>"plan_acuerdos",
        ];

        private $tablasDetalle = [
            1=>["adicion"=>"ccpet_adiciones","reduccion"=>"ccpet_reducciones","traslado"=>"ccpet_traslados"],
            2=>["adicion"=>"plan_adiciones","reduccion"=>"plan_reducciones","traslado"=>"plan_traslados"],
        ];

        private $flagMeta;

        function __construct(){
            parent::__construct();
            $this->flagMeta = configBasica()["meta"];
        }

        public function insertDatos($data){
            $tipoModificacion = $data['tipo_modificacion'];
            $actoPlan = $data['acto_plan_id'];
            $tabla = $this->tablas[$tipoModificacion];
            $tablaAdicion = $this->tablasDetalle[$tipoModificacion]['adicion'];
            $tablaReduccion = $this->tablasDetalle[$tipoModificacion]['reduccion'];
            $tablaTraslado = $this->tablasDetalle[$tipoModificacion]['traslado'];

            $modificacion = $data['modificacion'];
            $fecha = $data['fecha'];
            $acto = $data['acto_id'];
            $detalle = $data['detalle'];
            $vigencia = getVigenciaActual();
            $arrCuentas = [
                "I"=>"Ingresos",
                "G"=>[1=>"Funcionamiento",2=>"Servicio a la deuda",3=>"Inversion"],
                "C"=>[1=>"Funcionamiento",2=>"Servicio a la deuda",3=>"Inversion"],
                "R"=>[1=>"Funcionamiento",2=>"Servicio a la deuda",3=>"Inversion"]
            ];

            if($tipoModificacion == 1 && $actoPlan != 0){
                $sql = "UPDATE $tabla SET plan_acuerdo_id =? WHERE id_acuerdo = ?";
                $this->update($sql,[$actoPlan,$acto]);
            }

            if($data['finalizar']){
                $sql = "UPDATE $tabla SET estado = ? WHERE id_acuerdo = ?";
                $this->update($sql,["F",$acto]);
            }

            $bases = getBases();
            foreach ($bases as $base) {
                $con = connectBase($base['base'], $base['usuario']);
                if($modificacion == 1){
                    $con->delete("DELETE FROM $tablaAdicion WHERE id_acuerdo = $acto");
                    foreach ($detalle as $det) {
                        $det["meta"] = $this->flagMeta == 1 && $tipoModificacion == 1 ? $det["meta"] : '';
                        if($det['seccion'] == $base['codigo']){
                            $tipoGasto = $det['tipo_cuenta'] == "G" ? $arrCuentas[$det['tipo_cuenta']][$det['tipo_gasto']] : $arrCuentas[$det['tipo_cuenta']]; 
                            $tipoGasto = $tipoGasto != "" ? $tipoGasto : $det['tipo_gasto'];
                            $valor = $det['tipo_cuenta'] == "G" ? $det['gasto']['valor'] : $det['ingreso']['valor'];
                            $sql = "INSERT INTO $tablaAdicion(id_acuerdo,fecha,vigencia,tipo_cuenta,tipo_gasto,seccion_presupuestal,medio_pago,codigo_vigenciag,
                            bpim,programatico,cuenta,fuente,valor,estado,origen,clasificador,area,meta) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                            $con->insert($sql,[
                                $acto,
                                $fecha,
                                $vigencia,
                                $det['tipo_cuenta'],
                                $tipoGasto,
                                $det['dependencia'],
                                $det['medio_pago'],
                                $det['vigencia'],
                                $det['bpin'],
                                $det['indicador'],
                                $det['cuenta']['codigo'],
                                $det['fuente']['codigo'],
                                $valor,
                                "S",
                                "IN",
                                "",
                                "",
                                $det['meta']
                            ]);
                        }
                    }
                }else if($modificacion == 2){
                    $con->delete("DELETE FROM $tablaReduccion WHERE id_acuerdo = $acto");
                    foreach ($detalle as $det) {
                        $det["meta"] = $this->flagMeta == 1 && $tipoModificacion == 1 ? $det["meta"] : '';
                        if($det['seccion'] == $base['codigo']){
                            $tipoGasto = $det['tipo_cuenta'] == "G" ? $arrCuentas[$det['tipo_cuenta']][$det['tipo_gasto']] : $arrCuentas[$det['tipo_cuenta']]; 
                            $tipoGasto = $tipoGasto != "" ? $tipoGasto : $det['tipo_gasto'];
                            $valor = $det['tipo_cuenta'] == "G" ? $det['gasto']['valor'] : $det['ingreso']['valor'];
                            $sql = "INSERT INTO $tablaReduccion(id_acuerdo,fecha,vigencia,tipo_cuenta,tipo_gasto,seccion_presupuestal,medio_pago,codigo_vigenciag,
                            bpim,programatico,cuenta,fuente,valor,estado,area,producto_servicio,meta) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                            $con->insert($sql,[
                                $acto,
                                $fecha,
                                $vigencia,
                                $det['tipo_cuenta'],
                                $tipoGasto,
                                $det['dependencia'],
                                $det['medio_pago'],
                                $det['vigencia'],
                                $det['bpin'],
                                $det['indicador'],
                                $det['cuenta']['codigo'],
                                $det['fuente']['codigo'],
                                $valor,
                                "S",
                                "",
                                "",
                                $det['meta']
                            ]);
                        }
                    }
                }else if($modificacion == 3){
                    $con->delete("DELETE FROM $tablaTraslado WHERE id_acuerdo = $acto");
                    foreach ($detalle as $det) {
                        $det["meta"] = $this->flagMeta == 1 && $tipoModificacion == 1 ? $det["meta"] : '';
                        if($det['seccion'] == $base['codigo']){
                            $valor = $det['tipo_cuenta'] == "R" ? $det['gasto']['valor'] : $det['ingreso']['valor'];
                            $sql = "INSERT INTO $tablaTraslado(id_acuerdo,fecha,vigencia,tipo,tipo_gasto,seccion_presupuestal,medio_pago,codigo_vigenciag,
                            bpim,programatico,cuenta,fuente,valor,estado,area,producto_servicio,meta) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                            $con->insert($sql,[
                                $acto,
                                $fecha,
                                $vigencia,
                                $det['tipo_cuenta'],
                                $det['tipo_gasto'],
                                $det['dependencia'],
                                $det['medio_pago'],
                                $det['vigencia'],
                                $det['bpin'],
                                $det['indicador'],
                                $det['cuenta']['codigo'],
                                $det['fuente']['codigo'],
                                $valor,
                                "S",
                                "",
                                "",
                                $det['meta']
                            ]);
                        }
                    }
                }
            }
        }

        public function selectActosAdministrativos($tipo,$intEstadoActo,$tipoModificacion){
            $tabla = $this->tablas[$tipoModificacion];
            $condicion ="";
            $intEstadoActo = $intEstadoActo == 1 ? " AND estado != 'N'" : "AND estado='S'" ;
            if($tipo == 1){
                $condicion = " AND valoradicion  > 0";
            }else if($tipo == 2){
                $condicion = " AND valorreduccion  > 0";
            }else if($tipo == 3){
                $condicion = " AND valortraslado  > 0";
            }

            $vigencia = getVigenciaActual();
            $sql = "SELECT id_acuerdo as id,
            consecutivo, 
            numero_acuerdo as descripcion,
            valoradicion as adicion,
            valorreduccion as reduccion,
            valortraslado as traslado,
            valorinicial as inicial,
            tipo,
            fecha,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha_formato
            FROM $tabla 
            WHERE  vigencia = $vigencia AND tipo != 'I' $intEstadoActo $condicion ORDER BY id_acuerdo DESC";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectActoDetalle($tipo,$acto,$tipoModificacion){

            $plan = $tipoModificacion == 1 ? "plan_acuerdo_id," : "";
            $tabla = $this->tablas[$tipoModificacion];
            $tablaAdicion = $this->tablasDetalle[$tipoModificacion]['adicion'];
            $tablaReduccion = $this->tablasDetalle[$tipoModificacion]['reduccion'];
            $tablaTraslado = $this->tablasDetalle[$tipoModificacion]['traslado'];

            $sql = "SELECT id_acuerdo as id,
            consecutivo, 
            numero_acuerdo as descripcion,
            valoradicion as adicion,
            valorreduccion as reduccion,
            valortraslado as traslado,
            valorinicial as inicial,
            tipo,
            $plan
            fecha,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha_formato
            FROM $tabla 
            WHERE id_acuerdo =  $acto ORDER BY id_acuerdo DESC";
            $request = $this->select($sql);

            if($tipo == 1){
                $sql = "SELECT tipo_cuenta as tipo,
                seccion_presupuestal as dependencia,
                medio_pago,
                codigo_vigenciag as codigo_vigencia, 
                vigencia,
                bpim,
                programatico as indicador,
                cuenta,
                fuente,
                sum(valor) as valor,
                meta,
                tipo_gasto
                FROM $tablaAdicion WHERE id_acuerdo = $acto
                GROUP BY cuenta,fuente,seccion_presupuestal,codigo_vigenciag,medio_pago,bpim,programatico,meta,tipo_cuenta,tipo_gasto";
            }else if($tipo == 2){
                $sql = "SELECT tipo_cuenta as tipo,
                seccion_presupuestal as dependencia,
                medio_pago,
                codigo_vigenciag as codigo_vigencia, 
                vigencia,
                bpim,
                programatico as indicador,
                cuenta,
                fuente,
                sum(valor) as valor,
                meta,
                tipo_gasto
                FROM $tablaReduccion WHERE id_acuerdo = $acto
                GROUP BY cuenta,fuente,seccion_presupuestal,codigo_vigenciag,medio_pago,bpim,programatico,meta,tipo_cuenta,tipo_gasto";
            }else{
                $sql = "SELECT tipo,
                seccion_presupuestal as dependencia,
                medio_pago,
                codigo_vigenciag as codigo_vigencia, 
                vigencia,
                bpim,
                programatico as indicador,
                cuenta,
                fuente,
                sum(valor) as valor,
                meta,
                tipo_gasto
                FROM $tablaTraslado WHERE id_acuerdo = $acto
                GROUP BY cuenta,fuente,seccion_presupuestal,codigo_vigenciag,medio_pago,bpim,programatico,meta,tipo,tipo_gasto";
            }

            $bases = HelperVarios::getSeccionesPresupuestales();
            $arrDetalle = [];
            foreach ($bases as $base) {
                $con = connectBase($base['base'], $base['usuario']);
                $dependencias = $base['dependencias'];
                $detalle = $con->select_all($sql);

                foreach ($detalle as $cta) {
                    if($cta['tipo'] == "R" || $cta['tipo']=="C" || $cta['tipo']=="G"){
                        if($cta['bpim'] != ""){
                            $rubro = HelperPaginacion::rubrosPlaneacion(1,1,"","","","",[
                                "cuenta"=>$cta['cuenta'],
                                "fuente"=>$cta['fuente'],
                                "dependencia"=>$cta['dependencia'],
                                "medio_pago"=>$cta['medio_pago'],
                                "indicador"=>$cta['indicador'],
                                "bpin"=>$cta['bpim'],
                                "meta"=>$cta['meta'],
                                "vigencia_gasto"=>$cta['codigo_vigencia'],
                                "con"=>$con
                            ])['data'][0];
    
                            if(empty($rubro)){
                                $rubro = HelperPaginacion::rubrosInversion(1,1,"","","","",[
                                    "cuenta"=>$cta['cuenta'],
                                    "fuente"=>$cta['fuente'],
                                    "dependencia"=>$cta['dependencia'],
                                    "medio_pago"=>$cta['medio_pago'],
                                    "indicador"=>$cta['indicador'],
                                    "bpin"=>$cta['bpim'],
                                    "meta"=>$cta['meta'],
                                    "vigencia_gasto"=>$cta['codigo_vigencia'],
                                    "con"=>$con
                                ])['data'][0];
                            }
    
                            $rubro['subprograma'] = HelperPresupuesto::getSubprograma(substr($cta['indicador'],0,4))['partes'];
                            $rubro['indicador_codigo'] = $cta['indicador'];
                            $rubro['indicador'] = HelperPresupuesto::getIndicador($cta['indicador'])['partes'];
                            $parametrosRubro = HelperPresupuesto::getParametroRubro('inversion');
                        }else{
                            $rubro = HelperPaginacion::rubrosGastos(1,1,"",[
                                "cuenta"=>$cta['cuenta'],
                                "fuente"=>$cta['fuente'],
                                "dependencia"=>$cta['dependencia'],
                                "medio_pago"=>$cta['medio_pago'],
                                "vigencia_gasto"=>$cta['codigo_vigencia'],
                                "con"=>$con
                            ])['data'][0];

                            $parametrosRubro = HelperPresupuesto::getParametroRubro('funcionamiento');
                        }

                        
                        $rubro['cuenta'] = $rubro['codigo'];
                        $rubro['bpim'] = $cta['bpim'];
                        $rubro['rubro'] = HelperPresupuesto::getRubro($parametrosRubro,$rubro);
                        $rubro['indicador'] = $rubro['indicador_codigo'];
                        $rubro['nombre_rubro'] = HelperPresupuesto::getNombreRubro($rubro,$con);
                        $codigoRubro = $rubro['rubro'];
                        $nombreRubro = $rubro['nombre_rubro'];
                    }else{
                        $rubro = HelperPaginacion::rubrosIngresos(1,1,"",[
                            "cuenta"=>$cta['cuenta'],
                            "fuente"=>$cta['fuente'],
                            "vigencia_gasto"=>$cta['codigo_vigencia'],
                            "con"=>$con
                        ])['data'][0];
                        
                        $codigoRubro = $rubro['codigo']."-".$rubro['fuente'];
                        $nombreRubro = $rubro['nombre']."-".$rubro['nombre_fuente'];
                    }
    
                    $ingreso = $cta['tipo'] == "C" || $cta['tipo'] == "I" ? $cta['valor'] : 0;
                    $gasto = $cta['tipo'] == "R" || $cta['tipo'] == "G" ? $cta['valor'] : 0;
                    $saldo = $rubro['saldo'];
                    $valor = $ingreso > 0 ? $ingreso : $gasto;
    
                    if($valor >= $rubro['saldo']){
                        $saldo = $valor; 
                    }
    
                    $rubro = [
                        "seccion"=>$base['codigo'],
                        "nombre_seccion"=>$base['nombre'],
                        "tipo_gasto"=>$cta['tipo_gasto'],
                        "tipo_cuenta"=>$cta['tipo'],
                        "dependencia"=>$cta['dependencia'],
                        "vigencia"=>$cta['codigo_vigencia'],
                        "medio_pago"=>$cta['medio_pago'],
                        "cuenta"=>["codigo"=>$cta['cuenta'],"nombre"=>$cta['cuenta'] != "" ? $rubro['nombre'] : ""],
                        "fuente"=>["codigo"=>$rubro['fuente'],"nombre"=>$rubro['nombre_fuente']],
                        "bpin"=>$cta['bpim'],
                        "nombre_bpin"=>$cta['bpim'] != "" ? $rubro['nombre'] : "",
                        "indicador"=>isset($rubro['indicador']) ? $rubro['indicador'] : "",
                        "nombre_indicador"=>isset($rubro['indicador']) ? $rubro['nombre_indicador'] : "",
                        "meta"=>$this->flagMeta == 1 && isset($rubro['meta'])? $rubro['meta'] : "",
                        "nombre_meta"=>$this->flagMeta == 1 && isset($rubro['meta']) ? $rubro['nombre_meta'] : "",
                        "nombre_vigencia"=>$rubro['nombre_vigencia'],
                        "nombre_dependencia"=>isset($rubro['nombre_dependencia']) ? $rubro['nombre_dependencia'] : $rubro['nombre_seccion'],
                        "saldo"=>$saldo, 
                        "ingreso"=>["valor"=>$ingreso,"valor_formato"=>formatNum($ingreso,2)],
                        "gasto"=>["valor"=>$gasto,"valor_formato"=>formatNum($gasto,2)],
                        "rubro"=>$codigoRubro,
                        "nombre_rubro"=>$nombreRubro
                    ];

                    $arrDetalle[] = $rubro;
                }
            }

            $request['detalle'] = $arrDetalle;
            return $request;
        }

        public function updateActoPlaneacion($data){
            $acto = $data['acto'];
            $flag = $data['flag'];
            $actualizar = $data['actualizar'];

            if($actualizar){
                $sql = "SELECT plan_acuerdo_id FROM ccpetacuerdos WHERE id_acuerdo =?";
                $actoPlaneacion = $this->select($sql,[$acto])['plan_acuerdo_id'];

                if(!$flag){
                    $sql = "UPDATE ccpetacuerdos SET plan_acuerdo_id =? WHERE id_acuerdo = ?";
                    $this->update($sql,[0,$acto]);
                }else if($flag){
                    $sql = "UPDATE ccpetacuerdos SET plan_acuerdo_id =? WHERE id_acuerdo = ?";
                    $this->update($sql,[$actoPlaneacion,$acto]);
                }
            }
        }
    }
?>
