<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED: the backend of the RP básico screen (ccp-rpbasico.php), whose
 * actions now live in RpBasicoController
 * (presupuesto/procesos/registro-presupuestal/basico/*) and
 * Modules\Presupuesto\Rp. The CDP básico and CDP-from-request screens that
 * also called it were retired before; nothing posts here any more, so it
 * answers 410 Gone. The code below is kept only as a record.
 */
http_response_code(410);
exit;
?>
<?php
	require_once '../../comun.inc';
	require '../../validaciones.inc';
    require '../../funciones.inc';
    require 'funcionesccp.inc.php';
    require '../../Librerias/core/Helpers.php';
    require_once '../../app/Presupuesto/ReversionCdpRpService.php';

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
    if($action == "validar"){
        $out['status'] = validarComision($_GET['tercero']);
    }
    if($action == 'seleccionarConsecutivo'){

        $consecutivo = 0;
        $sqlr = "SELECT MAX(consvigencia) FROM ccpetrp WHERE vigencia=$_GET[vigencia] AND tipo_mov='201'";
        $res = mysqli_query($linkbd, $sqlr);
        while($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            $maximo = $r[0];
        }
        if(!$maximo){
            $consecutivo = 1;
        }
        else{
            $consecutivo = $maximo+1;
        }

        $out['consecutivo'] = $consecutivo;
    }

    if($action == 'seleccionarOrigenRp'){
        $origen = '';
        $sqlr = "SELECT version FROM configbasica";
        $resr = mysqli_query($linkbd, $sqlr);
        $rowr = $resr instanceof \mysqli_result ? mysqli_fetch_array($resr) : null;
        $origen = $rowr['version'];
        $out['origen'] = $origen;
    }

    if($action == 'cargarDestinosDeCompra'){

        $destinosDeCompra = [];

        $sqlr = "SELECT * FROM almdestinocompra WHERE estado = 'S'";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($destinosDeCompra, $row);
        }

        $out['destinosDeCompra'] = $destinosDeCompra;
    }

    if($action == 'cargarCdps'){

        $cdps = [];
        $fecha = $_GET['fecha'];
        $vigencia = $_GET['vigencia'];
        $stmt = mysqli_prepare($linkbd, "SELECT consvigencia, vigencia, objeto FROM ccpetcdp WHERE vigencia = ? AND tipo_mov = '201' AND estado != 'C' AND estado != 'N'");
        mysqli_stmt_bind_param($stmt, 's', $vigencia);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            $valorCDP = 0;
            $valorCDP = generaSaldoCDPccpetBasico($row[0],$row[1],$fecha);
			if($valorCDP>0){
                array_push($row, $valorCDP);
                array_push($cdps, $row);
            }

        }
        mysqli_stmt_close($stmt);

        $out['cdps'] = $cdps;
    }

    if($action == 'cargarRegContratos'){

        $regContratos = [];
        $fecha = $_GET['fecha'];
        $vigencia = $_GET['vigencia'];
        //$sqlr = "SELECT TB1.* FROM ccp_registro_contrato AS TB1 LEFT JOIN ccpetcdp AS TB2 ON TB1.cdp = TB2.consvigencia AND TB1.vigencia = TB2.vigencia AND TB2.estado != 'C' WHERE TB1.estado != 'N' AND TB1.vigencia = '$vigencia'";
        $sqlr = "SELECT TB1.*
        FROM ccp_registro_contrato AS TB1
        LEFT JOIN ccpetcdp AS TB2 
        ON TB1.cdp = TB2.consvigencia 
        AND TB1.vigencia = TB2.vigencia
        WHERE TB1.estado != 'N'
        AND TB1.vigencia = '$vigencia'
        AND (TB2.estado IS NULL OR TB2.estado != 'C');";
;       $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null){
            $valorCDP = generaSaldoCDPccpetBasico($row['cdp'], $vigencia, $fecha);
            if($valorCDP>0){
                $nombre = buscatercero($row['tercero']);
                $row['nombreTercero'] = $nombre;
                array_push($regContratos, $row);
            }

        }
        $out['regContratos'] = $regContratos;
    }

    if($action == 'cuentasCcpet'){

        $cuentasCppet = [];
        $proyectos = [];
        $fuentes = [];

        /* $sqlr = "SELECT codigo, nombre FROM cuentasccpet WHERE tipo = 'C' AND version = $maxVersion"; */
        $sqlr = "SELECT IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) AS codigo, IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS nombre FROM cuentasccpet WHERE version='$maxVersion' AND tipo = 'C'";

        $res = mysqli_query($linkbd, $sqlr);

        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($cuentasCppet, $row);
        }

        $sqlrProyectos = "SELECT codigo, nombre FROM ccpproyectospresupuesto";
        $resProyectos = mysqli_query($linkbd, $sqlrProyectos);
        while($row = $resProyectos instanceof \mysqli_result ? mysqli_fetch_row($resProyectos) : null){
            array_push($proyectos, $row);
        }

        $sqlrFuentes = "SELECT codigo_fuente, nombre FROM ccpet_fuentes_cuipo";
        $resFuentes = mysqli_query($linkbd, $sqlrFuentes);
        while($row = $resFuentes instanceof \mysqli_result ? mysqli_fetch_row($resFuentes) : null){
            array_push($fuentes, $row);
        }

        $out['fuentes'] = $fuentes;

        $out['proyectos'] = $proyectos;

        $out['cuentasCppet'] = $cuentasCppet;



    }

    if($action == 'cargarRps'){

        $rps = [];
        $fecha = $_GET['fecha'];
        $vigencia = $_GET['vigencia'];
        $sqlr = "SELECT consvigencia, vigencia, detalle, fecha FROM ccpetrp WHERE vigencia = '$vigencia' AND tipo_mov = '201'";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            $valorRP = 0;
            $valorRP = generaSaldoRPccpet($row[0],$row[1]);
			if($valorRP>0){
                array_push($row, $valorRP);
                array_push($rps, $row);
            }

        }

        $out['rps'] = $rps;
    }


    if($action == 'filtrarCdps'){

        $keywordCdp=$_POST['keywordCdp'];

        $cdps = [];
        $fecha = $_GET['fecha'];
        $vigencia = $_GET['vigencia'];

        $sqlr = "SELECT consvigencia, vigencia, objeto FROM ccpetcdp WHERE vigencia = '$vigencia' AND tipo_mov = '201' AND concat_ws(' ', consvigencia, objeto) LIKE '%$keywordCdp%' AND estado != 'C'";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            $valorCDP = 0;
            $valorCDP = generaSaldoCDPccpetBasico($row[0],$row[1],$fecha);
            if($valorCDP>0){
                array_push($row, $valorCDP);
                array_push($cdps, $row);
            }
        }

        $out['cdps'] = $cdps;
    }


    if($action == 'buscarCdp'){


        $vigencia = $_GET['vigencia'];
        $fecha = $_GET['fecha'];
        $consvigencia = $_GET['cdp'];
        $conSaldo = false;
        $sqlr = "SELECT consvigencia, vigencia FROM ccpetcdp WHERE vigencia = '$vigencia' AND tipo_mov = '201' AND consvigencia = '$consvigencia' AND estado != 'C'";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            $valorCDP = 0;
            $valorCDP = generaSaldoCDPccpetBasico($row[0],$row[1],$fecha);
            if($valorCDP>0){
                $conSaldo = true;
            }
        }

        $out['conSaldo'] = $conSaldo;
    }

    if($action == 'buscarSiEsDeNomina'){

        $vigencia = $_GET['vigencia'];
        $cdp = $_GET['cdp'];
        $cdpDeNomina = false;
        $sqlr = "SELECT * FROM hum_nom_cdp_rp WHERE vigencia = '$vigencia' AND cdp = '$cdp'";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            if($row[0] != ''){
                $cdpDeNomina = true;
            }
        }

        $out['cdpDeNomina'] = $cdpDeNomina;
    }


    if($action == 'buscaInformacionCdp'){

        $vigencia = $_GET['vigencia'];
        $consvigencia = $_GET['consvigencia'];
        $fechaf = $_GET['fecha'];
        $conSaldo = false;
        $cdpCab = [];
        $cdpDet = [];
        $valorReg = [];
        $fecha = '';

        $sqlr = "SELECT consvigencia, fecha, solicita, objeto FROM ccpetcdp WHERE vigencia = '$vigencia' AND tipo_mov = '201' AND consvigencia = '$consvigencia'";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            $fecha = $row[1];
            array_push($cdpCab, $row);

        }

        $sqlrD = "SELECT * FROM ccpetcdp_detalle WHERE vigencia = '$vigencia' AND tipo_mov = '201' AND consvigencia = '$consvigencia' ORDER BY cuenta DESC";
        $resD = mysqli_query($linkbd, $sqlrD);
        while($rowD = $resD instanceof \mysqli_result ? mysqli_fetch_row($resD) : null){

            //$cpc = $rowD[16] != '' ? '%' : $rowD[4];
            $cpc = $rowD[4];
            $saldo = generaSaldoCDPccpetBasico($rowD[2], $vigencia, $fechaf, $rowD[3], $rowD[5], $cpc, $rowD[11], $rowD[16], $rowD[17], $rowD[12], $rowD[14], $rowD[22]);
            array_push($valorReg, $saldo);

            array_push($cdpDet, $rowD);
        }

        $out['cdpCab'] = $cdpCab;
        $out['cdpDet'] = $cdpDet;
        $out['valorReg'] = $valorReg;
    }

    if($action == 'buscaInformacionRp'){

        $vigencia = $_GET['vigencia'];
        $consvigencia = $_GET['consvigencia'];
        $fechaf = $_GET['fecha'];
        $conSaldo = false;
        $rpCab = [];
        $rpDet = [];
        $valorReg = [];
        $fecha = '';
        $tercero = [];

        $sqlr = "SELECT consvigencia, fecha, tercero, detalle, idcdp FROM ccpetrp WHERE vigencia = '$vigencia' AND tipo_mov = '201' AND consvigencia = '$consvigencia'";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            $fecha = $row[1];
            $tercero = buscatercero($row[2]);
            array_push($rpCab, $row);

        }

        $sqlrD = "SELECT * FROM ccpetrp_detalle WHERE vigencia = '$vigencia' AND tipo_mov = '201' AND consvigencia = '$consvigencia' ORDER BY cuenta DESC";
        $resD = mysqli_query($linkbd, $sqlrD);
        while($rowD = $resD instanceof \mysqli_result ? mysqli_fetch_row($resD) : null){
            /* generaSaldoRPxcuentaccpet($id_compro,$cuenta,$vigencia,$fuente,$producto='', $indicador_producto='', $bpim='', $codigo_vigenciag='', $seccion_presupuestal, $tipo_gasto); */
            $saldo = generaSaldoRPxcuentaccpet($rowD[2], $rowD[3], $vigencia, $rowD[5], $rowD[4], $rowD[11], $rowD[16], $rowD[14], $rowD[17], $rowD[18], $rowD[22], $rowD[23]);
            array_push($valorReg, $saldo);

            array_push($rpDet, $rowD);
        }

        $out['rpCab'] = $rpCab;
        $out['rpDet'] = $rpDet;
        $out['nomTercero'] = $tercero;
        $out['valorReg'] = $valorReg;
    }

    if($action == 'validarRpRev'){

        $rpValido = false;
        $fecha = $_GET['fecha'];
        $vigencia = $_GET['vigencia'];
        $consvigencia = $_GET['consvigencia'];
        $sqlr = "SELECT consvigencia, vigencia, detalle FROM ccpetrp WHERE vigencia = '$vigencia' AND tipo_mov = '201' AND consvigencia = '$consvigencia' ";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            $valorRP = 0;
            $valorRP = generaSaldoRPccpet($row[0],$row[1]);
			if($valorRP>0){
                $rpValido = true;
            }

        }

        $out['rpValido'] = $rpValido;
    }

    if($action == 'buscarTercero'){

        $nombreTercero = buscatercero($_GET['tercero']);

        $out['nombreTercero'] = $nombreTercero;

    }

    if ($action == "buscaBancoTercero") {

        $documento = $_GET['tercero'];
        $cuentasBanco = [];

        $sqlTercero = "SELECT id_tercero FROM terceros WHERE cedulanit = '$documento'";
        $rowTercero = ($legacyQueryResult = mysqli_query($linkbd, $sqlTercero)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $sqlCuentasTercero = "SELECT tipo_cuenta, codigo_banco, numero_cuenta FROM teso_cuentas_terceros WHERE id_tercero = $rowTercero[0]";
        $resCuentasTercero = mysqli_query($linkbd, $sqlCuentasTercero);
        while ($rowCuentasTercero = $resCuentasTercero instanceof \mysqli_result ? mysqli_fetch_row($resCuentasTercero) : null) {

            $datos = [];

            $sqlBancos = "SELECT nombre FROM hum_bancosfun WHERE codigo = '$rowCuentasTercero[1]'";
            $rowBancos = ($legacyQueryResult = mysqli_query($linkbd, $sqlBancos)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            array_push($datos, $rowCuentasTercero[0]);
            array_push($datos, $rowCuentasTercero[1]);
            array_push($datos, $rowBancos[0]);
            array_push($datos, $rowCuentasTercero[2]);
            array_push($cuentasBanco, $datos);
        }

        $out['cuentasBanco'] = $cuentasBanco;
    }

    if($action == 'guardarRp'){
        $user = $_SESSION['nickusu'];
        $estado = '';
        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
		$fechaf = $fecha[3]."-".$fecha[2]."-".$fecha[1];
        
        if($_POST["tipoDeMovimiento"] == '201'){
            
            $sqlr = "SELECT restriccion_fechas FROM configbasica";
            $res = mysqli_query($linkbd, $sqlr);
            $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
            $restriccionFechas = $row[0];

            if($restriccionFechas == 'S'){
                $sqlr = "SELECT MAX(fecha) FROM ccpetrp WHERE vigencia = '".$_POST["vigencia"]."' AND tipo_mov = '201' AND estado != 'N' AND estado != 'R'";
                $res = mysqli_query($linkbd, $sqlr);
                $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
                $fechaMax = $row[0];
                $fechaMax = date("Y-m-d", strtotime($fechaMax));

                if($fechaf < $fechaMax){
                    $out['error'] = true;
                    $out['msg'] = 'La fecha no puede ser menor a la fecha de la RP anterior';
                    echo json_encode($out);
                    exit();
                }
            }

            $estado = 'S';
            $sqlrUpdateSolicitud = "UPDATE ccp_registro_contrato SET estado = 'A' WHERE codigo = '".$_POST["reg_contrato"]."'";
            mysqli_query($linkbd, $sqlrUpdateSolicitud);

            create_auditoria("Crear", $_POST["consecutivo"]);

        }else{
            try {
                $resultadoRev = \App\Presupuesto\ReversionCdpRpService::reversarRp($linkbd, [
                    'vigencia' => $_POST['vigencia'] ?? '',
                    'consecutivo' => $_POST['consecutivo'] ?? 0,
                    'cdp' => $_POST['cdp'] ?? 0,
                    'fecha' => $_POST['fecha'] ?? '',
                    'tercero' => $_POST['tercero'] ?? '',
                    'contrato' => $_POST['contrato'] ?? '',
                    'objeto' => $_POST['objeto'] ?? '',
                    'banco' => $_POST['banco'] ?? '',
                    'totalRp' => $_POST['totalRp'] ?? 0,
                    'tipoDeMovimiento' => $_POST['tipoDeMovimiento'] ?? '',
                    'cdpNomina' => $_POST['cdpNomina'] ?? '',
                    'detallesRp' => $_POST['detallesRp'] ?? [],
                    'valorRev' => $_POST['valorRev'] ?? [],
                    'user' => $user,
                ]);
                create_auditoria("Reversar", (int) $_POST["consecutivo"]);
                $out['insertaBien'] = true;
                $out['cdpLiberado'] = $resultadoRev['cdp_liberado'];
            } catch (\Throwable $e) {
                error_log("Error al reversar RP: " . $e->getMessage());
                $out['error'] = true;
                $out['msg'] = $e->getMessage();
                $out['insertaBien'] = false;
            }
            header("Content-type: application/json");
            echo json_encode($out);
            die();
        }

        

        if($_POST["cdpNomina"] == 'checked'){
            $sqlrRp ="UPDATE hum_nom_cdp_rp SET rp='$_POST[consecutivo]' WHERE cdp='$_POST[cdp]' AND vigencia='$_POST[vigencia]'";
			mysqli_query($linkbd, $sqlrRp);
        }

        $sqlrBanco = "INSERT INTO ccpetrp_banco(vigencia, consvigencia, banco, estado) VALUES('".$_POST["vigencia"]."', '".$_POST["consecutivo"]."', '".$_POST["banco"]."', 'S')";
        mysqli_query($linkbd, $sqlrBanco);

        $sqlr = "INSERT INTO ccpetrp (vigencia, consvigencia, idcdp, estado, fecha, tercero, valor, saldo, contrato, vigenciacdp, tipo_mov, detalle, user) VALUES ('".$_POST["vigencia"]."', '".$_POST["consecutivo"]."', '".$_POST["cdp"]."', '$estado', '$fechaf', '".$_POST["tercero"]."', '".$_POST["totalRp"]."', '".$_POST["totalRp"]."', '".$_POST["contrato"]."', '".$_POST["vigencia"]."', '".$_POST["tipoDeMovimiento"]."', '".$_POST["objeto"]."', '$user')";

        if(mysqli_query($linkbd, $sqlr)){

            $cantReg = count((array) $_POST["detallesRp"]);
            for($x = 0; $x < $cantReg; $x++){

                $vigencia = '';
                $consecutivo = '';
                $rubro = '';
                $fuente = '';
                $valor = '';
                $saldo = '';
                $indicador_producto = '';
                $medio_pago = '';
                $codigo_vigenciag = '';
                $bpim = '';
                $seccion_presupuestal = '';
                $tipo_gasto = '';
                $divipola = '';
                $chip = '';
                $productoservicio = '';
                $area = '';
                $detalleSectorial = '';
                $meta = '';


                $vigencia = $_POST["vigencia"];
                $consecutivo = $_POST["consecutivo"];
                if($estado == 'S'){

                    if(isset( $_POST["detallesRp"][$x][24]) && $_POST["detallesRp"][$x][24] != "undefined" ){
                        $productoservicio = $_POST["detallesRp"][$x][24];
                        $valor = $_POST["detallesRp"][$x][25];
                        $saldo = $_POST["detallesRp"][$x][25];
                    }else{
                        $valor = $_POST["valorPorReg"][$x];
                        $saldo = $_POST["valorPorReg"][$x];
                        $productoservicio = $_POST["detallesRp"][$x][4];
                    }
                    /* echo $productoservicio;
                    var_dump($_POST["detallesRp"][$x]);exit; */

                    $rubro = $_POST["detallesRp"][$x][3];
                    $fuente = $_POST["detallesRp"][$x][5];


                    $indicador_producto = $_POST["detallesRp"][$x][11];
                    $medio_pago = $_POST["detallesRp"][$x][12];
                    $codigo_vigenciag = $_POST["detallesRp"][$x][14];
                    $bpim = $_POST["detallesRp"][$x][16];
                    $seccion_presupuestal = $_POST["detallesRp"][$x][17];
                    $tipo_gasto = $_POST["detallesRp"][$x][18];
                    $divipola = $_POST["detallesRp"][$x][19];
                    $chip = $_POST["detallesRp"][$x][20];
                    $area = $_POST["detallesRp"][$x][21];
                    $detalleSectorial = $_POST["detallesRp"][$x][22];
                    $meta = $_POST["detallesRp"][$x][23];
                }else{
                    /* if(count($_POST["detallesRp"][$x]) > 23){
                        $productoservicio = $_POST["detallesRp"][$x][23];
                        $valor = $_POST["detallesRp"][$x][24];
                    }else{
                        $valor = $_POST["valorPorReg"][$x];
                        $productoservicio = $_POST["detallesRp"][$x][4];
                    } */
                    $valor = $_POST["valorRev"][$x];
                    $productoservicio = $_POST["detallesRp"][$x][4];
                    $rubro = $_POST["detallesRp"][$x][3];
                    $fuente = $_POST["detallesRp"][$x][5];
                    //$valor = $_POST["valorRev"][$x];
                    $saldo = $_POST["valorRev"][$x];
                    $indicador_producto = $_POST["detallesRp"][$x][11];
                    $medio_pago = $_POST["detallesRp"][$x][12];
                    $codigo_vigenciag = $_POST["detallesRp"][$x][14];
                    $bpim = $_POST["detallesRp"][$x][16];
                    $seccion_presupuestal = $_POST["detallesRp"][$x][17];
                    $tipo_gasto = $_POST["detallesRp"][$x][18];
                    $divipola = $_POST["detallesRp"][$x][19];
                    $chip = $_POST["detallesRp"][$x][20];
                    $area = $_POST["detallesRp"][$x][21];
                    $detalleSectorial = $_POST["detallesRp"][$x][22];
                    $meta = $_POST["detallesRp"][$x][23];
                    //$productoservicio = $_POST["detallesRp"][$x][4];
                }

                $sqlrD = "INSERT INTO ccpetrp_detalle(vigencia, consvigencia, cuenta, productoservicio, fuente, valor, estado, saldo, tipo_mov, indicador_producto, medio_pago, codigo_vigenciag, bpim, seccion_presupuestal, tipo_gasto, divipola, chip, area, detalle_sectorial, meta) VALUES ('".$vigencia."', '".$consecutivo."', '".$rubro."', '".$productoservicio."', '".$fuente."', '".$valor."', '$estado', '".$saldo."', '".$_POST["tipoDeMovimiento"]."', '".$indicador_producto."', '".$medio_pago."', '".$codigo_vigenciag."', '$bpim', '".$seccion_presupuestal."', '".$tipo_gasto."', '".$divipola."', '".$chip."',  '".$area."','".$detalleSectorial."', '".$meta."')";
                mysqli_query($linkbd, $sqlrD);
            }
            $out['insertaBien'] = true;
        }else{
            $out['insertaBien'] = false;
        }

    }

    function create_auditoria(string $accion, int $consecutivo) {
        $sql_funcion = "SELECT id FROM ccpet_funciones WHERE nombre = 'Rp'";
        global $linkbd;
        $res = mysqli_query($linkbd, $sql_funcion);
        $row = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null;

        insertAuditoria("ccpet_auditoria","ccpet_funciones_id",$row["id"],$accion,$consecutivo);
    }


    header("Content-type: application/json");
    echo json_encode($out);
    die();
