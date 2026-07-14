<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';

    require_once '../../../Librerias/vendor/autoload.php';
    require '../../../vendor/autoload.php';

    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    session_start();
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
            $this->strTercero = mysqli_query($this->linkbd, "SELECT nit FROM configbasica WHERE estado='S'")->fetch_assoc()['nit'];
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
                    $total = count($request);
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
                                $detalle_predio = substr($request[$index]['codigo_catastro'],0,2) == "00" ? 20 : 21;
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
                    $arrResponse = array("status"=>true,"msg"=>"Reconocimiento predial guardado");
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"No hay predios para reconocer");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        /**
         * @throws \Exception AMS 0.2's Statute model does not track the
         *         legacy `ambiental_predial`/`ambiental_tarifa`/`ambiental_tasa`/
         *         `vigencia_hasta` fields this report depends on — this is a
         *         real schema gap, not a quick facade addition.
         */
        public function selectData(){
            throw new \Exception("selectData: AMS 0.2's Statute model has no equivalent for ambiental_predial/ambiental_tarifa/ambiental_tasa/vigencia_hasta.");
        }
        public function selectConsecutivoComp(){
            $sql = "SELECT MAX(numerotipo) as consecutivo FROM comprobante_cab WHERE tipo_comp = 1";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['consecutivo']+1;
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
