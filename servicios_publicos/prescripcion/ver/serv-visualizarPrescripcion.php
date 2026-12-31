<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if($_POST){

        $obj = new Plantilla();
        $obj->show($_POST['id']);
    }

    class Plantilla{
        private $linkbd;
        private $intId;
        public function __construct(){
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }

        public function show($id){
            if($id > 0){
                $this->intId = $id;
                $sql = "SELECT *, DATE_FORMAT(fecha,'%d/%m/%Y') as fecha FROM srv_prescripciones WHERE id = $this->intId";
                $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
                $intCodigo = $request['cod_usuario'];
                $arrCliente = ($legacyQueryResult = mysqli_query($this->linkbd,"SELECT id, id_tercero,id_barrio, cod_catastral, id_estrato FROM srvclientes WHERE cod_usuario =$intCodigo")) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
                $request['barrio'] = buscaNombreBarrio($arrCliente['id_barrio']);
                $request['direccion'] = encuentraDireccionConIdCliente($arrCliente['id']);
                $request['estrato'] = buscarNombreEstrato($arrCliente['id_estrato']);
                $request['nombre'] = buscaNombreTerceroConId($arrCliente['id_tercero']);
                $request['documento'] = buscaDocumentoTerceroConId($arrCliente['id_tercero']);
                $request['catastro'] = $arrCliente['cod_catastral'];

                if(!empty($request)){
                    $arrResponse = ["status"=>true,"data"=>$request];
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"Error, no existe la prescripción"];
                }
            }else{
                $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
            }
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }
    }
?>
