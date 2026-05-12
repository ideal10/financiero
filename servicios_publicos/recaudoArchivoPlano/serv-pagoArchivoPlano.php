<?php

	require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../funcionesSP.inc.php';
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

    function insertCont($numFactura, $clienteId, $cuentaDebito, $fecha, $documento, $vigencia, $valorPago, $consecutivo) {
        $linkbd = conectar_v7();
        $linkbd -> set_charset("utf8");

        $tipoComprobante = "30";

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

            $sqlDet = "SELECT id_servicio, id_tipo_cobro, COALESCE(credito,0), COALESCE(debito,0), corte FROM srvdetalles_facturacion WHERE numero_facturacion = $factura AND (credito > 0 OR debito > 0) ORDER BY id_servicio ASC, id_tipo_cobro ASC";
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

        $sqlComprobanteCabecera = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total_debito, total_credito, estado) VALUES ($consecutivo, '$tipoComprobante', '$fecha', 'Pago de la factura numero $factura', 0, 0, '1')";
        mysqli_query($linkbd, $sqlComprobanteCabecera);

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
                    if($concepto[$x][3] == 'S' and $concepto[$x][2] == 'N') {
                        $cuentaCuatro = $concepto[$x][0];
                    }
                    if ($concepto[$x][3] == 'N' and $concepto[$x][2] == 'S') {
                        $cuentaCredito = $concepto[$x][0];
                    }
                }

                //Liquidación de intereses
                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Liquido interes moratorio de $row[2]', '', $interesMoratorio[$i], 0, '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
        
                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaCuatro', '$documento', '$row[1]', 'Liquido interes moratorio de $row[2]', '', 0, $interesMoratorio[$i], '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);

                //Pago de intereses
                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaDebito', '$documento', '$row[1]', 'Pago de interes moratorio de $row[2]', '', $interesMoratorio[$i], 0, '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
        
                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Pago de interes moratorio de $row[2]', '', 0, $interesMoratorio[$i], '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
            }

            if ($saldoInicial[$i] > 0) {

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
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaDebito', '$documento', '$row[1]', 'Pago del saldo inicial de $row[2]', '', $saldoInicial[$i], 0, '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
        
                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Pago del saldo inicial de $row[2]', '', 0, $saldoInicial[$i], '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
            }
        }

        //Diferencia encontrada en valor
        $sqlSum = "SELECT SUM(valdebito) FROM comprobante_det WHERE id_comp = '$tipoComprobante $consecutivo' AND LEFT(cuenta,2) = '11'";
        $rowSum = mysqli_fetch_row(mysqli_query($linkbd, $sqlSum));

        $diferencia = $valorUnitario = $subTotal = $unit = 0;
        $diferencia = $valorPago - $rowSum[0];

        $sqlServiciosAsignados = "SELECT id_servicio FROM srvasignacion_servicio WHERE id_clientes = $clienteId AND cargo_fijo = 'S'";
        $resServiciosAsignados = mysqli_query($linkbd, $sqlServiciosAsignados);
        $cantServ = mysqli_num_rows($resServiciosAsignados);

        $valorUnitario = round($diferencia/$cantServ, 2);

        while ($rowServiciosAsignados = mysqli_fetch_row($resServiciosAsignados)) {
            
            $subTotal += $valorUnitario;

            $sql = "SELECT cargo_fijo_u, cc, nombre, cuenta, fuente, productoservicio, seccion_presupuestal FROM srvservicios WHERE id = $rowServiciosAsignados[0]";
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

            if ($diferencia > 0) {
                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                VALUES ('$tipoComprobante $consecutivo', '$cuentaDebito', '$documento', '$row[1]', 'Ajuste al valor', '', $valorUnitario, 0, '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
    
                $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                    VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Ajuste al valor', '', 0, $valorUnitario, '1', '$vigencia')";
                mysqli_query($linkbd,$sqlr);
            }
            else{
                $valorUnitario = abs($valorUnitario);

                $sqlSearchDeb = "SELECT id_det, valdebito FROM comprobante_det WHERE id_comp = '$tipoComprobante $consecutivo' AND centrocosto = '$row[1]' ORDER BY valdebito DESC LIMIT 1";
                $rowSearchDeb = mysqli_fetch_row(mysqli_query($linkbd, $sqlSearchDeb));

                $sqlDeb = "UPDATE comprobante_det SET valdebito = (valdebito - $valorUnitario) WHERE id_det = $rowSearchDeb[0]";
                mysqli_query($linkbd, $sqlDeb);

                $sqlSearchCred = "SELECT id_det, valcredito FROM comprobante_det WHERE id_comp = '$tipoComprobante $consecutivo' AND centrocosto = '$row[1]' ORDER BY valcredito DESC LIMIT 1";
                $rowSearchCred = mysqli_fetch_row(mysqli_query($linkbd, $sqlSearchCred));

                $sqlCred = "UPDATE comprobante_det SET valcredito = (valcredito - $valorUnitario) WHERE id_det = $rowSearchCred[0]";
                mysqli_query($linkbd, $sqlCred);
            }
        }
    }

    if ($action == "datosIniciales") {

        $sqlCodBarras = "SELECT codigo, cuenta FROM codigosbarras WHERE tipo = '03' AND estado = 'S'";
        $rowCodBarras = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlCodBarras));

        $out['data_banco'] = $rowCodBarras;
    }

    if ($action == "buscaDatos") {
        $raw = file_get_contents('php://input');
		$json = json_decode($raw, true);
        $datos = $json['listado_recaudos'];

        foreach ($datos as $key => $item) {
            $sqlUsuario = "
                SELECT
                    CD.estado_pago,
                    C.id,
                    C.cod_usuario,
                    tercero.cedulanit AS documento_tercero,
                    CASE WHEN tercero.razonsocial IS NULL OR tercero.razonsocial = '' THEN CONCAT(tercero.nombre1,' ',tercero.nombre2,' ',tercero.apellido1,' ',tercero.apellido2) ELSE tercero.razonsocial END AS nombre_tercero
                FROM
                    srvcortes_detalle AS CD
                INNER JOIN
                    srvclientes AS C ON CD.id_cliente = C.id
                INNER JOIN 
                    terceros tercero ON C.id_tercero = tercero.id_tercero
                WHERE
                    CD.numero_facturacion = $item[numero_factura]
            ";
            $rowUsuario = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlUsuario));

            $datos[$key]['codigo_usuario'] = $rowUsuario['cod_usuario'];
            $datos[$key]['cliente_id'] = $rowUsuario['id'];
            $datos[$key]['documento'] = $rowUsuario['documento_tercero'];
            $datos[$key]['nombre'] = $rowUsuario['nombre_tercero'];
            $datos[$key]['estado_pago'] = $rowUsuario['estado_pago'];
        }

        $out['datos'] = $datos;
    }

    if ($action == "guardar") {
        $raw = file_get_contents('php://input');
        $json = json_decode($raw, true);
        $cuentaBancaria = $json['cuenta_bancaria'];
        $datos = $json['listado_recaudos'];

        $sqlBanco = "SELECT cuenta FROM tesobancosctas WHERE ncuentaban = '$cuentaBancaria'";
        $rowBanco = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlBanco));
        $cuentaContable = $rowBanco['cuenta'];

        $usuario = $_SESSION['usuario'];
        $cedula = $_SESSION['cedulausu'];
        $ip = getRealIP();
        $hoy = date("Y-m-d H:i:s");

        foreach ($datos as $key => $item) {

            if ($item['estado_pago'] == 'S') {
                $consecutivo = selconsecutivo('srv_recaudo_factura', 'codigo_recaudo');
                $concepto = "Pago de la factura $item[numero_factura] del codigo de usuario $item[codigo_usuario]";

                $sqlRecaudo = "INSERT INTO srv_recaudo_factura (codigo_recaudo, id_cliente, cod_usuario, suscriptor, documento, numero_factura, fecha_recaudo, medio_pago, numero_cuenta, concepto, valor_pago, usuario, estado, descuento_intereses) VALUES (
                    $consecutivo,
                    $item[cliente_id],
                    '$item[codigo_usuario]',
                    '$item[nombre]',
                    '$item[documento]',
                    $item[numero_factura],
                    '$item[fecha_recaudo]',
                    'banco',
                    $cuentaContable,
                    '$concepto',
                    $item[valor_factura],
                    '$usuario',
                    'ACTIVO',
                    0
                )";
                mysqli_query($linkbd, $sqlRecaudo);

                $sqlCorteDet = "UPDATE srvcortes_detalle SET estado_pago = 'P' WHERE numero_facturacion = $item[numero_factura]";
                mysqli_query($linkbd, $sqlCorteDet);

                $sqlAuditoria = "INSERT INTO srv_auditoria (id_srv_funciones, accion, cedula, usuario, ip, fecha_hora, consecutivo) VALUES (4, 'Crear', '$cedula', '$usuario', '$ip', '$hoy', $consecutivo)";
                mysqli_query($linkbd, $sqlAuditoria);
            }
        }
        
        $out['data'] = array("status" => true, "msg" => "Archivo plano guardado con exito");
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();