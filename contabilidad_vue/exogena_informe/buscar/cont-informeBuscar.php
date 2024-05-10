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
            $arrConceptos = mysqli_fetch_all(mysqli_query($this->linkbd,"SELECT * FROM contexogenaparametros_det WHERE formato = '$formato'"),MYSQLI_ASSOC);
            $arrMovimientosCuenta = [];
            $totalConceptos = count($arrConceptos);
            $totalColumnas = count($arrColumnas);
            for ($i=0; $i < $totalConceptos ; $i++) {
                $sql = "SELECT distinct
                comprobante_det.cuenta,
                comprobante_det.tercero,
                sum(comprobante_det.valdebito) as debito,
                sum(comprobante_det.valcredito) as credito
                from comprobante_cab,comprobante_det
                where comprobante_det.cuenta = '{$arrConceptos[$i]['cuenta']}'
                and comprobante_cab.fecha between '{$fecha}-01-01' and '{$fecha}-12-31' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp
                and comprobante_det.numerotipo=comprobante_cab.numerotipo and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7'
                and comprobante_cab.tipo_comp <> '102' and comprobante_cab.tipo_comp <> '100' and comprobante_cab.tipo_comp <> '101'
                and comprobante_cab.tipo_comp <> '103' and comprobante_cab.tipo_comp <> '104' and comprobante_det.tipo_comp <> 19
                group by comprobante_det.cuenta, comprobante_det.tercero order by comprobante_det.cuenta, comprobante_cab.fecha,
                comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det;";
                $movimientos = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
                $totalMov = count($movimientos);
                for ($j=0; $j < $totalMov; $j++) {
                    $valor = 0;
                    $movimientos[$j]['tercero'] = $this->selectTercero($movimientos[$j]['tercero']);
                    $movimientos[$j]['concepto'] = $arrConceptos[$i]['concepto'];
                    if($arrConceptos[$i]['tipo'] == 1){
                        $valor = $movimientos[$j]['debito'];
                    }else if($arrConceptos[$i]['tipo'] == 2){
                        $valor = $movimientos[$j]['credito'];
                    }else if($arrConceptos[$i]['tipo'] == 4){
                        $valor = $movimientos[$j]['debito']-$movimientos[$j]['credito'];
                    }
                    for ($k=0; $k <  $totalColumnas; $k++) {
                        if($arrConceptos[$i]['columna_id'] == $arrColumnas[$k]['id']){
                            $arrColumnas[$k]['valor_cuenta'] += $valor;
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
            $columnas = mysqli_fetch_all(mysqli_query($this->linkbd,"SELECT * FROM contexogenacolumnas WHERE formato = '$formato'"),MYSQLI_ASSOC);
            $colxValor = mysqli_fetch_all(
                mysqli_query($this->linkbd,"SELECT valor,columna FROM contexogenaparametros_cab WHERE formato = '$formato'"),MYSQLI_ASSOC
            );
            $totalCol = count($columnas);
            $totalValor = count($colxValor);
            for ($i=0; $i < $totalCol ; $i++) {
                if($columnas[$i]['tipo'] == 2){
                    for ($j=0; $j < $totalValor; $j++) {
                        if($columnas[$i]['id'] == $colxValor[$j]['columna']){
                            $columnas[$i]['valor'] = $colxValor[$j]['valor'];
                            break;
                        }
                    }
                }
            }
            return $columnas;
        }

        public function selectData(){
            $sql = "SELECT f.formato,f.nombre
            FROM contexogenaparametros_cab cab
            INNER JOIN contexogenaformatos f
            ON f.formato = cab.formato
            GROUP BY cab.formato ORDER BY cab.id";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
    }
?>
