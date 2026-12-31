<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = ['error' => false];

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }
    
    if ($action == "habilitar") {
        $factura = $_GET['id'];

        $sqlPago = "SELECT * FROM srv_recaudo_factura WHERE numero_factura = $factura AND estado = 'ACTIVO'";
        $resPago = mysqli_query($linkbd, $sqlPago);
        $cantPago = $resPago instanceof \mysqli_result ? mysqli_num_rows($resPago) : null;

        $sqlAcuerdo = "SELECT * FROM srv_acuerdo_cab WHERE codigo_factura = $factura AND estado != 'Reversado'";
        $resAcuerdo = mysqli_query($linkbd, $sqlAcuerdo);
        $cantAcuerdo = $resAcuerdo instanceof \mysqli_result ? mysqli_num_rows($resAcuerdo) : null;

        $sqlCorteDet = "SELECT id_corte, estado_pago, id_cliente FROM srvcortes_detalle WHERE numero_facturacion = $factura";
        $rowCorteDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorteDet)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

        $clienteId = $rowCorteDet["id_cliente"];

        $sqlEstadoPendiente = "SELECT COUNT(*) as total FROM srvcortes_detalle WHERE id_cliente = $clienteId AND estado_pago = 'S'";
        $rowEstadoPendiente = ($legacyQueryResult = mysqli_query($linkbd, $sqlEstadoPendiente)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

        $totalFacturasPendientes = $rowEstadoPendiente["total"];

        if ($totalFacturasPendientes <= 1) {
            if ($rowCorteDet["estado_pago"] == 'V') {
                if ($cantPago == 0) {
    
                    if ($cantAcuerdo == 0) {
    
                        $sqlHabilita = "UPDATE srvcortes_detalle SET estado_pago = 'S' WHERE numero_facturacion = $factura";
                        mysqli_query($linkbd, $sqlHabilita);
    
                        $usuario = $_SESSION["usuario"];
                        $cedula = $_SESSION["cedulausu"];
                        $ip = getRealIP();
                        $hoy = date("Y-m-d H:i:s");
    
                        $sqlAuditoria = "INSERT INTO srv_auditoria (id_srv_funciones, accion, cedula, usuario, ip, fecha_hora, consecutivo) VALUES (7, 'Cambia estado', '$cedula', '$usuario', '$ip', '$hoy', $factura)";   
                        mysqli_query($linkbd, $sqlAuditoria);
    
                        //ok
                        $out["status"] = "100";
                    } 
                    else {
                        //se encuentran acuerdos registrados a esta factura
                        $out["status"] = "104";
                    }
                }
                else {
                    //se encuentran pagos registrados ya a esta factura
                    $out["status"] = "103";
                }
            }
            else {
                //error la factura no se encuentra en estado vencido
                $out["status"] = "102";
            }
        } else {
            /* Mas de dos facturas pendientes de pago */
            $out["status"] = "101";
        }
    }

    if ($action == "eliminar") {

        $factura = $_GET['id'];

        $sqlCorteDet = "SELECT id_cliente, estado_pago, id_corte FROM srvcortes_detalle WHERE numero_facturacion = $factura";
        $rowCorteDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorteDet)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

        $corteAnt = $rowCorteDet["id_corte"] - 1;

        $sqlFacturaAnterior = "SELECT estado_pago AS estadoPagoAnterior FROM srvcortes_detalle WHERE id_cliente = $rowCorteDet[id_cliente] AND id_corte = $corteAnt AND estado_pago NOT IN ('PC', 'N', 'R')";
        $rowFacturaAnterior = ($legacyQueryResult = mysqli_query($linkbd, $sqlFacturaAnterior)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

        $sqlPago = "SELECT * FROM srv_recaudo_factura WHERE numero_factura = $factura AND estado = 'ACTIVO'";
        $resPago = mysqli_query($linkbd, $sqlPago);
        $cantPago = $resPago instanceof \mysqli_result ? mysqli_num_rows($resPago) : null;

        $sqlAcuerdo = "SELECT * FROM srv_acuerdo_cab WHERE codigo_factura = $factura AND estado != 'Reversado'";
        $resAcuerdo = mysqli_query($linkbd, $sqlAcuerdo);
        $cantAcuerdo = $resAcuerdo instanceof \mysqli_result ? mysqli_num_rows($resAcuerdo) : null;

        if ($rowCorteDet["estado_pago"] != "P" || $rowCorteDet["estado_pago"] == "A" || $rowCorteDet["estado_pago"] == "N" || $rowCorteDet["estado_pago"] == "R") {

            if ($rowFacturaAnterior["estadoPagoAnterior"] == "P") {

                if ($cantPago == 0) {

                    if ($cantAcuerdo == 0) {

                        //para borrar la deuda y los intereses de una factura deben verse afectadas dos tablas, la primera srvdetalles_facturacion donde los tipos de cobro 8 que es de deuda y tipo de cobro 10 que es de intereses se deben colocar en 0 el valor en credito
                        $sqlDetallesUpdate = "UPDATE srvdetalles_facturacion SET credito = 0 WHERE numero_facturacion = $factura AND tipo_movimiento = '101' AND (id_tipo_cobro = 8 OR id_tipo_cobro = 10)";
                        mysqli_query($linkbd, $sqlDetallesUpdate);

                        //la otra tabla a afectar es la srvfacturas donde ahí afectaremos los campos deuda_anterior y interes_mora donde los dejaremos en 0 cuando sea el numero de factura indicada
                        $sqlFacturas = "UPDATE srvfacturas SET deuda_anterior = 0, interes_mora = 0 WHERE num_factura = $factura";
                        mysqli_query($linkbd, $sqlFacturas);

                        $usuario = $_SESSION["usuario"];
                        $cedula = $_SESSION["cedulausu"];
                        $ip = getRealIP();
                        $hoy = date("Y-m-d H:i:s");

                        $sqlAuditoria = "INSERT INTO srv_auditoria (id_srv_funciones, accion, cedula, usuario, ip, fecha_hora, consecutivo) VALUES (7, 'Elimina deuda', '$cedula', '$usuario', '$ip', '$hoy', $factura)";
                        mysqli_query($linkbd, $sqlAuditoria);

                        $out["status"] = "100";
                    }
                    else {
                        //Se encuentran acuerdos de pago registrados a esta factura
                        $out["status"] = "104";
                    }
                }
                else {
                    //se encuentran pagos registrados de esta factura y no deberia tener pagos ya
                    $out["status"] = "103";    
                }
            }
            else {
                //la factura anterior no esta paga y no se le pueda quitar la deuda a esta factura
                $out["status"] = "102";    
            }
        }
        else {
            //estado de pago no esta pendiente de pago
            $out["status"] = "101";
        }
    }

    if ($action == "recalcular") {
        $factura = $_GET['id'];

        $sqlCorte = "SELECT estado_pago, id_cliente, id_corte FROM srvcortes_detalle WHERE numero_facturacion = $factura";
        $rowCorte = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorte)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

        $estadoFactura = $rowCorte["estado_pago"];
        $clienteId = $rowCorte["id_cliente"];
        $corteId = $rowCorte["id_corte"];

        if ($estadoFactura == 'V' || $estadoFactura == 'S') {
            $sqlFacturaAnt = "SELECT numero_facturacion, estado_pago FROM srvcortes_detalle WHERE id_corte = $corteId - 1 AND id_cliente = $clienteId";
            $rowFacturaAnt = ($legacyQueryResult = mysqli_query($linkbd, $sqlFacturaAnt)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            $facturaAnterior = $rowFacturaAnt["numero_facturacion"];
            $estadoFacturaAnterior = $rowFacturaAnt["estado_pago"];

            if ($estadoFacturaAnterior == 'V') {
                $sqlParametros = "SELECT porcentaje FROM srvparametros WHERE id = 1";
                $rowParametros = ($legacyQueryResult = mysqli_query($linkbd, $sqlParametros)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
                $porcentajeIntereses = $rowParametros["porcentaje"] / 10;

                for ($i=1; $i <= 3; $i++) { 
                    $deuda = round(consultaValorServicio($facturaAnterior, $i), 2);
                    $intereses = round(($deuda * $porcentajeIntereses) + consultaValorInteres($facturaAnterior, $i), 2);
                    $sqlUpdateFactura = "UPDATE srvfacturas SET deuda_anterior = $deuda, interes_mora = $intereses WHERE num_factura = $factura AND id_servicio = $i";
                    mysqli_query($linkbd, $sqlUpdateFactura);
                    $sqlUpdateDetalle = "UPDATE srvdetalles_facturacion SET credito = $deuda WHERE numero_facturacion = $factura AND id_servicio = $i AND id_tipo_cobro = 8";
                    mysqli_query($linkbd, $sqlUpdateDetalle);
                    $sqlUpdateDetalle = "UPDATE srvdetalles_facturacion SET credito = $intereses WHERE numero_facturacion = $factura AND id_servicio = $i AND id_tipo_cobro = 10";
                    mysqli_query($linkbd, $sqlUpdateDetalle);
                }
                
                $out["status"] = "100";
            } else {
                /* Estado factura anterior distinto a vencida */
                $out["status"] = "102";
            }
        } else {
            /* Estado factura distinto a vencido y pendiente de pago */
            $out["status"] = "101";
        }
    }

    if ($action == "vencer_factura") 
    {
        $factura = $_GET['id'];

        $sqlCorteDet = "SELECT estado_pago FROM srvcortes_detalle WHERE numero_facturacion = $factura";
        $rowCorteDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorteDet)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $estadoFactura = $rowCorteDet['estado_pago'];

        if ($estadoFactura == "S") {
            $sqlUpdate = "UPDATE srvcortes_detalle SET estado_pago = 'V' WHERE numero_facturacion = $factura";
            mysqli_query($linkbd, $sqlUpdate);

            $out["status"] = "100";
        } else {
            /* Estado de factura distinta a pendiente de pago */
            $out["status"] = "101";
        }
    }

    if ($action == "anular_factura") 
    {
        $factura = $_GET['id'];
        $corteActivo = buscaCorteActivo();

        $sqlCorteDet = "SELECT estado_pago, id_corte FROM srvcortes_detalle WHERE numero_facturacion = $factura";
        $rowCorteDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorteDet)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $corteFactura = $rowCorteDet['id_corte'];
        $estadoFactura = $rowCorteDet['estado_pago'];

        $sqlDeuda = "SELECT SUM(deuda_anterior) AS total_deuda FROM srvfacturas WHERE num_factura = $factura";
        $rowCorte = ($legacyQueryResult = mysqli_query($linkbd, $sqlDeuda)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $deudaFactura = $rowCorte['total_deuda'];

        if ($estadoFactura == "S") {
            if ($corteFactura == $corteActivo) {

                if ($deudaFactura == 0) {
                    $sqlUpdate = "UPDATE srvcortes_detalle SET estado_pago = 'N' WHERE numero_facturacion = $factura";
                    mysqli_query($linkbd, $sqlUpdate);
        
                    $out["status"] = "100";
                } else {
                    /* No se puede anular la factura porque tiene deuda */
                    $out["status"] = "103";    
                }
            } else {
                /* Periodo liquidado de la factura no se encuentra activo */
                $out["status"] = "102";
            }
        } else {
            /* Estado de factura distinta a pendiente de pago */
            $out["status"] = "101";
        }
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();