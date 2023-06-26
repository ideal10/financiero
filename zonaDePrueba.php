<?php
    require_once 'comun.inc';
    require 'funciones.inc';
    session_start();

    $linkbd = conectar_v7();
    $linkbd -> set_charset("utf8"); 
    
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
        
        $query = "SELECT cuenta, cc, debito, credito FROM conceptoscontables_det WHERE codigo = '$codigo' AND tipo = '$tipo' AND modulo = '$modulo'";
        $respuesta = mysqli_query($linkbd, $query);
        while ($row = mysqli_fetch_row($respuesta)) {

            array_push($arrayCuentas, $row);
        }

        mysqli_close($linkbd);

        return $arrayCuentas;
    }

    //LLegaran por POST
    $corteId = 1;
    $fechaCorte = "2023-06-09";
    $vigencia = "2023";

    //Definidos
    $codigoComprobante = '29';

    $sqlCorteDetalle = "SELECT numero_facturacion, id_cliente FROM srvcortes_detalle WHERE id_corte = $corteId LIMIT 1";
    $resCorteDetalle = mysqli_query($linkbd, $sqlCorteDetalle);
    while ($rowCorteDetalle = mysqli_fetch_assoc($resCorteDetalle)) {
        
        $numeroFactura = $rowCorteDetalle['numero_facturacion'];
        $clienteId = $rowCorteDetalle['id_cliente'];
        $cedulaId = encuentraDocumentoTerceroConIdCliente($clienteId);

        //Creacion de cabecera de comprobante contable 
        $sqlContCab = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, estado) VALUES ($numeroFactura, 29, '$fechaCorte', 'Liquidación de factura número $numeroFactura', '1')";
        // mysqli_query($linkbd, $sqlContCab);

        $sqlDetalleFacturacion = "SELECT id_cliente, id_servicio, id_tipo_cobro, credito, debito FROM srvdetalles_facturacion WHERE numero_facturacion = $numeroFactura AND tipo_movimiento = '101' ORDER BY id_servicio, id_tipo_cobro ASC";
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
                    break;

                case 2:
                    $sqlServicio = "SELECT consumo_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[id_servicio]' ";
                    $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));

                    $codigo = $rowServicio['consumo_u'];
                    $servicio = $rowServicio['nombre'];
                    $descripcion = "Consumo";
                    break;

                case 3:
                    $sqlServicio = "SELECT subsidio_cf_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[id_servicio]' ";
                    $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));

                    $codigo = $rowServicio['subsidio_cf_u'];
                    $servicio = $rowServicio['nombre'];
                    $descripcion = "Subsidio cargo fijo";
                    break;

                case 4:
                    $sqlServicio = "SELECT subsidio_cs_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[id_servicio]' ";
                    $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));

                    $codigo = $rowServicio['subsidio_cs_u'];
                    $servicio = $rowServicio['nombre'];
                    $descripcion = "Subsidio consumo";
                    break;

                case 5:
                    $sqlServicio = "SELECT contribucion_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[id_servicio]' ";
                    $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));

                    $codigo = $rowServicio['contribucion_u'];
                    $servicio = $rowServicio['nombre'];
                    $descripcion = "Contribución";
                    break;
                
                case 10:
                    # code...
                    break;
            }

            $valor = $rowDetalleFacturacion['credito'];
            $cuentas = encuentraCuentas($codigo, 'SC', '10');

            foreach ($cuentas as $key => $cuenta) {
                
                if ($cuenta[$key][2] == 'S' && $cuenta[$key][3] == 'N') {
                    $cuentaDebito = $cuenta[$key][0];
                    $cc = $cuenta[$key][1];

                    $queryDeb = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
                    
                } 
                else if ($cuenta[$key][2] == 'N' && $cuenta[$key][3] == 'S') {
                    $cuentaCredito = $cuenta[$key][0];
                    $cc = $cuenta[$key][1];

                    $queryDeb = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
                }
            }

            
        }
    }
?>