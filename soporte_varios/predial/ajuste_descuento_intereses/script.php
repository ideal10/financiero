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
                if(!empty($arrData)){
                    $total = count($arrData);
                    $request = 0;
                    for ($i=0; $i < $total ; $i++) {
                        $request = $this->insertData($arrData[$i]);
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
            $sql="SELECT data FROM factura_predials";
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
            return $arrData;
        }
        public function insertData($data){
            $sql = "SELECT id_predial FROM tesoliquidapredial_desc WHERE id_predial =$data[id_predial]";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();
            if(empty($request)){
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
                estado='$data[estado]' WHERE id_predial= '$request[id_predial]'";
            }
            $request = intval(mysqli_query($this->linkbd,$sql));
            return $request;
        }
    }
?>
