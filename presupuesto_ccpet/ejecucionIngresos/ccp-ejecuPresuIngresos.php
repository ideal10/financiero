<?php
	require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../conversor.php';
    session_start();

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    function validaArray($arrayNuevo, $arrayBase)
    {
        for ($i=0; $i < count($arrayBase); $i++) { 
            
            if (
                $arrayNuevo[0] == $arrayBase[$i][3] &&
                $arrayNuevo[1] == $arrayBase[$i][2] &&
                $arrayNuevo[2] == $arrayBase[$i][1] &&
                $arrayNuevo[3] == $arrayBase[$i][6] &&
                $arrayNuevo[4] == $arrayBase[$i][5]
            ) {
                return $i;
            }
        }

        return -1;
    }

    function validaArraySuperavit($arrayNuevo, $arrayBase) {
        
        for ($i=0; $i < count($arrayBase); $i++) { 
            
            if (
                $arrayNuevo[0] == $arrayBase[$i][3] &&
                $arrayNuevo[1] == $arrayBase[$i][5] &&
                $arrayNuevo[2] == $arrayBase[$i][1] &&
                $arrayNuevo[3] == $arrayBase[$i][7] 
            ) {
                return $i;
            }
        }

        return -1;
    }

    function validaArrayConsultaRecaudos($arrayNuevo, $arrayBase) {

        for ($i=0; $i < count($arrayBase); $i++) { 

            if (
                $arrayNuevo[0] == $arrayBase[$i][3] &&
                $arrayNuevo[1] == $arrayBase[$i][5] &&
                $arrayNuevo[2] == $arrayBase[$i][2] &&
                $arrayNuevo[3] == $arrayBase[$i][6] &&
                $arrayNuevo[4] == $arrayBase[$i][1] &&
                $arrayNuevo[6] == $arrayBase[$i][7] 
            ) {
                return $i;
            }
        }

        return -1;
    }

    function llenaBase($arrayBase, $index) {

        for ($i=0; $i < count($arrayBase); $i++) { 
            
            $arrayBase[$i][$index] = "0";
        }

        return $arrayBase;
    }

    function encontrarFuente($codigoFuente) {
        $linkbd = conectar_v7();
        $linkbd -> set_charset("utf8");

        $sql = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$codigoFuente'";
        $row = mysqli_fetch_row(mysqli_query($linkbd, $sql));

        return $row[0];
    }

    if ($action == "datosIniciales") {

        $maxVersion = ultimaVersionIngresosCCPET();

        $seccionPresupuestal = array();

        $sqlr = "SELECT id_seccion_presupuestal, nombre FROM pptoseccion_presupuestal WHERE estado='S' ";
        $res = mysqli_query($linkbd, $sqlr);
        while ($row = mysqli_fetch_row($res)) {

            array_push($seccionPresupuestal, $row);
        }

        $vigenciaGasto = array();

        $sqlr = "SELECT codigo, nombre FROM ccpet_vigenciadelgasto ";
        $res = mysqli_query($linkbd, $sqlr);
        while ($row = mysqli_fetch_row($res)) {

            array_push($vigenciaGasto, $row);
        }
        
        $cuentas = array();

        $sqlCuentasIngresos = "SELECT codigo, nombre, tipo FROM cuentasingresosccpet WHERE municipio=1 AND version='$maxVersion' ORDER BY id ASC";
        $resCuentasIngresos = mysqli_query($linkbd, $sqlCuentasIngresos);
        while ($rowCuentasIngresos = mysqli_fetch_row($resCuentasIngresos)) {
            
            array_push($cuentas, $rowCuentasIngresos);
        }

        $out['cuentas'] = $cuentas;
        $out['secPresupuestal'] = $seccionPresupuestal;
        $out['vigGasto'] = $vigenciaGasto;
    }

    if ($action == 'filtrarCuenta') {

        $busqueda = $_POST['keywordCuenta'];

        $cuentas = array();

        $sqlCuentasIngresos = "SELECT codigo, nombre, tipo FROM cuentasingresosccpet WHERE municipio=1 AND version='$maxVersion' AND concat_ws('', codigo, nombre) LIKE '$busqueda%' ORDER BY id ASC";
        $resCuentasIngresos = mysqli_query($linkbd, $sqlCuentasIngresos);
        while ($rowCuentasIngresos = mysqli_fetch_row($resCuentasIngresos)) {
            
            array_push($cuentas, $rowCuentasIngresos);
        }

        $out['cuentas'] = $cuentas;
    }

    if ($action == "datosFormulario") {

        $detalles = array();
        $maxVersion = ultimaVersionIngresosCCPET();

        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_GET["fechaIni"], $fecha);
        $fechaIni = $fecha[3]."-".$fecha[2]."-".$fecha[1];

        $vigenciaIni = $fecha[3];

        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_GET["fechaFin"], $fecha);
        $fechaFin = $fecha[3]."-".$fecha[2]."-".$fecha[1];

        $vigenciaFin = $fecha[3];

        $secPresu = "";
        $medioPago = "";
        $vigGasto = "";
        $cuentaIni = "";
        $cuentaFin = "";

        if ($_GET['secPresu'] == '') {
            $secPresu = "%";
        }
        else {
            $secPresu = $_GET['secPresu'];
        }

        if ($_GET['medioPago'] == '') {
            $medioPago = "%";
        }
        else {
            $medioPago = $_GET['medioPago'];
        }

        if ($_GET['vigGasto'] == '') {
            $vigGasto = "%";
        }
        else {
            $vigGasto = $_GET['vigGasto'];
        }

        $cuentaIni = $_GET['cuentaIni'];
        $cuentaFin = $_GET['cuentaFin'];
        $filtro = "";

        if ($cuentaIni != "" && $cuentaFin != "") {
            $filtro = "AND codigo BETWEEN '$cuentaIni' AND '$cuentaFin'";
        }

        $sqlCuentasIngresos = "SELECT codigo, nombre, tipo FROM cuentasingresosccpet WHERE municipio=1 AND version='$maxVersion' $filtro ORDER BY id ASC";
        $resCuentasIngresos = mysqli_query($linkbd, $sqlCuentasIngresos);
        while ($rowCuentasIngresos = mysqli_fetch_row($resCuentasIngresos)) {
            
            if ($rowCuentasIngresos[2] == 'A') {
            
                $datos = array();
                $presuInicial = 0;
                $adiciones = 0;
                $reducciones = 0;
                $definitivo = 0;
                $superavit = 0;
                $reservas = 0;
                $recaudosConsulta = 0;
                $totalRecaudos = 0;
                $saldoPorRecaudar = 0;
                $enEjecucion = 0;

                $sqlPresupuestoInicial = "SELECT SUM(valor) FROM ccpetinicialing WHERE cuenta LIKE '$rowCuentasIngresos[0]%' AND seccion_presupuestal LIKE '$secPresu' AND vigencia_gasto LIKE '$vigGasto' AND medio_pago LIKE '$medioPago' AND (vigencia = '$vigenciaIni' OR vigencia = '$vigenciaFin')";
                $rowPresupuestoInicial = mysqli_fetch_row(mysqli_query($linkbd, $sqlPresupuestoInicial));

                $presuInicial = $rowPresupuestoInicial[0];


                $sqlAdiciones = "SELECT SUM(valor) FROM ccpet_adiciones WHERE cuenta LIKE '$rowCuentasIngresos[0]%' AND tipo_cuenta = 'I' AND seccion_presupuestal LIKE '$secPresu' AND medio_pago LIKE '$medioPago' AND codigo_vigenciag LIKE '$vigGasto' AND estado = 'S' AND fecha BETWEEN '$fechaIni' AND '$fechaFin'";
                $rowAdiciones = mysqli_fetch_row(mysqli_query($linkbd, $sqlAdiciones));

                $adiciones = $rowAdiciones[0];

                $sqlReducciones = "SELECT SUM(valor) FROM ccpet_reducciones WHERE cuenta LIKE '$rowCuentasIngresos[0]%' AND tipo_cuenta = 'I' AND seccion_presupuestal LIKE '$secPresu' AND medio_pago LIKE '$medioPago' AND codigo_vigenciag LIKE '$vigGasto' AND estado = 'S' AND fecha BETWEEN '$fechaIni' AND '$fechaFin'";
                $rowReducciones = mysqli_fetch_row(mysqli_query($linkbd, $sqlReducciones)); 

                $reducciones = $rowReducciones[0];

                $definitivo = $presuInicial + $adiciones - $reducciones;

                $queryReservas = "SELECT COALESCE(SUM(tsad.valor),0) FROM tesoreservas AS tsa, tesoreservas_det AS tsad WHERE tsa.estado = 'S' AND tsa.id = tsad.id_reserva AND tsa.fecha BETWEEN  '$fechaIni' AND '$fechaFin' AND tsad.rubro LIKE '$rowCuentasIngresos[0]%'";
                $rowReservas = mysqli_fetch_row(mysqli_query($linkbd, $queryReservas));

                $reservas = $rowReservas[0];

                //Recaudos de consulta

                $sqlSuperavit = "SELECT SUM(tsad.valor) FROM tesosuperavit AS tsa, tesosuperavit_det AS tsad WHERE tsa.estado = 'S' AND tsa.id = tsad.id_tesosuperavit AND tsa.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND tsad.rubro LIKE '$rowCuentasIngresos[0]%' AND tsad.seccion_presupuestal LIKE '$secPresu' AND tsad.medio_pago LIKE '$medioPago' AND tsad.vigencia_gasto LIKE '$vigGasto'";
                $rowSuperavit = mysqli_fetch_row(mysqli_query($linkbd, $sqlSuperavit));

                $superavit = $rowSuperavit[0];

                //pptorecibocajappto
                $sqlReciboCajaPpto = "SELECT SUM(prc.valor) FROM pptorecibocajappto prc,tesoreciboscaja trc WHERE prc.cuenta LIKE '$rowCuentasIngresos[0]%' AND (prc.vigencia = $vigenciaIni OR prc.vigencia = $vigenciaFin) AND trc.id_recibos=prc.idrecibo AND NOT(trc.estado='N' OR trc.estado='R') AND NOT(prc.tipo='R' OR prc.tipo='P') AND trc.fecha between '$fechaIni' AND '$fechaFin' AND prc.seccion_presupuestal LIKE '$secPresu' AND prc.medio_pago LIKE '$medioPago' AND prc.vigencia_gasto LIKE '$vigGasto'";
                $rowReciboCajaPpto = mysqli_fetch_row(mysqli_query($linkbd, $sqlReciboCajaPpto));

                //pptosinrecibocajappto
                $sqlSinReciboCajaPpto = "SELECT SUM(psrc.valor) FROM pptosinrecibocajappto psrc,tesosinreciboscaja tsrc WHERE psrc.cuenta LIKE '$rowCuentasIngresos[0]%' AND (psrc.vigencia=$vigenciaIni OR psrc.vigencia = '$vigenciaFin') AND tsrc.id_recibos=psrc.idrecibo AND NOT(tsrc.estado='N' OR tsrc.estado='R') AND tsrc.fecha between '$fechaIni' AND '$fechaFin' AND psrc.medio_pago LIKE '$medioPago' AND psrc.seccion_presupuestal LIKE '$secPresu' AND psrc.vigencia_gasto LIKE '$vigGasto'";
                $rowSinReciboCajaPpto = mysqli_fetch_row(mysqli_query($linkbd, $sqlSinReciboCajaPpto));

                //pptonotasbanppto
                $sqlPptoNotasBanPpto = "SELECT SUM(pnb.valor) FROM pptonotasbanppto pnb,tesonotasbancarias_cab tnp WHERE pnb.cuenta LIKE '$rowCuentasIngresos[0]%' AND (pnb.vigencia = '$vigenciaIni' OR pnb.vigencia = '$vigenciaFin') AND tnp.id_comp=pnb.idrecibo AND NOT(tnp.estado='R' OR tnp.estado='N')  AND (tnp.vigencia = '$vigenciaIni' OR tnp.vigencia = '$vigenciaFin') AND tnp.fecha between '$fechaIni' AND '$fechaFin' AND pnb.seccion_presupuestal LIKE '$secPresu' AND pnb.medio_pago LIKE '$medioPago' AND pnb.vigencia_gasto LIKE '$vigGasto'";
                $rowPptoNotasBanPpto = mysqli_fetch_row(mysqli_query($linkbd, $sqlPptoNotasBanPpto));

                //pptoingtranppto
                $sqlRecaudoTransferencia = "SELECT SUM(pitp.valor) FROM pptoingtranppto pitp,tesorecaudotransferencia titp WHERE pitp.cuenta LIKE '$rowCuentasIngresos[0]%' AND (pitp.vigencia = '$vigenciaIni' OR pitp.vigencia = '$vigenciaFin') AND pitp.idrecibo=titp.id_recaudo AND NOT(titp.estado='N' OR titp.estado='R') AND titp.fecha between '$fechaIni' AND '$fechaFin' AND pitp.seccion_presupuestal LIKE '$secPresu' AND pitp.medio_pago LIKE '$medioPago' AND pitp.vigencia_gasto LIKE '$vigGasto'";
                $rowRecaudoTransferencia = mysqli_fetch_row(mysqli_query($linkbd,$sqlRecaudoTransferencia));

                //pptoretencionpago
                $sqlRetencionEgresos = "SELECT SUM(prc.valor) FROM pptoretencionpago prc,tesoegresos trc WHERE prc.cuenta LIKE '$rowCuentasIngresos[0]%' AND (prc.vigencia = '$vigenciaIni' OR prc.vigencia = '$vigenciaFin') AND trc.id_egreso=prc.idrecibo AND NOT(trc.estado='N') AND trc.fecha between '$fechaIni' AND '$fechaFin' AND trc.tipo_mov='201' AND prc.seccion_presupuestal LIKE '$secPresu' AND prc.medio_pago LIKE '$medioPago' AND prc.vigencia_gasto LIKE '$vigGasto' AND prc.tipo='egreso' AND NOT EXISTS (SELECT 1 FROM tesoegresos tra WHERE tra.id_egreso=trc.id_egreso  AND tra.tipo_mov='401') ";
                $rowRetencionEgresos = mysqli_fetch_row(mysqli_query($linkbd, $sqlRetencionEgresos));
                
                //pptoretencionpago
                $sqlRetencionOrdenPago = "SELECT SUM(prc.valor) FROM pptoretencionpago prc,tesoordenpago trc WHERE prc.cuenta LIKE '$rowCuentasIngresos[0]%' AND (prc.vigencia='$vigenciaIni' OR prc.vigencia = '$vigenciaFin') AND trc.id_orden=prc.idrecibo AND NOT(trc.estado='N') AND trc.fecha between '$fechaIni' AND '$fechaFin' AND trc.tipo_mov='201' AND prc.seccion_presupuestal LIKE '$secPresu' AND prc.medio_pago LIKE '$medioPago' AND prc.vigencia_gasto LIKE '$vigGasto' AND prc.tipo='orden' AND NOT EXISTS (SELECT 1 FROM tesoordenpago tca WHERE tca.id_orden=trc.id_orden  AND tca.tipo_mov='401')";
                $rowRetencionOrdenPago = mysqli_fetch_row(mysqli_query($linkbd, $sqlRetencionOrdenPago));  
                
                //srv_recaudo_factura_ppto
                $sqlSP = "SELECT SUM(prc.valor) FROM srv_recaudo_factura_ppto prc,srv_recaudo_factura trc WHERE prc.cuenta LIKE '$rowCuentasIngresos[0]%' AND (prc.vigencia = '$vigenciaIni' OR prc.vigencia = '$vigenciaFin') AND trc.codigo_recaudo=prc.codigo_recaudo AND NOT(trc.estado='REVERSADO') AND trc.fecha_recaudo between '$fechaIni' AND '$fechaFin' AND prc.seccion_presupuestal LIKE '$secPresu' AND prc.medio_pago LIKE '$medioPago' AND prc.vigencia_gasto LIKE '$vigGasto'";
                $rowSP = mysqli_fetch_row(mysqli_query($linkbd, $sqlSP));

                $sp = 0;

                if ($rowSP[0] == NULL) {
                    $sp = 0;    
                } else {
                    $sp = $rowSP[0];    
                }
                //sp cubarral antiguo
                $sqlSPAntiguo = "SELECT SUM( servreciboscaja_det.valor ) FROM servreciboscaja_det, servreciboscaja WHERE servreciboscaja.estado =  'S' AND servreciboscaja.id_recibos = servreciboscaja_det.id_recibos AND servreciboscaja_det.cuentapres LIKE  '$rowCuentasIngresos[0]%' AND servreciboscaja.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND servreciboscaja_det.seccion_presupuestal LIKE '$secPresu' AND servreciboscaja_det.medio_pago LIKE '$medioPago' AND servreciboscaja_det.vigencia_gasto LIKE '$vigGasto'";
                $rowSPAntiguo = mysqli_fetch_row(mysqli_query($linkbd, $sqlSPAntiguo));
                
                if ($rowSPAntiguo[0] == NULL) {
                    $spAntiguo = 0;
                } else {
                    $spAntiguo = $rowSPAntiguo[0];
                }

                $queryspCumaribo = "SELECT COALESCE(SUM(TB2.valor),0) from tesosinreciboscajasp TB1,pptosinrecibocajaspppto TB2 WHERE TB1.id_recibos=TB2.idrecibo AND TB1.estado='S' AND (TB2.vigencia = '$vigenciaIni' OR TB2.vigencia = '$vigenciaFin') AND TB1.vigencia=TB2.vigencia AND TB2.cuenta LIKE '$rowCuentasIngresos[0]%' AND TB1.fecha between '$fechaIni' AND '$fechaFin' AND TB2.seccion_presupuestal LIKE '$secPresu' AND TB2.medio_pago LIKE '$medioPago' AND TB2.vigencia_gasto LIKE '$vigGasto'";
                $rowspCumaribo = mysqli_fetch_row(mysqli_query($linkbd, $queryspCumaribo));
                
                $recaudosConsulta = $rowReciboCajaPpto[0] + $rowSinReciboCajaPpto[0] + $rowPptoNotasBanPpto[0] + $rowRecaudoTransferencia[0] + $rowRetencionEgresos[0] + $rowRetencionOrdenPago[0] + $sp + $spAntiguo + $superavit + $rowspCumaribo[0];

                $totalRecaudos = $reservas + $recaudosConsulta;

                $saldoPorRecaudar = $definitivo - $totalRecaudos;

                $enEjecucion = round((($totalRecaudos/$definitivo) * 100),2);
                
                $valida = is_nan($enEjecucion);

                if ($valida) {
                    $enEjecucion = 0;
                }

                $valida = is_infinite($enEjecucion);

                if ($valida) {
                    $enEjecucion = 0;
                }

                if ($definitivo > 0 || $totalRecaudos > 0) {
                    
                    array_push($datos, 'A');
                    array_push($datos, ""); //Vig. gasto
                    array_push($datos, ""); //Sec. presupuestal
                    array_push($datos, $rowCuentasIngresos[0]); //Codigo cuenta
                    array_push($datos, $rowCuentasIngresos[1]); //Nombre cuenta
                    array_push($datos, ""); //Fuente
                    array_push($datos, ""); //Medio de pago
                    array_push($datos, ""); //CPC
                    array_push($datos, $presuInicial); //Presupuesto Inicial
                    array_push($datos, $adiciones); //Adiciones
                    array_push($datos, $reducciones); //Reduccciones
                    array_push($datos, $definitivo); //definitivo 
                    array_push($datos, $reservas); //Reservas
                    array_push($datos, $recaudosConsulta); //recaudos consulta
                    array_push($datos, $totalRecaudos); //total recaudos
                    array_push($datos, $saldoPorRecaudar); //saldo recaudar
                    array_push($datos, $enEjecucion); //en ejecucion

                    array_push($detalles, $datos);
                }
            }
            else if ($rowCuentasIngresos[2] == 'C') {

                $datosBase = array();

                $sqlPresupuestoInicial = "SELECT fuente, seccion_presupuestal, vigencia_gasto, medio_pago, SUM(valor) FROM ccpetinicialing WHERE cuenta LIKE '$rowCuentasIngresos[0]' AND seccion_presupuestal LIKE '$secPresu' AND vigencia_gasto LIKE '$vigGasto' AND medio_pago LIKE '$medioPago' AND (vigencia = '$vigenciaIni' OR vigencia = '$vigenciaFin') AND valor <> 0 GROUP BY fuente, seccion_presupuestal, vigencia_gasto, medio_pago";
                $resPresupuestoInicial = mysqli_query($linkbd, $sqlPresupuestoInicial);
                while ($rowPresupuestoInicial = mysqli_fetch_row($resPresupuestoInicial)) {
                    
                    $datos2 = array();
                    
                    if ($rowPresupuestoInicial) {
                        
                        array_push($datos2, 'C');
                        array_push($datos2, $rowPresupuestoInicial[2]); //vigencia gasto
                        array_push($datos2, $rowPresupuestoInicial[1]); //seccion presupuestal
                        array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        array_push($datos2, $rowCuentasIngresos[1]); //Nombre cuenta
                        array_push($datos2, $rowPresupuestoInicial[0]); //fuente
                        array_push($datos2, $rowPresupuestoInicial[3]); //medio pago
                        array_push($datos2, ""); //CPC
                        array_push($datos2, $rowPresupuestoInicial[4]); //Valor inicial
                        
                        array_push($datosBase, $datos2);
                    }
                }

                //ADICIÓN

                $adicion = array();

                $sqlAdiciones = "SELECT fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, SUM(valor) FROM ccpet_adiciones WHERE cuenta LIKE '$rowCuentasIngresos[0]' AND tipo_cuenta = 'I' AND seccion_presupuestal LIKE '$secPresu' AND medio_pago LIKE '$medioPago' AND codigo_vigenciag LIKE '$vigGasto' AND estado = 'S' AND fecha BETWEEN '$fechaIni' AND '$fechaFin' GROUP BY fuente, seccion_presupuestal, codigo_vigenciag, medio_pago";
                $resAdiciones = mysqli_query($linkbd, $sqlAdiciones);
                while ($rowAdiciones = mysqli_fetch_row($resAdiciones)) {

                    $datos2 = array();

                    if ($rowAdiciones) {

                        array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        array_push($datos2, $rowAdiciones[1]); //seccion presupuestal
                        array_push($datos2, $rowAdiciones[2]); //vigencia gasto
                        array_push($datos2, $rowAdiciones[3]); //medio pago
                        array_push($datos2, $rowAdiciones[0]); //fuente
                        array_push($datos2, $rowAdiciones[4]); //valor

                        array_push($adicion, $datos2); 
                    }
                }    

                $datosBase = llenaBase($datosBase, 9);

                for ($i=0; $i < count($adicion); $i++) { 
                    
                    $result = validaArray($adicion[$i], $datosBase);

                    if ($result == -1) {
                        
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $adicion[$i][2]); //vigencia gasto
                        array_push($prueba, $adicion[$i][1]); //seccion presupuestal
                        array_push($prueba, $rowCuentasIngresos[0]); //cuenta
                        array_push($prueba, $rowCuentasIngresos[1]); //Nombre cuenta
                        array_push($prueba, $adicion[$i][4]); //fuente
                        array_push($prueba, $adicion[$i][3]); //medio pago
                        array_push($prueba, ""); //CPC
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, $adicion[$i][5]); //adicion
                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][9] = $adicion[$i][5];
                    }
                }
                
                //Reducción
                $reduccion = array();

                $sqlReduccion = "SELECT fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, SUM(valor) FROM ccpet_reducciones WHERE cuenta LIKE '$rowCuentasIngresos[0]' AND tipo_cuenta = 'I' AND seccion_presupuestal LIKE '$secPresu' AND medio_pago LIKE '$medioPago' AND codigo_vigenciag LIKE '$vigGasto' AND estado = 'S' AND fecha BETWEEN '$fechaIni' AND '$fechaFin' GROUP BY fuente, seccion_presupuestal, codigo_vigenciag, medio_pago";
                $resReduccion = mysqli_query($linkbd, $sqlReduccion);
                while ($rowReduccion = mysqli_fetch_row($resReduccion)) {
                    
                    $datos2 = array();

                    if ($rowReduccion) {
                        array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        array_push($datos2, $rowReduccion[1]); //seccion presupuestal
                        array_push($datos2, $rowReduccion[2]); //vigencia gasto
                        array_push($datos2, $rowReduccion[3]); //medio pago
                        array_push($datos2, $rowReduccion[0]); //fuente
                        array_push($datos2, $rowReduccion[4]); //valor

                        array_push($reduccion, $datos2); 
                    }
                }

                $datosBase = llenaBase($datosBase, 10);

                for ($i=0; $i < count($reduccion); $i++) { 
                    
                    $result = validaArray($reduccion[$i], $datosBase);
                    
                    if ($result == -1) {
                        
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $reduccion[$i][2]); //vigencia gasto
                        array_push($prueba, $reduccion[$i][1]); //seccion presupuestal
                        array_push($prueba, $rowCuentasIngresos[0]); //cuenta
                        array_push($prueba, $rowCuentasIngresos[1]); //Nombre cuenta
                        array_push($prueba, $reduccion[$i][4]); //fuente
                        array_push($prueba, $reduccion[$i][3]); //medio pago
                        array_push($prueba, ""); //CPC
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, $reduccion[$i][5]); //reduccion
                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][10] = $reduccion[$i][5];
                    }
                }

                //Definitivo
                for ($i=0; $i < count($datosBase); $i++) { 
                    
                    $datosBase[$i][11] = $datosBase[$i][8] + $datosBase[$i][9] - $datosBase[$i][10];
                }

                //Reservas
                $reservas = array();

                $queryReservas = "SELECT tsad.fuente, tsad.vigencia_gasto, tsad.clasificacion, SUM(tsad.valor) FROM tesoreservas AS tsa, tesoreservas_det AS tsad WHERE tsa.estado = 'S' AND tsa.id = tsad.id_reserva AND tsa.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND tsad.rubro LIKE '$rowCuentasIngresos[0]' GROUP BY tsad.fuente, tsad.vigencia_gasto";
                $resReservas = mysqli_query($linkbd, $queryReservas);
                while ($rowReservas = mysqli_fetch_row($resReservas)) {
                    
                    $datos2 = array();

                    if ($rowReservas) {

                        array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        array_push($datos2, $rowReservas[0]); //fuente
                        array_push($datos2, $rowReservas[1]); //vigencia gasto
                        if ($rowReservas[2] == '0') {
                            array_push($datos2, ""); //cpc   
                        }
                        else {
                            array_push($datos2, $rowReservas[2]); //cpc    
                        }
                        array_push($datos2, $rowReservas[3]); //valor   
                        array_push($reservas, $datos2);
                    }
                }
                
                $datosBase = llenaBase($datosBase, 12);

                for ($i=0; $i < count($reservas); $i++) { 
                    
                    $result = validaArraySuperavit($reservas[$i], $datosBase);
                    
                    if ($result == -1) {
                        
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $reservas[$i][2]); //vigencia gasto
                        array_push($prueba, ""); //seccion presupuestal
                        array_push($prueba, $rowCuentasIngresos[0]); //cuenta
                        array_push($prueba, $rowCuentasIngresos[1]); //Nombre cuenta
                        array_push($prueba, $reservas[$i][1]); //fuente
                        array_push($prueba, ""); //medio pago
                        array_push($prueba, $reservas[$i][3]); //CPC
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, "0"); //reduccion
                        array_push($prueba, "0"); //definitivo
                        array_push($prueba, $reservas[$i][4]); //reservas
                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][12] = $reservas[$i][4];
                    }
                }

                //Recaudos de consulta

                $consulta = array();
                $datosBase = llenaBase($datosBase, 13);

                //pptorecibocajappto
                $sqlReciboCajaPpto = "SELECT prc.fuente, prc.seccion_presupuestal, prc.medio_pago, prc.vigencia_gasto, SUM(prc.valor), prc.productoservicio FROM pptorecibocajappto prc,tesoreciboscaja trc WHERE prc.cuenta LIKE '$rowCuentasIngresos[0]' AND (prc.vigencia = $vigenciaIni OR prc.vigencia = $vigenciaFin) AND trc.id_recibos=prc.idrecibo AND NOT(trc.estado='N' OR trc.estado='R') AND NOT(prc.tipo='R' OR prc.tipo='P') AND trc.fecha between '$fechaIni' AND '$fechaFin' AND prc.seccion_presupuestal LIKE '$secPresu' AND prc.medio_pago LIKE '$medioPago' AND prc.vigencia_gasto LIKE '$vigGasto' GROUP BY prc.fuente, prc.seccion_presupuestal, prc.medio_pago, prc.vigencia_gasto, prc.productoservicio";
                $resReciboCajaPpto = mysqli_query($linkbd, $sqlReciboCajaPpto);
                while ($rowReciboCajaPpto = mysqli_fetch_row($resReciboCajaPpto)) {
                    
                    $datos2 = array();

                    if ($rowReciboCajaPpto) {

                        array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        array_push($datos2, $rowReciboCajaPpto[0]); //fuente
                        array_push($datos2, $rowReciboCajaPpto[1]); //sec presu
                        array_push($datos2, $rowReciboCajaPpto[2]); //medio pago
                        array_push($datos2, $rowReciboCajaPpto[3]); //vig gasto
                        array_push($datos2, $rowReciboCajaPpto[4]); //valor
                        array_push($datos2, $rowReciboCajaPpto[5]); //cpc

                        array_push($consulta, $datos2); 
                    }
                }   

                for ($i=0; $i < count($consulta); $i++) { 
                    
                    $result = validaArrayConsultaRecaudos($consulta[$i], $datosBase);

                    if ($result == -1) {
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $consulta[$i][4]); //vigencia gasto
                        array_push($prueba, $consulta[$i][2]); //seccion presupuestal
                        array_push($prueba, $rowCuentasIngresos[0]); //cuenta
                        array_push($prueba, $rowCuentasIngresos[1]); //Nombre cuenta
                        array_push($prueba, $consulta[$i][1]); //fuente
                        array_push($prueba, $consulta[$i][3]); //medio pago
                        array_push($prueba, $consulta[$i][6]); //CPC
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, "0"); //reduccion
                        array_push($prueba, "0"); //definitivo
                        array_push($prueba, "0"); //reservas
                        array_push($prueba, $consulta[$i][5]); //recaudo consulta

                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][13] = $consulta[$i][5]; //valor
                    }
                }


                $consulta = array();

                //pptosinrecibocajappto
                $sqlSinReciboCajaPpto = "SELECT psrc.fuente, psrc.seccion_presupuestal, psrc.medio_pago, psrc.vigencia_gasto, SUM(psrc.valor), psrc.productoservicio FROM pptosinrecibocajappto psrc,tesosinreciboscaja tsrc WHERE psrc.cuenta LIKE '$rowCuentasIngresos[0]' AND (psrc.vigencia=$vigenciaIni OR psrc.vigencia = '$vigenciaFin') AND tsrc.id_recibos=psrc.idrecibo AND NOT(tsrc.estado='N' OR tsrc.estado='R') AND tsrc.fecha between '$fechaIni' AND '$fechaFin' AND psrc.medio_pago LIKE '$medioPago' AND psrc.seccion_presupuestal LIKE '$secPresu' AND psrc.vigencia_gasto LIKE '$vigGasto' GROUP BY psrc.fuente, psrc.seccion_presupuestal, psrc.medio_pago, psrc.vigencia_gasto, psrc.productoservicio";
                $resSinReciboCajaPpto = mysqli_query($linkbd, $sqlSinReciboCajaPpto);
                while ($rowSinReciboCajaPpto = mysqli_fetch_row($resSinReciboCajaPpto)) {
                    
                    $datos2 = array();

                    if ($rowSinReciboCajaPpto) {

                        array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        array_push($datos2, $rowSinReciboCajaPpto[0]); //fuente
                        array_push($datos2, $rowSinReciboCajaPpto[1]); //sec presu
                        array_push($datos2, $rowSinReciboCajaPpto[2]); //medio pago
                        array_push($datos2, $rowSinReciboCajaPpto[3]); //vig gasto
                        array_push($datos2, $rowSinReciboCajaPpto[4]); //valor
                        array_push($datos2, $rowSinReciboCajaPpto[5]); //cpc

                        array_push($consulta, $datos2); 
                    }
                }
                
                for ($i=0; $i < count($consulta); $i++) { 
                    
                    $result = validaArrayConsultaRecaudos($consulta[$i], $datosBase);

                    if ($result == -1) {
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $consulta[$i][4]); //vigencia gasto
                        array_push($prueba, $consulta[$i][2]); //seccion presupuestal
                        array_push($prueba, $rowCuentasIngresos[0]); //cuenta
                        array_push($prueba, $rowCuentasIngresos[1]); //Nombre cuenta
                        array_push($prueba, $consulta[$i][1]); //fuente
                        array_push($prueba, $consulta[$i][3]); //medio pago
                        array_push($prueba, $consulta[$i][6]); //CPC
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, "0"); //reduccion
                        array_push($prueba, "0"); //definitivo
                        array_push($prueba, "0"); //reservas
                        array_push($prueba, $consulta[$i][5]); //recaudo consulta

                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][13] += $consulta[$i][5]; //valor
                    }
                }

                $consulta = array();

                //pptonotasbanppto
                $sqlPptoNotasBanPpto = "SELECT pnb.fuente, pnb.seccion_presupuestal, pnb.medio_pago, pnb.vigencia_gasto, SUM(pnb.valor) FROM pptonotasbanppto pnb,tesonotasbancarias_cab tnp WHERE pnb.cuenta LIKE '$rowCuentasIngresos[0]' AND (pnb.vigencia = '$vigenciaIni' OR pnb.vigencia = '$vigenciaFin') AND tnp.id_comp=pnb.idrecibo AND NOT(tnp.estado='R' OR tnp.estado='N')  AND (tnp.vigencia = '$vigenciaIni' OR tnp.vigencia = '$vigenciaFin') AND tnp.fecha between '$fechaIni' AND '$fechaFin' AND pnb.seccion_presupuestal LIKE '$secPresu' AND pnb.medio_pago LIKE '$medioPago' AND pnb.vigencia_gasto LIKE '$vigGasto' GROUP BY pnb.fuente, pnb.seccion_presupuestal, pnb.medio_pago, pnb.vigencia_gasto";
                $resPptoNotasBanPpto = mysqli_query($linkbd, $sqlPptoNotasBanPpto);
                while ($rowPptoNotasBanPpto = mysqli_fetch_row($resPptoNotasBanPpto)) {
                    
                    $datos2 = array();

                    if ($rowPptoNotasBanPpto) {

                        array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        array_push($datos2, $rowPptoNotasBanPpto[0]); //fuente
                        array_push($datos2, $rowPptoNotasBanPpto[1]); //sec presu
                        array_push($datos2, $rowPptoNotasBanPpto[2]); //medio pago
                        array_push($datos2, $rowPptoNotasBanPpto[3]); //vig gasto
                        array_push($datos2, $rowPptoNotasBanPpto[4]); //valor
                        array_push($datos2, ""); //cpc

                        array_push($consulta, $datos2); 
                    }
                }

                for ($i=0; $i < count($consulta); $i++) { 
                    
                    $result = validaArrayConsultaRecaudos($consulta[$i], $datosBase);

                    if ($result == -1) {
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $consulta[$i][4]); //vigencia gasto
                        array_push($prueba, $consulta[$i][2]); //seccion presupuestal
                        array_push($prueba, $rowCuentasIngresos[0]); //cuenta
                        array_push($prueba, $rowCuentasIngresos[1]); //Nombre cuenta
                        array_push($prueba, $consulta[$i][1]); //fuente
                        array_push($prueba, $consulta[$i][3]); //medio pago
                        array_push($prueba, $consulta[$i][6]); //CPC
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, "0"); //reduccion
                        array_push($prueba, "0"); //definitivo
                        array_push($prueba, "0"); //reservas
                        array_push($prueba, $consulta[$i][5]); //recaudo consulta

                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][13] += $consulta[$i][5]; //valor
                    }
                }

                $consulta = array();

                //pptoingtranppto recaudos transferencias
                $sqlRecaudoTransferencia = "SELECT pitp.fuente, pitp.seccion_presupuestal, pitp.medio_pago, pitp.vigencia_gasto, SUM(pitp.valor), pitp.productoservicio FROM pptoingtranppto pitp,tesorecaudotransferencia titp WHERE pitp.cuenta LIKE '$rowCuentasIngresos[0]' AND (pitp.vigencia = '$vigenciaIni' OR pitp.vigencia = '$vigenciaFin') AND pitp.idrecibo=titp.id_recaudo AND NOT(titp.estado='N' OR titp.estado='R') AND titp.fecha between '$fechaIni' AND '$fechaFin' AND pitp.seccion_presupuestal LIKE '$secPresu' AND pitp.medio_pago LIKE '$medioPago' AND pitp.vigencia_gasto LIKE '$vigGasto' GROUP BY pitp.fuente, pitp.seccion_presupuestal, pitp.medio_pago, pitp.vigencia_gasto, pitp.productoservicio";
                $resRecaudoTransferencia = mysqli_query($linkbd,$sqlRecaudoTransferencia);
                while ($rowRecaudoTransferencia = mysqli_fetch_row($resRecaudoTransferencia)) {

                    $datos2 = array();

                    if ($rowRecaudoTransferencia) {

                        array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        array_push($datos2, $rowRecaudoTransferencia[0]); //fuente
                        array_push($datos2, $rowRecaudoTransferencia[1]); //sec presu
                        array_push($datos2, $rowRecaudoTransferencia[2]); //medio pago
                        array_push($datos2, $rowRecaudoTransferencia[3]); //vig gasto
                        array_push($datos2, $rowRecaudoTransferencia[4]); //valor
                        array_push($datos2, $rowRecaudoTransferencia[5]); //cpc

                        array_push($consulta, $datos2); 
                    }
                }
                
                for ($i=0; $i < count($consulta); $i++) { 
                    
                    $result = validaArrayConsultaRecaudos($consulta[$i], $datosBase);

                    if ($result == -1) {
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $consulta[$i][4]); //vigencia gasto
                        array_push($prueba, $consulta[$i][2]); //seccion presupuestal
                        array_push($prueba, $rowCuentasIngresos[0]); //cuenta
                        array_push($prueba, $rowCuentasIngresos[1]); //Nombre cuenta
                        array_push($prueba, $consulta[$i][1]); //fuente
                        array_push($prueba, $consulta[$i][3]); //medio pago
                        array_push($prueba, $consulta[$i][6]); //CPC
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, "0"); //reduccion
                        array_push($prueba, "0"); //definitivo
                        array_push($prueba, "0"); //reservas
                        array_push($prueba, $consulta[$i][5]); //recaudo consulta

                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][13] += $consulta[$i][5]; //valor
                    }
                }

                $consulta = array();
                
                //pptoretencionpago egresos
                $sqlRetencionEgresos = "SELECT prc.fuente, prc.seccion_presupuestal, prc.medio_pago, prc.vigencia_gasto, SUM(prc.valor), prc.productoservicio FROM pptoretencionpago prc,tesoegresos trc WHERE prc.cuenta LIKE '$rowCuentasIngresos[0]' AND (prc.vigencia = '$vigenciaIni' OR prc.vigencia = '$vigenciaFin') AND trc.id_egreso=prc.idrecibo AND NOT(trc.estado='N') AND trc.fecha between '$fechaIni' AND '$fechaFin' AND trc.tipo_mov='201' AND prc.seccion_presupuestal LIKE '$secPresu' AND prc.medio_pago LIKE '$medioPago' AND prc.vigencia_gasto LIKE '$vigGasto' AND prc.tipo='egreso' AND NOT EXISTS (SELECT 1 FROM tesoegresos tra WHERE tra.id_egreso=trc.id_egreso  AND tra.tipo_mov='401') GROUP BY prc.fuente, prc.seccion_presupuestal, prc.medio_pago, prc.vigencia_gasto, prc.productoservicio";
                $resRetencionEgresos = mysqli_query($linkbd, $sqlRetencionEgresos);
                while ($rowRetencionEgresos = mysqli_fetch_row($resRetencionEgresos)) {
                    
                    $datos2 = array();

                    if ($rowRetencionEgresos) {

                        array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        array_push($datos2, $rowRetencionEgresos[0]); //fuente
                        array_push($datos2, $rowRetencionEgresos[1]); //sec presu
                        array_push($datos2, $rowRetencionEgresos[2]); //medio pago
                        array_push($datos2, $rowRetencionEgresos[3]); //vig gasto
                        array_push($datos2, $rowRetencionEgresos[4]); //valor
                        array_push($datos2, $rowRetencionEgresos[5]); //cpc

                        array_push($consulta, $datos2); 
                    }
                }

                for ($i=0; $i < count($consulta); $i++) { 
                    
                    $result = validaArrayConsultaRecaudos($consulta[$i], $datosBase);

                    if ($result == -1) {
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $consulta[$i][4]); //vigencia gasto
                        array_push($prueba, $consulta[$i][2]); //seccion presupuestal
                        array_push($prueba, $rowCuentasIngresos[0]); //cuenta
                        array_push($prueba, $rowCuentasIngresos[1]); //Nombre cuenta
                        array_push($prueba, $consulta[$i][1]); //fuente
                        array_push($prueba, $consulta[$i][3]); //medio pago
                        array_push($prueba, $consulta[$i][6]); //CPC
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, "0"); //reduccion
                        array_push($prueba, "0"); //definitivo
                        array_push($prueba, "0"); //reservas
                        array_push($prueba, $consulta[$i][5]); //recaudo consulta

                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][13] += $consulta[$i][5]; //valor
                    }
                }

                $consulta = array();

                //pptoretencionpago
                $sqlRetencionOrdenPago = "SELECT prc.fuente, prc.seccion_presupuestal, prc.medio_pago, prc.vigencia_gasto, SUM(prc.valor), prc.productoservicio FROM pptoretencionpago prc,tesoordenpago trc WHERE prc.cuenta LIKE '$rowCuentasIngresos[0]' AND (prc.vigencia='$vigenciaIni' OR prc.vigencia = '$vigenciaFin') AND trc.id_orden=prc.idrecibo AND NOT(trc.estado='N') AND trc.fecha between '$fechaIni' AND '$fechaFin' AND trc.tipo_mov='201' AND prc.seccion_presupuestal LIKE '$secPresu' AND prc.medio_pago LIKE '$medioPago' AND prc.vigencia_gasto LIKE '$vigGasto' AND prc.tipo='orden' AND NOT EXISTS (SELECT 1 FROM tesoordenpago tca WHERE tca.id_orden=trc.id_orden  AND tca.tipo_mov='401') GROUP BY prc.fuente, prc.seccion_presupuestal, prc.medio_pago, prc.vigencia_gasto, prc.productoservicio";
                $resRetencionOrdenPago = mysqli_query($linkbd, $sqlRetencionOrdenPago);
                while ($rowRetencionOrdenPago = mysqli_fetch_row($resRetencionOrdenPago)) {
                    
                    $datos2 = array();

                    if ($rowRetencionOrdenPago) {

                        array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        array_push($datos2, $rowRetencionOrdenPago[0]); //fuente
                        array_push($datos2, $rowRetencionOrdenPago[1]); //sec presu
                        array_push($datos2, $rowRetencionOrdenPago[2]); //medio pago
                        array_push($datos2, $rowRetencionOrdenPago[3]); //vig gasto
                        array_push($datos2, $rowRetencionOrdenPago[4]); //valor
                        array_push($datos2, $rowRetencionOrdenPago[5]); //cpc

                        array_push($consulta, $datos2); 
                    }
                }
                
                for ($i=0; $i < count($consulta); $i++) { 
                    
                    $result = validaArrayConsultaRecaudos($consulta[$i], $datosBase);

                    if ($result == -1) {
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $consulta[$i][4]); //vigencia gasto
                        array_push($prueba, $consulta[$i][2]); //seccion presupuestal
                        array_push($prueba, $rowCuentasIngresos[0]); //cuenta
                        array_push($prueba, $rowCuentasIngresos[1]); //Nombre cuenta
                        array_push($prueba, $consulta[$i][1]); //fuente
                        array_push($prueba, $consulta[$i][3]); //medio pago
                        array_push($prueba, $consulta[$i][6]); //CPC
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, "0"); //reduccion
                        array_push($prueba, "0"); //definitivo
                        array_push($prueba, "0"); //reservas
                        array_push($prueba, $consulta[$i][5]); //recaudo consulta

                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][13] += $consulta[$i][5]; //valor
                    }
                }

                $consulta = array();
                //srv_recaudo_factura_ppto
                $sqlSP = "SELECT prc.fuente, prc.seccion_presupuestal, prc.medio_pago, prc.vigencia_gasto, SUM(prc.valor), prc.producto_servicio FROM srv_recaudo_factura_ppto prc,srv_recaudo_factura trc WHERE prc.cuenta LIKE '$rowCuentasIngresos[0]' AND (prc.vigencia = '$vigenciaIni' OR prc.vigencia = '$vigenciaFin') AND trc.codigo_recaudo=prc.codigo_recaudo AND NOT(trc.estado='REVERSADO') AND trc.fecha_recaudo between '$fechaIni' AND '$fechaFin' AND prc.seccion_presupuestal LIKE '$secPresu' AND prc.medio_pago LIKE '$medioPago' AND prc.vigencia_gasto LIKE '$vigGasto' GROUP BY prc.fuente, prc.seccion_presupuestal, prc.medio_pago, prc.vigencia_gasto, prc.producto_servicio";
                $resSP = mysqli_query($linkbd, $sqlSP);
                while ($rowSP = mysqli_fetch_row($resSP)) {
                    
                    $datos2 = array();

                    if ($rowSP) {

                        array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        array_push($datos2, $rowSP[0]); //fuente
                        array_push($datos2, $rowSP[1]); //sec presu
                        array_push($datos2, $rowSP[2]); //medio pago
                        array_push($datos2, $rowSP[3]); //vig gasto
                        array_push($datos2, $rowSP[4]); //valor
                        array_push($datos2, $rowSP[5]); //cpc

                        array_push($consulta, $datos2); 
                    }
                }

                for ($i=0; $i < count($consulta); $i++) { 
                    
                    $result = validaArrayConsultaRecaudos($consulta[$i], $datosBase);

                    if ($result == -1) {
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $consulta[$i][4]); //vigencia gasto
                        array_push($prueba, $consulta[$i][2]); //seccion presupuestal
                        array_push($prueba, $rowCuentasIngresos[0]); //cuenta
                        array_push($prueba, $rowCuentasIngresos[1]); //Nombre cuenta
                        array_push($prueba, $consulta[$i][1]); //fuente
                        array_push($prueba, $consulta[$i][3]); //medio pago
                        array_push($prueba, $consulta[$i][6]); //CPC
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, "0"); //reduccion
                        array_push($prueba, "0"); //definitivo
                        array_push($prueba, "0"); //reservas
                        array_push($prueba, $consulta[$i][5]); //recaudo consulta

                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][13] += $consulta[$i][5]; //valor
                    }
                }

                $consulta = array();

                $sqlSPAntiguo = "SELECT servreciboscaja_det.fuente, servreciboscaja_det.seccion_presupuestal, servreciboscaja_det.medio_pago, servreciboscaja_det.vigencia_gasto, SUM(servreciboscaja_det.valor) FROM servreciboscaja_det, servreciboscaja WHERE servreciboscaja.estado = 'S' AND servreciboscaja.id_recibos = servreciboscaja_det.id_recibos AND servreciboscaja_det.cuentapres LIKE  '$rowCuentasIngresos[0]' AND servreciboscaja.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND servreciboscaja_det.seccion_presupuestal LIKE '$secPresu' AND servreciboscaja_det.medio_pago LIKE '$medioPago' AND servreciboscaja_det.vigencia_gasto LIKE '$vigGasto' GROUP BY servreciboscaja_det.fuente, servreciboscaja_det.seccion_presupuestal, servreciboscaja_det.medio_pago, servreciboscaja_det.vigencia_gasto";
                $resSPAntiguo = mysqli_query($linkbd, $sqlSPAntiguo);
                while ($rowSPAntiguo = mysqli_fetch_row($resSPAntiguo)) {

                    $datos2 = array();

                    if ($rowSPAntiguo) {

                        array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        array_push($datos2, $rowSPAntiguo[0]); //fuente
                        array_push($datos2, $rowSPAntiguo[1]); //sec presu
                        array_push($datos2, $rowSPAntiguo[2]); //medio pago
                        array_push($datos2, $rowSPAntiguo[3]); //vig gasto
                        array_push($datos2, $rowSPAntiguo[4]); //valor
                        array_push($datos2, ""); //cpc

                        array_push($consulta, $datos2); 
                    }
                }
                
                for ($i=0; $i < count($consulta); $i++) { 
                    
                    $result = validaArrayConsultaRecaudos($consulta[$i], $datosBase);

                    if ($result == -1) {
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $consulta[$i][4]); //vigencia gasto
                        array_push($prueba, $consulta[$i][2]); //seccion presupuestal
                        array_push($prueba, $rowCuentasIngresos[0]); //cuenta
                        array_push($prueba, $rowCuentasIngresos[1]); //Nombre cuenta
                        array_push($prueba, $consulta[$i][1]); //fuente
                        array_push($prueba, $consulta[$i][3]); //medio pago
                        array_push($prueba, $consulta[$i][6]); //CPC
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, "0"); //reduccion
                        array_push($prueba, "0"); //definitivo
                        array_push($prueba, "0"); //reservas
                        array_push($prueba, $consulta[$i][5]); //recaudo consulta

                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][13] += $consulta[$i][5]; //valor
                    }
                }

                //Superavit
                $superavit = array();

                $sqlSuperavit = "SELECT tsad.fuente, tsad.seccion_presupuestal, tsad.medio_pago, tsad.vigencia_gasto, SUM(tsad.valor) FROM tesosuperavit AS tsa, tesosuperavit_det AS tsad WHERE tsa.estado = 'S' AND tsa.id = tsad.id_tesosuperavit AND tsa.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND tsad.rubro LIKE '$rowCuentasIngresos[0]' AND tsad.seccion_presupuestal LIKE '$secPresu' AND tsad.medio_pago LIKE '$medioPago' AND vigencia_gasto LIKE '$vigGasto' GROUP BY tsad.fuente, tsad.seccion_presupuestal, tsad.medio_pago, tsad.vigencia_gasto";
                $resSuperavit = mysqli_query($linkbd, $sqlSuperavit);
                while ($rowSuperavit = mysqli_fetch_row($resSuperavit)) {
                    
                    $datos2 = array();

                    if ($rowSuperavit) {

                        array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        array_push($datos2, $rowSuperavit[0]); //fuente
                        array_push($datos2, $rowSuperavit[1]); //sec presu
                        array_push($datos2, $rowSuperavit[2]); //medio pago
                        array_push($datos2, $rowSuperavit[3]); //vig gasto
                        array_push($datos2, $rowSuperavit[4]); //valor
                        array_push($datos2, ""); //cpc
                        array_push($superavit, $datos2);

                        // array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        // array_push($datos2, $rowSPAntiguo[0]); //fuente
                        // array_push($datos2, $rowSPAntiguo[1]); //sec presu
                        // array_push($datos2, $rowSPAntiguo[2]); //medio pago
                        // array_push($datos2, $rowSPAntiguo[3]); //vig gasto
                        // array_push($datos2, $rowSPAntiguo[4]); //valor
                        // array_push($datos2, ""); //cpc
                    }
                }

                for ($i=0; $i < count($superavit); $i++) { 
                    
                    $result = validaArrayConsultaRecaudos($superavit[$i], $datosBase);
                    
                    if ($result == -1) {
                        
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $superavit[$i][2]); //vigencia gasto
                        array_push($prueba, ""); //seccion presupuestal
                        array_push($prueba, $rowCuentasIngresos[0]); //cuenta
                        array_push($prueba, $rowCuentasIngresos[1]); //Nombre cuenta
                        array_push($prueba, $superavit[$i][1]); //fuente
                        array_push($prueba, ""); //medio pago
                        array_push($prueba, $superavit[$i][3]); //CPC
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, "0"); //reduccion
                        array_push($prueba, "0"); //definitivo
                        array_push($prueba, "0"); //reservas
                        array_push($prueba, $superavit[$i][5]); //recaudo consulta
                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][13] += $superavit[$i][5];
                    }
                }

                $consulta = array();

                $queryspCumaribo = "SELECT TB2.fuente, TB2.seccion_presupuestal, TB2.medio_pago, TB2.vigencia_gasto, SUM(TB2.valor) from tesosinreciboscajasp TB1,pptosinrecibocajaspppto TB2 WHERE TB1.id_recibos=TB2.idrecibo AND TB1.estado='S' AND (TB2.vigencia = '$vigenciaIni' OR TB2.vigencia = '$vigenciaFin') AND TB1.vigencia=TB2.vigencia AND TB2.cuenta LIKE '$rowCuentasIngresos[0]' AND TB1.fecha between '$fechaIni' AND '$fechaFin' AND TB2.seccion_presupuestal LIKE '$secPresu' AND TB2.medio_pago LIKE '$medioPago' AND TB2.vigencia_gasto LIKE '$vigGasto' GROUP BY TB2.fuente, TB2.seccion_presupuestal, TB2.medio_pago, TB2.vigencia_gasto";
                $resspCumaribo = mysqli_query($linkbd, $queryspCumaribo);
                while ($rowspCumaribo = mysqli_fetch_row($resspCumaribo)) {
                    
                    $datos2 = array();

                    if ($rowspCumaribo) {

                        array_push($datos2, $rowCuentasIngresos[0]); //cuenta
                        array_push($datos2, $rowspCumaribo[0]); //fuente
                        array_push($datos2, $rowspCumaribo[1]); //sec presu
                        array_push($datos2, $rowspCumaribo[2]); //medio pago
                        array_push($datos2, $rowspCumaribo[3]); //vig gasto
                        array_push($datos2, $rowspCumaribo[4]); //valor
                        array_push($datos2, ""); //cpc
                        array_push($consulta, $datos2);
                    }
                }

                for ($i=0; $i < count($consulta); $i++) { 
                    
                    $result = validaArrayConsultaRecaudos($consulta[$i], $datosBase);
                    
                    if ($result == -1) {
                        
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $consulta[$i][2]); //vigencia gasto
                        array_push($prueba, ""); //seccion presupuestal
                        array_push($prueba, $rowCuentasIngresos[0]); //cuenta
                        array_push($prueba, $rowCuentasIngresos[1]); //Nombre cuenta
                        array_push($prueba, $consulta[$i][1]); //fuente
                        array_push($prueba, ""); //medio pago
                        array_push($prueba, $consulta[$i][3]); //CPC
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, "0"); //reduccion
                        array_push($prueba, "0"); //definitivo
                        array_push($prueba, "0"); //reservas
                        array_push($prueba, $consulta[$i][5]); //recaudo consulta
                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][13] += $consulta[$i][5];
                    }
                }

                $datosBase = llenaBase($datosBase, 14);
                $datosBase = llenaBase($datosBase, 15);
                $datosBase = llenaBase($datosBase, 16);

                //total Recaudos
                for ($i=0; $i < count($datosBase); $i++) { 
                    
                    $datosBase[$i][14] = $datosBase[$i][12] + $datosBase[$i][13];
                    $datosBase[$i][15] = $datosBase[$i][11] - $datosBase[$i][14];

                    $enEjecucion = 0;
                    $enEjecucion = round((($datosBase[$i][14]/$datosBase[$i][11]) * 100),2);
                
                    $valida = is_nan($enEjecucion);

                    if ($valida) {
                        $enEjecucion = 0;
                    }

                    $valida = is_infinite($enEjecucion);

                    if ($valida) {
                        $enEjecucion = 0;
                    }

                    $datosBase[$i][16] = $enEjecucion; 
                }                                    



                //Salida
                for ($i=0; $i < count($datosBase); $i++) { 
                    
                    $datosBase[$i][17] = encontrarFuente($datosBase[$i][5]);

                    if ($datosBase[$i][11] > 0 || $datosBase[$i][14] > 0) {
                        array_push($detalles, $datosBase[$i]);
                    }
                }
            }
        }

        mysqli_close($linkbd);  

        $out['detalles'] = $detalles;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();