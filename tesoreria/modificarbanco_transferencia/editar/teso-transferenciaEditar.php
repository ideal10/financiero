<?php
/**
 * RETIRED: the AJAX backend of the legacy teso-modificarBancoRecaudoEditar.php,
 * replaced by app/Http/Controllers/Tesoreria/Recaudos/CambioBancoRecaudoTransferenciaController.php
 * and Modules\Tesoreria\CambioBanco (see docs/es/cambio-banco-recaudos-transferencia.md).
 * Nothing calls it anymore, and it built its SQL from the request, so it
 * answers nothing; the code below is kept only as a record.
 */
http_response_code(410);
exit;
?>
<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) {
        /*ini_set('display_errors', '1');
          ini_set('display_startup_errors', '1');
          error_reporting(E_ALL);*/
        session_start();
    }
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="search"){
            $obj->search($_POST['search'],$_POST['option']);
        }else if($_POST['action']=="get"){
            $obj->getData($_POST['codigo']);
        }else if($_POST['action'] == "save"){
            $obj->save($_POST['data']);
        }
    }

    class Plantilla{
        private $linkbd;
        private $arrData;
        private $strVigencia;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
            $this->strVigencia = vigencia_usuarios($_SESSION['cedulausu']);
        }
        public function search(string $search,$option){
            if(!empty($_SESSION)){
                if($option=="modal_cuenta")$request = $this->selectCuentas($search);
                if($option=="codigo_cuenta")$request = $this->selectCuenta($search);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData($codigo){
            if(!empty($_SESSION)){
                $data = $this->selectDatos($codigo);
                if(!empty($data)){
                    $request['consecutivo'] = $this->selectMax();
                    $request['datos'] = $data;
                    $request['cuentas'] = $this->selectCuentas();
                    $arrResponse = ["status"=>true,"data"=>$request];
                }else{
                    $arrResponse = ["status"=>false,"data"=>$this->selectMax()];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save($data){
            if(!empty($_SESSION)){
                $arrData = json_decode($data,true);
                if(empty($arrData['viejo']['ncuentaban']) || empty($arrData['nuevo']['ncuentaban']) || empty($arrData['razon'])){
                    $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                }else{
                    $request = $this->updateData($arrData);
                    if(is_numeric($request) && $request > 0){
                        $arrResponse = ["status"=>true,"msg"=>"Datos guardados"];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Ha ocurrido un error, no se ha podido guardar."];
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function updateData(array $data){
            $id = $data['id'];
            $cuentaVieja = $data['viejo'];
            $cuentaNueva = $data['nuevo'];

            //Actualizo recibo caja
            $sql = "UPDATE tesorecaudotransferencia SET ncuentaban = '$cuentaNueva[ncuentaban]',banco = '$cuentaNueva[tercero]'
            WHERE id_recaudo = $id";
            $request = intval(mysqli_query($this->linkbd,$sql));


            //Actualizo comprobante detalle
            $sql = "UPDATE comprobante_det SET cuenta = '$cuentaNueva[cuenta]'
            WHERE tipo_comp = 14 AND numerotipo = $id AND (cuenta LIKE '1110%' OR cuenta LIKE '1105%')";
            $request = intval(mysqli_query($this->linkbd,$sql));


            //Guardo historial de cambios
            $sql = "INSERT INTO tesorecaudotransferencia_banco(id_recaudo,fecha,usuario,cuentabanco_ant,cuentabanco_nu,concepto)
            VALUES($id,NOW(),'$_SESSION[cedulausu]','$cuentaVieja[ncuentaban]','$cuentaNueva[ncuentaban]','$data[razon]')";
            $request = intval(mysqli_query($this->linkbd,$sql));
            return $request;
        }
        public function selectDatos($codigo){
            $sql = "SELECT *,DATE_FORMAT(fecha,'%d/%m/%Y') as fecha FROM tesorecaudotransferencia
            WHERE id_recaudo = '$codigo'";
            $request= ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
            if(!empty($request)){
                $request['estado'] = $request['estado'] =="S" ? "Activo" : "Inactivo";
                $id = $request['id_recaudo'];
                $request['tercero'] = [
                    "documento"=>$request['tercero'],
                    "nombre"=>$this->selectTercero($request['tercero'])
                ];
                $request['detalle'] = $this->selectDatosDetalle($id);
                $request['valor'] = '$'.number_format((float) ($request['valortotal'] ?? 0),0,",",".");
            }
            return $request;
        }
        public function selectCuentas($search=""){
            $sql = "SELECT TB2.razonsocial,TB1.tercero,TB1.cuenta,TB1.ncuentaban,TB1.tipo
            FROM tesobancosctas TB1
            INNER JOIN terceros TB2
            ON TB1.tercero = TB2.cedulanit
            INNER JOIN cuentasnicsp TB3
            ON TB1.cuenta=TB3.cuenta
            WHERE TB1.estado='S' AND (TB2.razonsocial like '$search%' OR TB1.cuenta like '$search%' OR TB1.ncuentaban like '$search%')";
            $request['data'] = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            $request['results'] = (($legacyQueryResult = mysqli_query(
                $this->linkbd,
                "SELECT count(*) as total
                FROM tesobancosctas TB1
                INNER JOIN terceros TB2
                ON TB1.tercero = TB2.cedulanit
                INNER JOIN cuentasnicsp TB3
                ON TB1.cuenta=TB3.cuenta
                WHERE TB1.estado='S' AND (TB2.razonsocial like '$search%' OR TB1.cuenta like '$search%' OR TB1.ncuentaban like '$search%')")) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['total'];
            return $request;
        }
        public function selectCuenta($search){
            $sql = "SELECT TB2.razonsocial,TB1.cuenta,TB1.ncuentaban,TB1.tipo
            FROM tesobancosctas TB1
            INNER JOIN terceros TB2
            ON TB1.tercero = TB2.cedulanit
            INNER JOIN cuentasnicsp TB3
            ON TB1.cuenta=TB3.cuenta
            WHERE TB1.estado='S' AND TB1.ncuentaban = '$search'";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
            return $request;
        }
        public function selectDatosDetalle(int $id){
            $sql = "SELECT DISTINCT
                td.ingreso as codigo,
                td.valor,
                tp.nombre
                FROM tesorecaudotransferencia_det td
                INNER JOIN tesoingresos tp
                ON td.ingreso = tp.codigo
                WHERE td.id_recaudo = '$id'";
                $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];

            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total; $i++) {
                    $request[$i]['valor'] = "$".number_format((float) ($request[$i]['valor'] ?? 0),0,",",".");
                }
            }
            return $request;
        }
        public function selectMax(){
            $sql = "SELECT MAX(id_recaudo) as id FROM tesorecaudotransferencia";
            $request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['id'];
            return $request;
        }
        public function selectTercero($documento){
            $sql="SELECT CASE WHEN razonsocial IS NULL OR razonsocial = ''
            THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
            ELSE razonsocial END AS nombre FROM terceros WHERE cedulanit = '$documento'";
            $request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['nombre'];
            return $request;
        }
    }
?>
