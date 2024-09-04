<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
    session_start();

    $out = array('error' => false);

    class recaudos extends Mysql {
        
        public function searchData(){
            if(!empty($_SESSION)){
                $comprobanteRecaudo = 30;
                $comprobanteAcuerdo = 39;
                $fechaIni = $_POST["fechaIni"];
                $fechaFin = $_POST["fechaFin"];
                $data = [];

                $sqlRecaudos = "SELECT codigo_recaudo, fecha_recaudo, valor_pago FROM srv_recaudo_factura WHERE fecha_recaudo BETWEEN '$fechaIni' AND '$fechaFin' AND estado = 'ACTIVO'";
                $recaudos = $this->select_all($sqlRecaudos);

                foreach ($recaudos as $key => $recaudo) {
                    $dataTemp = [];
                    //presupuesto
                    $sqlPresupuesto = "SELECT SUM(valor) AS valuePresupuesto FROM srv_recaudo_factura_ppto WHERE codigo_recaudo = $recaudo[codigo_recaudo]";
                    $presupuesto = $this->select(($sqlPresupuesto));

                    //contabilidad
                    $sqlContabilidad = "SELECT SUM(valdebito) AS valueDebito, SUM(valcredito) AS valueCredito FROM comprobante_det WHERE tipo_comp = $comprobanteRecaudo AND numerotipo = $recaudo[codigo_recaudo] AND LEFT(cuenta,2) = '11'";
                    $contabilidad = $this->select($sqlContabilidad);

                    $valueContabilidad = $contabilidad["valueDebito"] - $contabilidad["valueCredito"];

                    $dataTemp["tipoRecaudo"] = "Recaudo";
                    $dataTemp["consecutivo"] = $recaudo["codigo_recaudo"];
                    $dataTemp["fecha"] = $recaudo["fecha_recaudo"];
                    $dataTemp["value_sp"] = round($recaudo["valor_pago"], 2);
                    $dataTemp["value_ppto"] = round($presupuesto["valuePresupuesto"], 2);
                    $dataTemp["value_cont"] = round($valueContabilidad, 2);

                    array_push($data, $dataTemp);
                }

                $sqlAcuerdos = "SELECT codigo_acuerdo, fecha_acuerdo, valor_abonado FROM srv_acuerdo_cab WHERE fecha_acuerdo BETWEEN '$fechaIni' AND '$fechaFin' AND estado_acuerdo != 'Reversado'";
                $acuerdos = $this->select_all($sqlAcuerdos);

                foreach ($acuerdos as $key => $acuerdo) {
                    $dataTemp = [];
                    //presupuesto
                    $sqlPresupuesto = "SELECT SUM(valor) AS valuePresupuesto FROM srv_acuerdo_ppto WHERE codigo_acuerdo = $acuerdo[codigo_acuerdo]";
                    $presupuesto = $this->select($sqlPresupuesto);

                    //contabilidad
                    $sqlContabilidad = "SELECT SUM(valdebito) AS valueDebito, SUM(valcredito) AS valueCredito FROM comprobante_det WHERE tipo_comp = $comprobanteAcuerdo AND numerotipo = $acuerdo[codigo_acuerdo] AND LEFT(cuenta,2) = '11'";
                    $contabilidad = $this->select($sqlContabilidad);

                    $valueContabilidad = $contabilidad["valueDebito"] - $contabilidad["valueCredito"];

                    $dataTemp["tipoRecaudo"] = "Acuerdo";
                    $dataTemp["consecutivo"] = $acuerdo["codigo_acuerdo"];
                    $dataTemp["fecha"] = $acuerdo["fecha_acuerdo"];
                    $dataTemp["value_sp"] = round($acuerdo["valor_abonado"], 2);
                    $dataTemp["value_ppto"] = round($presupuesto["valuePresupuesto"], 2);
                    $dataTemp["value_cont"] = round($valueContabilidad, 2);
                    array_push($data, $dataTemp);
                }
            
                echo json_encode($data,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new recaudos();
        if($_POST['action'] == "searchData"){
            $obj->searchData();
        }
    }
    
    // dep($obj->select_all('SELECT * FROM srv_acuerdo_cab ORDER BY codigo_acuerdo DESC'));

    header("Content-type: application/json");
    echo json_encode($out);
    die();