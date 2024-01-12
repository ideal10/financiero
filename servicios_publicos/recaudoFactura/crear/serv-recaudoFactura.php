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
            $clienteId = "";

            $sqlCliente = "SELECT id_tercero, cod_usuario, id FROM srvclientes WHERE id = $rowEstado[1]";
            $resCliente = mysqli_query($linkbd, $sqlCliente);
            $rowCliente = mysqli_fetch_row($resCliente);

            $clienteId = $rowCliente[2];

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

    if ($action == "guardar") {

        var_dump($_POST);
        $tipoComprobante = "30";
        $numFactura = $_POST['factura'];
        $fechaComoEntero = strtotime($_POST['fecha']);      
        $fecha = date("Y-m-d", $fechaComoEntero);
        $vigencia = date("Y", $fechaComoEntero);
        $clienteId = $_POST['clienteId'];
        $documento = $_POST['documento'];
        $medioPago = $_POST['medioPago'];
        $consecutivo = selconsecutivo('srv_recaudo_factura', 'codigo_recaudo');

        if ($medioPago == "caja") {
            $sqlCuentaCaja = "SELECT cuentacaja FROM tesoparametros";
            $resCuentaCaja = mysqli_query($linkbd,$sqlCuentaCaja);
            $rowCuentaCaja = mysqli_fetch_row($resCuentaCaja);

            $cuentaDebito = $rowCuentaCaja[0];
        }
        else if ($medioPago == "banco") {
            $cuentaDebito = $_POST['banco'];
        }

        //contabilidad
        $facturas = [];
        
        $sql = "SELECT numero_facturacion, estado_pago FROM srvcortes_detalle WHERE id_cliente = $clienteId AND numero_facturacion <= $numFactura ORDER BY numero_facturacion DESC";
        $res = mysqli_query($linkbd, $sql);
        while ($row = mysqli_fetch_row($res)) {

            if ($row[1] == "S" OR $row[1] == "V") {

                $facturas[] = $row[0];
            }
            else if ($row[1] == "P" OR $row[1] == "A" OR $row[1] == "A") {
                
                break;
            }
        }

        $cargoFijo = [];
        $consumo = [];
        $subCargoFijo = [];
        $subConsumo = [];
        $contribucion = [];
        $acuerdoPago = [];
        $saldoInicial = [];
        $interesMoratorio = [];

        foreach ($facturas as $key => $factura) {

            $sqlDet = "SELECT id_servicio, id_tipo_cobro, COALESCE(credito,0), COALESCE(debito,0), corte FROM srvdetalles_facturacion WHERE numero_facturacion = $factura ORDER BY id_tipo_cobro ASC, id_servicio ASC";
            $resDet = mysqli_query($linkbd, $sqlDet);
            while ($rowDet = mysqli_fetch_row($resDet)) {
        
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
        
                    case 10;
                        if ($factura == $numFactura) {
                            $interesMoratorio[$rowDet[0]] = (float) $rowDet[2];
                        }    
                    break;
                }
            }
        }

        for ($i=1; $i <= count($cargoFijo); $i++) { 

            //Descuento de subsidios
            $cargoFijo[$i] = $cargoFijo[$i] - $subCargoFijo[$i];
            $consumo[$i] = $consumo[$i] - $subConsumo[$i];
        }

        for ($i=1; $i <= count($cargoFijo); $i++) { 
    
            if ($cargoFijo[$i] > 0) {
                
                $sql = "SELECT cargo_fijo_u, cc, nombre FROM srvservicios WHERE id = $i";
                $res = mysqli_query($linkbd,$sql);
                $row = mysqli_fetch_row($res);
            
                $concepto = concepto_cuentasn2($row[0],'SS',10,$row[1],$fecha);
            
                for ($x=0; $x < count($concepto); $x++) 
                { 
                    if($concepto[$x][2] == 'S')
                    {
                        $cuentaCredito = $concepto[$x][0];
                    }
                }
        
                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaDebito', '$documento', '$row[1]', 'Pago del cargo fijo de $row[2]', '', $cargoFijo[$i], 0, '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
        
                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Pago del cargo fijo de $row[2]', '', 0, $cargoFijo[$i], '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
            }

            if ($consumo[$i] > 0) {

                $sql = "SELECT consumo_u, cc, nombre FROM srvservicios WHERE id = $i ";
                $res = mysqli_query($linkbd,$sql);
                $row = mysqli_fetch_row($res);

                $concepto = concepto_cuentasn2($row[0],'CL',10,$row[1],$fecha);

                for ($x=0; $x < count($concepto); $x++) 
                { 
                    if($concepto[$x][2] == 'S')
                    {
                        $cuentaCredito = $concepto[$x][0];
                    }
                }

                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaDebito', '$documento', '$row[1]', 'Pago del consumo de $row[2]', '', $consumo[$i], 0, '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
        
                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Pago del consumo de $row[2]', '', 0, $consumo[$i], '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
            }

            if ($contribucion[$i] > 0) {

                $sqlServicio = "SELECT contribucion_u, cc, nombre FROM srvservicios WHERE id = $i ";
                $resServicio = mysqli_query($linkbd,$sqlServicio);
                $rowServicio = mysqli_fetch_row($resServicio);

                $concepto = concepto_cuentasn2($rowServicio[0],'SC',10,$rowServicio[1],$fecha);

                for ($x=0; $x < count($concepto); $x++) 
                { 
                    if($concepto[$x][2] == 'S')
                    {
                        $cuentaCredito = $concepto[$x][0];
                    }
                }

                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaDebito', '$documento', '$row[1]', 'Pago de la contribuccion de $row[2]', '', $contribucion[$i], 0, '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
        
                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Pago de la contribuccion de $row[2]', '', 0, $contribucion[$i], '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
            }

            if ($acuerdoPago[$i] > 0) {

                $concepto = concepto_cuentasn2('01','AP',10,'01',$fecha);
						
                for ($x=0; $x < count($concepto); $x++) 
                { 
                    if($concepto[$x][2] == 'S')
                    {
                        $cuentaCredito = $concepto[$x][0];
                    }
                }

                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaDebito', '$documento', '$row[1]', 'Pago de acuerdo de pago de $row[2]', '', $acuerdoPago[$i], 0, '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
        
                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Pago de acuerdo de pago de $row[2]', '', 0, $acuerdoPago[$i], '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
            }

            if ($interesMoratorio[$i] > 0) {

                $sqlServicio = "SELECT interes_moratorio, cc, nombre FROM srvservicios WHERE id = $i ";
                $resServicio = mysqli_query($linkbd,$sqlServicio);
                $rowServicio = mysqli_fetch_row($resServicio);

                $concepto = concepto_cuentasn2($rowServicio[0],'SM',10,$rowServicio[1],$fecha);

                for ($x=0; $x < count($concepto); $x++) 
                { 
                    if($concepto[$x][2] == 'S')
                    {
                        $cuentaCredito = $concepto[$x][0];
                    }
                }

                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaDebito', '$documento', '$row[1]', 'Pago de interes moratorio de $row[2]', '', $interesMoratorio[$i], 0, '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
        
                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Pago de interes moratorio de $row[2]', '', 0, $interesMoratorio[$i], '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
            }

            if ($saldoInicial[$i] > 0) {

                $sql = "SELECT consumo_u, cc, nombre FROM srvservicios WHERE id = $id ";
                $res = mysqli_query($linkbd,$sql);
                $row = mysqli_fetch_row($res);

                $concepto = concepto_cuentasn2($row[0],'CL',10,$row[1],$fecha);

                for ($x=0; $x < count($concepto); $x++) 
                { 
                    if($concepto[$x][2] == 'S')
                    {
                        $cuentaCredito = $concepto[$x][0];
                    }
                }

                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaDebito', '$documento', '$row[1]', 'Pago del saldo inicial de $row[2]', '', $consumo[$i], 0, '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
        
                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Pago del saldo inicial de $row[2]', '', 0, $consumo[$i], '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
            }
        }
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();