<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();

	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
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

        $bodegas = [];
        $cc = [];

        $sqlBodegas = "SELECT id_cc, nombre FROM almbodegas WHERE estado = 'S'";
        $resBodegas = mysqli_query($linkbd, $sqlBodegas);
        while ($rowBodegas = $resBodegas instanceof \mysqli_result ? mysqli_fetch_row($resBodegas) : null) {
            
            array_push($bodegas, $rowBodegas);
        }

        $sqlCentroCosto = "SELECT id_cc, nombre FROM centrocosto WHERE estado='S' AND entidad='S' ORDER BY id_cc";
        $resCentroCosto = mysqli_query($linkbd, $sqlCentroCosto);
        while ($rowCentroCosto = $resCentroCosto instanceof \mysqli_result ? mysqli_fetch_row($resCentroCosto) : null) {
            
            array_push($cc, $rowCentroCosto);
        }

        $sqlConsecutivo = "SELECT consec FROM almginventario WHERE tipomov = '2' AND tiporeg = '03' ORDER BY consec DESC";
        $rowConsecutivo = ($legacyQueryResult = mysqli_query($linkbd, $sqlConsecutivo)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $consecutivo = $rowConsecutivo[0] + 1;

        $out['consecutivo'] = $consecutivo;
        $out['bodegas'] = $bodegas;
        $out['cc'] = $cc;
    }

    if ($action == "guardar") {
        \Modules\Almacen\Inventario\Corte::detenerEscritura();
        $consecutivo = $_POST['consecutivo'];
        $descripcion = $_POST['descripcion'];
        $total = $_POST['total'];
        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $f);
        $fecha = $f[3]."-".$f[2]."-".$f[1];
        $vigencia = $f[3];
        $tipoComprobante = "62";
       
        $sqlr = "SELECT count(*) From dominios dom  where dom.nombre_dominio = 'PERMISO_MODIFICA_DOC'  and dom.valor_final <= '$fecha'  AND dom.valor_inicial =  '$_SESSION[cedulausu]' ";
        $res = mysqli_query($linkbd,$sqlr);
        $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

        if ($row[0] >= 1) 
        {
            $user = $_SESSION['nickusu'];
            $sqlEntidad = "SELECT nit FROM configbasica";
            $rowEntidad = ($legacyQueryResult = mysqli_query($linkbd, $sqlEntidad)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $nitEntidad = $rowEntidad[0];

            date_default_timezone_set('America/Bogota');

            /* The issue and its voucher (type 62, through VoucherStore) are written in one transaction. */
            $linkbd->begin_transaction();
            $sqlInventario = "INSERT INTO almginventario (fecha, tipomov, tiporeg, valortotal, usuario, estado, nombre, consec, vigenciadoc) VALUES ('$fecha', '2', '03', $total, '$_SESSION[cedulausu]', 'S', '$descripcion', $consecutivo, '$vigencia') ";
            mysqli_query($linkbd, $sqlInventario);

            $sqlSalida= "INSERT INTO alm_salida_activos_cab (consecutivo, tipo_movimiento, fecha, descripcion, valor_total, estado) VALUES ($consecutivo, '203', '$fecha', '$descripcion', $total, 'S')";
            mysqli_query($linkbd, $sqlSalida);

            $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $tipoComprobante, (int) $consecutivo);
            $draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fecha, (string) $descripcion);

            for ($i=0; $i < count((array) $_POST['listaArticulos']); $i++) { 
                
                $bodega = $_POST['listaArticulos'][$i][0];
                $cc = $_POST['listaArticulos'][$i][1];
                $codArticulo = $_POST['listaArticulos'][$i][2];
                $cantidadSalida = $_POST['listaArticulos'][$i][5];
                $unidadMedida = $_POST['listaArticulos'][$i][4];
                $valorUnitario = $_POST['listaArticulos'][$i][6];
                $valorTotal = $_POST['listaArticulos'][$i][7];
                $grupo = substr($codArticulo, 0, -5);
                $codigo = substr($codArticulo, 4);

                $sqlConceptosContables = "SELECT CC.codigo, CC.nombre, CCD.cuenta FROM conceptoscontables AS CC INNER JOIN conceptoscontables_det AS CCD ON CCD.codigo = CC.codigo WHERE CC.modulo = 5 AND CC.tipo = 'AT' AND CCD.tipo = 'AT' AND CCD.cc = '$cc' ORDER BY CCD.fechainicial DESC";
                $rowConceptosContables = ($legacyQueryResult = mysqli_query($linkbd, $sqlConceptosContables)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                $cuentaDebito = $rowConceptosContables[2];

                $sqlGrupoInventario = "SELECT nombre, concepent FROM almgrupoinv WHERE codigo = '$grupo'";
                $rowGrupoInventario = ($legacyQueryResult = mysqli_query($linkbd, $sqlGrupoInventario)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                $sqlCuentaContableArticulo = "SELECT cuenta FROM conceptoscontables_det WHERE codigo = '$rowGrupoInventario[1]' AND tipo = 'AE' AND debito = 'S' ";
                $rowCuentaContableArticulo = ($legacyQueryResult = mysqli_query($linkbd, $sqlCuentaContableArticulo)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
                
                $cuentaCredito = $rowCuentaContableArticulo[0];

                $sqlArticulo = "SELECT codunspsc FROM almarticulos WHERE codigo = '$codigo' AND grupoinven = '$grupo' AND estado = 'S'";
                $rowArticulo =  ($legacyQueryResult = mysqli_query($linkbd, $sqlArticulo)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
                
                $unspsc = $rowArticulo[0];

                $sqlInventarioDet = "INSERT INTO almginventario_det (codigo, unspsc, codart, cantidad_entrada, cantidad_salida, valorunit, valortotal, unidad, tipomov, tiporeg, bodega, codcuentacre, cc, concepto) VALUES ($consecutivo, '$unspsc', '$codArticulo', 0, $cantidadSalida, $valorUnitario, $valorTotal, '$unidadMedida', '2', '03', '$bodega', '$cuentaCredito', '$cc', '$cuentaDebito') ";
                mysqli_query($linkbd, $sqlInventarioDet);
                
                $sqlSalidaDet = "INSERT INTO alm_salida_activos_det (consecutivo, bodega, cc, cod_articulo, cantidad, valor_unitario, valor_total, estado) VALUES ($consecutivo, '$bodega', '$cc', '$codArticulo', '$cantidadSalida', $valorUnitario, $valorTotal, 'S')";
                mysqli_query($linkbd, $sqlSalidaDet);
    
                $extra = ['asset_number' => (float) $codArticulo, 'quantity' => (float) $cantidadSalida, 'warehouse_location' => (string) $bodega];
                $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaDebito, (string) $nitEntidad, (string) $cc, 'Salida por traslado a activos fijos', (float) $valorTotal, 0.0, $extra));
                $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaCredito, (string) $nitEntidad, (string) $cc, 'Salida por traslado a activos fijos', 0.0, (float) $valorTotal, $extra));
    
                $out['insertaBien'] = true;
            }

            $resultadoComprobante = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::saveForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu']);
            if ($resultadoComprobante['status']) {
                $linkbd->commit();
            } else {
                $linkbd->rollback();
                $out['insertaBien'] = false;
                $out['msg'] = $resultadoComprobante['msg'];
            }
        }
        else {
            //Fecha no disponible
            $out['insertaBien'] = false;
        }
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();