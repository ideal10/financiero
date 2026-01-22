<?php
    class ParametrosModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function updateDatos(array $data){
            $sql = "SELECT * FROM ccpet_parametros_rubro";
            $request = $this->select($sql);
            if(empty($request)){
                foreach ($data as $det) {
                    $sql = "INSERT INTO ccpet_parametros_rubro(tipo,cuenta,fuente,dependencia,vigencia,medio_pago,indicador,bpin,meta)
                    VALUES(?,?,?,?,?,?,?,?,?)";
                    $request = $this->insert($sql,[
                        $det['tipo'],
                        $det['cuenta'],
                        $det['fuente'],
                        $det['dependencia'],
                        $det['vigencia'],
                        $det['medio_pago'],
                        $det['indicador'],
                        $det['bpin'],
                        $det['meta'],
                    ]);
                }
            }else{
                foreach ($data as $det) {
                    $sql = "UPDATE ccpet_parametros_rubro SET cuenta=?,fuente=?,dependencia=?,vigencia=?,medio_pago=?,indicador=?,bpin=?,meta=?
                    WHERE tipo = '$det[tipo]'";
                    $request = $this->update($sql,[
                        $det['cuenta'],
                        $det['fuente'],
                        $det['dependencia'],
                        $det['vigencia'],
                        $det['medio_pago'],
                        $det['indicador'],
                        $det['bpin'],
                        $det['meta'],
                    ]);
                }
            }
            return $request;
        }

        public function selectDatos($tipo){
            $sql = "SELECT * FROM ccpet_parametros_rubro WHERE tipo = '$tipo'";
            $request = $this->select($sql);
            if(empty($request)){ 
                $request = [];
            }else{
                $request['cuenta'] = $request['cuenta'] == 1 ? true : false;
                $request['fuente'] = $request['fuente'] == 1 ? true : false;
                $request['dependencia'] = $request['dependencia'] == 1 ? true : false;
                $request['vigencia'] = $request['vigencia'] == 1 ? true : false;
                $request['medio_pago'] = $request['medio_pago'] == 1 ? true : false;
                $request['indicador'] = $request['indicador'] == 1 ? true : false;
                $request['bpin'] = $request['bpin'] == 1 ? true : false;
                $request['meta'] = $request['meta'] == 1 ? true : false;
            }
            return $request;
        }
    }
?>
