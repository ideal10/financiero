<?php
    class PagosModel extends Mysql{

        function __construct(){
            parent::__construct();
        }
        public function insertData(array $arrData){
            $arrVariables = $arrData['variables'];
            $sql = "SELECT * FROM ccpethumvariables WHERE nombre = '{$arrData['nombre']}'";
            $request = $this->select($sql);
            if(empty($request)){
                $sql = "INSERT INTO ccpethumvariables (codigo, nombre, pparafiscal, estado, provision, psalud, ppension, parl,
                funcionamiento, funtemporal, inversion, invtemporal, gastoscomerc, gastoscomerctemporal, servicios)
                VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                $arrData = [
                    $arrData['consecutivo'],
                    $arrData['nombre'],
                    $arrData['is_fiscales'],
                    'S',
                    $arrData['is_provisiona'],
                    $arrData['is_salud'],
                    $arrData['is_pension'],
                    $arrData['is_arl'],
                    $arrData['cod_funcionamiento'],
                    $arrData['cod_temp_funcionamiento'],
                    $arrData['cod_inversion'],
                    $arrData['cod_temp_inversion'],
                    $arrData['cod_comercio'],
                    $arrData['cod_temp_comercio'],
                    $arrData['cod_servicios']
                ];
                $request = $this->insert($sql,$arrData);
                if(count(is_array($arrVariables ?? null) ? $arrVariables : [])>0){
                    $totalVariables = count(is_array($arrVariables ?? null) ? $arrVariables : []);
                    for ($i=0; $i < $totalVariables ; $i++) {
                        $sql_var = "INSERT INTO ccpethumvariables_pro (codigo1, codigo2, estado)
                        VALUES(?,?,?)";
                        $this->insert($sql,$arrData['consecutivo'],$arrVariables[$i]['codigo'],'S');
                    }
                }
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function updateData(string $intConsecutivo,array $arrData){
            $arrVariables = $arrData['variables'];
            $sql = "SELECT * FROM ccpethumvariables WHERE nombre = '{$arrData['nombre']}' AND codigo!='$intConsecutivo'";
            $request = $this->select($sql);
            if(empty($request)){
                $sql = "UPDATE ccpethumvariables SET nombre=?, pparafiscal = ?, provision=?, psalud=?,
                ppension=?, parl=?, funcionamiento=?, funtemporal=?, inversion=?, invtemporal=?, gastoscomerc=?, gastoscomerctemporal=?, servicios=?
                WHERE codigo='$intConsecutivo'";
                $arrData = [
                    $arrData['nombre'],
                    $arrData['is_fiscales'],
                    $arrData['is_provisiona'],
                    $arrData['is_salud'],
                    $arrData['is_pension'],
                    $arrData['is_arl'],
                    $arrData['cod_funcionamiento'],
                    $arrData['cod_temp_funcionamiento'],
                    $arrData['cod_inversion'],
                    $arrData['cod_temp_inversion'],
                    $arrData['cod_comercio'],
                    $arrData['cod_temp_comercio'],
                    $arrData['cod_servicios']
                ];
                $request = $this->update($sql,$arrData);
                if(count(is_array($arrVariables ?? null) ? $arrVariables : [])>0){
                    $this->delete("DELETE FROM ccpethumvariables_pro WHERE codigo1 = '$intConsecutivo'");
                    $totalVariables = count(is_array($arrVariables ?? null) ? $arrVariables : []);
                    for ($i=0; $i < $totalVariables ; $i++) {
                        $sql = "INSERT INTO ccpethumvariables_pro (codigo1, codigo2, estado)
                        VALUES(?,?,?)";
                        $this->insert($sql,[  $intConsecutivo, $arrVariables[$i]['codigo'],"S"]);
                    }
                }
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function updateStatus(int $intConsecutivo,string $estado){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE ccpethumvariables SET estado = '$estado' WHERE codigo = $this->intConsecutivo";
            $request = $this->update($sql,[$estado]);
            return $request;
        }
        public function selectSearch(){
            $sql = "SELECT codigo,nombre,provision,estado FROM ccpethumvariables ORDER BY codigo ASC";
            $request = $this->select_all($sql);
            $total = count(is_array($request ?? null) ? $request : []);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['is_status'] = $request[$i]['estado'] =="S"? 1 : 0;
                $request[$i]['is_yellow'] = $request[$i]['codigo'] == $_POST['id_gia']? 1 : 0;
            }
            return $request;
        }
        public function selectEdit($id){
            $sql = "SELECT * FROM ccpethumvariables WHERE codigo = '$id'";
            $request = $this->select($sql);
            if(!empty($request)){
                $sql = "SELECT
                pro.codigo2 as codigo,
                cab.nombre
                FROM ccpethumvariables_pro as pro
                INNER JOIN ccpethumvariables as cab
                ON cab.codigo = pro.codigo2
                WHERE codigo1 = '$id'";
                $request['variables'] = $this->select_all($sql);
            }
            return $request;
        }
        public function selectConceptos(){
            //$sql = "SELECT * FROM conceptoscontables WHERE modulo='2' AND (tipo = 'FT' OR tipo = 'IN' OR tipo = 'IT' OR tipo = 'CP' OR tipo = 'CT' OR tipo = 'F' OR tipo = 'F2') ORDER BY codigo";
            $sql = "SELECT * FROM conceptoscontables WHERE (modulo = '2' AND (tipo IN ('FT', 'IN', 'IT', 'CP', 'CT', 'F'))) OR (modulo = '3' AND tipo = 'F2') ORDER BY codigo";
            $request = $this->select_all($sql);
            $arrData = array(
                "funcionamiento"=>array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo']=="F";})),
                "temp_funcionamiento"=>array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo']=="FT";})),
                "inversion"=>array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo']=="IN";})),
                "temp_inversion"=>array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo']=="IT";})),
                "comercio"=>array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo']=="CP";})),
                "temp_comercio"=>array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo']=="CT";})),
                "servicios"=>array_values(array_filter(is_array($request ?? null) ? $request : [],function($e){return $e['tipo']=="F2";}))
            );
            return $arrData;
        }
        public function selectVariables(){
            $sql = "SELECT codigo, nombre,estado FROM ccpethumvariables WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectConsecutivo(){
            $sql = "SELECT MAX(RIGHT(codigo,2)) as codigo FROM ccpethumvariables";
            $request = $this->select($sql)['codigo']+1;
            return $request;
        }
        public function selectConsecutivos(){
            $sql = "SELECT codigo as id FROM ccpethumvariables";
            $request = $this->select_all($sql);
            return $request;
        }
        
    }
?>
