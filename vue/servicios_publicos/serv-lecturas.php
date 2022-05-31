<?php

    require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../funcionesSP.inc.php';

    $linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if($action == 'show')
    {
        //Corte 
        $siguienteCorte = '';
        $siguienteCorte = siguienteCorte();
        
        if ($siguienteCorte < 10)
        {
            $siguienteCorte = '0'.$siguienteCorte;
        }
        
        $out['corte'] = $siguienteCorte;


        //servicios

        $listadoServicios = array();

        $sqlServicios = "SELECT id, upper(nombre) FROM srvservicios WHERE estado = 'S'";
        $resServicios = mysqli_query($linkbd,$sqlServicios);
        while($rowServicios = mysqli_fetch_row($resServicios))
        {
            array_push($listadoServicios,$rowServicios);
        }

        $out['listadoServicios'] = $listadoServicios;


        //rutas

        $rutas = array();

        $sqlRutas = "SELECT id, nombre FROM srvrutas WHERE estado = 'S'";
        $resRutas = mysqli_query($linkbd,$sqlRutas);
        while($rowRutas = mysqli_fetch_row($resRutas))
        {
            array_push($rutas, $rowRutas);
        }

        $out['rutas'] = $rutas;
    }

    if ($action == 'listausuarios')
    {
        $idServicio = $_GET['servicio'];
        $idRuta = $_GET['ruta'];
        $corteActual = $_GET['corte'];
        $datosUsuarios = array();
        
        $sqlServicio = "SELECT S.id_clientes, C.cod_usuario, C.codigo_ruta, S.id_medidor, C.id_tercero, DC.direccion FROM srvasignacion_servicio AS S INNER JOIN srvclientes AS C ON S.id_clientes = C.id INNER JOIN srvdireccion_cliente AS DC ON S.id_clientes = DC.id_cliente WHERE S.id_servicio = $idServicio AND S.consumo = 'S' AND S.estado = 'S' AND C.id_ruta = $idRuta";
        $resServicio = mysqli_query($linkbd, $sqlServicio);
        while ($rowServicio = mysqli_fetch_assoc($resServicio)) {

            $datos = array();

            $sqlTercero = "SELECT nombre1, nombre2, apellido1, apellido2, razonsocial FROM terceros WHERE id_tercero = $rowServicio[id_tercero]";
            $resTercero = mysqli_query($linkbd,$sqlTercero);
            $rowTercero = mysqli_fetch_assoc($resTercero);

            if($rowTercero['razonsocial'] == '') {
                $nombre = $rowTercero['nombre1']. ' ' .$rowTercero['nombre2']. ' ' .$rowTercero['apellido1']. ' ' .$rowTercero['apellido2'];
            } else {
                $nombre = $rowTercero['razonsocial'];
            }

            $nombre = Quitar_Espacios($nombre);

            $sqlLecturaAnt = "SELECT L.lectura_medidor, L.observacion, TN.descripcion FROM srvlectura AS L INNER JOIN srv_tipo_observacion AS TN ON L.observacion = TN.codigo_observacion WHERE L.id_cliente = $rowServicio[id_clientes] AND L.id_servicio = $idServicio AND L.corte = $corteActual-1 AND L.estado = 'S'";
            $rowLecturaAnt = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlLecturaAnt));
            
            $novedadAnt = $rowLecturaAnt['observacion']." - ".$rowLecturaAnt['descripcion'];

            $sqlLecturaAct = "SELECT lectura_medidor, consumo, observacion FROM srvlectura WHERE id_cliente = $rowServicio[id_clientes] AND id_servicio = $idServicio AND corte = $corteActual AND estado = 'S'";
            $rowLecturaAct = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlLecturaAct));

            if ($rowLecturaAct['lectura_medidor'] == '') {
                $lecturaActual = '0';
                $consumo = '0';
                $novedad = '0';
            } else {
                $lecturaActual = $rowLecturaAct['lectura_medidor'];
                $consumo = $rowLecturaAct['consumo'];
                $novedad = $rowLecturaAct['observacion'];
            }

            array_push($datos, $rowServicio['codigo_ruta']);
            array_push($datos, $rowServicio['cod_usuario']);
            array_push($datos, $nombre);
            array_push($datos, $rowServicio['direccion']);
            array_push($datos, $rowServicio['id_medidor']);
            array_push($datos, $rowLecturaAnt['lectura_medidor']);
            array_push($datos, $novedadAnt);
            array_push($datos, $rowServicio['id_clientes']);
            array_push($datos, $lecturaActual);
            array_push($datos, $consumo);
            array_push($datos, $novedad);
            array_push($datosUsuarios, $datos);
        }

        $out['datosUsuarios'] = $datosUsuarios;
    }

    if ($action == 'cargaNovedades') {

        $listadoNovedades = array();

        $sqlNovedades = "SELECT codigo_observacion, descripcion, afecta_facturacion FROM srv_tipo_observacion WHERE estado = 'S'";
        $resNovedades = mysqli_query($linkbd, $sqlNovedades);
        while ($rowNovedades = mysqli_fetch_row($resNovedades)) {
            
            array_push($listadoNovedades,$rowNovedades);
        }

        $out['listadoNovedades'] = $listadoNovedades;
    }

    if ($action == 'guardar')
    {
        $usuario = $_SESSION['usuario'];
        
        $sqlVal01 = "UPDATE srvlectura SET estado = 'N' WHERE corte = '$_POST[corte]'";
        mysqli_query($linkbd, $sqlVal01);

        for ($i=0; $i < count($_POST['lecturas']); $i++) { 
            
            $sqlLectura = "INSERT INTO srvlectura (corte, id_cliente, id_servicio, lectura_medidor, consumo, observacion, usuario, estado) VALUES ('$_POST[corte]', '".$_POST["clientes"][$i]."', '$_POST[servicio]', '".$_POST["lecturas"][$i]."', '".$_POST["consumos"][$i]."', '".$_POST["novedades"][$i]."', '$usuario', 'S')";
            mysqli_query($linkbd, $sqlLectura);
        }

        $out['insertaBien'] = true;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();