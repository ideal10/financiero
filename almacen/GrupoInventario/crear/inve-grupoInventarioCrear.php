<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';

    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action']=="save"){
            \Modules\Almacen\Inventario\Corte::detenerEscritura();
            $obj->save($_POST['data']);
        }
    }
    class Plantilla{
        private $linkbd;
        private $strGrupoCodigo;
        private $strCodigoArticulo;
        private $strCodigoBien;
        private $strUnidadMedida;
        private $strNombre;
        private $chrEstado;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function getData (){
            if(!empty($_SESSION)){
                $request['conceptos'] = $this->selectConceptos();
                $request['consecutivo'] = $this->selectConsecutivo();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function save($data){
            if(!empty($_SESSION)){
                if($data !="" ){
                    $arrData = json_decode($data,true);
                    $request = $this->insertGrupo($arrData);
                    if(is_numeric($request) && $request>0){
                        $arrResponse = ["status"=>true,"msg"=>"Grupo de inventario guardado."];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"No se pudo guardar, intentelo de nuevo."];
                    }
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function insertGrupo(array $arrData){
            $arrData['nombre'] = strtoupper($arrData['nombre']);
            $sql="INSERT INTO almgrupoinv (codigo,nombre,estado,concepent) VALUES ('$arrData[codigo]','$arrData[nombre]','$arrData[estado]', '$arrData[concepto]')";
            $request = intval(mysqli_query($this->linkbd,$sql));
            return $request;
        }
        public function selectConsecutivo(){
            $sql="SELECT MAX(CONVERT(codigo, SIGNED INTEGER)) as codigo FROM almgrupoinv";
            $request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['codigo']+1;
            return $request;
        }
        public function selectConceptos(){
            $sql ="SELECT * FROM conceptoscontables WHERE modulo='5' AND tipo='AE' ORDER BY codigo";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            return $request;
        }

    }
?>
