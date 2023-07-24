<?php
    require_once '../../comun.inc';
    require '../../funciones.inc';
    session_start();

    $linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
    ini_set('max_execution_time',9999999999);

    $out = array('error' => false);

    $action = "show";

    function encuentraCuentas($codigo, $tipo, $modulo) {

        $linkbd = conectar_v7();
        $arrayCuentas = array();
        
        $query = "SELECT cuenta, cc, debito, credito FROM conceptoscontables_det WHERE codigo = '$codigo' AND tipo = '$tipo' AND modulo = '$modulo' ORDER BY debito DESC ";
        $respuesta = mysqli_query($linkbd, $query);
        while ($row = mysqli_fetch_row($respuesta)) {

            array_push($arrayCuentas, $row);
        }

        mysqli_close($linkbd);

        return $arrayCuentas;
    }

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }
    
    if ($action == "show") {
       
    }

    if ($action == "reflejar") {

        $corteId = $_GET['periodo'];

        $sqlCorte = "SELECT fecha_impresion, YEAR(fecha_impresion) FROM srvcortes WHERE numero_corte = $corteId";
        $rowCorte = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlCorte));

        $fechaCorte = $rowCorte['fecha_impresion'];
        $vigencia = $rowCorte['YEAR(fecha_impresion)'];
    
        $idTipoCobro = ("7, 8");
        $facturas = [];

        $deleteCab = [];
        $deleteDet = [];
        $detallesFactura = [];

        //Definidos
        $codigoComprobante = '29';

        $sqlCorteDetalle = "SELECT MIN(numero_facturacion), MAX(numero_facturacion) FROM srvcortes_detalle WHERE id_corte = $corteId ORDER BY id ASC";
        $rowCorteDetalle = mysqli_fetch_row(mysqli_query($linkbd, $sqlCorteDetalle));

        $menor = $rowCorteDetalle[0];
        $mayor = $rowCorteDetalle[1];

        $queryClearCab = "DELETE FROM comprobante_cab WHERE tipo_comp = '$codigoComprobante' AND numerotipo >= '$menor' AND numerotipo <= '$mayor'";
        mysqli_query($linkbd, $queryClearCab);

        $queryClearDet = "DELETE FROM comprobante_det WHERE tipo_comp = '$codigoComprobante' AND numerotipo >= '$menor' AND numerotipo <= '$mayor'";
        mysqli_query($linkbd, $queryClearDet);

        $sqlDetalleFacturacion = "SELECT id_cliente, numero_facturacion, id_servicio, id_tipo_cobro, credito, debito FROM srvdetalles_facturacion WHERE corte = $corteId AND tipo_movimiento = '101' AND id_tipo_cobro != '7' AND id_tipo_cobro != '8' ORDER BY numero_facturacion ASC, id_servicio ASC, id_tipo_cobro ASC";
        $resDetalleFacturacion = mysqli_query($linkbd, $sqlDetalleFacturacion);
        while ($rowDetalleFacturacion = mysqli_fetch_row($resDetalleFacturacion)) {
            
            array_push($detallesFactura, $rowDetalleFacturacion);
        }

        foreach ($detallesFactura as $key => $detalle) {
           
            $clienteId = "";
            $numeroFactura = "";
            $servicioId = "";
            $tipoCobroId = "";
            $credito = "";
            $debito = "";
        }
            

        // $sqlFacturas = "SELECT numero_facturacion, id_cliente FROM srvcortes_detalle WHERE id_corte = $corteId ORDER BY id ASC";
        // $resFacturas = mysqli_query($linkbd, $sqlFacturas);
        // while ($rowFacturas = mysqli_fetch_row($resFacturas)) {

        //     array_push($facturas, $rowFacturas);
        // }

        // for ($i=0; $i < count($facturas); $i++) { 
           
        //     $numeroFactura = $facturas[$i][0];
        //     $clienteId = $facturas[$i][1];

        //     $valuesCab = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, estado) VALUES ($numeroFactura, $codigoComprobante, '$fechaCorte', 'Liquidación de factura número $numeroFactura', '1')";
        //     mysqli_query($linkbd, $valuesCab);

        //     $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = $clienteId";
        //     $resCliente = mysqli_query($linkbd,$sqlCliente);
        //     $rowCliente = mysqli_fetch_assoc($resCliente);

        //     $sqlTercero = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[id_tercero]' ";
        //     $resTercero = mysqli_query($linkbd,$sqlTercero);
        //     $rowTercero = mysqli_fetch_assoc($resTercero);

        //     $cedulaId = $rowTercero['cedulanit'];

        //     $sqlDetalleFacturacion = "SELECT id_servicio, id_tipo_cobro, credito, debito FROM srvdetalles_facturacion WHERE numero_facturacion = $numeroFactura AND tipo_movimiento = '101' AND id_tipo_cobro != '7' AND id_tipo_cobro != '8' ORDER BY id_servicio ASC, id_tipo_cobro ASC";
        //     $resDetalleFacturacion = mysqli_query($linkbd, $sqlDetalleFacturacion);
        //     while ($rowDetalleFacturacion = mysqli_fetch_row($resDetalleFacturacion)) {
                
        //         if ($rowDetalleFacturacion[2] > 0 || $rowDetalleFacturacion[3] > 0) {
        //             switch ($rowDetalleFacturacion[1]) {
        //                 case 1:
        //                     $sqlServicio = "SELECT cargo_fijo_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[0]'";
        //                     $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));
    
        //                     $codigo = $rowServicio['cargo_fijo_u'];
        //                     $servicio = $rowServicio['nombre'];
        //                     $descripcion = "Cargo fijo";
    
        //                     $valor = $rowDetalleFacturacion[2];
        //                     $cuentas = encuentraCuentas($codigo, 'SS', '10');
    
        //                     foreach ($cuentas as $key => $cuenta) {
                                
        //                         if ($cuenta[2] == 'S' && $cuenta[3] == 'N') {
                            
        //                             $cuentaDebito = $cuenta[0];
        //                             $cc = $cuenta[1];
    
        //                             $valuesCargoFijo = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
        //                             mysqli_query($linkbd, $valuesCargoFijo);
        //                         } 
        //                         else if ($cuenta[2] == 'N' && $cuenta[3] == 'S') {
        //                             $cuentaCredito = $cuenta[0];
        //                             $cc = $cuenta[1];
    
        //                             $valuesCargoFijo = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
        //                             mysqli_query($linkbd, $valuesCargoFijo);
        //                         }
        //                     }
        //                 break;
    
        //                 case 2:
        //                     $sqlServicio = "SELECT consumo_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[0]' ";
        //                     $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));
    
        //                     $codigo = $rowServicio['consumo_u'];
        //                     $servicio = $rowServicio['nombre'];
        //                     $descripcion = "Consumo";
        //                     $valor = $rowDetalleFacturacion[2];
        //                     $cuentas = encuentraCuentas($codigo, 'CL', '10');
    
        //                     foreach ($cuentas as $key => $cuenta) {
                                
        //                         if ($cuenta[2] == 'S' && $cuenta[3] == 'N') {
        //                             $cuentaDebito = $cuenta[0];
        //                             $cc = $cuenta[1];
    
        //                             $valuesConsumo = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
        //                             mysqli_query($linkbd, $valuesConsumo);
        //                         } 
        //                         else if ($cuenta[2] == 'N' && $cuenta[3] == 'S') {
        //                             $cuentaCredito = $cuenta[0];
        //                             $cc = $cuenta[1];
    
        //                             $valuesConsumo = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
        //                             mysqli_query($linkbd, $valuesConsumo);
        //                         }
        //                     }
        //                 break;
    
        //                 case 3:
        //                     $sqlServicio = "SELECT subsidio_cf_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[0]' ";
        //                     $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));
    
        //                     $codigo = $rowServicio['subsidio_cf_u'];
        //                     $servicio = $rowServicio['nombre'];
        //                     $descripcion = "Subsidio cargo fijo";
        //                     $valor = $rowDetalleFacturacion[3];
        //                     $cuentas = encuentraCuentas($codigo, 'SB', '10');
    
        //                     foreach ($cuentas as $key => $cuenta) {
                                
        //                         if ($cuenta[2] == 'S' && $cuenta[3] == 'N') {
        //                             $cuentaDebito = $cuenta[0];
        //                             $cc = $cuenta[1];
    
        //                             $valuesSubsidioCF = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
        //                             mysqli_query($linkbd, $valuesSubsidioCF);
        //                         } 
        //                         else if ($cuenta[2] == 'N' && $cuenta[3] == 'S') {
        //                             $cuentaCredito = $cuenta[0];
        //                             $cc = $cuenta[1];
    
        //                             $valuesSubsidioCF = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
        //                             mysqli_query($linkbd, $valuesSubsidioCF);
        //                         }
        //                     }
    
        //                 break;
    
        //                 case 4:
        //                     $sqlServicio = "SELECT subsidio_cs_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[0]' ";
        //                     $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));
    
        //                     $codigo = $rowServicio['subsidio_cs_u'];
        //                     $servicio = $rowServicio['nombre'];
        //                     $descripcion = "Subsidio consumo";
        //                     $valor = $rowDetalleFacturacion[3];
        //                     $cuentas = encuentraCuentas($codigo, 'SB', '10');
    
        //                     foreach ($cuentas as $key => $cuenta) {
                                
        //                         if ($cuenta[2] == 'S' && $cuenta[3] == 'N') {
        //                             $cuentaDebito = $cuenta[0];
        //                             $cc = $cuenta[1];
    
        //                             $valuesSubsidioCS = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
        //                             mysqli_query($linkbd, $valuesSubsidioCS);
        //                         } 
        //                         else if ($cuenta[2] == 'N' && $cuenta[3] == 'S') {
        //                             $cuentaCredito = $cuenta[0];
        //                             $cc = $cuenta[1];
    
        //                             $valuesSubsidioCS = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
        //                             mysqli_query($linkbd, $valuesSubsidioCS);
        //                         }
        //                     }
    
        //                 break;
    
        //                 case 5:
        //                     $sqlServicio = "SELECT contribucion_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[0]' ";
        //                     $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));
    
        //                     $codigo = $rowServicio['contribucion_u'];
        //                     $servicio = $rowServicio['nombre'];
        //                     $descripcion = "Contribución";
        //                     $valor = $rowDetalleFacturacion[2];
        //                     $cuentas = encuentraCuentas($codigo, 'SC', '10');
    
        //                     foreach ($cuentas as $key => $cuenta) {
                                
        //                         if ($cuenta[2] == 'S' && $cuenta[3] == 'N') {
        //                             $cuentaDebito = $cuenta[0];
        //                             $cc = $cuenta[1];
    
        //                             $valuesContribuccion = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
        //                             mysqli_query($linkbd, $valuesContribuccion);
        //                         } 
        //                         else if ($cuenta[2] == 'N' && $cuenta[3] == 'S') {
        //                             $cuentaCredito = $cuenta[0];
        //                             $cc = $cuenta[1];
    
        //                             $valuesContribuccion = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
        //                             mysqli_query($linkbd, $valuesContribuccion);
        //                         }
        //                     }
        //                 break;
                        
        //                 case 10:
        //                     $sqlServicio = "SELECT interes_moratorio, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[0]' ";
        //                     $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));
    
        //                     $codigo = $rowServicio['interes_moratorio'];
        //                     $servicio = $rowServicio['nombre'];
        //                     $descripcion = "Contribución";
        //                     $valor = $rowDetalleFacturacion[2]; 
        //                     $cuentas = encuentraCuentas($codigo, 'SM', '10');
    
        //                     foreach ($cuentas as $key => $cuenta) {
                                
        //                         if ($cuenta[2] == 'S' && $cuenta[3] == 'N') {
        //                             $cuentaDebito = $cuenta[0];
        //                             $cc = $cuenta[1];
    
        //                             $valuesInteresMora = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
        //                             mysqli_query($linkbd, $valuesInteresMora);
        //                         } 
        //                         else if ($cuenta[2] == 'N' && $cuenta[3] == 'S') {
        //                             $cuentaCredito = $cuenta[0];
        //                             $cc = $cuenta[1];
    
        //                             $valuesInteresMora = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
        //                             mysqli_query($linkbd, $valuesInteresMora);
        //                         }
        //                     }
        //                 break;
        //             }
        //         }
        //     }
        // }
        
        $out['guardado'] = true;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();