e<?php

use Illuminate\Support\Arr;

	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../conversor.php';
    session_start();

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if ($action == "datosIniciales") {

        $bodegas = [];
        $cc = [];

        $sqlBodegas = "SELECT id_cc, nombre FROM almbodegas WHERE estado = 'S'";
        $resBodegas = mysqli_query($linkbd, $sqlBodegas);
        while ($rowBodegas = mysqli_fetch_row($resBodegas)) {
            
            array_push($bodegas, $rowBodegas);
        }

        $sqlCentroCosto = "SELECT id_cc, nombre FROM centrocosto WHERE estado='S' AND entidad='S' ORDER BY id_cc";
        $resCentroCosto = mysqli_query($linkbd, $sqlCentroCosto);
        while ($rowCentroCosto = mysqli_fetch_row($resCentroCosto)) {
            
            array_push($cc, $rowCentroCosto);
        }

        $sqlConsecutivo = "SELECT consec FROM almginventario WHERE tipomov = '1' AND tiporeg = '03' ORDER BY consec DESC";
        $rowConsecutivo = mysqli_fetch_row(mysqli_query($linkbd, $sqlConsecutivo));

        $consecutivo = $rowConsecutivo[0] + 1;

        $out['consecutivo'] = $consecutivo;
        $out['bodegas'] = $bodegas;
        $out['cc'] = $cc;
    }

    if ($action == "guardar") {

        $consecutivo = $_POST['consecutivo'];
        $descripcion = $_POST['descripcion'];
        $bodega = $_POST['bodega'];
        $cc = $_POST['cc'];
        $codArticulo = $_POST['codArticulo'];
        $cantidadSalida = $_POST['cantidad'];
        $unidadMedida = $_POST['unidadMedida'];
        $valorUnitario = $_POST['valorUnitario'];
        $valorTotal = $_POST['valorTotal'];
        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $f);
        $fecha = $f[3]."-".$f[2]."-".$f[1];
        $vigencia = $f[3];
        $tipoComprobante = "62";
        $grupo = substr($codArticulo, 0, -5);
        $codigo = substr($codArticulo, 4);

        $sqlConceptosContables = "SELECT CC.codigo, CC.nombre, CCD.cuenta FROM conceptoscontables AS CC INNER JOIN conceptoscontables_det AS CCD ON CCD.codigo = CC.codigo WHERE CC.modulo = 5 AND CC.tipo = 'AT' AND CCD.tipo = 'AT' AND CCD.cc = '$cc' ORDER BY CCD.fechainicial DESC";
        $rowConceptosContables = mysqli_fetch_row(mysqli_query($linkbd, $sqlConceptosContables));

        $cuentaDebito = $rowConceptosContables[2];

        
        
        $sqlArticulo = "SELECT codunspsc FROM almarticulos WHERE codigo = '$codigo' AND grupoinven = '$grupo' AND estado = 'S'";
        $rowArticulo =  mysqli_fetch_row(mysqli_query($lindbd, $sqlArticulo));

        $unspsc = $rowArticulo[0];

        if ($rowConceptosContables[2] != "") {

            $sqlr = "SELECT count(*) From dominios dom  where dom.nombre_dominio = 'PERMISO_MODIFICA_DOC'  and dom.valor_final <= '$fecha'  AND dom.valor_inicial =  '$_SESSION[cedulausu]' ";
            $res = mysqli_query($linkbd,$sqlr);
            $row = mysqli_fetch_row($res);

            if ($row[0] == "1") 
            {
                $user = $_SESSION['nickusu'];
                $nombre = $_POST['nombre_clasificador'];

                date_default_timezone_set('America/Bogota');

                $sqlInventario = "INSERT INTO almginventario (fecha, tipomov, tiporeg, valortotal, usuario, estado, nombre, consec, bodega1, bodega2, vigenciadoc, cc) VALUES ('$fecha', '2', '03', $valorTotal, '$_SESSION[cedulausu]', 'S', '$descripcion', $consecutivo, '$bodega', '$bodega', '$vigencia', '$cc'); ";

                $sqlSalida= "INSERT INTO alm_salida_activos_cab (consecutivo, tipo_movimiento, fecha, descripcion, valor_total, estado, pusah) VALUES ($consecutivo, '203', '$fecha', '$descripcion', $valorTotal, 'S', 1234)";
    
                $sqlComprobante = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total_debito, total_credito, estado) VALUES ('$consecutivo', '$tipoComprobante', '$fecha', '$descripcion', $valorTotal, $valorTotal, $valoTotal, '1') ";

                $sql = "INSERT INTO almginventario_det (codigo, unspsc, codart, cantidad_entrada, cantidad_salida, valorunit, valortotal, unidad, tipomov, tiporeg, bodega, codcuentacre, cc, concepto) VALUES ($consecutivo, '$unspsc', '$codArticulo', 0, $cantidadSalida, $valorUnitario, $valorTotal, '$unidad', '2', '03', '$bodega') ";

                if (mysqli_multi_query($linkbd, $sql)) {

                    echo "Entro con exito";
                }   
                else {
                    //Error en guardado en cabecera
                    echo "Error en guardado";
                }
            }
            else {
                //Fecha no disponible
            }
        }
        else {
            //Error no guardar, falta cuenta contable
        }
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();