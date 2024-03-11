<?php

	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
    session_start();

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if ($action == "datosIni") {
        $datosClientes = [];

        $sqlClientes = "SELECT id, cod_usuario, cod_catastral, id_tercero, id_estrato, id_barrio FROM srvclientes WHERE estado = 'S' ORDER BY id ASC";
        $resClientes = mysqli_query($linkbd, $sqlClientes);
        while ($rowClientes = mysqli_fetch_assoc($resClientes)) {
            $documento = $nombre = $barrio = $direccion = $estrato = "";
            $valorFactura = $numFactura = 0;
            $datosTemp = [];

            $sqlTercero = "SELECT nombre1, nombre2, apellido1, apellido2, razonsocial, cedulanit FROM terceros WHERE id_tercero = $rowClientes[id_tercero]";
            $resTercero = mysqli_query($linkbd,$sqlTercero);
            $rowTercero = mysqli_fetch_assoc($resTercero);

            if($rowTercero['razonsocial'] == '')
            {
                $nombre = $rowTercero['nombre1']. ' ' .$rowTercero['nombre2']. ' ' .$rowTercero['apellido1']. ' ' .$rowTercero['apellido2'];
            }
            else
            {
                $nombre = $rowTercero['razonsocial'];
            }

            $nombre = Quitar_Espacios($nombre);
            $documento = $rowTercero['cedulanit'];

            $datosTemp[] = $rowClientes['cod_usuario'];
            $datosTemp[] = $documento;
            $datosTemp[] = $nombre;
            $datosTemp[] = $rowClientes['cod_catastral'];
            array_push($datosClientes, $datosTemp);
        }

        $out['datosUsu'] = $datosClientes;
    }

    if ($action == "searchUsu") {
        
        $codUsurio = $_GET['cod'];

        $sqlCliente = "SELECT id, id_barrio, id_estrato FROM srvclientes WHERE cod_usuario = '$codUsuario'";
        $rowCliente = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlCliente));

        $barrio = buscaNombreBarrio($rowCliente['id_barrio']);
        $direccion = encuentraDireccionConIdCliente($rowCliente['id']);
        $estrato = buscarNombreEstrato($rowCliente['id_estrato']);

        $sqlCorteDet = "SELECT MAX(numero_facturacion) AS numFactura, estado_pago FROM srvcortes_detalle WHERE id_cliente = $rowCliente[id]";
        $rowCorteDet = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlCorteDet));

        $numFac = $rowCorteDet['numFactura'];
        $valorFac = consultaValorFactura($numFac);
        $totalFactura = ceil($valorFac / 100) * 100;

        $sql = "SELECT MAX(version) FROM srvcargo_fijo";
        $row = mysqli_fetch_row(mysqli_query($linkbd, $sql));
        
        $versionTarifas = $row[0];

        $valorGeneral = 0;

        $sqlServicios = "SELECT id_servicio, id_estrato, cargo_fijo, consumo FROM srvasignacion_servicio WHERE id_clientes = $rowCliente[id] ORDER BY id_servicio ASC";
        $resServicios = mysqli_query($linkbd, $sqlServicios);
        while ($rowServicios = mysqli_fetch_assoc($resServicios)) {
            
            $valorServicio = 0;

            //Cargo fijo
            if ($rowServicios['cargo_fijo'] == "S") {

                $sqlCargoFijo = "SELECT costo_unidad, subsidio, contribucion, tarifa_medidor FROM srvcargo_fijo WHERE id_servicio = $rowServicios[id_servicio] AND id_estrato = $rowServicios[id_estrato]";
                $rowCargoFijo = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlCargoFijo));

                if ($rowCargoFijo['subsidio'] > 0) {

                    $subsidio = $rowCargoFijo['subsidio'] / 100;
                    $valSub = $rowCargoFijo['costo_unidad'] * $subsidio;
                    $valorServicio += $rowCargoFijo['costo_unidad'] - $valSub;
                }
                else if ($rowCargoFijo['contribucion'] > 0) {
                    $contribucion = $rowCargoFijo['contribucion'] / 100;
                    $valCont = $rowCargoFijo['costo_unidad'] * $contribucion;
                    $valorServicio += $rowCargoFijo['costo_unidad'] + $valCont;
                }
                else {
                    $valorServicio += $rowCargoFijo['costo_unidad'];
                }
            }

            //Consumo
            if ($rowServicios['consumo'] == "S") {

                if ($rowServicios['tarifa_medidor'] == "S") {

                }
                else if ($rowServicios['tarifa_medidor'] == "N") {
                    
                }
            }
        }
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();