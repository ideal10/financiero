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

    if ($action == "datosFormulario") {

        $maxVersion = ultimaVersionGastosCCPET();
        $maxVersionIngresos = ultimaVersionIngresosCCPET();

        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_GET["fechaIni"], $fecha);
        $fechaIni = $fecha[3]."-".$fecha[2]."-".$fecha[1];

        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_GET["fechaFin"], $fecha);
        $fechaFin = $fecha[3]."-".$fecha[2]."-".$fecha[1];

        $cdps = array();

        $sqlCdpCab = "SELECT vigencia, consvigencia, fecha, objeto FROM ccpetcdp WHERE fecha BETWEEN '$fechaIni' AND '$fechaFin' ORDER BY fecha ASC";
        $resCdpCab = mysqli_query($linkbd, $sqlCdpCab);
        while ($rowCdpCab = mysqli_fetch_row($resCdpCab)) {

            $cont = 0;

            $sqlCdpDet = "SELECT cuenta, productoservicio, fuente, bpim, indicador_producto, medio_pago, codigo_vigenciag, valor FROM ccpetcdp_detalle WHERE vigencia = '$rowCdpCab[0]' AND consvigencia = '$rowCdpCab[1]' AND estado = 'S'";
            $resCdpDet = mysqli_query($linkbd, $sqlCdpDet);
            $cantidadRegistros = mysqli_num_rows($resCdpDet);
            while ($rowCdpDet = mysqli_fetch_row($resCdpDet)) {

                $detalles = array();

                $sqlrIng = "SELECT nombre, tipo FROM cuentasccpet WHERE version = $maxVersion AND codigo = '$rowCdpDet[0]' ORDER BY id ASC";
                $resIng = mysqli_query($linkbd, $sqlrIng);
                $rowIng = mysqli_fetch_row($resIng);

                $cuenta = $rowCdpDet[0] . " - " . $rowIng[0];

                $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$rowCdpDet[2]'";
                $rowFuente = mysqli_fetch_row(mysqli_query($linkbd, $sqlFuente));
                
                $fuente = $rowCdpDet[2] . " - " . $rowFuente[0];

                $sqlrProyecto = "SELECT nombre FROM ccpproyectospresupuesto WHERE  codigo = '$rowCdpDet[3]'";
                $resProyecto = mysqli_query($linkbd, $sqlrProyecto);
                $rowProyecto = mysqli_fetch_row($resProyecto);

                $proyecto = $rowCdpDet[4] . " - " . $rowProyecto[0];


                $sqlVigenciaGasto = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = $rowCdpDet[6]";
                $rowVigenciaGasto = mysqli_fetch_row(mysqli_query($linkbd, $sqlVigenciaGasto));

                $vigenciaGasto = $rowVigenciaGasto[0];

                if ($cont == 0){

                    array_push($detalles, $rowCdpCab[0]);
                    array_push($detalles, $rowCdpCab[1]);
                    array_push($detalles, $rowCdpCab[2]);
                    array_push($detalles, $rowCdpCab[3]);
                    array_push($detalles, $cuenta);
                    array_push($detalles, $rowCdpDet[1]);
                    array_push($detalles, $fuente);
                    array_push($detalles, $proyecto);
                    array_push($detalles, $rowCdpDet[4]);
                    array_push($detalles, $rowCdpDet[5]);
                    array_push($detalles, $vigenciaGasto);
                    array_push($detalles, $rowCdpDet[7]);
                }
                else {
                    array_push($detalles, ' ');
                    array_push($detalles, ' ');
                    array_push($detalles, ' ');
                    array_push($detalles, ' ');
                    array_push($detalles, $cuenta);
                    array_push($detalles, $rowCdpDet[1]);
                    array_push($detalles, $fuente);
                    array_push($detalles, $proyecto);
                    array_push($detalles, $rowCdpDet[4]);
                    array_push($detalles, $rowCdpDet[5]);
                    array_push($detalles, $vigenciaGasto);
                    array_push($detalles, $rowCdpDet[7]);
                }
                
                array_push($cdps, $detalles);
                
                $cont++;
            }
        }

        $out['cdps'] = $cdps;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();