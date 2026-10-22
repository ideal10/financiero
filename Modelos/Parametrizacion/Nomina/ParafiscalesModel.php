<?php
    class ParafiscalesModel extends Mysql{
        private $intConsecutivo;
        private $intValor;
        private $strNombre;

        function __construct(){
            parent::__construct();
        }

        public function insertData(array $arrData){
            $arrVariables = $arrData['variables'];
            $sql = "SELECT * FROM humparafiscalesccpet WHERE nombre = '{$arrData['nombre']}'";
            $request = $this->select($sql);
            if(empty($request)){
                $id = $this->selectConsecutivo();
                $sql = "INSERT INTO humparafiscalesccpet (id,codigo, nombre, tipo,porcentaje, estado)
                VALUES(?,?,?,?,?,?)";
                $data = [
                    $id,
                    $arrData['consecutivo'],
                    $arrData['nombre'],
                    $arrData['tipo'],
                    $arrData['porcentaje'],
                    "S"
                ];
                $request = $this->insert($sql,$data);
                $totalVariables = count(is_array($arrVariables ?? null) ? $arrVariables : []);
                for ($i=0; $i < $totalVariables ; $i++) {
                    $sql_max = "SELECT MAX(id_det) as id FROM humparafiscalesccpet_det";
                    $id_det = $this->select($sql_max)['id']+1;

                    $funcionamiento = $arrVariables[$i]['funcionamiento']['codigo'];
                    $temp_funcionamiento = $arrVariables[$i]['temp_funcionamiento']['codigo'];
                    $inversion = $arrVariables[$i]['inversion']['codigo'];
                    $temp_inversion = $arrVariables[$i]['temp_inversion']['codigo'];
                    $comercio = $arrVariables[$i]['comercio'] ? $arrVariables[$i]['comercio']['codigo'] : "";
                    $temp_comercio = $arrVariables[$i]['temp_comercio'] ? $arrVariables[$i]['temp_comercio']['codigo'] : "";
                    $sector = $arrVariables[$i]['sector'];
                    $sql_var = "INSERT INTO humparafiscalesccpet_det (id_det,codigo, funcionamiento, funcionamientotemp,
                    inversion,inversiontemp,gastoscomerc,gastoscomerctemp,sector,estado)
                    VALUES(?,?,?,?,?,?,?,?,?,?)";
                    $data = [
                        $id_det,
                        $arrData['consecutivo'],
                        $funcionamiento,
                        $temp_funcionamiento,
                        $inversion,
                        $temp_inversion,
                        $comercio,
                        $temp_comercio,
                        $sector,
                        "S"
                    ];
                    $this->insert($sql_var,$data);
                }
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function updateData(int $intConsecutivo,array $arrData){
            $arrVariables = $arrData['variables'];
            $sql = "SELECT * FROM humparafiscalesccpet WHERE nombre = '{$arrData['nombre']}' AND codigo != '$intConsecutivo'";
            $request = $this->select($sql);
            if(empty($request)){
                $sql = "UPDATE humparafiscalesccpet SET nombre='{$arrData['nombre']}', tipo='{$arrData['tipo']}',porcentaje={$arrData['porcentaje']}
                WHERE codigo = '$intConsecutivo'";
                $request = $this->update($sql,$arrData);
                $this->delete("DELETE FROM humparafiscalesccpet_det WHERE codigo = '$intConsecutivo'");
                $totalVariables = count(is_array($arrVariables ?? null) ? $arrVariables : []);
                for ($i=0; $i < $totalVariables ; $i++) {
                    $sql_max = "SELECT MAX(id_det) as id FROM humparafiscalesccpet_det";
                    $id_det = $this->select($sql_max)['id']+1;

                    $funcionamiento = $arrVariables[$i]['funcionamiento']['codigo'];
                    $temp_funcionamiento = $arrVariables[$i]['temp_funcionamiento']['codigo'];
                    $inversion = $arrVariables[$i]['inversion']['codigo'];
                    $temp_inversion = $arrVariables[$i]['temp_inversion']['codigo'];
                    $comercio = $arrVariables[$i]['comercio'] ? $arrVariables[$i]['comercio']['codigo'] : "";
                    $temp_comercio = $arrVariables[$i]['temp_comercio'] ? $arrVariables[$i]['temp_comercio']['codigo'] : "";
                    $sector = $arrVariables[$i]['sector'];
                    $sql_var = "INSERT INTO humparafiscalesccpet_det (id_det,codigo, funcionamiento, funcionamientotemp,
                    inversion,inversiontemp,gastoscomerc,gastoscomerctemp,sector,estado)
                    VALUES(?,?,?,?,?,?,?,?,?,?)";
                    $data = [
                        $id_det,
                        $intConsecutivo,
                        $funcionamiento,
                        $temp_funcionamiento,
                        $inversion,
                        $temp_inversion,
                        $comercio,
                        $temp_comercio,
                        $sector,
                        "S"
                    ];
                    $this->insert($sql_var,$data);
                }
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function updateStatus(int $intConsecutivo,string $estado){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE humparafiscalesccpet SET estado = '$estado' WHERE codigo = $this->intConsecutivo";
            $request = $this->update($sql,[$estado]);
            return $request;
        }
        public function selectConceptos(){
            $sql = "SELECT * FROM conceptoscontables WHERE modulo='2'
            AND (tipo= 'FT' OR tipo='IN' OR tipo='IT' OR tipo = 'CP' OR tipo ='CT' OR tipo = 'F') ORDER BY codigo";
            $request = $this->select_all($sql);
            $arrData = array(
                "funcionamiento"=>array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo']=="F";})),
                "temp_funcionamiento"=>array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo']=="FT";})),
                "inversion"=>array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo']=="IN";})),
                "temp_inversion"=>array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo']=="IT";})),
                "comercio"=>array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo']=="CP";})),
                "temp_comercio"=>array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo']=="CT";}))
            );
            return $arrData;
        }
        public function selectVariables(){
            $sql = "SELECT codigo, nombre,estado FROM ccpethumvariables WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectConsecutivo(){
            $sql = "SELECT MAX(RIGHT(codigo,2)) as codigo FROM humparafiscalesccpet";
            $request = $this->select($sql)['codigo']+1;
            return $request;
        }
        public function selectConsecutivos(){
            $sql = "SELECT codigo as id FROM humparafiscalesccpet";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectEdit($intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT * FROM humparafiscalesccpet WHERE codigo = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sql_det = "SELECT * FROM humparafiscalesccpet_det WHERE codigo = '$this->intConsecutivo' ORDER BY codigo ASC";
                $request['variables'] = $this->select_all($sql_det);
            }
            return $request;
        }
        public function selectSearch(){
            $sql = "SELECT codigo,nombre,tipo,estado,porcentaje FROM humparafiscalesccpet ORDER BY codigo DESC";
            $request = $this->select_all($sql);
            $total = count(is_array($request ?? null) ? $request : []);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['is_status'] = $request[$i]['estado'] =="S"? 1 : 0;
                $request[$i]['tipo'] = $request[$i]['tipo'] =="A" ? "Aporte" : "Descuento";
                $request[$i]['nombre'] = ucwords(strtolower($request[$i]['nombre']));
            }
            return $request;
        }
    }
?>
