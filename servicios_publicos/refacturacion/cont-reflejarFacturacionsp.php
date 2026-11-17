<?php
    require_once '../../comun.inc';
    require '../../funciones.inc';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
    ini_set('max_execution_time',9999999999);

    $out = ['error' => false];

    $action = "show";

    // CACHÉ OPTIMIZADO para cuentas - evita N+1 queries
    $cuentasCache = [];
    
    function concepto_cuentasn2_cached($concepto, $tipo, $modulo, $centrocosto, $fecha, &$cache, &$linkbd) {
        $cacheKey = "$concepto-$tipo-$modulo-$centrocosto-$fecha";
        
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }
        
        $valor = [];
        
        $sqlr="SELECT DISTINCT cuenta,tipocuenta,debito,credito FROM conceptoscontables_det T2 WHERE tipo='$tipo' AND codigo='$concepto' AND modulo=$modulo AND cc='$centrocosto' AND debito='S' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE fechainicial <= '$fecha' AND modulo='$modulo' AND tipo='$tipo' AND CC='$centrocosto' AND codigo='$concepto' AND debito='S')";
        
        $res = mysqli_query($linkbd, $sqlr);
        $con = 0;
        while($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
            $valor[$con][0]=$r[0];
            $valor[$con][1]=$r[1];
            $valor[$con][2]=$r[2];
            $valor[$con][3]=$r[3];
            $con+=1;
        }
        
        $sqlr="SELECT DISTINCT cuenta,tipocuenta,debito,credito FROM conceptoscontables_det T2 WHERE tipo='$tipo' AND codigo='$concepto' AND modulo=$modulo AND cc='$centrocosto' AND credito='S' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE fechainicial <= '$fecha' AND modulo='$modulo' AND tipo='$tipo' AND CC='$centrocosto' AND codigo='$concepto' AND credito='S')";
        
        $res=mysqli_query($linkbd, $sqlr);
        while($r=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
            $valor[$con][0]=$r[0];
            $valor[$con][1]=$r[1];
            $valor[$con][2]=$r[2];
            $valor[$con][3]=$r[3];
            $con+=1;
        }
        
        $cache[$cacheKey] = $valor;
        return $valor;
    }

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }
    
    if ($action == "show") {
       
    }

    if ($action == "reflejar") {

        $corteId = $_GET['periodo'];

        $sqlCorte = "SELECT fecha_impresion, YEAR(fecha_impresion) FROM srvcortes WHERE numero_corte = $corteId";
        $rowCorte = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorte)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

        $fechaCorte = $rowCorte['fecha_impresion'];
        $vigencia = $rowCorte['YEAR(fecha_impresion)'];
    
        $idTipoCobro = ("7, 8");
        $facturas = [];
        $detallesFactura = [];

        //Definidos
        $codigoComprobante = '29';

        $sqlCorteDetalle = "SELECT MIN(numero_facturacion), MAX(numero_facturacion) FROM srvcortes_detalle WHERE id_corte = $corteId ORDER BY id ASC";
        $rowCorteDetalle = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorteDetalle)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $menor = $rowCorteDetalle[0];
        $mayor = $rowCorteDetalle[1];

        // Limpiar datos antiguos
        $queryClearCab = "DELETE FROM comprobante_cab WHERE tipo_comp = '$codigoComprobante' AND numerotipo >= '$menor' AND numerotipo <= '$mayor'";
        mysqli_query($linkbd, $queryClearCab);

        $queryClearDet = "DELETE FROM comprobante_det WHERE tipo_comp = '$codigoComprobante' AND numerotipo >= '$menor' AND numerotipo <= '$mayor'";
        mysqli_query($linkbd, $queryClearDet);

        // Obtener todas las facturas
        $sqlDetalleCorte = "SELECT numero_facturacion FROM srvcortes_detalle WHERE id_corte = $corteId ORDER BY id ASC";
        $resDetalleCorte = mysqli_query($linkbd, $sqlDetalleCorte);
        while ($rowDetalleCorte = $resDetalleCorte instanceof \mysqli_result ? mysqli_fetch_row($resDetalleCorte) : null) {
            array_push($facturas, $rowDetalleCorte);
        }

        // OPTIMIZACIÓN: Batch insert de cabeceras
        if (!empty($facturas)) {
            $valuesCab = [];
            foreach ($facturas as $factura) {
                $numeroFactura = $factura[0];
                $valuesCab[] = "('$numeroFactura', '$codigoComprobante', '$fechaCorte', 'Facturacion numero $numeroFactura', 0, 0, '1')";
            }
            $sqlComprobanteCabecera = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total_debito, total_credito, estado) VALUES " . implode(",", $valuesCab);
            mysqli_query($linkbd, $sqlComprobanteCabecera);
        }

        // Obtener TODOS los detalles de una sola vez
        $sqlDetalleFacturacion = "SELECT T.cedulanit, DF.numero_facturacion, DF.id_servicio, DF.id_tipo_cobro, DF.credito, DF.debito FROM srvdetalles_facturacion AS DF INNER JOIN srvclientes AS C ON DF.id_cliente = C.id INNER JOIN terceros AS T ON C.id_tercero = T.id_tercero WHERE DF.corte = $corteId AND DF.tipo_movimiento = '101' AND DF.id_tipo_cobro != '7' AND DF.id_tipo_cobro != '8' AND (DF.debito > 0 OR DF.credito > 0) ORDER BY DF.numero_facturacion ASC, DF.id_servicio ASC, DF.id_tipo_cobro ASC";
        $resDetalleFacturacion = mysqli_query($linkbd, $sqlDetalleFacturacion);
        while ($rowDetalleFacturacion = $resDetalleFacturacion instanceof \mysqli_result ? mysqli_fetch_row($resDetalleFacturacion) : null) {
            array_push($detallesFactura, $rowDetalleFacturacion);
        }

        // OPTIMIZACIÓN: Pre-cargar TODOS los servicios (evita N+1)
        $serviciosCache = [];
        $sqlServicios = "SELECT id, cargo_fijo_u, consumo_u, subsidio_cf_u, subsidio_cs_u, contribucion_u, nombre, cc FROM srvservicios";
        $resServicios = mysqli_query($linkbd, $sqlServicios);
        while ($rowServ = $resServicios instanceof \mysqli_result ? mysqli_fetch_assoc($resServicios) : null) {
            $serviciosCache[$rowServ['id']] = $rowServ;
        }

        // OPTIMIZACIÓN: Usar transacciones para mejor rendimiento
        mysqli_query($linkbd, "START TRANSACTION");

        // OPTIMIZACIÓN: Batch inserts en lugar de inserts individuales
        $valuesDetalles = [];
        $valuesContador = 0;
        $maxBatch = 500; // Insertar en lotes de 500

        foreach ($detallesFactura as $key => $detalle) {
            $cedulaId = $detalle[0];
            $numeroFactura = $detalle[1];
            $servicioId = $detalle[2];
            $tipoCobroId = $detalle[3];
            $credito = $detalle[4];
            $debito = $detalle[5];

            // Obtener servicio del caché
            if (!isset($serviciosCache[$servicioId])) {
                continue; // Saltar si no existe el servicio
            }
            $rowServicio = $serviciosCache[$servicioId];

            switch ($tipoCobroId) {
                case 1: // Cargo fijo
                    $codigo = $rowServicio['cargo_fijo_u'];
                    $servicio = $rowServicio['nombre'];
                    $descripcion = "Cargo fijo";
                    $cc = $rowServicio['cc'];
                    $valor = $credito;
                    $cuentas = concepto_cuentasn2_cached($codigo, 'SS', 10, $cc, $fechaCorte, $cuentasCache, $linkbd);

                    for ($i = 0; $i < count(is_countable($cuentas) ? $cuentas : (array) $cuentas); $i++) {
                        if ($cuentas[$i][3] == 'N' && $cuentas[$i][2] == 'S') { // debito
                            $cuentaDebito = $cuentas[$i][0];
                            $valuesDetalles[] = "('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
                            $valuesContador++;
                        }
                        if ($cuentas[$i][3] == 'S' && $cuentas[$i][2] == 'N') { // credito
                            $cuentaCredito = $cuentas[$i][0];
                            $valuesDetalles[] = "('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
                            $valuesContador++;
                        }
                    }
                    break;

                case 2: // Consumo
                    $codigo = $rowServicio['consumo_u'];
                    $servicio = $rowServicio['nombre'];
                    $descripcion = "Consumo";
                    $cc = $rowServicio['cc'];
                    $valor = $credito;
                    $cuentas = concepto_cuentasn2_cached($codigo, 'CL', 10, $cc, $fechaCorte, $cuentasCache, $linkbd);

                    for ($i = 0; $i < count(is_countable($cuentas) ? $cuentas : (array) $cuentas); $i++) {
                        if ($cuentas[$i][3] == 'N' && $cuentas[$i][2] == 'S') { // debito
                            $cuentaDebito = $cuentas[$i][0];
                            $valuesDetalles[] = "('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
                            $valuesContador++;
                        }
                        if ($cuentas[$i][3] == 'S' && $cuentas[$i][2] == 'N') { // credito
                            $cuentaCredito = $cuentas[$i][0];
                            $valuesDetalles[] = "('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
                            $valuesContador++;
                        }
                    }
                    break;

                case 3: // Subsidio cargo fijo
                    $codigo = $rowServicio['subsidio_cf_u'];
                    $servicio = $rowServicio['nombre'];
                    $descripcion = "Subsidio cargo fijo";
                    $cc = $rowServicio['cc'];
                    $valor = $debito;
                    $cuentas = concepto_cuentasn2_cached($codigo, 'SB', 10, $cc, $fechaCorte, $cuentasCache, $linkbd);

                    for ($i = 0; $i < count(is_countable($cuentas) ? $cuentas : (array) $cuentas); $i++) {
                        if ($cuentas[$i][3] == 'N' && $cuentas[$i][2] == 'S') { // debito
                            $cuentaDebito = $cuentas[$i][0];
                            $valuesDetalles[] = "('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
                            $valuesContador++;
                        }
                        if ($cuentas[$i][3] == 'S' && $cuentas[$i][2] == 'N') { // credito
                            $cuentaCredito = $cuentas[$i][0];
                            $valuesDetalles[] = "('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
                            $valuesContador++;
                        }
                    }
                    break;

                case 4: // Subsidio consumo
                    $codigo = $rowServicio['subsidio_cs_u'];
                    $servicio = $rowServicio['nombre'];
                    $descripcion = "Subsidio consumo";
                    $cc = $rowServicio['cc'];
                    $valor = $debito;
                    $cuentas = concepto_cuentasn2_cached($codigo, 'SB', 10, $cc, $fechaCorte, $cuentasCache, $linkbd);

                    for ($i = 0; $i < count(is_countable($cuentas) ? $cuentas : (array) $cuentas); $i++) {
                        if ($cuentas[$i][3] == 'N' && $cuentas[$i][2] == 'S') { // debito
                            $cuentaDebito = $cuentas[$i][0];
                            $valuesDetalles[] = "('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
                            $valuesContador++;
                        }
                        if ($cuentas[$i][3] == 'S' && $cuentas[$i][2] == 'N') { // credito
                            $cuentaCredito = $cuentas[$i][0];
                            $valuesDetalles[] = "('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
                            $valuesContador++;
                        }
                    }
                    break;

                case 5: // Contribución
                    $codigo = $rowServicio['contribucion_u'];
                    $servicio = $rowServicio['nombre'];
                    $descripcion = "Contribución";
                    $cc = $rowServicio['cc'];
                    $valor = $credito;
                    $cuentas = concepto_cuentasn2_cached($codigo, 'SC', 10, $cc, $fechaCorte, $cuentasCache, $linkbd);

                    for ($i = 0; $i < count(is_countable($cuentas) ? $cuentas : (array) $cuentas); $i++) {
                        if ($cuentas[$i][3] == 'N' && $cuentas[$i][2] == 'S') { // debito
                            $cuentaDebito = $cuentas[$i][0];
                            $valuesDetalles[] = "('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
                            $valuesContador++;
                        }
                        if ($cuentas[$i][3] == 'S' && $cuentas[$i][2] == 'N') { // credito
                            $cuentaCredito = $cuentas[$i][0];
                            $valuesDetalles[] = "('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
                            $valuesContador++;
                        }
                    }
                    break;

                case 11: // Descuento
                    if ($servicioId == 1) {
                        $codigo = '01';
                        $servicio = "ACUEDUCTO";
                        $cc = '01';
                    } else if ($servicioId == 2) {
                        $codigo = '02';
                        $servicio = "ALCANTARILLADO";
                        $cc = '02';
                    } else {
                        $codigo = '03';
                        $servicio = "ASEO";
                        $cc = '03';
                    }

                    $descripcion = "Descuento";
                    $valor = $debito;
                    $cuentas = concepto_cuentasn2_cached($codigo, 'SD', 10, $cc, $fechaCorte, $cuentasCache, $linkbd);

                    for ($i = 0; $i < count(is_countable($cuentas) ? $cuentas : (array) $cuentas); $i++) {
                        if ($cuentas[$i][3] == 'N' && $cuentas[$i][2] == 'S') { // debito
                            $cuentaDebito = $cuentas[$i][0];
                            $valuesDetalles[] = "('$codigoComprobante $numeroFactura', '$cuentaDebito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', $valor, 0, '1', '$vigencia')";
                            $valuesContador++;
                        }
                        if ($cuentas[$i][3] == 'S' && $cuentas[$i][2] == 'N') { // credito
                            $cuentaCredito = $cuentas[$i][0];
                            $valuesDetalles[] = "('$codigoComprobante $numeroFactura', '$cuentaCredito', '$cedulaId', '$cc', '$descripcion del servicio $servicio de la factura $numeroFactura', 0, $valor, '1', '$vigencia')";
                            $valuesContador++;
                        }
                    }
                    break;
            }

            // Ejecutar batch insert cuando se alcanza el límite
            if ($valuesContador >= $maxBatch) {
                $sqlInsert = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES " . implode(",", $valuesDetalles);
                mysqli_query($linkbd, $sqlInsert);
                $valuesDetalles = [];
                $valuesContador = 0;
            }
        }

        // Insertar registros restantes
        if (!empty($valuesDetalles)) {
            $sqlInsert = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES " . implode(",", $valuesDetalles);
            mysqli_query($linkbd, $sqlInsert);
        }

        // Finalizar transacción
        mysqli_query($linkbd, "COMMIT");
        
        $out['guardado'] = true;
        mysqli_close($linkbd);
        $resDetalleCorte instanceof \mysqli_result ? mysqli_free_result($resDetalleCorte) : null;
        $resDetalleFacturacion instanceof \mysqli_result ? mysqli_free_result($resDetalleFacturacion) : null;
        
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();