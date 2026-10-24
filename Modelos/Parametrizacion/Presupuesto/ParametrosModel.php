<?php
    class ParametrosModel extends Mysql{
        public function __construct(){
            parent::__construct();
        }

        public function updateDatos(array $data){
            $manejo = $data["manejo"];
            $visual = $data["visual"];
            $sql= "UPDATE configbasica SET meta = ?";
            $this->update($sql,[$manejo['meta']]);
            
            $request = $this->delete("TRUNCATE TABLE ccpet_parametros_rubro");
            foreach ($visual as $det) {
                $sql = "INSERT INTO ccpet_parametros_rubro(tipo,cuenta,fuente,dependencia,vigencia,medio_pago,indicador,bpin,meta,subprograma)
                VALUES(?,?,?,?,?,?,?,?,?,?)";
                $request = $this->insert($sql,[
                    $det['tipo'],
                    intval($det['cuenta']),
                    intval($det['fuente']),
                    intval($det['dependencia']),
                    intval($det['vigencia']),
                    intval($det['medio_pago']),
                    intval($det['indicador']),
                    intval($det['bpin']),
                    intval($det['meta']),
                    intval($det['subprograma'])
                ]);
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
                $request['subprograma'] = $request['subprograma'] == 1 ? true : false;
            }
            return $request;
        }
    }
?>
