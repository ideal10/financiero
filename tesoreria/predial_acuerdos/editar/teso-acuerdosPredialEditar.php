<?php
/**
 * RETIRED - predial retirement (gen-1 -> AMS). Dead code, kept for reference only.
 * Reason: its save action calls a save() method that does not exist.
 * Superseded by AMS Predial > Acuerdos de pago (teso-reporteacuerdosdepago.php).
 * Do not extend, reuse or link to this file.
 */
    /* require_once '../../../Librerias/vendor/autoload.php';
    require '../../../vendor/autoload.php'; */

    require '../../../vendor/autoload.php';

    use AMS\PropertyTax;

    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    date_default_timezone_set("America/Bogota");


    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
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
                    try {
                        $predio = $this->selectInfoPredio($cabecera['codcatastral'],$cabecera['tercero']);
                        if($predio === null){
                            echo json_encode(array("status"=>false,"consecutivo"=>$this->selectConsecutivo()),JSON_UNESCAPED_UNICODE);
                            die();
                        }
                        $detalle = $this->selectDetalle($cabecera['idacuerdo'],$predio['id']);
                        $cuotas = $this->selectCuotas($cabecera['idacuerdo']);
                        $arrData = array(
                            "consecutivo"=>$cabecera['idacuerdo'],
                            "consecutivos"=>$this->selectConsecutivos(),
                            "status"=>true,
                            "data"=>array(
                                "cabecera"=>$cabecera,
                                "predio"=>$predio,
                                "detalle"=>$detalle,
                                "cuotas"=>$cuotas
                            )
                        );
                    } catch (\AMS\ApiException $e) {
                        $arrData = array("status"=>false,"consecutivo"=>$this->selectConsecutivo());
                    }
                }else{
                    $arrData = array("status"=>false,"consecutivo"=>$this->selectConsecutivo());
                }
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectCabecera($id){
            $sql = "SELECT idacuerdo,codcatastral,vigencia,cuotas,valor_pago,estado,tercero, DATE_FORMAT(fecha_acuerdo,'%d/%m/%Y')  as fecha
            FROM tesoacuerdopredial WHERE idacuerdo = $id";
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? $__q->fetch_assoc() : null);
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
            WHERE idacuerdo = $id ORDER BY vigencia DESC";
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);

            $assessmentsByYear = [];
            foreach ((new PropertyTax())->getAssessments($idPredio) as $assessment) {
                $assessmentsByYear[$assessment['fiscal_year']] = $assessment;
            }

            $total = count(is_array($request ?? null) ? $request : []);
            for ($i=0; $i < $total ; $i++) {
                $request_avaluo = $assessmentsByYear[(int) $request[$i]['vigencia']] ?? null;

                $request[$i]['valor_avaluo'] = intval($request_avaluo['total_value'] ?? 0);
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
        public function selectCuotas($id){
            $sql = "SELECT *,DATE_FORMAT(fecha_pago,'%d/%m/%Y') as fecha FROM tesoacuerdopredial_pagos WHERE idacuerdo = $id";
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            return $request;
        }
        public function selectInfoPredio($codcatastral,$tercero){
            $property = (new PropertyTax())->lookupProperty($codcatastral, $tercero);

            if (!$property) {
                return null;
            }

            return [
                'id' => $property['id'],
                'codigo_catastro' => $property['cadastral_code'],
                'documento' => $property['identification_number'] ?? null,
                'nombrepropietario' => $property['owner_name'] ?? null,
                'tasa' => $property['rate_per_mille'] ?? null,
                'vigencia' => $property['fiscal_year'] ?? null,
                'destino' => $property['economic_destination'] ?? null,
                'tipopredio' => $property['property_type'] ?? null,
            ];
        }
        public function selectConsecutivo(){
            $sql = "SELECT MAX(idacuerdo) as id FROM tesoacuerdopredial";
            $request = ((($__q = mysqli_query($this->linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['id'] ?? null) : null);
            return $request;
        }
        public function selectConsecutivos(){
            $sql = "SELECT idacuerdo FROM tesoacuerdopredial";
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            return $request;
        }
    }
?>
