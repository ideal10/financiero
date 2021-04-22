<?php
    require_once "../comun.inc";
    require_once "../funciones.inc";

    $linkbd = conectar_v7();	

    $cuenta = $_POST['cuenta'];
    $unidadEjecutora = $_POST['unidadEjecutora'];
    $medioPago = $_POST['medioPago'];
    $vigencia = $_POST['vigencia'];
    $codInv = $_POST['codInv'];
    $fechaIni = $_POST['fechaIni'];
    $fechaFin = $_POST['fechaFin'];

    $crit = '';
    if($_POST['unidadEjecutora'] != ''){
        $crit = "AND unidad = '$_POST[unidadEjecutora]'";
    }
    
    $crit1 = '';
    if($_POST['medioPago'] != ''){
        $crit1 = "AND medioPago = '$medioPago'";
    }

    $critinv1 = '';
    if($_POST['medioPago'] != ''){
        $critinv1 = "AND medio_pago = '$medioPago'";
    }

    $tabla='<table class="titulos" width="70%">';

    $sqlr = "SELECT fuente, medioPago, unidad, valor FROM ccpetinicialvalorgastos WHERE cuenta = '$cuenta' AND vigencia='$vigencia' $crit $crit1";
    $result = mysqli_query($linkbd, $sqlr);
    if(mysqli_num_rows($result) > 0){
        $tabla.='<tr>
                    <td>Fuente</td>
                    <td>MedioPago</td>
                    <td>Unidad</td>
                    <td>Inicial</td>
                    <td>Adicion</td>
                    <td>Reduccion</td>
                    <td>Credito</td>
                    <td>Contracredito</td>
                    <td>Definitivo</td>
                    <td>Disponibilidad</td>
                    <td>Compromiso</td>
                    <td>Obligacion</td>
                    <td>Pago</td>
                    <td>Saldo</td>
                </tr>';
               
        while($row = mysqli_fetch_array($result)){
            $sqlr_fuente = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = '$row[0]'";
            $result_fuente = mysqli_query($linkbd, $sqlr_fuente);
            $row_fuente = mysqli_fetch_array($result_fuente);

            $sqlr_unidad = "SELECT nombre FROM pptouniejecu WHERE id_cc = '$row[2]'";
            $result_unidad = mysqli_query($linkbd, $sqlr_unidad);
            $row_unidad = mysqli_fetch_array($result_unidad);

            if($row[1] == 'CSF'){
                $medioPago = 'Con situacion de fondos';
            }else{
                $medioPago = 'Sin situacion de fondos';
            }

            $sqlr_cdp = "SELECT sum(D.valor) FROM ccpetcdp AS C, ccpetcdp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='$cuenta' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND D.productoservicio = '' AND D.medio_pago='".$row[1]."'";

            //$sqlr_cdp = "SELECT sum(valor) FROM ccpetcdp_detalle WHERE cuenta='$cuenta' AND fuente = '".$row[0]."' AND productoservicio = '' AND medio_pago='".$row[1]."'";
            $res_cdp = mysqli_query($linkbd, $sqlr_cdp);
            $row_cdp = mysqli_fetch_array($res_cdp);

            $sqlr_rp = "SELECT sum(D.valor) FROM ccpetrp AS C, ccpetrp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='$cuenta' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND D.productoservicio = '' AND D.medio_pago='".$row[1]."'";

            //$sqlr_rp = "SELECT sum(valor) FROM ccpetrp_detalle WHERE cuenta='$cuenta' AND fuente = '".$row[0]."' AND productoservicio = '' AND medio_pago='".$row[1]."'";
            $res_rp = mysqli_query($linkbd, $sqlr_rp);
            $row_rp = mysqli_fetch_array($res_rp);

            $sqlr_cxp = "SELECT sum(D.valor) FROM tesoordenpago AS C, tesoordenpago_det AS D WHERE C.id_orden =  D.id_orden AND D.cuentap = '$cuenta' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(C.estado='N' OR C.estado='R') AND  C.tipo_mov = '201' AND D.productoservicio = '' AND D.fuente = '".$row[0]."' AND D.medio_pago='".$row[1]."'";

            //$sqlr_cxp = "SELECT sum(valor) FROM tesoordenpago_det WHERE cuentap='$cuenta' AND productoservicio = '' AND fuente = '".$row[0]."' AND medio_pago='".$row[1]."'";
            $res_cxp = mysqli_query($linkbd, $sqlr_cxp);
            $row_cxp = mysqli_fetch_array($res_cxp);

            $sqlr_cxp_nom = "SELECT sum(D.valor) FROM humnomina AS C, humnom_presupuestal AS D WHERE C.id_nom = D.id_nom AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.cuenta = '$cuenta' AND D.fuente = '".$row[0]."' AND C.estado!='N'";//echo $sqlr_cxp_nom."<br>";
            $res_cxp_nom = mysqli_query($linkbd, $sqlr_cxp_nom);
            $row_cxp_nom = mysqli_fetch_row($res_cxp_nom);

            $valorCxp = $row_cxp[0] + $row_cxp_nom[0];

            $sqlr_egreso = "SELECT sum(TD.valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '$cuenta' AND T.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(TE.estado='N' OR TE.estado='R') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = '' AND TD.fuente = '".$row[0]."' AND TD.medio_pago='".$row[1]."'";

           // $sqlr_egreso = "SELECT sum(valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '$cuenta' AND TE.vigencia='$vigencia' AND TD.vigencia='$vigencia' AND  NOT(TE.estado='N') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = '' AND TD.fuente = '".$row[0]."' AND TD.medio_pago='".$row[1]."'";
            $res_egreso = mysqli_query($linkbd, $sqlr_egreso);
            $row_egreso = mysqli_fetch_row($res_egreso);

            $sqlr_egreso_nom = "SELECT sum(D.valordevengado) FROM tesoegresosnomina AS C, tesoegresosnomina_det AS D WHERE C.id_egreso = D.id_egreso AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND NOT(D.tipo='SE' OR D.tipo='PE' OR D.tipo='DS' OR D.tipo='RE') AND D.cuentap = '$cuenta'";
            $res_egreso_nom = mysqli_query($linkbd, $sqlr_egreso_nom);
            $row_egreso_nom = mysqli_fetch_row($res_egreso_nom);

            $valorEgreso = $row_egreso[0] + $row_egreso_nom[0];

            $saldo = 0;
            $saldo = $row[3] - $row_cdp[0];
            $tabla.='<tr>
                        <td class="cssdeta">'.$row[0].' - '.$row_fuente[0].'</td>
                        <td class="cssdeta" >'.$medioPago.'</td>
                        <td class="cssdeta" >'.$row[2].' - '.$row_unidad[0].'</td>
                        <td class="cssdeta" >'.number_format($row[3], 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($row[3], 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($row_cdp[0], 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($row_rp[0], 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($valorCxp, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($valorEgreso, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($saldo, 2, ',', '.').'</td>
                    </tr>
                    ';
        }
    }

    $sqlr = "SELECT fuente, medioPago, subclase, unidad, valor FROM ccpetinicialigastosbienestransportables WHERE cuenta = '$cuenta' AND vigencia='$vigencia' $crit $crit1";
    $result = mysqli_query($linkbd, $sqlr);
    if(mysqli_num_rows($result) > 0){
        $tabla.='<tr>
                    <td>Fuente</td>
                    <td>MedioPago</td>
                    <td>subClase</td>
                    <td>Unidad</td>
                    <td>Inicial</td>
                    <td>Adicion</td>
                    <td>Reduccion</td>
                    <td>Credito</td>
                    <td>Contracredito</td>
                    <td>Definitivo</td>
                    <td>Disponibilidad</td>
                    <td>Compromiso</td>
                    <td>Obligacion</td>
                    <td>Pago</td>
                    <td>Saldo</td>
                </tr>';

        while($row = mysqli_fetch_array($result)){
            $sqlr_fuente = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = '$row[0]'";
            $result_fuente = mysqli_query($linkbd, $sqlr_fuente);
            $row_fuente = mysqli_fetch_array($result_fuente);

            $sqlr_bienes = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[2]'";
            $result_bienes = mysqli_query($linkbd, $sqlr_bienes);
            $row_bienes = mysqli_fetch_array($result_bienes);

            $sqlr_unidad = "SELECT nombre FROM pptouniejecu WHERE id_cc = '$row[3]'";
            $result_unidad = mysqli_query($linkbd, $sqlr_unidad);
            $row_unidad = mysqli_fetch_array($result_unidad);

            if($row[1] == 'CSF'){
                $medioPago = 'Con situacion de fondos';
            }else{
                $medioPago = 'Sin situacion de fondos';
            }

            $sqlr_cdp = "SELECT sum(D.valor) FROM ccpetcdp AS C, ccpetcdp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='$cuenta' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND D.productoservicio = ".$row[2]." AND D.medio_pago='".$row[1]."'";

            //$sqlr_cdp = "SELECT sum(valor) FROM ccpetcdp_detalle WHERE cuenta='$cuenta' AND productoservicio = ".$row[2]." AND fuente = '".$row[0]."' AND medio_pago='".$row[1]."'";
            $res_cdp = mysqli_query($linkbd, $sqlr_cdp);
            $row_cdp = mysqli_fetch_array($res_cdp);

            $sqlr_rp = "SELECT sum(D.valor) FROM ccpetrp AS C, ccpetrp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='$cuenta' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND D.productoservicio = ".$row[2]." AND D.medio_pago='".$row[1]."'";

            //$sqlr_rp = "SELECT sum(valor) FROM ccpetrp_detalle WHERE cuenta='$cuenta' AND productoservicio = ".$row[2]." AND fuente = '".$row[0]."' AND medio_pago='".$row[1]."'";
            $res_rp = mysqli_query($linkbd, $sqlr_rp);
            $row_rp = mysqli_fetch_array($res_rp);

            $sqlr_cxp = "SELECT sum(D.valor) FROM tesoordenpago AS C, tesoordenpago_det AS D WHERE C.id_orden =  D.id_orden AND D.cuentap = '$cuenta' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(C.estado='N' OR C.estado='R') AND  C.tipo_mov = '201' AND D.productoservicio = ".$row[2]." AND D.fuente = '".$row[0]."' AND D.medio_pago='".$row[1]."'";

            //$sqlr_cxp = "SELECT sum(valor) FROM tesoordenpago_det WHERE cuentap='$cuenta' AND productoservicio = ".$row[2]." AND fuente = '".$row[0]."' AND medio_pago='".$row[1]."'";
            $res_cxp = mysqli_query($linkbd, $sqlr_cxp);
            $row_cxp = mysqli_fetch_array($res_cxp);

            $sqlr_cxp_nom = "SELECT sum(D.valor) FROM humnomina AS C, humnom_presupuestal AS D WHERE C.id_nom = D.id_nom AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.cuenta = '$cuenta' AND D.fuente = '".$row[0]."' AND C.estado!='N'";//echo $sqlr_cxp_nom."<br>";
            $res_cxp_nom = mysqli_query($linkbd, $sqlr_cxp_nom);
            $row_cxp_nom = mysqli_fetch_row($res_cxp_nom);

            $valorCxp = $row_cxp[0] + $row_cxp_nom[0];

            $sqlr_egreso = "SELECT sum(TD.valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '$cuenta' AND T.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(TE.estado='N' OR TE.estado='R') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = ".$row[2]." AND TD.fuente = '".$row[0]."' AND TD.medio_pago='".$row[1]."'";

            //$sqlr_egreso = "SELECT sum(valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '$cuenta' AND TE.vigencia='$vigencia' AND TD.vigencia='$vigencia' AND  NOT(TE.estado='N') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = ".$row[2]." AND TD.fuente = '".$row[0]."' AND TD.medio_pago='".$row[1]."'";
            $res_egreso = mysqli_query($linkbd, $sqlr_egreso);
            $row_egreso = mysqli_fetch_row($res_egreso);

            $sqlr_egreso_nom = "SELECT sum(D.valordevengado) FROM tesoegresosnomina AS C, tesoegresosnomina_det AS D WHERE C.id_egreso = D.id_egreso AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND NOT(D.tipo='SE' OR D.tipo='PE' OR D.tipo='DS' OR D.tipo='RE') AND D.cuentap = '$cuenta'";
            $res_egreso_nom = mysqli_query($linkbd, $sqlr_egreso_nom);
            $row_egreso_nom = mysqli_fetch_row($res_egreso_nom);

            $valorEgreso = $row_egreso[0] + $row_egreso_nom[0];

            $saldo = $row[4] - $row_cdp[0];

            $tabla.='<tr>
                        <td class="cssdeta">'.$row[0].' - '.$row_fuente[0].'</td>
                        <td class="cssdeta" >'.$medioPago.'</td>
                        <td class="cssdeta" >'.$row[2].' - '.$row_bienes[0].'</td>
                        <td class="cssdeta" >'.$row[3].' - '.$row_unidad[0].'</td>
                        <td class="cssdeta" >'.number_format($row[4], 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($row[4], 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($row_cdp[0], 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($row_rp[0], 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($valorCxp, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($valorEgreso, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($saldo, 2, ',', '.').'</td>
                    </tr>
                    ';
        }
    }

    $sqlr = "SELECT fuente, medioPago, subclase, unidad, valor FROM ccpetinicialservicios WHERE cuenta = '$cuenta' AND vigencia='$vigencia' $crit $crit1";
    $result = mysqli_query($linkbd, $sqlr);
    if(mysqli_num_rows($result) > 0){
        $tabla.='<tr>
                    <td>Fuente</td>
                    <td>MedioPago</td>
                    <td>subClase</td>
                    <td>Unidad</td>
                    <td>Inicial</td>
                    <td>Adicion</td>
                    <td>Reduccion</td>
                    <td>Credito</td>
                    <td>Contracredito</td>
                    <td>Definitivo</td>
                    <td>Disponibilidad</td>
                    <td>Compromiso</td>
                    <td>Obligacion</td>
                    <td>Pago</td>
                    <td>Saldo</td>
                </tr>';

        while($row = mysqli_fetch_array($result)){
            $sqlr_fuente = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = '$row[0]'";
            $result_fuente = mysqli_query($linkbd, $sqlr_fuente);
            $row_fuente = mysqli_fetch_array($result_fuente);

            $sqlr_bienes = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[2]'";
            $result_bienes = mysqli_query($linkbd, $sqlr_bienes);
            $row_bienes = mysqli_fetch_array($result_bienes);

            $sqlr_unidad = "SELECT nombre FROM pptouniejecu WHERE id_cc = '$row[3]'";
            $result_unidad = mysqli_query($linkbd, $sqlr_unidad);
            $row_unidad = mysqli_fetch_array($result_unidad);

            if($row[1] == 'CSF'){
                $medioPago = 'Con situacion de fondos';
            }else{
                $medioPago = 'Sin situacion de fondos';
            }

            $sqlr_cdp = "SELECT sum(D.valor) FROM ccpetcdp AS C, ccpetcdp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='$cuenta' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND D.productoservicio = ".$row[2]." AND D.medio_pago='".$row[1]."'";

            //$sqlr_cdp = "SELECT sum(valor) FROM ccpetcdp_detalle WHERE cuenta='$cuenta' AND productoservicio = ".$row[2]." AND fuente = '".$row[0]."' AND medio_pago='".$row[1]."'";
            $res_cdp = mysqli_query($linkbd, $sqlr_cdp);
            $row_cdp = mysqli_fetch_array($res_cdp);

            $sqlr_rp = "SELECT sum(D.valor) FROM ccpetrp AS C, ccpetrp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='$cuenta' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND D.productoservicio = ".$row[2]." AND D.medio_pago='".$row[1]."'";

            //$sqlr_rp = "SELECT sum(valor) FROM ccpetrp_detalle WHERE cuenta='$cuenta' AND productoservicio = ".$row[2]." AND fuente = '".$row[0]."' AND medio_pago='".$row[1]."'";
            $res_rp = mysqli_query($linkbd, $sqlr_rp);
            $row_rp = mysqli_fetch_array($res_rp);

            $sqlr_cxp = "SELECT sum(D.valor) FROM tesoordenpago AS C, tesoordenpago_det AS D WHERE C.id_orden =  D.id_orden AND D.cuentap = '$cuenta' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(C.estado='N' OR C.estado='R') AND  C.tipo_mov = '201' AND D.productoservicio = ".$row[2]." AND D.fuente = '".$row[0]."' AND D.medio_pago='".$row[1]."'";

            //$sqlr_cxp = "SELECT sum(valor) FROM tesoordenpago_det WHERE cuentap='$cuenta' AND productoservicio = ".$row[2]." AND fuente = '".$row[0]."' AND medio_pago='".$row[1]."'";
            $res_cxp = mysqli_query($linkbd, $sqlr_cxp);
            $row_cxp = mysqli_fetch_array($res_cxp);

            $sqlr_cxp_nom = "SELECT sum(D.valor) FROM humnomina AS C, humnom_presupuestal AS D WHERE C.id_nom = D.id_nom AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.cuenta = '$cuenta' AND D.fuente = '".$row[0]."' AND C.estado!='N'";//echo $sqlr_cxp_nom."<br>";
            $res_cxp_nom = mysqli_query($linkbd, $sqlr_cxp_nom);
            $row_cxp_nom = mysqli_fetch_row($res_cxp_nom);

            $valorCxp = $row_cxp[0] + $row_cxp_nom[0];

            $sqlr_egreso = "SELECT sum(TD.valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '$cuenta' AND T.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(TE.estado='N' OR TE.estado='R') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = ".$row[2]." AND TD.fuente = '".$row[0]."' AND TD.medio_pago='".$row[1]."'";

            //$sqlr_egreso = "SELECT sum(valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '$cuenta' AND TE.vigencia='$vigencia' AND TD.vigencia='$vigencia' AND  NOT(TE.estado='N') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = ".$row[2]." AND TD.fuente = '".$row[0]."' AND TD.medio_pago='".$row[1]."'";
            $res_egreso = mysqli_query($linkbd, $sqlr_egreso);
            $row_egreso = mysqli_fetch_row($res_egreso);

            $sqlr_egreso_nom = "SELECT sum(D.valordevengado) FROM tesoegresosnomina AS C, tesoegresosnomina_det AS D WHERE C.id_egreso = D.id_egreso AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND NOT(D.tipo='SE' OR D.tipo='PE' OR D.tipo='DS' OR D.tipo='RE') AND D.cuentap = '$cuenta'";
            $res_egreso_nom = mysqli_query($linkbd, $sqlr_egreso_nom);
            $row_egreso_nom = mysqli_fetch_row($res_egreso_nom);

            $valorEgreso = $row_egreso[0] + $row_egreso_nom[0];

            $saldo = $row[4] - $row_cdp[0];
            $tabla.='<tr>
                        <td class="cssdeta">'.$row[0].' - '.$row_fuente[0].'</td>
                        <td class="cssdeta" >'.$medioPago.'</td>
                        <td class="cssdeta" >'.$row[2].' - '.$row_bienes[0].'</td>
                        <td class="cssdeta" >'.$row[3].' - '.$row_unidad[0].'</td>
                        <td class="cssdeta" >'.number_format($row[4], 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($row[4], 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($row_cdp[0], 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($row_rp[0], 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($valorCxp, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($valorEgreso, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($saldo, 2, ',', '.').'</td>
                    </tr>
                    ';
        }
    }

    $sqlr = "SELECT id_fuente, medio_pago, subproducto, codigocuin, valorcsf, valorssf, subclase, codproyecto, indicador_producto, metas FROM ccpproyectospresupuesto_presupuesto WHERE rubro = '$cuenta' $critinv1";
    $result = mysqli_query($linkbd, $sqlr);
    if(mysqli_num_rows($result) > 0){
        $tabla.='<tr>
                    <td>Sector</td>
                    <td>Fuente</td>
                    <td>MedioPago</td>
                    <td>Programatico</td>
                    <td>Producto/Servicio</td>
                    <td>Meta PDM</td>
                    <td>Unidad</td>
                    <td>CodigoCuin</td>
                    <td>Inicial</td>
                    <td>Adicion</td>
                    <td>Reduccion</td>
                    <td>Credito</td>
                    <td>Contracredito</td>
                    <td>Definitivo</td>
                    <td>Disponibilidad</td>
                    <td>Compromiso</td>
                    <td>Obligacion</td>
                    <td>Pago</td>
                    <td>Saldo</td>
                </tr>';

        while($row = mysqli_fetch_array($result)){
            $sqlr_fuente = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = '$row[0]'";
            $result_fuente = mysqli_query($linkbd, $sqlr_fuente);
            $row_fuente = mysqli_fetch_array($result_fuente);

            $sqlr_bienes = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[2]'";
            $result_bienes = mysqli_query($linkbd, $sqlr_bienes);
            $row_bienes = mysqli_fetch_array($result_bienes);
            $codigoProducto = $row[2];
            if($row_bienes[0] == ''){
                $sqlr_bienes = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[6]'";
                $result_bienes = mysqli_query($linkbd, $sqlr_bienes);
                $row_bienes = mysqli_fetch_array($result_bienes);
                $codigoProducto = $row[6];
            }

            $sqlr_unidad = "SELECT nombre FROM pptouniejecu WHERE id_cc = '".$_POST['unidadEjecutora']."'";
            $result_unidad = mysqli_query($linkbd, $sqlr_unidad);
            $row_unidad = mysqli_fetch_array($result_unidad);

            $sqlr_cuin = "SELECT nombre FROM ccpet_cuin WHERE codigo_cuin = '$row[3]'";
            $result_cuin = mysqli_query($linkbd, $sqlr_cuin);
            $row_cuin = mysqli_fetch_array($result_cuin);

            if($row[1] == 'CSF'){
                $medioPago = 'Con situacion de fondos';
                $valor = $row[4];
            }else{
                $medioPago = 'Sin situacion de fondos';
                $valor = $row[5];
            }


            $sqlr_cdp = "SELECT sum(D.valor) FROM ccpetcdp AS C, ccpetcdp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='$cuenta' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND indicador_producto = '".$row[8]."' AND D.productoservicio = ".$codigoProducto." AND D.medio_pago='".$row[1]."'";


            //$sqlr_cdp = "SELECT sum(valor) FROM ccpetcdp_detalle WHERE cuenta='$cuenta' AND productoservicio = ".$codigoProducto." AND fuente = '".$row[0]."' AND indicador_producto = '".$row[8]."' AND medio_pago='".$row[1]."'";
            $res_cdp = mysqli_query($linkbd, $sqlr_cdp);
            $row_cdp = mysqli_fetch_array($res_cdp);

            $sqlr_rp = "SELECT sum(D.valor) FROM ccpetrp AS C, ccpetrp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta='$cuenta' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' AND D.fuente = '".$row[0]."' AND indicador_producto = '".$row[8]."' AND D.productoservicio = ".$codigoProducto." AND D.medio_pago='".$row[1]."'";

            //$sqlr_rp = "SELECT sum(valor) FROM ccpetrp_detalle WHERE cuenta='$cuenta' AND productoservicio = ".$codigoProducto." AND fuente = '".$row[0]."' AND indicador_producto = '".$row[8]."' AND medio_pago='".$row[1]."'";
            $res_rp = mysqli_query($linkbd, $sqlr_rp);
            $row_rp = mysqli_fetch_array($res_rp);

            $sqlr_cxp = "SELECT sum(D.valor) FROM tesoordenpago AS C, tesoordenpago_det AS D WHERE C.id_orden =  D.id_orden AND D.cuentap = '$cuenta' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(C.estado='N' OR C.estado='R') AND  C.tipo_mov = '201' AND D.productoservicio = ".$codigoProducto." AND indicador_producto = '".$row[8]."' AND D.fuente = '".$row[0]."' AND D.medio_pago='".$row[1]."'";

            //$sqlr_cxp = "SELECT sum(valor) FROM tesoordenpago_det WHERE cuentap='$cuenta' AND productoservicio = ".$codigoProducto." AND fuente = '".$row[0]."' AND indicador_producto = '".$row[8]."' AND medio_pago='".$row[1]."'";
            $res_cxp = mysqli_query($linkbd, $sqlr_cxp);
            $row_cxp = mysqli_fetch_array($res_cxp);

            $sqlr_cxp_nom = "SELECT sum(D.valor) FROM humnomina AS C, humnom_presupuestal AS D WHERE C.id_nom = D.id_nom AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.cuenta = '$cuenta' AND D.fuente = '".$row[0]."' AND C.estado!='N'";//echo $sqlr_cxp_nom."<br>";
            $res_cxp_nom = mysqli_query($linkbd, $sqlr_cxp_nom);
            $row_cxp_nom = mysqli_fetch_row($res_cxp_nom);

            $valorCxp = $row_cxp[0] + $row_cxp_nom[0];

            $sqlr_egreso = "SELECT sum(TD.valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '$cuenta' AND T.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(TE.estado='N' OR TE.estado='R') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = ".$codigoProducto." AND TD.fuente = '".$row[0]."' AND TD.indicador_producto = '".$row[8]."' AND TD.medio_pago='".$row[1]."'";

            //$sqlr_egreso = "SELECT sum(valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap = '$cuenta' AND TE.vigencia='$vigencia' AND TD.vigencia='$vigencia' AND  NOT(TE.estado='N') AND TD.valor >0 AND TE.tipo_mov='201' AND TD.productoservicio = ".$codigoProducto." AND TD.fuente = '".$row[0]."' AND TD.indicador_producto = '".$row[8]."' AND TD.medio_pago='".$row[1]."'";
            $res_egreso = mysqli_query($linkbd, $sqlr_egreso);
            $row_egreso = mysqli_fetch_row($res_egreso);

            $sqlr_egreso_nom = "SELECT sum(D.valordevengado) FROM tesoegresosnomina AS C, tesoegresosnomina_det AS D WHERE C.id_egreso = D.id_egreso AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND NOT(D.tipo='SE' OR D.tipo='PE' OR D.tipo='DS' OR D.tipo='RE') AND D.cuentap = '$cuenta'";
            $res_egreso_nom = mysqli_query($linkbd, $sqlr_egreso_nom);
            $row_egreso_nom = mysqli_fetch_row($res_egreso_nom);

            $valorEgreso = $row_egreso[0] + $row_egreso_nom[0];

            $sector = substr($row[8], 0, 2);
            $sqlr_sector = "SELECT nombre FROM ccpetsectores WHERE codigo=".$sector;
            $res_sector = mysqli_query($linkbd, $sqlr_sector);
            $row_sector = mysqli_fetch_array($res_sector);

            $sqlr_producto = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador='".$row[8]."'";
            $res_producto = mysqli_query($linkbd, $sqlr_producto);
            $row_producto = mysqli_fetch_array($res_producto);

            $sqlr_metapdm = "SELECT meta_pdm FROM ccpet_metapdm WHERE id_meta='".$row[9]."'";
            $res_metapdm = mysqli_query($linkbd, $sqlr_metapdm);
            $row_metapdm = mysqli_fetch_array($res_metapdm);
            
            $saldo = $valor - $row_cdp[0];
            
            $tabla.='<tr>
                        <td class="cssdeta">'.$sector.' - '.$row_sector[0].'</td>
                        <td class="cssdeta">'.$row[0].' - '.$row_fuente[0].'</td>
                        <td class="cssdeta" >'.$medioPago.'</td>
                        <td class="cssdeta" >'.$row[8].' - '.$row_producto[0].'</td>
                        <td class="cssdeta" >'.$codigoProducto.' - '.$row_bienes[0].'</td>
                        <td class="cssdeta" >'.$row[9].' - '.$row_metapdm[0].'</td>
                        <td class="cssdeta" >'.$_POST['unidadEjecutora'].' - '.$row_unidad[0].'</td>
                        <td class="cssdeta" >'.$row[3].' - '.$row_cuin[0].'</td>
                        <td class="cssdeta" >'.number_format($valor, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format(0, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($valor, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($row_cdp[0], 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($row_rp[0], 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($valorCxp, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($valorEgreso, 2, ',', '.').'</td>
                        <td class="cssdeta" >'.number_format($saldo, 2, ',', '.').'</td>
                    </tr>
                    ';
        }
    }
    
	 
    $tabla.='</table>';

    $data_row = array('detalle'=>$tabla);
    header('Content-Type: application/json');
    echo json_encode($data_row);