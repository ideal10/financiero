<?php
/**
 * DEPRECATED - predial retirement (gen-1 -> AMS).
 * Superseded by AMS Predial > Acuerdos de pago (teso-reporteacuerdosdepago.php).
 * Writes are not blocked yet. Do not extend or reuse.
 */
    /* ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL); */

    date_default_timezone_set("America/Bogota");
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    require '../../../Librerias/vendor/autoload.php';
    require '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    require_once 'ContabilidadTrait.php';
    require_once 'LiquidacionTrait.php';
    require_once 'ReciboTrait.php';
    require_once 'AbonoTrait.php';


    class Plantilla{
        use ContabilidadTrait,LiquidacionTrait,ReciboTrait,AbonoTrait;
        private $linkbd;
        private $intId;
        private $intTipoComp;
        private $strTipoComp;
        private $intDebito;
        private $intCredito;
        private $intDiferencia;
        private $chrEstado;
        private $chrCentroCosto;
        private $strConcepto;
        private $strCuenta;
        private $strTercero;
        private $intTotal;
        private $strVigencia;
        private $intTipoRevertComp;
        private $intEstadoCont;
        private $strFecha;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
            $this->chrEstado = 1;
            $this->intDiferencia = 0;
            $this->intTotal = 0;
            $this->intTipoComp = 34;
            $this->intTipoRevertComp = 2034;
            $this->chrCentroCosto = "01";
            $this->intEstadoCont = 1;
        }
        public function save(){
            if(!empty($_SESSION)){
                //Un error de base de datos aborta la transacción en vez de pasar en silencio
                mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
                if(empty($_POST['data']) || empty($_POST['movimiento'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $arrData = json_decode($_POST['data'],true);
                    $strUsuario = strClean($_SESSION['cedulausu']);
                    $strMovimiento = strClean($_POST['movimiento']);
                    $strFecha = $_POST['fecha'];
                    $strFechaRev = $_POST['fecha_rev'];

                    if($strMovimiento == "201"){
                        if(empty($arrData) || empty($arrData['cuenta']) || empty($arrData['acuerdo']) || empty($arrData['abono'])){
                            $arrResponse = array("status"=>false,"msg"=>"Los datos están vacíos");
                        }else{
                            $strEstado = "S";
                            $strMensajeError = null;
                            try {
                                $request = $this->insertAbono($strUsuario,$arrData,$strMovimiento,$strEstado,$strFecha);
                            } catch (\AMS\ApiException $e) {
                                $request = false;
                                $strMensajeError = "Error de AMS: " . $e->getMessage();
                            } catch (\Exception $e) {
                                $request = false;
                                $strMensajeError = $e->getMessage();
                            }
                            if(is_numeric($request) && $request > 0){
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados","consecutivo"=>$request);
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>$strMensajeError ?? "Ha ocurrido un error, inténtelo de nuevo.");
                            }
                        }
                    }else if($strMovimiento == "401"){
                        if(empty($arrData) || empty($arrData['descripcion']) || empty($arrData['id'])){
                            $arrResponse = array("status"=>false,"msg"=>"Los datos están vacíos");
                        }else{
                            $strEstado = "N";
                            $intIdAbono = intval($arrData['id']);
                            $strDescripcion = ucfirst(replaceChar(strClean($arrData['descripcion'])));
                            $strMensajeError = null;
                            try {
                                $request = $this->revertAbono($intIdAbono,$strUsuario,$strMovimiento,$strEstado,$strDescripcion,$strFechaRev);
                            } catch (\AMS\ApiException $e) {
                                $request = false;
                                $strMensajeError = "Error de AMS: " . $e->getMessage();
                            } catch (\Exception $e) {
                                $request = false;
                                $strMensajeError = $e->getMessage();
                            }
                            if(is_numeric($request) && $request > 0){
                                $arrResponse = array("status"=>true,"msg"=>"Documento reversado correctamente.","consecutivo"=>$request);
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>$strMensajeError ?? "Ha ocurrido un error, inténtelo de nuevo.");
                            }
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Error de datos, no existe el tipo de movimiento");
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
                    "abonos"=>$this->selectAbonos()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectConsecutivoAbonoAcuerdo($id){
            $sql = "SELECT COUNT(idacuerdo) as total FROM tesoabono WHERE idacuerdo=$id AND estado='S' AND tipomovimiento='201'";
            $request = ((($__q = mysqli_query($this->linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['total'] ?? null) : null)+1;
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
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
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
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            $total = count(is_array($request ?? null) ? $request : []);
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
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            $total = count(is_array($request ?? null) ? $request : []);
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
            $sql = "SELECT id_abono as idabono,idacuerdo,concepto,tercero as documento, valortotal as total
            FROM tesoabono WHERE tipomovimiento = '201' AND estado = 'S' ORDER BY id_abono DESC";
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            return $request;
        }
        public function selectTotalAbonos($id){
            $sql = "SELECT COALESCE(sum(valortotal),0) as total FROM tesoabono WHERE idacuerdo=$id AND tipomovimiento = '201' AND estado = 'S'";
            $request = ((($__q = mysqli_query($this->linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['total'] ?? null) : null);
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
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            $total = count(is_array($request ?? null) ? $request : []);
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
