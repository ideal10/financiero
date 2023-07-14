<?php
    require_once '../../comun.inc';
    require '../../funciones.inc';
    session_start();

    $linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
    ini_set('max_execution_time',9999999999);

    $out = array('error' => false);

    $action = "show";

    function encuentraDocumentoTerceroConIdCliente($id) {
        $cedulanit = '';
        $linkbd = conectar_v7();

        $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = $id";
        $resCliente = mysqli_query($linkbd,$sqlCliente);
        $rowCliente = mysqli_fetch_assoc($resCliente);

        $sqlTercero = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[id_tercero]' ";
        $resTercero = mysqli_query($linkbd,$sqlTercero);
        $rowTercero = mysqli_fetch_assoc($resTercero);

        $cedulanit = $rowTercero['cedulanit'];

        mysqli_close($linkbd);

        return $cedulanit;
    }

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

        $valuesCab = [];
    
        $idTipoCobro = ("7, 8");

        //Definidos
        $codigoComprobante = '29';

        $sqlCorteDetalle = "SELECT id_cliente, numero_facturacion FROM srvcortes_detalle WHERE id_corte = $corteId ORDER BY id DESC LIMIT 900";
        $resCorteDetalle = mysqli_query($linkbd, $sqlCorteDetalle);
        while ($rowCorteDetalle = mysqli_fetch_assoc($resCorteDetalle)) {
            
            $numeroFactura = $rowCorteDetalle['numero_facturacion'];
            $clienteId = $rowCorteDetalle['id_cliente'];

            $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = $clienteId";
            $resCliente = mysqli_query($linkbd,$sqlCliente);
            $rowCliente = mysqli_fetch_assoc($resCliente);

            $sqlTercero = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[id_tercero]' ";
            $resTercero = mysqli_query($linkbd,$sqlTercero);
            $rowTercero = mysqli_fetch_assoc($resTercero);

            $cedulaId = $rowTercero['cedulanit'];
    
            //Limpia comprobantes
            $queryClearCab = "DELETE FROM comprobante_cab WHERE numerotipo = '$numeroFactura' AND tipo_comp = '$codigoComprobante'";
            mysqli_query($linkbd, $queryClearCab);
    
            $queryClearDet = "DELETE FROM comprobante_det WHERE id_comp = '$codigoComprobante $numeroFactura'";
            mysqli_query($linkbd, $queryClearDet);
    
            //Creacion de cabecera de comprobante contable 
            $valuesCab[] = "($numeroFactura, $codigoComprobante, '$fechaCorte', 'Liquidación de factura número $numeroFactura', '1')";
    
            $sqlDetalleFacturacion = "SELECT id_servicio, id_tipo_cobro, credito, debito FROM srvdetalles_facturacion WHERE numero_facturacion = $numeroFactura AND tipo_movimiento = '101' AND id_tipo_cobro NOT IN ($idTipoCobro) AND (credito > 0 OR debito > 0) ORDER BY id ASC";
            $resDetalleFacturacion = mysqli_query($linkbd, $sqlDetalleFacturacion);
            while ($rowDetalleFacturacion = mysqli_fetch_assoc($resDetalleFacturacion)) {
                
                $cuentaDebito = "";
                $cuentaCredito = "";
                $cc = "";
                $valor = "";
                $codigo = "";
                $descripcion = "";
    
                switch ($rowDetalleFacturacion['id_tipo_cobro']) {
                    case 1:
                        $sqlServicio = "SELECT cargo_fijo_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[id_servicio]' ";
                        $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));
    
                        $codigo = $rowServicio['cargo_fijo_u'];
                        $servicio = $rowServicio['nombre'];
                        $descripcion = "Cargo fijo";
    
                        $valor = $rowDetalleFacturacion['credito'];
                        $cuentas = encuentraCuentas($codigo, 'SS', '10');
    
                        foreach ($cuentas as $key => $cuenta) {
                            
                            if ($cuenta[2] == 'S' && $cuenta[3] == 'N') {
                        
                                $cuentaDebito = $cuenta[0];
                                $cc = $cuenta[1];
    
                                $valuesCargoFijo = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
                                mysqli_query($linkbd, $valuesCargoFijo);
                            } 
                            else if ($cuenta[2] == 'N' && $cuenta[3] == 'S') {
                                $cuentaCredito = $cuenta[0];
                                $cc = $cuenta[1];
    
                                $valuesCargoFijo = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
                                mysqli_query($linkbd, $valuesCargoFijo);
                            }
                        }
                        break;
    
                    case 2:
                        $sqlServicio = "SELECT consumo_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[id_servicio]' ";
                        $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));
    
                        $codigo = $rowServicio['consumo_u'];
                        $servicio = $rowServicio['nombre'];
                        $descripcion = "Consumo";
                        $valor = $rowDetalleFacturacion['credito'];
                        $cuentas = encuentraCuentas($codigo, 'CL', '10');
    
                        foreach ($cuentas as $key => $cuenta) {
                            
                            if ($cuenta[2] == 'S' && $cuenta[3] == 'N') {
                                $cuentaDebito = $cuenta[0];
                                $cc = $cuenta[1];
    
                                $valuesConsumo = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
                                mysqli_query($linkbd, $valuesConsumo);
                            } 
                            else if ($cuenta[2] == 'N' && $cuenta[3] == 'S') {
                                $cuentaCredito = $cuenta[0];
                                $cc = $cuenta[1];
    
                                $valuesConsumo = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
                                mysqli_query($linkbd, $valuesConsumo);
                            }
                        }
                        break;
    
                    case 3:
                        $sqlServicio = "SELECT subsidio_cf_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[id_servicio]' ";
                        $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));
    
                        $codigo = $rowServicio['subsidio_cf_u'];
                        $servicio = $rowServicio['nombre'];
                        $descripcion = "Subsidio cargo fijo";
                        $valor = $rowDetalleFacturacion['debito'];
                        $cuentas = encuentraCuentas($codigo, 'SB', '10');

                        foreach ($cuentas as $key => $cuenta) {
                            
                            if ($cuenta[2] == 'S' && $cuenta[3] == 'N') {
                                $cuentaDebito = $cuenta[0];
                                $cc = $cuenta[1];
    
                                $valuesSubsidioCF = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
                                mysqli_query($linkbd, $valuesSubsidioCF);
                            } 
                            else if ($cuenta[2] == 'N' && $cuenta[3] == 'S') {
                                $cuentaCredito = $cuenta[0];
                                $cc = $cuenta[1];
    
                                $valuesSubsidioCF = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
                                mysqli_query($linkbd, $valuesSubsidioCF);
                            }
                        }

                        break;
    
                    case 4:
                        $sqlServicio = "SELECT subsidio_cs_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[id_servicio]' ";
                        $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));
    
                        $codigo = $rowServicio['subsidio_cs_u'];
                        $servicio = $rowServicio['nombre'];
                        $descripcion = "Subsidio consumo";
                        $valor = $rowDetalleFacturacion['debito'];
                        $cuentas = encuentraCuentas($codigo, 'SB', '10');

                        foreach ($cuentas as $key => $cuenta) {
                            
                            if ($cuenta[2] == 'S' && $cuenta[3] == 'N') {
                                $cuentaDebito = $cuenta[0];
                                $cc = $cuenta[1];
    
                                $valuesSubsidioCS = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
                                mysqli_query($linkbd, $valuesSubsidioCS);
                            } 
                            else if ($cuenta[2] == 'N' && $cuenta[3] == 'S') {
                                $cuentaCredito = $cuenta[0];
                                $cc = $cuenta[1];
    
                                $valuesSubsidioCS = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
                                mysqli_query($linkbd, $valuesSubsidioCS);
                            }
                        }

                        break;
    
                    case 5:
                        $sqlServicio = "SELECT contribucion_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[id_servicio]' ";
                        $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));
    
                        $codigo = $rowServicio['contribucion_u'];
                        $servicio = $rowServicio['nombre'];
                        $descripcion = "Contribución";
                        $valor = $rowDetalleFacturacion['credito'];
                        $cuentas = encuentraCuentas($codigo, 'SC', '10');

                        foreach ($cuentas as $key => $cuenta) {
                            
                            if ($cuenta[2] == 'S' && $cuenta[3] == 'N') {
                                $cuentaDebito = $cuenta[0];
                                $cc = $cuenta[1];
    
                                $valuesContribuccion = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
                                mysqli_query($linkbd, $valuesContribuccion);
                            } 
                            else if ($cuenta[2] == 'N' && $cuenta[3] == 'S') {
                                $cuentaCredito = $cuenta[0];
                                $cc = $cuenta[1];
    
                                $valuesContribuccion = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
                                mysqli_query($linkbd, $valuesContribuccion);
                            }
                        }
                        break;
                    
                    case 10:
                        $sqlServicio = "SELECT interes_moratorio, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[id_servicio]' ";
                        $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));
    
                        $codigo = $rowServicio['interes_moratorio'];
                        $servicio = $rowServicio['nombre'];
                        $descripcion = "Contribución";
                        $valor = $rowDetalleFacturacion['credito']; 
                        $cuentas = encuentraCuentas($codigo, 'SM', '10');

                        foreach ($cuentas as $key => $cuenta) {
                            
                            if ($cuenta[2] == 'S' && $cuenta[3] == 'N') {
                                $cuentaDebito = $cuenta[0];
                                $cc = $cuenta[1];
    
                                $valuesInteresMora = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
                                mysqli_query($linkbd, $valuesInteresMora);
                            } 
                            else if ($cuenta[2] == 'N' && $cuenta[3] == 'S') {
                                $cuentaCredito = $cuenta[0];
                                $cc = $cuenta[1];
    
                                $valuesInteresMora = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
                                mysqli_query($linkbd, $valuesInteresMora);
                            }
                        }
                        break;
                }
            }
        }

        $queryCab = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, estado) VALUES \n" . implode(",\n",$valuesCab);
        mysqli_query($linkbd,$queryCab);

        $out['guardado'] = true;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();