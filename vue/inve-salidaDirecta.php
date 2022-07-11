<?php
    require '../comun.inc';
    require '../funciones.inc';

    $linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    if($action == 'show')
    {
        $bodegas = array();
        $centroCostos = array();
        $destinoSalida = array();

        $sqlBodegas = "SELECT id_cc, nombre FROM almbodegas WHERE estado = 'S'";
        $resBodegas = mysqli_query($linkbd, $sqlBodegas);
        while ($rowBodegas = mysqli_fetch_row($resBodegas)) {
            
            array_push($bodegas, $rowBodegas);
        }

        $sqlCentroCosto = "SELECT id_cc, nombre FROM centrocosto WHERE estado='S' AND entidad='S' ORDER BY id_cc";
        $resCentroCosto = mysqli_query($linkbd, $sqlCentroCosto);
        while ($rowCentroCosto = mysqli_fetch_row($resCentroCosto)) {
            
            array_push($centroCostos, $rowCentroCosto);
        }

        $sqlDestinoSalida = "SELECT codigo, nombre FROM almdestinocompra_almacen WHERE estado = 'S'";
        $resDestinoSalida = mysqli_query($linkbd, $sqlDestinoSalida);
        while ($rowDestinoSalida = mysqli_fetch_row($resDestinoSalida)) {
            
            array_push($destinoSalida, $rowDestinoSalida);
        }
    
        $out['bodegas'] = $bodegas;
        $out['centroCostos'] = $centroCostos;
        $out['destinosSalida'] = $destinoSalida;
    }

    if ($action == 'consecutivo') {

        $movimiento = $_GET['movimiento'];
        $sqlConsecutivo = "SELECT consec FROM almginventario WHERE tipomov = '$movimiento' AND tiporeg = '06' ORDER BY consec DESC";
        $rowConsecutivo = mysqli_fetch_row(mysqli_query($linkbd, $sqlConsecutivo));

        $consecutivo = $rowConsecutivo[0] + 1;

        $out['consecutivo'] = $consecutivo;
    }

    if ($action == 'listaArticulos') {

        $bodega = $_GET['bodega'];
        $cc = $_GET['cc'];
        $modulo = 3;
        $codigosEntrada = array();
        $codigosSalida = array();
        $listadoArticulos = array();
        //Tipo de comprobantes
        
        //Entrada
        $sqlComprobanteEntrada = "SELECT codigo FROM tipo_comprobante WHERE id_cat = $modulo AND tipo_movimiento = 1";
        $resComprobanteEntrada = mysqli_query($linkbd, $sqlComprobanteEntrada);
        while ($rowComprobanteEntrada = mysqli_fetch_row($resComprobanteEntrada)) {
            $codigosEntrada[] = $rowComprobanteEntrada[0];
        }

        //Salida
        $sqlComprobanteSalida = "SELECT codigo FROM tipo_comprobante WHERE id_cat = $modulo AND tipo_movimiento = 2";
        $resComprobanteSalida = mysqli_query($linkbd, $sqlComprobanteSalida);
        while ($rowComprobanteSalida = mysqli_fetch_row($resComprobanteSalida)) {
            $codigosSalida[] = $rowComprobanteSalida[0];
        }

        $sqlArticulos = "SELECT codigo, grupoinven, nombre, codunspsc FROM almarticulos WHERE estado = 'S' ";
        $resArticulos = mysqli_query($linkbd, $sqlArticulos);
        while ($rowArticulos = mysqli_fetch_assoc($resArticulos)) {
            $codArticulo = $rowArticulos['grupoinven'].$rowArticulos['codigo'];
            $valorEntradas = 0;
            $valorSalidas = 0;
            $saldoArticulo = 0;
            $valorTotalEntradas = 0;
            $valorTotalSalidas = 0;
            $datos = array();

            for ($i=0; $i < count($codigosEntrada); $i++) { 
                $sqlComprobantesEntrada = "SELECT SUM(cantarticulo), SUM(valdebito) FROM comprobante_det WHERE tipo_comp = $codigosEntrada[$i] AND numacti = '$codArticulo' AND centrocosto = '$cc' AND bodega_ubicacion = '$bodega' AND valdebito != 0";
                $rowComprobantesEntrada = mysqli_fetch_row(mysqli_query($linkbd, $sqlComprobantesEntrada));

                if ($rowComprobantesEntrada[0] != NULL) {
                    $valorEntradas += $rowComprobantesEntrada[0];
                    $valorTotalEntradas += $rowComprobantesEntrada[1];
                }
            }

            for ($i=0; $i < count($codigosSalida); $i++) { 
                $sqlComprobantesSalida = "SELECT SUM(cantarticulo), SUM(valcredito) FROM comprobante_det WHERE tipo_comp = $codigosSalida[$i] AND numacti = '$codArticulo' AND centrocosto = '$cc' AND bodega_ubicacion = '$bodega' AND valcredito != 0";
                $rowComprobantesSalida = mysqli_fetch_row(mysqli_query($linkbd, $sqlComprobantesSalida));

                if ($rowComprobantesSalida[0] != NULL) {
                    $valorSalidas += $rowComprobantesSalida[0]; 
                    $valorTotalSalidas += $rowComprobantesSalida[1];
                }
            }

            $saldoArticulo = $valorEntradas - $valorSalidas;

            if($saldoArticulo > 0) {

                $saldoValorTotal = 0;
                $valorUnitario = 0;

                $sqlGrupoInventario = "SELECT nombre, concepent FROM almgrupoinv WHERE codigo = '$rowArticulos[grupoinven]'";
                $rowGrupoInventario = mysqli_fetch_row(mysqli_query($linkbd, $sqlGrupoInventario));

                $sqlCuentaContableArticulo = "SELECT cuenta FROM conceptoscontables_det WHERE codigo = '$rowGrupoInventario[1]' AND tipo = 'AE' AND debito = 'S' ";
                $rowCuentaContableArticulo = mysqli_fetch_row(mysqli_query($linkbd, $sqlCuentaContableArticulo));

                $sqlArticulosDet = "SELECT unidad FROM almarticulos_det WHERE articulo = '$codArticulo'";
                $rowArticulosDet = mysqli_fetch_row(mysqli_query($linkbd, $sqlArticulosDet));

                $saldoValorTotal = $valorTotalEntradas - $valorTotalSalidas;
                $valorUnitario = $saldoValorTotal / $saldoArticulo;

                array_push($datos, $codArticulo);
                array_push($datos, $rowArticulos['nombre']);
                array_push($datos, $rowGrupoInventario[0]);
                array_push($datos, $saldoArticulo);
                array_push($datos, $rowArticulosDet[0]);
                array_push($datos, $bodega);
                array_push($datos, $cc);
                array_push($datos, round($valorUnitario,2));
                array_push($datos, $rowArticulos['codunspsc']);
                array_push($datos, $rowCuentaContableArticulo[0]);
                array_push($listadoArticulos, $datos);
            }
        }

        $out['articulos'] = $listadoArticulos;
    }

    if($action == 'buscarCuentasDebito') {

        $cuentas = array();
        $fecha = $_GET['fecha'];
        $destino = $_GET['destino'];
        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $fecha,$fech);
		$fecha = "$fech[3]-$fech[2]-$fech[1]";

        $sqlAlmacen = "SELECT cuenta_inicial, cuenta_final FROM `almdestinocompra_det_almacen` WHERE fecha = (SELECT MAX(fecha) FROM almdestinocompra_det_almacen WHERE fecha <= '$fecha') AND codigo = '$destino'";
        $resAlmacen = mysqli_query($linkbd,$sqlAlmacen);
        while ($rowAlmacen = mysqli_fetch_assoc($resAlmacen)) {

            $sqlr = "SELECT * FROM (SELECT cn1.cuenta,cn1.nombre,cn1.naturaleza,cn1.centrocosto,cn1.tercero,cn1.tipo,cn1.estado FROM cuentasnicsp AS cn1 INNER JOIN cuentasnicsp AS cn2 ON cn2.tipo='Auxiliar' AND cn2.naturaleza='DEBITO' AND cn2.cuenta LIKE CONCAT( cn1.cuenta, '%' ) WHERE cn1.tipo='Mayor' AND cn1.naturaleza='DEBITO' AND cn1.cuenta BETWEEN '$rowAlmacen[cuenta_inicial]' AND '$rowAlmacen[cuenta_final]' GROUP BY cn1.cuenta UNION SELECT cuenta,nombre,naturaleza,centrocosto,tercero,tipo,estado FROM cuentasnicsp WHERE tipo='Auxiliar' AND naturaleza='DEBITO' AND cuenta BETWEEN '$rowAlmacen[cuenta_inicial]' AND '$rowAlmacen[cuenta_final]') AS tabla ORDER BY 1";
            $res = mysqli_query($linkbd, $sqlr);
            
            while($row = mysqli_fetch_row($res))
            {
                array_push($cuentas, $row);
            }
        }
        
        $out['cuentas'] = $cuentas;
    }

    if ($action == 'guardar') {
        
        //Nit entidad
        $sqlEntidad = "SELECT nit FROM configbasica";
        $rowEntidad = mysqli_fetch_row(mysqli_query($linkbd, $sqlEntidad));

        $nitEntidad = $rowEntidad[0];
        $tipoComprobante = '65';

        $usuario = $_SESSION['cedulausu'];
        $tipoMovimiento = $_POST['tipoMovimiento'];
        $consecutivo = $_POST['consecutivo'];
        $vigencia = $_POST['vigencia'];
        $descripcion = $_POST['descripcion'];
        $totalSalida = $_POST['totalSalida'];
        $bodega = $_POST['bodega'];

        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $f);
		$fecha = $f[3]."-".$f[2]."-".$f[1];
        //var_dump($_POST['detalles']);
        $sqlInventarioCabecera = "INSERT INTO almginventario (consec, fecha, tipomov, tiporeg, valortotal, usuario, estado, nombre, bodega1, bodega2, vigenciadoc) VALUES ('$consecutivo', '$fecha', '$tipoMovimiento', '06', $totalSalida, '$usuario', 'S', '$descripcion', '$bodega', '$bodega', '$vigencia')";
        mysqli_query($linkbd, $sqlInventarioCabecera);        

        $sqlCabeceraContabilidad = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ('$consecutivo', '$tipoComprobante', '$fecha', '$descripcion', $totalSalida, $totalSalida, $totalSalida, 0, 'S')";
        mysqli_query($linkbd, $sqlCabeceraContabilidad);
        
        for($x = 0; $x < count($_POST["detalles"]); $x++) {
            
            //Inicializa variables
            $codigoArticulo = '';
            $unspsc = '';
            $cantidadSalida = '';
            $valorUnitario = '';
            $valorTotal = '';
            $unidad = '';
            $bodega = '';
            $codigoCuentaContable = '';
            $centroCostosArticulo = '';
            $cuentaContableArticulo = '';

            //Rellena variable
            $codigoArticulo = $_POST['detalles'][$x][0];
            $unspsc = $_POST['detalles'][$x][12];
            $cantidadSalida = $_POST['detalles'][$x][3];
            $valorUnitario = $_POST['detalles'][$x][10];
            $valorTotal = $_POST['detalles'][$x][11];
            $unidad = $_POST['detalles'][$x][4];
            $bodega = $_POST['detalles'][$x][5];
            $codigoCuentaContable = $_POST['detalles'][$x][7];
            $centroCostosArticulo = $_POST['detalles'][$x][6];
            $cuentaContableArticulo = $_POST['detalles'][$x][13];

            $sqlInventarioDetalles = "INSERT INTO almginventario_det (codigo, unspsc, codart, cantidad_salida, valorunit, valortotal, unidad, tipomov, tiporeg, bodega, codcuentacre, cc, concepto) VALUES ('$consecutivo', '$unspsc', '$codigoArticulo', $cantidadSalida, $valorUnitario, $valorTotal, '$unidad', '$tipoMovimiento', '06', '$bodega', '$codigoCuentaContable', '$centroCostosArticulo', '$cuentaContableArticulo')";
            mysqli_query($linkbd, $sqlInventarioDetalles);


            //ComprobanteDebito
            $sqlDetallesContabilidad = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, bodega_ubicacion) VALUES ('$tipoComprobante $consecutivo', '$codigoCuentaContable', '$nitEntidad', '$centroCostosArticulo', '$descripcion', $valorTotal, 0, '1', '$vigencia', '$tipoComprobante', '$consecutivo', '$codigoArticulo', '$cantidadSalida', '$bodega')";
            mysqli_query($linkbd, $sqlDetallesContabilidad);

            //ComprobanteCredito
            $sqlDetallesContabilidad = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, bodega_ubicacion) VALUES ('$tipoComprobante $consecutivo', '$cuentaContableArticulo', '$nitEntidad', '$centroCostosArticulo', '$descripcion', 0, $valorTotal, '1', '$vigencia', '$tipoComprobante', '$consecutivo', '$codigoArticulo', '$cantidadSalida', '$bodega')";
            mysqli_query($linkbd, $sqlDetallesContabilidad);
        }

        $out['insertaBien'] = true;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();