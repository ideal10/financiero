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

    function validaArrayCpc($arrayNuevo, $arrayBase)
    {
        for ($i=0; $i < count($arrayBase); $i++) { 
            
            if (
                $arrayNuevo[0] == $arrayBase[$i][3] &&
                $arrayNuevo[1] == $arrayBase[$i][2] &&
                $arrayNuevo[2] == $arrayBase[$i][1] &&
                $arrayNuevo[3] == $arrayBase[$i][6] &&
                $arrayNuevo[4] == $arrayBase[$i][5] &&
                $arrayNuevo[6] == $arrayBase[$i][13]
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

    function llenaBaseVacio($arrayBase, $index) {

        for ($i=0; $i < count($arrayBase); $i++) { 
            
            $arrayBase[$i][$index] = "";
        }

        return $arrayBase;
    }

    if ($action == "datosIniciales") {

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

        $out['secPresupuestal'] = $seccionPresupuestal;
        $out['vigGasto'] = $vigenciaGasto;
    }

    if ($action == "datosFormulario") {

        // Tipo
        // A - Mayor
        // C - Captura
        // AC - Mayor de captura

        // Orden de array 
        // 0. Tipo
        // 1. Vigencia gasto
        // 2. Sec Presupuestal
        // 3. Codigo
        // 4. Nombre cuenta
        // 5. Fuente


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

        $sqlCuentasGastos = "SELECT codigo, nombre, tipo FROM cuentasccpet WHERE municipio=1 AND version='$maxVersion' AND codigo NOT LIKE '2.3%' $filtro ORDER BY id ASC";
        $resCuentasGastos = mysqli_query($linkbd, $sqlCuentasGastos);
        while ($rowCuentasGastos = mysqli_fetch_row($resCuentasGastos)) {
            
            if ($rowCuentasGastos[2] == 'A'){

                $datos = array();
                $presuInicial = 0;
                $adicion = 0;
                $reduccion = 0;
                $credito = 0;
                $contraCredito = 0;
                $definitivo = 0;
                $disponibilidad = 0;
                $compromisos = 0;
                $obligacion = 0;
                $egresos = 0;
                $saldo = 0;

                $sqlInicial = "SELECT COALESCE(SUM(valor),0) FROM ccpetinicialgastosfun WHERE cuenta LIKE '$rowCuentasGastos[0]%' AND seccion_presupuestal LIKE '$secPresu' AND vigencia_gasto LIKE '$vigGasto' AND medio_pago LIKE '$medioPago' AND (vigencia LIKE '$vigenciaIni' OR vigencia LIKE '$vigenciaFin')";
                $rowInicial = mysqli_fetch_row(mysqli_query($linkbd, $sqlInicial));

                $sqlAdicion = "SELECT COALESCE(SUM(valor),0) FROM ccpet_adiciones WHERE cuenta LIKE '$rowCuentasGastos[0]%' AND tipo_cuenta = 'G' AND seccion_presupuestal LIKE '$secPresu' AND codigo_vigenciag LIKE '$vigGasto' AND medio_pago LIKE '$medioPago' AND fecha BETWEEN '$fechaIni' AND '$fechaFin'";
                $rowAdicion = mysqli_fetch_row(mysqli_query($linkbd, $sqlAdicion));

                $sqlReduccion = "SELECT COALESCE(SUM(valor),0) FROM ccpet_reducciones WHERE cuenta LIKE '$rowCuentasGastos[0]%' AND tipo_cuenta = 'G' AND seccion_presupuestal LIKE '$secPresu' AND medio_pago LIKE '$medioPago' AND codigo_vigenciag LIKE '$vigGasto' AND estado = 'S' AND fecha BETWEEN '$fechaIni' AND '$fechaFin'";
                $rowReduccion = mysqli_fetch_row(mysqli_query($linkbd, $sqlReduccion));

                $sqlCredito = "SELECT COALESCE(SUM(valor),0) FROM ccpet_traslados WHERE cuenta LIKE '$rowCuentasGastos[0]%' AND tipo = 'C' AND seccion_presupuestal LIKE '$secPresu' AND medio_pago LIKE '$medioPago' AND codigo_vigenciag LIKE '$vigGasto' AND estado = 'S' AND fecha BETWEEN '$fechaIni' AND '$fechaFin'";
                $rowCredito = mysqli_fetch_row(mysqli_query($linkbd, $sqlCredito));

                $sqlContraCredito = "SELECT COALESCE(SUM(valor),0) FROM ccpet_traslados WHERE cuenta LIKE '$rowCuentasGastos[0]%' AND tipo = 'R' AND seccion_presupuestal LIKE '$secPresu' AND medio_pago LIKE '$medioPago' AND codigo_vigenciag LIKE '$vigGasto' AND estado = 'S' AND fecha BETWEEN '$fechaIni' AND '$fechaFin'";
                $rowContraCredito = mysqli_fetch_row(mysqli_query($linkbd, $sqlContraCredito));

                //cdp
                $sqlCdp = "SELECT COALESCE(SUM(TB2.valor),0) FROM ccpetcdp AS TB1, ccpetcdp_detalle AS TB2 WHERE TB1.vigencia = TB2.vigencia AND TB1.consvigencia = TB2.consvigencia AND TB2.seccion_presupuestal LIKE '$secPresu' AND TB2.medio_pago LIKE '$medioPago' AND TB2.codigo_vigenciag LIKE '$vigGasto' AND TB2.cuenta LIKE '$rowCuentasGastos[0]%' AND TB1.tipo_mov = '201' AND TB1.fecha BETWEEN '$fechaIni' AND '$fechaFin'";
                $rowCdp = mysqli_fetch_row(mysqli_query($linkbd, $sqlCdp));

                $sqlCdpRev = "SELECT COALESCE(SUM(TB2.valor),0) FROM ccpetcdp AS TB1, ccpetcdp_detalle AS TB2 WHERE TB1.vigencia = TB2.vigencia AND TB1.consvigencia = TB2.consvigencia AND TB2.seccion_presupuestal LIKE '$secPresu' AND TB2.medio_pago LIKE '$medioPago' AND TB2.codigo_vigenciag LIKE '$vigGasto' AND TB2.cuenta LIKE '$rowCuentasGastos[0]%' AND TB1.tipo_mov LIKE '4%' AND TB1.fecha BETWEEN '$fechaIni' AND '$fechaFin'";
                $rowCdpRev = mysqli_fetch_row(mysqli_query($linkbd, $sqlCdpRev));

                //rp
                $sqlRp = "SELECT COALESCE(SUM(TB2.valor),0) FROM ccpetrp AS TB1, ccpetrp_detalle AS TB2 WHERE TB1.vigencia = TB2.vigencia AND TB1.consvigencia = TB2.consvigencia AND TB2.seccion_presupuestal LIKE '$secPresu' AND TB2.medio_pago LIKE '$medioPago' AND TB2.codigo_vigenciag LIKE '$vigGasto' AND TB2.cuenta LIKE '$rowCuentasGastos[0]%' AND TB1.tipo_mov = '201'";
                $rowRp = mysqli_fetch_row(mysqli_query($linkbd, $sqlRp));

                $sqlRpRev = "SELECT COALESCE(SUM(TB2.valor),0) FROM ccpetrp AS TB1, ccpetrp_detalle AS TB2 WHERE TB1.vigencia = TB2.vigencia AND TB1.consvigencia = TB2.consvigencia AND TB2.seccion_presupuestal LIKE '$secPresu' AND TB2.medio_pago LIKE '$medioPago' AND TB2.codigo_vigenciag LIKE '$vigGasto' AND TB2.cuenta LIKE '$rowCuentasGastos[0]%' AND TB1.tipo_mov LIKE '4%'";
                $rowRpRev = mysqli_fetch_row(mysqli_query($linkbd, $sqlRpRev));

                //cxp
                $sqlCxp = "SELECT COALESCE(SUM(DET.valor),0) FROM tesoordenpago_det AS DET, tesoordenpago AS CAB WHERE CAB.id_orden = DET.id_orden AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND (DET.vigencia = '$vigenciaIni' OR DET.vigencia = '$vigenciaFin') AND DET.cuentapc LIKE '$rowCuentasGastos[0]%' AND DET.seccion_presupuestal LIKE '$secPresu' AND DET.medio_pago LIKE '$medioPago' AND DET.codigo_vigenciag LIKE '$vigGasto' AND CAB.estado != 'R'";
                $rowCxp = mysqli_fetch_row(mysqli_query($linkbd, $sqlCxp));

                //cxp nomina
                $sqlCxpNomina = "SELECT COALESCE(SUM(HD.valor),0) FROM humnom_presupuestal AS HD, humnomina_aprobado AS HN WHERE HN.id_nom = HD.id_nom AND HN.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND HN.estado!='N' AND HD.estado='P' AND HD.cuenta LIKE '$rowCuentasGastos[0]%' AND HD.seccion_presupuestal LIKE '$secPresu' AND HD.vigencia_gasto LIKE '$vigGasto' AND HD.medio_pago LIKE '$medioPago'";
                $rowCxpNomina = mysqli_fetch_row(mysqli_query($linkbd, $sqlCxpNomina));

                //egreso
                $sqlEgreso = "SELECT COALESCE(SUM(TD.valor),0) FROM tesoordenpago_det AS TD, tesoegresos AS TE WHERE (TD.vigencia = '$vigenciaIni' OR TD.vigencia = '$vigenciaFin') AND TE.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND TE.estado != 'N' AND TE.estado != 'R' AND TD.id_orden = TE.id_orden AND TD.cuentap LIKE '$rowCuentasGastos[0]%' AND TD.seccion_presupuestal LIKE '$secPresu' AND TD.codigo_vigenciag LIKE '$vigGasto' AND TD.medio_pago LIKE '$medioPago'";
                $rowEgreso = mysqli_fetch_row(mysqli_query($linkbd, $sqlEgreso));

                $sqlEgresoNomina = "SELECT COALESCE(SUM(TD.valordevengado),0) FROM tesoegresosnomina_det AS TD, tesoegresosnomina AS TE WHERE (TE.vigencia = '$vigenciaIni' OR TE.vigencia = '$vigenciaFin') AND TE.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND TD.id_egreso = TE.id_egreso AND TE.estado = 'S' AND NOT(TD.tipo='SE' OR TD.tipo='PE' OR TD.tipo='DS' OR TD.tipo='RE' OR TD.tipo='FS') AND TD.seccion_presupuestal LIKE '$secPresu' AND TD.codigo_vigenciag LIKE '$vigGasto' AND TD.medio_pago LIKE '$medioPago'";
                $rowEgresoNomina = mysqli_fetch_row(mysqli_query($linkbd, $sqlEgresoNomina));

                $presuInicial = $rowInicial[0];
                $adicion = $rowAdicion[0];
                $reduccion = $rowReduccion[0];
                $credito = $rowCredito[0];
                $contraCredito = $rowContraCredito[0];
                $definitivo = $presuInicial + $adicion - $reduccion + $credito - $contraCredito;
                $disponibilidad = $rowCdp[0] - $rowCdpRev[0];
                $compromisos = $rowRp[0] - $rowRpRev[0];
                $obligacion = $rowCxp[0] + $rowCxpNomina[0];
                $egresos = $rowEgreso[0] + $rowEgresoNomina[0];
                $saldo = $definitivo - $disponibilidad;


                if ($definitivo > 0) {

                    array_push($datos, 'A');
                    array_push($datos, ""); //Vig. gasto
                    array_push($datos, ""); //Sec. presupuestal
                    array_push($datos, $rowCuentasGastos[0]); //Codigo cuenta
                    array_push($datos, $rowCuentasGastos[1]); //Nombre cuenta
                    array_push($datos, ""); //Fuente
                    array_push($datos, ""); //Medio de pago
                    array_push($datos, $presuInicial); //Presupuesto Inicial
                    array_push($datos, $adicion); //Adiciones
                    array_push($datos, $reduccion); //Reduccciones
                    array_push($datos, $credito); //credito
                    array_push($datos, $contraCredito); //contracredito
                    array_push($datos, $definitivo); //definitivo 
                    array_push($datos, ""); //CPC
                    array_push($datos, $disponibilidad); 
                    array_push($datos, $compromisos); 
                    array_push($datos, $obligacion); 
                    array_push($datos, $egresos); 
                    array_push($datos, $saldo); 

                    array_push($detalles, $datos);
                }

                $out['detalles'] = $detalles;
            }
            else if ($rowCuentasGastos[2] == 'C') {

                $datosBase = array();

                $sqlPresupuestoInicial = "SELECT fuente, seccion_presupuestal, vigencia_gasto, medio_pago, SUM(valor) FROM ccpetinicialgastosfun WHERE cuenta LIKE '$rowCuentasGastos[0]' AND seccion_presupuestal LIKE '$secPresu' AND vigencia_gasto LIKE '$vigGasto' AND medio_pago LIKE '$medioPago' AND (vigencia = '$vigenciaIni' OR vigencia = '$vigenciaFin') AND valor <> 0 GROUP BY fuente, seccion_presupuestal, vigencia_gasto, medio_pago";
                $resPresupuestoInicial = mysqli_query($linkbd, $sqlPresupuestoInicial);
                while ($rowPresupuestoInicial = mysqli_fetch_row($resPresupuestoInicial)) {
                    
                    $datos2 = array();
                    
                    if ($rowPresupuestoInicial) {
                        
                        array_push($datos2, 'C');
                        array_push($datos2, $rowPresupuestoInicial[2]); //vigencia gasto
                        array_push($datos2, $rowPresupuestoInicial[1]); //seccion presupuestal
                        array_push($datos2, $rowCuentasGastos[0]); //cuenta
                        array_push($datos2, $rowCuentasGastos[1]); //Nombre cuenta
                        array_push($datos2, $rowPresupuestoInicial[0]); //fuente
                        array_push($datos2, $rowPresupuestoInicial[3]); //medio pago
                        array_push($datos2, $rowPresupuestoInicial[4]); //Valor inicial
                        
                        array_push($datosBase, $datos2);
                    }
                }
                
                //ADICIÓN

                $adicion = array();

                $sqlAdiciones = "SELECT fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, SUM(valor) FROM ccpet_adiciones WHERE cuenta LIKE '$rowCuentasGastos[0]' AND tipo_cuenta = 'G' AND seccion_presupuestal LIKE '$secPresu' AND medio_pago LIKE '$medioPago' AND codigo_vigenciag LIKE '$vigGasto' AND estado = 'S' AND fecha BETWEEN '$fechaIni' AND '$fechaFin' GROUP BY fuente, seccion_presupuestal, codigo_vigenciag, medio_pago";
                $resAdiciones = mysqli_query($linkbd, $sqlAdiciones);
                while ($rowAdiciones = mysqli_fetch_row($resAdiciones)) {

                    $datos2 = array();

                    if ($rowAdiciones) {

                        array_push($datos2, $rowCuentasGastos[0]); //cuenta
                        array_push($datos2, $rowAdiciones[1]); //seccion presupuestal
                        array_push($datos2, $rowAdiciones[2]); //vigencia gasto
                        array_push($datos2, $rowAdiciones[3]); //medio pago
                        array_push($datos2, $rowAdiciones[0]); //fuente
                        array_push($datos2, $rowAdiciones[4]); //valor

                        array_push($adicion, $datos2); 
                    }
                }    

                $datosBase = llenaBase($datosBase, 8);

                for ($i=0; $i < count($adicion); $i++) { 
                    
                    $result = validaArray($adicion[$i], $datosBase);

                    if ($result == -1) {
                        
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $adicion[$i][2]); //vigencia gasto
                        array_push($prueba, $adicion[$i][1]); //seccion presupuestal
                        array_push($prueba, $rowCuentasGastos[0]); //cuenta
                        array_push($prueba, $rowCuentasGastos[1]); //Nombre cuenta
                        array_push($prueba, $adicion[$i][4]); //fuente
                        array_push($prueba, $adicion[$i][3]); //medio pago
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, $adicion[$i][5]); //adicion
                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][8] = $adicion[$i][5];
                    }
                }

                //Reducción
                $reduccion = array();

                $sqlReduccion = "SELECT fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, SUM(valor) FROM ccpet_reducciones WHERE cuenta LIKE '$rowCuentasGastos[0]' AND tipo_cuenta = 'G' AND seccion_presupuestal LIKE '$secPresu' AND medio_pago LIKE '$medioPago' AND codigo_vigenciag LIKE '$vigGasto' AND estado = 'S' AND fecha BETWEEN '$fechaIni' AND '$fechaFin' GROUP BY fuente, seccion_presupuestal, codigo_vigenciag, medio_pago";
                $resReduccion = mysqli_query($linkbd, $sqlReduccion);
                while ($rowReduccion = mysqli_fetch_row($resReduccion)) {
                    
                    $datos2 = array();

                    if ($rowReduccion) {
                        array_push($datos2, $rowCuentasGastos[0]); //cuenta
                        array_push($datos2, $rowReduccion[1]); //seccion presupuestal
                        array_push($datos2, $rowReduccion[2]); //vigencia gasto
                        array_push($datos2, $rowReduccion[3]); //medio pago
                        array_push($datos2, $rowReduccion[0]); //fuente
                        array_push($datos2, $rowReduccion[4]); //valor

                        array_push($reduccion, $datos2); 
                    }
                }

                $datosBase = llenaBase($datosBase, 9);

                for ($i=0; $i < count($reduccion); $i++) { 
                    
                    $result = validaArray($reduccion[$i], $datosBase);
                    
                    if ($result == -1) {
                        
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $reduccion[$i][2]); //vigencia gasto
                        array_push($prueba, $reduccion[$i][1]); //seccion presupuestal
                        array_push($prueba, $rowCuentasGastos[0]); //cuenta
                        array_push($prueba, $rowCuentasGastos[1]); //Nombre cuenta
                        array_push($prueba, $reduccion[$i][4]); //fuente
                        array_push($prueba, $reduccion[$i][3]); //medio pago
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, $reduccion[$i][5]); //reduccion
                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][9] = $reduccion[$i][5];
                    }
                }

                //Credito
                $credito = array();

                $sqlCredito = "SELECT fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, SUM(valor) FROM ccpet_traslados WHERE cuenta LIKE '$rowCuentasGastos[0]' AND tipo_cuenta = 'C' AND seccion_presupuestal LIKE '$secPresu' AND medio_pago LIKE '$medioPago' AND codigo_vigenciag LIKE '$vigGasto' AND estado = 'S' AND fecha BETWEEN '$fechaIni' AND '$fechaFin' GROUP BY fuente, seccion_presupuestal, codigo_vigenciag, medio_pago";
                $resCredito = mysqli_query($linkbd, $sqlCredito);
                while ($rowCredito = mysqli_fetch_row($resCredito)) {
                    
                    $datos2 = array();

                    if ($rowCredito) {
                        array_push($datos2, $rowCuentasGastos[0]); //cuenta
                        array_push($datos2, $rowCredito[1]); //seccion presupuestal
                        array_push($datos2, $rowCredito[2]); //vigencia gasto
                        array_push($datos2, $rowCredito[3]); //medio pago
                        array_push($datos2, $rowCredito[0]); //fuente
                        array_push($datos2, $rowCredito[4]); //valor

                        array_push($credito, $datos2); 
                    }
                }

                $datosBase = llenaBase($datosBase, 10);

                for ($i=0; $i < count($credito); $i++) { 
                    
                    $result = validaArray($credito[$i], $datosBase);
                    
                    if ($result == -1) {
                        
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $credito[$i][2]); //vigencia gasto
                        array_push($prueba, $credito[$i][1]); //seccion presupuestal
                        array_push($prueba, $rowCuentasGastos[0]); //cuenta
                        array_push($prueba, $rowCuentasGastos[1]); //Nombre cuenta
                        array_push($prueba, $credito[$i][4]); //fuente
                        array_push($prueba, $credito[$i][3]); //medio pago
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, "0"); //reduccion
                        array_push($prueba, $credito[$i][5]); //credito
                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][10] = $credito[$i][5];
                    }
                }

                //contracredito

                $contraCredito = array();

                $sqlContraCredito = "SELECT fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, SUM(valor) FROM ccpet_traslados WHERE cuenta LIKE '$rowCuentasGastos[0]' AND tipo_cuenta = 'R' AND seccion_presupuestal LIKE '$secPresu' AND medio_pago LIKE '$medioPago' AND codigo_vigenciag LIKE '$vigGasto' AND estado = 'S' AND fecha BETWEEN '$fechaIni' AND '$fechaFin' GROUP BY fuente, seccion_presupuestal, codigo_vigenciag, medio_pago";
                $resContraCredito = mysqli_query($linkbd, $sqlContraCredito);
                while ($rowContraCredito = mysqli_fetch_row($resContraCredito)) {
                    
                    $datos2 = array();

                    if ($rowContraCredito) {
                        array_push($datos2, $rowCuentasGastos[0]); //cuenta
                        array_push($datos2, $rowContraCredito[1]); //seccion presupuestal
                        array_push($datos2, $rowContraCredito[2]); //vigencia gasto
                        array_push($datos2, $rowContraCredito[3]); //medio pago
                        array_push($datos2, $rowContraCredito[0]); //fuente
                        array_push($datos2, $rowContraCredito[4]); //valor

                        array_push($contraCredito, $datos2); 
                    }
                }

                $datosBase = llenaBase($datosBase, 11);

                for ($i=0; $i < count($contraCredito); $i++) { 
                    
                    $result = validaArray($contraCredito[$i], $datosBase);
                    
                    if ($result == -1) {
                        
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $contraCredito[$i][2]); //vigencia gasto
                        array_push($prueba, $contraCredito[$i][1]); //seccion presupuestal
                        array_push($prueba, $rowCuentasGastos[0]); //cuenta
                        array_push($prueba, $rowCuentasGastos[1]); //Nombre cuenta
                        array_push($prueba, $contraCredito[$i][4]); //fuente
                        array_push($prueba, $contraCredito[$i][3]); //medio pago
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, "0"); //reduccion
                        array_push($prueba, "0"); //credito
                        array_push($prueba, $contraCredito[$i][5]); //contracredito
                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][11] = $contraCredito[$i][5];
                    }
                }

                //Definitivo
                for ($i=0; $i < count($datosBase); $i++) { 
                    
                    $datosBase[$i][12] = $datosBase[$i][7] + $datosBase[$i][8] - $datosBase[$i][9] + $datosBase[$i][10] - $datosBase[$i][11];
                }
                //cdp

                $cdp = array();
            
                $sqlCdp = "SELECT TB2.fuente, TB2.seccion_presupuestal, TB2.codigo_vigenciag, TB2.medio_pago, SUM(TB2.valor), TB2.productoservicio FROM ccpetcdp AS TB1, ccpetcdp_detalle AS TB2 WHERE TB1.vigencia = TB2.vigencia AND TB1.consvigencia = TB2.consvigencia AND TB2.seccion_presupuestal LIKE '$secPresu' AND TB2.medio_pago LIKE '$medioPago' AND TB2.codigo_vigenciag LIKE '$vigGasto' AND TB2.cuenta LIKE '$rowCuentasGastos[0]' AND TB1.tipo_mov = '201' AND TB1.fecha BETWEEN '$fechaIni' AND '$fechaFin' GROUP BY TB2.seccion_presupuestal, TB2.medio_pago, TB2.codigo_vigenciag, TB2.fuente,TB2.productoservicio";
                $resCdp = mysqli_query($linkbd, $sqlCdp);
                while ($rowCdp = mysqli_fetch_row($resCdp)) {
                    
                    $datos2 = array();

                    if ($rowCdp) {
                        //var_dump($rowCdp);
                        array_push($datos2, $rowCuentasGastos[0]); //cuenta
                        array_push($datos2, $rowCdp[1]); //seccion presupuestal
                        array_push($datos2, $rowCdp[2]); //vigencia gasto
                        array_push($datos2, $rowCdp[3]); //medio pago
                        array_push($datos2, $rowCdp[0]); //fuente
                        array_push($datos2, $rowCdp[4]); //valor
                        array_push($datos2, $rowCdp[5]); //cpc

                        array_push($cdp, $datos2); 
                    }
                }
                
                $datosBase = llenaBaseVacio($datosBase, 13);
                $datosBase = llenaBase($datosBase, 14);

                //var_dump($datosBase);

                for ($i=0; $i < count($cdp); $i++) { 
                    
                    $result = validaArrayCpc($cdp[$i], $datosBase);
                    
                    if ($result == -1) {
                        
                        $prueba = array();

                        array_push($prueba, 'C');
                        array_push($prueba, $cdp[$i][2]); //vigencia gasto
                        array_push($prueba, $cdp[$i][1]); //seccion presupuestal
                        array_push($prueba, $rowCuentasGastos[0]); //cuenta
                        array_push($prueba, $rowCuentasGastos[1]); //Nombre cuenta
                        array_push($prueba, $cdp[$i][4]); //fuente
                        array_push($prueba, $cdp[$i][3]); //medio pago
                        array_push($prueba, "0"); //Valor inicial
                        array_push($prueba, "0"); //adicion
                        array_push($prueba, "0"); //reduccion
                        array_push($prueba, "0"); //credito
                        array_push($prueba, "0"); //cointracredito
                        array_push($prueba, "0"); //definitivo
                        array_push($prueba, $cdp[$i][6]); //cpc
                        array_push($prueba, $cdp[$i][5]); //cdp
                        array_push($datosBase, $prueba);
                    }
                    else {
                        $datosBase[$result][13] = $cdp[$i][6]; //cpc
                        $datosBase[$result][14] = $cdp[$i][5]; //valor
                    }
                }


                //Salida
                for ($i=0; $i < count($datosBase); $i++) { 
                    
                    //$datosBase[$i][18] = encontrarFuente($datosBase[$i][5]);

                    //if ($datosBase[$i][11] > 0 || $datosBase[$i][15] > 0) {
                        array_push($detalles, $datosBase[$i]);
                    //}
                }
            }
        }
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();