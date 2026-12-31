<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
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

        // Obtener todas las facturas
        $sqlDetalleCorte = "SELECT numero_facturacion FROM srvcortes_detalle WHERE id_corte = $corteId ORDER BY id ASC";
        $resDetalleCorte = mysqli_query($linkbd, $sqlDetalleCorte);
        while ($rowDetalleCorte = $resDetalleCorte instanceof \mysqli_result ? mysqli_fetch_row($resDetalleCorte) : null) {
            array_push($facturas, $rowDetalleCorte);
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

        /** @var array<string, list<array{0: string, 1: string, 2: string, 3: string, 4: float, 5: float}>> $voucherLinesByInvoice the lines of each invoice's voucher, in the legacy order */
        $voucherLinesByInvoice = [];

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
                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaDebito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) $valor, (float) 0];
                        }
                        if ($cuentas[$i][3] == 'S' && $cuentas[$i][2] == 'N') { // credito
                            $cuentaCredito = $cuentas[$i][0];
                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaCredito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) 0, (float) $valor];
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
                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaDebito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) $valor, (float) 0];
                        }
                        if ($cuentas[$i][3] == 'S' && $cuentas[$i][2] == 'N') { // credito
                            $cuentaCredito = $cuentas[$i][0];
                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaCredito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) 0, (float) $valor];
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
                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaDebito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) $valor, (float) 0];
                        }
                        if ($cuentas[$i][3] == 'S' && $cuentas[$i][2] == 'N') { // credito
                            $cuentaCredito = $cuentas[$i][0];
                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaCredito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) 0, (float) $valor];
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
                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaDebito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) $valor, (float) 0];
                        }
                        if ($cuentas[$i][3] == 'S' && $cuentas[$i][2] == 'N') { // credito
                            $cuentaCredito = $cuentas[$i][0];
                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaCredito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) 0, (float) $valor];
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
                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaDebito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) $valor, (float) 0];
                        }
                        if ($cuentas[$i][3] == 'S' && $cuentas[$i][2] == 'N') { // credito
                            $cuentaCredito = $cuentas[$i][0];
                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaCredito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) 0, (float) $valor];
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
                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaDebito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) $valor, (float) 0];
                        }
                        if ($cuentas[$i][3] == 'S' && $cuentas[$i][2] == 'N') { // credito
                            $cuentaCredito = $cuentas[$i][0];
                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaCredito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) 0, (float) $valor];
                        }
                    }
                    break;
            }
        }


        /* Each invoice's voucher (type 29, the invoice number) is written again through VoucherStore, all in one
           transaction: a refused voucher (closed period, unbalanced, closed bank reconciliation) leaves every stored
           voucher as it was. An invoice without accounting lines keeps no voucher. */
        $voucherStore = new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd);
        $voucherGuard = \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) ($_SESSION['cedulausu'] ?? ''));
        $invoiceNumbers = array_values(array_unique(array_merge(
            array_map(static fn (array $factura): string => (string) $factura[0], $facturas),
            array_map('strval', array_keys($voucherLinesByInvoice)),
        )));
        $currentInvoice = '';
        $linkbd->begin_transaction();
        try {
            foreach ($invoiceNumbers as $currentInvoice) {
                $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $codigoComprobante, (int) $currentInvoice);
                if (empty($voucherLinesByInvoice[$currentInvoice])) {
                    if ($voucherStore->reader()->headerDates($voucherKey) !== []) {
                        $voucherStore->delete($voucherKey, $voucherGuard);
                    }
                    continue;
                }
                $voucherStore->rewrite(
                    $voucherKey,
                    (string) $fechaCorte,
                    "Facturacion numero $currentInvoice",
                    array_map(static fn (array $line): \Modules\Contabilidad\Comprobante\ComprobanteLine => \Modules\Contabilidad\Comprobante\ComprobanteLine::of(...$line), $voucherLinesByInvoice[$currentInvoice]),
                    \Modules\Contabilidad\Comprobante\CabeceraTotals::Zero,
                    $voucherGuard,
                );
            }
            $linkbd->commit();
            $out['guardado'] = true;
        } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
            $linkbd->rollback();
            $out['guardado'] = false;
            $out['msg'] = "Factura $currentInvoice: " . $e->getMessage();
        }
        mysqli_close($linkbd);
        $resDetalleCorte instanceof \mysqli_result ? mysqli_free_result($resDetalleCorte) : null;
        $resDetalleFacturacion instanceof \mysqli_result ? mysqli_free_result($resDetalleFacturacion) : null;
        
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();