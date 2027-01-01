<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    require_once '../../../vendor/autoload.php';

    use AMS\ApiException;
    use AMS\PropertyTax;
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    //dep($_POST);exit;
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="get"){
            $obj->getData();
        }
    }

    class Plantilla{
        private $linkbd;
        private $arrData;
        private string $strAvisoAms = "";
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function getData(){
            if(!empty($_SESSION)){
                $this->fixRecibos();
                $request = $this->selectData();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectData(){
            $sql = "SELECT tb.id_abono as idabono,tb.idacuerdo,tb.concepto, tb.valortotal as total,
            tb.cierre,tb.recibo, ta.codcatastral, ta.tercero as documento,
            DATE_FORMAT(tb.fecha,'%d/%m/%Y') as fecha,tb.tipomovimiento
            FROM tesoabono tb
            INNER JOIN tesoacuerdopredial ta ON tb.idacuerdo = ta.idacuerdo
            WHERE tb.estado = 'S'
            ORDER BY tb.id_abono DESC";
            $arrData = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            $total = count(is_array($arrData ?? null) ? $arrData : []);
            if($total>0){
                $arrNombres = $this->selectNombresPropietarios(array_column($arrData,'codcatastral'));
                for ($i=0; $i < $total ; $i++) {
                    $arrData[$i]['nombre'] = $arrNombres[$arrData[$i]['codcatastral']] ?? null;
                    $arrData[$i]['cierre'] = $arrData[$i]['cierre'] > 0 ? $arrData[$i]['cierre'] :"N/A";
                    $arrData[$i]['recibo'] = $arrData[$i]['recibo'] > 0 ? $arrData[$i]['recibo'] :"N/A";
                }
            }
            $arrResponse = array("status"=>true,"data"=>$arrData,"total"=>$total,"aviso"=>$this->strAvisoAms);
            return $arrResponse;
        }
        /**
         * Each property's main owner name, from AMS's property directory (the
         * properties are no longer in this database). Names are left out when
         * AMS cannot be reached, so the list still opens, with a notice that
         * says so.
         *
         * @return array<string, string> name by cadastral code
         */
        public function selectNombresPropietarios(array $arrCodigos): array
        {
            $arrCodigos = array_values(array_unique(array_filter(array_map('strval',$arrCodigos))));
            $arrNombres = [];
            if(empty($arrCodigos)){
                return $arrNombres;
            }
            try {
                // The current year only: the names, not every year's record.
                foreach (array_chunk($arrCodigos,5000) as $arrLote) {
                    $request = (new PropertyTax())->lookupProperties($arrLote,[(int) date('Y')]);
                    foreach ($request['data'] ?? [] as $predio) {
                        $arrNombres[$predio['cadastral_code']] = $predio['main_owner']['name'] ?? null;
                    }
                }
            } catch (ApiException $e) {
                error_log('AMS bridge call failed (abonos buscar): '.$e->getMessage());
                $this->strAvisoAms = $e->forStaff()." La lista se muestra sin los propietarios.";
            }
            return $arrNombres;
        }
        public function fixRecibos(){
            $sql = "SELECT * FROM tesoabono WHERE cierre > 0 AND recibo = 0";
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            $total = count(is_array($request ?? null) ? $request : []);
            if($total > 0){
                for ($i=0; $i < $total ; $i++) {
                    $idLiquidacion = $request[$i]['cierre'];
                    $idAbono = $request[$i]['id_abono'];
                    $sql_recibo = "SELECT id_recibos FROM tesoreciboscaja WHERE id_recaudo=$idLiquidacion";
                    $idRecibo = ((($__q = mysqli_query($this->linkbd, $sql_recibo)) && ($__r = $__q->fetch_assoc())) ? ($__r['id_recibos'] ?? null) : null);
                    $sql_update = "UPDATE tesoabono SET recibo = $idRecibo WHERE id_abono = $idAbono";
                    mysqli_query($this->linkbd,$sql_update);
                }
            }
            return $request;
        }
    }
?>
