<?php
    class ModificacionesModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function insertDatos($data){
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

            if($data['finalizar']){
                $sql = "UPDATE ccpetacuerdos SET estado = ? WHERE id_acuerdo = ?";
                $this->update($sql,["F",$acto]);
            }

            if($modificacion == 1){
                $this->delete("DELETE FROM ccpet_adiciones WHERE id_acuerdo = $acto");
                foreach ($detalle as $det) {
                    $tipoGasto = $det['tipo_cuenta'] == "G" ? $arrCuentas[$det['tipo_cuenta']][$det['tipo_gasto']] : $arrCuentas[$det['tipo_cuenta']]; 
                    $tipoGasto = $tipoGasto != "" ? $tipoGasto : $det['tipo_gasto'];
                    $valor = $det['tipo_cuenta'] == "G" ? $det['gasto']['valor'] : $det['ingreso']['valor'];
                    $sql = "INSERT INTO ccpet_adiciones(id_acuerdo,fecha,vigencia,tipo_cuenta,tipo_gasto,seccion_presupuestal,medio_pago,codigo_vigenciag,
                    bpim,programatico,cuenta,fuente,valor,estado,origen,clasificador,area,meta) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                    $this->insert($sql,[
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
            }else if($modificacion == 2){
                $this->delete("DELETE FROM ccpet_reducciones WHERE id_acuerdo = $acto");
                foreach ($detalle as $det) {
                    $tipoGasto = $det['tipo_cuenta'] == "G" ? $arrCuentas[$det['tipo_cuenta']][$det['tipo_gasto']] : $arrCuentas[$det['tipo_cuenta']]; 
                    $tipoGasto = $tipoGasto != "" ? $tipoGasto : $det['tipo_gasto'];
                    $valor = $det['tipo_cuenta'] == "G" ? $det['gasto']['valor'] : $det['ingreso']['valor'];
                    $sql = "INSERT INTO ccpet_reducciones(id_acuerdo,fecha,vigencia,tipo_cuenta,tipo_gasto,seccion_presupuestal,medio_pago,codigo_vigenciag,
                    bpim,programatico,cuenta,fuente,valor,estado,area,producto_servicio,meta) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                    $this->insert($sql,[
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
            }else if($modificacion == 3){
                $this->delete("DELETE FROM ccpet_traslados WHERE id_acuerdo = $acto");
                foreach ($detalle as $det) {
                    $valor = $det['tipo_cuenta'] == "R" ? $det['gasto']['valor'] : $det['ingreso']['valor'];
                    $sql = "INSERT INTO ccpet_traslados(id_acuerdo,fecha,vigencia,tipo,tipo_gasto,seccion_presupuestal,medio_pago,codigo_vigenciag,
                    bpim,programatico,cuenta,fuente,valor,estado,area,producto_servicio,meta) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                    $this->insert($sql,[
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
        

        public function selectActosAdministrativos($tipo,$intEstadoActo){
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
            FROM ccpetacuerdos 
            WHERE  vigencia = $vigencia AND tipo != 'I' $intEstadoActo $condicion ORDER BY id_acuerdo DESC";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectActoDetalle($tipo,$acto){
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
            FROM ccpetacuerdos 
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
                FROM ccpet_adiciones WHERE id_acuerdo = $acto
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
                FROM ccpet_reducciones WHERE id_acuerdo = $acto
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
                FROM ccpet_traslados WHERE id_acuerdo = $acto
                GROUP BY cuenta,fuente,seccion_presupuestal,codigo_vigenciag,medio_pago,bpim,programatico,meta,tipo,tipo_gasto";
            }
            $detalle = $this->select_all($sql);
            foreach ($detalle as &$cta) {
                if($cta['tipo'] == "R" || $cta['tipo']=="C" || $cta['tipo']=="G"){
                    if($cta['bpim'] != ""){
                        $rubro = HelperPaginacion::rubrosInversion(1,1,"","","","",[
                            "cuenta"=>$cta['cuenta'],
                            "fuente"=>$cta['fuente'],
                            "dependencia"=>$cta['dependencia'],
                            "medio_pago"=>$cta['medio_pago'],
                            "indicador"=>$cta['indicador'],
                            "bpin"=>$cta['bpim'],
                            "meta"=>$cta['meta'],
                            "vigencia_gasto"=>$cta['codigo_vigencia'],
                        ])['data'][0];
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
                        ])['data'][0];
                        $parametrosRubro = HelperPresupuesto::getParametroRubro('funcionamiento');
                    }
                    $rubro['cuenta'] = $rubro['codigo'];
                    $rubro['bpim'] = $cta['bpim'];
                    $rubro['rubro'] = HelperPresupuesto::getRubro($parametrosRubro,$rubro);
                    $rubro['indicador'] = $rubro['indicador_codigo'];
                    $rubro['nombre_rubro'] = HelperPresupuesto::getNombreRubro($rubro);
                    $codigoRubro = $rubro['rubro'];
                    $nombreRubro = $rubro['nombre_rubro'];
                }else{
                    $rubro = HelperPaginacion::rubrosIngresos(1,1,"",[
                        "cuenta"=>$cta['cuenta'],
                        "fuente"=>$cta['fuente'],
                        "vigencia_gasto"=>$cta['codigo_vigencia'],
                    ])['data'][0];
                    
                    $codigoRubro = $rubro['codigo']."-".$rubro['fuente'];
                    $nombreRubro = $rubro['nombre']."-".$rubro['nombre_fuente'];
                }
                

                $ingreso = $cta['tipo'] == "C" || $cta['tipo'] == "I" ? $cta['valor'] : 0;
                $gasto = $cta['tipo'] == "R" || $cta['tipo'] == "G" ? $cta['valor'] : 0;
                $saldo = 0;
                $valor = $ingreso > 0 ? $ingreso : $gasto;
                if($valor >= $rubro['saldo']){
                    $saldo = $valor; 
                }
                $rubro = [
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
                    "meta"=>isset($rubro['meta']) ? $rubro['meta'] : "",
                    "nombre_meta"=>isset($rubro['nombre_meta']) ? $rubro['nombre_meta'] : "",
                    "nombre_vigencia"=>$rubro['nombre_vigencia'],
                    "nombre_dependencia"=>isset($rubro['nombre_dependencia']) ? $rubro['nombre_dependencia'] : $rubro['nombre_seccion'],
                    "saldo"=>$saldo, 
                    "ingreso"=>["valor"=>$ingreso,"valor_formato"=>formatNum($ingreso)],
                    "gasto"=>["valor"=>$gasto,"valor_formato"=>formatNum($gasto)],
                    "rubro"=>$codigoRubro,
                    "nombre_rubro"=>$nombreRubro
                ];
                $cta = $rubro;
            }

            $request['detalle'] = $detalle;
            return $request;
        }
    }
?>
