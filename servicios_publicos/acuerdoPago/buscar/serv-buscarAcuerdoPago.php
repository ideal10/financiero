<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    // require '../../../funcionesSP.inc.php';
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $out = ['error' => false];

    class searchAcuerdos extends Mysql {
        
        public function getData(){
            if(!empty($_SESSION)){
                $sql = "SELECT 
                    acuerdo.codigo_acuerdo AS codAcuerdo, 
                    acuerdo.fecha_acuerdo AS fecha, 
                    acuerdo.cod_usuario AS codUsuario, 
                    acuerdo.nombre_suscriptor AS nombre, 
                    acuerdo.codigo_factura AS numFactura, 
                    acuerdo.valor_factura AS valueFactura, 
                    acuerdo.valor_abonado AS valueAbono, 
                    acuerdo.numero_cuotas AS numCuotas, 
                    acuerdo.valor_cuota AS valueCuota, 
                    acuerdo.cuotas_liquidadas AS numCuotasFacturadas, 
                    acuerdo.estado_acuerdo, 
                    acuerdo.cuotas_liquidadas AS cuotasFacturadas,
                    acuerdo.medio_pago,
                    banco.ncuentaban AS cuenta_bancaria
                    FROM srv_acuerdo_cab acuerdo
                    JOIN tesobancosctas banco ON acuerdo.numero_cuenta = banco.cuenta
                    ORDER BY codigo_acuerdo DESC";
                $request = $this->select_all($sql);      
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new searchAcuerdos();
        if($_POST['action'] == "getData"){
            $obj->getData();
        }
    }
    
    // dep($obj->select_all('SELECT * FROM srv_acuerdo_cab ORDER BY codigo_acuerdo DESC'));

    header("Content-type: application/json");
    echo json_encode($out);
    die();