<?php

use Illuminate\Support\Arr;

	require_once '../../comun.inc';
    require '../../funciones.inc';
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if ($action == "datosIniciales") {

        $usuarios = array(

        );

        $sqlClientes = "SELECT id, cod_usuario, id_tercero, cod_catastral, id_barrio, id_estrato FROM srvclientes WHERE estado = 'S' ORDER BY id ASC";
        $resClientes = mysqli_query($linkbd, $sqlClientes);
        while ($rowClientes = ($resClientes ? mysqli_fetch_assoc($resClientes) : null)) {
            
            $datosTemp = [];
            $nombreSuscriptor = "";

            //Datos tercero
            $sqlTercero = "SELECT persona, nombre1, nombre2, apellido1, apellido2, razonsocial, cedulanit FROM terceros WHERE id_tercero = '$rowClientes[id_tercero]'";
            $rowTercero = (($__q = mysqli_query($linkbd, $sqlTercero)) ? mysqli_fetch_assoc($__q) : null);

            if ($rowTercero['persona'] == 1) {

                $nombreSuscriptor = $rowTercero['razonsocial'];
            }
            else if ($rowTercero['persona'] == 2) {
                
                $nombreSuscriptor = $rowTercero['nombre1'] . " " . $rowTercero['nombre2'] . " " . $rowTercero['apellido1'] . " " . $rowTercero['apellido2'];
            }

            //Dirección
            $sqlDireccion = "SELECT direccion FROM srvdireccion_cliente WHERE id_cliente = $rowClientes[id]";
            $rowDireccion = (($__q = mysqli_query($linkbd, $sqlDireccion)) ? mysqli_fetch_assoc($__q) : null);

            //Barrio
            $sqlBarrio = "SELECT nombre FROM srvbarrios WHERE id = $rowClientes[id_barrio]";
            $rowBarrio = (($__q = mysqli_query($linkbd, $sqlBarrio)) ? mysqli_fetch_assoc($__q) : null);

            //Estrato
            $sqlEstrato = "SELECT descripcion FROM srvestratos WHERE id = $rowClientes[id_estrato]";
            $rowEstrato = (($__q = mysqli_query($linkbd, $sqlEstrato)) ? mysqli_fetch_assoc($__q) : null);

            //Servicios prestados
            $sql_acueducto = "SELECT COUNT(*) AS total_row FROM srvasignacion_servicio WHERE id_clientes = $rowClientes[id] AND id_servicio = 1 AND (cargo_fijo = 'S' OR consumo = 'S')";
            $row_acueducto = (($__q = mysqli_query($linkbd, $sql_acueducto)) ? mysqli_fetch_assoc($__q) : null);

            $sql_alcantarillado = "SELECT COUNT(*) AS total_row FROM srvasignacion_servicio WHERE id_clientes = $rowClientes[id] AND id_servicio = 2 AND (cargo_fijo = 'S' OR consumo = 'S')";
            $row_alcantarillado = (($__q = mysqli_query($linkbd, $sql_alcantarillado)) ? mysqli_fetch_assoc($__q) : null);

            $sql_aseo = "SELECT COUNT(*) AS total_row FROM srvasignacion_servicio WHERE id_clientes = $rowClientes[id] AND id_servicio = 3 AND (cargo_fijo = 'S' OR consumo = 'S')";
            $row_aseo = (($__q = mysqli_query($linkbd, $sql_aseo)) ? mysqli_fetch_assoc($__q) : null);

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