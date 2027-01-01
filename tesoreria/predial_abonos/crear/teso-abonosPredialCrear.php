<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    /* ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL); */

    date_default_timezone_set("America/Bogota");
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    require '../../../Librerias/vendor/autoload.php';
    require_once '../../../vendor/autoload.php';
    require '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';

    use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoPredial;
    use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoPredialRecorder;
    use Modules\Tesoreria\ImpuestoPredial\Acuerdos\InvalidAbono;

    class Plantilla{
        private $linkbd;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function save(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'] ?? '',true);
                $strMovimiento = $_POST['movimiento'] ?? '';
                if(!is_array($arrData) || !in_array($strMovimiento,["201","401"],true)){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    // comun.inc turns these off for the legacy pages: a commit that fails has to be known.
                    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
                    try {
                        $arrResponse = $strMovimiento == "201" ? $this->insertAbono($arrData) : $this->revertAbono($arrData);
                    } catch (InvalidAbono $e) {
                        $arrResponse = array("status"=>false,"msg"=>$e->getMessage());
                        if($e->isKeySpent){
                            $arrResponse['clave'] = AbonoPredial::newKey();
                        }
                    } catch (\Throwable $e) {
                        error_log("Abono a un acuerdo de predial: ".$e);
                        $arrResponse = array("status"=>false,"msg"=>"Ocurrió un error inesperado. Intente de nuevo.");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = array(
                    "acuerdos" =>$this->selectAcuerdos(),
                    "cuentas"=>$this->selectCuentas(),
                    "abonos"=>$this->selectAbonos(),
                    "clave"=>AbonoPredial::newKey()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        private function insertAbono(array $arrData){
            $abono = AbonoPredial::fromInput(array_merge($arrData,["fecha"=>$_POST['fecha'] ?? '']));
            $guardado = (new AbonoPredialRecorder($this->linkbd))->record($abono,(string) $_SESSION['cedulausu'],(string) $_SESSION['nickusu'],$this->auditContext());
            return $this->saved("Datos guardados",$guardado);
        }
        private function revertAbono(array $arrData){
            $strDescripcion = AbonoPredial::concept((string) ($arrData['descripcion'] ?? ''));
            if($strDescripcion == "" || empty($arrData['id'])){
                throw new InvalidAbono("Los datos están vacíos");
            }
            $guardado = (new AbonoPredialRecorder($this->linkbd))->reverse(
                (int) $arrData['id'],
                $strDescripcion,
                AbonoPredial::date((string) ($_POST['fecha_rev'] ?? '')),
                (string) $_SESSION['cedulausu'],
                $this->auditContext()
            );
            return $this->saved("Documento reversado correctamente",$guardado);
        }
        private function saved(string $strMensaje,$guardado){
            return array("status"=>true,"msg"=>$strMensaje.($guardado->notice != "" ? "; ".$guardado->notice : "").".","consecutivo"=>$guardado->number);
        }
        private function auditContext(){
            return new \App\Audit\AuditContext(
                (int) ($_SESSION['permisos']['modulo'] ?? 0),
                (int) ($_SESSION['permisos']['id_opcion'] ?? 0),
                (int) ($_SESSION['info']['id'] ?? 0),
                (string) getRealIP(),
                date('Y-m-d H:i:s')
            );
        }
        public function selectConsecutivoAbonoAcuerdo($id){
            $sql = "SELECT COUNT(idacuerdo) as total FROM tesoabono WHERE idacuerdo=$id AND estado='S' AND tipomovimiento='201'";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['total']+1;
            return $request;
        }
        public function selectCuentas(){
            $sql = "SELECT TB2.razonsocial,TB1.cuenta,TB1.ncuentaban as banco,TB1.tipo
            FROM tesobancosctas TB1
            INNER JOIN terceros TB2
            ON TB1.tercero = TB2.cedulanit
            INNER JOIN cuentasnicsp TB3
            ON TB1.cuenta=TB3.cuenta
            WHERE TB1.estado='S'";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectAcuerdos(){
            $arrData = [];
            $sql = "SELECT
            idacuerdo as id,
            codcatastral as codigo,
            tercero as documento,
            vigencia,
            recibo as estado_cuenta,
            valor_pago
            FROM tesoacuerdopredial
            WHERE estado = 'S' ORDER BY idacuerdo DESC";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = count($request);
            for ($i=0; $i < $total ; $i++) {
                $abono = $this->selectTotalAbonos($request[$i]['id']);
                $arrCuotas = $this->selectCuotas($request[$i]['id'],$abono);
                $arrDetalle = $this->selectDetalleAcuerdo($request[$i]['id']);
                $strFecha = date("Y");
                $intNumeroAbono = $this->selectConsecutivoAbonoAcuerdo($request[$i]['id']);
                $strConcepto = "Abono Nro. ".$intNumeroAbono." del acuerdo de pago predial Nro. ".$request[$i]['id']." del ".$strFecha;
                $totalVigenciasPagas = 0;
                $totalLiquidacion = 0;
                foreach ($arrDetalle as $d) {
                    $totalLiquidacion+=$d['total_liquidacion'];
                    if($d['is_pago']){
                        $totalVigenciasPagas+=$d['total_liquidacion'];
                    }
                }
                $request[$i]['cuotas']= $arrCuotas;
                $request[$i]['detalle']= $arrDetalle;
                $request[$i]['concepto'] = $strConcepto;
                $request[$i]['abono'] = $abono;
                $request[$i]['saldo'] = $abono-$totalVigenciasPagas;
                $request[$i]['debe'] = $totalLiquidacion-$abono;
                $request[$i]['total_liquidacion'] = $totalLiquidacion;
                if($abono < $request[$i]['valor_pago']){
                    array_push($arrData,$request[$i]);
                }
            }
            //dep($arrData);exit;
            return $arrData;
        }
        public function selectcuotas($id,$abono){
            $sql = "SELECT cuota,
            valor_pago as valor,
            DATE_FORMAT(fecha_pago,'%d/%m/%Y') as fecha,
            estado
            FROM tesoacuerdopredial_pagos WHERE idacuerdo = $id AND estado = 'S'";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = count($request);
            $totalValorCuotas = 0;
            $flag = false;
            for ($i=0; $i < $total ; $i++) {
                $totalValorCuotas+= $request[$i]['valor'];
                $request[$i]['cuota'] = intval($request[$i]['cuota']);
                $request[$i]['is_checked'] = false;
                $request[$i]['is_pago'] = false;
                $request[$i]['saldo'] = $request[$i]['valor'];
                if($abono >= $totalValorCuotas){
                    $request[$i]['estado'] ="P";
                    $request[$i]['is_pago'] =  true;
                    $request[$i]['is_checked'] = true;
                    $request[$i]['saldo'] = 0;
                }else{
                    if(!$flag){
                        if($totalValorCuotas-$abono < $abono){
                            $request[$i]['saldo'] = ceil($totalValorCuotas-$abono);
                            $flag = true;
                        }
                    }
                }

            }
            return $request;
        }
        public function selectAbonos(){
            // "ultimo": the only one of its agreement AbonoPredialRecorder reverses.
            $sql = "SELECT id_abono as idabono,idacuerdo,concepto,tercero as documento, valortotal as total,
            MAX(id_abono) OVER (PARTITION BY idacuerdo) as ultimo
            FROM tesoabono WHERE tipomovimiento = '201' AND estado = 'S' ORDER BY id_abono DESC";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectTotalAbonos($id){
            $sql = "SELECT COALESCE(sum(valortotal),0) as total FROM tesoabono WHERE idacuerdo=$id AND tipomovimiento = '201' AND estado = 'S'";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['total'];
            return $request;
        }
        public function selectDetalleAcuerdo($id){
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
                WHERE idacuerdo = $id ORDER BY vigencia ASC";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = count($request);
            for ($i=0; $i < $total ; $i++) {
                $request[$i]['predial'] = intval($request[$i]['predial']);
                $request[$i]['predial_descuento'] = intval($request[$i]['predial_descuento']);
                $request[$i]['predial_intereses'] = intval($request[$i]['predial_intereses']);
                $request[$i]['bomberil'] = intval($request[$i]['bomberil']);
                $request[$i]['bomberil_intereses'] = intval($request[$i]['bomberil_intereses']);
                $request[$i]['ambiental'] = intval($request[$i]['ambiental']);
                $request[$i]['ambiental_intereses'] = intval($request[$i]['ambiental_intereses']);
                $request[$i]['total_liquidacion'] = intval($request[$i]['total_liquidacion']);
                $request[$i]['alumbrado'] = intval($request[$i]['alumbrado']);
                $request[$i]['is_pago'] = $request[$i]['estado'] == "P" ? true : false;
            }
            return $request;
        }
    }
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action'] =="save"){
            $obj->save();
        }
    }
?>
