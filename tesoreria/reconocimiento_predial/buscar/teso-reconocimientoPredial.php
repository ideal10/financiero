<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';

    require '../../../vendor/autoload.php';

    use AMS\PropertyTax;
    use Modules\Contabilidad\PeriodoCerrado;
    use Modules\Contabilidad\Comprobante\CabeceraTotals;
    use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
    use Modules\Contabilidad\Comprobante\ComprobanteLine;
    use Modules\Contabilidad\Comprobante\ComprobanteStore;
    use Modules\Contabilidad\Comprobante\WriteGuard;

    if (session_status() === PHP_SESSION_NONE) {
        /*ini_set('display_errors', '1');
          ini_set('display_startup_errors', '1');
          error_reporting(E_ALL);*/
        session_start();
    }
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action'] == "save"){
            $obj->save();
        }else if($_POST['action'] =="progreso"){
            $obj->getProgreso();
        }
    }

    class Plantilla{
        private $linkbd;
        private $strVigencia;
        private $intConsecutivo;
        private $intComp;
        private $strTercero;
        private $incremento;
        /** @var list<ComprobanteLine> the lines of the voucher being built */
        private array $arrLineas = [];
        private ?WriteGuard $guard = null;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
            $this->strVigencia = date("Y");
            $this->intComp = 1;
            $this->strTercero = (($legacyQueryResult = mysqli_query($this->linkbd, "SELECT nit FROM configbasica WHERE estado='S'")) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['nit'];
        }
        public function getProgreso(){
            if(!empty($_SESSION)){
                echo json_encode($_SESSION['progreso'],JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $request = $this->selectData();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function save(){
            if(!empty($_SESSION)){
                $arrDatos = $this->selectData();
                $request = $arrDatos['predios'];
                if(isset($arrDatos['msg'])){
                    $arrResponse = ["status"=>false,"msg"=>$arrDatos['msg']];
                }else if(!empty($request)){
                    $grupos_det = 400;
                    $total = count(is_countable($request) ? $request : (array) $request);
                    $total_comp = ceil($total/$grupos_det);
                    $index = 0;
                    // Every group's voucher is written in one transaction: all or none.
                    $this->guard = WriteGuard::forUser(new PeriodoCerrado($this->linkbd), (string) $_SESSION['cedulausu']);
                    $this->linkbd->begin_transaction();
                    try {
                    for ($i=0; $i < $total_comp ; $i++) {
                        $progreso = (($i+1)/$total_comp)*100;
                        $progreso = intval($progreso);
                        $_SESSION['progreso'] = $progreso;
                        //Guardo comprobante
                        $this->insertComprobante();
                        //Guardo detalle de comprobante por grupos

                        for ($j=0; $j < $grupos_det ; $j++) {
                            if(isset($request[$index])){

                                $concepto_predio = $request[$index]['concepto_predio'];
                                $concepto_ambiental = $request[$index]['concepto_ambiental'];
                                $detalle_predio = str_starts_with($request[$index]['codigo_catastro'], "00") ? 20 : 21;
                                $detalle_ambiental = "AMBIENTAL";
                                $request[$index]['debito_ambiental'] = getCuentaConcepto("PR",$concepto_ambiental,"debito","4");
                                $request[$index]['credito_ambiental'] = getCuentaConcepto("PR",$concepto_ambiental,"credito","4");
                                $request[$index]['debito_predio'] = getCuentaConcepto("PR",$concepto_predio,"debito","4");
                                $request[$index]['credito_predio'] = getCuentaConcepto("PR",$concepto_predio,"credito","4");

                                //Predial
                                $this->insertCompDetalleDeb(
                                    $request[$index]['codigo_catastro'],
                                    $request[$index]['debito_predio'],
                                    $request[$index]['predial'],
                                    $detalle_predio
                                );
                                $this->insertCompDetalleCred(
                                    $request[$index]['codigo_catastro'],
                                    $request[$index]['credito_predio'],
                                    $request[$index]['predial'],
                                    $detalle_predio
                                );
                                //Ambiental
                                $this->insertCompDetalleDeb(
                                    $request[$index]['codigo_catastro'],
                                    $request[$index]['debito_ambiental'],
                                    $request[$index]['ambiental'],
                                    $detalle_ambiental
                                );
                                $this->insertCompDetalleCred(
                                    $request[$index]['codigo_catastro'],
                                    $request[$index]['credito_ambiental'],
                                    $request[$index]['ambiental'],
                                    $detalle_ambiental
                                );
                            }else{
                                break;
                            }
                            $index++;
                        }
                        $this->guardarComprobante();
                    }
                        $this->linkbd->commit();
                        $arrResponse = ["status"=>true,"msg"=>"Reconocimiento predial guardado"];
                    } catch (InvalidComprobanteWrite $e) {
                        $this->linkbd->rollback();
                        $arrResponse = ["status"=>false,"msg"=>"No se guardó el reconocimiento predial: ".$e->getMessage()];
                    } catch (\Throwable $e) {
                        $this->linkbd->rollback();
                        throw $e;
                    }
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"No hay predios para reconocer"];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectData(){
            $arrPredios = [];

            try {
                $envRate = new PropertyTax()->getEnvironmentalRate((int) $this->strVigencia);

                if ($envRate === null) {
                    return ["predios"=>$arrPredios,"resultados"=>0];
                }

                $data = new PropertyTax()->bulkAssessments((int) $this->strVigencia);
            } catch (\AMS\ApiException $e) {
                error_log('AMS request failed in teso-reconocimientoPredial.php::selectData(): ' . $e->getMessage() . ' (status ' . $e->statusCode . ')');
                return ["predios"=>$arrPredios,"resultados"=>0,"msg"=>$e->forStaff()];
            }

            //Traigo predios registrados en detalle
            $sqlCompDet = "SELECT cedula_catastral FROM comprobante_det
            WHERE vigencia = '$this->strVigencia' AND cedula_catastral != ''";
            $request_comp_det = ($legacyQueryResult = mysqli_query($this->linkbd,$sqlCompDet)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            $arrPrediosCompDet = array_values(array_unique(array_column($request_comp_det,'cedula_catastral')));

            foreach ($data as $value) {
                $record = $value['latest_record'] ?? [];
                $owner = $value['latest_main_owner'] ?? [];
                $assessment = $value['assessments'][0] ?? [];

                $codigoCatastro = $value['cadastral_code'];
                $direccion = $record['address'] ?? '';

                if ($direccion === '' || in_array($codigoCatastro, $arrPrediosCompDet)) {
                    continue;
                }

                $avaluo = $assessment['total_value'] ?? 0;
                $tasa = abs($record['rate_per_mille'] ?? 0);
                $predial = ($avaluo * $tasa) / 1000;

                if (isset($envRate['rate'], $envRate['basis'], $envRate['divisor']) && $envRate['divisor'] != 0) {
                    $tasaAmbiental = $envRate['rate'];
                    if ($envRate['basis'] === 'property_charge') {
                        $ambiental = ceil($predial * ($tasaAmbiental / $envRate['divisor']));
                    } else {
                        $ambiental = ceil(($avaluo * $tasaAmbiental) / $envRate['divisor']);
                    }
                } else {
                    $ambiental = 0;
                }

                $tipoPredio = str_starts_with($codigoCatastro, "00") ? 21 : 20;

                $fila = [
                    'codigo_catastro' => $codigoCatastro,
                    'direccion' => $direccion,
                    'documento' => $owner['identification_number'] ?? null,
                    'nombre_propietario' => $owner['name'] ?? null,
                    'valor_avaluo' => $avaluo,
                    'tasa_por_mil' => $tasa,
                    'formato_avaluo' => number_format((float) ($avaluo ?? 0),0,",","."),
                    'formato_predial' => number_format((float) ($predial ?? 0),0,",","."),
                    'formato_ambiental' => number_format((float) ($ambiental ?? 0),0,",","."),
                    'predial' => $predial,
                    'ambiental' => $ambiental,
                    'concepto_predio' => $tipoPredio,
                    'concepto_ambiental' => 33,
                    'tasa' => $tasa,
                ];

                array_push($arrPredios,$fila);
            }

            return ["predios"=>$arrPredios,"resultados"=>count($arrPredios)];
        }
        /** Starts the voucher of a group of properties. */
        public function insertComprobante(){
            $this->arrLineas = [];
            return 1;
        }
        /**
         * Writes the group's voucher (type 1, the next number of the type, taken
         * by the store under a lock) dated January 15 of the fiscal year.
         *
         * @throws InvalidComprobanteWrite
         */
        public function guardarComprobante(){
            $strDescripcion = "RECONOCIMIENTO PREDIAL VIGENCIA ".$this->strVigencia;
            $fecha = $this->strVigencia."-01-15";
            $stored = (new ComprobanteStore($this->linkbd))->create($this->intComp, null, $fecha, $strDescripcion, $this->arrLineas, CabeceraTotals::Zero, $this->guard);
            $this->intConsecutivo = $stored->key->number;
            $this->arrLineas = [];
        }
        public function insertCompDetalleDeb($cedula,$cuenta,$valor,$detalle){
            $detalle = "RECONOCIMIENTO PREDIAL ".$detalle." VIGENCIA ".$this->strVigencia;
            $this->arrLineas[] = ComprobanteLine::of((string) $cuenta, (string) $this->strTercero, '01', $detalle, (float) $valor, 0.0, ['cadastral_code' => (string) $cedula]);
            return true;
        }
        public function insertCompDetalleCred($cedula,$cuenta,$valor,$detalle){
            $detalle = "RECONOCIMIENTO PREDIAL ".$detalle." VIGENCIA ".$this->strVigencia;
            $this->arrLineas[] = ComprobanteLine::of((string) $cuenta, (string) $this->strTercero, '01', $detalle, 0.0, (float) $valor, ['cadastral_code' => (string) $cedula]);
            return true;
        }
    }
?>
