<?php

	require_once '../../comun.inc';
    require '../../funciones.inc';
    session_start();

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $maxVersion = ultimaVersionGastosCCPET();

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }
    
    if($action == 'buscarSaldos'){

        $medioDePago = $_POST['medioDePago'];
        $vigenciaDelGasto = $_POST['vigenciaDelGasto'];

        $crit1 = '';
        $crit2 = '';
        $crit1Vig = '';
        $crit1VigTeso = '';
        $comas = [",", ";"];

        if($medioDePago != '-1'){
            $crit1 = "AND TB2.medio_pago = '$medioDePago'";
        }

        if($vigenciaDelGasto != '-1'){
            $crit2 = "AND (TB2.codigo_vigenciag = '2' OR TB2.codigo_vigenciag = '5')";
            $crit1VigTeso = "AND (T2.codigo_vigenciag = '2' OR T2.codigo_vigenciag = '5')";
            $crit1Vig = "AND (codigo_vigenciag = '2' OR codigo_vigenciag = '5')";
        }

        $cxp = [];

        $critFecha = '';
        $critNumContrato = '';

        if($_POST['fechaInicial'] != '' && $_POST['fechaFinal'] != ''){
            $critFecha = " AND TB1.fecha BETWEEN '".$_POST['fechaInicial']."' AND '".$_POST['fechaFinal']."'";
            $critFecha = " AND TB3.fecha BETWEEN '".$_POST['fechaInicial']."' AND '".$_POST['fechaFinal']."'";
        }

        $sqrl = "SELECT ";

        $sqlr = "SELECT TB1.id_orden, TB2.cuentap, TB2.indicador_producto, TB2.bpim, TB2.fuente, TB1.fecha, SUM(TB2.valor), TB1.valorretenciones, TB1.id_rp, TB1.conceptorden, TB1.tercero, TB1.vigencia FROM tesoordenpago AS TB1, tesoordenpago_det AS TB2 WHERE TB1.id_orden = TB2.id_orden $critFecha AND TB1.tipo_mov = TB2.tipo_mov AND TB1.estado = 'S' $crit1 $crit2 GROUP BY TB1.id_orden, TB2.cuentap, TB2.indicador_producto, TB2.bpim, TB2.fuente";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = mysqli_fetch_assoc($res)){
            $valorRp = 0;
            $saldoPorEjecu = 0;
            $rubro = '';
            $nombreRubro = '';
            $tercero = '';
            $nombreFuente = "";

            $sqlrRp = "SELECT contrato FROM ccpetrp WHERE consvigencia = '$row[id_rp]' AND vigencia = '$row[vigencia]' AND tipo_mov = '201' ";
            $resRp = mysqli_query($linkbd, $sqlrRp);
            $rowRp = mysqli_fetch_row($resRp);

            /* $sqlrRev = "SELECT SUM(valor) FROM ccpetrp_detalle WHERE cuenta = '$row[cuenta]' AND indicador_producto = '$row[indicador_producto]' AND bpim = '$row[bpim]' AND fuente = '$row[fuente]' AND consvigencia = '$row[consvigencia]' AND vigencia = '$row[vigencia]' AND SUBSTRING(tipo_mov, 1, 1) LIKE '4%' $crit1Vig ";
            $resRev = mysqli_query($linkbd, $sqlrRev);
            $rowRev = mysqli_fetch_assoc($resRev); */

            /* $sqlrCxp = "SELECT SUM(T2.valor) FROM tesoordenpago AS T1, tesoordenpago_det AS T2 WHERE (T1.estado = 'S' OR T1.estado = 'P') AND T1.id_orden = T2.id_orden AND T1.id_rp = '".$row['consvigencia']."' AND T1.vigencia = '".$row['vigencia']."' AND T2.cuentap = '".$row['cuenta']."' AND T2.indicador_producto = '".$row['indicador_producto']."' AND T2.bpim = '".$row['bpim']."' AND T2.fuente = '".$row['fuente']."' $crit1VigTeso";
            $resCxp = mysqli_query($linkbd, $sqlrCxp);
            $rowCxp = mysqli_fetch_row($resCxp); */

            /* $sqlr_cxp_nom = "SELECT SUM(TB2.valor) FROM hum_nom_cdp_rp AS TB1, humnom_presupuestal AS TB2 WHERE TB1.rp = '".$row['consvigencia']."' AND TB1.vigencia = '".$row['vigencia']."' AND TB1.nomina = TB2.id_nom AND TB2.estado = 'P' AND TB2.cuenta = '".$row['cuenta']."' AND TB2.fuente = '".$row['fuente']."' AND TB2.indicador = '".$row['indicador_producto']."' AND TB2.bpin = '".$row['bpim']."'"; */

            /* $res_cxp_nom = mysqli_query($linkbd, $sqlr_cxp_nom);
            $row_cxp_nom = mysqli_fetch_row($res_cxp_nom); */

            $valorCxp = $row['SUM(TB2.valor)'];

            $valorNeto = $row['SUM(TB2.valor)'] - $row['valorretenciones'];


            if($valorCxp == 0){
                continue;
            }
            
            if(substr($row['cuenta'],0,3) != '2.3'){
                $rubro = $row['cuentap'].' - '.$row['fuente'];
                $nombreRubro = buscacuentaccpetgastos($row['cuentap'], $maxVersion);
            }else{
                $rubro = $row['indicador_producto'].' - '.$row['bpim'].' - '.$row['fuente'];
                $nombreRubro = buescarNombreProyecto($row['bpim'], $row['vigencia']);
            }

            
            $nombreFuente = buscafuenteccpet($row['fuente']);
            

            $det = array();
            
            array_push($det, $rubro);
            array_push($det, $row['id_orden']);
            array_push($det, $row['tercero'] . ' - ' . str_replace($comas, "", buscatercero($row['tercero'])));
            array_push($det, $rowRp[0]);
            array_push($det, $row['fecha']);
            array_push($det, round($valorCxp, 2));
            array_push($det, $row['fuente'] . ' - ' . str_replace($comas, "", $nombreFuente));
            array_push($det, round($valorNeto, 2));
            array_push($det, round($row['valorretenciones'], 2));

            array_push($cxp, $det);
        }

        /* $sqlr_cxp_nom = "SELECT SUM(TB2.valor) FROM hum_nom_cdp_rp AS TB1, humnom_presupuestal AS TB2 WHERE TB1.rp = '".$row['consvigencia']."' AND TB1.vigencia = '".$row['vigencia']."' AND TB1.nomina = TB2.id_nom AND TB2.estado = 'P' AND TB2.cuenta = '".$row['cuenta']."' AND TB2.fuente = '".$row['fuente']."' AND TB2.indicador = '".$row['indicador_producto']."' AND TB2.bpin = '".$row['bpim']."'"; */

        $sqlr = "SELECT TB1.nomina, TB2.cuenta, TB2.indicador, TB2.bpin, TB2.fuente, TB1.fecha, SUM(TB2.valor), TB1.rp, TB1.vigencia FROM hum_nom_cdp_rp AS TB1, humnom_presupuestal AS TB2, humnomina AS TB3 WHERE TB1.nomina = TB2.id_nom  $critFechaNom AND TB2.estado = 'S' $crit1 $crit2 GROUP BY TB1.nomina, TB2.cuenta, TB2.indicador, TB2.bpin, TB2.fuente";

        $res = mysqli_query($linkbd, $sqlr);
        while($row = mysqli_fetch_assoc($res)){
            $valorRp = 0;
            $saldoPorEjecu = 0;
            $rubro = '';
            $nombreRubro = '';
            $tercero = '';
            $nombreFuente = "";

            $sqlrRp = "SELECT contrato, tercero FROM ccpetrp WHERE consvigencia = '$row[rp]' AND vigencia = '$row[vigencia]' AND tipo_mov = '201' ";
            $resRp = mysqli_query($linkbd, $sqlrRp);
            $rowRp = mysqli_fetch_row($resRp);

            /* $sqlrRev = "SELECT SUM(valor) FROM ccpetrp_detalle WHERE cuenta = '$row[cuenta]' AND indicador_producto = '$row[indicador_producto]' AND bpim = '$row[bpim]' AND fuente = '$row[fuente]' AND consvigencia = '$row[consvigencia]' AND vigencia = '$row[vigencia]' AND SUBSTRING(tipo_mov, 1, 1) LIKE '4%' $crit1Vig ";
            $resRev = mysqli_query($linkbd, $sqlrRev);
            $rowRev = mysqli_fetch_assoc($resRev); */

            /* $sqlrCxp = "SELECT SUM(T2.valor) FROM tesoordenpago AS T1, tesoordenpago_det AS T2 WHERE (T1.estado = 'S' OR T1.estado = 'P') AND T1.id_orden = T2.id_orden AND T1.id_rp = '".$row['consvigencia']."' AND T1.vigencia = '".$row['vigencia']."' AND T2.cuentap = '".$row['cuenta']."' AND T2.indicador_producto = '".$row['indicador_producto']."' AND T2.bpim = '".$row['bpim']."' AND T2.fuente = '".$row['fuente']."' $crit1VigTeso";
            $resCxp = mysqli_query($linkbd, $sqlrCxp);
            $rowCxp = mysqli_fetch_row($resCxp); */

            /* $sqlr_cxp_nom = "SELECT SUM(TB2.valor) FROM hum_nom_cdp_rp AS TB1, humnom_presupuestal AS TB2 WHERE TB1.rp = '".$row['consvigencia']."' AND TB1.vigencia = '".$row['vigencia']."' AND TB1.nomina = TB2.id_nom AND TB2.estado = 'P' AND TB2.cuenta = '".$row['cuenta']."' AND TB2.fuente = '".$row['fuente']."' AND TB2.indicador = '".$row['indicador_producto']."' AND TB2.bpin = '".$row['bpim']."'"; */

            /* $res_cxp_nom = mysqli_query($linkbd, $sqlr_cxp_nom);
            $row_cxp_nom = mysqli_fetch_row($res_cxp_nom); */

            $valorCxp = $row['SUM(TB2.valor)'];

            $valorNeto = $row['SUM(TB2.valor)'];


            if($valorCxp == 0){
                continue;
            }
            
            if(substr($row['cuenta'],0,3) != '2.3'){
                $rubro = $row['cuenta'].' - '.$row['fuente'];
                $nombreRubro = buscacuentaccpetgastos($row['cuenta'], $maxVersion);
            }else{
                $rubro = $row['indicador'].' - '.$row['bpin'].' - '.$row['fuente'];
                $nombreRubro = buescarNombreProyecto($row['bpin'], $row['vigencia']);
            }

            
            $nombreFuente = buscafuenteccpet($row['fuente']);
            

            $det = array();
            
            array_push($det, $rubro);
            array_push($det, $row['nomina']);
            array_push($det, $rowRp[1] . ' - ' . str_replace($comas, "", buscatercero($rowRp[1])));
            array_push($det, $rowRp[0]);
            array_push($det, $row['fecha']);
            array_push($det, round($valorCxp, 2));
            array_push($det, $row['fuente'] . ' - ' . str_replace($comas, "", $nombreFuente));
            array_push($det, round($valorNeto, 2));
            array_push($det, round(0, 2));

            array_push($cxp, $det);
        }


        $out['cxp'] = $cxp;
    }

    if($action == 'vigenciasDelGasto'){
        $sql = "SELECT * FROM ccpet_vigenciadelgasto WHERE version = (SELECT MAX(version) FROM ccpet_vigenciadelgasto)";
        $res = mysqli_query($linkbd, $sql);
        $vigenciasDelGasto = array();

        while ($row = mysqli_fetch_row($res)) {
            array_push($vigenciasDelGasto, $row);
        }
        $out['vigenciasDelGasto'] = $vigenciasDelGasto;
    }

   
    header("Content-type: application/json");
    echo json_encode($out);
    die();