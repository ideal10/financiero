<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
	require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../validaciones.inc';
    require 'funcionesccp.inc.php';
    require '../../Librerias/core/Helpers.php';
    require_once '../../app/Presupuesto/ReversionCdpRpService.php';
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

    if($action == 'show'){
        $out['tiposDeMovimiento'] = [[201,"CREAR DOCUMENTO MOVIMIENTO"],[401,"REVERSAR DOCUMENTO TOTAL"],[402,"REVERSAR DOCUMENTO PARCIAL"]];
    }

    if($action == 'seleccionarConsecutivo'){

        $consecutivo = 0;
        $sqlr = "SELECT MAX(consvigencia) FROM ccpetcdp WHERE vigencia=$_GET[vigencia] AND tipo_mov='201'";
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

    if($action == 'cargarVigencia'){

        $vigencia = vigencia_usuarios($_SESSION['cedulausu']);
        $out['vigencia'] = $vigencia;

    }

    if($action == 'cargarTiposDeGasto'){

        $tiposDeGasto = [];

        $sqlr = "SELECT * FROM ccpettipo_gasto WHERE estado = 'S'";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($tiposDeGasto, $row);
        }

        $out['tiposDeGasto'] = $tiposDeGasto;
    }

    if($action == 'cargarCuentas'){

        $cuentasCcpet = [];
        $inicioCuenta = $_GET['inicioCuenta'];
        $sqlr = "SELECT id, IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) AS codigo, 
                                    IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS nombre, padre, nivel, version, 
                                    tipo FROM cuentasccpet WHERE version='$maxVersion' AND codigo LIKE '$inicioCuenta%' ORDER BY id ASC";
        //$sqlr = "SELECT * FROM cuentasccpet WHERE version = $maxVersion AND codigo LIKE '$inicioCuenta%' ORDER BY id ASC";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($cuentasCcpet, $row);
        }

        $out['cuentasCcpet'] = $cuentasCcpet;
    }

    if($action == 'cargarProgramaticos'){

        $cuentasCcpet = [];

        $programaticos = [];
        $proyecto = $_GET['proyecto'];
        $sqlr = "SELECT id FROM ccpproyectospresupuesto WHERE codigo = '$proyecto'";
        $res = mysqli_query($linkbd, $sqlr);

        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            $sqlrP = "SELECT indicador FROM ccpproyectospresupuesto_productos WHERE codproyecto = '$row[0]' GROUP BY indicador";
            $resP = mysqli_query($linkbd, $sqlrP);
            $programatico = [];
            while($rowP = $resP instanceof \mysqli_result ? mysqli_fetch_row($resP) : null){
                $programatico = [];
                $sqlrNom = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$rowP[0]'";
                $resNom = mysqli_query($linkbd, $sqlrNom);
                $rowNom = $resNom instanceof \mysqli_result ? mysqli_fetch_row($resNom) : null;
                array_push($programatico, $rowP[0]);
                array_push($programatico, $rowNom[0]);

                array_push($programaticos, $programatico);

            }

        }


        $out['programaticos'] = $programaticos;
    }

    if($action == 'cargarProyecto'){

        $proyectosCcpet = [];
        $vigencia = $_GET['vigencia'];
        $sqlr = "SELECT * FROM ccpproyectospresupuesto WHERE vigencia = '$vigencia'";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($proyectosCcpet, $row);
        }

        $out['proyectosCcpet'] = $proyectosCcpet;
    }

    if($action == 'validarCdpRev'){

        $cdpValido = false;
        $fecha = $_GET['fecha'];
        $vigencia = $_GET['vigencia'];
        $consvigencia = (int) $_GET['consvigencia'];
        $stmt = mysqli_prepare($linkbd, "SELECT consvigencia, vigencia, objeto FROM ccpetcdp WHERE vigencia = ? AND tipo_mov = '201' AND consvigencia = ? AND estado != 'N'");
        mysqli_stmt_bind_param($stmt, 'si', $vigencia, $consvigencia);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            $valorCDP = 0;
            $valorCDP = generaSaldoCDPccpetBasico($row[0],$row[1],$fecha);
			if($valorCDP>0){
                $cdpValido = true;
            }

        }
        mysqli_stmt_close($stmt);

        $out['cdpValido'] = $cdpValido;
    }

    if($action == 'buscarCuenta'){
        $cuenta = $_GET['cuenta'];
        $resultBusquedaCuenta = [];

        $sqlr = "SELECT id, IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) AS codigo, 
                                    IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS nombre, padre, nivel, version, 
                                    tipo FROM cuentasccpet WHERE version='$maxVersion' AND codigo LIKE '$cuenta%' ORDER BY id ASC";
                                    
        //$sqlr = "SELECT nombre, tipo FROM cuentasccpet WHERE version = $maxVersion AND codigo = '$cuenta' ORDER BY id ASC";
        $res = mysqli_query($linkbd, $sqlr);//echo $sqlr;
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($resultBusquedaCuenta, $row);
        }

        $out['resultBusquedaCuenta'] = $resultBusquedaCuenta;

    }

    if($action == 'buscarProyecto'){
        $proyecto = $_GET['proyecto'];
        $resultBusquedaProyecto = [];

        $sqlr = "SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = '$proyecto'";
        $res = mysqli_query($linkbd, $sqlr);//echo $sqlr;
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($resultBusquedaProyecto, $row);
        }

        $out['resultBusquedaProyecto'] = $resultBusquedaProyecto;

    }

    if($action == 'buscarProgramatico'){
        $programatico = $_GET['programatico'];
        $resultBusquedaProgramatico = [];

        $sqlr = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$programatico'";
        $res = mysqli_query($linkbd, $sqlr);//echo $sqlr;
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($resultBusquedaProgramatico, $row);
        }

        $out['resultBusquedaProgramatico'] = $resultBusquedaProgramatico;

    }

    if($action == 'buscarFuente'){
        $fuente = $_GET['fuente'];
        $resultBusquedaFuente = [];

        $sqlr = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE version = (SELECT MAX(version) FROM ccpet_fuentes_cuipo ) AND codigo_fuente = '$fuente' ";
        $res = mysqli_query($linkbd, $sqlr);//echo $sqlr;
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($resultBusquedaFuente, $row);
        }

        $out['resultBusquedaFuente'] = $resultBusquedaFuente;
    }

    if($action == 'buscarDivipola'){
        $divipola = $_GET['divipola'];
        $resultBusquedaDivipola = [];

        $sqlr = "SELECT nombre FROM ccpet_divipolas WHERE version = (SELECT MAX(version) FROM ccpet_divipolas ) AND codigo = '$divipola'";
        $res = mysqli_query($linkbd, $sqlr);//echo $sqlr;
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($resultBusquedaDivipola, $row);
        }

        $out['resultBusquedaDivipola'] = $resultBusquedaDivipola;
    }

    if($action == 'buscarChip'){
        $chip = $_GET['chip'];
        $resultBusquedaChip = [];

        $sqlr = "SELECT nombre FROM ccpet_chip WHERE version = (SELECT MAX(version) FROM ccpet_chip ) AND codigo = '$chip'";
        $res = mysqli_query($linkbd, $sqlr);//echo $sqlr;
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($resultBusquedaChip, $row);
        }

        $out['resultBusquedaChip'] = $resultBusquedaChip;
    }

    if($action == 'buscarCpc'){
        $codigoCpc = $_GET['codigoCpc'];

        $resultBusquedaCpc = [];

        $rest = substr($codigoCpc, 0, 1);

        if($rest <= 4){
            $sqlr = "SELECT titulo FROM ccpetbienestransportables WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables ) AND grupo = '$codigoCpc'";

        }else{
            $sqlr = "SELECT titulo FROM ccpetservicios WHERE version = (SELECT MAX(version) FROM ccpetservicios ) AND grupo = '$codigoCpc'";
        }

        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($resultBusquedaCpc, $row);
        }


        $out['resultBusquedaCpc'] = $resultBusquedaCpc;
    }



    if($action == 'filtrarCuentas'){

        $keywordCuenta=$_POST['keywordCuenta'];

        $cuentasCcpet = [];
        $inicioCuenta = $_GET['inicioCuenta'];

        $sqlr = "SELECT id, IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) AS codigo, 
                                    IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS nombre, padre, nivel, version,
                                    tipo FROM cuentasccpet WHERE version='$maxVersion' AND codigo LIKE '$inicioCuenta%' AND concat_ws(' ', codigo, nombre) LIKE '%$keywordCuenta%'  ORDER BY id ASC";

        //$sqlr = "SELECT * FROM cuentasccpet WHERE version = $maxVersion AND codigo LIKE '$inicioCuenta%' AND concat_ws(' ', codigo, nombre) LIKE '%$keywordCuenta%' ORDER BY id ASC";//echo $sqlr;
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($cuentasCcpet, $row);
        }

        $out['cuentasCcpet'] = $cuentasCcpet;
    }

    if($action == 'filtrarProyectos'){

        $keywordProyecto = $_POST['keywordProyecto'];

        $proyectosCcpet = [];
        $vigencia = $_GET['vigencia'];
        $sqlr = "SELECT * FROM ccpproyectospresupuesto WHERE vigencia = '$vigencia' AND concat_ws(' ', codigo, nombre) LIKE '%$keywordProyecto%'";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($proyectosCcpet, $row);
        }

        $out['proyectosCcpet'] = $proyectosCcpet;
    }

    if($action == 'cargarFuentes'){

        $fuentes = [];
        $sqlrMaxFuente = "SELECT MAX(version) FROM ccpet_fuentes_cuipo";
        $resMaxFuente = mysqli_query($linkbd, $sqlrMaxFuente);
        $rowMaxFuente = $resMaxFuente instanceof \mysqli_result ? mysqli_fetch_row($resMaxFuente) : null;

        $cuenta = $_GET['cuenta'];
        $tipoGasto = $_GET['tipoGasto'];
        $proyecto = $_GET['proyecto'];
        $programatico = $_GET['programatico'];

        //echo $_GET['programatico'];

        if($tipoGasto != '3'){
            $sql = "SELECT ccp_f.codigo_fuente, ccp_f.nombre FROM ccpet_fuentes_cuipo AS ccp_f, ccpetinicialgastosfun AS ccp_g_i WHERE ccp_f.version = '$rowMaxFuente[0]' AND ccp_f.codigo_fuente =  ccp_g_i.fuente AND ccp_g_i.cuenta = '$cuenta' AND ccp_g_i.valor > 0 GROUP BY ccp_f.codigo_fuente";

        }else{
            $sql = "SELECT ccp_f.codigo_fuente, ccp_f.nombre FROM ccpet_fuentes_cuipo AS ccp_f, ccpproyectospresupuesto AS ccp_g_i, ccpproyectospresupuesto_presupuesto AS cpp_g_i_d WHERE ccp_f.version = '$rowMaxFuente[0]' AND ccp_f.codigo_fuente =  cpp_g_i_d.id_fuente AND ccp_g_i.codigo = '$proyecto' AND (cpp_g_i_d.valorcsf > 0 OR cpp_g_i_d.valorssf > 0) AND cpp_g_i_d.indicador_producto = '$programatico' AND ccp_g_i.id = cpp_g_i_d.codproyecto GROUP BY ccp_f.codigo_fuente";
        }

        //echo $sql;
        $res = mysqli_query($linkbd, $sql);

        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
        {
            array_push($fuentes, $row);
        }

        $sqlrAd = "SELECT ccp_f.codigo_fuente, ccp_f.nombre FROM ccpet_fuentes_cuipo AS ccp_f, ccpet_adiciones AS ccp_ad WHERE ccp_f.version = '$rowMaxFuente[0]' AND ccp_f.codigo_fuente = ccp_ad.fuente AND ccp_ad.cuenta LIKE '%$cuenta%' AND ccp_ad.bpim LIKE '%$proyecto%' AND  ccp_ad.programatico LIKE '%$programatico%' GROUP BY ccp_f.codigo_fuente ";

        $resAd = mysqli_query($linkbd, $sqlrAd);

        while($rowAd = $resAd instanceof \mysqli_result ? mysqli_fetch_row($resAd) : null){
            array_push($fuentes, $rowAd);
        }

        $sqlrCred = "SELECT ccp_f.codigo_fuente, ccp_f.nombre FROM ccpet_fuentes_cuipo AS ccp_f, ccpet_traslados AS ccp_cred WHERE ccp_f.version = '$rowMaxFuente[0]' AND ccp_cred.tipo='C' AND ccp_f.codigo_fuente = ccp_cred.fuente AND ccp_cred.cuenta LIKE '%$cuenta%' AND ccp_cred.bpim LIKE '%$proyecto' AND ccp_cred.programatico LIKE '%$programatico%' GROUP BY ccp_f.codigo_fuente";

        $resCred = mysqli_query($linkbd, $sqlrCred);

        while($rowCred = $resCred instanceof \mysqli_result ? mysqli_fetch_row($resCred) : null){
            array_push($fuentes, $rowCred);
        }

        $out['fuentes'] = $fuentes;

    }

    if($action == 'cargarDivipolas'){

        $divipolas = [];
        $sql = "SELECT codigo, nombre FROM ccpet_divipolas WHERE version = (SELECT MAX(version) FROM ccpet_divipolas )";
        $res = mysqli_query($linkbd, $sql);

        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
        {
            array_push($divipolas, $row);
        }

        $out['divipolas'] = $divipolas;

    }

    if($action == 'cargarChips'){

        $chips = [];
        $sql = "SELECT codigo, nombre FROM ccpet_chip WHERE version = (SELECT MAX(version) FROM ccpet_chip )";
        $res = mysqli_query($linkbd, $sql);

        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
        {
            array_push($chips, $row);
        }

        $out['chips'] = $chips;

    }

    if($action == 'filtrarFuentes'){

        $keywordFuente = $_POST['keywordFuente'];

        $sql = "SELECT codigo_fuente, nombre FROM ccpet_fuentes_cuipo WHERE concat_ws(' ', codigo_fuente, nombre) LIKE '%$keywordFuente%' AND version = (SELECT MAX(version) FROM ccpet_fuentes_cuipo )";
        $res = mysqli_query($linkbd,$sql);

        $fuentes = [];

        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
        {
            array_push($fuentes, $row);
        }

        $out['fuentes'] = $fuentes;

    }

    if($action == 'filtrarDivipolas'){

        $keywordDivipola = $_POST['keywordDivipola'];

        $sql = "SELECT codigo, nombre FROM ccpet_divipolas WHERE concat_ws(' ', codigo, nombre) LIKE '%$keywordDivipola%' AND version = (SELECT MAX(version) FROM ccpet_divipolas )";
        $res = mysqli_query($linkbd,$sql);
        $divipolas = [];

        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
        {
            array_push($divipolas, $row);
        }

        $out['divipolas'] = $divipolas;

    }

    if($action == 'filtrarChips'){

        $keywordChip = $_POST['keywordChip'];

        $sql = "SELECT codigo, nombre FROM ccpet_chip WHERE concat_ws(' ', codigo, nombre) LIKE '%$keywordChip%' AND version = (SELECT MAX(version) FROM ccpet_chip )";
        $res = mysqli_query($linkbd,$sql);
        $chips = [];

        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
        {
            array_push($chips, $row);
        }

        $out['chips'] = $chips;

    }


    //[rubro, fuente, vigencia, tipo_gasto, seccion_presupuestal, medio_pago, vigencia_gasto]
    if($action == 'saldoPorCuenta'){

        $parametros = [
            'rubro' => $_POST['rubro'],
            'fuente' => $_POST['fuente'],
            'vigencia' => $_POST['vigencia'],
            'tipo_gasto' => $_POST['tipo_gasto'],
            'seccion_presupuestal' => $_POST['seccion_presupuestal'],
            'medio_pago' => $_POST['medio_pago'],
            'vigencia_gasto' => $_POST['vigencia_gasto'],

            'codProyecto' => $_POST['codProyecto'],
            'programatico' => $_POST['programatico'],
        ];

        $saldoPorCuenta = 0;

        $saldoPorCuenta = saldoPorRubro($parametros);

        $out['saldoPorCuenta'] = round($saldoPorCuenta, 2);
    }



    if($action == 'guardarCdp'){

        $user = $_SESSION['nickusu'];
        $estado = '';

        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
		$fechaf = $fecha[3]."-".$fecha[2]."-".$fecha[1];


        if($_POST["tipoDeMovimiento"] == '201'){
            $estado = 'S';

            $consecutivo = 0;
            $sqlr = "SELECT MAX(consvigencia) FROM ccpetcdp WHERE vigencia='".$_POST["vigencia"]."' AND tipo_mov='201'";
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

            $_POST["consecutivo"] = $consecutivo;

            $sqlr = "SELECT restriccion_fechas FROM configbasica";
            $resr = mysqli_query($linkbd, $sqlr);
            $rowr = $resr instanceof \mysqli_result ? mysqli_fetch_row($resr) : null;
            $restriccion_fechas = $rowr[0];
            if($restriccion_fechas == 'S'){
                $sqlFechaUltimoCDP = "SELECT MAX(fecha) FROM ccpetcdp WHERE vigencia = '".$_POST["vigencia"]."' AND (estado = 'S' OR estado = 'C') AND tipo_mov = '201'";
                $resFecha = mysqli_query($linkbd, $sqlFechaUltimoCDP);
                $fechaUltimo = ($resFecha instanceof \mysqli_result ? mysqli_fetch_row($resFecha) : null)[0];

                if ($fechaUltimo) {
                    /* $fechaNueva = date_create($_POST["fecha"]);
                    $fechaAnterior = date_create($fechaUltimo); */

                    if ($fechaf < $fechaUltimo) {
                        $out['error'] = "La fecha del nuevo CDP basico no puede ser anterior a la del último CDP basico creado (".$fechaUltimo.")";
                        echo json_encode($out); 
                        return;
                    }
                }
            }

            

            create_auditoria("Crear", $_POST["consecutivo"]);
            

        }else{
            try {
                $resultadoRev = \App\Presupuesto\ReversionCdpRpService::reversarCdp($linkbd, [
                    'vigencia' => $_POST['vigencia'] ?? '',
                    'consecutivo' => $_POST['consecutivo'] ?? 0,
                    'fecha' => $_POST['fecha'] ?? '',
                    'solicita' => $_POST['solicita'] ?? '',
                    'objeto' => $_POST['objeto'] ?? '',
                    'totalCdp' => $_POST['totalCdp'] ?? 0,
                    'tipoDeMovimiento' => $_POST['tipoDeMovimiento'] ?? '',
                    'detallesCdp' => $_POST['detallesCdp'] ?? [],
                    'valorRev' => $_POST['valorRev'] ?? [],
                    'user' => $user,
                ]);

                create_auditoria("Reversar", (int) $resultadoRev['consecutivo']);
                $out['insertaBien'] = true;
                $out['consecutivo'] = $resultadoRev['consecutivo'];
            } catch (\Throwable $e) {
                error_log("Error al reversar CDP basico: " . $e->getMessage());
                $out['error'] = true;
                $out['msg'] = $e->getMessage();
                $out['insertaBien'] = false;
            }

            header("Content-type: application/json");
            echo json_encode($out);
            die();
        }

        

        //verificar si ya existe un cdp con el mismo consecutivo y estado

        $sqlrB = "SELECT * FROM ccpetcdp WHERE consvigencia = '".$_POST["consecutivo"]."' AND vigencia = '".$_POST["vigencia"]."' AND tipo_mov LIKE '4%'";
        $res = mysqli_query($linkbd, $sqlrB);

        if(($res instanceof \mysqli_result ? mysqli_num_rows($res) : null) == 0){
            $sqlr = "INSERT INTO ccpetcdp (
                        vigencia, consvigencia, fecha, valor, estado, solicita, objeto, saldo, tipo_mov, user
                    ) VALUES (
                        '".$_POST["vigencia"]."',
                        '".$_POST["consecutivo"]."',
                        '".$fechaf."',
                        '".$_POST["totalCdp"]."',
                        '$estado',
                        '".$_POST["solicita"]."',
                        '".$_POST["objeto"]."',
                        '".$_POST["totalCdp"]."',
                        '".$_POST["tipoDeMovimiento"]."',
                        '$user'
                    )";
            mysqli_query($linkbd, $sqlr);
        }

        if(count((array) $_POST["detallesCdp"]) > 0){

            for($x = 0; $x < count((array) $_POST["detallesCdp"]); $x++){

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


                $vigencia = $_POST["vigencia"];
                $consecutivo = $_POST["consecutivo"];

                if($estado == 'S'){
                    $rubro = $_POST["detallesCdp"][$x][10];
                    $fuente = $_POST["detallesCdp"][$x][12];
                    $valor = $_POST["detallesCdp"][$x][18];
                    $saldo = $_POST["detallesCdp"][$x][18];
                    $indicador_producto = $_POST["detallesCdp"][$x][8];
                    $medio_pago = $_POST["detallesCdp"][$x][3];
                    $codigo_vigenciag = $_POST["detallesCdp"][$x][4];
                    $bpim = $_POST["detallesCdp"][$x][6];
                    $seccion_presupuestal = $_POST["detallesCdp"][$x][1];
                    $tipo_gasto = $_POST["detallesCdp"][$x][0];
                    $divipola = $_POST["detallesCdp"][$x][16];
                    $chip = $_POST["detallesCdp"][$x][17];
                    $productoservicio = $_POST["detallesCdp"][$x][14];
                }else{
                    $rubro = $_POST["detallesCdp"][$x][3];
                    $fuente = $_POST["detallesCdp"][$x][5];
                    $valor = $_POST["valorRev"][$x];
                    $saldo = $_POST["valorRev"][$x];
                    $indicador_producto = $_POST["detallesCdp"][$x][11];
                    $medio_pago = $_POST["detallesCdp"][$x][12];
                    $codigo_vigenciag = $_POST["detallesCdp"][$x][14];
                    $bpim = $_POST["detallesCdp"][$x][16];
                    $seccion_presupuestal = $_POST["detallesCdp"][$x][17];
                    $tipo_gasto = $_POST["detallesCdp"][$x][18];
                    $divipola = $_POST["detallesCdp"][$x][19];
                    $chip = $_POST["detallesCdp"][$x][20];
                    $productoservicio = $_POST["detallesCdp"][$x][4];
                }




                /* $rubro = $_POST["detallesCdp"][$x][10];
                $bpim = '';

                if($_POST["detallesCdp"][$x][0] == 'Inversion'){
                    $rubro = '2.99';
                    $bpim = $_POST["detallesCdp"][$x][6];
                }else{
                    $rubro = $_POST["detallesCdp"][$x][6];
                } */

                $sqlrD = "INSERT INTO ccpetcdp_detalle(vigencia, consvigencia, cuenta, productoservicio, fuente, valor, estado, saldo, tipo_mov, indicador_producto, medio_pago, codigo_vigenciag, bpim, seccion_presupuestal, tipo_gasto, divipola, chip) VALUES ('".$vigencia."', '".$consecutivo."', '".trim($rubro)."', '".trim($productoservicio)."', '".trim($fuente)."', '".$valor."', '$estado', '".$saldo."', '".$_POST["tipoDeMovimiento"]."', '".trim($indicador_producto)."', '".$medio_pago."', '".$codigo_vigenciag."', '".trim($bpim)."', '".$seccion_presupuestal."', '".$tipo_gasto."', '".$divipola."', '".$chip."')";
                mysqli_query($linkbd, $sqlrD);
            }
            $out['insertaBien'] = true;
        }else{
            $out['insertaBien'] = false;
        }

        $out['consecutivo'] = $_POST["consecutivo"];

    }

    if($action == 'tieneCpc'){

        $cuenta = $_GET['cuenta'];

        $tieneCpc = '';

        $sqlr = "SELECT clasificadores FROM ccpetprogramarclasificadoresgastos WHERE cuenta = '$cuenta'";
        $res = mysqli_query($linkbd,$sqlr);
        $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

        $tieneCpc =  $row[0];

        $out['tieneCpc'] = $tieneCpc;

    }

    function create_auditoria(string $accion, int $consecutivo) {
        $sql_funcion = "SELECT id FROM ccpet_funciones WHERE nombre = 'Cdp'";
        global $linkbd;
        $res = mysqli_query($linkbd, $sql_funcion);
        $row = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null;

        insertAuditoria("ccpet_auditoria","ccpet_funciones_id",$row["id"],$accion,$consecutivo);
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();
