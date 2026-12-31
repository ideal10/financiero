<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');

    class buscaPaa {
        private $linkbd;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }

        public function get() {
            if (!empty($_SESSION)) {
                $vigActual = vigencia_usuarios($_SESSION['cedulausu']);
                $sql = "SELECT PAA.codplan AS codigo,
                PAA.descripcion,
                PAA.fechaestinicio AS fecha,
                PAA.duracionest AS duracion_estimada,
                PAA.dias,
                M.nombre AS nombre_modalidad,
                F.nombre AS nombre_fuente,
                PAA.valortotalest AS valor_estimado,
                PAA.valorestvigactual AS valor_vigencia,
                PAA.id,
                PAA.contacto_respon,
                PAA.codigosunspsc AS codigos_unspsc
                FROM contraplancompras AS PAA
                INNER JOIN plan_modalidad_seleccion AS M
                ON PAA.modalidad = M.codigo
                INNER JOIN plan_fuentes_paa AS F
                ON PAA.fuente = F.codigo
                WHERE PAA.vigencia = '$vigActual' AND PAA.estado = 'S'
                ORDER BY PAA.id ASC";
                $data = ($legacyQueryResult = mysqli_query($this->linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

                $arrResponse = [
                    "data" => $data,
                    "responsables" => $this->filtraCargos($vigActual)
                ];

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        private function filtraCargos($vigencia) {
            $sql = "SELECT DISTINCT contacto_respon FROM contraplancompras WHERE vigencia = '$vigencia' AND estado = 'S'";
            $data = ($legacyQueryResult = mysqli_query($this->linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
            return $data;
        }
    }

    if($_POST){
        $obj = new buscaPaa();
        $accion = $_POST["action"];

        if ($accion == "get") {
            $obj->get();
        }
    }
?>
