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
                $data = $this->selectConceptos();
                $concepto = $this->selectConcepto($_POST['codigo']);
                $max = mysqli_query($this->linkbd,"SELECT MAX(id) as max FROM contexogenaconce_cab")->fetch_assoc()['id'];
                if(!empty($concepto)){
                    $request['conceptos'] = $data['conceptos'];
                    $request['formatos'] = $data['formatos'];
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
        public function selectConceptos(){
            $año = date('Y');
            $arrNombreFormatos = array(
                "1001"=>"PAGOS O ABONOS EN CUENTA Y RETENCIONES PRACTICADAS",
                "1003"=>"RETENCIONES EN LA FUENTE QUE LE PRACTICARON",
                "1004"=>"DESCUENTOS TRIBUTARIOS",
                "1007"=>"INGRESOS RECIBIDOS",
                "1008"=>"SALDO DE CUENTAS POR COBRAR",
                "1009"=>"SALDO DE CUENTAS POR PAGAR",
                "1011"=>"INFORMACIÓN DE LAS DECLARACIONES TRIBUTARIAS",
                "1012"=>"INFORMACIÓN DECLARACIONES TRIBUTARIAS, ACCIONES, INVERSIONES",
                "1034"=>"INFORMACION DE ESTADOS FINANCIEROS CONSOLIDADAS GRUPOS ECONÓMICOS",
                "1056"=>"PAGOS O ABONOS EN CUENTA Y RETENCIONES POR SECRETARIOS GENERALES QUE ADMINISTRAN RECURSOS DEL TESORO",
                "1647"=>"INGRESOS RECIBIDOS PARA TERCEROS",
                "2275"=>" INGRESOS NO CONSTITUTIVOS DE RENTA NI GANANCIA"
            );
            $sql = "SELECT * FROM contexogenaconceptos WHERE vigencia = '$año'";
            $conceptos = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $formatos = mysqli_fetch_all(mysqli_query($this->linkbd,"SELECT formato FROM contexogenaconceptos WHERE vigencia = '$año' GROUP BY formato"),MYSQLI_ASSOC);
            $lastRow = count($formatos);
            for ($i=0; $i < $lastRow ; $i++) {
                $formatos[$i]['nombre'] = $arrNombreFormatos[$formatos[$i]['formato']];
            }
            return array("conceptos"=>$conceptos,"formatos"=>$formatos);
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
