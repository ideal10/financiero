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

    if ($action == "getData") {
        //consecutivo
        $consecutivo = selconsecutivo("srv_acuerdo_cab", "codigo_acuerdo");

        //bancos
        $bancos = [];
        $sqlBancos = "SELECT B.cuenta AS cuentaContable, B.ncuentaban AS cuentaBancaria, B.tipo AS tipo, T.razonsocial AS nombre FROM tesobancosctas B JOIN terceros T ON B.tercero = T.cedulanit";
        $bancos = mysqli_fetch_all(mysqli_query($linkbd, $sqlBancos), MYSQLI_ASSOC);

        $out["consecutivo"] = $consecutivo;
        $out["bancos"] = $bancos;
    }

    if ($action == "dataFactura") {
        if(!empty($_SESSION)) {
            if(!empty($_POST['numFactura'])){
                $factura = $_POST['numFactura'];
                
                $sqlDataFactura = "SELECT id_cliente AS clienteId, estado_pago FROM srvcortes_detalle WHERE numero_facturacion = $factura";
                $rowDataFactura = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlDataFactura));

                if ($rowDataFactura["estado_pago"] == 'S') {
                    
                    $sqlCliente = "SELECT id_tercero AS terceroId, cod_usuario AS codUsuario FROM srvclientes WHERE id = $rowDataFactura[clienteId] AND estado = 'S'";
                    $rowCliente = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlCliente));

                    $valorFactura = searchValueFacturaTotal($factura);
                    $documento = buscaDocumentoTerceroConId($rowCliente["terceroId"]);
                    $name = buscaNombreTerceroConId($rowCliente["terceroId"]);
                    $codUsuario = $rowCliente["codUsuario"];

                    $dataUsuario["codUsuario"] = $codUsuario;
                    $dataUsuario["documento"] = $documento;
                    $dataUsuario["name"] = $name;
                    $dataUsuario["valorFactura"] = $valorFactura;

                    $out["dataUsuario"] = $dataUsuario;
                    $out["error"] = false;
                }
                else {
                    switch ($rowDataFactura["estado_pago"]) {
                        case 'V':
                            $msgError = "Número de factura se encuentra vencida";
                        break;

                        case 'A':
                            $msgError = "Número de factura ya tiene un acuerdo de pago";
                        break;

                        case 'R':
                            $msgError = "Número de factura fue reversada";
                        break;

                        case 'P':
                            $msgError = "Número de factura ya tiene pago registrado";
                        break;

                        case 'PC':
                            $msgError = "Número de factura fue prescrita";
                        break;
                        
                        default:
                            $msgError = "Error, no es posible usar esta factura para acuerdo de pago";
                        break;
                    }

                    $out["error"] = true;
                    $out["msgError"] = $msgError;
                }
            }
        }
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();