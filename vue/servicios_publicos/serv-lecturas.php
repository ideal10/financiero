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

        $querycorte = "SELECT numero_corte FROM srvcortes WHERE estado = 'S' LIMIT 1";
        $respcorte = mysqli_query($linkbd,$querycorte);
        $rowcorte = mysqli_fetch_row($respcorte);

        if (isset($rowcorte) || $rowcorte == '')
        {
            $corteAnterior = 0;
        }
        else
        {
            $corteAnterior = $rowcorte[0] - 1;
        }

        $usuariosLecturas = array();
        $lecturasGuardadas = array(); 

        $sqlUsuarios = "SELECT C.id, C.cod_usuario, DC.direccion, L.lectura_medidor FROM srvclientes AS C INNER JOIN srvasignacion_servicio AS S ON C.id = S.id_clientes INNER JOIN srvdireccion_cliente AS DC ON C.id = DC.id_cliente INNER JOIN srvlecturas AS L ON L.id_cliente = C.id WHERE C.id_ruta = '$idRuta' AND S.id_servicio = '$idServicio' AND L.corte = '$corteAnterior' AND L.id_servicio = '$idServicio'";
        $resUsuarios = mysqli_query($linkbd, $sqlUsuarios);
        while ($rowUsuarios = mysqli_fetch_row($resUsuarios))
        {
            $datosUsuarios = array();
            $lecturasActuales = array();
            $nombresUsuarios = encuentraNombreTerceroConIdCliente($rowUsuarios[0]);
            
            $query = "SELECT nombre FROM srvservicios WHERE id = $idServicio";
            $resp = mysqli_query($linkbd,$query);
            $row = mysqli_fetch_row($resp);

            if (isset($row) && $row != '')
            {
                $nombreServicio = $row[0];
            }
            else
            {
                $nombreServicio = "SERVICIO NO ENCONTRADO";
            }        

            $sqlLecturasActuales = "SELECT lectura_medidor FROM srvlecturas WHERE corte = '$corteActual' AND id_servicio = '$idServicio' AND id_cliente = '$rowUsuarios[0]'";
            $resLecturasActuales = mysqli_query($linkbd,$sqlLecturasActuales);
            $rowLecturasActuales = mysqli_fetch_row($resLecturasActuales);

            if ($rowLecturasActuales[0] == '' || !isset($rowLecturasActuales[0]))
            {
                $rowLecturasActuales[0] = 0;
            }

            array_push($datosUsuarios, $rowUsuarios[1]);
            array_push($datosUsuarios, $nombresUsuarios);
            array_push($datosUsuarios, $nombreServicio);
            array_push($datosUsuarios, $rowUsuarios[2]);
            array_push($datosUsuarios, $rowUsuarios[0]);
            array_push($datosUsuarios, $rowUsuarios[3]);

            array_push($usuariosLecturas, $datosUsuarios);


            array_push($lecturasActuales, $rowLecturasActuales[0]);
            array_push($lecturasGuardadas, $lecturasActuales);
        }
        
        $out['datosUsuariosLecturas'] = $usuariosLecturas;
        $out['lecturasActuales'] = $lecturasGuardadas;
    }

    if ($action == 'guardar')
    {
        $usuario = $_SESSION['usuario'];
        $corte = intval($_POST['corte']);

        $fec = explode("/", $_POST['fecha']);

        $fecha = $fec[2].'-'.$fec[1].'-'.$fec[0];


        for ($i=0; $i < count($_POST['lecturas']) ; $i++) 
        { 
            $sql = "DELETE FROM srvlecturas WHERE corte = '$corte' AND id_servicio = '$_POST[servicio]' AND id_cliente = ".$_POST['idClientes'][$i]."";
            mysqli_query($linkbd,$sql);
        }

        for ($i = 0; $i < count($_POST['lecturas']); $i++)
        {        
            $query = "INSERT INTO srvlecturas (corte, id_servicio, id_cliente, lectura_medidor, consumo, fecha_medicion, observacion, usuario) VALUES ('$corte', '$_POST[servicio]', '".$_POST['idClientes'][$i]."', '".$_POST['lecturas'][$i]."', '".$_POST['consumo'][$i]."', '$fecha', '".$_POST['observaciones'][$i]."', '$usuario')";
            mysqli_query($linkbd,$query);
        }

        $out['insertaBien'] = true;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();