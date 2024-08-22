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
                $valorFactura = $valorIntereses = 0;
                $name = $documento = $codUsuario = "";

                $sqlDataFactura = "SELECT id_cliente AS clienteId, estado_pago FROM srvcortes_detalle WHERE numero_facturacion = $factura";
                $rowDataFactura = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlDataFactura));

                if ($rowDataFactura["estado_pago"] == 'S') {

                    $sqlAcuerdo = "SELECT * FROM srv_acuerdo_cab WHERE id_cliente = $rowDataFactura[clienteId] AND estado_acuerdo = 'Activo'";
                    $resAcuerdo = mysqli_query($linkbd, $sqlAcuerdo);
                    $cantAcuerdo = mysqli_num_rows($resAcuerdo);

                    if ($cantAcuerdo == 0) {
                        
                        $sqlCliente = "SELECT id_tercero AS terceroId, cod_usuario AS codUsuario FROM srvclientes WHERE id = $rowDataFactura[clienteId] AND estado = 'S'";
                        $rowCliente = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlCliente));
                        
                        $valorFactura = searchValueFacturaTotal($factura);
                        $valorIntereses = searchValueIntereses($factura);
                        $valorFacturaAcuerdo = searchValueFacturaSinAproximacion($factura);
                        $documento = buscaDocumentoTerceroConId($rowCliente["terceroId"]);
                        $name = buscaNombreTerceroConId($rowCliente["terceroId"]);
                        $codUsuario = $rowCliente["codUsuario"];

                        $dataUsuario["codUsuario"] = $codUsuario;
                        $dataUsuario["documento"] = $documento;
                        $dataUsuario["name"] = $name;
                        $dataUsuario["valorFactura"] = $valorFactura;
                        $dataUsuario["valorIntereses"] = $valorIntereses;
                        $dataUsuario["valorFacturaAcuerdo"] = $valorFacturaAcuerdo;

                        $out["dataUsuario"] = $dataUsuario;
                        $out["error"] = false;
                    }
                    else {
                        $msgError = "Usuario tiene acuerdo de pago activo";
                        $out["error"] = true;
                        $out["msgError"] = $msgError;
                    }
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

    if ($action == "save") {
        if(!empty($_SESSION)) {
            //inicializacion de variables
            $fechaAcuerdo = $codUsuario = $documento = $name = $medioPago = $banco = $numFactura = $msgError = "";
            $valorFactura = $porcentajeDescuento = $valorFacturaAcuerdo = $valorAbono = $valorAcuerdo = $numeroCuotas = $valorCuota = $clienteId = $consecutivo = 0;
            $descuentoIntereses = false;

            //Asignacion de datos
            $consecutivo = selconsecutivo("srv_acuerdo_cab", "codigo_acuerdo");
            $fechaAcuerdo = $_POST["fecha"];
            $numFactura = $_POST["numFactura"];
            $codUsuario = $_POST["codUsuario"];
            $documento = $_POST["documento"];
            $name = $_POST["name"];
            $medioPago = $_POST["medioPago"];
            $banco = $_POST["banco"];
            $valorFactura = $_POST["valorFactura"];
            $porcentajeDescuento = $_POST["porcentajeDescuento"];
            $valorFacturaAcuerdo = $_POST["valorFacturaAcuerdo"];
            $valorAbono = $_POST["valorAbono"];
            $valorAcuerdo = $_POST["valorAcuerdo"];
            $numeroCuotas = $_POST["numeroCuotas"];
            $valorCuota = $_POST["valorCuota"];
            $clienteId = encontrarIdClienteCodUsuario($codUsuario);
            $descuentoIntereses = $_POST["descuentoIntereses"];
            $fechaComoEntero = strtotime($fechaAcuerdo);
            $vigencia = date("Y", $fechaComoEntero);
            $tipoComprobante = "39";

            //si el medio de pago es caja
            if ($medioPago == "caja") {
                $sqlCuentaCaja = "SELECT cuentacaja FROM tesoparametros";
                $rowCuentaCaja = mysqli_fetch_assoc(mysqli_query($linkbd,$sqlCuentaCaja));
                $banco = $rowCuentaCaja["cuentacaja"];
            } 

            //validacion de numero de factura no tenga acuerdo activo
            $sqlValid01 = "SELECT * FROM srv_acuerdo_cab WHERE codigo_factura = $numFactura AND estado_acuerdo != 'Reversado'";
            $rowValid01 = mysqli_query($linkbd, $sqlValid01);
            $resultValid01 = mysqli_num_rows($resultValid01);

            if ($resultValid01 == 0) {
                //save srv
                $sqlAcuerdoCab = "INSERT INTO srv_acuerdo_cab (codigo_acuerdo, id_cliente, cod_usuario, nombre_suscriptor, documento, fecha_acuerdo, codigo_factura, valor_factura, valor_abonado, valor_acuerdo, valor_cuota, numero_cuotas, medio_pago, numero_cuenta, estado_acuerdo, descuento_intereses) VALUES ($consecutivo, $clienteId, '$codUsuario', '$name', '$documento', '$fechaAcuerdo', $numFactura, $valorFacturaAcuerdo, $valorAbono, $valorAcuerdo, $valorCuota, $numeroCuotas, '$medioPago', '$banco', 'Activo', $porcentajeDescuento)";
                mysqli_query($linkbd, $sqlAcuerdoCab);

                $sqlComprobanteCabecera = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total_debito, total_credito, estado) VALUES ($consecutivo, '$tipoComprobante', '$fechaAcuerdo', 'Acuerdo de pago de la factura numero $numFactura', 0, 0, '1')";
                mysqli_query($linkbd, $sqlComprobanteCabecera);

                $sqlDetalle = "SELECT id_servicio AS servicioId, SUM(credito) AS valueCredito, SUM(debito) AS valueDebito FROM srvdetalles_facturacion WHERE numero_facturacion = $numFactura AND tipo_movimiento = '101' GROUP BY id_servicio;";
                $resDetalle = mysqli_query($linkbd, $sqlDetalle);
                while ($rowDetalle = mysqli_fetch_assoc($resDetalle)) {
                    $valorServicio = $abonoServicio = $valorCuotaServicio = 0;
                    $valorServicio = $rowDetalle["valueCredito"] - $rowDetalle["valueDebito"];

                    //Valida si tiene descuento de intereses
                    if ($descuentoIntereses == true) {
                        $interesesServicio = $descuento = $porcentaje = 0;
                        $interesesServicio = searchValueInteresServ($numFactura, $rowDetalle["servicioId"]);
                        $porcentaje = $porcentajeDescuento / 100;
                        $descuento = $interesesServicio * $porcentaje;
                        $valorServicio = $valorServicio - $descuento;
                    }
            
                    $valorServicio = round($valorServicio, 2);
                    $abonoValorServicio = ($valorServicio / $valorFacturaAcuerdo) * $valorAbono;
                    $abonoValorServicio = round($abonoValorServicio, 2);
                    $valorServicioMenosAbono = $valorServicio - $abonoValorServicio;
                    $valorServicioMenosAbono = round($valorServicioMenosAbono, 2);
                    $valorCuotaServicio = $valorServicioMenosAbono / $numeroCuotas;
                    $valorCuotaServicio = round($valorCuotaServicio, 2);

                    $sqlAcuerdoDet = "INSERT INTO srv_acuerdo_det (codigo_acuerdo, id_servicio, valor_cuota_servicio) VALUES ($consecutivo, $rowDetalle[servicioId], $valorCuotaServicio)";
                    mysqli_query($linkbd, $sqlAcuerdoDet);
  
                    //save presupuesto
                    $sqlServicio = "SELECT cuenta, fuente, productoservicio, seccion_presupuestal FROM srvservicios WHERE id = $rowDetalle[servicioId]";
                    $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));

                    $sqlRecaudoPresupuesto = "INSERT INTO srv_acuerdo_ppto (codigo_acuerdo, id_servicio, valor, vigencia, cuenta, fuente, producto_servicio, seccion_presupuestal, medio_pago, vigencia_gasto) VALUES ($consecutivo, $rowDetalle[servicioId], $abonoValorServicio, '$vigencia', '$rowServicio[cuenta]', '$rowServicio[fuente]', '$rowServicio[productoservicio]', '$rowServicio[seccion_presupuestal]', 'CSF', '1')";
                    mysqli_query($linkbd, $sqlRecaudoPresupuesto);

                    $sql = "SELECT acuerdo_pago, cc FROM srvservicios WHERE id = $rowDetalle[servicioId]";
                    $res = mysqli_query($linkbd,$sql);
                    $row = mysqli_fetch_row($res);
                
                    $concepto = concepto_cuentasn2($row[0],'AP',10,$row[1],$fechaAcuerdo);
                
                    for ($x=0; $x < count($concepto); $x++) { 
                        if($concepto[$x][2] == 'S') { $cuentaAcuerdo = $concepto[$x][0];}
                    }

                    //Agrega abono de acuerdo a contabilidad
                    $sqlAbono = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                        VALUES ('$tipoComprobante $consecutivo', '$banco', '$documento', '$row[1]', 'Abono inicial de acuerdo de pago', '', $abonoValorServicio, 0, '1', '$vigencia')";
                    mysqli_query($linkbd, $sqlAbono);
                    
                    $sqlAbono = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                        VALUES ('$tipoComprobante $consecutivo', '$cuentaAcuerdo', '$documento', '$row[1]', 'Abono inicial de acuerdo de pago', '', 0, $abonoValorServicio, '1', '$vigencia')";
                    mysqli_query($linkbd,$sqlAbono);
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

                $cargoFijo = $consumo = $subCargoFijo = $subConsumo = $contribucion = $acuerdoPago = $saldoInicial = $interesMoratorio = $desincentivo = [];

                foreach ($facturas as $key => $factura) {
                    $sqlDet = "SELECT id_servicio, id_tipo_cobro, COALESCE(credito,0), COALESCE(debito,0), corte FROM srvdetalles_facturacion WHERE numero_facturacion = $factura AND (credito > 0 OR debito > 0) ORDER BY id_tipo_cobro ASC, id_servicio ASC";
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

                //guardado
                for ($i=1; $i <= count($cargoFijo); $i++) { 

                    $cargoFijo[$i] = round($cargoFijo[$i], 2);
                    $consumo[$i] = round($consumo[$i], 2);
                    $contribucion[$i] = round($contribucion[$i], 2);
                    $acuerdoPago[$i] = round($acuerdoPago[$i], 2);
                    $interesMoratorio[$i] = round($interesMoratorio[$i], 2);
                    $saldoInicial[$i] = round($saldoInicial[$i], 2);
                    $desincentivo[$i] = round($desincentivo[$i], 2);
                    $cuentaAcuerdo = "";

                    $sql = "SELECT acuerdo_pago, cc FROM srvservicios WHERE id = $i";
                    $res = mysqli_query($linkbd,$sql);
                    $row = mysqli_fetch_row($res);
                
                    $concepto = concepto_cuentasn2($row[0],'AP',10,$row[1],$fechaAcuerdo);
                
                    for ($x=0; $x < count($concepto); $x++) { 
                        if($concepto[$x][2] == 'S') { $cuentaAcuerdo = $concepto[$x][0];}
                    }

                    if ($cargoFijo[$i] > 0) {
                        
                        $sql = "SELECT cargo_fijo_u, cc, nombre FROM srvservicios WHERE id = $i";
                        $res = mysqli_query($linkbd,$sql);
                        $row = mysqli_fetch_row($res);
                    
                        $concepto = concepto_cuentasn2($row[0],'SS',10,$row[1],$fechaAcuerdo);
                    
                        for ($x=0; $x < count($concepto); $x++) { 
                            if($concepto[$x][2] == 'S') { $cuentaCredito = $concepto[$x][0];}
                        }
                
                        $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                            VALUES ('$tipoComprobante $consecutivo', '$cuentaAcuerdo', '$documento', '$row[1]', 'Acuerdo de pago del cargo fijo de $row[2]', '', $cargoFijo[$i], 0, '1', '$vigencia')";
                        mysqli_query($linkbd,$sqlr);
                
                        $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                            VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Acuerdo de pago del cargo fijo de $row[2]', '', 0, $cargoFijo[$i], '1', '$vigencia')";
                        mysqli_query($linkbd,$sqlr);
                    }
        
                    if ($consumo[$i] > 0) {
        
                        $sql = "SELECT consumo_u, cc, nombre FROM srvservicios WHERE id = $i ";
                        $res = mysqli_query($linkbd,$sql);
                        $row = mysqli_fetch_row($res);
        
                        $concepto = concepto_cuentasn2($row[0],'CL',10,$row[1],$fechaAcuerdo);
        
                        for ($x=0; $x < count($concepto); $x++) { 
                            if($concepto[$x][2] == 'S') { $cuentaCredito = $concepto[$x][0]; }
                        }
        
                        $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                            VALUES ('$tipoComprobante $consecutivo', '$cuentaAcuerdo', '$documento', '$row[1]', 'Acuerdo de pago del consumo de $row[2]', '', $consumo[$i], 0, '1', '$vigencia')";
                        mysqli_query($linkbd,$sqlr);
                
                        $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                            VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Acuerdo de pago del consumo de $row[2]', '', 0, $consumo[$i], '1', '$vigencia')";
                        mysqli_query($linkbd,$sqlr);
                    }
        
                    if ($contribucion[$i] > 0) {
        
                        $sqlServicio = "SELECT contribucion_u, cc, nombre FROM srvservicios WHERE id = $i ";
                        $resServicio = mysqli_query($linkbd,$sqlServicio);
                        $rowServicio = mysqli_fetch_row($resServicio);
        
                        $concepto = concepto_cuentasn2($rowServicio[0],'SC',10,$rowServicio[1],$fechaAcuerdo);
        
                        for ($x=0; $x < count($concepto); $x++) { 
                            if($concepto[$x][2] == 'S') { $cuentaCredito = $concepto[$x][0]; }
                        }
        
                        $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                            VALUES ('$tipoComprobante $consecutivo', '$cuentaAcuerdo', '$documento', '$row[1]', 'Acuerdo de pago de la contribuccion de $row[2]', '', $contribucion[$i], 0, '1', '$vigencia')";
                        mysqli_query($linkbd,$sqlr);
                
                        $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                            VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Acuerdo de pago de la contribuccion de $row[2]', '', 0, $contribucion[$i], '1', '$vigencia')";
                        mysqli_query($linkbd,$sqlr);
                    }
                
                    if ($interesMoratorio[$i] > 0) {
        
                        if ($descuentoIntereses == true) {
                        
                            $porcentaje = $valorInt = $descuento = 0;
         
                            $porcentaje = $porcentajeDescuento / 100;
                            $valorInt = $interesMoratorio[$i];
                            $descuento = $valorInt * $porcentaje;
        
                            $interesMoratorio[$i] = $interesMoratorio[$i] - $descuento;
                        }   

                        if ($interesMoratorio[$i] > 0) {

                            $sqlServicio = "SELECT interes_moratorio, cc, nombre FROM srvservicios WHERE id = $i ";
                            $resServicio = mysqli_query($linkbd,$sqlServicio);
                            $rowServicio = mysqli_fetch_row($resServicio);
            
                            $concepto = concepto_cuentasn2($rowServicio[0],'SM',10,$rowServicio[1],$fechaAcuerdo);
            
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
                                VALUES ('$tipoComprobante $consecutivo', '$cuentaAcuerdo', '$documento', '$row[1]', 'Acuerdo de pago de interes moratorio de $row[2]', '', $interesMoratorio[$i], 0, '1', '$vigencia')";
                            mysqli_query($linkbd,$sqlr);
                    
                            $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                                VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Acuerdo de pago de interes moratorio de $row[2]', '', 0, $interesMoratorio[$i], '1', '$vigencia')";
                            mysqli_query($linkbd,$sqlr);
                        }
                    }
        
                    if ($saldoInicial[$i] > 0) {
        
                        $sql = "SELECT consumo_u, cc, nombre FROM srvservicios WHERE id = $i ";
                        $res = mysqli_query($linkbd,$sql);
                        $row = mysqli_fetch_row($res);
        
                        $concepto = concepto_cuentasn2($row[0],'CL',10,$row[1],$fechaAcuerdo);
        
                        for ($x=0; $x < count($concepto); $x++) 
                        { 
                            if($concepto[$x][2] == 'S')
                            {
                                $cuentaCredito = $concepto[$x][0];
                            }
                        }
        
                        $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                            VALUES ('$tipoComprobante $consecutivo', '$cuentaAcuerdo', '$documento', '$row[1]', 'Acuerdo de pago del saldo inicial de $row[2]', '', $saldoInicial[$i], 0, '1', '$vigencia')";
                        mysqli_query($linkbd,$sqlr);
                
                        $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                            VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Acuerdo de pago del saldo inicial de $row[2]', '', 0, $saldoInicial[$i], '1', '$vigencia')";
                        mysqli_query($linkbd,$sqlr);
                    }

                    if ($desincentivo[$i] > 0) {
                        
                        $sql = "SELECT consumo_u, cc, nombre FROM srvservicios WHERE id = $i ";
                        $res = mysqli_query($linkbd,$sql);
                        $row = mysqli_fetch_row($res);
        
                        $concepto = concepto_cuentasn2($row[0],'CL',10,$row[1],$fechaAcuerdo);
        
                        for ($x=0; $x < count($concepto); $x++) { 
                            if($concepto[$x][2] == 'S') { $cuentaCredito = $concepto[$x][0]; }
                        }
        
                        $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                            VALUES ('$tipoComprobante $consecutivo', '$cuentaAcuerdo', '$documento', '$row[1]', 'Acuerdo de pago del desincentivo de $row[2]', '', $consumo[$i], 0, '1', '$vigencia')";
                        mysqli_query($linkbd,$sqlr);
                
                        $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) 
                            VALUES ('$tipoComprobante $consecutivo', '$cuentaCredito', '$documento', '$row[1]', 'Acuerdo de pago del desincentivo de $row[2]', '', 0, $consumo[$i], '1', '$vigencia')";
                        mysqli_query($linkbd,$sqlr);
                    }
                }
        
                $sqlStatusFactura = "UPDATE srvcortes_detalle SET estado_pago = 'A' WHERE numero_facturacion = $numFactura";
                mysqli_query($linkbd, $sqlStatusFactura);
            }
            else {
                $msgError = "Ya hay acuerdos activos con este número de factura";
                $out["error"] = true;
                $out["msgError"] = $msgError;
            }
        }
        else {
            $msgError = "Sesión de usuario cerrada, por favor ingrese a su usuario de nuevo";
            $out["error"] = true;
        }
        /*Los intereses para contabilidad debe tomar el valor del interes por servicio y luego multiplicarlo por el descuento y así con los servicios y la sumatorio de esto debe dar el valor del descuento que se dio*/

    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();