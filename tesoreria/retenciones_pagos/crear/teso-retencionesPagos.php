<?php
    date_default_timezone_set("America/Bogota");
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
            $obj->setData();
        }
    }

    class Plantilla{
        private $linkbd;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = array(
                    "conceptos"=>$this->selectConceptos(),
                    "cuentas"=>$this->selectCuentas(),
                    "clasificadores"=>$this->selectClasificadores(),
                    "servicios"=>$this->selectServicios(),
                    "bienes"=>$this->selectBienes(),
                    "cuin"=>$this->selectCuin()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function setData(){
            if(!empty($_SESSION)){
                if($_POST){
                    $objData = json_decode($_POST['data']);
                    if(empty($objData->nombre) || empty($objData->detalles)){
                        $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                    }else{
                        $codigo = $this->selectConsecutivo()+1;
                        $request = $this->insertCabecera(
                            $codigo,
                            ucfirst($objData->nombre),
                            $objData->retencion,
                            $objData->tipo,
                            $objData->destino,
                            $objData->is_terceros,
                            $objData->is_iva,
                            $objData->is_nomina,
                            $objData->participacion
                        );
                        if($request>0){
                            $request = $this->insertDetalle($request,$objData->detalles);
                            if($request > 0){
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados.");
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar el detalle.");
                            }
                        }else if($request=="existe"){
                            $arrResponse = array("status"=>false,"msg"=>"El nombre ya existe, pruebe con uno diferente.");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar la cabecera.");
                        }
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function insertCabecera($intCodigo,$strNombre,$intRetencion,$strTipo,$strDestino,$isTerceros,$isIva,$isNomina,$strParticipacion){
            $sql = "SELECT * FROM tesoretenciones WHERE nombre = '$strNombre'";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            if(empty($request)){
                $sql = "INSERT INTO tesoretenciones(codigo,nombre,tipo,estado,retencion,terceros,iva,destino,nomina,participacion)
                VALUES('$intCodigo','$strNombre','$strTipo','S','$intRetencion','$isTerceros','$isIva','$strDestino','$isNomina', '$strParticipacion')";
                mysqli_query($this->linkbd,$sql);
                $request = mysqli_insert_id($this->linkbd);
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function insertDetalle($intCodigo,$objDetalles){
            $idRet = 0;
            foreach ($objDetalles as $obj) {

                $causacion = $obj->causacion->codigo;
                $ingreso = $obj->ingreso->codigo;
                $sgr = $obj->sgr->codigo;
                $porcentaje = $obj->porcentaje;
                $destino = $obj->destino->tipo;
                $cuenta = $obj->cuenta->codigo;
                $cuentaClasificadora = $obj->cuenta_clasificadora->codigo;
                $codPresu = $this->selectConsecutivoPresu()+1;

                $causacion = $causacion == "" ? -1 : $causacion;
                $ingreso = $ingreso == "" ? -1 : $ingreso;
                $sgr = $sgr == "" ? -1 : $sgr;
                $sql = "INSERT INTO tesoretenciones_det(codigo,cod_presu,conceptocausa,conceptoingreso,modulo,tipoconce,porcentaje,estado,conceptosgr,destino)
                VALUES('$intCodigo','$codPresu','$causacion','$ingreso',4,'RE-RI',$porcentaje,'S','$sgr','$destino')";

                mysqli_query($this->linkbd,$sql);

                $idRet = mysqli_insert_id($this->linkbd);

                $sql = "INSERT INTO tesoretenciones_det_presu(id_retencion,codigo,cod_presu,cuentapres,cuenta_clasificadora)
                VALUES('$idRet','$intCodigo','$codPresu','$cuenta','$cuentaClasificadora')";
                mysqli_query($this->linkbd,$sql);
            }
            return $idRet;
        }
        public function selectConceptos(){
            $sql = "SELECT codigo,nombre,tipo FROM conceptoscontables WHERE modulo='4' AND (tipo = 'RE' OR tipo='SR' OR tipo ='RI' ) ORDER BY codigo";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);

            return $request;
        }
        public function selectCuentas(){
            $maxVersion = ultimaVersionIngresosCCPET();
            $sql = "SELECT codigo, nombre, tipo FROM cuentasingresosccpet WHERE municipio = '1' AND version = '$maxVersion'";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectClasificadores(){
            $sql = "SELECT clasificadores,cuenta FROM ccpetprogramarclasificadores";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectServicios(){
            $sql = "SELECT grupo as codigo, titulo as nombre FROM ccpetservicios
                    WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 5
                    ORDER BY grupo ASC";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectBienes(){
            $sql = "SELECT grupo as codigo, titulo as nombre FROM ccpetbienestransportables
                    WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 7
                    ORDER BY grupo ASC";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectCuin(){
            $sql = "SELECT nombre,codigo_cuin as codigo FROM ccpet_cuin WHERE version=(SELECT MAX(version) FROM ccpet_cuin) ORDER BY id";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectConsecutivo(){
            $sql = "SELECT MAX(codigo) as consecutivo FROM tesoretenciones";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['consecutivo'];
            return $request;
        }
        public function selectConsecutivoPresu(){
            $sql = "SELECT MAX(cod_presu) as consecutivo FROM tesoretenciones_det";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['consecutivo'];
            return $request;
        }
    }
?>
