<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    $URL_BBDD = true;
	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../conversor.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = ['error' => false];

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if ($action == "datosFormulario") {

        $maxVersion = ultimaVersionGastosCCPET();
        $maxVersionIngresos = ultimaVersionIngresosCCPET();

        $acuerdoId = $_GET['acuerdoId'];

        $sqlAcuerdo = "SELECT numero_acuerdo, fecha, valoradicion, YEAR(fecha), consecutivo, estado FROM ccpetacuerdos WHERE id_acuerdo = $acuerdoId";
        $rowAcuerdo = ($legacyQueryResult = mysqli_query($linkbd, $sqlAcuerdo)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
        

        $out['fecha'] = date("d/m/Y", strtotime($rowAcuerdo[1]));
        $out['actoAdm'] = $rowAcuerdo[0];
        $out['actoAdmId'] = $rowAcuerdo[4];
        $out['valorAdicion'] = $rowAcuerdo[2];
        $out['vigencia'] = $rowAcuerdo[3];
        if ($rowAcuerdo[5] == 'S') {
            $estado = 'ACTIVO';
        }
        else {
            $estado = 'FINALIZADO';
        }
        $out['estado'] = $estado;
        $out['letras'] = convertir($rowAcuerdo[2]);

        $detalles = [];
        $totalGastos = 0;
        $totalIngresos = 0;
        
        for($x = 0; $x < count((array) $_POST["basesApp"]); $x++){
            
            $partConectBase = explode(",", $_POST["basesApp"][$x][0]);
            $base = $partConectBase[0];
            $usuarioBase = $partConectBase[1];
            $unidad = $partConectBase[2];
            $nombre = $partConectBase[3];

            $linkmulti = conectar_Multi($base, $usuarioBase);
	        $linkmulti -> set_charset("utf8");

            $sqlAdiciones = "SELECT tipo_cuenta, tipo_gasto, seccion_presupuestal, medio_pago, codigo_vigenciag, bpim, programatico, cuenta, fuente, valor FROM ccpet_adiciones WHERE id_acuerdo = $acuerdoId AND vigencia = '$rowAcuerdo[3]'";
            $resAdiciones = mysqli_query($linkmulti, $sqlAdiciones);
            while ($rowAdiciones = $resAdiciones instanceof \mysqli_result ? mysqli_fetch_row($resAdiciones) : null) {

                $datos = [];

                $sqlSecPresupuestal = "SELECT nombre FROM pptoseccion_presupuestal WHERE id_seccion_presupuestal = '$rowAdiciones[2]'";
                $rowSecPresupuestal = ($legacyQueryResult = mysqli_query($linkmulti, $sqlSecPresupuestal)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                $secPresupuestal = $rowAdiciones[2] . " - " . $rowSecPresupuestal[0];

                $sqlVigGasto = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE  codigo = '$rowAdiciones[4]'";
                $rowVigGasto = ($legacyQueryResult = mysqli_query($linkbd, $sqlVigGasto)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                $vigGasto = $rowAdiciones[4] . " - " . $rowVigGasto[0];

                $sqlrProyecto = "SELECT nombre FROM ccpproyectospresupuesto WHERE  codigo = '$rowAdiciones[5]'";
                $resProyecto = mysqli_query($linkbd, $sqlrProyecto);
                $rowProyecto = $resProyecto instanceof \mysqli_result ? mysqli_fetch_row($resProyecto) : null;

                $proyecto = $rowAdiciones[5] . " - " . $rowProyecto[0];

                $sqlrProgramatico = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$rowAdiciones[6]'";
                $resProgramatico = mysqli_query($linkbd, $sqlrProgramatico);
                $rowProgramatico = $resProgramatico instanceof \mysqli_result ? mysqli_fetch_row($resProgramatico) : null;

                $programatico = $rowAdiciones[6] . " - " . $rowProgramatico[0];

                if($rowAdiciones[0] == 'I'){

                    $sqlrIng = "SELECT nombre, tipo FROM cuentasingresosccpet WHERE version = $maxVersionIngresos AND codigo = '$rowAdiciones[7]' ORDER BY id ASC";
                    $resIng = mysqli_query($linkbd, $sqlrIng);
                    $rowIng = $resIng instanceof \mysqli_result ? mysqli_fetch_row($resIng) : null;
                }
                else {

                    $sqlrIng = "SELECT nombre, tipo FROM cuentasccpet WHERE version = $maxVersion AND codigo = '$rowAdiciones[7]' ORDER BY id ASC";
                    $resIng = mysqli_query($linkbd, $sqlrIng);
                    $rowIng = $resIng instanceof \mysqli_result ? mysqli_fetch_row($resIng) : null;
                }

                $cuenta = $rowAdiciones[7] . " - " . $rowIng[0];

                $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$rowAdiciones[8]'";
                $rowFuente = ($legacyQueryResult = mysqli_query($linkbd, $sqlFuente)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
                
                $fuente = $rowAdiciones[8] . " - " . $rowFuente[0];

                $valorIngreso = 0;
                $valorGasto = 0;

                if($rowAdiciones[0] == 'I') {
                    $valorIngreso = $rowAdiciones[9];
                    $valorGasto = 0;
                }
                else {
                    $valorIngreso = 0;
                    $valorGasto = $rowAdiciones[9];
                }

                $totalGastos += $valorGasto;
                $totalIngresos += $valorIngreso;

                array_push($datos, $rowAdiciones[0]); //tipo cuenta
                array_push($datos, $rowAdiciones[1]); //tipo gasto
                array_push($datos, $secPresupuestal); //seccion presupuestal
                array_push($datos, $rowAdiciones[3]); //medio de pago
                array_push($datos, $vigGasto); //Vigencia del gasto
                array_push($datos, $proyecto); //proyecto - bpim
                array_push($datos, $programatico); //programatico
                array_push($datos, $cuenta); //cuenta
                array_push($datos, $fuente); //fuente
                array_push($datos, $valorIngreso); //dinero de ingresos
                array_push($datos, $valorGasto); //dinero de gastos
                
                array_push($datos, $rowAdiciones[7]); //codigo Cuenta
                array_push($datos, $rowIng[0]); //nombre Cuenta
                array_push($datos, $rowAdiciones[5]); //codigo Proyecto
                array_push($datos, $rowProyecto[0]); //nombre Proyecto
                array_push($datos, $rowAdiciones[6]); //codigo Programatico
                array_push($datos, $rowAdiciones[8]); //codigo fuente
                array_push($datos, $rowAdiciones[2]); //codigo sec presupuestal
                array_push($datos, $rowAdiciones[4]); //codigo vigencia del gasto
                array_push($datos, $unidad); //unidad
                array_push($datos, $nombre); //nombre
                
                array_push($detalles, $datos);
            }
        }

        $out['detalles'] = $detalles;
        $out['totalGasto'] = $totalGastos;
        $out['totalIngreso'] = $totalIngresos;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();