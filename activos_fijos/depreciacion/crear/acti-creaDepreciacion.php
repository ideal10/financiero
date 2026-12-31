<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    class crearDepreciacion extends Mysql {
        public function getData(){
            if(!empty($_SESSION)){
                
                $sql_consecutivo = "SELECT MAX(id_dep) AS consecutivo FROM actidepactivo_cab WHERE tipo_mov = '201'";
                $request = $this->select($sql_consecutivo);
                $consecutivo = $request["consecutivo"] + 1;
                echo json_encode($consecutivo,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function searchsActives() {
            if (!empty($_SESSION)) {
                $raw = file_get_contents('php://input');
	            $json = json_decode($raw, true);
                $data = [];
                $fechaDepreciar = $json["fechaDepreciar"]."-01";
                $fechaComoEntero = strtotime($fechaDepreciar);
                $vigencia = date("Y", $fechaComoEntero);
                $mes = intval(date("m", $fechaComoEntero));
            
                $sql_valida_mes = "SELECT count(*) AS valor FROM actidepactivo_cab WHERE mes = '$mes' AND vigencia = '$vigencia' AND estado = 'S'";
                $request = $this->select($sql_valida_mes);

                if ($request["valor"] == 0) {

                    $sql_activos = "SELECT placa, nombre, fechact AS fechaCompra, valor AS valorActivo, bloque FROM acticrearact_det WHERE fechact <= '$fechaDepreciar' AND estado = 'S'";
                    $activos = $this->select_all($sql_activos);

                    $sql_comprobante = "SELECT numacti AS placa, SUM(valdebito) AS valorDepreciado FROM comprobante_det WHERE (tipo_comp = 22 OR tipo_comp = 78) AND valdebito != 0 GROUP BY numacti";
                    $comprobantes = $this->select_all($sql_comprobante);

                    foreach ($activos as $i => $activo) {
                        $arrayTemp = [];

                        $arrayTemp["placa"] = $activo["placa"];
                        $arrayTemp["nombre"] = $activo["nombre"];
                        $arrayTemp["fechaCompra"] = $activo["fechaCompra"];
                        $arrayTemp["bloque"] = $activo["bloque"];
                        $arrayTemp["valorActivo"] = round($activo["valorActivo"], 2);
    
                        if (!empty($comprobantes)) {
                            foreach ($comprobantes as $j => $comprobante) {
                                $indice = array_search($activo["placa"], $comprobante);
    
                                if ($indice) {
                                    $arrayTemp["valorDepreciado"] = round($comprobante["valorDepreciado"], 2);
                                    break;
                                }
                                else {
                                    $arrayTemp["valorDepreciado"] = 0;
                                }
                            }
                        } else {
                            $arrayTemp["valorDepreciado"] = 0;
                        }
                        
                        $arrayTemp["valorADepreciar"] = 0;
                        $arrayTemp["valorDepreciarMensual"] = 0;
                        array_push($data, $arrayTemp);
                    }
                    $arrResponse = ["status"=>true, "activos"=>$data];
                }
                else {
                    $arrResponse = ["status"=>false,"msg"=>"Este mes ya se le realizo una depreciación"];
                }
            }
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }

        public function calcularValores() {
            if (!empty($_SESSION)) {
                $raw = file_get_contents('php://input');
	            $json = json_decode($raw, true);
                $data = [];
                $activos = $json['activos'];

                foreach ($activos as $key => $activo) {
                    $arrayTemp = [];

                    $clase = substr($activo["placa"], 0, 1);
                    $grupo = substr($activo["placa"], 1, 2);
                    $tipo = substr($activo["placa"], 3, 3);

                    if ($activo["bloque"] == 1) {
                        $sql_tipo = "SELECT deprecia FROM actipo WHERE codigo = '$tipo' AND niveluno = '$grupo' AND niveldos = '$clase'";
                        $tipo = $this->select($sql_tipo);
                        $meses = intval($tipo["deprecia"]);
                    }
                    else {
                        $sql_meses = "SELECT nummesesdep FROM acticrearact_det WHERE placa = $activo[placa]";
                        $mesesDep = $this->select($sql_meses);       
                        $meses = intval($mesesDep["nummesesdep"]);
                    }

                    if ($meses > 0) {
                        $valorMensual = round($activo["valorActivo"] / $meses, 2);
                        $valorDepreciado = $activo["valorDepreciado"] + $valorMensual;
                    }
                    else {
                        $valorMensual = 0;
                        $valorDepreciado = $activo["valorDepreciado"] + $valorMensual;
                    }

                    if ($valorDepreciado > $activo["valorActivo"] && $meses > 0) {
                        $valorMensual = $activo["valorActivo"] - $activo["valorDepreciado"];
                    }

                    $valorADepreciar = $activo["valorActivo"] - $activo["valorDepreciado"];

                    $arrayTemp["placa"] = $activo["placa"];
                    $arrayTemp["valorADepreciar"] = $valorADepreciar < 0 ? 0 : $valorADepreciar;
                    $arrayTemp["valorDepreciarMensual"] = $valorMensual < 0 ? 0 : $valorMensual;
                    array_push($data, $arrayTemp);
                }

                $arrResponse = ["status"=>true, "data"=>$data];

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save() {
            if (!empty($_SESSION)) {
                $raw = file_get_contents('php://input');
	            $json = json_decode($raw, true);
                $activos = $json['activos'];
                $fechaDocumento = $json["fechaDocumento"];
                $fechaDepreciacion = $json["fechaDepreciacion"]."-01";
                $consecutivo = $json["consecutivo"];
                $fechaComoEntero = strtotime($fechaDepreciacion);
                $vigencia = date("Y", $fechaComoEntero);
                $mes = intval(date("m", $fechaComoEntero));

                $sql_entidad = "SELECT nit FROM configbasica";
                $entidad = $this->select($sql_entidad);

                if (checkBlock("$_SESSION[cedulausu]", "$fechaDocumento")) {
                    //save cabeceras
                    /* The depreciation and its voucher (type 78, through VoucherStore) are written together: a refused voucher rolls the depreciation back. */
                    $this->beginTransaction();
                    $sql_cab_depreciacion = "INSERT INTO actidepactivo_cab (id_dep, mes, vigencia, fecha, estado, tipo_mov) VALUES (?, ?, ?, ?, ?, ?)";
                    $values_cab_depreciacion = [$consecutivo, $mes, "$vigencia", "$fechaDocumento", "S", "201"];
                    $this->insert($sql_cab_depreciacion, $values_cab_depreciacion);

                    $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(78, (int) $consecutivo);
                    $draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, (string) $fechaDocumento, "DEPRECIACION DEL MES $mes del año $vigencia");

                    //save detalles
                    foreach ($activos as $activo) {
                        if ($activo["valorDepreciarMensual"] > 0 && $activo["valorDepreciado"] < $activo["valorActivo"] ) {
                            $nombre = strClean(replaceChar($activo["nombre"]));
                            $tipo = substr($activo['placa'],0,6);
    
                            $sql_det_depreciacion = "INSERT INTO actidepactivo_det (id_dep, vigencia, mes, placa, fechact, nombre, valor, valord, valorad, valdep, estado, tipo_mov) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                            $values_det_depreciacion = [$consecutivo, "$vigencia", $mes, "$activo[placa]", "$activo[fechaCompra]", "$nombre", $activo["valorActivo"], $activo["valorDepreciado"], $activo["valorADepreciar"], $activo["valorDepreciarMensual"], "S", "201"];
                            $this->insert($sql_det_depreciacion, $values_det_depreciacion);

                            $sql_cuentas = "SELECT cuenta_debito, cuenta_credito, centro_costos FROM acti_depreciacionactivos_det WHERE tipo = $tipo";
                            $cuentas = $this->select($sql_cuentas);
                            
                            $extra = ['asset_number' => (float) $activo['placa']];
                            $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentas['cuenta_debito'], (string) $entidad['nit'], (string) $cuentas['centro_costos'], "Depreciacion activo $activo[placa] $nombre", (float) $activo["valorDepreciarMensual"], 0.0, $extra));
                            $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentas['cuenta_credito'], (string) $entidad['nit'], (string) $cuentas['centro_costos'], "Depreciacion activo $activo[placa] $nombre", 0.0, (float) $activo["valorDepreciarMensual"], $extra));

                            $sql_update = "UPDATE acticrearact_det SET fechaultdep = ? WHERE placa = $activo[placa]";
                            $value_update = ["$fechaDepreciacion"];
                            $this->update($sql_update, $value_update);
                        }
                    }
                    $resultadoComprobante = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::saveForUser($voucherKey, \App\Database::mysqli(), (string) $_SESSION['cedulausu']);
                    if ($resultadoComprobante['status']) {
                        $this->commit();
                        $arrResponse = ["status"=>true];
                    } else {
                        $this->rollBack();
                        $arrResponse = ["status"=>false,"msg"=>$resultadoComprobante['msg']];
                    }
                }
                else {
                    $arrResponse = ["status"=>false,"msg"=>"Fecha de creacion del documento bloqueada"];
                }
            }

            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }
    }

    // Validar si viene por POST o por Axios (JSON)
	$raw = file_get_contents('php://input');
	$json = json_decode($raw, true);

    $accion = $json['action'];

    if($accion){
        $obj = new crearDepreciacion();

        if($accion == "getData"){
            $obj->getData();
        }
        else if ($accion == "searchActives") {
            $obj->searchsActives();
        }
        else if ($accion == "calculaValores") {
            $obj->calcularValores();
        }
        else if ($accion == "save") {
            $obj->save();
        }
    }

    header("Content-type: application/json");
    die();