<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require '../../../vendor/autoload.php';

    use AMS\PropertyTax;

    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) {
        /*ini_set('display_errors', '1');
          ini_set('display_startup_errors', '1');
          error_reporting(E_ALL);*/
        session_start();
    }
    //dep($_POST);exit;
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="search"){
            $obj->search($_POST['search']);
        }
    }

    class Plantilla{
        private $linkbd;
        private $arrData;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function search(string $search){
            if(!empty($_SESSION)){
                try {
                    $request = $this->selectData($search);
                    if(!empty($request)){
                        $detalle = $this->selectDetalle($request['codigo_catastro']);
                        $propietarios = $request['vigencia'] !== null
                            ? $this->selectPropietarios($request['id'],$request['vigencia'])
                            : [];
                        $arrResponse = ["status"=>true,"data"=>$request,"detalle"=>$detalle,"propietarios"=>$propietarios];
                    }else{
                        $arrResponse = ["status"=>false];
                    }
                } catch (\AMS\ApiException $e) {
                    error_log('AMS bridge call failed (histórico predial): '.$e->getMessage());
                    $arrResponse = ["status"=>false,"error"=>true,"msg"=>$e->forStaff()];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectData($search) {
            $response = new PropertyTax()->searchProperties($search);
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
                'avaluo' => $assessment['total_value'] ?? null,
                'tasa' => $record['rate_per_mille'] ?? null,
                'vigencia' => $assessment['fiscal_year'] ?? null,
                'direccion' => $record['address'] ?? null,
                'ha' => $record['hectares'] ?? null,
                'met2' => $record['square_meters'] ?? null,
                'areacon' => $record['built_area'] ?? null,
                'created_at' => $record['created_at'] ?? null,
                'destino' => $record['economic_destination']['name'] ?? null,
                'tipopredio' => $record['property_type']['name'] ?? null,
            ];
        }
        public function selectPropietarios($id, $year) {
            $owners = new PropertyTax()->getPropertyOwners($id, (int) $year);

            return array_map(fn($o) => [
                'nombre' => $o['name'],
                'documento' => $o['identification_number'],
                'orden' => $o['order'],
            ], $owners);
        }
        public function selectDetalle($cedula){
            $sql = "SELECT
            t.idpredial,
            t.estado,
            td.vigliquidada,
            DATE_FORMAT(t.fecha,'%d/%m/%Y') as fechali,
            td.avaluo,
            td.tasav,
            td.predial,
            td.intpredial,
            td.bomberil,
            td.intbomb,
            td.medioambiente,
            td.intmedioambiente,
            td.descuentos,
            td.totaliquidavig
            FROM tesoliquidapredial t
            INNER JOIN tesoliquidapredial_det td
            ON t.idpredial = td.idpredial
            WHERE t.codigocatastral = '$cedula'";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total ; $i++) {
                    $estado = $request[$i]['estado'];
                    $request[$i]['recibo'] ="";
                    if($estado == "P"){
                        $idPredial = $request[$i]['idpredial'];
                        $request_recibo = ($legacyQueryResult = mysqli_query(
                            $this->linkbd,
                            "SELECT r.id_recibos, DATE_FORMAT(r.fecha,'%d/%m/%Y') as fecha,
                            b.ncuentaban as cuenta
                            FROM tesoreciboscaja r
                            INNER JOIN tesobancosctas b
                            ON b.cuenta = r.cuentabanco
                            WHERE r.id_recaudo = $idPredial"
                        )) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
                        $request[$i]['recibo'] = $request_recibo;
                    }
                }
            }
            return $request;
        }
    }
?>
