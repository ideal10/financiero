<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';

    require '../../../vendor/autoload.php';

    use AMS\PropertyTax;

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
        private $arrData;
        private $strVigencia;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
            $this->strVigencia = date('Y');
        }
        public function save(){
            if(!empty($_SESSION)){
                if(empty($_POST['data'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $arrData = json_decode($_POST['data'],true);
                    $request = $this->insertData($arrData);
                    if(is_numeric($request) && $request > 0){
                        $arrResponse = array("status"=>true,"msg"=>"Datos guardados","consecutivo"=>$this->selectConsecutivo());
                    }else if($request === "existe" ){
                        $arrResponse = array("status"=>false,"msg"=>"Este predio ya tiene un acuerdo de pago. Anular el anterior si debe generar uno nuevo.");
                    }else if($request === "estado_cuenta" ){
                        $arrResponse = array("status"=>false,"msg"=>"No se pudo leer el estado de cuenta en AMS. Verifique la conexión con AMS e inténtelo de nuevo.");
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Ha ocurrido un error, inténtelo de nuevo.");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();

        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = $this->selectEstadosCuentas();
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function insertData(array $data){
            $arrCuotas = $data['cuotas'];
            $arrVigencias = $data['periodos'];

            $sql = "SELECT * FROM tesoacuerdopredial WHERE codcatastral = '{$data['codigo']}' AND estado = 'S' AND vigencia = '$data[vigencia]'";
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            if(empty($request)){
                $arrEstadoCuenta = $this->selectEstadoCuentaAms($data['estado_cuenta'] ?? '');
                if($arrEstadoCuenta === null){
                    return "estado_cuenta";
                }
                $data['estado_cuenta'] = (int) $arrEstadoCuenta['consecutive'];
                $data['codigo'] = $arrEstadoCuenta['property']['cadastral_code'] ?? $data['codigo'];
                $data['documento'] = $arrEstadoCuenta['property']['owners'][0]['identification_number'] ?? ($data['documento'] ?? '');
                $date = date("Y-m-d");

                $sql = "INSERT INTO tesoacuerdopredial(codcatastral,vigencia,tipinteres,cuotas,fecha_acuerdo,valor_pago,estado,tercero,recibo,usuario)
                VALUES(
                    '{$data['codigo']}',
                    '{$data['vigencia']}',
                    'C',
                    {$data['total_cuotas']},
                    '{$date}',
                    {$data['total']},
                    'S',
                    '{$data['documento']}',
                    '{$data['estado_cuenta']}',
                    '{$_SESSION['cedulausu']}'
                )";
                mysqli_query($this->linkbd,$sql);
                $request = mysqli_insert_id($this->linkbd);
                $id = $this->selectConsecutivo();
                $this->insertCuotas($id,$arrCuotas);
                $this->insertVigencias($id,$arrVigencias);
                insertAuditoria("teso_auditoria","teso_funciones_id",4,"Crear",$request);
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function insertVigencias($id,$data){
            foreach ($data as $c) {
                $predial = $c['predial']+$c['predial_descuento'];
                $sql = "INSERT INTO tesoacuerdopredial_det(idacuerdo,predial,intpredial,descuenint,bomberil,intbomberil,
                ambiente,intambiente,descuento,valtotal,tasa,vigencia,estado,diasmora,alumbrado)
                VALUES(
                    $id,
                    $predial,
                    {$c['predial_intereses']},
                    {$c['predial_descuento_intereses']},
                    {$c['bomberil']},
                    {$c['bomberil_intereses']},
                    {$c['ambiental']},
                    {$c['ambiental_intereses']},
                    {$c['predial_descuento']},
                    {$c['total_liquidacion']},
                    {$c['tasa_por_mil']},
                    '{$c['vigencia']}',
                    'S',
                    '{$c['dias_mora']}',
                    '{$c['alumbrado']}'
                )";
                mysqli_query($this->linkbd,$sql);
            }
        }
        public function insertCuotas($id,$data){
            foreach ($data as $c) {
                $sql = "INSERT INTO tesoacuerdopredial_pagos(cuota,idacuerdo,fecha_pago,valor_pago,porcentaje_valor,estado)
                VALUES(
                    {$c['cuota']},
                    $id,
                    '{$c['fecha']}',
                    {$c['valor']},
                    1,
                    'S'
                )";
                mysqli_query($this->linkbd,$sql);
            }
        }

        /**
         * The AMS account statement the agreement is made from, with its
         * property and owners (the latest year's main owner first). Its
         * consecutive is kept as `tesoacuerdopredial.recibo`. Null when the
         * request does not name one or AMS does not have it.
         */
        public function selectEstadoCuentaAms($estadoCuenta): ?array
        {
            $estadoCuenta = trim((string) $estadoCuenta);
            if(!ctype_digit($estadoCuenta) || (int) $estadoCuenta <= 0){
                return null;
            }
            try {
                return (new PropertyTax())->getAccountStatement((int) $estadoCuenta);
            } catch (\AMS\ApiException $e) {
                error_log('AMS bridge call failed (acuerdos crear): '.$e->getMessage());
                return null;
            }
        }

        public function selectConsecutivo(){
            $sql = "SELECT MAX(idacuerdo) as id FROM tesoacuerdopredial";
            $request = ((($__q = mysqli_query($this->linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['id'] ?? null) : null);
            return $request;
        }
        /* public function selectEstadosCuentas(){
            $arrCuentas = [];
            $arrGrupoCuentas = [];
            $arrIdCuentas = [];
            $arrData = [];
            $fecha_actual = date("Y-m-d");
            $sql = "SELECT id,data,created_at FROM estado_cuentas WHERE DATE(created_at) = '$fecha_actual' ";
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            $total = count(is_array($request ?? null) ? $request : []);
            for ($i=0; $i < $total ; $i++) {
                $data = json_decode($request[$i]['data'],true);
                $data['id_estado_cuenta'] = $request[$i]['id'];
                $data['fecha'] = $request[$i]['created_at'];
                $id = $data['id'];
                array_push($arrCuentas,$data);
                if(count(is_array($arrIdCuentas ?? null) ? $arrIdCuentas : []) > 0){
                    $arrValid = array_values(array_filter(is_array($arrIdCuentas ?? null) ? $arrIdCuentas : [],function($e) use($id){return $e == $id;}));
                    if(empty($arrValid)){
                        array_push($arrIdCuentas,$id);
                    }
                }else{
                    array_push($arrIdCuentas,$id);
                }

            }
            $arrGrupoCuentas = $this->groupCuentas($arrIdCuentas,$arrCuentas);
            $arrData = $this->filterCuentasRecientes($arrGrupoCuentas);
            return $arrData;
        } */

        /**
         * Account statements created today and not yet turned into an
         * authorized invoice or agreement — the pool staff pick from to
         * start a new payment agreement. AMS already returns one row per
         * statement (with `property` and `assessments.details` eager-loaded)
         * in its own v0.2 shape, so the old grouping/lookup steps
         * (`groupCuentas()`/`filterCuentasRecientes()`) are no longer needed
         * and nothing here renames fields back to the legacy v0.1 shape —
         * the frontend consumes AMS's field names directly.
         */
        public function selectEstadosCuentas(): array
        {
            try {
                $accountStatements = (new PropertyTax())->getUnconvertedAccountStatements(true);
            } catch (\AMS\ApiException $e) {
                return [];
            }

            return array_map(function ($statement) {
                $statement['assessments'] = array_map(
                    fn ($assessment) => array_merge($assessment, ['is_checked' => true]),
                    $statement['assessments'] ?? [],
                );

                return $statement;
            }, $accountStatements);
        }


        /* public function groupCuentas(array $arrIdCuentas,array $arrCuentas){
            $arrData = [];
            $totalId = count(is_array($arrIdCuentas ?? null) ? $arrIdCuentas : []);
            for ($i=0; $i < $totalId ; $i++) {
                $id = $arrIdCuentas[$i];
                $arrTemp = array_values(array_filter(is_array($arrCuentas ?? null) ? $arrCuentas : [],function($e) use($id){return $e['id'] == $id;}));
                usort($arrTemp, function($a, $b) {
                    return strtotime($b['fecha']) - strtotime($a['fecha']);
                });
                array_push($arrData,$arrTemp);
            }
            return $arrData;
        }
        public function filterCuentasRecientes(array $data){
            $arrData = [];
            $total = count(is_array($data ?? null) ? $data : []);
            for ($i=0; $i < $total; $i++) {
                $cuenta = $data[$i][0];
                $sql = "SELECT id FROM predios WHERE codigo_catastro= '$cuenta[codigo_catastro]'";
                $cuenta['id_predio'] = ((($__q = mysqli_query($this->linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['id'] ?? null) : null);
                $vigencias = $cuenta['liquidacion']['vigencias'];
                for ($j=0; $j < count(is_array($vigencias ?? null) ? $vigencias : []); $j++) {
                    $vigencias[$j]['is_checked'] = true;
                }
                $cuenta['liquidacion']['vigencias'] = $vigencias;
                array_push($arrData,$cuenta);
            }
            return $arrData;
        } */
    }
?>
