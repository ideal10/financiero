<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();

    require_once '../../comun.inc';
    require '../../funciones.inc';
 
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $maxVersion = ultimaVersionIngresosCCPET();

    $out = ['error' => false];

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }
    
    if($action == 'show'){

        $cuentasIngresosSeleccionadas = [];
        $accounts = [];
        $codigosAux = [];

        $vigencia = $_POST['vigencia'];

        $dependencia = $_GET['dependencia'];
    
        /* $sqlrAccounts = "SELECT 
            IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) AS codigo, 
            IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS nombre, 
            tipo, 
            nivel, 
            codigo_auxiliar, 
            nombre_auxiliar  
        FROM cuentasingresosccpet
        WHERE  version = $maxVersion order by codigo"; */
        $sqlrAccounts = "SELECT 
                            CASE 
                                WHEN codigo_auxiliar IS NULL OR codigo_auxiliar = '' THEN codigo 
                                ELSE CONCAT(codigo, '-', codigo_auxiliar) 
                            END AS codigo, 
                            CASE 
                                WHEN codigo_auxiliar IS NULL OR codigo_auxiliar = '' THEN nombre 
                                ELSE CONCAT(nombre, ' - ', nombre_auxiliar) 
                            END AS nombre, 
                            tipo, 
                            nivel, 
                            codigo_auxiliar, 
                            nombre_auxiliar,
                            dependencia
                        FROM cuentasingresosccpet
                        WHERE version = $maxVersion 
                        AND (
                                codigo_auxiliar IS NULL 
                                OR dependencia = '$dependencia'
                            )
                        ORDER BY codigo;";
        $respAccounts = mysqli_query($linkbd, $sqlrAccounts);
        while($rowAccounts = $respAccounts instanceof \mysqli_result ? mysqli_fetch_row($respAccounts) : null){
            array_push($accounts, $rowAccounts);
        }

        $sqlrSel = "SELECT codigo, nombre, tipo, nivel FROM cuentasingresosccpetseleccionadas";
        $respSel = mysqli_query($linkbd, $sqlrSel);
        while($rowSel = $respSel instanceof \mysqli_result ? mysqli_fetch_row($respSel) : null){
            array_push($cuentasIngresosSeleccionadas, $rowSel);
        }

        $out['cuentasIngresosSeleccionadas'] = $cuentasIngresosSeleccionadas;
        $out['accounts'] = $accounts;
        $out['codigosAux'] = $codigosAux;

    }

    if($action == 'guardarRubros'){

        $user = $_SESSION['nickusu'];

        $sql = "DELETE FROM cuentasingresosccpetseleccionadas";
        $res = mysqli_query($linkbd, $sql);

        for($x = 0; $x < count((array) $_POST["detallesAd"]); $x++){
            $rubro = '';
            $nombre = '';
            $tipo = '';

            $rubro = $_POST["detallesAd"][$x][0];
            $nombre = $_POST["detallesAd"][$x][1];
            $tipo = $_POST["detallesAd"][$x][2];
            $nivel = $_POST["detallesAd"][$x][3];

            $sql = "INSERT INTO cuentasingresosccpetseleccionadas(codigo, nombre, tipo, nivel, user) VALUES ('$rubro', '$nombre','$tipo', '$nivel', '$user')";
            $res = mysqli_query($linkbd, $sql);
        }

        $out['insertaBien'] = true;

    }

    if($action == 'guardarAuxiliares'){
        $user = $_SESSION['nickusu'];

        $rubroSel = $_POST['rubroSel'];
        

        $sql = "DELETE FROM cuentasingresosccpet WHERE codigo_auxiliar IS NOT NULL AND version = $maxVersion AND codigo = '$rubroSel' AND codigo_auxiliar != '' AND dependencia = '$_POST[dependencia]'";
        $res = mysqli_query($linkbd, $sql);

        for($x = 0; $x < count((array) $_POST["detallesAd"]); $x++){
            $rubro = '';
            $nombre = '';
            $tipo = '';
            $nivel = '';
            $codigo_auxiliar = ''; 
            $nombre_auxiliar = '';

            $rubro = explode('-', $_POST["detallesAd"][$x][0])[0];
            $nombre = $_POST["detallesAd"][$x][1];
            $tipo = $_POST["detallesAd"][$x][2];
            $nivel = $_POST["detallesAd"][$x][3];
            $codigo_auxiliar = $_POST["detallesAd"][$x][4];
            $nombre_auxiliar = $_POST["detallesAd"][$x][5];

            if($codigo_auxiliar !== ''){
                $dependencia = $_POST['dependencia'];
            }else{
                $dependencia = '';
            }

            $sqlrSelect = "SELECT padre, municipio, departamento, nivel, nombre FROM cuentasingresosccpet WHERE codigo = '$rubro' AND version = $maxVersion limit 1";
            $respSelect = mysqli_query($linkbd, $sqlrSelect);
            $rowSelect = $respSelect instanceof \mysqli_result ? mysqli_fetch_row($respSelect) : null;

            $sql = "INSERT INTO cuentasingresosccpet(codigo, nombre, padre, nivel, version, tipo, municipio, departamento, codigo_auxiliar, nombre_auxiliar, dependencia) VALUES ('$rubro', '$rowSelect[4]', '$rowSelect[0]', '$rowSelect[3]', $maxVersion, '$tipo', '$rowSelect[1]', '$rowSelect[2]', '$codigo_auxiliar', '$nombre_auxiliar', '$dependencia')";
            $res = mysqli_query($linkbd, $sql);
        }

        $out['insertaBien'] = true;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();