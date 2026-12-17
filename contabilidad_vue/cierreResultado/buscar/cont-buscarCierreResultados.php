<?php
    //$URL_BBDD = true;
	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    if (session_status() === PHP_SESSION_NONE) {
        //require_once '../../../vue/presupuesto_ccp/funcionesccp.inc.php';
        session_start();
    }

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");


    $out = ['error' => false];

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }
    
    if($action == 'buscarCierres'){

        /* $out['errorS'] = var_dump('envuarl'); */
        //echo "shola";
        $cierreResultados = [];

        $critFecha = '';
        $critNumAcuerdo = '';

        if($_POST['fechaInicial'] != '' && $_POST['fechaFinal'] != ''){
            $critFecha = " AND fecha BETWEEN '".$_POST['fechaInicial']."' AND '".$_POST['fechaFinal']."'";
        }

        $sqlr = "SELECT numerotipo, fecha, concepto, estado FROM comprobante_cab WHERE tipo_comp = 13 $critFecha ORDER BY numerotipo DESC";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($cierreResultados, $row);
        }
        $out['cierreResultados'] = $cierreResultados;
    }

    if($action == 'borrarCierre'){

        $consecutivo = $_GET['consecutivo'];
        $fechaCierre = $_GET['fechaCierre'];
        $tienePermiso = '';

        /* preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $fechaCierre,$fecha);
        $fechaf = "$fecha[3]-$fecha[2]-$fecha[1]"; */
        /* The closing voucher (type 13) is deleted through VoucherStore: closed period, closed bank reconciliation. */
        try {
            $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(13, (int) $consecutivo);
            (new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd))->delete($voucherKey, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) $_SESSION['cedulausu']));

            $tienePermiso = 'Si';

            cargartrazas('conta', 'comprobante_cab', 'borrar', $voucherKey->number, '13', $voucherKey->number, '', '', 'VoucherStore::delete 13 ' . $voucherKey->number);
            cargartrazas('conta', 'comprobante_det', 'borrar', $voucherKey->number, '13', $voucherKey->number, '', '', 'VoucherStore::delete 13 ' . $voucherKey->number);
        } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite | \InvalidArgumentException $e) {

            $tienePermiso = 'No';
            $out['msg'] = $e instanceof \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite ? $e->getMessage() : \Modules\Contabilidad\Comprobante\ComprobanteStore::NOT_FOUND;

        }

        $out['tienePermiso'] = $tienePermiso;
    }

   
    header("Content-type: application/json");
    echo json_encode($out);
    die();