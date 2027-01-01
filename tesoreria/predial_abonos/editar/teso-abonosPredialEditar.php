<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
require_once '../../../comun.inc';
require '../../../funciones.inc';
require '../../../funcionesSP.inc.php';
require_once '../../../vendor/autoload.php';

use AMS\ApiException;
use AMS\PropertyTax;

date_default_timezone_set("America/Bogota");
/*ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);*/
if (session_status() === PHP_SESSION_NONE) { session_start(); }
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
            $id = intval(strClean($_POST['codigo']));
            $request = $this->selectCabecera($id);
            if(!empty($request)){
                $cabecera = $request;
                $detalle = [];
                if($cabecera['tiene_vigencias']){
                    $detalle = $this->selectDetalle($cabecera['idacuerdo'],$cabecera['idabono']);
                }
                $predio = $this->selectPredioAms((string) $cabecera['codigo'],array_column($detalle,'vigencia'));
                $cabecera['nombre'] = $predio['main_owner']['name'] ?? null;
                $arrAvaluos = array_column($predio['years'] ?? [],'appraisal','fiscal_year');
                foreach ($detalle as $i => $vigencia) {
                    $detalle[$i]['valor_avaluo'] = intval($arrAvaluos[(int) $vigencia['vigencia']] ?? 0);
                }
                // The view shows the liquidation and its years only for an abono that settled years.
                $cabecera['id_predio'] = $cabecera['tiene_vigencias'] ? (string) ($predio['id'] ?? $cabecera['codigo']) : "";
                unset($cabecera['tiene_vigencias']);
                $arrData = array(
                    "consecutivo"=>$cabecera['idabono'],
                    "consecutivos"=>$this->selectConsecutivos(),
                    "status"=>true,
                    "aviso"=>$this->strAvisoAms,
                    "data"=>array(
                        "cabecera"=>$cabecera,
                        "detalle"=>$detalle
                    )
                );
            }else{
                $arrData = array("status"=>false,"consecutivo"=>$this->selectConsecutivo());
            }
            echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
        }
        die();
    }
    public function selectCabecera($id){

        $sql = "SELECT tb.id_abono as idabono,tb.idacuerdo,tb.concepto, tb.valortotal,tb.recaudado,tb.cuentabanco,tb.cuentacaja,
            tb.cierre as liquidacion,tb.recibo, ta.codcatastral, ta.tercero,cta.ncuentaban as cuenta_banco,t.razonsocial as nombre_banco,
            DATE_FORMAT(tb.fecha,'%d/%m/%Y') as fecha,tb.tipomovimiento
            FROM tesoabono tb
            INNER JOIN tesoacuerdopredial ta ON tb.idacuerdo = ta.idacuerdo
            LEFT JOIN tesobancosctas cta ON tb.cuentabanco = cta.cuenta
            LEFT JOIN terceros t ON cta.tercero = t.cedulanit
            WHERE tb.estado = 'S' AND tb.id_abono = $id";
        $request = (($__q = mysqli_query($this->linkbd, $sql)) ? $__q->fetch_assoc() : null);
        if(empty($request)){
            return null;
        }
        $request['codigo'] = $request['codcatastral'];
        $arrDet = (($__q = mysqli_query($this->linkbd, "SELECT codcatastral FROM tesoabono_det WHERE id_abono = $id")) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
        $request['tiene_vigencias'] = !empty($arrDet);
        return $request;
    }
    /**
     * The property as AMS has it (the properties are no longer in this
     * database): its main owner and the given years' appraisals. Empty when AMS
     * cannot be reached, so the abono still opens, with a notice that says so.
     */
    public function selectPredioAms(string $codigo, array $arrVigencias): array
    {
        if($codigo === ''){
            return [];
        }
        try {
            $arrVigencias = array_values(array_map('intval',$arrVigencias));
            $request = (new PropertyTax())->lookupProperties([$codigo],$arrVigencias === [] ? [(int) date('Y')] : $arrVigencias);
            return $request['data'][0] ?? [];
        } catch (ApiException $e) {
            error_log('AMS bridge call failed (abonos editar): '.$e->getMessage());
            $this->strAvisoAms = $e->forStaff()." El abono se muestra sin el propietario ni los avalúos.";
            return [];
        }
    }
    public function selectDetalle($id,$idabono){
        $sql = "SELECT
        adet.tasa as tasa_por_mil,
        adet.predial,
        adet.descuento as predial_descuento,
        adet.intpredial as predial_intereses,
        adet.descuenint as predial_descuento_intereses,
        adet.bomberil,
        adet.intbomberil as bomberil_intereses,
        adet.ambiente as ambiental,
        adet.intambiente as ambiental_intereses,
        adet.valtotal as total_liquidacion,
        adet.vigencia,
        adet.diasmora as dias_mora,
        adet.estado,
        adet.alumbrado
        FROM tesoacuerdopredial_det adet
        INNER JOIN tesoabono_det abodet ON adet.vigencia = abodet.vigencia
        WHERE adet.idacuerdo = $id AND adet.estado = 'P' AND abodet.id_abono = $idabono ORDER BY adet.vigencia DESC";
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
        }
        return $request;
    }
    public function selectConsecutivo(){
        $sql = "SELECT MAX(id_abono) as id FROM tesoabono WHERE estado = 'S'";
        $request = ((($__q = mysqli_query($this->linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['id'] ?? null) : null);
        return $request;
    }
    public function selectConsecutivos(){
        $sql = "SELECT id_abono as id FROM tesoabono WHERE estado = 'S'";
        $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
        return $request;
    }
}

?>
