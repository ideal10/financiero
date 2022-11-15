<?php

use Illuminate\Contracts\Auth\Guard;

    require '../../../comun.inc';
    require '../../../funciones.inc';

    $linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if ($action == 'datosIniciales') {

        $consecutivo = "";
        $consecutivo = selconsecutivo('alm_entrada_servicio_cab', 'consecutivo');
        $out['consecutivo'] = $consecutivo;
    }

    if ($action == 'listadoRP') {

        $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
        $datosCabecera = array();

        $sqlDetalle = "SELECT idrp, SUM(valor), vigencia, LEFT(productoservicio, 1), destino_compra FROM ccpetdc_detalle WHERE vigencia='$vigusu' GROUP BY idrp";
		$resDetalle = mysqli_query($linkbd, $sqlDetalle);
        while ($rowDetalle = mysqli_fetch_row($resDetalle)) {
            
            if ($rowDetalle[4] == '01') {
                if ($rowDetalle[3] >= 5) {

                    $sqlEntradaServicio = "SELECT SUM(valor) FROM alm_entrada_servicio_cab WHERE rp = $rowDetalle[0] AND fecha LIKE '%".$rowDetalle[2]."%' ";
                    $rowEntradaServicio = mysqli_fetch_row(mysqli_query($linkbd, $sqlEntradaServicio));
        
                    
                    if ($rowDetalle[1] >= $rowEntradaServicio[0]) {
        
                        $saldoDisponible = 0;
                        $datos = array();
    
                        $saldoDisponible = $rowDetalle[1] - $rowEntradaServicio[0];
        
                        $sqlrp="SELECT fecha,detalle,valor,vigencia,tercero FROM ccpetrp WHERE consvigencia='$rowDetalle[0]' and vigencia='$vigusu'";
                        $rowrp = mysqli_fetch_row(mysqli_query($linkbd, $sqlrp));
        
                        array_push($datos, $rowDetalle[0]);
                        array_push($datos, $rowrp[0]);
                        array_push($datos, $rowrp[1]);
                        array_push($datos, $rowrp[2]);
                        array_push($datos, $saldoDisponible);
                        array_push($datos, $rowrp[4]);
                        array_push($datosCabecera, $datos);
                    }    
                }
            }
            else {
                $sqlEntradaServicio = "SELECT SUM(valor) FROM alm_entrada_servicio_cab WHERE rp = $rowDetalle[0] AND fecha LIKE '%".$rowDetalle[2]."%' ";
                $rowEntradaServicio = mysqli_fetch_row(mysqli_query($linkbd, $sqlEntradaServicio));
    
                
                if ($rowDetalle[1] >= $rowEntradaServicio[0]) {
    
                    $saldoDisponible = 0;
                    $datos = array();

                    $saldoDisponible = $rowDetalle[1] - $rowEntradaServicio[0];
    
                    $sqlrp="SELECT fecha,detalle,valor,vigencia,tercero FROM ccpetrp WHERE consvigencia='$rowDetalle[0]' and vigencia='$vigusu'";
                    $rowrp = mysqli_fetch_row(mysqli_query($linkbd, $sqlrp));
    
                    array_push($datos, $rowDetalle[0]);
                    array_push($datos, $rowrp[0]);
                    array_push($datos, $rowrp[1]);
                    array_push($datos, $rowrp[2]);
                    array_push($datos, $saldoDisponible);
                    array_push($datos, $rowrp[4]);
                    array_push($datosCabecera, $datos);
                }    
            }
        }

        $out['cabecera'] = $datosCabecera;
    }

    if ($action == 'filtraRP') {

        $keywordRP = $_POST['keywordRP'];
        $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
        $datosCabecera = array();

        $sqlDetalle = "SELECT idrp, SUM(valor), vigencia, LEFT(productoservicio, 1), destino_compra FROM ccpetdc_detalle WHERE vigencia='$vigusu' AND destino_compra = '01' AND CONCAT_WS(' ', idrp) LIKE '%$keywordRP%' GROUP BY idrp";
		$resDetalle = mysqli_query($linkbd, $sqlDetalle);
        while ($rowDetalle = mysqli_fetch_row($resDetalle)) {
            
            if ($rowDetalle[4] == '01') {
                if ($rowDetalle[3] >= 5) {

                    $sqlEntradaServicio = "SELECT SUM(valor) FROM alm_entrada_servicio_cab WHERE rp = $rowDetalle[0] AND fecha = LIKE '%".$rowDetalle[2]."%' ";
                    $rowEntradaServicio = mysqli_fetch_row(mysqli_query($linkbd, $sqlEntradaServicio));
        
                    
                    if ($rowDetalle[1] >= $rowEntradaServicio[0]) {
        
                        $saldoDisponible = 0;
                        $datos = array();
    
                        $saldoDisponible = $rowDetalle[1] - $rowEntradaServicio[0];
        
                        $sqlrp="SELECT fecha,detalle,valor,vigencia FROM ccpetrp WHERE consvigencia='$rowDetalle[0]' AND vigencia='$vigusu'";
                        $rowrp = mysqli_fetch_row(mysqli_query($linkbd, $sqlrp));
        
                        array_push($datos, $rowDetalle[0]);
                        array_push($datos, $rowrp[0]);
                        array_push($datos, $rowrp[1]);
                        array_push($datos, $rowrp[2]);
                        array_push($datos, $saldoDisponible);
                        array_push($datosCabecera, $datos);
                    }    
                }
            }
            else {
                $sqlEntradaServicio = "SELECT SUM(valor) FROM alm_entrada_servicio_cab WHERE rp = $rowDetalle[0] AND fecha = LIKE '%".$rowDetalle[2]."%' ";
                $rowEntradaServicio = mysqli_fetch_row(mysqli_query($linkbd, $sqlEntradaServicio));
    
                
                if ($rowDetalle[1] >= $rowEntradaServicio[0]) {
    
                    $saldoDisponible = 0;
                    $datos = array();

                    $saldoDisponible = $rowDetalle[1] - $rowEntradaServicio[0];
    
                    $sqlrp="SELECT fecha,detalle,valor,vigencia FROM ccpetrp WHERE consvigencia='$rowDetalle[0]' AND vigencia='$vigusu'";
                    $rowrp = mysqli_fetch_row(mysqli_query($linkbd, $sqlrp));
    
                    array_push($datos, $rowDetalle[0]);
                    array_push($datos, $rowrp[0]);
                    array_push($datos, $rowrp[1]);
                    array_push($datos, $rowrp[2]);
                    array_push($datos, $saldoDisponible);
                    array_push($datosCabecera, $datos);
                }   
            }
        }

        $out['cabecera'] = $datosCabecera;
    }

    if ($action == 'detalleRP') {

        $rp = $_GET['rp'];
        $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
        $detalleRP = array();
        $maxVersion = ultimaVersionGastosCCPET();

        $sqlDetalleCDP = "SELECT cod_vigenciag, seccion_presupuestal, bpim, cuenta, fuente, productoservicio, indicador_producto, cod_politicap, medio_pago, valor, sector, cuenta_debito FROM ccpetdc_detalle WHERE vigencia='$vigusu' AND destino_compra = '01' AND idrp = $rp";
        $resDetalleCDP = mysqli_query($linkbd, $sqlDetalleCDP);
        while ($rowDetalleCDP = mysqli_fetch_row($resDetalleCDP)) {

            $datos = array();

            $sqlVigenciaGasto = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = $rowDetalleCDP[0]";
            $rowVigenciaGasto = mysqli_fetch_row(mysqli_query($linkbd, $sqlVigenciaGasto));

            $sqlSeccionPresupuestal = "SELECT nombre FROM pptoseccion_presupuestal WHERE id_seccion_presupuestal = $rowDetalleCDP[1]";
            $rowSeccionPresupuestal = mysqli_fetch_row(mysqli_query($linkbd, $sqlSeccionPresupuestal));

            $sqlCuentaCCPET = "SELECT nombre FROM cuentasccpet WHERE codigo = '$rowDetalleCDP[3]' AND version = '$maxVersion'";
            $rowCuentaCCPET = mysqli_fetch_row(mysqli_query($linkbd, $sqlCuentaCCPET));

            $cuenta = $rowDetalleCDP[3] . " - " . $rowCuentaCCPET[0];

            $sqlFuenteCUIPO = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$rowDetalleCDP[4]'";
            $rowFuenteCUIPO = mysqli_fetch_row(mysqli_query($linkbd, $sqlFuenteCUIPO));

            $fuente = $rowDetalleCDP[4] . " - " . $rowFuenteCUIPO[0];

            $nomProductosres = buscaservicioccpetgastos($rowDetalleCDP[5]);
            if($nomProductosres == ''){$nomProductosres = buscaproductoccpetgastos($rowDetalleCDP[5]);}

            $nomProductosres = $rowDetalleCDP[5] . " - " . $nomProductosres;

            $indicadorProducto = buscaindicadorccpet($rowDetalleCDP[6]);
            $indicadorProducto = $rowDetalleCDP[6] . " - " . $indicadorProducto;

            $sqlPoliticaPublica = "SELECT nombre FROM ccpet_politicapublica WHERE codigo = '$rowDetalleCDP[7]'";
            $rowPoliticaPublica = mysqli_fetch_row(mysqli_query($linkbd, $sqlPoliticaPublica));

            $politicaPublica = $rowDetalleCDP[7] . " - " . $rowPoliticaPublica[0];

            $sqlEntradaServicioDet = "SELECT SUM(valor) FROM alm_entrada_servicio_det WHERE rp = $rp AND cuenta = '$rowDetalleCDP[3]' AND productoservicio = '$rowDetalleCDP[5]' AND fuente = '$rowDetalleCDP[4]' AND indicador_producto = '$rowDetalleCDP[6]' AND cod_politicap = '$rowDetalleCDP[7]' AND cod_vigenciag = '$rowDetalleCDP[0]' AND medio_pago = '$rowDetalleCDP[8]' AND sector = '$rowDetalleCDP[10]' AND seccion_presupuestal = '$rowDetalleCDP[1]' AND bpim = '$rowDetalleCDP[2]'";
            $rowEntradaservicioDet = mysqli_fetch_row(mysqli_query($linkbd, $sqlEntradaServicioDet));

            $saldo = $rowDetalleCDP[9] - $rowEntradaservicioDet[0];

            array_push($datos, $rowDetalleCDP[0]);
            array_push($datos, $rowVigenciaGasto[0]);
            array_push($datos, $rowDetalleCDP[1]);
            array_push($datos, $rowSeccionPresupuestal[0]);
            array_push($datos, $rowDetalleCDP[2]);
            array_push($datos, $rowDetalleCDP[3]);
            array_push($datos, $cuenta);
            array_push($datos, $rowDetalleCDP[4]);
            array_push($datos, $fuente);
            array_push($datos, $rowDetalleCDP[5]);
            array_push($datos, $nomProductosres);
            array_push($datos, $rowDetalleCDP[6]);
            array_push($datos, $indicadorProducto);
            array_push($datos, $rowDetalleCDP[7]);
            array_push($datos, $politicaPublica);
            array_push($datos, $rowDetalleCDP[8]);
            array_push($datos, $rowDetalleCDP[9]);
            array_push($datos, $saldo);
            array_push($datos, $rowDetalleCDP[10]);
            array_push($datos, $rowDetalleCDP[11]);
            array_push($detalleRP, $datos);
        }

        $out['detalleRP'] = $detalleRP;
    }

    if ($action == 'destinoCompra') {

        $destinoCompra = array();

        $sqlDestinoCompra = "SELECT codigo, nombre FROM almdestinocompra WHERE estado='S' AND codigo != '01' ORDER BY codigo";
        $resDestinoCompra = mysqli_query($linkbd, $sqlDestinoCompra);
        while ($rowDestinoCompra = mysqli_fetch_row($resDestinoCompra)) {
            
            array_push($destinoCompra, $rowDestinoCompra);
        }

        $out['destinoCompra'] = $destinoCompra;
    }

    if ($action == 'filtraDC') {

        $keywordDC = $_POST['keywordDC'];
        $destinoCompra = array();

        $sqlDestinoCompra = "SELECT codigo, nombre FROM almdestinocompra WHERE estado='S' AND codigo != '01' AND CONCAT_WS(' ', codigo, nombre) LIKE '%$keywordDC%' ORDER BY codigo";
        $resDestinoCompra = mysqli_query($linkbd, $sqlDestinoCompra);
        while ($rowDestinoCompra = mysqli_fetch_row($resDestinoCompra)) {
            
            array_push($destinoCompra, $rowDestinoCompra);
        }

        $out['destinoCompra'] = $destinoCompra;
    }

    if ($action == 'cuentaDebito') {

        $cuentasDebito = array();
        $cuenta = $_GET['cuenta'];
        $sector = $_GET['sector'];
        $dc = $_GET['dc'];
        $seccion = $_GET['seccion'];

        $sqrlCuentaSector = "SELECT id_cuenta FROM ccpet_cuentasectores WHERE id_sector = '$sector'";
        $resCuentaSector = mysqli_query($linkbd, $sqrlCuentaSector);
        $rowCuentaSector = mysqli_fetch_row($resCuentaSector);

        $sqrlconceptoContable = "SELECT concepto_cont, tipo FROM ccpetcuentas_concepto_contable WHERE cuenta_p = '$cuenta' AND estado = 'S'";
        $resconceptoContable = mysqli_query($linkbd, $sqrlconceptoContable);
        $rowconceptoContable = mysqli_fetch_row($resconceptoContable);

        $sec = intval($seccion);
        $sqlr_seccion_cc = "SELECT id_cc FROM centrocostos_seccionpresupuestal WHERE (id_sp = '$sec' OR id_sp = '$seccion')";
        $res_seccion_cc = mysqli_query($linkbd, $sqlr_seccion_cc);
        $row_seccion_cc = mysqli_fetch_row($res_seccion_cc);
        
        $sqlrCuentaContable = "SELECT cuenta, asociado_a, cc FROM conceptoscontables_det WHERE codigo = '$rowconceptoContable[0]' AND cc = '$row_seccion_cc[0]'  AND tipo = '$rowconceptoContable[1]' AND debito = 'S' AND destino_compra = '$dc'";
        $resCuentaContable = mysqli_query($linkbd, $sqlrCuentaContable);
        while ($rowCuentaContable = mysqli_fetch_row($resCuentaContable)) { 

            $datos = array();

            if(substr($rowCuentaContable[0], 0, 4) == $rowCuentaSector[0] || substr($cuenta, 0, 3) != '2.3' || $dc != '00') {

                $nombreCuentaContable = buscacuenta($rowCuentaContable[0]);
              
                array_push($datos, $rowCuentaContable[0]);
                array_push($datos, $nombreCuentaContable);
                array_push($datos, $rowCuentaContable[2]);
                array_push($cuentasDebito, $datos);
            }
        }

        $out['cuentasDebito'] = $cuentasDebito;
    }

    if ($action == 'listadoFormularios') {

        $datos = array();

        $sqlCab = "SELECT consecutivo, fecha, descripcion, rp, valor FROM alm_entrada_servicio_cab WHERE tipo_mov = '101' AND estado = 'S'";
        $resCab = mysqli_query($linkbd, $sqlCab);
        while ($rowCab = mysqli_fetch_row($resCab)) {
            
            array_push($datos, $rowCab);
        }

        $out['datos'] = $datos;
    }

    if ($action == 'filtrarEntrada') {

        $keywordCD = $_POST['keywordCD'];

        $datos = array();

        $sqlCab = "SELECT consecutivo, fecha, descripcion, rp, valor FROM alm_entrada_servicio_cab WHERE tipo_mov = '101' AND estado = 'S' AND CONCAT_WS(' ', consecutivo, descripcion) LIKE '%$keywordCD%'";
        $resCab = mysqli_query($linkbd, $sqlCab);
        while ($rowCab = mysqli_fetch_row($resCab)) {
            
            array_push($datos, $rowCab);
        }

        $out['datos'] = $datos;
    }

    if ($action == 'guardar') {
        
        $consecutivo = selconsecutivo('alm_entrada_servicio_cab', 'consecutivo');
        $vigusu = vigencia_usuarios($_SESSION['cedulausu']);

        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
		$fechaf = $fecha[3]."-".$fecha[2]."-".$fecha[1];

        $descripcion = $_POST['descripcion'];
        $rp = $_POST['rp'];
        $user = $_SESSION['cedulausu'];
        $tercero = $_POST['tercero'];


        for ($i=0; $i < count($_POST["valorEntrada"]); $i++) { 
            
            $sumaTotal = $_POST['valorEntrada'][$i];
        }

        $id = selconsecutivo('alm_entrada_servicio_cab', 'id');

        $sqlEntradaServicioCab = "INSERT INTO alm_entrada_servicio_cab VALUES ($id, $consecutivo, '$fechaf', '$descripcion', '101', $rp, $sumaTotal, 'S', '$user')";
        mysqli_query($linkbd, $sqlEntradaServicioCab);

        // $sqlComprobanteCab = "INSERT INTO comprobante_cab VALUES ('', $consecutivo, 55, '$fechaf', '$descripcion', $sumaTotal, $sumaTotal, $sumaTotal, 0, 1)";
        // mysqli_query($linkbd, $sqlComprobanteCab);

        for ($i=0; $i < count($_POST['detallesRP']); $i++) { 
            
            $cuenta = $_POST['detallesRP'][$i][5];
            $producto_servicio = $_POST['detallesRP'][$i][9];
            $fuente = $_POST['detallesRP'][$i][7];
            $indicador_producto = $_POST['detallesRP'][$i][11];
            $politica_publica =  $_POST['detallesRP'][$i][13];
            $vigencia_gasto = $_POST['detallesRP'][$i][0];
            $medio_pago = $_POST['detallesRP'][$i][15];
            $sector = $_POST['detallesRP'][$i][18];
            $seccion_presupuestal = $_POST['detallesRP'][$i][2];
            $bpim = $_POST['detallesRP'][$i][4];
            $valor = $_POST['valorEntrada'][$i];
            $cuenta_credito = $_POST['detallesRP'][$i][19];
            $cuenta_debito = $_POST['cuentaDebito'][$i];
            $destino_compra = $_POST['destinoCompra'][$i];

            if ($cuenta_debito != '' && $destino_compra != '') {

                $sqlCentroCostos = "SELECT id_cc FROM centrocostos_seccionpresupuestal WHERE id_sp = '$seccion_presupuestal'";
                $rowCentroCostos = mysqli_fetch_row(mysqli_query($linkbd, $sqlCentroCostos));

                $cc = $rowCentroCostos[0];

                $consecutivoDet = selconsecutivo('alm_entrada_servicio_det', 'id');

                $sqlEntradaServicioDet = "INSERT INTO alm_entrada_servicio_det VALUES ($consecutivoDet, $consecutivo, $rp, '$cuenta', '$producto_servicio', '$fuente', '$indicador_producto', '$politica_publica', '$vigencia_gasto', '$medio_pago', '$sector', '$seccion_presupuestal', '$bpim', $valor, '$destino_compra', '$cuenta_debito')";
                mysqli_query($linkbd, $sqlEntradaServicioDet);

                // $consecutivoDet2 = selconsecutivo('comprobante_det', 'id_det');

                // //debito
                // $sqlComprobanteDet = "INSERT INTO comprobante_det VALUES ($consecutivoDet2, '55 $consecutivo', '$cuenta_debito', '$tercero', '$cc', '$descripcion', '', $valor, 0, '1', $vigusu, '55', '$consecutivo', 0, 0, '')";
                // mysqli_query($linkbd, $sqlComprobanteDet);

                // $consecutivoDet2 = selconsecutivo('comprobante_det', 'id_det');

                // //credito
                // $sqlComprobanteDet = "INSERT INTO comprobante_det VALUES ($consecutivoDet2, '55 $consecutivo', '$cuenta_credito', '$tercero', '$cc', '$descripcion', '', 0, $valor, '1', $vigusu, '55', '$consecutivo', 0, 0, '')";
                // mysqli_query($linkbd, $sqlComprobanteDet);
            }
        }

        for ($i=0; $i < count($_POST['detalleArticulo']); $i++) { 
            
            $codigo = $_POST['detalleArticulo'][$i][0];
            $nombre = $_POST['detalleArticulo'][$i][1];
            $cantidad = $_POST['detalleArticulo'][$i][2];
            $valor = $_POST['detalleArticulo'][$i][3];

            if ($codigo != '' && $nombre != '' && $cantidad != '' && $valor != '') {

                $consecutivoDet3 = selconsecutivo('alm_entrada_servicio_articulos', 'id');

                $sqlArticulos = "INSERT INTO alm_entrada_servicio_articulos VALUES ($consecutivoDet3, $consecutivo, '$codigo', '$nombre', $cantidad, $valor)";
                mysqli_query($linkbd, $sqlArticulos);
            }
        }

        for ($i=0; $i < count($_POST['codigoArticulos']); $i++) { 
            
            $codigo = $_POST['codigoArticulos'][$i];
            $nombre = $_POST['nombreArticulos'][$i];
            $cantidad = $_POST['cantidad'][$i];
            $valor = $_POST['valorArticulos'][$i];

            if ($codigo != '' && $nombre != '' && $cantidad != '' && $valor != '') {

                $consecutivoDet3 = selconsecutivo('alm_entrada_servicio_articulos', 'id');
                $sqlArticulos = "INSERT INTO alm_entrada_servicio_articulos VALUES ($consecutivoDet3, $consecutivo, '$codigo', '$nombre', $cantidad, $valor)";
                mysqli_query($linkbd, $sqlArticulos);
            }
        }

        $out['insertaBien'] = true;
    }

    if ($action == 'guardarRev') {

        $consecutivo = $_POST['consecutivoRev'];
        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fechaRev"], $f);
		$fecha = $f[3]."-".$f[2]."-".$f[1];
        $descripcion = $_POST['descripcionRev'];
        $valor = $_POST['valorRev'];
        $rp = $_POST['rpRev'];
        $user = $_SESSION['cedulausu'];

        $sqlComprobanteCab = "INSERT INTO comprobante_cab(numerotipo, tipo_comp, fecha, concepto, total_debito, total_credito, diferencia, estado) VALUES ($consecutivo, '2055', '$fecha', '$descripcion', $valor, $valor, 0, 'S')";
        mysqli_query($linkbd, $sqlComprobanteCab);

        $sqlDetSel = "SELECT * FROM comprobante_det WHERE numerotipo='$consecutivo' AND tipo_comp='55'";
        $resDetSel = mysqli_query($linkbd, $sqlDetSel);
        while ($rowDetSel = mysqli_fetch_row($resDetSel)) {
            
            $debito = 0;
            $credito = 0;

            if($rowDetSel[7]>0){
                $debito = 0;
                $credito = $rowDetSel[7];
            }else{
                $debito = $rowDetSel[8];
                $credito = 0;
            }

            $id_comp = "2055 ".$rowDetSel[12];

            $sqlDet = "INSERT INTO comprobante_det(id_comp,cuenta,tercero,centrocosto,detalle,cheque, valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) VALUES('$id_comp', '$rowDetSel[2]', '$rowDetSel[3]', '$rowDetSel[4]', '$rowDetSel[5]', '$rowDetSel[6]', $debito, $credito, '$rowDetSel[9]', '$rowDetSel[10]', '2055', '$rowDetSel[12]')";
            mysqli_query($linkbd, $sqlDet);
        }

        $sqlEntradaCab = "UPDATE alm_entrada_servicio_cab SET estado = 'R' WHERE consecutivo = $consecutivo AND estado = 'S'";
        mysqli_query($linkbd, $sqlEntradaCab);

        $sqlEntradaCabRev = "INSERT INTO alm_entrada_servicio_cab VALUES ('', $consecutivo, '$fecha', '$descripcion', '301', $rp, $valor, 'R', '$user')";
        mysqli_query($linkbd, $sqlEntradaCabRev);

        $out['insertaBien'] = true;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();