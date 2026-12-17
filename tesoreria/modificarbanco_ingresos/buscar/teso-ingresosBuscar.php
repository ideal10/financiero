<?php
/**
 * RETIRED: the AJAX backend of the legacy teso-modificarBancoIngresosBuscar.php,
 * replaced by app/Http/Controllers/Tesoreria/Recaudos/CambioBancoIngresoInternoController.php
 * and Modules\Tesoreria\CambioBanco (see docs/es/cambio-banco-ingresos-internos.md).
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
    //dep($_POST);exit;
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="search"){
            $currentPage = intval($_POST['page']);
            $obj->search($_POST['option'],$_POST['search'],$currentPage);
        }else if($_POST['action']=="get"){
            $obj->getData();
        }
    }

    class Plantilla{
        private $linkbd;
        private $arrData;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function search(string $option,string $search,int $currentPage){
            if(!empty($_SESSION)){
                if($option=="recibos")$request = $this->selectData($search,$currentPage);
                if($option=="historial")$request = $this->selectHistorial($search,$currentPage);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $request['recibos'] = $this->selectData();
                $request['historial'] = $this->selectHistorial();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectData($search="",$currentPage=1){
            $perPage = 200;
            $startRows = ($currentPage-1) * $perPage;
            $totalRows = 0;
            $sql = "SELECT r.id_recibos,
            DATE_FORMAT(r.fecha,'%d/%m/%Y') as fecha,
            r.id_comp,
            r.id_recaudo,
            r.cuentabanco,
            r.valor,
            r.tipo,
            r.estado,
            c.concepto as descripcion
            FROM tesosinreciboscaja r
            INNER JOIN tesosinrecaudos c
            ON r.id_recaudo = c.id_recaudo
            WHERE r.estado !='' AND r.id_recibos LIKE '$search%'
            ORDER BY r.id_recibos DESC LIMIT $startRows, $perPage";
            //dep($sql);exit;
            $arrData = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            $totalData = count($arrData);
            $tipos=['Predial','Industria y Comercio','Otros Recaudos'];
            for ($i=0; $i < $totalData ; $i++) {
                $idRecaudo = $arrData[$i]['id_recaudo'];

                if($arrData[$i]['tipo']==1){ $sqlrt="select tercero from tesoliquidapredial where tesoliquidapredial.idpredial=$idRecaudo";}
                if($arrData[$i]['tipo']==2){$sqlrt="select tercero from tesoindustria where $idRecaudo=tesoindustria.id_industria";}
                if($arrData[$i]['tipo']==3){$sqlrt="select tercero from tesorecaudos where tesorecaudos.id_recaudo=$idRecaudo";}
                $tercero = (($legacyQueryResult = mysqli_query($this->linkbd,$sqlrt)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['tercero'];
                $arrData[$i]['tercero'] = [
                    "documento"=>$tercero,
                    "nombre"=>$this->selectTercero($tercero)
                ];
                $arrData[$i]['tipo'] = $tipos[$arrData[$i]['tipo']-1];
                $arrData[$i]['valor'] = '$'.number_format((float) ($arrData[$i]['valor'] ?? 0),0,",",".");
            }
            $totalRows = (($legacyQueryResult = mysqli_query($this->linkbd,"SELECT count(*) as total FROM tesosinreciboscaja WHERE estado !='' $s")) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['total'];
            $totalPages = $totalRows > 0 ? ceil($totalRows/$perPage) : 1;
            $arrResponse = ["status"=>true,"data"=>$arrData,"total"=>$totalRows,"total_pages"=>$totalPages];
            return $arrResponse;
        }
        public function selectHistorial($search="",$currentPage=1){
            $perPage = 200;
            $startRows = ($currentPage-1) * $perPage;
            $totalRows = 0;

            $sql ="SELECT
            t.id_recibos,
            t.cuentabanco_ant,
            t.cuentabanco_nu,
            t.concepto,
            DATE_FORMAT(t.fecha_mod,'%d/%m/%Y %l:%i:%s %p') as fecha,
            u.nom_usu
            FROM tesosinreciboscaja_banco t
            INNER JOIN usuarios u
            ON t.usuario = u.cc_usu
            WHERE t.id_recibos like '$search%'
            ORDER BY t.id DESC LIMIT $startRows, $perPage";
            $arrData = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];

            $totalRows = (($legacyQueryResult = mysqli_query($this->linkbd,"SELECT count(*) as total FROM tesosinreciboscaja_banco t
            INNER JOIN usuarios u
            ON t.usuario = u.cc_usu
            WHERE t.id_recibos like '$search%'")) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['total'];
            $totalPages = $totalRows > 0 ? ceil($totalRows/$perPage) : 1;
            $arrResponse = ["status"=>true,"data"=>$arrData,"total"=>$totalRows,"total_pages"=>$totalPages];
            return $arrResponse;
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
