<?php
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    require_once '../../../PHPExcel/Classes/PHPExcel.php';
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';

    session_start();
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="upload"){
            $obj->upload();
        }
    }

    class Plantilla{
        private $linkbd;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function upload(){
            if(!empty($_SESSION)){
                $arrData = $this->selectFacturas();
                if(!empty($arrData['data'])){
                    $data = $arrData['data'];
                    $total = count($data);
                    $request = 0;
                    for ($i=0; $i < $total ; $i++) {
                        $request = $this->insertData($data[$i],$arrData['desc']);
                    }
                    if($request > 0){
                        $arrResponse = array("status"=>true,"msg"=>"Se ha corregido correctamente.");
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Ha ocurrido un error");
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"No hay nada que corregir");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectFacturas(){
            $sql="SELECT data FROM factura_predials ORDER BY id DESC LIMIT 0, 50";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = count($request);
            $arrData = [];

            for ($i=0; $i < $total ; $i++) {
                $factura = json_decode($request[$i]['data'],true);
                $arrVigencias = $factura['liquidacion']['vigencias'];
                $totalVigencias = count($arrVigencias);
                for ($j=0; $j < $totalVigencias ; $j++) {
                    $vigencia = $arrVigencias[$j];
                    if(isset($vigencia['predial_descuento_intereses'])){
                        array_push($arrData,array(
                            "id_predial"=>$factura['id'],
                            "cod_catastral"=>$factura['codigo_catastro'],
                            "user"=>$factura['nombre_propietario'],
                            "vigencia"=>$vigencia['vigencia'],
                            "descuentointpredial"=>$vigencia['predial_descuento_intereses'],
                            "descuentointbomberil"=>$vigencia['bomberil_descuento_intereses'],
                            "descuentointambiental"=>$vigencia['ambiental_descuento_intereses'],
                            "val_alumbrado"=>$vigencia['alumbrado'],
                            "estado"=>"S"
                        ));
                    }
                }
            }
            $sql_desc = "SELECT * FROM tesoliquidapredial_desc";
            $arrDesc = mysqli_fetch_all(mysqli_query($this->linkbd,$sql_desc),MYSQLI_ASSOC);
            return array("data"=>$arrData,"desc"=>$arrDesc);
        }
        public function insertData($data,$arrDesc){
            $flag = empty(array_filter($arrDesc,function($e)use($data){return $data['id_predial']== $e['id_predial'];})) ? 1 : 0;
            if($flag){
                $sql = "INSERT INTO tesoliquidapredial_desc(id_predial,cod_catastral,vigencia,descuentointpredial,descuentointbomberil,descuentointambiental,
                val_alumbrado,estado,user) VALUES(
                    '$data[id_predial]',
                    '$data[cod_catastral]',
                    '$data[vigencia]',
                    '$data[descuentointpredial]',
                    '$data[descuentointbomberil]',
                    '$data[descuentointambiental]',
                    '$data[val_alumbrado]',
                    '$data[estado]',
                    '$_SESSION[cedulausu]'
                )";
            }else{
                $sql = "UPDATE tesoliquidapredial_desc SET id_predial='$data[id_predial]',
                cod_catastral='$data[cod_catastral]',
                vigencia='$data[vigencia]',
                descuentointpredial='$data[descuentointpredial]',
                descuentointbomberil='$data[descuentointbomberil]',
                descuentointambiental='$data[descuentointambiental]',
                val_alumbrado='$data[val_alumbrado]',
                estado='$data[estado]' WHERE id_predial= '$data[id_predial]'";
            }
            $request = intval(mysqli_query($this->linkbd,$sql));
            return $request;
        }
    }
?>
