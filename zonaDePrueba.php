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
        echo $query;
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
            
            switch ($rowDetalleFacturacion['id_tipo_cobro']) {
                case 1:
                    $sqlServicio = "SELECT cargo_fijo_u, nombre FROM srvservicios WHERE id = '$rowDetalleFacturacion[id_servicio]' ";
                    $rowServicio = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlServicio));

                    $cuentas = encuentraCuentas($rowServicio['cargo_fijo_u'], 'SC', '10');

                    foreach ($cuentas as $key => $cuenta) {
                        
                        echo $cuentas[$key][0] . ", ";
                    }
                break;
                
                default:
                    # code...
                break;
            }
        }
    }
?>