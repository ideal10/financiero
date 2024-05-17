<?php
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    session_start();
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action']=="save"){
            $obj->save();
        }
    }

    class Plantilla{
        private $linkbd;
        private $arrData;
        private $strVigencia;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function getData(){
            if(!empty($_SESSION)){
                $concepto = $this->selectConcepto($_POST['codigo']);
                $max = mysqli_query($this->linkbd,"SELECT MAX(id) as max FROM contexogenaconce_cab")->fetch_assoc()['max'];
                if(!empty($concepto)){
                    $request['conceptos'] = $this->selectConceptos();
                    $request['formatos'] = $this->selectFormatos();
                    $request['cuentas'] = $this->selectCuentas();
                    $request['concepto'] = $concepto;
                    $request['max'] = $max;
                    $arrResponse = array("status"=>true,"data"=>$request);
                }else{
                    $arrResponse = array("status"=>false,"data"=>$max);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function save(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                if(empty($arrData)){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $request = $this->updateConcepto($arrData['cabecera']);
                    if(is_numeric($request) && $request > 0){
                        $request = $this->insertConceptoDet($arrData['cabecera']['id'],$arrData['detalle']);
                        if(is_numeric($request) && $request > 0){
                            $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"Error en detalle");
                        }
                    }else if($request =="existe"){
                        $arrResponse = array("status"=>false,"msg"=>"El concepto ya existe, pruebe con otro.");
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Error en cabecera");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function updateConcepto($data){
            $sql = "SELECT * FROM contexogenaconce_cab WHERE codigo = '$data[codigo]' AND formato = '$data[formato]' AND id!=$data[id]";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            if(empty($request)){
                $sql ="UPDATE contexogenaconce_cab SET codigo ='$data[codigo]',formato='$data[formato]'
                WHERE id = $data[id]";
                $request = intval(mysqli_query($this->linkbd,$sql));
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function insertConceptoDet($id,$data){
            mysqli_query($this->linkbd,"DELETE FROM contexogenaconce_det WHERE codigo = $id");
            foreach ($data as $d) {
                $sql ="INSERT INTO contexogenaconce_det(codigo,cuenta,nombre,tipo)
                VALUES($id,'$d[cuenta]','$d[nombre]','$d[tipo_id]')";
                $request = intval(mysqli_query($this->linkbd,$sql));
            }
            return $request;
        }
        public function selectConcepto($codigo){
            $sqlCab = "SELECT * FROM contexogenaconce_cab WHERE id = $codigo";
            $sqlDet = "SELECT *,tipo as tipo_id FROM contexogenaconce_det WHERE codigo = $codigo";
            $request['cabecera'] = mysqli_query($this->linkbd,$sqlCab)->fetch_assoc();
            $request['detalle'] = mysqli_fetch_all(mysqli_query($this->linkbd,$sqlDet),MYSQLI_ASSOC);
            return $request;
        }
        public function selectFormatos(){
            $sql = "SELECT * FROM contexogenaformatos WHERE estado ='S' ORDER BY formato";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectConceptos(){
            $sql = "SELECT * FROM contexogenaconceptos WHERE estado ='S' ORDER BY codigo";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectCuentas(){
            $sql="SELECT * FROM
            (
            SELECT cn1.cuenta,cn1.nombre,cn1.naturaleza,cn1.centrocosto,cn1.tercero,cn1.tipo,cn1.estado
            FROM cuentasnicsp AS cn1 INNER JOIN cuentasnicsp AS cn2 ON cn2.tipo='Auxiliar'
            AND cn2.cuenta LIKE CONCAT( cn1.cuenta,  '%' )
            WHERE cn1.tipo='Mayor'
            GROUP BY cn1.cuenta
            UNION SELECT cuenta,nombre,naturaleza,centrocosto,tercero,tipo,estado
            FROM cuentasnicsp WHERE tipo='Auxiliar'
            ) AS tabla ORDER BY 1";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return array("data"=>$request,"total"=>count($request));
        }
    }
?>
