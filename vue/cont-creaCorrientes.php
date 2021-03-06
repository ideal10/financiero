<?php 
    require '../comun.inc';
    $linkbd = conectar_v7();
    $linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if($_GET['action'] != ''){
        $action = $_GET['action'];
    }

    if($action == 'show'){

        $sqlr = 'SELECT MAX(codigo) FROM conceptoscontables WHERE modulo=3 AND tipo=\'F3\' ORDER BY codigo DESC';
        $res = mysqli_query($linkbd, $sqlr);
        $row = mysqli_fetch_row($res);

        $tipo = $_GET['tipogf'];
        $conceptos = array();
        //$codigo = '';
        $codigo = $row[0]+1;

        if(strlen($codigo) === 1)
        {
            $codigo = '0'.$codigo;
        }

        $sqlr = "SELECT C.codigo, C.nombre FROM conceptoscontables C, conceptoscontableshermanos CH  WHERE C.modulo = '3' AND C.tipo='$tipo' AND C.codigo = CH.codigo  AND C.modulo = CH.modulo AND CH.tipo = C.tipo AND CH.principal='1'";

        $res = mysqli_query($linkbd, $sqlr);

        while ($row = mysqli_fetch_row($res))
        {
            array_push($conceptos, $row);
        }



        $sqlrS = 'SELECT id_cc, nombre FROM centrocosto WHERE estado=\'S\'';

        $resS = mysqli_query($linkbd, $sqlrS);

        $centroCostos = array();

        while($rowS = mysqli_fetch_row($resS))
        {
            array_push($centroCostos, $rowS);
        }

        $vigencia=date(Y);

        $out['codigo'] = $codigo;
        $out['vigencia'] = $vigencia;
        $out['conceptos'] = $conceptos;
        $out['centroCostos'] = $centroCostos;
    }

    if($action == 'buscarCuentas'){

        $sqlr = 'SELECT * FROM (SELECT cn1.cuenta,cn1.nombre,cn1.naturaleza,cn1.centrocosto,cn1.tercero,cn1.tipo,cn1.estado FROM cuentasnicsp AS cn1 INNER JOIN cuentasnicsp AS cn2 ON cn2.tipo=\'Auxiliar\' AND cn2.naturaleza=\'CREDITO\' AND cn2.cuenta LIKE CONCAT( cn1.cuenta,  \'%\' ) WHERE cn1.tipo=\'Mayor\' AND cn1.naturaleza=\'CREDITO\' GROUP BY cn1.cuenta UNION SELECT cuenta,nombre,naturaleza,centrocosto,tercero,tipo,estado FROM cuentasnicsp WHERE tipo=\'Auxiliar\' AND naturaleza=\'CREDITO\') AS tabla ORDER BY 1';
        
        $res = mysqli_query($linkbd, $sqlr);

        $cuentas = array();
        while($row = mysqli_fetch_row($res))
        {
            array_push($cuentas, $row);
        }
        //var_dump($cuentas);
        $out['cuentas'] = $cuentas;
    }

    if($action == 'filtrarCuentas'){

        $keywordCuenta = $_POST['keywordCuenta'];

        $sqlr = 'SELECT * FROM (SELECT cn1.cuenta,cn1.nombre,cn1.naturaleza,cn1.centrocosto,cn1.tercero,cn1.tipo,cn1.estado FROM cuentasnicsp AS cn1 INNER JOIN cuentasnicsp AS cn2 ON cn2.tipo=\'Auxiliar\'  AND cn2.cuenta LIKE CONCAT( cn1.cuenta,  \'%\' ) WHERE cn1.tipo=\'Mayor\' AND concat_ws(" ", cn1.cuenta, cn1.nombre) LIKE \'%'.$keywordCuenta.'%\' GROUP BY cn1.cuenta UNION SELECT cuenta,nombre,naturaleza,centrocosto,tercero,tipo,estado FROM cuentasnicsp WHERE tipo=\'Auxiliar\' AND concat_ws(" ", cuenta, nombre) LIKE \'%'.$keywordCuenta.'%\')  AS tabla ORDER BY 1';
        
        $res = mysqli_query($linkbd, $sqlr);

        $cuentas = array();
        while($row = mysqli_fetch_row($res))
        {
            array_push($cuentas, $row);
        }
        //var_dump($cuentas);
        $out['cuentas'] = $cuentas;
    }

    if($action == 'buscarCuentasDebito'){

        $sqlr = 'SELECT * FROM (SELECT cn1.cuenta,cn1.nombre,cn1.naturaleza,cn1.centrocosto,cn1.tercero,cn1.tipo,cn1.estado FROM cuentasnicsp AS cn1 INNER JOIN cuentasnicsp AS cn2 ON cn2.tipo=\'Auxiliar\' AND cn2.naturaleza=\'DEBITO\' AND cn2.cuenta LIKE CONCAT( cn1.cuenta,  \'%\' ) WHERE cn1.tipo=\'Mayor\' AND cn1.naturaleza=\'DEBITO\' GROUP BY cn1.cuenta UNION SELECT cuenta,nombre,naturaleza,centrocosto,tercero,tipo,estado FROM cuentasnicsp WHERE tipo=\'Auxiliar\' AND naturaleza=\'DEBITO\') AS tabla ORDER BY 1';
        
        $res = mysqli_query($linkbd, $sqlr);

        $cuentas = array();
        while($row = mysqli_fetch_row($res))
        {
            array_push($cuentas, $row);
        }
        //var_dump($cuentas);
        $out['cuentas'] = $cuentas;
    }

    if($action == 'filtrarCuentasDebito'){

        $keywordCuenta = $_POST['keywordCuenta'];

        $sqlr = 'SELECT * FROM (SELECT cn1.cuenta,cn1.nombre,cn1.naturaleza,cn1.centrocosto,cn1.tercero,cn1.tipo,cn1.estado FROM cuentasnicsp AS cn1 INNER JOIN cuentasnicsp AS cn2 ON cn2.tipo=\'Auxiliar\'  AND cn2.cuenta LIKE CONCAT( cn1.cuenta,  \'%\' ) WHERE cn1.tipo=\'Mayor\' AND concat_ws(" ", cn1.cuenta, cn1.nombre) LIKE \'%'.$keywordCuenta.'%\' GROUP BY cn1.cuenta UNION SELECT cuenta,nombre,naturaleza,centrocosto,tercero,tipo,estado FROM cuentasnicsp WHERE tipo=\'Auxiliar\' AND concat_ws(" ", cuenta, nombre) LIKE \'%'.$keywordCuenta.'%\')  AS tabla ORDER BY 1';
        
        $res = mysqli_query($linkbd, $sqlr);

        $cuentas = array();
        while($row = mysqli_fetch_row($res))
        {
            array_push($cuentas, $row);
        }
        //var_dump($cuentas);
        $out['cuentas'] = $cuentas;
    }

    if($action == "buscaCta"){

        $cuenta = $_GET["cuenta"];

        $sqlr = "SELECT nombre, naturaleza FROM cuentasnicsp WHERE cuenta = $cuenta AND naturaleza = 'CREDITO' ";

        $res = mysqli_query($linkbd, $sqlr);

        $row = mysqli_fetch_row($res);

        $out['nombreCuenta'] = $row[0];
        $out['naturalezaCuenta'] = $row[1];

    }

    if($action == "buscaCta2"){

        $cuenta = $_GET["cuenta"];

        $sqlr = "SELECT nombre naturaleza FROM cuentasnicsp WHERE cuenta = $cuenta AND naturaleza = 'DEBITO' ";

        $res = mysqli_query($linkbd, $sqlr);

        $row = mysqli_fetch_row($res);

        $out['nombreCuenta'] = $row[0];
        $out['naturalezaCuenta'] = $row[1];

    }

    if($action == "guardar"){

        // $sqlr = 'DELETE FROM conceptoscontables WHERE codigo ="'.$_POST['codigo'].'" AND tipo = "'.$_POST['tipo'].'" AND modulo = \'3\' ';
        
        // mysqli_query($linkbd, $sqlr);

        // $sqlr = 'DELETE FROM conceptoscontables_det WHERE codigo ="'.$_POST['codigo'].'" AND tipo = "'.$_POST['tipo'].'" AND modulo = \'3\' ';
        
        // mysqli_query($linkbd, $sqlr);

        // $sqlrDelete = 'DELETE FROM conceptoscontableshermanos WHERE codigo = '.$_POST['codigo'].' AND tipo='.$_POST['tipo'].'';

        // mysqli_query($linkbd, $sqlrDelete);

        if($_POST['correlacion'] == 'principal'){

            $sql = 'INSERT INTO conceptoscontableshermanos (codigo, modulo, tipo, principal, usuario) VALUES ("'.$_POST['codigo'].'",\'3\',"'.$_POST['tipo'].'", \'1\',"'.$_SESSION['nickusu'].'")';

            mysqli_query($linkbd, $sql);

        }else{

            $sql = 'INSERT INTO conceptoscontableshermanos (codigo, modulo, tipo, asociado_a, usuario) VALUES ("'.$_POST['codigo'].'",\'3\',"'.$_POST['tipo'].'", "'.$_POST['conceptoContableHermano'].'","'.$_SESSION['nickusu'].'")';

            mysqli_query($linkbd, $sql);

        }

        $sqlr = 'INSERT INTO conceptoscontables (codigo, nombre, modulo, tipo, almacen) VALUES ("'.$_POST['codigo'].'", "'.$_POST['nombre'].'", \'3\', "'.$_POST['tipo'].'", \'\')';

        if(mysqli_query($linkbd, $sqlr)){
            
            //Guarda Credito
            for($x = 0; $x < count($_POST['detallesAgr']); $x++){

                $conceptos_det = explode(",", $_POST['detallesAgr'][$x]);

                $cred = '';
                $deb = '';
                $fecha = '';

                if($conceptos_det[4] == 'DEBITO'){
                    $deb = 'S';
                    $cred = 'N';
                }else{
                    $deb = 'N';
                    $cred = 'S';
                }

                $fec = explode("/", $conceptos_det[0]);

                $fecha = $fec[2].'-'.$fec[1].'-'.$fec[0];

                $sql = 'INSERT INTO conceptoscontables_det(codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial) VALUES ("'.$_POST['codigo'].'", "'.$_POST['tipo'].'", \'N\', "'.$conceptos_det[1].'", "'.$conceptos_det[3].'", "'.$deb.'", "'.$cred.'", \'S\', \'3\', "'.$fecha.'")';
                
                mysqli_query($linkbd, $sql);

                $out['insertaBien'] = true;

            }
            
            //Guarda Debito
            for($x = 0; $x < count($_POST['detallesAgr2']); $x++){

                $conceptos_det2 = explode(",", $_POST['detallesAgr2'][$x]);

                $cred = '';
                $deb = '';
                $fecha = '';

                if($conceptos_det22[4] == 'DEBITO'){
                    $deb = 'S';
                    $cred = 'N';
                }else{
                    $deb = 'N';
                    $cred = 'S';
                }

                $fec = explode("/", $conceptos_det2[0]);

                $fecha = $fec[2].'-'.$fec[1].'-'.$fec[0];

                $sql = 'INSERT INTO conceptoscontables_det(codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a) VALUES ("'.$_POST['codigo'].'", "'.$_POST['tipo'].'", \'N\', "'.$conceptos_det2[1].'", "'.$conceptos_det2[3].'", \'S\', \'N\', \'S\', \'3\', "'.$fecha.'", "'.$conceptos_det2[5].'")';
                
                mysqli_query($linkbd, $sql);

                $out['insertaBien'] = true;

            }
            

        }else{

            $out['insertaBien'] = false;

        }

    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();
