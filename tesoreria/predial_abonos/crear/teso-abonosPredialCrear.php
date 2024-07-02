<?php
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);

    date_default_timezone_set("America/Bogota");
    session_start();
    require_once '../../../Librerias/vendor/autoload.php';
    require_once '../../../comun.inc';
    require_once '../../../funciones.inc';
    require_once '../../../funcionesSP.inc.php';
    require_once 'ContabilidadTrait.php';
    require_once 'LiquidacionTrait.php';
    require_once 'ReciboTrait.php';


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
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
            $this->chrEstado = 1;
            $this->intDiferencia = 0;
            $this->intTotal = 0;
            $this->intTipoComp = 34;
            $this->chrCentroCosto = "01";
        }
        public function save(){
            if(!empty($_SESSION)){
                if(empty($_POST['data'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $arrData = json_decode($_POST['data'],true);
                    if(empty($arrData) || empty($arrData['cuenta']) || empty($arrData['acuerdo']) || empty($arrData['abono'])){
                        $arrResponse = array("status"=>false,"msg"=>"Los datos están vacíos");
                    }
                    $strUsuario = strClean($_SESSION['cedulausu']);
                    $strMovimiento = strClean($arrData['movimiento']);
                    $strEstado = $strMovimiento == "201" ? "S" : "N";
                    //dep($arrData);exit;
                    $request = $this->insertAbono($strUsuario,$arrData,$strMovimiento,$strEstado);
                    if(is_numeric($request) && $request > 0){
                        $arrResponse = array("status"=>true,"msg"=>"Datos guardados","consecutivo"=>$this->selectConsecutivo());
                    }else if($request == "existe" ){
                        $arrResponse = array("status"=>false,"msg"=>"Este predio ya tiene un acuerdo de pago. Anular el anterior si debe generar uno nuevo.");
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
                $arrResponse = array(
                    "acuerdos" =>$this->selectAcuerdos(),
                    "cuentas"=>$this->selectCuentas(),
                    "abonos"=>$this->selectAbonos()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function insertAbono(string $strUsuario,array $arrData,string $strMovimiento,string $strEstado){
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
            $intConsecutivo = $this->selectConsecutivo()+1;
            $arrAcuerdoDetalle = array_values(array_filter($arrAcuerdo['detalle'],function($e){return $e['estado'] == "P" && $e['is_pago'] !=1;}));
            $arrAcuerdo['detalle'] = $arrAcuerdoDetalle;
            //GUARDA EN ABONO
            $sql = "INSERT INTO tesoabono(id_abono,idacuerdo,fecha,tercero,valortotal,concepto,estado,tipomovimiento,recaudado,cuentabanco,usuario)
            VALUES(
                $intConsecutivo,
                {$arrAcuerdo['id']},
                NOW(),
                '{$arrAcuerdo['documento']}',
                $intAbono,
                '{$arrAcuerdo['concepto']}',
                '$strEstado',
                '$strMovimiento',
                '$strRecaudado',
                '$strCuenta',
                '$strUsuario'
            )";
            $request = intVal(mysqli_query($this->linkbd,$sql));
            $arrData = array(
                "id"=>$intConsecutivo,
                "concepto"=>$arrAcuerdo['concepto'],
                "abono"=>$intAbono,
                "tipo_comp"=>$this->intTipoComp,
                "diferencia"=>$this->intDiferencia,
                "estado"=>$this->chrEstado,
                "vigencia"=>$arrAcuerdo['vigencia'],
                "cuenta"=>$arrCuenta['cuenta'],
                "tercero"=>$arrAcuerdo['documento'],
                "str_tipo_comp"=>$this->intTipoComp." ".$intConsecutivo,
                "centro_costo"=>$this->chrCentroCosto
            );
            if(count($arrAcuerdoDetalle)>0){
                $totalValorCaja = 0;
                foreach ($arrAcuerdoDetalle as $k) {
                    $totalValorCaja+=$k['total_liquidacion'];
                }
                $this->insertAbonoDet($intConsecutivo,$strCodCatastral,$arrAcuerdoDetalle,$arrAcuerdo['id']);
                //GUARDA LIQUIDACIÓN
                $arrLiquidacion = $this->insertLiquidacion($this->linkbd,$arrAcuerdo);
                //GUARDA RECIBO DE CAJA
                $idRecibo =$this->insertReciboCaja(
                    $this->linkbd,$this->selectConsecutivo(),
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
            $this->insertContabilidadAbono($this->linkbd,$arrData);
            return $request;
        }
        public function insertAbonoDet(int $intConsecutivo,string $strCodCatastral,array $arrData,int $intAcuerdo){
            foreach ($arrData as $det) {
                $sql="INSERT INTO tesoabono_det(id_abono,vigencia,codcatastral,valor,estado,tipomovimiento)
                VALUES($intConsecutivo,'$det[vigencia]','$strCodCatastral',$det[total_liquidacion],'S','201')";
                mysqli_query($this->linkbd,$sql);

                //Actualizo vigencias a pagas en detalle del acuerdo
                $sql_acuerdo_det="UPDATE tesoacuerdopredial_det SET estado = 'P' WHERE vigencia='$det[vigencia]' AND idacuerdo =$intAcuerdo";
                mysqli_query($this->linkbd,$sql_acuerdo_det);
            }
        }
        public function selectConsecutivo(){
            $sql = "SELECT MAX(id_abono ) as id FROM tesoabono";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['id'];
            return $request;
        }
        public function selectConsecutivoAbonoAcuerdo($id){
            $sql = "SELECT COUNT(idacuerdo) as total FROM tesoabono WHERE idacuerdo=$id";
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
            $sql = "SELECT
            idacuerdo as id,
            codcatastral as codigo,
            tercero as documento,
            vigencia,
            recibo as estado_cuenta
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

            }
            return $request;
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
                            $request[$i]['saldo'] = $totalValorCuotas-$abono;
                            $flag = true;
                        }
                    }
                }

            }
            return $request;
        }
        public function selectAbonos(){
            $sql = "SELECT id_abono as idabono,idacuerdo,concepto,tercero as documento FROM tesoabono WHERE tipomovimiento = '201' ORDER BY id_abono DESC";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectTotalAbonos($id){
            $sql = "SELECT COALESCE(sum(valortotal),0) as total FROM tesoabono WHERE idacuerdo=$id AND tipomovimiento = '201'";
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
