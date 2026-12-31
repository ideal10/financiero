<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();

	require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = ['error' => false];

    $maxVersion = ultimaVersionGastosCCPET();

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if($action == 'buscarContratos'){

        $contratos = [];

        $critFecha = '';
        $critNumContrato = '';

        if($_POST['fechaInicial'] != '' && $_POST['fechaFinal'] != ''){
            $critFecha = " AND ccpetrp.fecha BETWEEN '".$_POST['fechaInicial']."' AND '".$_POST['fechaFinal']."'";
        }

        if($_POST['numContrato'] != ''){
            $critNumContrato = " AND ccpetrp.contrato LIKE '%".$_POST['numContrato']."%' ";
        }

        $sqlr = "SELECT ccpetrp.vigencia, ccpetrp.consvigencia, ccpetrp.fecha, ccpetrp.detalle, ccpetrp.tercero, ccpetrp.contrato, ccpetrp.idcdp, ccpetrp.fecha FROM ccpetrp WHERE ccpetrp.estado!='N' AND ccpetrp.estado!='R' AND ccpetrp.contrato IS NOT NULL $critFecha $critNumContrato ORDER BY ccpetrp.consvigencia DESC";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null){
            $valorRp = 0;
            $valorCxp = 0;
            $documentos = [];
            $egresosRelacionados = [];
            $saldoPorEjecu = 0;

            $sqlr_det = "SELECT cuenta, productoservicio, fuente, valor, tipo_mov, medio_pago, codigo_vigenciag, bpim, indicador_producto, seccion_presupuestal FROM ccpetrp_detalle WHERE vigencia = '".$row['vigencia']."' AND consvigencia= '".$row['consvigencia']."'";
            $res_det = mysqli_query($linkbd, $sqlr_det);
            while($row_det = $res_det instanceof \mysqli_result ? mysqli_fetch_assoc($res_det) : null){


                $valorRp += $row_det['valor'];



                $valorCxp_det = 0;

                $sqlr_cxp = "SELECT SUM(".\Modules\Tesoreria\Egreso\PagosSql::rubro('TB3', 'TB2')."), GROUP_CONCAT(TB2.id_orden SEPARATOR ' - ') AS registros_incluidos, GROUP_CONCAT(TB3.id_egreso SEPARATOR ' - ') FROM tesoordenpago AS TB1, tesoordenpago_det AS TB2, tesoegresos AS TB3 WHERE TB1.id_orden = TB2.id_orden AND TB1.vigencia = '".$row['vigencia']."' AND TB1.id_orden = TB3.id_orden AND (TB3.estado = 'S' OR TB3.id_egreso NOT IN (SELECT id_egreso FROM tesoegresos_det)) AND TB1.id_rp = '".$row['consvigencia']."' AND TB1.estado = 'P' AND TB2.cuentap = '".$row_det['cuenta']."' AND TB2.tipo_mov = '201' AND TB2.fuente = '".$row_det['fuente']."' AND TB2.productoservicio = '".$row_det['productoservicio']."' AND TB2.indicador_producto = '".$row_det['indicador_producto']."' AND TB2.medio_pago = '".$row_det['medio_pago']."' AND TB2.codigo_vigenciag = '".$row_det['codigo_vigenciag']."' AND TB2.bpim = '".$row_det['bpim']."' AND TB2.seccion_presupuestal = '".$row_det['seccion_presupuestal']."' GROUP BY TB1.id_rp";

                $res_cxp = mysqli_query($linkbd, $sqlr_cxp);
                $row_cxp = $res_cxp instanceof \mysqli_result ? mysqli_fetch_row($res_cxp) : null;

                if($row_cxp[1] != ''){
                    //agregar al array de documentos solo si no existe ya
                    $documentosArray = explode(' - ', $row_cxp[1]);
                    foreach($documentosArray as $documento){
                        if(!in_array($documento, $documentos)){
                            array_push($documentos, $documento);
                        }
                    }
                }

                if($row_cxp[2] != ''){
                    //agregar al array de egresos relacionados solo si no existe ya
                    $egresosArray = explode(' - ', $row_cxp[2]);
                    foreach($egresosArray as $egreso){
                        if(!in_array($egreso, $egresosRelacionados)){
                            array_push($egresosRelacionados, $egreso);
                        }
                    }
                }

                $valorCxp += $row_cxp[0];
                /* $saldoPorEjecutar = 0;
                $saldoPorEjecutar = $row_det['valor'] - $row_cxp[0];
                $saldoPorEjecu += $saldoPorEjecutar; */



                $sqlr_cxp_nom = "SELECT SUM(TB2.valor), STRING_AGG(CAST(TB2.id_nom AS TEXT), ', ') AS registros_incluidos FROM hum_nom_cdp_rp AS TB1, humnom_presupuestal AS TB2 WHERE TB1.rp = '".$row['consvigencia']."' AND TB1.vigencia = '".$row['vigencia']."' AND TB1.nomina = TB2.id_nom AND TB2.estado = 'P' AND TB2.cuenta = '".$row_det['cuenta']."' AND TB2.fuente = '".$row_det['fuente']."' AND TB2.producto = '".$row_det['productoservicio']."' AND TB2.indicador = '".$row_det['indicador_producto']."' AND TB2.medio_pago = '".$row_det['medio_pago']."' AND TB2.vigencia_gasto = '".$row_det['codigo_vigenciag']."' AND TB2.bpin = '".$row_det['bpim']."' AND TB2.seccion_presupuestal = '".$row_det['seccion_presupuestal']."' GROUP BY TB1.rp";

                $res_cxp_nom = mysqli_query($linkbd, $sqlr_cxp_nom);
                $row_cxp_nom = $res_cxp_nom instanceof \mysqli_result ? mysqli_fetch_row($res_cxp_nom) : null;


                $valorCxp += $row_cxp_nom[0];

                if($row_cxp_nom[1] != ''){
                    //agregar al array de documentos solo si no existe ya
                    $documentosArray = explode(', ', $row_cxp_nom[1]);
                    foreach($documentosArray as $documento){
                        if(!in_array($documento, $documentos)){
                            array_push($documentos, $documento);
                        }
                    }
                }
                /* $saldoPorEjecutar = 0;
                $saldoPorEjecutar = $row_det['valor'] - $row_cxp_nom[0];
                $saldoPorEjecu += $saldoPorEjecutar; */

            }

            $sqlr = "SELECT SUM(valor) FROM ";

            $det = [];
            array_push($det, $row['contrato']);
            array_push($det, $row['consvigencia']);
            array_push($det, $row['vigencia']);
            array_push($det, $row['idcdp']);
            array_push($det, $row['detalle']);
            array_push($det, $row['fecha']);
            array_push($det, $row['tercero']);
            array_push($det, buscatercero($row['tercero']));
            array_push($det, $valorRp);
            array_push($det, $valorCxp);

            $saldoPorEjecu = 0;
            $saldoPorEjecu = round($valorRp - $valorCxp, 2);
            $adicion = 0;

            $total = 0;
            $total = $valorRp + $adicion;
            $egresosRelacionados = implode(', ', $egresosRelacionados);
            $documentos = implode(', ', $documentos);
            array_push($det, $saldoPorEjecu);
            array_push($det, $adicion);
            array_push($det, $total);
            array_push($det, $row['fecha']);
            array_push($det, $documentos);
            array_push($det, $egresosRelacionados);
            array_push($contratos, $det);


            /* array_push($contratos, $row); */
        }
        $out['contratos'] = $contratos;
    }


    header("Content-type: application/json");
    echo json_encode($out);
    die();
