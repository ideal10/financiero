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

    $out = ['error' => false];

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if ($action == "datosIniciales") {

        $usuarios = [

        ];

        $sqlClientes = "SELECT id, cod_usuario, id_tercero, cod_catastral, id_barrio, id_estrato FROM srvclientes WHERE estado = 'S' ORDER BY id ASC";
        $resClientes = mysqli_query($linkbd, $sqlClientes);
        while ($rowClientes = $resClientes instanceof \mysqli_result ? mysqli_fetch_assoc($resClientes) : null) {
            
            $datosTemp = [];
            $nombreSuscriptor = "";

            //Datos tercero
            $sqlTercero = "SELECT persona, nombre1, nombre2, apellido1, apellido2, razonsocial, cedulanit FROM terceros WHERE id_tercero = '$rowClientes[id_tercero]'";
            $rowTercero = ($legacyQueryResult = mysqli_query($linkbd, $sqlTercero)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            if ($rowTercero['persona'] == 1) {

                $nombreSuscriptor = $rowTercero['razonsocial'];
            }
            else if ($rowTercero['persona'] == 2) {
                
                $nombreSuscriptor = $rowTercero['nombre1'] . " " . $rowTercero['nombre2'] . " " . $rowTercero['apellido1'] . " " . $rowTercero['apellido2'];
            }

            //Dirección
            $sqlDireccion = "SELECT direccion FROM srvdireccion_cliente WHERE id_cliente = $rowClientes[id]";
            $rowDireccion = ($legacyQueryResult = mysqli_query($linkbd, $sqlDireccion)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            //Barrio
            $sqlBarrio = "SELECT nombre FROM srvbarrios WHERE id = $rowClientes[id_barrio]";
            $rowBarrio = ($legacyQueryResult = mysqli_query($linkbd, $sqlBarrio)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            //Estrato
            $sqlEstrato = "SELECT descripcion FROM srvestratos WHERE id = $rowClientes[id_estrato]";
            $rowEstrato = ($legacyQueryResult = mysqli_query($linkbd, $sqlEstrato)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            //Servicios prestados
            $sql_acueducto = "SELECT COUNT(*) AS total_row FROM srvasignacion_servicio WHERE id_clientes = $rowClientes[id] AND id_servicio = 1 AND (cargo_fijo = 'S' OR consumo = 'S')";
            $row_acueducto = ($legacyQueryResult = mysqli_query($linkbd, $sql_acueducto)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            $sql_alcantarillado = "SELECT COUNT(*) AS total_row FROM srvasignacion_servicio WHERE id_clientes = $rowClientes[id] AND id_servicio = 2 AND (cargo_fijo = 'S' OR consumo = 'S')";
            $row_alcantarillado = ($legacyQueryResult = mysqli_query($linkbd, $sql_alcantarillado)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            $sql_aseo = "SELECT COUNT(*) AS total_row FROM srvasignacion_servicio WHERE id_clientes = $rowClientes[id] AND id_servicio = 3 AND (cargo_fijo = 'S' OR consumo = 'S')";
            $row_aseo = ($legacyQueryResult = mysqli_query($linkbd, $sql_aseo)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            $ac = $row_acueducto["total_row"] > 0 ? "Activo" : "No activo";
            $alc = $row_alcantarillado["total_row"] > 0 ? "Activo" : "No activo";
            $aseo = $row_aseo["total_row"] > 0 ? "Activo" : "No activo";

            $datosTemp['Codigo'] = $rowClientes['cod_usuario'];
            $datosTemp['Documento'] = $rowTercero['cedulanit'];
            $datosTemp['Catastral'] = $rowClientes['cod_catastral'];
            $datosTemp['Nombre'] = $nombreSuscriptor;
            $datosTemp['Direccion'] = $rowDireccion['direccion'];
            $datosTemp['Barrio'] = $rowBarrio['nombre'];
            $datosTemp['Estrato'] = $rowEstrato['descripcion'];
            $datosTemp['Acueducto'] = $ac;
            $datosTemp['Alcantarillado'] = $alc;
            $datosTemp['Aseo'] = $aseo;
    
            array_push($usuarios, $datosTemp);
        }

        $out['usuarios'] = $usuarios;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();