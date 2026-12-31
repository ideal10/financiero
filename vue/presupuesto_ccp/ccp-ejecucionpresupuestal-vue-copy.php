<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
	require_once '../../comun.inc';
    require '../../funciones.inc';
    require 'funcionesccp.inc.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $maxVersion = ultimaVersionGastosCCPET();


    $out = ['error' => false];

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if($action == 'show'){



    }

    if($action == 'fuentes'){

        $fuentes = [];
        $fuentesUsadas = [];
        $vigencia = $_POST['vigencia'];

        $sqlrIni = "SELECT DISTINCT fuente FROM ccpetinicialgastosfun WHERE vigencia = '".$vigencia."'";
        $resIni = mysqli_query($linkbd, $sqlrIni);
        while($rowIni = $resIni instanceof \mysqli_result ? mysqli_fetch_row($resIni) : null){
            array_push($fuentesUsadas, $rowIni[0]);
        }

        $sqlrAd = "SELECT DISTINCT fuente FROM ccpet_adiciones WHERE vigencia = '".$vigencia."' AND tipo_cuenta = 'G'";
        $respAd = mysqli_query($linkbd, $sqlrAd);
        while($rowAd = $respAd instanceof \mysqli_result ? mysqli_fetch_row($respAd) : null){
            array_push($fuentesUsadas, $rowAd[0]);
        }

        $sqlrTrasladosCred = "SELECT DISTINCT fuente FROM ccpet_traslados WHERE vigencia = '".$vigencia."' AND tipo = 'C'";
        $respTrasladosCred = mysqli_query($linkbd, $sqlrTrasladosCred);
        while($rowTrasladosCred = $respTrasladosCred instanceof \mysqli_result ? mysqli_fetch_row($respTrasladosCred) : null){
            array_push($fuentesUsadas, $rowTrasladosCred[0]);
        }

        $sqlrInv = "SELECT TB2.id_fuente FROM ccpproyectospresupuesto AS TB1, ccpproyectospresupuesto_presupuesto AS TB2 WHERE TB1.id = TB2.codproyecto AND TB1.vigencia = '$vigencia'";
        $respInv = mysqli_query($linkbd, $sqlrInv);
        while($rowInv = $respInv instanceof \mysqli_result ? mysqli_fetch_row($respInv) : null){
            array_push($fuentesUsadas, $rowInv[0]);
        }

        $sqlrFuentes = "SELECT codigo_fuente, nombre FROM ccpet_fuentes_cuipo WHERE version = (SELECT MAX(version) FROM ccpet_fuentes_cuipo)";
        $respFuentes = mysqli_query($linkbd, $sqlrFuentes);
        while($rowFuentes = $respFuentes instanceof \mysqli_result ? mysqli_fetch_row($respFuentes) : null){
            array_push($fuentes, $rowFuentes);
        }

        $out['fuentes'] = $fuentes;
        $out['fuentesUsadas'] = $fuentesUsadas;
    }

    if($action == 'presupuestoInicial'){

        //echo $_POST['seccionPresupuestal'];
        $seccionPresupuestal = $_POST['seccionPresupuestal'];
        $medioDePago = $_POST['medioDePago'];
        $vigenciaDelGasto = $_POST['vigenciaDelGasto'];
        $area = $_POST['area'];

        $vigencia = $_POST['vigencia'];
        $vigencia_ini = $_POST['vigencia_ini'];
        $vigencia_fin = $_POST['vigencia_fin'];

        $fechaIni = $_POST['fechaIni'];
        $fechaFin = $_POST['fechaFin'];

        $tipoGasto = $_POST['tipoGasto'];


        $crit1 = '';
        $crit1_inv = '';
        $crit1_inv_P5 = '';
        $crit1_inv_P8 = '';
        $crit1_Ad = '';
        $crit1_Nom = '';
        $crit1_egresp_Nom = '';

        $cuentaMaxLargo = '';

        $crit3 = '';

        if($seccionPresupuestal != '-1'){
            $crit1 = "AND seccion_presupuestal = '$seccionPresupuestal'";
            $crit1Det = "AND DET.seccion_presupuestal = '$seccionPresupuestal'";
            $crit1_inv = "AND P1.idunidadej = '$seccionPresupuestal'";
            $crit1_inv_ini = "AND CP.idunidadej = '$seccionPresupuestal'";
            $crit1_inv_P5 = "AND P5.idunidadej = '$seccionPresupuestal'";
            $crit1_inv_P8 = "AND P8.idunidadej = '$seccionPresupuestal'";
            $crit1_Ad = "AND CA.seccion_presupuestal = '$seccionPresupuestal'";
            $crit1_Nom = "AND HD.seccion_presupuestal = '$seccionPresupuestal'";
            $crit1_egresp_Nom = "AND TD.seccion_presupuestal = '$seccionPresupuestal'";

        }

        

        $crit2 = '';
        $crit2_inv = '';
        $crit2_inv_P6 = '';
        $crit2_inv_P7 = '';
        $crit2_Ad = '';
        $crit2_Nom = '';
        $crit2_egreso_Nom = '';


        if($medioDePago != '-1'){

            $crit2 = "AND medio_pago = '$medioDePago'";
            $crit2Det = "AND DET.medio_pago = '$medioDePago'";
            $crit2_inv = "AND P3.medio_pago = '$medioDePago'";
            $crit2_inv_ini = "AND CPD.medio_pago = '$medioDePago'";
            $crit2_inv_P6 = "AND P6.medio_pago = '$medioDePago'";
            $crit2_inv_P9 = "AND P9.medio_pago = '$medioDePago'";
            $crit2_Ad = "AND CA.medio_pago = '$medioDePago'";
            $crit2_Nom = "AND HD.medio_pago = '$medioDePago'";
            $crit2_egreso_Nom = "AND TD.medio_pago = '$medioDePago'";
        }

        $crit3 = "";
        $crit3_inv = "";
        $crit3_inv_ini = "";
        $crit3_inv_P6 = "";
        $crit3_inv_P9 = "";
        $crit3_Ad = "";
        $crit3_Nom = "";
        $crit3_egreso_Nom = "";
        $crit3_egreso_Nom_td = "";

        if($vigenciaDelGasto != '-1'){

            $crit3 = "AND vigencia_gasto = '$vigenciaDelGasto'";
            $crit3_inv = "AND P3.vigencia_gasto = '$vigenciaDelGasto'";
            $crit3_inv_cdp = "AND codigo_vigenciag = '$vigenciaDelGasto'";
            $crit3_inv_cdpDet = "AND DET.codigo_vigenciag = '$vigenciaDelGasto'";
            $crit3_inv_ini = "AND CPD.vigencia_gasto = '$vigenciaDelGasto'";
            $crit3_inv_P6 = "AND P6.codigo_vigenciag = '$vigenciaDelGasto'";
            $crit3_inv_P9 = "AND P9.codigo_vigenciag = '$vigenciaDelGasto'";
            $crit3_Ad = "AND CA.codigo_vigenciag = '$vigenciaDelGasto'";
            $crit3_Nom = "AND HD.vigencia_gasto = '$vigenciaDelGasto'";
            $crit3_egreso_Nom = "AND TD.vigencia_gasto = '$vigenciaDelGasto'";
            $crit3_egreso_Nom_td = "AND TD.codigo_vigenciag = '$vigenciaDelGasto'";

        }

        $critArea = '';
        $critArea_inv = '';
        $critArea_inv_P6 = '';
        $critArea_inv_P9 = '';
        $critArea_inv_ini = '';
        $critArea_inv_Ad = '';
        $critArea_cdp_det = '';
        $critArea_Nom_td = '';

        if($area != '-1'){
            $critArea = "AND area = '$area'";
            $critArea_inv = "AND P3.area = '$area'";
            $critArea_inv_P6 = "AND P6.area = '$area'";
            $critArea_inv_P9 = "AND P9.area = '$area'";
            $critArea_inv_ini = "AND CPD.area = '$area'";
            $critArea_inv_Ad = "AND CA.area = '$area'";
            $critArea_cdp_det = "AND DET.area = '$area'";
            $critArea_Nom_td = "AND TD.area = '$area'";
        }

        $crit_vig_gasto = '';
        $crit_vig_gasto_det = '';
        $crit_vig_gasto_det_p = '';
        $crit_vig_gasto_det_nom = '';
        $crit_vig_gasto_det_td = '';
        $crit_vig_gasto_ad_inv = '';
        $crit_vig_gasto_tras_inv = '';
        $crit_vig_gasto_ad_inv_ca = '';

        if($tipoGasto != '-1'){
            $crit_vig_gasto = "AND cuenta LIKE '$tipoGasto%'";
            $crit_vig_gasto_det = "AND DET.cuenta LIKE '$tipoGasto%'";
            $crit_vig_gasto_det_p = "AND DET.cuentap LIKE '$tipoGasto%'";
            $crit_vig_gasto_det_nom = "AND HD.cuenta LIKE '$tipoGasto%'";
            $crit_vig_gasto_det_td = "AND TD.cuentap LIKE '$tipoGasto%'";
            if($tipoGastos == '2.3'){
                $crit_vig_gasto_ad_inv = "AND P6.bpim != ''";
                $crit_vig_gasto_tras_inv = "AND P9.bpim != ''";
                $crit_vig_gasto_ad_inv_ca = "AND CA.bpim != ''";
            }

        }

        $cuentasCcpet = [];
        $cuentasCcpetUsadasFun = [];
        $cuentasCcpetUsadas = [];
        $cuentasCcpetUsadasAd = [];
        $cuentasCcpetUsadasRed = [];
        $cuentasCcpetUsadasCred = [];
        $cuentasCcpetUsadasContraCred = [];
        $cuentasCcpetUsadasProy = [];
        $nombreSectores = [];
        $nombreProgramas = [];
        $nombreSubProgramas = [];
        $nombreProductos = [];
        $nombreProgramatico = [];
        $cuentasCcpetUsadasCdp = [];
        $cuentasCcpetUsadasCdpInv = [];
        $cuentasCcpetUsadasRpInv = [];
        $cuentasCcpetUsadasRp = [];
        $cuentasCcpetUsadasCxpInv = [];
        $cuentasCcpetUsadasCxp = [];
        $cuentasCcpetUsadasEgreso = [];
        $cuentasCcpetUsadasEgresoInv = [];
        $cuentasCcpetUsadasIniInv = [];
        $cuentasCcpetUsadasAdInv = [];
        $cuentasCcpetUsadasRedInv = [];
        $cuentasCcpetUsadasTrasladoCredInv = [];
        $cuentasCcpetUsadasTrasladoContraCredInv = [];

        $sqlrMaxLargo = "SELECT codigo FROM cuentasccpet WHERE LENGTH(codigo) = (SELECT MAX(LENGTH(codigo)) FROM cuentasccpet WHERE version = '".$maxVersion."') AND version = '".$maxVersion."' LIMIT 1";
        $respMaxLargo = mysqli_query($linkbd, $sqlrMaxLargo);
        $rowMaxLargo = $respMaxLargo instanceof \mysqli_result ? mysqli_fetch_row($respMaxLargo) : null;
        $cuentaMaxLargo = $rowMaxLargo[0];

        //var_dump($_POST["basesApp"]);

        for($xy = 0; $xy < count((array) $_POST["basesApp"]); $xy++){

            $partConectBase = explode(",", $_POST["basesApp"][$xy][0]);
            $base = $partConectBase[0];
            $usuarioBase = $partConectBase[1];
            $unidad = $partConectBase[2];
            $nombre = $partConectBase[3];
            $tipo = $partConectBase[4];
            $id = $partConectBase[5];

            $linkmulti = conectar_Multi($base, $usuarioBase);
	        $linkmulti -> set_charset("utf8");
            $x = 0;
            $tamFuentes = count((array) $_POST["fuentes"]);
            do{
                $critFuente = $tamFuentes>0 ? "AND fuente LIKE '%".$_POST["fuentes"][$x]."%'" : '';
                $critFuenteInv = $tamFuentes>0 ? $_POST["fuentes"][$x] : '';

                //PRESUPUESTO INICIAL DE FUNCIONAMIENTO
                $sqlr = "SELECT cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, SUM(valor), area FROM ccpetinicialgastosfun WHERE (vigencia = '$vigencia_ini' OR vigencia = '$vigencia_fin') $crit1 $crit2 $crit3 $critArea $critFuente $crit_vig_gasto GROUP BY cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago,area ORDER BY cuenta ASC";
                $resp = mysqli_query($linkmulti, $sqlr);
                while($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null){
                    $inicial = [];
                    array_push($inicial, $row[0]);
                    array_push($inicial, $row[1]);
                    array_push($inicial, $row[2]);
                    array_push($inicial, $row[3]);
                    array_push($inicial, $row[4]);
                    array_push($inicial, $row[5]);
                    array_push($inicial, $unidad);
                    array_push($inicial, $nombre);
                    array_push($inicial, $row[6]);
                    array_push($cuentasCcpetUsadas, $inicial);
                    /* array_push($row, $unidad);
                    array_push($row, $nombre);
                    array_push($cuentasCcpetUsadas, $row); */
                }

                //adicion funcionamiento
                //$sqlrAd = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, SUM(valor), area, clasificador FROM ccpet_adiciones WHERE (vigencia = '$vigencia_ini' OR vigencia = '$vigencia_fin') $crit1 $crit2 $crit3_inv_cdp $critArea $critFuente $crit_vig_gasto AND ( SUBSTRING(cuenta, 1, 3) = '2.1' OR SUBSTRING(cuenta, 1, 3) = '2.2' OR SUBSTRING(cuenta, 1, 3) = '2.4') AND fecha BETWEEN '$fechaIni' AND '$fechaFin' GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, clasificador ORDER BY cuenta ASC";
                $sqlrAd = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, SUM(valor), area FROM ccpet_adiciones WHERE (vigencia = '$vigencia_ini' OR vigencia = '$vigencia_fin') $crit1 $crit2 $crit3_inv_cdp $critArea $critFuente $crit_vig_gasto AND ( SUBSTRING(cuenta, 1, 3) = '2.1' OR SUBSTRING(cuenta, 1, 3) = '2.2' OR SUBSTRING(cuenta, 1, 3) = '2.4') GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area ORDER BY cuenta ASC";
                $respAd = mysqli_query($linkmulti, $sqlrAd);
                while($rowAd = $respAd instanceof \mysqli_result ? mysqli_fetch_row($respAd) : null){
                    $adicion = [];
                    array_push($adicion, $rowAd[0]);
                    array_push($adicion, $rowAd[1]);
                    array_push($adicion, $rowAd[2]);
                    array_push($adicion, $rowAd[3]);
                    array_push($adicion, $rowAd[4]);
                    array_push($adicion, $rowAd[5]);
                    array_push($adicion, $unidad);
                    array_push($adicion, $nombre);
                    array_push($adicion, $rowAd[6]);
                    array_push($cuentasCcpetUsadasAd, $adicion);
                    /* array_push($rowAd, $unidad);
                    array_push($rowAd, $nombre);
                    array_push($cuentasCcpetUsadasAd, $rowAd); */
                }

                //Reduccion funcionamiento
                $sqlrRed = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, SUM(valor), area FROM ccpet_reducciones WHERE (vigencia = '$vigencia_ini' OR vigencia = '$vigencia_fin') $crit1 $crit2 $crit3_inv_cdp $critArea $critFuente $crit_vig_gasto AND ( SUBSTRING(cuenta, 1, 3) = '2.1' OR SUBSTRING(cuenta, 1, 3) = '2.2' OR SUBSTRING(cuenta, 1, 3) = '2.4') AND fecha BETWEEN '$fechaIni' AND '$fechaFin'  GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago,area ORDER BY cuenta ASC";
                $respRed = mysqli_query($linkmulti, $sqlrRed);
                while($rowRed = $respRed instanceof \mysqli_result ? mysqli_fetch_row($respRed) : null){
                    $reduccion = [];
                    array_push($reduccion, $rowRed[0]);
                    array_push($reduccion, $rowRed[1]);
                    array_push($reduccion, $rowRed[2]);
                    array_push($reduccion, $rowRed[3]);
                    array_push($reduccion, $rowRed[4]);
                    array_push($reduccion, $rowRed[5]);
                    array_push($reduccion, $unidad);
                    array_push($reduccion, $nombre);
                    array_push($reduccion, $rowRed[6]);
                    array_push($cuentasCcpetUsadasRed, $reduccion);
                    /* array_push($rowRed, $unidad);
                    array_push($rowRed, $nombre);
                    array_push($cuentasCcpetUsadasRed, $rowRed); */
                }

                //Traslado credito funcionamiento
                $sqlrCred = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, SUM(valor), area FROM ccpet_traslados WHERE (vigencia = '$vigencia_ini' OR vigencia = '$vigencia_fin') $crit1 $crit2 $crit3_inv_cdp $critArea $critFuente $crit_vig_gasto AND ( SUBSTRING(cuenta, 1, 3) = '2.1' OR SUBSTRING(cuenta, 1, 3) = '2.2' OR SUBSTRING(cuenta, 1, 3) = '2.4') AND fecha BETWEEN '$fechaIni' AND '$fechaFin' AND tipo='C' GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area ORDER BY cuenta ASC";
                $respCred = mysqli_query($linkmulti, $sqlrCred);
                while($rowCred = $respCred instanceof \mysqli_result ? mysqli_fetch_row($respCred) : null){
                    $credito = [];
                    array_push($credito, $rowCred[0]);
                    array_push($credito, $rowCred[1]);
                    array_push($credito, $rowCred[2]);
                    array_push($credito, $rowCred[3]);
                    array_push($credito, $rowCred[4]);
                    array_push($credito, $rowCred[5]);
                    array_push($credito, $unidad);
                    array_push($credito, $nombre);
                    array_push($credito, $rowCred[6]);
                    array_push($cuentasCcpetUsadasCred, $credito);
                    /* array_push($rowCred, $unidad);
                    array_push($rowCred, $nombre);
                    array_push($cuentasCcpetUsadasCred, $rowCred); */
                }

                //Traslado contracredito funcionamiento
                $sqlrContraCred = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, SUM(valor), area FROM ccpet_traslados WHERE (vigencia = '$vigencia_ini' OR vigencia = '$vigencia_fin') $crit1 $crit2 $crit3_inv_cdp $critArea $critFuente $crit_vig_gasto AND ( SUBSTRING(cuenta, 1, 3) = '2.1' OR SUBSTRING(cuenta, 1, 3) = '2.2' OR SUBSTRING(cuenta, 1, 3) = '2.4') AND fecha BETWEEN '$fechaIni' AND '$fechaFin' AND tipo='R' GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area ORDER BY cuenta ASC";
                $respContraCred = mysqli_query($linkmulti, $sqlrContraCred);
                while($rowContraCred = $respContraCred instanceof \mysqli_result ? mysqli_fetch_row($respContraCred) : null){
                    $contraCredito = [];
                    array_push($contraCredito, $rowContraCred[0]);
                    array_push($contraCredito, $rowContraCred[1]);
                    array_push($contraCredito, $rowContraCred[2]);
                    array_push($contraCredito, $rowContraCred[3]);
                    array_push($contraCredito, $rowContraCred[4]);
                    array_push($contraCredito, $rowContraCred[5]);
                    array_push($contraCredito, $unidad);
                    array_push($contraCredito, $nombre);
                    array_push($contraCredito, $rowContraCred[6]);
                    array_push($cuentasCcpetUsadasContraCred, $contraCredito);
                    /* array_push($rowContraCred, $unidad);
                    array_push($rowContraCred, $nombre);
                    array_push($cuentasCcpetUsadasContraCred, $rowContraCred); */
                }

                //adicion inversion
                if($tipoGasto != '-1'){
                    if($tipoGasto == '2.3'){
                        //$sqlrProy = "SELECT P2.*, P1.codigo, P1.nombre, P3.id_fuente, P1.idunidadej, P3.vigencia_gasto, P3.medio_pago, P3.area FROM ccpproyectospresupuesto AS P1, ccpproyectospresupuesto_productos AS P2, ccpproyectospresupuesto_presupuesto AS P3 WHERE (P1.vigencia = '$vigencia_ini' OR P1.vigencia = '$vigencia_fin') AND P1.id = P2.codproyecto AND P1.id=P3.codproyecto AND  P2.indicador = P3.indicador_producto AND P3.id_fuente LIKE '%$critFuenteInv%' $crit1_inv $crit2_inv $crit3_inv $critArea_inv UNION SELECT P4.*, P5.codigo, P5.nombre, P6.fuente, P5.idunidadej, P6.codigo_vigenciag, P6.medio_pago, P6.area FROM ccpproyectospresupuesto AS P5, ccpproyectospresupuesto_productos AS P4, ccpet_adiciones AS P6 WHERE (P5.vigencia = '$vigencia_ini' OR P5.vigencia = '$vigencia_fin') AND P5.id = P4.codproyecto AND P5.codigo=P6.bpim AND P4.indicador = P6.programatico AND P6.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND P6.fuente LIKE '%$critFuenteInv%' AND P5.idunidadej = P6.seccion_presupuestal $crit1_inv_P5 $crit2_inv_P6 $crit3_inv_P6 $critArea_inv_P6 $crit_vig_gasto_ad_inv UNION SELECT P7.*, P8.codigo, P8.nombre, P9.fuente, P8.idunidadej, P9.codigo_vigenciag, P9.medio_pago, P9.area FROM ccpproyectospresupuesto AS P8, ccpproyectospresupuesto_productos AS P7, ccpet_traslados AS P9 WHERE (P8.vigencia = '$vigencia_ini' OR P8.vigencia = '$vigencia_fin') AND P8.id = P7.codproyecto AND P8.codigo=P9.bpim AND P7.indicador = P9.programatico AND P9.fuente LIKE '%$critFuenteInv%' $crit1_inv_P8 $crit2_inv_P9 $crit3_inv_P9 $critArea_inv_P9 $crit_vig_gasto_tras_inv ORDER BY indicador ASC";

                        $sqlrProy = "SELECT P2.*, P1.codigo, P1.nombre, P3.id_fuente, P1.idunidadej, P3.vigencia_gasto, P3.medio_pago, P3.area FROM ccpproyectospresupuesto AS P1, ccpproyectospresupuesto_productos AS P2, ccpproyectospresupuesto_presupuesto AS P3 WHERE (P1.vigencia = '$vigencia_ini' OR P1.vigencia = '$vigencia_fin') AND P1.id = P2.codproyecto AND P1.id=P3.codproyecto AND  P2.indicador = P3.indicador_producto AND P3.id_fuente LIKE '%$critFuenteInv%' $crit1_inv $crit2_inv $crit3_inv $critArea_inv UNION SELECT P4.*, P5.codigo, P5.nombre, P6.fuente, P5.idunidadej, P6.codigo_vigenciag, P6.medio_pago, P6.area FROM ccpproyectospresupuesto AS P5, ccpproyectospresupuesto_productos AS P4, ccpet_adiciones AS P6 WHERE (P5.vigencia = '$vigencia_ini' OR P5.vigencia = '$vigencia_fin') AND P5.id = P4.codproyecto AND P5.codigo=P6.bpim AND P4.indicador = P6.programatico AND P6.fuente LIKE '%$critFuenteInv%' AND P5.idunidadej = P6.seccion_presupuestal $crit1_inv_P5 $crit2_inv_P6 $crit3_inv_P6 $critArea_inv_P6 $crit_vig_gasto_ad_inv UNION SELECT P7.*, P8.codigo, P8.nombre, P9.fuente, P8.idunidadej, P9.codigo_vigenciag, P9.medio_pago, P9.area FROM ccpproyectospresupuesto AS P8, ccpproyectospresupuesto_productos AS P7, ccpet_traslados AS P9 WHERE (P8.vigencia = '$vigencia_ini' OR P8.vigencia = '$vigencia_fin') AND P8.id = P7.codproyecto AND P8.codigo=P9.bpim AND P7.indicador = P9.programatico AND P9.fuente LIKE '%$critFuenteInv%' $crit1_inv_P8 $crit2_inv_P9 $crit3_inv_P9 $critArea_inv_P9 $crit_vig_gasto_tras_inv ORDER BY indicador ASC";

                        $respProy = mysqli_query($linkmulti, $sqlrProy);
                        while($rowProy = $respProy instanceof \mysqli_result ? mysqli_fetch_row($respProy) : null){
                            array_push($rowProy, $unidad);
                            array_push($rowProy, $nombre);
                            array_push($cuentasCcpetUsadasProy, $rowProy);
                        }

                        //Inicial inversion
                        $sqlrIniInv = "SELECT CP.idunidadej, CP.codigo, CPD.id_fuente, CPD.medio_pago, CPD.indicador_producto, CPD.valorcsf, CPD.valorssf, CPD.vigencia_gasto, CPD.area FROM ccpproyectospresupuesto AS CP, ccpproyectospresupuesto_presupuesto AS CPD WHERE (CP.vigencia = '$vigencia_ini' OR CP.vigencia = '$vigencia_fin') AND CP.id=CPD.codproyecto AND CPD.id_fuente LIKE '%$critFuenteInv%' $crit1_inv_ini $crit2_inv_ini $crit3_inv_ini $critArea_inv_ini";
                        $respIniInv = mysqli_query($linkmulti, $sqlrIniInv);
                        while($rowIniInv = $respIniInv instanceof \mysqli_result ? mysqli_fetch_row($respIniInv) : null){
                            $inicial_inversion = [];
                            array_push($inicial_inversion, $rowIniInv[0]);
                            array_push($inicial_inversion, $rowIniInv[1]);
                            array_push($inicial_inversion, $rowIniInv[2]);
                            array_push($inicial_inversion, $rowIniInv[3]);
                            array_push($inicial_inversion, $rowIniInv[4]);
                            array_push($inicial_inversion, $rowIniInv[5]);
                            array_push($inicial_inversion, $rowIniInv[6]);
                            array_push($inicial_inversion, $rowIniInv[7]);
                            array_push($inicial_inversion, $unidad);
                            array_push($inicial_inversion, $nombre);
                            array_push($inicial_inversion, $rowIniInv[8]);
                            array_push($cuentasCcpetUsadasIniInv, $inicial_inversion);
                            /* array_push($rowIniInv, $unidad);
                            array_push($rowIniInv, $nombre);
                            array_push($cuentasCcpetUsadasIniInv, $rowIniInv); */
                        }
                    }

                }else{
                    /* $sqlrProy = "SELECT P2.*, P1.codigo, P1.nombre, P3.id_fuente, P1.idunidadej, P3.vigencia_gasto, P3.medio_pago, P3.area FROM ccpproyectospresupuesto AS P1, ccpproyectospresupuesto_productos AS P2, ccpproyectospresupuesto_presupuesto AS P3 WHERE (P1.vigencia = '$vigencia_ini' OR P1.vigencia = '$vigencia_fin') AND P1.id = P2.codproyecto AND P1.id=P3.codproyecto AND  P2.indicador = P3.indicador_producto AND P3.id_fuente LIKE '%$critFuenteInv%' $crit1_inv $crit2_inv $crit3_inv $critArea_inv UNION SELECT P4.*, P5.codigo, P5.nombre, P6.fuente, P5.idunidadej, P6.codigo_vigenciag, P6.medio_pago, P6.area FROM ccpproyectospresupuesto AS P5, ccpproyectospresupuesto_productos AS P4, ccpet_adiciones AS P6 WHERE (P5.vigencia = '$vigencia_ini' OR P5.vigencia = '$vigencia_fin') AND P5.id = P4.codproyecto AND P5.codigo=P6.bpim AND P4.indicador = P6.programatico AND P6.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND P6.fuente LIKE '%$critFuenteInv%' AND P5.idunidadej = P6.seccion_presupuestal $crit1_inv_P5 $crit2_inv_P6 $crit3_inv_P6 $critArea_inv_P6 UNION SELECT P7.*, P8.codigo, P8.nombre, P9.fuente, P8.idunidadej, P9.codigo_vigenciag, P9.medio_pago, P9.area FROM ccpproyectospresupuesto AS P8, ccpproyectospresupuesto_productos AS P7, ccpet_traslados AS P9 WHERE (P8.vigencia = '$vigencia_ini' OR P8.vigencia = '$vigencia_fin') AND P8.id = P7.codproyecto AND P8.codigo=P9.bpim AND P7.indicador = P9.programatico AND P9.fuente LIKE '%$critFuenteInv%' $crit1_inv_P8 $crit2_inv_P9 $crit3_inv_P9 $critArea_inv_P9 ORDER BY indicador ASC"; */

                    $sqlrProy = "SELECT P2.*, P1.codigo, P1.nombre, P3.id_fuente, P1.idunidadej, P3.vigencia_gasto, P3.medio_pago, P3.area FROM ccpproyectospresupuesto AS P1, ccpproyectospresupuesto_productos AS P2, ccpproyectospresupuesto_presupuesto AS P3 WHERE (P1.vigencia = '$vigencia_ini' OR P1.vigencia = '$vigencia_fin') AND P1.id = P2.codproyecto AND P1.id=P3.codproyecto AND  P2.indicador = P3.indicador_producto AND P3.id_fuente LIKE '%$critFuenteInv%' $crit1_inv $crit2_inv $crit3_inv $critArea_inv UNION SELECT P4.*, P5.codigo, P5.nombre, P6.fuente, P5.idunidadej, P6.codigo_vigenciag, P6.medio_pago, P6.area FROM ccpproyectospresupuesto AS P5, ccpproyectospresupuesto_productos AS P4, ccpet_adiciones AS P6 WHERE (P5.vigencia = '$vigencia_ini' OR P5.vigencia = '$vigencia_fin') AND P5.id = P4.codproyecto AND P5.codigo=P6.bpim AND P4.indicador = P6.programatico AND P6.fuente LIKE '%$critFuenteInv%' AND P5.idunidadej = P6.seccion_presupuestal $crit1_inv_P5 $crit2_inv_P6 $crit3_inv_P6 $critArea_inv_P6 UNION SELECT P7.*, P8.codigo, P8.nombre, P9.fuente, P8.idunidadej, P9.codigo_vigenciag, P9.medio_pago, P9.area FROM ccpproyectospresupuesto AS P8, ccpproyectospresupuesto_productos AS P7, ccpet_traslados AS P9 WHERE (P8.vigencia = '$vigencia_ini' OR P8.vigencia = '$vigencia_fin') AND P8.id = P7.codproyecto AND P8.codigo=P9.bpim AND P7.indicador = P9.programatico AND P9.fuente LIKE '%$critFuenteInv%' $crit1_inv_P8 $crit2_inv_P9 $crit3_inv_P9 $critArea_inv_P9 ORDER BY indicador ASC";

                    $respProy = mysqli_query($linkmulti, $sqlrProy);
                    while($rowProy = $respProy instanceof \mysqli_result ? mysqli_fetch_row($respProy) : null){
                        array_push($rowProy, $unidad);
                        array_push($rowProy, $nombre);
                        array_push($cuentasCcpetUsadasProy, $rowProy);
                    }

                    //Inicial inversion
                    $sqlrIniInv = "SELECT CP.idunidadej, CP.codigo, CPD.id_fuente, CPD.medio_pago, CPD.indicador_producto, CPD.valorcsf, CPD.valorssf, CPD.vigencia_gasto, CPD.area FROM ccpproyectospresupuesto AS CP, ccpproyectospresupuesto_presupuesto AS CPD WHERE (CP.vigencia = '$vigencia_ini' OR CP.vigencia = '$vigencia_fin') AND CP.id=CPD.codproyecto AND CPD.id_fuente LIKE '%$critFuenteInv%' $crit1_inv_ini $crit2_inv_ini $crit3_inv_ini $critArea_inv_ini";
                    $respIniInv = mysqli_query($linkmulti, $sqlrIniInv);
                    while($rowIniInv = $respIniInv instanceof \mysqli_result ? mysqli_fetch_row($respIniInv) : null){
                        $inicial_inversion = [];
                        array_push($inicial_inversion, $rowIniInv[0]);
                        array_push($inicial_inversion, $rowIniInv[1]);
                        array_push($inicial_inversion, $rowIniInv[2]);
                        array_push($inicial_inversion, $rowIniInv[3]);
                        array_push($inicial_inversion, $rowIniInv[4]);
                        array_push($inicial_inversion, $rowIniInv[5]);
                        array_push($inicial_inversion, $rowIniInv[6]);
                        array_push($inicial_inversion, $rowIniInv[7]);    
                        array_push($inicial_inversion, $unidad);
                        array_push($inicial_inversion, $nombre);
                        array_push($inicial_inversion, $rowIniInv[8]);
                        array_push($cuentasCcpetUsadasIniInv, $inicial_inversion);
                        /* array_push($rowIniInv, $unidad);
                        array_push($rowIniInv, $nombre);
                        array_push($cuentasCcpetUsadasIniInv, $rowIniInv); */
                    }
                }


                //Adicional inversion
                //$sqlrAdInv = "SELECT CA.seccion_presupuestal, CA.bpim, CA.fuente, CA.medio_pago, CA.programatico, SUM(CA.valor), CA.codigo_vigenciag, CA.area FROM ccpet_adiciones AS CA WHERE (CA.vigencia = '$vigencia_ini' OR CA.vigencia = '$vigencia_fin') $crit1_Ad $crit2_Ad $crit3_Ad $critArea_inv_Ad $crit_vig_gasto_ad_inv_ca AND CA.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND CA.fuente LIKE '%$critFuenteInv%' GROUP BY CA.seccion_presupuestal, CA.bpim, CA.fuente, CA.medio_pago, CA.programatico, CA.codigo_vigenciag, CA.area";

                $sqlrAdInv = "SELECT CA.seccion_presupuestal, CA.bpim, CA.fuente, CA.medio_pago, CA.programatico, SUM(CA.valor), CA.codigo_vigenciag, CA.area FROM ccpet_adiciones AS CA WHERE (CA.vigencia = '$vigencia_ini' OR CA.vigencia = '$vigencia_fin') $crit1_Ad $crit2_Ad $crit3_Ad $critArea_inv_Ad $crit_vig_gasto_ad_inv_ca AND CA.fuente LIKE '%$critFuenteInv%' GROUP BY CA.seccion_presupuestal, CA.bpim, CA.fuente, CA.medio_pago, CA.programatico, CA.codigo_vigenciag, CA.area";

                //$sqlrIniInv = "SELECT CP.idunidadej, CP.codigo, CPD.id_fuente, CPD.medio_pago, CPD.indicador_producto, CPD.valorcsf, CPD.valorssf, CPD.vigencia_gasto FROM ccpproyectospresupuesto AS CP, ccpproyectospresupuesto_presupuesto AS CPD WHERE CP.vigencia = '$vigencia' AND CP.id=CPD.codproyecto";
                $respAdInv = mysqli_query($linkmulti, $sqlrAdInv);
                while($rowAdInv = $respAdInv instanceof \mysqli_result ? mysqli_fetch_row($respAdInv) : null){
                    array_push($rowAdInv, $unidad);
                    array_push($rowAdInv, $nombre);
                    array_push($cuentasCcpetUsadasAdInv, $rowAdInv);
                }

                //Reduccion inversion
                $sqlrRedInv = "SELECT CA.seccion_presupuestal, CA.bpim, CA.fuente, CA.medio_pago, CA.programatico, SUM(CA.valor), CA.codigo_vigenciag, CA.area FROM ccpet_reducciones AS CA WHERE (CA.vigencia = '$vigencia_ini' OR CA.vigencia = '$vigencia_fin') AND CA.fuente LIKE '%$critFuenteInv%' $crit1_Ad $crit2_Ad $crit3_Ad $critArea_inv_Ad $crit_vig_gasto_ad_inv_ca AND CA.fecha BETWEEN '$fechaIni' AND '$fechaFin' GROUP BY CA.seccion_presupuestal, CA.bpim, CA.fuente, CA.medio_pago, CA.programatico, CA.codigo_vigenciag, CA.area";
                //$sqlrIniInv = "SELECT CP.idunidadej, CP.codigo, CPD.id_fuente, CPD.medio_pago, CPD.indicador_producto, CPD.valorcsf, CPD.valorssf, CPD.vigencia_gasto FROM ccpproyectospresupuesto AS CP, ccpproyectospresupuesto_presupuesto AS CPD WHERE CP.vigencia = '$vigencia' AND CP.id=CPD.codproyecto";
                $respRedInv = mysqli_query($linkmulti, $sqlrRedInv);
                while($rowRedInv = $respRedInv instanceof \mysqli_result ? mysqli_fetch_row($respRedInv) : null){
                    array_push($rowRedInv, $unidad);
                    array_push($rowRedInv, $nombre);
                    array_push($cuentasCcpetUsadasRedInv, $rowRedInv);
                }

                //Traslados credito inversion
                $sqlrTrasladoInv = "SELECT CA.seccion_presupuestal, CA.bpim, CA.fuente, CA.medio_pago, CA.programatico, SUM(CA.valor), CA.codigo_vigenciag, CA.area FROM ccpet_traslados AS CA WHERE (CA.vigencia = '$vigencia_ini' OR CA.vigencia = '$vigencia_fin') AND CA.bpim!='' AND CA.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND CA.tipo = 'C' AND CA.fuente LIKE '%$critFuenteInv%' $crit1_Ad $crit2_Ad $crit3_Ad $critArea_inv_Ad $crit_vig_gasto_ad_inv_ca GROUP BY CA.seccion_presupuestal, CA.bpim, CA.fuente, CA.medio_pago, CA.programatico, CA.codigo_vigenciag, CA.area";
                //$sqlrIniInv = "SELECT CP.idunidadej, CP.codigo, CPD.id_fuente, CPD.medio_pago, CPD.indicador_producto, CPD.valorcsf, CPD.valorssf, CPD.vigencia_gasto FROM ccpproyectospresupuesto AS CP, ccpproyectospresupuesto_presupuesto AS CPD WHERE CP.vigencia = '$vigencia' AND CP.id=CPD.codproyecto";
                $respTrasladoInv = mysqli_query($linkmulti, $sqlrTrasladoInv);
                while($rowTrasladoInv = $respTrasladoInv instanceof \mysqli_result ? mysqli_fetch_row($respTrasladoInv) : null){
                    array_push($rowTrasladoInv, $unidad);
                    array_push($rowTrasladoInv, $nombre);
                    array_push($cuentasCcpetUsadasTrasladoCredInv, $rowTrasladoInv);
                }

                //Traslados contra credito inversion
                $sqlrTrasladoContraInv = "SELECT CA.seccion_presupuestal, CA.bpim, CA.fuente, CA.medio_pago, CA.programatico, SUM(CA.valor), CA.codigo_vigenciag, CA.area FROM ccpet_traslados AS CA WHERE (CA.vigencia = '$vigencia_ini' OR CA.vigencia = '$vigencia_fin') AND CA.bpim!='' AND CA.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND CA.tipo = 'R' AND CA.fuente LIKE '%$critFuenteInv%' $crit1_Ad $crit2_Ad $crit3_Ad $critArea_inv_Ad $crit_vig_gasto_ad_inv_ca GROUP BY CA.seccion_presupuestal, CA.bpim, CA.fuente, CA.medio_pago, CA.programatico, CA.codigo_vigenciag, CA.area";
                //$sqlrIniInv = "SELECT CP.idunidadej, CP.codigo, CPD.id_fuente, CPD.medio_pago, CPD.indicador_producto, CPD.valorcsf, CPD.valorssf, CPD.vigencia_gasto FROM ccpproyectospresupuesto AS CP, ccpproyectospresupuesto_presupuesto AS CPD WHERE CP.vigencia = '$vigencia' AND CP.id=CPD.codproyecto";
                $respTrasladoContraInv = mysqli_query($linkmulti, $sqlrTrasladoContraInv);
                while($rowTrasladoContraInv = $respTrasladoContraInv instanceof \mysqli_result ? mysqli_fetch_row($respTrasladoContraInv) : null){
                    array_push($rowTrasladoContraInv, $unidad);
                    array_push($rowTrasladoContraInv, $nombre);
                    array_push($cuentasCcpetUsadasTrasladoContraCredInv, $rowTrasladoContraInv);
                }

                //Cdp funcionamiento, sercicio a la deuda AND fecha BETWEEN '$fechaIni' AND '$fechaFin'
                $sqlrCdp = "SELECT DISTINCT DET.cuenta, DET.fuente, DET.seccion_presupuestal, DET.codigo_vigenciag, DET.medio_pago, SUM(DET.valor), CAB.consvigencia, CAB.vigencia, DET.area FROM ccpetcdp_detalle AS DET, ccpetcdp CAB WHERE CAB.consvigencia = DET.consvigencia AND CAB.vigencia = DET.vigencia AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND (DET.vigencia = '$vigencia_ini' OR DET.vigencia = '$vigencia_fin') AND ( SUBSTRING(DET.cuenta, 1, 3) = '2.1' OR SUBSTRING(DET.cuenta, 1, 3) = '2.2' OR SUBSTRING(DET.cuenta, 1, 3) = '2.4') AND CAB.tipo_mov = '201' AND DET.tipo_mov = '201' AND DET.fuente LIKE '%$critFuenteInv%' $crit1Det $crit2Det $crit3_inv_cdpDet $critArea_cdp_det $crit_vig_gasto_det GROUP BY DET.cuenta, DET.fuente, DET.seccion_presupuestal, DET.codigo_vigenciag, DET.medio_pago, DET.area ORDER BY DET.cuenta ASC ";
                $respCdp = mysqli_query($linkmulti, $sqlrCdp);
                while($rowCdp = $respCdp instanceof \mysqli_result ? mysqli_fetch_row($respCdp) : null){

                    $sqlrCdpRev = "SELECT SUM(DET.valor) FROM ccpetcdp_detalle AS DET, ccpetcdp CAB WHERE CAB.consvigencia = DET.consvigencia AND CAB.vigencia = DET.vigencia AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND CAB.vigencia = '$rowCdp[7]' AND (DET.vigencia = '$vigencia_ini' OR DET.vigencia = '$vigencia_fin') AND DET.cuenta = '$rowCdp[0]' AND CAB.tipo_mov LIKE '4%' AND DET.tipo_mov LIKE '4%' AND DET.fuente = '$rowCdp[1]' AND DET.seccion_presupuestal = '$rowCdp[2]' AND DET.codigo_vigenciag = '$rowCdp[3]' AND DET.area = '$rowCdp[8]' AND DET.medio_pago = '$rowCdp[4]' $crit1Det $crit2Det $crit3_inv_cdpDet $critArea_cdp_det GROUP BY DET.cuenta, DET.fuente, DET.seccion_presupuestal, DET.codigo_vigenciag, DET.medio_pago, DET.area ";
                    $respCdpRev = mysqli_query($linkmulti, $sqlrCdpRev);
                    $rowCdpRev = $respCdpRev instanceof \mysqli_result ? mysqli_fetch_row($respCdpRev) : null;

                    $cdps = [];
                    $totalCdp = 0;

                    $totalCdp = round($rowCdp[5], 2) - round($rowCdpRev[0], 2);
                    array_push($cdps, $rowCdp[0]);
                    array_push($cdps, $rowCdp[1]);
                    array_push($cdps, $rowCdp[2]);
                    array_push($cdps, $rowCdp[3]);
                    array_push($cdps, $rowCdp[4]);
                    array_push($cdps, round($totalCdp, 2));
                    array_push($cdps, $unidad);
                    array_push($cdps, $nombre);
                    array_push($cdps, $rowCdp[8]);

                    array_push($cuentasCcpetUsadasCdp, $cdps);
                }

                //Cdp Inversion
                $sqlrCdpInv = "SELECT DISTINCT DET.seccion_presupuestal, DET.bpim, DET.fuente, DET.medio_pago, DET.indicador_producto, SUM(DET.valor), DET.codigo_vigenciag, CAB.consvigencia, CAB.vigencia, DET.area FROM ccpetcdp_detalle AS DET, ccpetcdp AS CAB WHERE CAB.consvigencia = DET.consvigencia AND CAB.vigencia = DET.vigencia AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND (DET.vigencia = '$vigencia_ini' OR DET.vigencia = '$vigencia_fin') AND SUBSTRING(DET.cuenta, 1, 3) = '2.3' AND CAB.tipo_mov = '201' AND DET.tipo_mov = '201' AND DET.fuente LIKE '%$critFuenteInv%' $crit1Det $crit2Det $crit3_inv_cdpDet $critArea_cdp_det $crit_vig_gasto_det GROUP BY DET.seccion_presupuestal, DET.bpim, DET.fuente, DET.medio_pago, DET.indicador_producto, DET.codigo_vigenciag, CAB.consvigencia, CAB.vigencia, DET.area ";
                $respCdpInv = mysqli_query($linkmulti, $sqlrCdpInv);
                while($rowCdpInv = $respCdpInv instanceof \mysqli_result ? mysqli_fetch_row($respCdpInv) : null){

                    $sqlrCdpInvRev = "SELECT SUM(DET.valor) FROM ccpetcdp_detalle AS DET, ccpetcdp AS CAB WHERE CAB.consvigencia = DET.consvigencia AND CAB.vigencia = DET.vigencia AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND CAB.consvigencia = '$rowCdpInv[7]'  AND CAB.vigencia = '$rowCdpInv[8]' AND (DET.vigencia = '$vigencia_ini' OR DET.vigencia = '$vigencia_fin') AND SUBSTRING(DET.cuenta, 1, 3) = '2.3' AND CAB.tipo_mov LIKE '4%' AND DET.tipo_mov LIKE '4%' AND DET.seccion_presupuestal = '$rowCdpInv[0]' AND DET.bpim = '$rowCdpInv[1]' AND DET.fuente = '$rowCdpInv[2]' AND DET.medio_pago = '$rowCdpInv[3]' AND DET.indicador_producto = '$rowCdpInv[4]' AND DET.codigo_vigenciag = '$rowCdpInv[6]' AND DET.area = '$rowCdpInv[9]' $crit1Det $crit2Det $crit3_inv_cdpDet $critArea_cdp_det GROUP BY DET.seccion_presupuestal, DET.bpim, DET.fuente, DET.medio_pago, DET.indicador_producto, DET.codigo_vigenciag, DET.area";
                    $respCdpInvRev = mysqli_query($linkmulti, $sqlrCdpInvRev);
                    $rowCdpInvRev = $respCdpInvRev instanceof \mysqli_result ? mysqli_fetch_row($respCdpInvRev) : null;

                    $cdpsInv = [];
                    $totalCdpInv = 0;

                    $totalCdpInv = round($rowCdpInv[5], 2) - round($rowCdpInvRev[0], 2);
                    array_push($cdpsInv, $rowCdpInv[0]);
                    array_push($cdpsInv, $rowCdpInv[1]);
                    array_push($cdpsInv, $rowCdpInv[2]);
                    array_push($cdpsInv, $rowCdpInv[3]);
                    array_push($cdpsInv, $rowCdpInv[4]);
                    array_push($cdpsInv, round($totalCdpInv, 2));
                    array_push($cdpsInv, $rowCdpInv[6]);
                    array_push($cdpsInv, $unidad);
                    array_push($cdpsInv, $nombre);
                    array_push($cdpsInv, $rowCdpInv[8]);

                    array_push($cuentasCcpetUsadasCdpInv, $cdpsInv);
                }

                //RPS DE INVERSION
                $sqlrRpInv = "SELECT DET.seccion_presupuestal, DET.bpim, DET.fuente, DET.medio_pago, DET.indicador_producto, SUM(DET.valor), DET.codigo_vigenciag, CAB.consvigencia, CAB.vigencia, DET.area FROM ccpetrp_detalle AS DET, ccpetrp AS CAB WHERE CAB.consvigencia = DET.consvigencia AND CAB.vigencia = DET.vigencia AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND (DET.vigencia = '$vigencia_ini' OR DET.vigencia = '$vigencia_fin') AND SUBSTRING(DET.cuenta, 1, 3) = '2.3' AND CAB.tipo_mov = '201' AND DET.tipo_mov = '201' AND CAB.tipo_mov = DET.tipo_mov AND DET.fuente LIKE '%$critFuenteInv%' $crit1Det $crit2Det $crit3_inv_cdpDet $critArea_cdp_det $crit_vig_gasto_det GROUP BY DET.seccion_presupuestal, DET.bpim, DET.fuente, DET.medio_pago, DET.indicador_producto, DET.codigo_vigenciag, DET.tipo_mov, CAB.consvigencia, CAB.vigencia, DET.area ";
                $respRpInv = mysqli_query($linkmulti, $sqlrRpInv);
                while($rowRpInv = $respRpInv instanceof \mysqli_result ? mysqli_fetch_row($respRpInv) : null){

                    $sqlrRpInvRev = "SELECT SUM(DET.valor) FROM ccpetrp_detalle AS DET, ccpetrp AS CAB WHERE CAB.consvigencia = DET.consvigencia AND CAB.vigencia = DET.vigencia AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND CAB.consvigencia = '$rowRpInv[7]' AND CAB.vigencia = '$rowRpInv[8]' AND (DET.vigencia = '$vigencia_ini' OR DET.vigencia = '$vigencia_fin') AND SUBSTRING(DET.cuenta, 1, 3) = '2.3' AND CAB.tipo_mov LIKE '4%' AND DET.tipo_mov LIKE '4%' AND DET.seccion_presupuestal = '$rowRpInv[0]' AND DET.bpim = '$rowRpInv[1]' AND DET.fuente = '$rowRpInv[2]' AND DET.medio_pago = '$rowRpInv[3]' AND  DET.indicador_producto = '$rowRpInv[4]' AND DET.codigo_vigenciag = '$rowRpInv[6]' AND DET.area = '$rowRpInv[9]' $crit1Det $crit2Det $crit3_inv_cdpDet $critArea_cdp_det GROUP BY DET.seccion_presupuestal, DET.bpim, DET.fuente, DET.medio_pago, DET.indicador_producto, DET.codigo_vigenciag, DET.area";
                    /* if($rowRpInv[7] == '429'){
                        echo $sqlrRpInvRev."separador";
                    } */
                    $respRpInvRev = mysqli_query($linkmulti, $sqlrRpInvRev);
                    $rowRpInvRev = $respRpInvRev instanceof \mysqli_result ? mysqli_fetch_row($respRpInvRev) : null;

                    $rpsInv = [];
                    $totalRpInv = 0;
                    $totalRpInv = round($rowRpInv[5] - $rowRpInvRev[0], 2);

                    array_push($rpsInv, $rowRpInv[0]);
                    array_push($rpsInv, $rowRpInv[1]);
                    array_push($rpsInv, $rowRpInv[2]);
                    array_push($rpsInv, $rowRpInv[3]);
                    array_push($rpsInv, $rowRpInv[4]);
                    array_push($rpsInv, $totalRpInv);
                    array_push($rpsInv, $rowRpInv[6]);
                    array_push($rpsInv, $unidad);
                    array_push($rpsInv, $nombre);
                    array_push($rpsInv, $rowRpInv[9]);

                    array_push($cuentasCcpetUsadasRpInv, $rpsInv);
                }

                //CXP DE INVERSION NOMINA NUEVA
                $sqlrRpInv = "SELECT DET.seccion_presupuestal, DET.bpim, DET.fuente, DET.medio_pago, DET.indicador_producto, SUM(DET.valor), DET.codigo_vigenciag, CAB.consvigencia, CAB.vigencia, DET.area FROM ccpetrp_detalle AS DET, ccpetrp AS CAB, humnomina_aprobado AS HN WHERE CAB.consvigencia = DET.consvigencia AND CAB.vigencia = DET.vigencia AND CAB.consvigencia = HN.id_rp AND CAB.vigencia = HN.vigencia AND HN.estado != 'N' AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND (DET.vigencia = '$vigencia_ini' OR DET.vigencia = '$vigencia_fin') AND SUBSTRING(DET.cuenta, 1, 3) = '2.3' AND CAB.tipo_mov = '201' AND DET.tipo_mov = '201' AND CAB.tipo_mov = DET.tipo_mov AND DET.fuente LIKE '%$critFuenteInv%' $crit1Det $crit2Det $crit3_inv_cdpDet $critArea_cdp_det $crit_vig_gasto_det GROUP BY DET.seccion_presupuestal, DET.bpim, DET.fuente, DET.medio_pago, DET.indicador_producto, DET.codigo_vigenciag, DET.tipo_mov, CAB.consvigencia, CAB.vigencia, DET.area ";
                $respRpInv = mysqli_query($linkmulti, $sqlrRpInv);
                while($rowRpInv = $respRpInv instanceof \mysqli_result ? mysqli_fetch_row($respRpInv) : null){

                    $sqlrRpInvRev = "SELECT SUM(DET.valor) FROM ccpetrp_detalle AS DET, ccpetrp AS CAB WHERE CAB.consvigencia = DET.consvigencia AND CAB.vigencia = DET.vigencia AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND CAB.consvigencia = '$rowRpInv[7]' AND CAB.vigencia = '$rowRpInv[8]' AND (DET.vigencia = '$vigencia_ini' OR DET.vigencia = '$vigencia_fin') AND SUBSTRING(DET.cuenta, 1, 3) = '2.3' AND CAB.tipo_mov LIKE '4%' AND DET.tipo_mov LIKE '4%' AND DET.seccion_presupuestal = '$rowRpInv[0]' AND DET.bpim = '$rowRpInv[1]' AND DET.fuente = '$rowRpInv[2]' AND DET.medio_pago = '$rowRpInv[3]' AND  DET.indicador_producto = '$rowRpInv[4]' AND DET.codigo_vigenciag = '$rowRpInv[6]' AND DET.area = '$rowRpInv[9]' $crit1Det $crit2Det $crit3_inv_cdpDet $critArea_cdp_det GROUP BY DET.seccion_presupuestal, DET.bpim, DET.fuente, DET.medio_pago, DET.indicador_producto, DET.codigo_vigenciag, DET.area";
                    /* if($rowRpInv[7] == '429'){
                        echo $sqlrRpInvRev."separador";
                    } */
                    $respRpInvRev = mysqli_query($linkmulti, $sqlrRpInvRev);
                    $rowRpInvRev = $respRpInvRev instanceof \mysqli_result ? mysqli_fetch_row($respRpInvRev) : null;

                    $rpsInv = [];
                    $totalRpInv = 0;
                    $totalRpInv = round($rowRpInv[5] - $rowRpInvRev[0], 2);

                    array_push($rpsInv, $rowRpInv[0]);
                    array_push($rpsInv, $rowRpInv[1]);
                    array_push($rpsInv, $rowRpInv[2]);
                    array_push($rpsInv, $rowRpInv[3]);
                    array_push($rpsInv, $rowRpInv[4]);
                    array_push($rpsInv, $totalRpInv);
                    array_push($rpsInv, $rowRpInv[6]);
                    array_push($rpsInv, $unidad);
                    array_push($rpsInv, $nombre);
                    array_push($rpsInv, $rowRpInv[9]);

                    array_push($cuentasCcpetUsadasCxpInv, $rpsInv);

                    array_push($cuentasCcpetUsadasEgresoInv, $rpsInv);
                }

                //rp funcionamiento
                $sqlrRp = "SELECT DISTINCT DET.cuenta, DET.fuente, DET.seccion_presupuestal, DET.codigo_vigenciag, DET.medio_pago, SUM(DET.valor), CAB.consvigencia, CAB.vigencia, DET.area FROM ccpetrp_detalle AS DET, ccpetrp AS CAB WHERE CAB.consvigencia = DET.consvigencia AND CAB.vigencia = DET.vigencia AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND (DET.vigencia = '$vigencia_ini' OR DET.vigencia = '$vigencia_fin') AND ( SUBSTRING(DET.cuenta, 1, 3) = '2.1' OR SUBSTRING(DET.cuenta, 1, 3) = '2.2' OR SUBSTRING(DET.cuenta, 1, 3) = '2.4') AND CAB.tipo_mov = '201' AND DET.tipo_mov = '201' AND DET.fuente LIKE '%$critFuenteInv%' $crit1Det $crit2Det $crit3_inv_cdpDet $critArea_cdp_det $crit_vig_gasto_det GROUP BY DET.cuenta, DET.fuente, DET.seccion_presupuestal, DET.codigo_vigenciag, DET.medio_pago, DET.area ORDER BY DET.cuenta ASC ";
                $respRp = mysqli_query($linkmulti, $sqlrRp);
                while($rowRp = $respRp instanceof \mysqli_result ? mysqli_fetch_row($respRp) : null){

                    $sqlrRpRev = "SELECT SUM(DET.valor) FROM ccpetrp_detalle AS DET, ccpetrp AS CAB WHERE CAB.consvigencia = DET.consvigencia AND CAB.vigencia = DET.vigencia AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND CAB.vigencia = '$rowRp[7]' AND (DET.vigencia = '$vigencia_ini' OR DET.vigencia = '$vigencia_fin') AND DET.cuenta = '$rowRp[0]' AND CAB.tipo_mov LIKE '4%' AND DET.tipo_mov LIKE '4%' AND DET.fuente = '$rowRp[1]' AND DET.seccion_presupuestal = '$rowRp[2]' AND DET.codigo_vigenciag = '$rowRp[3]' AND DET.area = '$rowRp[8]' AND DET.medio_pago = '$rowRp[4]' $crit1Det $crit2Det $crit3_inv_cdpDet $critArea_cdp_det GROUP BY DET.cuenta, DET.fuente, DET.seccion_presupuestal, DET.codigo_vigenciag, DET.medio_pago, DET.area";
                    $respRpRev = mysqli_query($linkmulti, $sqlrRpRev);
                    $rowRpRev = $respRpRev instanceof \mysqli_result ? mysqli_fetch_row($respRpRev) : null;

                    $rps = [];
                    $totalRp = round($rowRp[5] - $rowRpRev[0], 2);

                    array_push($rps, $rowRp[0]);
                    array_push($rps, $rowRp[1]);
                    array_push($rps, $rowRp[2]);
                    array_push($rps, $rowRp[3]);
                    array_push($rps, $rowRp[4]);
                    array_push($rps, $totalRp);
                    array_push($rps, $unidad);
                    array_push($rps, $nombre);
                    array_push($rps, $rowRp[8]);

                    array_push($cuentasCcpetUsadasRp, $rps);
                }

                //cxp funcionamiento nomina nueva
                $sqlrRp = "SELECT DISTINCT DET.cuenta, DET.fuente, DET.seccion_presupuestal, DET.codigo_vigenciag, DET.medio_pago, SUM(DET.valor), CAB.consvigencia, CAB.vigencia, DET.area FROM ccpetrp_detalle AS DET, ccpetrp AS CAB, humnomina_aprobado AS HN WHERE CAB.consvigencia = DET.consvigencia AND CAB.vigencia = DET.vigencia AND CAB.consvigencia = HN.id_rp AND CAB.vigencia = HN.vigencia AND HN.estado != 'N' AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND (DET.vigencia = '$vigencia_ini' OR DET.vigencia = '$vigencia_fin') AND ( SUBSTRING(DET.cuenta, 1, 3) = '2.1' OR SUBSTRING(DET.cuenta, 1, 3) = '2.2' OR SUBSTRING(DET.cuenta, 1, 3) = '2.4') AND CAB.tipo_mov = '201' AND DET.tipo_mov = '201' AND DET.fuente LIKE '%$critFuenteInv%' $crit1Det $crit2Det $crit3_inv_cdpDet $critArea_cdp_det $crit_vig_gasto_det GROUP BY DET.cuenta, DET.fuente, DET.seccion_presupuestal, DET.codigo_vigenciag, DET.medio_pago, DET.area ORDER BY DET.cuenta ASC ";
                $respRp = mysqli_query($linkmulti, $sqlrRp);
                while($rowRp = $respRp instanceof \mysqli_result ? mysqli_fetch_row($respRp) : null){

                    $sqlrRpRev = "SELECT SUM(DET.valor) FROM ccpetrp_detalle AS DET, ccpetrp AS CAB WHERE CAB.consvigencia = DET.consvigencia AND CAB.vigencia = DET.vigencia AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND CAB.vigencia = '$rowRp[7]' AND (DET.vigencia = '$vigencia_ini' OR DET.vigencia = '$vigencia_fin') AND DET.cuenta = '$rowRp[0]' AND CAB.tipo_mov LIKE '4%' AND DET.tipo_mov LIKE '4%' AND DET.fuente = '$rowRp[1]' AND DET.seccion_presupuestal = '$rowRp[2]' AND DET.codigo_vigenciag = '$rowRp[3]' AND DET.area = '$rowRp[8]' AND DET.medio_pago = '$rowRp[4]' $crit1Det $crit2Det $crit3_inv_cdpDet $critArea_cdp_det GROUP BY DET.cuenta, DET.fuente, DET.seccion_presupuestal, DET.codigo_vigenciag, DET.medio_pago, DET.area";
                    $respRpRev = mysqli_query($linkmulti, $sqlrRpRev);
                    $rowRpRev = $respRpRev instanceof \mysqli_result ? mysqli_fetch_row($respRpRev) : null;

                    $rps = [];
                    $totalRp = round($rowRp[5] - $rowRpRev[0], 2);

                    array_push($rps, $rowRp[0]);
                    array_push($rps, $rowRp[1]);
                    array_push($rps, $rowRp[2]);
                    array_push($rps, $rowRp[3]);
                    array_push($rps, $rowRp[4]);
                    array_push($rps, $totalRp);
                    array_push($rps, $unidad);
                    array_push($rps, $nombre);
                    array_push($rps, $rowRp[8]);

                    array_push($cuentasCcpetUsadasCxp, $rps);

                    array_push($cuentasCcpetUsadasEgreso, $rps);
                }

                //cxp funcionamiento
                $sqlrCxp = "SELECT DISTINCT DET.cuentap, DET.fuente, DET.seccion_presupuestal, DET.codigo_vigenciag, DET.medio_pago, SUM(DET.valor), DET.area FROM tesoordenpago_det AS DET, tesoordenpago AS CAB WHERE CAB.id_orden = DET.id_orden AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND (DET.vigencia = '$vigencia_ini' OR DET.vigencia = '$vigencia_fin') AND ( SUBSTRING(DET.cuentap, 1, 3) = '2.1' OR SUBSTRING(DET.cuentap, 1, 3) = '2.2' OR SUBSTRING(DET.cuentap, 1, 3) = '2.4') AND CAB.estado != 'R' AND DET.fuente LIKE '%$critFuenteInv%' $crit1Det $crit2Det $crit3_inv_cdpDet $critArea_cdp_det $crit_vig_gasto_det_p GROUP BY DET.cuentap, DET.fuente, DET.seccion_presupuestal, DET.codigo_vigenciag, DET.medio_pago, DET.area ORDER BY DET.cuentap ASC ";

                $respCxp = mysqli_query($linkmulti, $sqlrCxp);
                while($rowCxp = $respCxp instanceof \mysqli_result ? mysqli_fetch_row($respCxp) : null){
                    $cxp = [];
                    array_push($cxp, $rowCxp[0]);
                    array_push($cxp, $rowCxp[1]);
                    array_push($cxp, $rowCxp[2]);
                    array_push($cxp, $rowCxp[3]);
                    array_push($cxp, $rowCxp[4]);
                    array_push($cxp, $rowCxp[5]);
                    array_push($cxp, $unidad);
                    array_push($cxp, $nombre);
                    array_push($cxp, $rowCxp[6]);
                    array_push($cuentasCcpetUsadasCxp, $cxp);
                    /* array_push($rowCxp, $unidad);
                    array_push($rowCxp, $nombre);
                    array_push($cuentasCcpetUsadasCxp, $rowCxp); */
                }

                //cxp nomina
                $sqlrCxpN = "SELECT DISTINCT HD.cuenta, HD.fuente, HD.seccion_presupuestal, HD.vigencia_gasto, HD.medio_pago, SUM(HD.valor) FROM humnom_presupuestal AS HD, humnomina_aprobado AS HN WHERE HN.id_nom = HD.id_nom AND HN.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND HN.estado!='N' AND HD.estado='P' AND ( SUBSTRING(HD.cuenta, 1, 3) = '2.1' OR SUBSTRING(HD.cuenta, 1, 3) = '2.2' OR SUBSTRING(HD.cuenta, 1, 3) = '2.4') AND HD.fuente LIKE '%$critFuenteInv%' $crit1_Nom $crit2_Nom $crit3_Nom $crit_vig_gasto_det_nom GROUP BY HD.cuenta, HD.fuente, HD.seccion_presupuestal, HD.vigencia_gasto, HD.medio_pago ORDER BY HD.cuenta ASC ";
                $respCxpN = mysqli_query($linkmulti, $sqlrCxpN);
                while($rowCxpN = $respCxpN instanceof \mysqli_result ? mysqli_fetch_row($respCxpN) : null){
                    array_push($rowCxpN, $unidad);
                    array_push($rowCxpN, $nombre);
                    array_push($cuentasCcpetUsadasCxp, $rowCxpN);
                }

                //Cxp Inversion
                $sqlrCxpInv = "SELECT DISTINCT DET.seccion_presupuestal, DET.bpim, DET.fuente, DET.medio_pago, DET.indicador_producto, SUM(DET.valor), DET.codigo_vigenciag, DET.area FROM tesoordenpago_det AS DET, tesoordenpago AS CAB WHERE CAB.id_orden = DET.id_orden AND CAB.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND (DET.vigencia = '$vigencia_ini' OR DET.vigencia = '$vigencia_fin') AND SUBSTRING(DET.cuentap, 1, 3) = '2.3' AND CAB.estado != 'R' AND DET.fuente LIKE '%$critFuenteInv%' $crit1Det $crit2Det $crit3_inv_cdpDet $critArea_cdp_det $crit_vig_gasto_det_p GROUP BY DET.seccion_presupuestal, DET.bpim, DET.fuente, DET.medio_pago, DET.indicador_producto, DET.codigo_vigenciag ";
                $respCxpInv = mysqli_query($linkmulti, $sqlrCxpInv);
                while($rowCxpInv = $respCxpInv instanceof \mysqli_result ? mysqli_fetch_row($respCxpInv) : null){
                    array_push($rowCxpInv, $unidad);
                    array_push($rowCxpInv, $nombre);
                    array_push($cuentasCcpetUsadasCxpInv, $rowCxpInv);
                }

                //Cxp Inversion Nomina
                $sqlrCxpInvN = "SELECT DISTINCT HD.seccion_presupuestal, HD.bpin, HD.fuente, HD.medio_pago, HD.indicador, SUM(HD.valor), HD.vigencia_gasto FROM humnom_presupuestal AS HD, humnomina_aprobado AS HN WHERE HN.id_nom = HD.id_nom AND HN.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND HD.estado='P' AND SUBSTRING(HD.cuenta, 1, 3) = '2.3' AND HD.fuente LIKE '%$critFuenteInv%' $crit1_Nom $crit2_Nom $crit3_Nom $crit_vig_gasto_det_nom GROUP BY HD.seccion_presupuestal, HD.bpin, HD.fuente, HD.medio_pago, HD.indicador, HD.vigencia_gasto";
                $respCxpInvN = mysqli_query($linkmulti, $sqlrCxpInvN);
                while($rowCxpInvN = $respCxpInvN instanceof \mysqli_result ? mysqli_fetch_row($respCxpInvN) : null){
                    array_push($rowCxpInvN, $unidad);
                    array_push($rowCxpInvN, $nombre);
                    array_push($cuentasCcpetUsadasCxpInv, $rowCxpInvN);
                }

                //egreso funcionamiento
                $sqlrEgreso = "SELECT DISTINCT TD.cuentap, TD.fuente, TD.seccion_presupuestal, TD.codigo_vigenciag, TD.medio_pago, SUM(".\Modules\Tesoreria\Egreso\PagosSql::rubro('TE', 'TD')."), TD.area FROM tesoordenpago_det AS TD, tesoegresos AS TE WHERE (TD.vigencia = '$vigencia_ini' OR TD.vigencia = '$vigencia_fin') AND TE.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND TD.id_orden = TE.id_orden AND ( SUBSTRING(TD.cuentap, 1, 3) = '2.1' OR SUBSTRING(TD.cuentap, 1, 3) = '2.2' OR SUBSTRING(TD.cuentap, 1, 3) = '2.4') AND TE.estado != 'N' AND TE.estado != 'R' AND TD.fuente LIKE '%$critFuenteInv%' $crit1_egresp_Nom $crit2_egreso_Nom $crit3_egreso_Nom_td $critArea_Nom_td $crit_vig_gasto_det_td GROUP BY TD.cuentap, TD.fuente, TD.seccion_presupuestal, TD.codigo_vigenciag, TD.medio_pago, TD.area ORDER BY TD.cuentap ASC ";
                $respEgreso = mysqli_query($linkmulti, $sqlrEgreso);
                while($rowEgreso = $respEgreso instanceof \mysqli_result ? mysqli_fetch_row($respEgreso) : null){
                    $egreso = [];
                    array_push($egreso, $rowEgreso[0]);
                    array_push($egreso, $rowEgreso[1]);
                    array_push($egreso, $rowEgreso[2]);
                    array_push($egreso, $rowEgreso[3]);
                    array_push($egreso, $rowEgreso[4]);
                    array_push($egreso, $rowEgreso[5]);
                    array_push($egreso, $unidad);
                    array_push($egreso, $nombre);
                    array_push($egreso, $rowEgreso[6]);
                    array_push($cuentasCcpetUsadasEgreso, $egreso);
                    /* array_push($rowEgreso, $unidad);
                    array_push($rowEgreso, $nombre);
                    array_push($cuentasCcpetUsadasEgreso, $rowEgreso); */
                }

                //egreso nomina funcionamiento
                $sqlrEgreso = "SELECT DISTINCT TD.cuentap, TD.fuente, TD.seccion_presupuestal, TD.vigencia_gasto, TD.medio_pago, SUM(TD.valordevengado) FROM tesoegresosnomina_det AS TD, tesoegresosnomina AS TE WHERE (TE.vigencia = '$vigencia_ini' OR TE.vigencia = '$vigencia_fin') AND TE.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND TD.id_egreso = TE.id_egreso AND (SUBSTRING(TD.cuentap, 1, 3) = '2.1' OR SUBSTRING(TD.cuentap, 1, 3) = '2.2' OR SUBSTRING(TD.cuentap, 1, 3) = '2.4') AND TE.estado = 'S' AND NOT(TD.tipo='SE' OR TD.tipo='PE' OR TD.tipo='DS' OR TD.tipo='RE' OR TD.tipo='FS') AND TD.fuente LIKE '%$critFuenteInv%' $crit1_egresp_Nom $crit2_egreso_Nom $crit3_egreso_Nom $crit_vig_gasto_det_td GROUP BY TD.cuentap, TD.fuente, TD.seccion_presupuestal, TD.vigencia_gasto, TD.medio_pago ORDER BY TD.cuentap ASC ";
                $respEgreso = mysqli_query($linkmulti, $sqlrEgreso);
                while($rowEgreso = $respEgreso instanceof \mysqli_result ? mysqli_fetch_row($respEgreso) : null){
                    array_push($rowEgreso, $unidad);
                    array_push($rowEgreso, $nombre);
                    array_push($cuentasCcpetUsadasEgreso, $rowEgreso);
                }

                //Egreso Inversion
                $sqlrEgresoInv = "SELECT DISTINCT TD.seccion_presupuestal, TD.bpim, TD.fuente, TD.medio_pago, TD.indicador_producto, SUM(".\Modules\Tesoreria\Egreso\PagosSql::rubro('TE', 'TD')."), TD.codigo_vigenciag, TD.area FROM tesoordenpago_det AS TD, tesoegresos AS TE WHERE (TD.vigencia = '$vigencia_ini' OR TD.vigencia = '$vigencia_fin') AND TE.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND TE.estado != 'N' AND TE.estado != 'R' AND TD.id_orden = TE.id_orden AND SUBSTRING(TD.cuentap, 1, 3) = '2.3' AND TD.fuente LIKE '%$critFuenteInv%' $crit1_egresp_Nom $crit2_egreso_Nom $crit3_egreso_Nom_td $critArea_Nom_td $crit_vig_gasto_det_td GROUP BY TD.seccion_presupuestal, TD.bpim, TD.fuente, TD.medio_pago, TD.indicador_producto, TD.codigo_vigenciag, TD.area ";
                $respEgresoInv = mysqli_query($linkmulti, $sqlrEgresoInv);
                while($rowEgresoInv = $respEgresoInv instanceof \mysqli_result ? mysqli_fetch_row($respEgresoInv) : null){
                    array_push($rowEgresoInv, $unidad);
                    array_push($rowEgresoInv, $nombre);
                    array_push($cuentasCcpetUsadasEgresoInv, $rowEgresoInv);
                }

                $sqlrEgresoInvN = "SELECT DISTINCT TD.seccion_presupuestal, TD.bpin, TD.fuente, TD.medio_pago, TD.indicador_producto, SUM(TD.valordevengado), TD.vigencia_gasto FROM tesoegresosnomina_det AS TD, tesoegresosnomina AS TE WHERE (TE.vigencia = '$vigencia_ini' OR TE.vigencia = '$vigencia_fin') AND TE.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND TD.id_egreso = TE.id_egreso AND SUBSTRING(TD.cuentap, 1, 3) = '2.3' AND TE.estado = 'S' AND NOT(TD.tipo='SE' OR TD.tipo='PE' OR TD.tipo='DS' OR TD.tipo='RE' OR TD.tipo='FS') AND TD.fuente LIKE '%$critFuenteInv%' $crit1_egresp_Nom $crit2_egreso_Nom $crit3_egreso_Nom $crit_vig_gasto_det_td GROUP BY TD.seccion_presupuestal, TD.bpin, TD.fuente, TD.medio_pago, TD.indicador_producto,TD.vigencia_gasto";
                $respEgresoInvN = mysqli_query($linkmulti, $sqlrEgresoInvN);
                while($rowEgresoInvN = $respEgresoInvN instanceof \mysqli_result ? mysqli_fetch_row($respEgresoInvN) : null){
                    array_push($rowEgresoInvN, $unidad);
                    array_push($rowEgresoInvN, $nombre);
                    array_push($cuentasCcpetUsadasEgresoInv, $rowEgresoInvN);
                }

                $x++;
            }
            while($x < $tamFuentes);
        }

        $sqlr = "SELECT * FROM cuentasccpet WHERE version = $maxVersion";
        $resp = mysqli_query($linkbd, $sqlr);

        while($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null){
            array_push($cuentasCcpet, $row);
        }

        $sqlrSectores = "SELECT codigo, nombre FROM ccpetsectores WHERE version = (SELECT MAX(version) FROM ccpetsectores)";
        $respSectores = mysqli_query($linkbd, $sqlrSectores);

        while($rowSectores = $respSectores instanceof \mysqli_result ? mysqli_fetch_row($respSectores) : null){
            array_push($nombreSectores, $rowSectores);
        }

        $sqlrProgramas = "SELECT codigo, nombre FROM ccpetprogramas WHERE version = (SELECT MAX(version) FROM ccpetprogramas)";
        $respProgramas = mysqli_query($linkbd, $sqlrProgramas);

        while($rowProgramas = $respProgramas instanceof \mysqli_result ? mysqli_fetch_row($respProgramas) : null){
            array_push($nombreProgramas, $rowProgramas);
        }

        $sqlrSubProgramas = "SELECT codigo_subprograma, nombre_subprograma FROM ccpetprogramas WHERE version = (SELECT MAX(version) FROM ccpetprogramas) GROUP BY codigo_subprograma";
        $respSubProgramas = mysqli_query($linkbd, $sqlrSubProgramas);

        while($rowSubProgramas = $respSubProgramas instanceof \mysqli_result ? mysqli_fetch_row($respSubProgramas) : null){
            array_push($nombreSubProgramas, $rowSubProgramas);
        }

        $sqlrProductos = "SELECT cod_producto, producto FROM ccpetproductos WHERE version = (SELECT MAX(version) FROM ccpetproductos) GROUP BY cod_producto";
        $respProductos = mysqli_query($linkbd, $sqlrProductos);

        while($rowProductos = $respProductos instanceof \mysqli_result ? mysqli_fetch_row($respProductos) : null){
            array_push($nombreProductos, $rowProductos);
        }

        $sqlrProgramatico = "SELECT codigo_indicador, indicador_producto FROM ccpetproductos WHERE version = (SELECT MAX(version) FROM ccpetproductos) GROUP BY codigo_indicador";
        $respProgramatico = mysqli_query($linkbd, $sqlrProgramatico);

        while($rowProgramatico = $respProgramatico instanceof \mysqli_result ? mysqli_fetch_row($respProgramatico) : null){
            array_push($nombreProgramatico, $rowProgramatico);
        }

        $productoTam = [];

        $sqlrProducto = "SELECT cod_producto, codigo_indicador FROM ccpetproductos LIMIT 1";
        $resProducto = mysqli_query($linkbd, $sqlrProducto);
        $rowProducto = $resProducto instanceof \mysqli_result ? mysqli_fetch_row($resProducto) : null;
        array_push($productoTam, strlen($rowProducto[0]));
        array_push($productoTam, strlen($rowProducto[1]));


        $out['cuentasCcpet'] = $cuentasCcpet;
        $out['cuentasCcpetUsadas'] = $cuentasCcpetUsadas;
        $out['cuentasCcpetUsadasAd'] = $cuentasCcpetUsadasAd;
        $out['cuentasCcpetUsadasRed'] = $cuentasCcpetUsadasRed;
        $out['cuentasCcpetUsadasCred'] = $cuentasCcpetUsadasCred;
        $out['cuentasCcpetUsadasContraCred'] = $cuentasCcpetUsadasContraCred;
        $out['cuentasCcpetUsadasProy'] = $cuentasCcpetUsadasProy;
        $out['nombreSectores'] = $nombreSectores;
        $out['nombreProgramas'] = $nombreProgramas;
        $out['nombreSubProgramas'] = $nombreSubProgramas;
        $out['nombreProductos'] = $nombreProductos;
        $out['nombreProgramatico'] = $nombreProgramatico;
        $out['cuentasCcpetUsadasCdp'] = $cuentasCcpetUsadasCdp;
        $out['cuentasCcpetUsadasCdpInv'] = $cuentasCcpetUsadasCdpInv;
        $out['cuentasCcpetUsadasRpInv'] = $cuentasCcpetUsadasRpInv;
        $out['cuentasCcpetUsadasRp'] = $cuentasCcpetUsadasRp;
        $out['cuentasCcpetUsadasCxp'] = $cuentasCcpetUsadasCxp;
        $out['cuentasCcpetUsadasCxpInv'] = $cuentasCcpetUsadasCxpInv;
        $out['cuentasCcpetUsadasEgreso'] = $cuentasCcpetUsadasEgreso;
        $out['cuentasCcpetUsadasEgresoInv'] = $cuentasCcpetUsadasEgresoInv;
        $out['cuentasCcpetUsadasIniInv'] = $cuentasCcpetUsadasIniInv;
        $out['cuentasCcpetUsadasAdInv'] = $cuentasCcpetUsadasAdInv;
        $out['cuentasCcpetUsadasRedInv'] = $cuentasCcpetUsadasRedInv;
        $out['cuentasCcpetUsadasTrasladoCredInv'] = $cuentasCcpetUsadasTrasladoCredInv;
        $out['cuentasCcpetUsadasTrasladoContraCredInv'] = $cuentasCcpetUsadasTrasladoContraCredInv;
        $out['productoTam'] = $productoTam;
        $out['cuentaMaxLargo'] = $cuentaMaxLargo;


    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();
