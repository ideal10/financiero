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
    require_once 'ContabilidadTrait.php';
    require_once 'LiquidacionTrait.php';
    require_once 'ReciboTrait.php';

    use AMS\ApiException;
    use Modules\Tesoreria\ImpuestoPredial\Acuerdos\FacturaVigenciasSaldadas;

    class Plantilla{
        use ContabilidadTrait,LiquidacionTrait,ReciboTrait;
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
        /** @var FacturaVigenciasSaldadas|null */
        private $settledYearsInvoice;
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
                if(empty($_POST['data']) || empty($_POST['movimiento'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $arrData = json_decode($_POST['data'],true);
                    $strUsuario = strClean($_SESSION['cedulausu']);
                    $strMovimiento = strClean($_POST['movimiento']);
                    $strFecha = $_POST['fecha'];
                    $strFechaRev = $_POST['fecha_rev'];
                    $this->strVoucherUser = (string) $_SESSION['cedulausu'];

                    if($strMovimiento == "201"){
                        if(empty($arrData) || empty($arrData['cuenta']) || empty($arrData['acuerdo']) || empty($arrData['abono'])){
                            $arrResponse = array("status"=>false,"msg"=>"Los datos están vacíos");
                        }else{
                            $strEstado = "S";
                            try {
                                $request = $this->insertAbono($strUsuario,$arrData,$strMovimiento,$strEstado,$strFecha);
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados","consecutivo"=>$request);
                            } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                                $arrResponse = array("status"=>false,"msg"=>"No se guardó el abono: ".$e->getMessage());
                            } catch (\Throwable $e) {
                                $arrResponse = array("status"=>false,"msg"=>$this->errorMessage($e));
                            }
                        }
                    }else if($strMovimiento == "401"){
                        if(empty($arrData) || empty($arrData['descripcion']) || empty($arrData['id'])){
                            $arrResponse = array("status"=>false,"msg"=>"Los datos están vacíos");
                        }else{
                            $strEstado = "N";
                            $intIdAbono = intval($arrData['id']);
                            $strDescripcion = ucfirst(replaceChar(strClean($arrData['descripcion'])));
                            try {
                                $request = $this->revertAbono($intIdAbono,$strUsuario,$strMovimiento,$strEstado,$strDescripcion,$strFechaRev);
                                $arrResponse = array("status"=>true,"msg"=>"Documento reversado correctamente.","consecutivo"=>$request);
                            } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                                $arrResponse = array("status"=>false,"msg"=>"No se reversó el abono: ".$e->getMessage());
                            } catch (\Throwable $e) {
                                $arrResponse = array("status"=>false,"msg"=>$this->errorMessage($e));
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
        public function revertAbono(int $intIdAbono,string $strUsuario,string $strMovimiento,string $strEstado,string $strDescripcion,string $strFechaRev){
            $arrAbono = $this->selectAbono($intIdAbono);
            if(empty($arrAbono['id_abono'])){
                throw new \Exception("El abono $intIdAbono no existe o ya fue reversado.");
            }
            $arrCuentasPuente = $this->selectCuentaPuente();
            $strCuentaPuente = $arrCuentasPuente['cuentapuente'];
            $arrAbonoDet = $arrAbono['detalle'];

            // The AMS invoice of the years it settled is checked before anything changes here.
            $arrDocumento = null;
            if(!empty($arrAbonoDet)){
                $arrDocumento = $this->settledYearsInvoice()->assertCanAnnul(
                    (int) $arrAbono['cierre'],
                    (string) $arrAbono['codcatastral'],
                    array_column($arrAbonoDet,'vigencia')
                );
            }

            $this->linkbd->begin_transaction();
            try {
                $intConsecutivo = $this->selectConsecutivo()+1;
                $this->query("UPDATE tesoabono SET estado = '$strEstado' WHERE tipomovimiento = '201' AND id_abono = $intIdAbono");

                //REVIERTE EL ABONO
                $sql = "INSERT INTO tesoabono(id_abono,idacuerdo,fecha,tercero,valortotal,concepto,estado,tipomovimiento,usuario,cierre,recaudado,cuentabanco,recibo)
                VALUES(
                    $intConsecutivo,
                    {$arrAbono['idacuerdo']},
                    '$strFechaRev',
                    '{$arrAbono['tercero']}',
                    {$arrAbono['valortotal']},
                    '$strDescripcion',
                    'S',
                    '$strMovimiento',
                    '$strUsuario',
                    '{$arrAbono['cierre']}',
                    '{$arrAbono['recaudado']}',
                    '{$arrAbono['cuentabanco']}',
                    '{$arrAbono['recibo']}'
                )";
                $this->query($sql);
                $arrData = array(
                    "id"=>$intIdAbono,
                    "numerotipo"=>$intConsecutivo,
                    "concepto"=>$strDescripcion,
                    "abono"=>$arrAbono['valortotal'],
                    "tipo_comp"=>$this->intTipoRevertComp,
                    "tipo_comp_abono"=>$this->intTipoComp,
                    "diferencia"=>$this->intDiferencia,
                    "estado"=>$this->intEstadoCont,
                    "vigencia"=>$arrAbono['vigencia'],
                    "cuenta"=>$arrAbono['cuentabanco'],
                    "tercero"=>$arrAbono['tercero'],
                    "str_tipo_comp"=>$this->intTipoRevertComp." ".$intConsecutivo,
                    "centro_costo"=>$this->chrCentroCosto,
                    "cuenta_puente"=>$strCuentaPuente
                );
                if(!empty($arrAbonoDet)){
                    // Read before the years are marked owed again below.
                    $arrVigencias = $this->selectVigenciasAbono((int) $arrAbono['idacuerdo'],$arrAbonoDet);
                    $this->query("UPDATE tesoabono_det SET estado = '$strEstado' WHERE tipomovimiento = '201' AND estado='S' AND id_abono = $intIdAbono");
                    foreach ($arrAbonoDet as $det) {
                        $this->query("INSERT INTO tesoabono_det(id_abono,vigencia,codcatastral,valor,estado,tipomovimiento)
                        VALUES($intConsecutivo,'$det[vigencia]','$det[codcatastral]','$det[valor]','S','401')");
                        //Revertir vigencias pagas en acuerdo predial
                        $this->query("UPDATE tesoacuerdopredial_det SET estado='S' WHERE idacuerdo='$arrAbono[idacuerdo]' AND vigencia='$det[vigencia]'");
                    }
                    $arrRevRecibo = $this->revertReciboCaja($this->linkbd,$arrAbono['recibo'],$arrAbono);
                    //GUARDA RECIBO EN CONTABILIDAD
                    $this->insertContabilidadCaja(
                        $this->linkbd,
                        $arrAbono['recibo'],
                        "Reversión de ".$arrRevRecibo['descripcion'],
                        $arrRevRecibo['valor'],
                        $arrAbono['cierre'],
                        $arrAbono['codcatastral'],
                        $arrCuentasPuente,
                        $strCuentaPuente,
                        $arrAbono['tercero'],
                        $arrVigencias,
                        false
                    );
                }
                //REVIERTE ABONO EN CONTABILIDAD
                $this->insertContabilidadAbono($this->linkbd,$arrData,$strFechaRev,"401");

                // AMS goes last: if it refuses, nothing changed here.
                if($arrDocumento !== null){
                    $this->settledYearsInvoice()->annul($arrDocumento);
                }
                $this->linkbd->commit();
            } catch (\Throwable $e) {
                $this->linkbd->rollback();
                throw $e;
            }
            insertAuditoria("teso_auditoria","teso_funciones_id",3,"Reversar",$intConsecutivo);
            return $intConsecutivo;
        }
        public function insertAbono(string $strUsuario,array $arrData,string $strMovimiento,string $strEstado,string $strFecha){
            $arrCuentasPuente = $this->selectCuentaPuente();
            $arrCuenta = $arrData['cuenta'];
            $arrAcuerdo = $arrData['acuerdo'];
            //dep($arrAcuerdo);exit;
            $arrAcuerdo['concepto'] = ucfirst($arrAcuerdo['concepto']);
            $intAbono = $arrData['abono'];
            $strRecaudado = $arrData['recaudado'];
            $strCodCatastral = $arrAcuerdo['codigo'];
            $strCuenta = $strRecaudado == "banco" ? $arrCuenta['cuenta'] : $arrCuentasPuente['cuentacaja'];
            $strCuentaPuente = $arrCuentasPuente['cuentapuente'];
            $arrAcuerdoDetalle = array_values(array_filter($arrAcuerdo['detalle'],function($e){return $e['estado'] == "P" && $e['is_pago'] !=1;}));
            $arrAcuerdo['detalle'] = $arrAcuerdoDetalle;

            // The years it settles become a paid AMS invoice; it is authorized before anything is written here.
            $intLiquidacion = 0;
            if(count($arrAcuerdoDetalle)>0){
                $intLiquidacion = $this->settledYearsInvoice()->create(
                    $this->selectEstadoCuentaAcuerdo((int) $arrAcuerdo['id']),
                    array_column($arrAcuerdoDetalle,'vigencia')
                );
            }
            $isPagadoAms = false;

            \Modules\Tesoreria\ReciboCaja\OrigenRecibo::ensureColumns($this->linkbd);
            $this->linkbd->begin_transaction();
            try {
                $intConsecutivo = $this->selectConsecutivo()+1;
                //GUARDA EN ABONO
                $sql = "INSERT INTO tesoabono(id_abono,idacuerdo,fecha,tercero,valortotal,concepto,estado,tipomovimiento,recaudado,cuentabanco,usuario,cierre)
                VALUES(
                    $intConsecutivo,
                    {$arrAcuerdo['id']},
                    '$strFecha',
                    '{$arrAcuerdo['documento']}',
                    $intAbono,
                    '{$arrAcuerdo['concepto']}',
                    '$strEstado',
                    '$strMovimiento',
                    '$strRecaudado',
                    '$strCuenta',
                    '$strUsuario',
                    $intLiquidacion
                )";
                $this->query($sql);
                $arrData = array(
                    "id"=>$intConsecutivo,
                    "concepto"=>$arrAcuerdo['concepto'],
                    "abono"=>$intAbono,
                    "tipo_comp"=>$this->intTipoComp,
                    "diferencia"=>$this->intDiferencia,
                    "estado"=>$this->intEstadoCont,
                    "vigencia"=>$arrAcuerdo['vigencia'],
                    "cuenta"=>$arrCuenta['cuenta'],
                    "tercero"=>$arrAcuerdo['documento'],
                    "str_tipo_comp"=>$this->intTipoComp." ".$intConsecutivo,
                    "centro_costo"=>$this->chrCentroCosto,
                    "cuenta_puente"=>$strCuentaPuente
                );
                if(count($arrAcuerdoDetalle)>0){
                    $totalValorCaja = 0;
                    foreach ($arrAcuerdoDetalle as $k) {
                        $totalValorCaja+=$k['total_liquidacion'];
                    }
                    $this->insertAbonoDet($intConsecutivo,$strCodCatastral,$arrAcuerdoDetalle,$arrAcuerdo['id']);
                    $arrLiquidacion = array(
                        "liquidacion"=>$intLiquidacion,
                        "concepto"=>$this->conceptoLiquidacion($arrAcuerdoDetalle)
                    );
                    //GUARDA RECIBO DE CAJA
                    $idRecibo =$this->insertReciboCaja(
                        $this->linkbd,$intConsecutivo,
                        $arrLiquidacion['liquidacion'],
                        $arrLiquidacion['concepto'],
                        $strCuenta,
                        $totalValorCaja,
                        $strRecaudado,
                        $arrAcuerdo
                    );
                    //GUARDA RECIBO EN CONTABILIDAD
                    $this->insertContabilidadCaja(
                        $this->linkbd,
                        $idRecibo,
                        $arrLiquidacion['concepto'],
                        $totalValorCaja,
                        $arrLiquidacion['liquidacion'],
                        $arrAcuerdo['codigo'],
                        $arrCuentasPuente,
                        $strCuentaPuente,
                        $arrAcuerdo['documento'],
                        $arrAcuerdo['detalle']
                    );
                }
                //GUARDA ABONO EN CONTABILIDAD
                $this->insertContabilidadAbono($this->linkbd,$arrData,$strFecha);

                // AMS records the payment last: if it refuses, nothing is saved here.
                if($intLiquidacion > 0){
                    $this->settledYearsInvoice()->recordPayment($intLiquidacion,(float) $totalValorCaja,(int) $idRecibo);
                    $isPagadoAms = true;
                }
                $this->linkbd->commit();
            } catch (\Throwable $e) {
                $this->linkbd->rollback();
                if($intLiquidacion > 0){
                    try {
                        $this->settledYearsInvoice()->discard($intLiquidacion,$isPagadoAms);
                    } catch (\Throwable $discardError) {
                        throw new \Exception(
                            "El abono no se guardó ({$this->errorMessage($e)}) y no se pudo anular la liquidación $intLiquidacion en AMS "
                            ."({$this->errorMessage($discardError)}). Anúlela en AMS.",
                            0,
                            $e
                        );
                    }
                }
                throw $e;
            }
            insertAuditoria("teso_auditoria","teso_funciones_id",3,"Crear",$intConsecutivo);
            return $intConsecutivo;
        }
        public function insertAbonoDet(int $intConsecutivo,string $strCodCatastral,array $arrData,int $intAcuerdo){
            foreach ($arrData as $det) {
                $this->query("INSERT INTO tesoabono_det(id_abono,vigencia,codcatastral,valor,estado,tipomovimiento)
                VALUES($intConsecutivo,'$det[vigencia]','$strCodCatastral',$det[total_liquidacion],'S','201')");

                //Actualizo vigencias a pagas en detalle del acuerdo
                $this->query("UPDATE tesoacuerdopredial_det SET estado = 'P' WHERE vigencia='$det[vigencia]' AND idacuerdo =$intAcuerdo");
            }
        }
        /**
         * The consecutive of the AMS account statement the agreement was made
         * from (`tesoacuerdopredial.recibo`), read here rather than taken from
         * the request.
         */
        public function selectEstadoCuentaAcuerdo(int $intIdAcuerdo): string
        {
            $request = $this->query("SELECT recibo FROM tesoacuerdopredial WHERE idacuerdo = $intIdAcuerdo")->fetch_assoc();
            if(empty($request)){
                throw new \Exception("El acuerdo $intIdAcuerdo no existe.");
            }
            return (string) $request['recibo'];
        }
        /**
         * Runs a statement and fails loudly, so a failed write rolls the
         * payment back instead of leaving half of it saved.
         *
         * @return mysqli_result|bool
         */
        private function query(string $sql){
            $result = mysqli_query($this->linkbd,$sql);
            if($result === false){
                throw new \Exception("Error de base de datos: ".mysqli_error($this->linkbd));
            }
            return $result;
        }
        private function settledYearsInvoice(): FacturaVigenciasSaldadas
        {
            if($this->settledYearsInvoice === null){
                $this->settledYearsInvoice = new FacturaVigenciasSaldadas();
            }
            return $this->settledYearsInvoice;
        }
        private function errorMessage(\Throwable $e): string
        {
            if($e instanceof ApiException){
                $body = $e->responseBody ?? [];
                $detail = $body['message'] ?? '';
                return "AMS respondió con error ".$e->statusCode.($detail !== '' ? ": $detail" : ". Revise la conexión con AMS.");
            }
            return $e->getMessage();
        }
        public function selectConsecutivo(){
            // An AMS payment may have taken the number of the next voucher.
            return (new \Modules\Tesoreria\ImpuestoPredial\Acuerdos\NumeracionAbonos($this->linkbd))->last();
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
        public function selectAbono($id){
            $sql = "SELECT a.id_abono,a.idacuerdo,a.tercero,a.valortotal,a.cierre,a.recaudado,a.cuentabanco,a.recibo,ac.vigencia,ac.codcatastral
            FROM tesoabono a
            INNER JOIN tesoacuerdopredial ac ON a.idacuerdo = ac.idacuerdo
            WHERE a.tipomovimiento = '201' AND a.estado = 'S' AND a.id_abono = $id";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();
            $sql_det = "SELECT * FROM tesoabono_det WHERE tipomovimiento = '201' AND estado = 'S' AND id_abono = $id";
            $request['detalle'] = mysqli_fetch_all(mysqli_query($this->linkbd,$sql_det),MYSQLI_ASSOC);
            return $request;
        }
        public function selectAbonos(){
            $sql = "SELECT id_abono as idabono,idacuerdo,concepto,tercero as documento, valortotal as total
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
        public function selectCuentaPuente(){
            $sql = "SELECT cuentapuente,cuentacaja,cobro_ambiental FROM tesoparametros";
            $request =mysqli_query($this->linkbd,$sql)->fetch_assoc();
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
