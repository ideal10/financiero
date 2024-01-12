<?php

	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
    session_start();

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if ($action == "datosIniciales") {

        $bancos = [];
        $sqlBancos = "SELECT B.cuenta,B.tercero,B.ncuentaban,B.tipo,T.razonsocial FROM tesobancosctas B JOIN terceros T ON B.tercero = T.cedulanit";
        $resBancos = mysqli_query($linkbd, $sqlBancos);
        while ($rowBancos = mysqli_fetch_row($resBancos)) {
            
            array_push($bancos, $rowBancos);
        }   

        $out['bancos'] = $bancos;

        $consecutivo = "";
        $consecutivo = selconsecutivo('srv_recaudo_factura','codigo_recaudo');
        $out['consecutivo'] = $consecutivo;
    }

    if ($action == "buscaFactura") {

        $factura = $_POST['factura'];

        $sqlEstado = "SELECT estado_pago, id_cliente FROM srvcortes_detalle WHERE numero_facturacion = $factura";
        $resEstado = mysqli_query($linkbd, $sqlEstado);
        $rowEstado = mysqli_fetch_row($resEstado);

        if ($rowEstado[0] == 'S') {

            $nombre = "";
            $documento = "";
            $codUsuario = "";
            $concepto = "";
            $valor = 0;
            $valorIntereses = 0;

            $sqlCliente = "SELECT id_tercero, cod_usuario FROM srvclientes WHERE id = $rowEstado[1]";
            $resCliente = mysqli_query($linkbd, $sqlCliente);
            $rowCliente = mysqli_fetch_row($resCliente);

            $nombre = buscaNombreTerceroConId($rowCliente[0]);
            $documento = buscaDocumentoTerceroConId($rowCliente[0]);
            $codUsuario = $rowCliente[1];

            $sqlValor = "SELECT SUM(credito), SUM(debito) FROM srvdetalles_facturacion WHERE numero_facturacion = $factura AND tipo_movimiento = '101'";
            $resValor = mysqli_query($linkbd, $sqlValor);
            $rowValor = mysqli_fetch_row($resValor);

            $valor = $rowValor[0] - $rowValor[1];
            $valorFactura = ceil ($valor / 100) * 100;

            $sqlIntereses = "SELECT SUM(credito) FROM srvdetalles_facturacion WHERE numero_facturacion = $factura AND tipo_movimiento = '101' AND id_tipo_cobro = 10";
            $resIntereses = mysqli_query($linkbd, $sqlIntereses);
            $rowIntereses = mysqli_fetch_row($resIntereses);

            $valorIntereses = $rowIntereses[0];

            $concepto = "Pago de la factura $factura del codigo de usuario $codUsuario";

            $out['nombre'] = $nombre;
            $out['documento'] = $documento;
            $out['codUsuario'] = $codUsuario;
            $out['concepto'] = $concepto;
            $out['valor'] = $valorFactura;
            $out['valorIntereses'] = $valorIntereses;
        }
        else {
            $mensaje = "";

            switch ($rowEstado[0]) {
                case 'V':
                    $mensaje = "Factura se encuentra vencida";
                break;

                case 'A':
                    $mensaje = "Factura se le realizo un acuerdo de pago";
                break;

                case 'P':
                    $mensaje = "Factura ya fue pagada";
                break;
                
                default:
                    $mensaje = "Factura no disponible";
                break;
            }

            $out['error'] = true;
            $out['mensaje'] = $mensaje;
        }
    }

    if ($action == "guardar") {

        $numFactura = $_POST['factura'];

        // $fechaComoEntero = strtotime($_POST['fecha']);      
        // $fecha = date("Y-m-d", $fechaComoEntero);

        //srv_recaudo_factura
        // $sqlInsertsp = "INSERT INTO ";

        //Saber cuanto es por cada servicio
        
        
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();