<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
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
                            echo json_encode(array("status"=>false,"msg"=>"El predio ".$cabecera['codcatastral']." del acuerdo no existe en AMS con ese propietario."),JSON_UNESCAPED_UNICODE);
                            die();
                        }
                        $detalle = $this->selectDetalle($cabecera['idacuerdo'],$predio['avaluos']);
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
                        error_log('AMS bridge call failed (acuerdos editar): '.$e->getMessage());
                        $arrData = array("status"=>false,"msg"=>$e->forStaff());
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
        public function selectDetalle($id,array $avaluos){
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

            $total = count(is_array($request ?? null) ? $request : []);
            for ($i=0; $i < $total ; $i++) {
                $request[$i]['valor_avaluo'] = intval($avaluos[(int) $request[$i]['vigencia']] ?? 0);
                $request[$i]['predial'] = intval($request[$i]['predial']);
                $request[$i]['predial_descuento'] = intval($request[$i]['predial_descuento']);
                $request[$i]['predial_intereses'] = intval($request[$i]['predial_intereses']);
                $request[$i]['predial_descuento_intereses'] = intval($request[$i]['predial_descuento_intereses']);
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
            $ams = new PropertyTax();
            $owner = $ams->lookupProperty($codcatastral, $tercero);

            if (!$owner) {
                return null;
            }
            $property = $ams->lookupProperties([$codcatastral])['data'][0] ?? [];

            return [
                'id' => $owner['id'],
                'codigo_catastro' => $owner['cadastral_code'],
                'documento' => $owner['identification_number'] ?? null,
                'nombre_propietario' => $owner['owner_name'] ?? null,
                'direccion' => $property['address'] ?? null,
                'hectareas' => $property['hectares'] ?? 0,
                'metros_cuadrados' => $property['square_meters'] ?? 0,
                'area_construida' => $property['built_area'] ?? 0,
                'destino_economico' => $property['economic_destination'] ?? null,
                'predio_tipo' => $property['property_type'] ?? null,
                'avaluos' => array_column($property['years'] ?? [], 'appraisal', 'fiscal_year'),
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
