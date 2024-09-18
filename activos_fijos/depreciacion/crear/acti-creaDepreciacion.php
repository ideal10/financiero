<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
    session_start();

    class crearDepreciacion extends Mysql {
        
        public function getData(){
            if(!empty($_SESSION)){
                
                $sql_consecutivo = "SELECT MAX(id_dep) AS consecutivo FROM actidepactivo_cab WHERE estado = 'S' AND tipo_mov = '201'";
                $request = $this->select($sql_consecutivo);
                $consecutivo = $request["consecutivo"] + 1;
                echo json_encode($consecutivo,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function searchsActives() {
            if (!empty($_SESSION)) {
                $data = [];
                $fechaDepreciar = $_POST["fechaDepreciar"]."-01";
                $fechaComoEntero = strtotime($fechaDepreciar);
                $vigencia = date("Y", $fechaComoEntero);
                $mes = date("m", $fechaComoEntero);
            
                $sql_valida_mes = "SELECT count(*) AS valor FROM actidepactivo_cab WHERE mes = '$mes' AND vigencia = '$vigencia' AND estado = 'S'";
                $request = $this->select($sql_valida_mes);

                if ($request["valor"] == 0) {

                    $sql_activos = "SELECT placa, nombre, fechacom AS fechaCompra, valor AS valorActivo, bloque FROM acticrearact_det WHERE fechact <= '$fechaDepreciar' AND fechaultdep <= '$fechaDepreciar' AND estado = 'S'";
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
                        
                        $arrayTemp["valorADepreciar"] = 0;
                        $arrayTemp["valorDepreciarMensual"] = 0;
                        array_push($data, $arrayTemp);
                    }
                    $arrResponse = array("status"=>true, "activos"=>$data);
                }
                else {
                    $arrResponse = array("status"=>false,"msg"=>"Este mes ya se le realizo una depreciación");
                }
            }
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }

        public function calcularValores() {
            if (!empty($_SESSION)) {
                $data = [];
                $activos = json_decode($_POST['activos'], true);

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

                    $arrayTemp["placa"] = $activo["placa"];
                    $arrayTemp["valorADepreciar"] = $activo["valorActivo"] - $activo["valorDepreciado"];
                    $arrayTemp["valorDepreciarMensual"] = $valorMensual;
                    array_push($data, $arrayTemp);
                }

                $arrResponse = array("status"=>true, "data"=>$data);

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new crearDepreciacion();

        if($_POST['action'] == "getData"){
            $obj->getData();
        }
        else if ($_POST["action"] == "searchActives") {
            $obj->searchsActives();
        }
        else if ($_POST["action"] == "calculaValores") {
            $obj->calcularValores();
        }
    }

    header("Content-type: application/json");
    die();