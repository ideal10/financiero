<?php
require_once '../../../comun.inc';
require '../../../funciones.inc';
require '../../../funcionesSP.inc.php';
date_default_timezone_set("America/Bogota");
/*ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);*/
session_start();
if($_POST){
    $obj = new Plantilla();
    if($_POST['action']=="get"){
        $obj->getData();
    }
}
class Plantilla{
    private $linkbd;
    private $arrData;
    public function __construct() {
        $this->linkbd = conectar_v7();
        $this->linkbd->set_charset("utf8");
    }
    public function getData(){
        if(!empty($_SESSION)){
            $id = intval(strClean($_POST['codigo']));
            $request = $this->selectCabecera($id);
            if(!empty($request)){
                $cabecera = $request;
                $detalle = [];
                if($cabecera['id_predio']!=""){
                    $detalle = $this->selectDetalle($cabecera['idacuerdo'],$cabecera['id_predio']);
                }
                $arrData = array(
                    "consecutivo"=>$cabecera['idabono'],
                    "consecutivos"=>$this->selectConsecutivos(),
                    "status"=>true,
                    "data"=>array(
                        "cabecera"=>$cabecera,
                        "detalle"=>$detalle
                    )
                );
            }else{
                $arrData = array("status"=>false,"consecutivo"=>$this->selectConsecutivo());
            }
            echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
        }
        die();
    }
    public function selectCabecera($id){
        $sql = "SELECT
        id_abono as idabono,
        idacuerdo,
        tercero,
        valortotal,
        concepto,
        cierre as liquidacion,
        tipomovimiento,
        recibo,
        DATE_FORMAT(fecha,'%d/%m/%Y')  as fecha
        FROM tesoabono WHERE id_abono = $id";
        $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();

        $sql="SELECT id_tercero,cedulanit as documento,direccion,tipodoc as tipo_documento,telefono,celular,email as correo,persona as tipo, regimen,
            CASE WHEN razonsocial IS NULL OR razonsocial = ''
            THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
            ELSE razonsocial END AS nombre FROM terceros WHERE cedulanit = '$request[tercero]'";
        $request['nombre'] = mysqli_query($this->linkbd,$sql)->fetch_assoc()['nombre'];

        $request['codigo'] = mysqli_query($this->linkbd,"SELECT codcatastral FROM tesoacuerdopredial WHERE idacuerdo = '$request[idacuerdo]'")->fetch_assoc()['codcatastral'];
        $request['id_predio'] = "";
        $arrDet = mysqli_fetch_all(mysqli_query($this->linkbd,"SELECT codcatastral FROM tesoabono_det WHERE id_abono = $id"),MYSQLI_ASSOC);
        if(!empty($arrDet)){
            $codigo= $request['codigo'];
            $request['id_predio'] = mysqli_query($this->linkbd,"SELECT id FROM predios WHERE codigo_catastro = '$codigo'")->fetch_assoc()['id'];
        }
        return $request;
    }
    public function selectDetalle($id,$idPredio){
        $sql = "SELECT
        tasa as tasa_por_mil,
        predial,
        descuento as predial_descuento,
        intpredial as predial_intereses,
        descuenint as predial_descuento_intereses,
        bomberil,
        intbomberil as bomberil_intereses,
        ambiente as ambiental,
        intambiente as ambiental_intereses,
        valtotal as total_liquidacion,
        vigencia,
        diasmora as dias_mora,
        estado,
        alumbrado
        FROM tesoacuerdopredial_det
        WHERE idacuerdo = $id AND estado = 'P' ORDER BY vigencia DESC";
        $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
        $total = count($request);
        for ($i=0; $i < $total ; $i++) {
            $sql = "SELECT valor_avaluo FROM predio_avaluos WHERE predio_id = $idPredio AND vigencia = '{$request[$i]['vigencia']}'";
            $request[$i]['valor_avaluo'] = intval(mysqli_query($this->linkbd,$sql)->fetch_assoc()['valor_avaluo']);
            $request[$i]['predial'] = intval($request[$i]['predial']);
            $request[$i]['predial_descuento'] = intval($request[$i]['predial_descuento']);
            $request[$i]['predial_intereses'] = intval($request[$i]['predial_intereses']);
            $request[$i]['bomberil'] = intval($request[$i]['bomberil']);
            $request[$i]['bomberil_intereses'] = intval($request[$i]['bomberil_intereses']);
            $request[$i]['ambiental'] = intval($request[$i]['ambiental']);
            $request[$i]['ambiental_intereses'] = intval($request[$i]['ambiental_intereses']);
            $request[$i]['total_liquidacion'] = intval($request[$i]['total_liquidacion']);
            $request[$i]['alumbrado'] = intval($request[$i]['alumbrado']);
        }
        return $request;
    }
    public function selectConsecutivo(){
        $sql = "SELECT MAX(id_abono) as id FROM tesoabono WHERE estado = 'S'";
        $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['id'];
        return $request;
    }
    public function selectConsecutivos(){
        $sql = "SELECT id_abono as id FROM tesoabono WHERE estado = 'S'";
        $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
        return $request;
    }
}

?>
