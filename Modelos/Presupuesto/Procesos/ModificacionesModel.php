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

            if($modificacion == 1){
                $this->delete("DELETE FROM ccpet_adiciones WHERE id_acuerdo = $acto");
                foreach ($detalle as $det) {
                    $tipoGasto = $det['tipo_cuenta'] == "G" ? $arrCuentas[$det['tipo_cuenta']][$det['tipo_gasto']] : $arrCuentas[$det['tipo_cuenta']]; 
                    $valor = $det['tipo_cuenta'] == "G" ? $det['gasto']['valor'] : $det['ingreso']['valor'];
                    $sql = "INSERT INTO ccpet_adiciones(id_acuerdo,fecha,vigencia,tipo_cuenta,tipo_gasto,seccion_presupuestal,medio_pago,codigo_vigenciag,
                    bpim,programatico,cuenta,fuente,valor,estado,origen,clasificador,area,meta) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                    $request = $this->insert($sql,[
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
                    $valor = $det['tipo_cuenta'] == "G" ? $det['gasto']['valor'] : $det['ingreso']['valor'];
                    $sql = "INSERT INTO ccpet_reducciones(id_acuerdo,fecha,vigencia,tipo_cuenta,tipo_gasto,seccion_presupuestal,medio_pago,codigo_vigenciag,
                    bpim,programatico,cuenta,fuente,valor,estado,area,producto_servicio,meta) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                    $request = $this->insert($sql,[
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
                    $request = $this->insert($sql,[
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
        

        public function selectActosAdministrativos($tipo){
            $condicion ="";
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
            WHERE estado='S' AND vigencia = $vigencia AND tipo != 'I' $condicion ORDER BY id_acuerdo DESC";
            $request = $this->select_all($sql);
            foreach ($request as &$cab) {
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
                    valor,
                    meta
                    FROM ccpet_adiciones WHERE id_acuerdo = $cab[id]";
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
                    valor,
                    meta
                    FROM ccpet_reducciones WHERE id_acuerdo = $cab[id]";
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
                    valor,
                    meta
                    FROM ccpet_traslados WHERE id_acuerdo = $cab[id]";
                }
                $detalle = $this->select_all($sql);
                foreach ($detalle as $cta) {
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
                            ])['data'][0];
                        }else{
                            $rubro = HelperPaginacion::rubrosGastos(1,1,"",[
                                "cuenta"=>$cta['cuenta'],
                                "fuente"=>$cta['fuente'],
                                "dependencia"=>$cta['dependencia'],
                                "medio_pago"=>$cta['medio_pago']
                            ])['data'][0];
                            dep($rubro);exit;
                        }
                    }else{
                        $rubro = HelperPaginacion::rubrosIngresos(1,1,"",[
                            "cuenta"=>$cta['cuenta'],
                            "fuente"=>$cta['fuente'],
                        ])['data'][0];
                    }
                    /* $rubro = [
                        "tipo_cuenta"=>this.selectModificacion != 3 ? this.selectTipoCuenta : this.selectTraslado,
                        "tipo_gasto"=>this.selectTipoGasto,
                        "dependencia"=>this.selectDependencia,
                        "vigencia"=>this.selectVigenciaGasto,
                        "medio_pago"=>this.selectMedioPago,
                        "cuenta"=>this.objCuenta,
                        "fuente"=>this.objFuente,
                        "bpin"=>this.objProyecto.codigo,
                        "nombre_bpin"=>this.objProyecto.nombre,
                        "indicador"=>this.objProyecto.indicador,
                        "nombre_indicador"=>this.objProyecto.nombre_indicador ? this.objProyecto.nombre_indicador : "",
                        "meta"=>this.objProyecto.meta,
                        "nombre_meta"=>this.objProyecto.nombre_meta ? this.objProyecto.nombre_meta : "",
                        "nombre_vigencia"=>this.objCuenta.nombre_vigencia ? this.objCuenta.nombre_vigencia : this.objProyecto.nombre_vigencia,
                        "nombre_dependencia"=>this.objCuenta.nombre_dependencia ? this.objCuenta.nombre_dependencia : this.objProyecto.nombre_seccion,
                        "saldo"=>this.saldo, 
                    ]; */
                }
                $cab['detalle'] = $detalle;
            }
            return $request;
        }
    }
?>
