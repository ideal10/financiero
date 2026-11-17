<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';

    require '../../../vendor/autoload.php';

    use AMS\PropertyTax;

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
                $request = $this->selectData()['predios'];
                if(!empty($request)){
                    $grupos_det = 400;
                    $total = count(is_countable($request) ? $request : (array) $request);
                    $total_comp = ceil($total/$grupos_det);
                    $index = 0;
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
                    }
                    $arrResponse = ["status"=>true,"msg"=>"Reconocimiento predial guardado"];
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
                return ["predios"=>$arrPredios,"resultados"=>0];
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
        public function selectConsecutivoComp(){
            $sql = "SELECT MAX(numerotipo) as consecutivo FROM comprobante_cab WHERE tipo_comp = 1";
            $request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['consecutivo']+1;
            return $request;
        }
        public function insertComprobante(){
            $this->intConsecutivo = $this->selectConsecutivoComp();
            $strDescripcion = "RECONOCIMIENTO PREDIAL VIGENCIA ".$this->strVigencia;
            $fecha = $this->strVigencia."-01-15";
            $sql = "INSERT INTO comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,estado)
            VALUES($this->intConsecutivo,1,'$fecha','$strDescripcion',0,0,0,1)";
            $request = intval(mysqli_query($this->linkbd,$sql));
            return $request;
        }
        public function insertCompDetalleDeb($cedula,$cuenta,$valor,$detalle){
            $idComprobante =  $this->intComp." ".$this->intConsecutivo;
            $detalle = "RECONOCIMIENTO PREDIAL ".$detalle." VIGENCIA ".$this->strVigencia;
            $sql = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,
            vigencia,tipo_comp,numerotipo,cedula_catastral)
            VALUES('$idComprobante',
                '$cuenta',
                '$this->strTercero',
                '01',
                '$detalle',
                $valor,
                0,
                1,
                '$this->strVigencia',
                $this->intComp,
                $this->intConsecutivo,
                '$cedula'
            )";
            $request = mysqli_query($this->linkbd,$sql);
            return $request;
        }
        public function insertCompDetalleCred($cedula,$cuenta,$valor,$detalle){
            $idComprobante =  $this->intComp." ".$this->intConsecutivo;
            $detalle = "RECONOCIMIENTO PREDIAL ".$detalle." VIGENCIA ".$this->strVigencia;
            $sql = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,
            vigencia,tipo_comp,numerotipo,cedula_catastral)
            VALUES('$idComprobante',
                '$cuenta',
                '$this->strTercero',
                '01',
                '$detalle',
                0,
                $valor,
                1,
                '$this->strVigencia',
                $this->intComp,
                $this->intConsecutivo,
                '$cedula'
            )";
            $request = mysqli_query($this->linkbd,$sql);
            return $request;
        }
    }
?>
