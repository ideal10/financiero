<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../comun.inc';
    require '../../funciones.inc';
    require "../../funcionesSP.inc.php";
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
    ini_set('max_execution_time',9999999999);

    $out = ['error' => false];

    $action = "show";

    function encuentraCuentas($codigo, $tipo, $modulo) {

        $linkbd = conectar_v7();
        $arrayCuentas = [];
        
        $query = "SELECT cuenta, cc, debito, credito FROM conceptoscontables_det WHERE codigo = '$codigo' AND tipo = '$tipo' AND modulo = '$modulo' ORDER BY debito DESC ";
        $respuesta = mysqli_query($linkbd, $query);
        while ($row = $respuesta instanceof \mysqli_result ? mysqli_fetch_row($respuesta) : null) {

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
        $rowCorte = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorte)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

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
        $rowCorteDetalle = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorteDetalle)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $menor = $rowCorteDetalle[0];
        $mayor = $rowCorteDetalle[1];

        $sqlDetalleCorte = "SELECT numero_facturacion FROM srvcortes_detalle WHERE id_corte = $corteId ORDER BY id ASC";
        $resDetalleCorte = mysqli_query($linkbd, $sqlDetalleCorte);
        while ($rowDetalleCorte = $resDetalleCorte instanceof \mysqli_result ? mysqli_fetch_row($resDetalleCorte) : null) {
            
            array_push($facturas, $rowDetalleCorte);
        }

        /** @var array<string, list<array{0: string, 1: string, 2: string, 3: string, 4: float, 5: float}>> $voucherLinesByInvoice the lines of each invoice's voucher, in the legacy order */
        $voucherLinesByInvoice = [];

        $sqlDetalleFacturacion = "
            SELECT 
                T.cedulanit, 
                DF.numero_facturacion, 
                DF.id_servicio, 
                DF.id_tipo_cobro, 
                DF.credito, 
                DF.debito,
                DF.tipo_movimiento
            FROM 
                srvdetalles_facturacion AS DF 
            INNER JOIN 
                srvclientes AS C ON DF.id_cliente = C.id 
            INNER JOIN 
                terceros AS T ON C.id_tercero = T.id_tercero 
            WHERE 
                DF.corte = $corteId 
                AND (DF.tipo_movimiento = 101 OR DF.tipo_movimiento = 204)
                AND DF.id_tipo_cobro NOT IN (7, 8, 10)
                AND (DF.debito > 0 OR DF.credito > 0) 
            ORDER BY 
                DF.numero_facturacion ASC, 
                DF.id_servicio ASC, 
                DF.tipo_movimiento ASC,
                DF.id_tipo_cobro ASC";
        $resDetalleFacturacion = mysqli_query($linkbd, $sqlDetalleFacturacion);
        while ($rowDetalleFacturacion = $resDetalleFacturacion instanceof \mysqli_result ? mysqli_fetch_row($resDetalleFacturacion) : null) {
            
            array_push($detallesFactura, $rowDetalleFacturacion);
        }

        foreach ($detallesFactura as $key => $detalle) {
           
            $cedula = "";
            $numeroFactura = "";
            $servicioId = "";
            $tipoCobroId = "";
            $credito = "";
            $debito = "";

            $cedulaId = $detalle[0];
            $numeroFactura = $detalle[1];
            $servicioId = $detalle[2];
            $tipoCobroId = $detalle[3];
            $credito = $detalle[4];
            $debito = $detalle[5];
            $tipoMovimiento = $detalle[6];

            switch ($tipoCobroId) {
                case 1:
                    if ($tipoMovimiento == 101) {
                        $sqlServicio = "SELECT cargo_fijo_u, nombre, cc FROM srvservicios WHERE id = '$servicioId'";
                        $rowServicio = ($legacyQueryResult = mysqli_query($linkbd, $sqlServicio)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
    
                        $codigo = $rowServicio['cargo_fijo_u'];
                        $servicio = $rowServicio['nombre'];
                        $descripcion = "Cargo fijo";
                        $cc = $rowServicio['cc'];
    
                        $valor = $credito;
                        $cuentas = concepto_cuentasn2($codigo,'SS',10,$cc,$fechaCorte);
    
                        for ($i=0; $i < count(is_countable($cuentas) ? $cuentas : (array) $cuentas); $i++) { 
    
                            //debito
                            if($cuentas[$i][3] == 'N' and $cuentas[$i][2] == 'S') {
                                
                                $cuentaDebito = $cuentas[$i][0];
    
                                $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaDebito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) $valor, (float) 0];
                            }
    
                            //credito
                            if($cuentas[$i][3] == 'S' and $cuentas[$i][2] == 'N') {
                                
                                $cuentaCredito = $cuentas[$i][0];
            
                                $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaCredito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) 0, (float) $valor];
                            }
                        }
                    } else if ($tipoMovimiento == 204) {
                        $voucherLinesByInvoice[$numeroFactura][] = ["240790001", "$cedulaId", "02", "anticipo de la factura $numeroFactura", (float) $debito, (float) 0];

                        $voucherLinesByInvoice[$numeroFactura][] = ["131802001", "$cedulaId", "02", "anticipo de la factura $numeroFactura", (float) 0, (float) $debito];
                    }
                break;
                
                case 2:
                    if ($tipoMovimiento == 101) {
                        $sqlServicio = "SELECT consumo_u, nombre, cc FROM srvservicios WHERE id = '$servicioId' ";
                        $rowServicio = ($legacyQueryResult = mysqli_query($linkbd, $sqlServicio)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
    
                        $codigo = $rowServicio['consumo_u'];
                        $servicio = $rowServicio['nombre'];
                        $descripcion = "Consumo";
                        $valor = $credito;
                        $cuentas = concepto_cuentasn2($codigo,'CL',10,$cc,$fechaCorte);
    
                        for ($i=0; $i < count(is_countable($cuentas) ? $cuentas : (array) $cuentas); $i++) { 
    
                            //debito
                            if($cuentas[$i][3] == 'N' and $cuentas[$i][2] == 'S') {
                                
                                $cuentaDebito = $cuentas[$i][0];
    
                                $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaDebito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) $valor, (float) 0];
                            }
    
                            //credito
                            if($cuentas[$i][3] == 'S' and $cuentas[$i][2] == 'N') {
                                
                                $cuentaCredito = $cuentas[$i][0];
            
                                $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaCredito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) 0, (float) $valor];
                            }
                        }
                    } else if ($tipoMovimiento == 204) {
                        $voucherLinesByInvoice[$numeroFactura][] = ["240790001", "$cedulaId", "02", "anticipo de la factura $numeroFactura", (float) $debito, (float) 0];

                        $voucherLinesByInvoice[$numeroFactura][] = ["131802001", "$cedulaId", "02", "anticipo de la factura $numeroFactura", (float) 0, (float) $debito];
                    }
                break;

                case 3: 
                    $sqlServicio = "SELECT subsidio_cf_u, nombre FROM srvservicios WHERE id = '$servicioId' ";
                    $rowServicio = ($legacyQueryResult = mysqli_query($linkbd, $sqlServicio)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

                    $codigo = $rowServicio['subsidio_cf_u'];
                    $servicio = $rowServicio['nombre'];
                    $descripcion = "Subsidio cargo fijo";
                    $valor = $debito;
                    $cuentas = concepto_cuentasn2($codigo,'SB',10,$cc,$fechaCorte);
                    
                    for ($i=0; $i < count(is_countable($cuentas) ? $cuentas : (array) $cuentas); $i++) { 

                        //debito
                        if($cuentas[$i][3] == 'N' and $cuentas[$i][2] == 'S') {
                            
                            $cuentaDebito = $cuentas[$i][0];

                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaDebito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) $valor, (float) 0];
                        }

                        //credito
                        if($cuentas[$i][3] == 'S' and $cuentas[$i][2] == 'N') {
                            
                            $cuentaCredito = $cuentas[$i][0];
        
                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaCredito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) 0, (float) $valor];
                        }
                    }
                break;

                case 4:
                    $sqlServicio = "SELECT subsidio_cs_u, nombre FROM srvservicios WHERE id = '$servicioId' ";
                    $rowServicio = ($legacyQueryResult = mysqli_query($linkbd, $sqlServicio)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

                    $codigo = $rowServicio['subsidio_cs_u'];
                    $servicio = $rowServicio['nombre'];
                    $descripcion = "Subsidio consumo";
                    $valor = $debito;
                    $cuentas = concepto_cuentasn2($codigo,'SB',10,$cc,$fechaCorte);

                    for ($i=0; $i < count(is_countable($cuentas) ? $cuentas : (array) $cuentas); $i++) { 

                        //debito
                        if($cuentas[$i][3] == 'N' and $cuentas[$i][2] == 'S') {
                            
                            $cuentaDebito = $cuentas[$i][0];

                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaDebito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) $valor, (float) 0];
                        }

                        //credito
                        if($cuentas[$i][3] == 'S' and $cuentas[$i][2] == 'N') {
                            
                            $cuentaCredito = $cuentas[$i][0];
        
                            $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaCredito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) 0, (float) $valor];
                        }
                    }
            break;

            case 5:
                $sqlServicio = "SELECT contribucion_u, nombre FROM srvservicios WHERE id = '$servicioId' ";
                $rowServicio = ($legacyQueryResult = mysqli_query($linkbd, $sqlServicio)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

                $codigo = $rowServicio['contribucion_u'];
                $servicio = $rowServicio['nombre'];
                $descripcion = "Contribución";
                $valor = $credito;
                $cuentas = concepto_cuentasn2($codigo,'SC',10,$cc,$fechaCorte);

                for ($i=0; $i < count(is_countable($cuentas) ? $cuentas : (array) $cuentas); $i++) { 

                    //debito
                    if($cuentas[$i][3] == 'N' and $cuentas[$i][2] == 'S') {
                        
                        $cuentaDebito = $cuentas[$i][0];

                        $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaDebito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) $valor, (float) 0];
                    }

                    //credito
                    if($cuentas[$i][3] == 'S' and $cuentas[$i][2] == 'N') {
                        
                        $cuentaCredito = $cuentas[$i][0];
    
                        $voucherLinesByInvoice[$numeroFactura][] = ["$cuentaCredito", "$cedulaId", "$cc", "$descripcion del servicio $servicio de la factura $numeroFactura", (float) 0, (float) $valor];
                    }
                }
            break;

                default:
                    # code...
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