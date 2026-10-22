<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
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
                $data = $this->selectRecibo($codigo);
                if(!empty($data)){
                    $request['consecutivo'] = $this->selectMax();
                    $request['recibo'] = $data;
                    $request['cuentas'] = $this->selectCuentas();
                    $arrResponse = array("status"=>true,"data"=>$request);
                }else{
                    $arrResponse = array("status"=>false,"data"=>$this->selectMax());
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save($data){
            if(!empty($_SESSION)){
                $arrData = json_decode($data,true);
                //dep($_SESSION);exit;
                if(empty($arrData['viejo']['ncuentaban']) || empty($arrData['nuevo']['ncuentaban']) || empty($arrData['razon'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $request = $this->updateData($arrData);
                    if(is_numeric($request) && $request > 0){
                        $arrResponse = array("status"=>true,"msg"=>"Datos guardados");
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Ha ocurrido un error, no se ha podido guardar.");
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
            $sql = "UPDATE tesoreciboscaja SET cuentabanco = '$cuentaNueva[cuenta]' WHERE id_recibos = $id";
            $request = intval(mysqli_query($this->linkbd,$sql));

            //Actualizo comprobante detalle
            $sql = "UPDATE comprobante_det SET cuenta = '$cuentaNueva[cuenta]'
            WHERE tipo_comp = 5 AND numerotipo = $id AND (cuenta LIKE '1110%' OR cuenta LIKE '1105%')";
            $request = intval(mysqli_query($this->linkbd,$sql));

            //Guardo historial de cambios
            $sql = "INSERT INTO tesoreciboscaja_banco(id_recibos,fecha_mod,usuario,cuentabanco_ant,cuentabanco_nu,concepto)
            VALUES($id,NOW(),'$_SESSION[cedulausu]','$cuentaVieja[ncuentaban]','$cuentaNueva[ncuentaban]','$data[razon]')";
            $request = intval(mysqli_query($this->linkbd,$sql));
            return $request;
        }
        public function selectRecibo($codigo){
            $sql = "SELECT *,DATE_FORMAT(fecha,'%d/%m/%Y') as fecha FROM tesoreciboscaja
            WHERE id_recibos = '$codigo'";
            $request= (($__q = mysqli_query($this->linkbd, $sql)) ? $__q->fetch_assoc() : null);
            if(!empty($request)){
                $tipos=array('Predial','Industria y Comercio','Otros Recaudos');
                $request['estado'] = $request['estado'] =="S" ? "Activo" : "Inactivo";
                $idRecaudo = $request['id_recaudo'];

                //Busco terceros según el tipo de recibo
                if($request['tipo']==1){ $sqlrt="select tercero from tesoliquidapredial where tesoliquidapredial.idpredial=$idRecaudo";}
                if($request['tipo']==2){$sqlrt="select tercero from tesoindustria where $idRecaudo=tesoindustria.id_industria";}
                if($request['tipo']==3){$sqlrt="select tercero from tesorecaudos where tesorecaudos.id_recaudo=$idRecaudo";}
                $tercero = ((($__q = mysqli_query($this->linkbd, $sqlrt)) && ($__r = $__q->fetch_assoc())) ? ($__r['tercero'] ?? null) : null);
                $request['tercero'] = array(
                    "documento"=>$tercero,
                    "nombre"=>$this->selectTercero($tercero)
                );
                $request['tipo_texto'] = $tipos[$request['tipo']-1];
                $request['valor'] = '$'.number_format($request['valor'],0,",",".");
                $request['detalle'] = $this->selectReciboDetalle(
                    array(
                        "tipo"=>$request['tipo'],
                        "id_recibo"=>$request['id_recibos'],
                        "id_comprobante"=>$request['id_comp'],
                        "id_recaudo"=>$request['id_recaudo']
                    )
                    );
            }
            return $request;
        }
        public function selectCuentas($search=""){
            $sql = "SELECT TB2.razonsocial,TB1.cuenta,TB1.ncuentaban,TB1.tipo
            FROM tesobancosctas TB1
            INNER JOIN terceros TB2
            ON TB1.tercero = TB2.cedulanit
            INNER JOIN cuentasnicsp TB3
            ON TB1.cuenta=TB3.cuenta
            WHERE TB1.estado='S' AND (TB2.razonsocial like '%$search%' OR TB1.cuenta like '$search%' OR TB1.ncuentaban like '%$search%')";
            $request['data'] = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            $request['results'] = ((($__q = mysqli_query(
                $this->linkbd,
                "SELECT count(*) as total
                FROM tesobancosctas TB1
                INNER JOIN terceros TB2
                ON TB1.tercero = TB2.cedulanit
                INNER JOIN cuentasnicsp TB3
                ON TB1.cuenta=TB3.cuenta
                WHERE TB1.estado='S' AND (TB2.razonsocial like '%$search%' OR TB1.cuenta like '%$search%' OR TB1.ncuentaban like '%$search%')")) && ($__r = $__q->fetch_assoc())) ? ($__r['total'] ?? null) : null);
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
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? $__q->fetch_assoc() : null);
            return $request;
        }
        public function selectReciboDetalle(array $data){
            $tipo = $data['tipo'];
            $idRecibo = $data['id_recibo'];
            $idComprobante = $data['id_comprobante'];
            $idRecaudo = $data['id_recaudo'];
            $request = [];
            //Predial
            if($tipo == 1){
                $sql = "SELECT DISTINCT
                td.ingreso as codigo,
                td.valor,
                tp.nombre
                FROM tesoreciboscaja_det td
                INNER JOIN tesoingresos_predial tp
                ON td.ingreso = tp.codigo
                WHERE td.id_recibos = '$idRecibo'";
                $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);

            }else if($tipo == 2){
                $sql = "SELECT
                ti.valortotal as valor,
                ti.ncuotas as cuotas,
                t.codigo,
                t.nombre
                FROM tesoindustria ti
                INNER JOIN tesoingresos t
                ON t.codigo = 02
                WHERE ti.id_industria = '$idRecaudo'";
                $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            }else if($tipo == 3){
                $sql = "SELECT
                ti.valor,
                ti.ingreso as codigo,
                t.nombre
                FROM tesorecaudos_det ti
                INNER JOIN tesoingresos t
                ON t.codigo = ti.ingreso
                WHERE ti.id_recaudo = '$idRecaudo'";
                $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            }
            if(!empty($request)){
                $total = count(is_array($request ?? null) ? $request : []);
                for ($i=0; $i < $total; $i++) {
                    $valor = $request[$i]['valor'];
                    $valor = $tipo == 2 ? $valor/$request[$i]['cuotas'] : $valor;
                    $request[$i]['valor'] = "$".number_format($valor,0,",",".");
                }
            }
            return $request;
        }
        public function selectMax(){
            $sql = "SELECT MAX(id_recibos) as id FROM tesoreciboscaja";
            $request = ((($__q = mysqli_query($this->linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['id'] ?? null) : null);
            return $request;
        }
        public function selectTercero($documento){
            $sql="SELECT CASE WHEN razonsocial IS NULL OR razonsocial = ''
            THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
            ELSE razonsocial END AS nombre FROM terceros WHERE cedulanit = '$documento'";
            $request = ((($__q = mysqli_query($this->linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['nombre'] ?? null) : null);
            return $request;
        }
    }
?>
