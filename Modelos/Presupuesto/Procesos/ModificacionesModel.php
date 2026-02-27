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
        

        public function selectActosAdministrativos(){
            $vigencia = getVigenciaActual();
            $sql = "SELECT id_acuerdo as id,
            consecutivo, 
            numero_acuerdo as descripcion,
            valoradicion as adicion,
            valorreduccion as reduccion,
            valortraslado as traslado,
            valorinicial as inicial,
            tipo
            FROM ccpetacuerdos 
            WHERE estado='S' AND vigencia = $vigencia AND tipo != 'I' ORDER BY id_acuerdo DESC";
            $request = $this->select_all($sql);
            foreach ($variable as $key => $value) {
                # code...
            }
            return $request;
        }
    }
?>
