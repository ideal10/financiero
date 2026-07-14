<?php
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
    session_start();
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
                    $predio = $this->selectInfoPredio($cabecera['codcatastral'],$cabecera['tercero']);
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
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();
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
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);

            $total = count($request);
            for ($i=0; $i < $total ; $i++) {
                $assessments = (new PropertyTax())->getAssessment($idPredio, (int) $request[$i]['vigencia']);
                $request_avaluo = $assessments[0] ?? null;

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
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectInfoPredio($codcatastral,$tercero){
            $response = (new PropertyTax())->searchProperties($codcatastral);
            $property = $response['data'][0] ?? null;

            if (!$property) {
                return null;
            }

            $record = $property['latest_record'] ?? [];
            $owner = $property['latest_main_owner'] ?? [];
            $assessment = $property['assessments'][0] ?? [];

            return [
                'id' => $property['id'],
                'codigo_catastro' => $property['cadastral_code'],
                'documento' => $owner['identification_number'] ?? null,
                'nombrepropietario' => $owner['name'] ?? null,
                'tasa' => $record['rate_per_mille'] ?? null,
                'vigencia' => $assessment['fiscal_year'] ?? null,
                'destino' => $record['economic_destination']['name'] ?? null,
                'tipopredio' => $record['property_type']['name'] ?? null,
            ];
        }
        public function selectConsecutivo(){
            $sql = "SELECT MAX(idacuerdo) as id FROM tesoacuerdopredial";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['id'];
            return $request;
        }
        public function selectConsecutivos(){
            $sql = "SELECT idacuerdo FROM tesoacuerdopredial";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
    }
?>
