<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';

    require '../../../vendor/autoload.php';

    use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AcuerdoPredialRecorder;
    use Modules\Tesoreria\ImpuestoPredial\Acuerdos\EstadosCuentaAms;
    use Modules\Tesoreria\ImpuestoPredial\Acuerdos\InvalidAcuerdo;

    date_default_timezone_set("America/Bogota");
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action'] =="save"){
            $obj->save();
        }
    }

    class Plantilla{
        private $linkbd;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function save(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'] ?? '',true);
                if(!is_array($arrData)){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    // comun.inc turns these off for the legacy pages: a commit that fails has to be known.
                    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
                    try {
                        $intAcuerdo = (new AcuerdoPredialRecorder($this->linkbd))->record(
                            (int) ($arrData['estado_cuenta'] ?? 0),
                            array_map('intval',(array) ($arrData['vigencias'] ?? [])),
                            (array) ($arrData['cuotas'] ?? []),
                            (string) $_SESSION['cedulausu'],
                            new \App\Audit\AuditContext(
                                (int) ($_SESSION['permisos']['modulo'] ?? 0),
                                (int) ($_SESSION['permisos']['id_opcion'] ?? 0),
                                (int) ($_SESSION['info']['id'] ?? 0),
                                (string) getRealIP(),
                                date('Y-m-d H:i:s')
                            )
                        );
                        $arrResponse = array("status"=>true,"msg"=>"Datos guardados","consecutivo"=>$intAcuerdo);
                    } catch (InvalidAcuerdo $e) {
                        $arrResponse = array("status"=>false,"msg"=>$e->getMessage());
                    } catch (\Throwable $e) {
                        error_log("Acuerdo de pago predial: ".$e);
                        $arrResponse = array("status"=>false,"msg"=>"Ocurrió un error inesperado. Revise si el acuerdo quedó guardado antes de intentar de nuevo.");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                try {
                    $arrResponse = array("status"=>true,"data"=>(new EstadosCuentaAms())->available());
                } catch (InvalidAcuerdo $e) {
                    $arrResponse = array("status"=>false,"msg"=>$e->getMessage(),"data"=>[]);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
