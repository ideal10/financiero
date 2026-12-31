<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();

	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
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

    if ($action == "datosIniciales") {

        $bancos = [];
        $sqlBancos = "SELECT B.cuenta,B.tercero,B.ncuentaban,B.tipo,T.razonsocial FROM tesobancosctas B JOIN terceros T ON B.tercero = T.cedulanit WHERE B.estado = 'S'";
        $resBancos = mysqli_query($linkbd, $sqlBancos);
        while ($rowBancos = $resBancos instanceof \mysqli_result ? mysqli_fetch_row($resBancos) : null) {
            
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
        $rowEstado = $resEstado instanceof \mysqli_result ? mysqli_fetch_row($resEstado) : null;

        if ($rowEstado[0] == 'S') {

            $nombre = "";
            $documento = "";
            $codUsuario = "";
            $concepto = "";
            $valor = 0;
            $valorIntereses = 0;
            $clienteId = "";

            $sqlCliente = "SELECT id_tercero, cod_usuario, id FROM srvclientes WHERE id = $rowEstado[1]";
            $resCliente = mysqli_query($linkbd, $sqlCliente);
            $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

            $clienteId = $rowCliente[2];

            $nombre = buscaNombreTerceroConId($rowCliente[0]);
            $documento = buscaDocumentoTerceroConId($rowCliente[0]);
            $codUsuario = $rowCliente[1];

            $sqlValor = "SELECT SUM(credito), SUM(debito) FROM srvdetalles_facturacion WHERE numero_facturacion = $factura AND tipo_movimiento = '101'";
            $resValor = mysqli_query($linkbd, $sqlValor);
            $rowValor = $resValor instanceof \mysqli_result ? mysqli_fetch_row($resValor) : null;

            $valor = $rowValor[0] - $rowValor[1];
            $valorFactura = ceil ($valor / 100) * 100;

            $sqlIntereses = "SELECT SUM(credito) FROM srvdetalles_facturacion WHERE numero_facturacion = $factura AND tipo_movimiento = '101' AND id_tipo_cobro = 10";
            $resIntereses = mysqli_query($linkbd, $sqlIntereses);
            $rowIntereses = $resIntereses instanceof \mysqli_result ? mysqli_fetch_row($resIntereses) : null;

            $valorIntereses = $rowIntereses[0];

            $concepto = "Pago de la factura $factura del codigo de usuario $codUsuario";

            $out['nombre'] = $nombre;
            $out['documento'] = $documento;
            $out['codUsuario'] = $codUsuario;
            $out['concepto'] = $concepto;
            $out['valor'] = $valorFactura;
            $out['valorIntereses'] = $valorIntereses;
            $out['clienteId'] = $clienteId;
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

    if ($action == "buscaRecaudo") {
        
        if (!empty($_SESSION)){
            $consec = $_GET["consec"];

            $sqlRec = "SELECT cod_usuario, fecha_recaudo, numero_factura, valor_pago, estado FROM srv_recaudo_factura WHERE codigo_recaudo = $consec";
            $rowRec = ($legacyQueryResult = mysqli_query($linkbd, $sqlRec)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            $fecha = $rowRec['fecha_recaudo'];
            $cedula = $_SESSION['cedulausu'];

            $sql_bloqueo = "SELECT COUNT(*) AS valor FROM dominios dom WHERE dom.nombre_dominio = 'PERMISO_MODIFICA_DOC' AND dom.valor_final <= '$fecha' AND dom.valor_inicial = '$cedula'";
            $request = ($legacyQueryResult = mysqli_query($linkbd, $sql_bloqueo)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            if ($request["valor"] >= 1) {$resp = true;} else {$resp = false;}


            if ($rowRec["estado"] == "REVERSADO") {
                $out["estado"] = "N";
            }
            else if ($rowRec["estado"] == "ACTIVO") {                
                if ($resp) {
                    $out["estado"] = "S";
                    $out["codUsu"] = $rowRec["cod_usuario"];
                    $out["numFactura"] = $rowRec["numero_factura"];
                    $out["valor"] = $rowRec["valor_pago"];
                } else {
                    $out['estado'] = "C";
                }
            }
        }
    }

    if ($action == "anular") {

        $consecRec = $_POST["consecutivo"];
        $numFactura = $_POST["numFactura"];
        $usuario = $_SESSION["usuario"];
        $cedula = $_SESSION["cedulausu"];
        $ip = getRealIP();
        $hoy = date("Y-m-d H:i:s");
        
        //Anular en contabilidad: through VoucherStore, in one transaction with the payment's own reversal
        $linkbd->begin_transaction();
        $annulment = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(new \Modules\Contabilidad\Comprobante\ComprobanteKey(30, (int) $consecRec), $linkbd, (string) $cedula);
        if (! $annulment['status']) {
            $linkbd->rollback();
            $out["insertaBien"] = false;
            $out["msg"] = $annulment['msg'];
            header("Content-type: application/json");
            echo json_encode($out);
            die();
        }

        //Anular en srv
        $sqlSrv = "UPDATE srv_recaudo_factura SET estado = 'REVERSADO' WHERE codigo_recaudo = $consecRec";
        mysqli_query($linkbd, $sqlSrv);

        //habilitar de nuevo factura para pago
        $sqlDet = "UPDATE srvcortes_detalle SET estado_pago = 'S' WHERE numero_facturacion = $numFactura";
        mysqli_query($linkbd, $sqlDet);

        //auditoria
        $sqlAuditoria = "INSERT INTO srv_auditoria (id_srv_funciones, accion, cedula, usuario, ip, fecha_hora, consecutivo) VALUES (4, 'Anular', '$cedula', '$usuario', '$ip', '$hoy', $consecRec)";
        mysqli_query($linkbd, $sqlAuditoria);
        $linkbd->commit();

        $out["insertaBien"] = true;
    }

    if ($action == "guardar") {
        if(!empty($_SESSION)){
            
            $fec = explode("/", $_POST['fecha']);
            $fecha = $fec[2].'-'.$fec[1].'-'.$fec[0];
            $usuario = $_SESSION['usuario'];
            $cedula = $_SESSION['cedulausu'];
            $sql = "SELECT count(*) as valor FROM dominios dom  
            WHERE dom.nombre_dominio = 'PERMISO_MODIFICA_DOC'  AND dom.valor_final <= '$fecha'  AND dom.valor_inicial =  '$cedula'";
            $request = (($legacyQueryResult = mysqli_query($linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['valor'];
            if($request >= 1){
                $tipoComprobante = "30";
                $numFactura = $_POST['factura'];
                $vigencia = $fec[2];
                $clienteId = $_POST['clienteId'];
                $documento = $_POST['documento'];
                $codUsuario = $_POST['codUsuario'];
                $nombre = $_POST['nombre'];
                $medioPago = $_POST['medioPago'];
                $valorFactura = $_POST['valorFactura'];
                $valorPago = $_POST['valorPago'];
                $porcentajeDescuento = $_POST['porcentaje'];
                $concepto = $_POST['concepto'];
                $valorSubtotal = $valorTotal = 0;
                
                //valida que ese número de factura no tenga ningun registro activo en la tabla
                $sql = "SELECT count(*) as valor FROM srv_recaudo_factura WHERE numero_factura = $numFactura AND estado = 'ACTIVO'";
                $numRegistros = ($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

                if ($numRegistros["valor"] == 0) {
                    if ($medioPago == "caja") {
                        $sqlCuentaCaja = "SELECT cuentacaja FROM tesoparametros";
                        $resCuentaCaja = mysqli_query($linkbd,$sqlCuentaCaja);
                        $rowCuentaCaja = $resCuentaCaja instanceof \mysqli_result ? mysqli_fetch_row($resCuentaCaja) : null;
            
                        $cuentaDebito = $rowCuentaCaja[0];
                    }
                    else if ($medioPago == "banco") {
                        $cuentaDebito = $_POST['banco'];
                    }
            
                    //contabilidad
                    $facturas = [];
                    
                    $sql = "SELECT numero_facturacion, estado_pago FROM srvcortes_detalle WHERE id_cliente = $clienteId AND numero_facturacion <= $numFactura ORDER BY numero_facturacion DESC";
                    $res = mysqli_query($linkbd, $sql);
                    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
            
                        if ($row[1] == "S" OR $row[1] == "V") {
            
                            $facturas[] = $row[0];
                        }
                        else if ($row[1] == "P" OR $row[1] == "A" OR $row[1] == "R") {
                            
                            break;
                        }
                    }
            
                    $cargoFijo = $consumo = $subCargoFijo = $subConsumo = $contribucion = $acuerdoPago = $saldoInicial = $interesMoratorio = $desincentivo = [];
    
                    foreach ($facturas as $key => $factura) {
            
                        $sqlDet = "SELECT id_servicio, id_tipo_cobro, COALESCE(credito,0), COALESCE(debito,0), corte FROM srvdetalles_facturacion WHERE numero_facturacion = $factura AND (credito > 0 OR debito > 0) ORDER BY id_tipo_cobro ASC, id_servicio ASC";
                        $resDet = mysqli_query($linkbd, $sqlDet);
                        while ($rowDet = $resDet instanceof \mysqli_result ? mysqli_fetch_row($resDet) : null) {
                    
                            switch ($rowDet[1]) {
                                case 1:
                                    $cargoFijo[$rowDet[0]] += $rowDet[2];
                                break;
                                
                                case 2:
                                    $consumo[$rowDet[0]] += $rowDet[2];
                                break;
                    
                                case 3:
                                    $subCargoFijo[$rowDet[0]] += $rowDet[3];
                                break;
                    
                                case 4:
                                    $subConsumo[$rowDet[0]] += $rowDet[3];
                                break;
                    
                                case 5:
                                    $contribucion[$rowDet[0]] += $rowDet[2];
                                break;
                    
                                case 7:
                                    $acuerdoPago[$rowDet[0]] += $rowDet[2];
                                break;
            
                                case 8:
                                    //Saldos iniciales
                                    if ($rowDet[4] == 1) {
                                        
                                        $saldoInicial[$rowDet[0]] = (float) $rowDet[2];
                                    }
                                break;
                    
                                case 10:
                                    if ($factura == $numFactura) {
                                        $interesMoratorio[$rowDet[0]] = (float) $rowDet[2];
                                    }    
                                break;
    
                                case 12:
                                    $desincentivo[$rowDet[0]] += $rowDet[2];
                                break;
                            }
                        }
                    }
            
                    for ($i=1; $i <= count($cargoFijo); $i++) { 
            
                        //Descuento de subsidios
                        $cargoFijo[$i] = $cargoFijo[$i] - $subCargoFijo[$i];
                        $consumo[$i] = $consumo[$i] - $subConsumo[$i];
                    }
            
                    $consecutivo = selconsecutivo('srv_recaudo_factura', 'codigo_recaudo');

                    /* The payment and its voucher (type 30, same number) are saved together: a voucher refused by VoucherStore rolls the payment back. */
                    $linkbd->begin_transaction();
                    $voucherLines = [];

                    $sqlRecaudoFactura = "INSERT INTO srv_recaudo_factura (codigo_recaudo, id_cliente, cod_usuario, suscriptor, documento, numero_factura, fecha_recaudo, medio_pago, numero_cuenta, concepto, valor_pago, usuario, estado, descuento_intereses) VALUES ($consecutivo, $clienteId, '$codUsuario', '$nombre', '$documento', $numFactura, '$fecha', '$medioPago', '$cuentaDebito', '$concepto', $valorPago, '$usuario', 'ACTIVO', '$porcentajeDescuento')";
                    mysqli_query($linkbd, $sqlRecaudoFactura);
            
                    $sqlUpdate = "UPDATE srvcortes_detalle SET estado_pago = 'P' WHERE numero_facturacion = $numFactura";
                    mysqli_query($linkbd, $sqlUpdate);
            
                    $voucherConcept = "Pago de la factura numero $factura";

                    for ($i=1; $i <= count($cargoFijo); $i++) { 
    
                        $cargoFijo[$i] = round($cargoFijo[$i], 2);
                        $consumo[$i] = round($consumo[$i], 2);
                        $contribucion[$i] = round($contribucion[$i], 2);
                        $acuerdoPago[$i] = round($acuerdoPago[$i], 2);
                        $interesMoratorio[$i] = round($interesMoratorio[$i], 2);
                        $saldoInicial[$i] = round($saldoInicial[$i], 2);
                        $desincentivo[$i] = round($desincentivo[$i], 2);
    
                        if ($cargoFijo[$i] > 0) {
                            
                            $sql = "SELECT cargo_fijo_u, cc, nombre FROM srvservicios WHERE id = $i";
                            $res = mysqli_query($linkbd,$sql);
                            $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
                        
                            $concepto = concepto_cuentasn2($row[0],'SS',10,$row[1],$fecha);
                        
                            for ($x=0; $x < count(is_countable($concepto) ? $concepto : (array) $concepto); $x++) 
                            { 
                                if($concepto[$x][2] == 'S')
                                {
                                    $cuentaCredito = $concepto[$x][0];
                                }
                            }
                    
                            $voucherLines[] = ["$cuentaDebito", "$documento", "$row[1]", "Pago del cargo fijo de $row[2]", (float) $cargoFijo[$i], (float) 0];
                    
                            $voucherLines[] = ["$cuentaCredito", "$documento", "$row[1]", "Pago del cargo fijo de $row[2]", (float) 0, (float) $cargoFijo[$i]];
                        }
            
                        if ($consumo[$i] > 0) {
            
                            $sql = "SELECT consumo_u, cc, nombre FROM srvservicios WHERE id = $i ";
                            $res = mysqli_query($linkbd,$sql);
                            $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
            
                            $concepto = concepto_cuentasn2($row[0],'CL',10,$row[1],$fecha);
            
                            for ($x=0; $x < count(is_countable($concepto) ? $concepto : (array) $concepto); $x++) 
                            { 
                                if($concepto[$x][2] == 'S')
                                {
                                    $cuentaCredito = $concepto[$x][0];
                                }
                            }
            
                            $voucherLines[] = ["$cuentaDebito", "$documento", "$row[1]", "Pago del consumo de $row[2]", (float) $consumo[$i], (float) 0];
                    
                            $voucherLines[] = ["$cuentaCredito", "$documento", "$row[1]", "Pago del consumo de $row[2]", (float) 0, (float) $consumo[$i]];
                        }
            
                        if ($contribucion[$i] > 0) {
            
                            $sqlServicio = "SELECT contribucion_u, cc, nombre FROM srvservicios WHERE id = $i ";
                            $resServicio = mysqli_query($linkbd,$sqlServicio);
                            $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;
            
                            $concepto = concepto_cuentasn2($rowServicio[0],'SC',10,$rowServicio[1],$fecha);
            
                            for ($x=0; $x < count(is_countable($concepto) ? $concepto : (array) $concepto); $x++) 
                            { 
                                if($concepto[$x][2] == 'S')
                                {
                                    $cuentaCredito = $concepto[$x][0];
                                }
                            }
            
                            $voucherLines[] = ["$cuentaDebito", "$documento", "$row[1]", "Pago de la contribuccion de $row[2]", (float) $contribucion[$i], (float) 0];
                    
                            $voucherLines[] = ["$cuentaCredito", "$documento", "$row[1]", "Pago de la contribuccion de $row[2]", (float) 0, (float) $contribucion[$i]];
                        }
            
                        if ($acuerdoPago[$i] > 0) {
                            $sqlServicio = "SELECT acuerdo_pago, cc, nombre FROM srvservicios WHERE id = $i ";
                            $resServicio = mysqli_query($linkbd,$sqlServicio);
                            $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;
    
                            $concepto = concepto_cuentasn2($row[0],'AP',10,$row[1],$fecha);
                                    
                            for ($x=0; $x < count(is_countable($concepto) ? $concepto : (array) $concepto); $x++) 
                            { 
                                if($concepto[$x][2] == 'S')
                                {
                                    $cuentaCredito = $concepto[$x][0];
                                }
                            }
            
                            $voucherLines[] = ["$cuentaDebito", "$documento", "$row[1]", "Pago de acuerdo de pago de $row[2]", (float) $acuerdoPago[$i], (float) 0];
                    
                            $voucherLines[] = ["$cuentaCredito", "$documento", "$row[1]", "Pago de acuerdo de pago de $row[2]", (float) 0, (float) $acuerdoPago[$i]];
                        }
            
                        if ($interesMoratorio[$i] > 0) {
            
                            if ($porcentajeDescuento != "") {
                            
                                $porcentaje = $descuento = 0;
                                $porcentaje = $porcentajeDescuento / 100;
                                $descuento = $interesMoratorio[$i] * $porcentaje;
                                $interesMoratorio[$i] = $interesMoratorio[$i] - $descuento;
                            }   
            
                            $sqlServicio = "SELECT interes_moratorio, cc, nombre FROM srvservicios WHERE id = $i ";
                            $resServicio = mysqli_query($linkbd,$sqlServicio);
                            $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;
            
                            $concepto = concepto_cuentasn2($rowServicio[0],'SM',10,$rowServicio[1],$fecha);
            
                            for ($x=0; $x < count(is_countable($concepto) ? $concepto : (array) $concepto); $x++) 
                            { 
                                if($concepto[$x][3] == 'S' and $concepto[$x][2] == 'N') {
                                    $cuentaCuatro = $concepto[$x][0];
                                }
                                if ($concepto[$x][3] == 'N' and $concepto[$x][2] == 'S') {
                                    $cuentaCredito = $concepto[$x][0];
                                }
                            }
            
                            //Liquidación de intereses
                            $voucherLines[] = ["$cuentaCredito", "$documento", "$row[1]", "Liquido interes moratorio de $row[2]", (float) $interesMoratorio[$i], (float) 0];
                    
                            $voucherLines[] = ["$cuentaCuatro", "$documento", "$row[1]", "Liquido interes moratorio de $row[2]", (float) 0, (float) $interesMoratorio[$i]];
            
                            //Pago de intereses
                            $voucherLines[] = ["$cuentaDebito", "$documento", "$row[1]", "Pago de interes moratorio de $row[2]", (float) $interesMoratorio[$i], (float) 0];
                    
                            $voucherLines[] = ["$cuentaCredito", "$documento", "$row[1]", "Pago de interes moratorio de $row[2]", (float) 0, (float) $interesMoratorio[$i]];
                        }
            
                        if ($saldoInicial[$i] > 0) {
            
                            $sql = "SELECT consumo_u, cc, nombre FROM srvservicios WHERE id = $i ";
                            $res = mysqli_query($linkbd,$sql);
                            $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
            
                            $concepto = concepto_cuentasn2($row[0],'CL',10,$row[1],$fecha);
            
                            for ($x=0; $x < count(is_countable($concepto) ? $concepto : (array) $concepto); $x++) 
                            { 
                                if($concepto[$x][2] == 'S')
                                {
                                    $cuentaCredito = $concepto[$x][0];
                                }
                            }
            
                            $voucherLines[] = ["$cuentaDebito", "$documento", "$row[1]", "Pago del saldo inicial de $row[2]", (float) $saldoInicial[$i], (float) 0];
                    
                            $voucherLines[] = ["$cuentaCredito", "$documento", "$row[1]", "Pago del saldo inicial de $row[2]", (float) 0, (float) $saldoInicial[$i]];
                        }
    
                        if ($desincentivo[$i] > 0) {
    
                            $sql = "SELECT consumo_u, cc, nombre FROM srvservicios WHERE id = $i ";
                            $res = mysqli_query($linkbd,$sql);
                            $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
            
                            $concepto = concepto_cuentasn2($row[0],'CL',10,$row[1],$fecha);
            
                            for ($x=0; $x < count(is_countable($concepto) ? $concepto : (array) $concepto); $x++) 
                            { 
                                if($concepto[$x][2] == 'S')
                                {
                                    $cuentaCredito = $concepto[$x][0];
                                }
                            }
            
                            $voucherLines[] = ["$cuentaDebito", "$documento", "$row[1]", "Pago del desincentivo de $row[2]", (float) $consumo[$i], (float) 0];
                    
                            $voucherLines[] = ["$cuentaCredito", "$documento", "$row[1]", "Pago del desincentivo de $row[2]", (float) 0, (float) $consumo[$i]];
                        }
            
                        $valorServicio = 0;
                        $valorServicio = $cargoFijo[$i] + $consumo[$i] + $contribucion[$i] + $acuerdoPago[$i] + $interesMoratorio[$i] + $saldoInicial[$i] + $desincentivo[$i];
                        $valorServicio = ceil($valorServicio / 100);
                        $valorServicio = $valorServicio * 100;  
                        $valorTotal += $valorServicio;
                        if ($valorTotal > $valorPago) $valorServicio = $valorPago - $valorSubtotal;
    
                        $sqlServicio = "SELECT cuenta, fuente, productoservicio, seccion_presupuestal FROM srvservicios WHERE id = $i";
                        $rowServicio = ($legacyQueryResult = mysqli_query($linkbd, $sqlServicio)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
            
                        $sqlRecaudoPresupuesto = "INSERT INTO srv_recaudo_factura_ppto (codigo_recaudo, id_servicio, valor, vigencia, cuenta, fuente, producto_servicio, seccion_presupuestal, medio_pago, vigencia_gasto) VALUES ($consecutivo, $i, $valorServicio, '$vigencia', '$rowServicio[0]', '$rowServicio[1]', '$rowServicio[2]', '$rowServicio[3]', 'CSF', '1')";
                        mysqli_query($linkbd, $sqlRecaudoPresupuesto);
    
                        $valorSubtotal += $valorServicio;
                    }
            
                    //Diferencia encontrada en valor
                    $rowSum = [0];
                    foreach ($voucherLines as $voucherLine) {
                        if (substr((string) $voucherLine[0], 0, 2) === '11') {
                            $rowSum[0] += $voucherLine[4];
                        }
                    }
            
                    $diferencia = $valorUnitario = $subTotal = $unit = 0;
                    $diferencia = $valorPago - $rowSum[0];
                    $diferencia = round($diferencia, 2);
            
                    $sqlServiciosAsignados = "SELECT id_servicio AS servicioId FROM srvasignacion_servicio WHERE id_clientes = $clienteId AND cargo_fijo = 'S' ORDER BY id_servicio";
                    $resServiciosAsignados = mysqli_query($linkbd, $sqlServiciosAsignados);
    
                    $i = 1;
            
                    while ($rowServiciosAsignados = $resServiciosAsignados instanceof \mysqli_result ? mysqli_fetch_row($resServiciosAsignados) : null) {
                                
                        $sql = "SELECT cargo_fijo_u, cc, nombre, cuenta, fuente, productoservicio, seccion_presupuestal FROM srvservicios WHERE id = $rowServiciosAsignados[0]";
                        $res = mysqli_query($linkbd,$sql);
                        $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
                    
                        if ($i == 1) {
                            $concepto = concepto_cuentasn2($row[0],'SS',10,$row[1],$fecha);
                    
                            for ($x=0; $x < count(is_countable($concepto) ? $concepto : (array) $concepto); $x++) { 
                                if($concepto[$x][2] == 'S') {
                                    $cuentaCredito = $concepto[$x][0];
                                }
                            }   
    
                            if ($diferencia > 0) {
                                $voucherLines[] = ["$cuentaDebito", "$documento", "$row[1]", "Ajuste al valor", (float) $diferencia, (float) 0];
                    
                                $voucherLines[] = ["$cuentaCredito", "$documento", "$row[1]", "Ajuste al valor", (float) 0, (float) $diferencia];
                            }
                            else {
                                $diferencia = abs($diferencia);
                
                                /* Takes the difference off the largest debit and the largest credit line of the cost center. */
                                $debitIndex = $creditIndex = null;
                                foreach ($voucherLines as $lineIndex => $voucherLine) {
                                    if ((string) $voucherLine[2] !== (string) $row[1]) {
                                        continue;
                                    }
                                    if ($debitIndex === null || $voucherLine[4] > $voucherLines[$debitIndex][4]) {
                                        $debitIndex = $lineIndex;
                                    }
                                    if ($creditIndex === null || $voucherLine[5] > $voucherLines[$creditIndex][5]) {
                                        $creditIndex = $lineIndex;
                                    }
                                }
                                if ($debitIndex !== null) {
                                    $voucherLines[$debitIndex][4] -= $diferencia;
                                }
                                if ($creditIndex !== null) {
                                    $voucherLines[$creditIndex][5] -= $diferencia;
                                }
                            }
                        }
    
                        $i++;
                    }
            
                    $usuario = $_SESSION["usuario"];
                    $cedula = $_SESSION["cedulausu"];
                    $ip = getRealIP();
                    $hoy = date("Y-m-d H:i:s");
    
                    $sqlAuditoria = "INSERT INTO srv_auditoria (id_srv_funciones, accion, cedula, usuario, ip, fecha_hora, consecutivo) VALUES (4, 'Crear', '$cedula', '$usuario', '$ip', '$hoy', $consecutivo)";
                    mysqli_query($linkbd, $sqlAuditoria);

                    try {
                        /* A payment without accounting lines gets no voucher, as the store refuses an empty one. */
                        if ($voucherLines !== []) {
                        (new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd))->create(
                            (int) $tipoComprobante,
                            (int) $consecutivo,
                            $fecha,
                            $voucherConcept,
                            array_map(static fn (array $line): \Modules\Contabilidad\Comprobante\ComprobanteLine => \Modules\Contabilidad\Comprobante\ComprobanteLine::of(...$line), $voucherLines),
                            \Modules\Contabilidad\Comprobante\CabeceraTotals::Zero,
                            \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) $cedula),
                        );
                        }
                        $linkbd->commit();
                        $out['insertaBien'] = true;
                    } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                        $linkbd->rollback();
                        $out['insertaBien'] = false;
                        $out['msg'] = $e->getMessage();
                    }
                    
                }
        
            }

        }
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();