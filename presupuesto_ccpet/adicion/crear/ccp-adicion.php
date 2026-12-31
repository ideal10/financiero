<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    $URL_BBDD = true;
	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    //require '../../../vue/presupuesto_ccp/funcionesccp.inc.php';
    require_once '../../../vue/presupuesto_ccp/funcionesccp.inc.php';
    require '../../../funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");


    $out = ['error' => false];

    $maxVersion = ultimaVersionGastosCCPET();
    $maxVersionIngresos = ultimaVersionIngresosCCPET();

    function selectClasificadores(){
        $linkbd = conectar_v7();
	    $linkbd -> set_charset("utf8");
        $sql = "SELECT * FROM ccpet_catalogo_superavit";
        $request = ($legacyQueryResult = mysqli_query($linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
        return $request;
    }
    function selectClasificadoresProgramados(){
        $linkbd = conectar_v7();
	    $linkbd -> set_charset("utf8");
        $sql = "SELECT * FROM ccpetprogramarclasificadores WHERE clasificadores = 5";
        $request = ($legacyQueryResult = mysqli_query($linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
        return $request;
    }
    function selectOrden(){
        $linkbd = conectar_v7();
	    $linkbd -> set_charset("utf8");
        $sql="SELECT orden FROM ccpet_parametros";
        $request = (($legacyQueryResult = mysqli_query($linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['orden'];
        return $request;
    }
    function selectProgramas(){
        $linkbd = conectar_v7();
	    $linkbd -> set_charset("utf8");
        $sql = "SELECT codigo, nombre FROM ccpetprogramas";
        $request = ($legacyQueryResult = mysqli_query($linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
        return $request;
    }

    function tipoEntidad(){
        $linkbd = conectar_v7();
        $linkbd -> set_charset("utf8");
        $sql = "SELECT orden FROM configbasica WHERE estado = 'S'";
        $request = (($legacyQueryResult = mysqli_query($linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['orden'];
        return $request;
    }
    function selectSectores(){
        $linkbd = conectar_v7();
	    $linkbd -> set_charset("utf8");
        $sql = "SELECT codigo, nombre FROM ccpetsectores";
        $request = ($legacyQueryResult = mysqli_query($linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
        return $request;
    }

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }
    if(isset($_POST['action']) && $_POST['action'] == "get"){
        $arrData = [
            "sectores"=>selectSectores(),
            "programas"=>selectProgramas(),
            "orden"=>selectOrden(),
            "clasificadores"=>selectClasificadores(),
            "clasificadores_programados"=>selectClasificadoresProgramados(),
            "tipo_entidad"=>tipoEntidad()
        ];
        $out['data'] = $arrData;
    }
    if($action == 'cargarDet'){

        $detallesAd = [];
        $totalIng = 0;
        $totalGastos = 0;

        for($x = 0; $x < count((array) $_POST["basesApp"]); $x++){

            $partConectBase = explode(",", $_POST["basesApp"][$x][0]);
            $base = $partConectBase[0];
            $usuarioBase = $partConectBase[1];
            $unidad = $partConectBase[2];
            $nombre = $partConectBase[3];
            $tipo = $partConectBase[4];
            $id = $partConectBase[5];

            $linkmulti = conectar_Multi($base, $usuarioBase);
	        $linkmulti -> set_charset("utf8");

            $sqlr = "SELECT tipo_cuenta, tipo_gasto, seccion_presupuestal, medio_pago, codigo_vigenciag, bpim, programatico, cuenta, fuente, valor,clasificador, area  FROM ccpet_adiciones WHERE  id_acuerdo = '".$_GET['idAcuerdo']."'";
            $res = mysqli_query($linkmulti, $sqlr);
            while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
                $detallesAgregar = [];
                array_push($detallesAgregar, $row[0]);
                array_push($detallesAgregar, $row[1]);
                array_push($detallesAgregar, $row[2]);

                $sqlrSec = "SELECT nombre FROM pptoseccion_presupuestal WHERE  id_seccion_presupuestal = '$row[2]'";
                $resSec = mysqli_query($linkmulti, $sqlrSec);
                $rowSec = $resSec instanceof \mysqli_result ? mysqli_fetch_row($resSec) : null;

                array_push($detallesAgregar, $rowSec[0]);
                array_push($detallesAgregar, $row[3]);
                array_push($detallesAgregar, $row[4]);

                $sqlrVig = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE  codigo = '$row[4]'";
                $resVig = mysqli_query($linkbd, $sqlrVig);
                $rowVig = $resVig instanceof \mysqli_result ? mysqli_fetch_row($resVig) : null;

                array_push($detallesAgregar, $rowVig[0]);

                array_push($detallesAgregar, $row[5]);

                $sqlrProyecto = "SELECT nombre FROM ccpproyectospresupuesto WHERE  codigo = '$row[5]'";
                $resProyecto = mysqli_query($linkbd, $sqlrProyecto);
                $rowProyecto = $resProyecto instanceof \mysqli_result ? mysqli_fetch_row($resProyecto) : null;

                array_push($detallesAgregar, $rowProyecto[0]);

                array_push($detallesAgregar, $row[6]);

                $sqlrProgramatico = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$row[6]'";
                $resProgramatico = mysqli_query($linkbd, $sqlrProgramatico);
                $rowProgramatico = $resProgramatico instanceof \mysqli_result ? mysqli_fetch_row($resProgramatico) : null;

                array_push($detallesAgregar, $rowProgramatico[0]);

                array_push($detallesAgregar, $row[7]);

                if($row[0] == 'I'){

                    //$sqlrIng = "SELECT nombre, tipo FROM cuentasingresosccpet WHERE version = $maxVersionIngresos AND codigo = '$row[7]' ORDER BY id ASC";
                    $sqlrIng = "
                        SELECT 
                        IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar)) AS nombreP, 
                        t1.tipo
                        FROM cuentasingresosccpet t1
                        WHERE t1.version = $maxVersionIngresos
                        AND t1.codigo = '$row[7]'
                        ORDER BY t1.id ASC
                    ";
                    $resIng = mysqli_query($linkbd, $sqlrIng);//echo $sqlr;
                    $rowIng = $resIng instanceof \mysqli_result ? mysqli_fetch_row($resIng) : null;

                    array_push($detallesAgregar, $rowIng[0]);

                }else{

                    $sqlrGastos = "SELECT  IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS nombre, 
                                    tipo FROM cuentasccpet WHERE version='$maxVersion' AND codigo LIKE '$row[7]%' ORDER BY id ASC";
                    //$sqlrGastos = "SELECT nombre, tipo FROM cuentasccpet WHERE version = $maxVersion AND codigo = '$row[7]' ORDER BY id ASC";
                    $resGastos = mysqli_query($linkbd, $sqlrGastos);
                    $rowGastos = $resGastos instanceof \mysqli_result ? mysqli_fetch_row($resGastos) : null;
                    array_push($detallesAgregar, $rowGastos[0]);

                }

                array_push($detallesAgregar, $row[8]);

                $sqlrMaxFuente = "SELECT MAX(version) FROM ccpet_fuentes_cuipo";
                $resMaxFuente = mysqli_query($linkbd, $sqlrMaxFuente);
                $rowMaxFuente = $resMaxFuente instanceof \mysqli_result ? mysqli_fetch_row($resMaxFuente) : null;
                //echo $_GET['programatico'];

                $sqlFuente = "SELECT ccp_f.nombre FROM ccpet_fuentes_cuipo AS ccp_f WHERE ccp_f.version = '$rowMaxFuente[0]' AND ccp_f.codigo_fuente='$row[8]' AND  LENGTH(ccp_f.codigo_fuente) > 6";
                $resFuente = mysqli_query($linkbd, $sqlFuente);
                $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;

                array_push($detallesAgregar, $rowFuente[0]);

                if($row[0] == 'I'){
                    array_push($detallesAgregar, $row[9]);
                    array_push($detallesAgregar, 0);
                    $totalIng+=$row[9];

                }else{
                    array_push($detallesAgregar, 0);
                    array_push($detallesAgregar, $row[9]);
                    $totalGastos+=$row[9];
                }

                array_push($detallesAgregar, $id);
                array_push($detallesAgregar, $unidad);
                array_push($detallesAgregar, $nombre);
                array_push($detallesAgregar, $base);
                array_push($detallesAgregar, $tipo);
                array_push($detallesAgregar, $usuarioBase);
                if($row[10]!= ""){
                    $sql = "SELECT nombre FROM ccpet_catalogo_superavit  WHERE codigo = '$row[10]'";
                    $request = (($legacyQueryResult = mysqli_query($linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['nombre'];
                    array_push($detallesAgregar, $row[10]);
                    array_push($detallesAgregar, $request);
                }else{
                    array_push($detallesAgregar, "");
                    array_push($detallesAgregar, "");
                }
                array_push($detallesAgregar, $row[11]);
                array_push($detallesAd, $detallesAgregar);

            }
        }

        $out['detallesAd'] = $detallesAd;
        $out['totalIng'] = $totalIng;
        $out['totalGastos'] = $totalGastos;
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

    if($action == 'unidades'){
        $uniEjecutoras = [];
        foreach (\App\TenantNetwork::members(['in_cuipo_report' => true]) as $unidad) {
            array_push($uniEjecutoras, [(string) $unidad['id'], $unidad['codigo'], $unidad['base'], $unidad['nombre'], $unidad['tipo'], $unidad['unirreporte'], $unidad['usuario'], $unidad['cuipo'], $unidad['contabilidad']]);
        }
        $out['uniEjecutoras'] = $uniEjecutoras;
    }

    if($action == 'filtrarCuentas'){

        $keywordCuenta=$_POST['keywordCuenta'];

        $cuentasCcpet = [];
        $inicioCuenta = $_GET['inicioCuenta'];

        $sqlr = "SELECT id, IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) AS codigo, 
                                    IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS nombre, padre, nivel, version, 
                                    tipo FROM cuentasccpet WHERE version='$maxVersion' AND codigo LIKE '$inicioCuenta%' AND concat_ws(' ', codigo, nombre) LIKE '%$keywordCuenta%' ORDER BY id ASC";

        //$sqlr = "SELECT * FROM cuentasccpet WHERE version = $maxVersion AND codigo LIKE '$inicioCuenta%' AND concat_ws(' ', codigo, nombre) LIKE '%$keywordCuenta%' ORDER BY id ASC";//echo $sqlr;
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($cuentasCcpet, $row);
        }

        $out['cuentasCcpet'] = $cuentasCcpet;
    }

    if($action == 'cargarCuentasIng'){
        $cuentasCcpet = [];
        //$sqlr = "SELECT * FROM cuentasingresosccpet WHERE version = $maxVersionIngresos ORDER BY id ASC";

        $dependencia = $_GET['dependencia'];

        $sqlr = "SELECT 
        t1.id,
        IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar)) AS codigoP, 
        IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar)) AS nombreP, 
        t1.padre, t1.nivel, t1.version, t1.tipo
        FROM cuentasingresosccpet t1
        WHERE t1.version = $maxVersionIngresos
        AND (t1.codigo_auxiliar IS NULL OR t1.dependencia = '$dependencia')
        ORDER BY codigoP ASC";

        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($cuentasCcpet, $row);
        }
        $out['cuentasCcpet'] = $cuentasCcpet;

    }

    if($action == 'actosAdm'){
        $actosAdm = [];
        $sqlr = "SELECT * FROM ccpetacuerdos WHERE estado='S' AND vigencia='".$_GET['vig']."' AND tipo<>'I' AND valoradicion > 0";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($actosAdm, $row);
        }

        $out['actosAdm'] = $actosAdm;
    }



    if($action == 'filtrarCuentasIngreso'){

        $keywordCuenta=$_POST['keywordCuenta'];

        $cuentasCcpet = [];

        $dependencia = $_GET['dependencia'];

        //$sqlr = "SELECT * FROM cuentasingresosccpet WHERE version = $maxVersionIngresos AND codigo LIKE '$inicioCuenta%' AND concat_ws(' ', codigo, nombre) LIKE '%$keywordCuenta%' ORDER BY id ASC";//echo $sqlr;
        $sqlr = "
            SELECT 
            t1.id,
            IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar)) AS codigoP, 
            IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar)) AS nombreP, 
            t1.padre, t1.nivel, t1.version, t1.tipo
            FROM cuentasingresosccpet t1
            WHERE t1.version = $maxVersionIngresos
            AND (t1.codigo_auxiliar IS NULL OR t1.dependencia = '$dependencia')
            AND t1.codigo LIKE '$_GET[inicioCuenta]%'
            AND CONCAT_WS(' ',
                IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar)),
                IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar))
            ) LIKE '%$keywordCuenta%'
            ORDER BY codigoP ASC
        ";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($cuentasCcpet, $row);
        }

        $out['cuentasCcpet'] = $cuentasCcpet;
    }

    if($action == 'filtrarCuentas'){
        $keywordCuenta=$_POST['keywordCuenta'];
        $cuentasCcpet = [];
        $inicioCuenta = $_GET['inicioCuenta'];

        $sqlr = "SELECT id, IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) AS codigo, 
                                    IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS nombre, padre, nivel, version, 
                                    tipo FROM cuentasccpet WHERE version='$maxVersion' AND codigo LIKE '$inicioCuenta%' AND concat_ws(' ', codigo, nombre) LIKE '%$keywordCuenta%' ORDER BY id ASC";

        //$sqlr = "SELECT * FROM cuentasccpet WHERE version = $maxVersion AND codigo LIKE '$inicioCuenta%' AND concat_ws(' ', codigo, nombre) LIKE '%$keywordCuenta%' ORDER BY id ASC";//echo $sqlr;
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($cuentasCcpet, $row);
        }

        $out['cuentasCcpet'] = $cuentasCcpet;
    }

    if($action == 'buscarCuentaIngreso'){
        $cuenta = $_GET['cuenta'];
        $resultBusquedaCuenta = [];

        $dependencia = $_GET['dependencia'];

        //$sqlr = "SELECT nombre, tipo FROM cuentasingresosccpet WHERE version = $maxVersionIngresos AND codigo = '$cuenta' ORDER BY id ASC";
        $sqlr = "
            SELECT 
            IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar)) AS codigoP, 
            IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar)) AS nombreP, 
            t1.padre, t1.nivel, t1.version, t1.tipo
            FROM cuentasingresosccpet t1
            WHERE t1.version = $maxVersionIngresos
            AND (t1.codigo_auxiliar IS NULL OR t1.dependencia = '$dependencia')
            AND IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar)) = '$cuenta'
            ORDER BY codigoP ASC
        ";
        $res = mysqli_query($linkbd, $sqlr);//echo $sqlr;
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($resultBusquedaCuenta, $row);
        }

        $out['resultBusquedaCuenta'] = $resultBusquedaCuenta;

    }

    if($action == 'buscarCuenta'){
        $cuenta = $_GET['cuenta'];
        $resultBusquedaCuenta = [];

        $sqlr = "SELECT  IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS nombre, 
                                    tipo FROM cuentasccpet WHERE version='$maxVersion' AND codigo = '$cuenta' ORDER BY id ASC";

        //$sqlr = "SELECT nombre, tipo FROM cuentasccpet WHERE version = $maxVersion AND codigo = '$cuenta' ORDER BY id ASC";
        $res = mysqli_query($linkbd, $sqlr);//echo $sqlr;
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($resultBusquedaCuenta, $row);
        }

        $out['resultBusquedaCuenta'] = $resultBusquedaCuenta;

    }



    if($action == 'cargarFuentes'){

        $fuentes = [];
        $sqlrMaxFuente = "SELECT MAX(version) FROM ccpet_fuentes_cuipo";
        $resMaxFuente = mysqli_query($linkbd, $sqlrMaxFuente);
        $rowMaxFuente = $resMaxFuente instanceof \mysqli_result ? mysqli_fetch_row($resMaxFuente) : null;
        //echo $_GET['programatico'];

        $sql = "SELECT ccp_f.codigo_fuente, ccp_f.nombre FROM ccpet_fuentes_cuipo AS ccp_f WHERE ccp_f.version = '$rowMaxFuente[0]' AND  LENGTH(ccp_f.codigo_fuente) > 6";
        $res = mysqli_query($linkbd, $sql);

        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
        {
            array_push($fuentes, $row);
        }

        $out['fuentes'] = $fuentes;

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

    if($action == 'guardarAd'){

        $bases = [];

        for($x = 0; $x < count((array) $_POST["basesApp"]); $x++){

            $partConectBase = explode(",", $_POST["basesApp"][$x][0]);
            $base = $partConectBase[0];
            $usuarioBase = $partConectBase[1];

            $linkmulti = conectar_Multi($base, $usuarioBase);
	        $linkmulti -> set_charset("utf8");

            $bases[$base] = $linkmulti;

            $sqlr = "DELETE FROM ccpet_adiciones WHERE id_acuerdo = '".$_POST['acto_administrativo']."'";
            mysqli_query($linkmulti, $sqlr);
        }

        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
		$fechaf = $fecha[3]."-".$fecha[2]."-".$fecha[1];

        $vigencia = '';
        $id_acuerdo = '';
        $estado = '';

        $vigencia = $_POST["vigencia"];
        $id_acuerdo = $_POST["acto_administrativo"];
        $estado = 'S';
        for($x = 0; $x < count((array) $_POST["detallesAd"]); $x++){

            $tipo_cuenta = '';
            $tipo_gasto = '';
            $seccion_presupuestal = '';
            $medio_pago = '';
            $codigo_vigenciag = '';
            $bpim = '';
            $programatico = '';
            $cuenta = '';
            $fuente = '';
            $valor = '';



            $tipo_cuenta = $_POST["detallesAd"][$x][0];
            $tipo_gasto = $_POST["detallesAd"][$x][1];
            $seccion_presupuestal = $_POST["detallesAd"][$x][2];
            $medio_pago = $_POST["detallesAd"][$x][4];
            $codigo_vigenciag = $_POST["detallesAd"][$x][5];
            $bpim = $_POST["detallesAd"][$x][7];
            $programatico = $_POST["detallesAd"][$x][9];
            $cuenta = $_POST["detallesAd"][$x][11];
            $fuente = $_POST["detallesAd"][$x][13];
            if($tipo_cuenta == 'I'){
                $valor = $_POST["detallesAd"][$x][15];
            }else{
                $valor = $_POST["detallesAd"][$x][16];
            }

            $base = $bases[$_POST["detallesAd"][$x][20]];
            $usuario = $_POST["detallesAd"][$x][22];

            $origen = $_POST["detallesAd"][$x][21];
            $clasificador = $_POST['detallesAd'][$x][23];

            $area = $_POST['detallesAd'][$x][25] == "-1" ? '' : $_POST['detallesAd'][$x][25];



            $sqlrD = "INSERT INTO ccpet_adiciones(vigencia, id_acuerdo, fecha, tipo_cuenta, tipo_gasto, seccion_presupuestal, medio_pago,
            codigo_vigenciag, bpim, programatico, cuenta, fuente, valor, estado, origen,clasificador, area)
            VALUES ('".$vigencia."', '".$id_acuerdo."', '".$fechaf."', '".$tipo_cuenta."', '".$tipo_gasto."', '".$seccion_presupuestal."',
            '".$medio_pago."', '$codigo_vigenciag', '".trim($bpim)."', '".trim($programatico)."', '".trim($cuenta)."', '".trim($fuente)."', '
            ".$valor."', '".$estado."', '".$origen."','".$clasificador."', '".$area."')";
            mysqli_query($base, $sqlrD);

        }
        //echo $_POST["finalizar"]."hola";
        if($_POST["finalizar"]){
            $sqlr = "UPDATE ccpetacuerdos SET estado = 'F' WHERE id_acuerdo = '$_POST[acto_administrativo]'";
            mysqli_query($linkbd, $sqlr);
        }

        $out['insertaBien'] = true;

    }


    header("Content-type: application/json");
    echo json_encode($out);
    die();
