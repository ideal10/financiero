<?php

	require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $maxVersion = ultimaVersionGastosCCPET();

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if($action == 'buscarContratos'){

        $contratos = array();

        $critFecha = '';
        $critNumContrato = '';

        if($_POST['fechaInicial'] != '' && $_POST['fechaFinal'] != ''){
            $critFecha = " AND ccpetrp.fecha BETWEEN '".$_POST['fechaInicial']."' AND '".$_POST['fechaFinal']."'";
        }

        if($_POST['numContrato'] != ''){
            $critNumContrato = " AND ccp_registro_contrato.contrato LIKE '%".$_POST['numContrato']."%' ";
        }

        $sqlr = "SELECT ccpetrp.vigencia, ccpetrp.consvigencia, ccp_registro_contrato.fecha_inicio, ccpetrp.detalle, ccpetrp.tercero, ccp_registro_contrato.contrato, ccpetrp.idcdp, ccp_registro_contrato.fecha_terminacion,ccp_registro_contrato.plazo, ccp_registro_contrato.plazo_dias FROM ccpetrp, ccp_registro_contrato WHERE ccpetrp.estado!='N' AND ccpetrp.estado!='R' AND ccp_registro_contrato.vigencia = ccpetrp.vigencia AND ccp_registro_contrato.cdp = ccpetrp.idcdp AND ccp_registro_contrato.contrato != '' AND ccp_registro_contrato.contrato IS NOT NULL AND ccp_registro_contrato.contrato > 0 $critFecha $critNumContrato ORDER BY ccp_registro_contrato.codigo DESC";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = ($res ? mysqli_fetch_assoc($res) : null)){
            $valorRp = 0;
            $valorCxp = 0;
            $saldoPorEjecu = 0;

            $sqlr_det = "SELECT cuenta, productoservicio, fuente, valor, tipo_mov, medio_pago, codigo_vigenciag, bpim, indicador_producto, seccion_presupuestal FROM ccpetrp_detalle WHERE vigencia = '".$row['vigencia']."' AND consvigencia= '".$row['consvigencia']."'";
            $res_det = mysqli_query($linkbd, $sqlr_det);
            while($row_det = ($res_det ? mysqli_fetch_assoc($res_det) : null)){

                
                $valorRp += $row_det['valor'];

                

                $valorCxp_det = 0;

                $sqlr_cxp = "SELECT SUM(valor) FROM tesoordenpago AS TB1, tesoordenpago_det AS TB2 WHERE TB1.id_orden = TB2.id_orden AND TB1.vigencia = '".$row['vigencia']."' AND TB1.id_rp = '".$row['consvigencia']."' AND TB1.estado = 'P' AND TB2.cuentap = '".$row_det['cuenta']."' AND TB2.tipo_mov = '201' AND TB2.fuente = '".$row_det['fuente']."' AND TB2.productoservicio = '".$row_det['productoservicio']."' AND TB2.indicador_producto = '".$row_det['indicador_producto']."' AND TB2.medio_pago = '".$row_det['medio_pago']."' AND TB2.codigo_vigenciag = '".$row_det['codigo_vigenciag']."' AND TB2.bpim = '".$row_det['bpim']."' AND TB2.seccion_presupuestal = '".$row_det['seccion_presupuestal']."' GROUP BY TB1.id_rp";

                $res_cxp = mysqli_query($linkbd, $sqlr_cxp);
                $row_cxp = ($res_cxp ? mysqli_fetch_row($res_cxp) : null);
                

                $valorCxp += $row_cxp[0];
                /* $saldoPorEjecutar = 0;
                $saldoPorEjecutar = $row_det['valor'] - $row_cxp[0];
                $saldoPorEjecu += $saldoPorEjecutar; */

                

                $sqlr_cxp_nom = "SELECT SUM(TB2.valor) FROM hum_nom_cdp_rp AS TB1, humnom_presupuestal AS TB2 WHERE TB1.rp = '".$row['consvigencia']."' AND TB1.vigencia = '".$row['vigencia']."' AND TB1.nomina = TB2.id_nom AND TB2.estado = 'P' AND TB2.cuenta = '".$row_det['cuenta']."' AND TB2.fuente = '".$row_det['fuente']."' AND TB2.producto = '".$row_det['productoservicio']."' AND TB2.indicador = '".$row_det['indicador_producto']."' AND TB2.medio_pago = '".$row_det['medio_pago']."' AND TB2.vigencia_gasto = '".$row_det['codigo_vigenciag']."' AND TB2.bpin = '".$row_det['bpim']."' AND TB2.seccion_presupuestal = '".$row_det['seccion_presupuestal']."' GROUP BY TB1.rp";

                $res_cxp_nom = mysqli_query($linkbd, $sqlr_cxp_nom);
                $row_cxp_nom = ($res_cxp_nom ? mysqli_fetch_row($res_cxp_nom) : null);
                

                $valorCxp += $row_cxp_nom[0];
                /* $saldoPorEjecutar = 0;
                $saldoPorEjecutar = $row_det['valor'] - $row_cxp_nom[0];
                $saldoPorEjecu += $saldoPorEjecutar; */

            }

            $sqlr = "SELECT SUM(valor) FROM ";
           
            $det = array();
            array_push($det, $row['contrato']);
            array_push($det, $row['consvigencia']);
            array_push($det, $row['vigencia']);
            array_push($det, $row['idcdp']);
            array_push($det, $row['detalle']);
            array_push($det, $row['fecha_inicio']);
            array_push($det, $row['tercero']);
            array_push($det, buscatercero($row['tercero']));
            array_push($det, $valorRp);
            array_push($det, $valorCxp);
            
            $saldoPorEjecu = 0;
            $saldoPorEjecu = round($valorRp - $valorCxp, 2);
            $adicion = 0;

            $total = 0;
            $total = $valorRp + $adicion;

            $plazo = $row['plazo'] != '' ? $row['plazo'] : 0;
            $plazo_dias = $row['plazo_dias'] != '' ? $row['plazo_dias'] : 0;

            array_push($det, $saldoPorEjecu);
            array_push($det, $adicion);
            array_push($det, $total);
            array_push($det, $row['fecha_terminacion']);
            array_push($det, $plazo);
            array_push($det, $plazo_dias);

            array_push($contratos, $det);
            

            /* array_push($contratos, $row); */
        }
        $out['contratos'] = $contratos;
    }


    header("Content-type: application/json");
    echo json_encode($out);
    die();
