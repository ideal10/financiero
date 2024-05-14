<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    session_start();
    //dep($_POST);exit;
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action'] == "exogena"){
            $obj->getExogena();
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
                $request = $this->selectData();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getExogena(){
            if(!empty($_SESSION)){
                if($_POST){
                    if(empty($_POST['formato']) || empty($_POST['fecha'])){
                        $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                    }else{
                        $formato = $_POST['formato'];
                        $fecha = $_POST['fecha'];
                        $columnas = $this->selectColumnas($formato);
                        $filas = $this->selectFilas($formato,$fecha,$columnas);
                        $arrResponse = array("status"=>true,"columnas"=>$columnas,"filas"=>$filas);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function selectFilas($formato,$fecha,$columnas){
            $arrColumnas = array_values(array_filter($columnas,function($e){return $e['tipo'] == 2;}));
            $arrCuentas = mysqli_fetch_all(mysqli_query($this->linkbd,"SELECT * FROM contexogenaparametros_det WHERE formato = '$formato'"),MYSQLI_ASSOC);
            $arrMovimientosCuenta = [];
            $totalConceptos = count($arrCuentas);
            $totalColumnas = count($arrColumnas);
            //Itero cuentas configuradas
            for ($i=0; $i < $totalConceptos ; $i++) {
                //Movimientos de cuentas
                $sql = "SELECT distinct
                comprobante_det.cuenta,
                comprobante_det.tercero,
                sum(comprobante_det.valdebito) as debito,
                sum(comprobante_det.valcredito) as credito
                from comprobante_cab,comprobante_det
                where comprobante_det.cuenta = '{$arrCuentas[$i]['cuenta']}'
                and comprobante_cab.fecha between '{$fecha}-01-01' and '{$fecha}-12-31' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp
                and comprobante_det.numerotipo=comprobante_cab.numerotipo and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7'
                and comprobante_cab.tipo_comp <> '102' and comprobante_cab.tipo_comp <> '100' and comprobante_cab.tipo_comp <> '101'
                and comprobante_cab.tipo_comp <> '103' and comprobante_cab.tipo_comp <> '104' and comprobante_det.tipo_comp <> 19
                group by comprobante_det.cuenta, comprobante_det.tercero order by comprobante_det.cuenta, comprobante_cab.fecha,
                comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det;";
                $movimientos = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
                $totalMov = count($movimientos);
                //Itero movimientos de las cuentas configuradas
                for ($j=0; $j < $totalMov; $j++) {
                    $tercero = $this->selectTercero($movimientos[$j]['tercero']);
                    $valor = 0;
                    //Saldo anterior
                    $sqlPeriodoAnterior = "SELECT
                    comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof
                    from comprobante_cab,comprobante_det
                    where comprobante_det.cuenta =	'{$arrCuentas[$i]['cuenta']}' and  comprobante_cab.fecha
                    between '{$fecha}-01-01' and '{$fecha}-12-31'
                    and comprobante_det.tipo_comp=comprobante_cab.tipo_comp
                    and comprobante_det.numerotipo=comprobante_cab.numerotipo
                    and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7'
                    group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";

                    $periodoAnterior = mysqli_query($this->linkbd,$sqlPeriodoAnterior)->fetch_assoc();
                    $saldoAnterior = $periodoAnterior['saldof'];

                    //Busco saldo comprobante inicial
                    $sqlComprobanteInicial = "SELECT distinct comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof
                    from comprobante_cab,comprobante_det
                    where comprobante_det.tercero='{$tercero['cedulanit']}' and comprobante_det.cuenta = '{$saldoAnterior['cuenta']}'
                    and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo
                    and comprobante_cab.estado='1' and comprobante_cab.tipo_comp='7'
                    AND YEAR(comprobante_cab.fecha) = '$fecha' AND comprobante_cab.tipo_comp <> '7'
                    group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";

                    $saldoComprobanteInicial = mysqli_query($this->linkbd,$sqlComprobanteInicial)->fetch_assoc()['saldof'];
                    $saldoAnterior = round($saldoAnterior+$saldoComprobanteInicial,2);

                    $movimientos[$j]['tercero'] = $tercero;
                    $movimientos[$j]['concepto'] = $arrCuentas[$i]['concepto'];
                    //Filtro el valor por tipo de cuenta, si es debito,crédito,saldo, debito/credito
                    if($arrCuentas[$i]['tipo'] == 1){
                        $valor = $movimientos[$j]['debito'];
                    }else if($arrCuentas[$i]['tipo'] == 2){
                        $valor = $movimientos[$j]['credito'];
                    }else if($arrCuentas[$i]['tipo'] == 3){
                        $valor = $saldoAnterior+$movimientos[$j]['debito']-$movimientos[$j]['credito'];
                    }else if($arrCuentas[$i]['tipo'] == 4){
                        $valor = $movimientos[$j]['debito']-$movimientos[$j]['credito'];
                    }

                    //Itero las columnas para asignar el valor a la columna calculada correspondiente
                    for ($k=0; $k <  $totalColumnas; $k++) {
                        if($arrCuentas[$i]['columna_id'] == $arrColumnas[$k]['columna'] && $valor >= $arrColumnas[$k]['valor']){
                            $arrColumnas[$k]['valor_cuenta'] = $valor;
                            break;
                        }
                    }
                    $movimientos[$j]['columnas'] = $arrColumnas;
                    array_push($arrMovimientosCuenta,$movimientos[$j]);
                }
            }
            return $arrMovimientosCuenta;
        }
        public function selectTercero($tercero){
            $sql="SELECT * FROM terceros WHERE cedulanit = '$tercero'";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();
            return $request;
        }
        public function selectColumnas($formato){
            $sql ="SELECT cab.valor,cab.columna,cab.visible,cab.tipo,col.nombre
            FROM contexogenaparametros_cab cab
            INNER JOIN contexogenacolumnas col
            ON cab.columna = col.id
            WHERE formato = '$formato'";
            $columnas = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $totalCol = count($columnas);
            for ($i=0; $i < $totalCol ; $i++) {
                $columnas[$i]['check'] = boolval($columnas[$i]['visible']);
            }
            return $columnas;
        }

        public function selectData(){
            $sql = "SELECT f.formato,f.nombre
            FROM contexogenaparametros_cab cab
            INNER JOIN contexogenaformatos f
            ON f.formato = cab.formato
            GROUP BY cab.formato ORDER BY cab.formato";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
    }
?>
