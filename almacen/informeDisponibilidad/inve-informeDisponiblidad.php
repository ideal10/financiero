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

    function array_sort_by(&$arrIni, $col, $order)
    {
        $arrAux = [];
        foreach ($arrIni as $key=> $row)
        {
            $arrAux[$key] = is_object($row) ? $arrAux[$key] = $row->$col : $row[$col];
            $arrAux[$key] = strtolower($arrAux[$key]);
        }
        array_multisort($arrAux, $order, $arrIni);
    }

    if ($action == "datosIniciales") {

        $bodegas = [];
        $centroCostos = [];
        $grupos = [];

        $sqlBodegas = "SELECT id_cc, nombre FROM almbodegas WHERE estado = 'S'";
        $resBodegas = mysqli_query($linkbd, $sqlBodegas);
        while ($rowBodegas = $resBodegas instanceof \mysqli_result ? mysqli_fetch_row($resBodegas) : null) {
            
            array_push($bodegas, $rowBodegas);
        }

        $sqlCentroCosto = "SELECT id_cc, nombre FROM centrocosto WHERE estado='S' AND entidad='S' ORDER BY id_cc";
        $resCentroCosto = mysqli_query($linkbd, $sqlCentroCosto);
        while ($rowCentroCosto = $resCentroCosto instanceof \mysqli_result ? mysqli_fetch_row($resCentroCosto) : null) {
            
            array_push($centroCostos, $rowCentroCosto);
        }

        $sqlGrupos = "SELECT codigo, nombre FROM almgrupoinv WHERE estado = 'S'";
        $resGrupos = mysqli_query($linkbd, $sqlGrupos);
        while ($rowGrupos = $resGrupos instanceof \mysqli_result ? mysqli_fetch_row($resGrupos) : null) {
            
            array_push($grupos, $rowGrupos);
        }

        $out['bodegas'] = $bodegas;
        $out['centroCostos'] = $centroCostos;
        $out['grupos'] = $grupos;
    }

    if ($action == "buscarInventario") {
        //Inicializa variables
        $bodega = $_POST['bodega'];
        $cc = $_POST['cc'];
        $modulo = 3;
        $listadoArticulos = [];

        $sqlArticulos = "SELECT 
        det.codart AS cod_articulo,
        SUM(det.cantidad_entrada) - SUM(det.cantidad_salida) AS saldo,
        SUM(CASE WHEN det.cantidad_entrada > 0 THEN det.valortotal ELSE 0 END) AS total_valor_entradas,
        SUM(CASE WHEN det.cantidad_salida > 0 THEN det.valortotal ELSE 0 END) AS total_valor_salidas
        FROM almginventario_det det
        INNER JOIN almginventario cab ON cab.consec = det.codigo AND cab.tipomov = det.tipomov AND cab.tiporeg = det.tiporeg
        WHERE det.bodega = $bodega
        AND det.cc = $cc
        AND (cab.estado = 'S' OR cab.estado = 'R')
        GROUP BY det.codart
        HAVING SUM(det.cantidad_entrada) - SUM(det.cantidad_salida) >= 1;";
        $rowArticulos = ($legacyQueryResult = mysqli_query($linkbd, $sqlArticulos)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
    
        foreach ($rowArticulos as $key => $articulo) {
            $datos = [];
            $saldoValorTotal = $articulo['total_valor_entradas'] - $articulo['total_valor_salidas'];
            $valorUnitario = $saldoValorTotal / $articulo['saldo'];

            $grupo = substr($articulo['cod_articulo'], 0, -5);
            $codigo = substr($articulo['cod_articulo'], 4);
                
            $sqlGrupoInventario = "SELECT nombre, concepent FROM almgrupoinv WHERE codigo = '$grupo'";
            $rowGrupoInventario = ($legacyQueryResult = mysqli_query($linkbd, $sqlGrupoInventario)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $sqlCuentaContableArticulo = "SELECT cuenta FROM conceptoscontables_det WHERE codigo = '$rowGrupoInventario[1]' AND tipo = 'AE' AND debito = 'S' ";
            $rowCuentaContableArticulo = ($legacyQueryResult = mysqli_query($linkbd, $sqlCuentaContableArticulo)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $sqlArticulos = "SELECT nombre, codunspsc FROM almarticulos WHERE codigo = '$codigo' AND grupoinven = '$grupo'";
            $rowArticulos = ($legacyQueryResult = mysqli_query($linkbd, $sqlArticulos)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $sqlArticulosDet = "SELECT unidad FROM almarticulos_det WHERE articulo = '$articulo[cod_articulo]'";
            $rowArticulosDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlArticulosDet)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            array_push($datos, $articulo['cod_articulo']);      //codigo articulo
            array_push($datos, $rowArticulos[0]);               //nombre articulo
            array_push($datos, $rowGrupoInventario[0]);         //grupo inventario
            array_push($datos, $articulo['saldo']);             //saldo articulo
            array_push($datos, $rowArticulosDet[0]);            //unidad
            array_push($datos, $bodega);                        //bodega
            array_push($datos, $cc);                            //cc
            array_push($datos, round($valorUnitario,2));        //valor unitario
            array_push($datos, $rowArticulos[1]);               //codunspsc
            array_push($datos, $rowCuentaContableArticulo[0]);  //cuenta contable
            array_push($datos, round(($valorUnitario * $articulo['saldo']), 2));  //valor total

            array_push($listadoArticulos, $datos);
        }

        $out['articulos'] = $listadoArticulos;
    }

    if ($action = "buscaDatos") {

        $historial = [];
        $codArticulo = $_POST['codArticulo'];
        $bodega = $_POST['bodega'];
        $cc = $_POST['cc'];
        $modulo = 3;

        $grupo = substr($codArticulo, 0, -5);
        $codigo = substr($codArticulo, 4);

        $sqlArticulo = "SELECT nombre FROM almarticulos WHERE codigo = '$codigo' AND grupoinven = '$grupo' AND estado = 'S'";
        $rowArticulo = ($legacyQueryResult = mysqli_query($linkbd, $sqlArticulo)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $nombre = $rowArticulo[0];

        $out['nombre'] = $nombre;

        //Entrada
        $sqlComprobanteEntrada = "SELECT codigo FROM tipo_comprobante WHERE id_cat = $modulo AND tipo_movimiento = 1";
        $resComprobanteEntrada = mysqli_query($linkbd, $sqlComprobanteEntrada);
        while ($rowComprobanteEntrada = $resComprobanteEntrada instanceof \mysqli_result ? mysqli_fetch_row($resComprobanteEntrada) : null) {
            $codigosEntrada[] = $rowComprobanteEntrada[0];
        }

        //En grupa todos los tipos de comprobantes de entrada
        $entrada = implode(",", $codigosEntrada);

        //Busca todos los movimientos de entrada con la cantidad de articulos y su valor total
        $sqlComprobantesEntrada = "SELECT D.numerotipo, D.tipo_comp, D.numacti, D.cantarticulo, D.valdebito, D.cuenta FROM comprobante_det AS D WHERE D.tipo_comp IN ($entrada) AND D.centrocosto = '$cc' AND D.bodega_ubicacion = '$bodega' AND D.valdebito != 0 AND D.numacti = '$codArticulo'";
        $resComprobantesEntrada = mysqli_query($linkbd, $sqlComprobantesEntrada);
        while ($rowComprobantesEntrada = $resComprobantesEntrada instanceof \mysqli_result ? mysqli_fetch_row($resComprobantesEntrada) : null) {
            
            /*
                0. Articulo
                1. Tipo comprobante
                2. número comprobante
                3. Fecha
                4. Valor
                5. Entrada
                6. Salida
                7. Saldo
                8. Cuenta contable 
            */

            $sqlCab = "SELECT fecha FROM comprobante_cab WHERE numerotipo = $rowComprobantesEntrada[0] AND tipo_comp = $rowComprobantesEntrada[1]";
            $rowCab = ($legacyQueryResult = mysqli_query($linkbd, $sqlCab)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $fecha = $rowCab[0];

            $sqlTipoComprobante = "SELECT nombre FROM tipo_comprobante WHERE codigo = '$rowComprobantesEntrada[1]'";
            $rowTipoComprobante = ($legacyQueryResult = mysqli_query($linkbd, $sqlTipoComprobante)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $tipoComprobante = $rowComprobantesEntrada[1] . " - " . $rowTipoComprobante[0];

            $temp = [];

            $temp[] = $codArticulo;
            $temp[] = $tipoComprobante;
            $temp[] = $rowComprobantesEntrada[0];
            $temp[] = $fecha;
            $temp[] = $rowComprobantesEntrada[4];
            $temp[] = $rowComprobantesEntrada[3];
            $temp[] = "0";
            $temp[] = "0";
            $temp[] = $rowComprobantesEntrada[5];
            array_push($historial, $temp);
        }

        //Salida
        $sqlComprobanteSalida = "SELECT codigo FROM tipo_comprobante WHERE id_cat = $modulo AND tipo_movimiento = 2";
        $resComprobanteSalida = mysqli_query($linkbd, $sqlComprobanteSalida);
        while ($rowComprobanteSalida = $resComprobanteSalida instanceof \mysqli_result ? mysqli_fetch_row($resComprobanteSalida) : null) {
            $codigosSalida[] = $rowComprobanteSalida[0];
        }

        //En grupa todos los tipos de comprobantes de salida
        $salida = implode(",", $codigosSalida);

        $sqlComprobantesSalida = "SELECT D.numerotipo, D.tipo_comp, D.numacti, D.cantarticulo, D.valcredito, D.cuenta FROM comprobante_det AS D WHERE D.tipo_comp IN ($salida) AND D.centrocosto = '$cc' AND D.bodega_ubicacion = '$bodega' AND D.valcredito != 0 AND D.numacti = '$codArticulo'";
        $resComprobantesSalida = mysqli_query($linkbd, $sqlComprobantesSalida);
        while ($rowComprobantesSalida = $resComprobantesSalida instanceof \mysqli_result ? mysqli_fetch_row($resComprobantesSalida) : null) {
            
            $sqlCab = "SELECT fecha FROM comprobante_cab WHERE numerotipo = $rowComprobantesSalida[0] AND tipo_comp = $rowComprobantesSalida[1]";
            $rowCab = ($legacyQueryResult = mysqli_query($linkbd, $sqlCab)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $fecha = $rowCab[0];

            $sqlTipoComprobante = "SELECT nombre FROM tipo_comprobante WHERE codigo = '$rowComprobantesSalida[1]'";
            $rowTipoComprobante = ($legacyQueryResult = mysqli_query($linkbd, $sqlTipoComprobante)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $tipoComprobante = $rowComprobantesSalida[1] . " - " . $rowTipoComprobante[0];

            $temp = [];

            $temp[] = $codArticulo;
            $temp[] = $tipoComprobante;
            $temp[] = $rowComprobantesSalida[0];
            $temp[] = $fecha;
            $temp[] = $rowComprobantesSalida[4];
            $temp[] = "0";
            $temp[] = $rowComprobantesSalida[3];
            $temp[] = "0";
            $temp[] = $rowComprobantesSalida[5];
            array_push($historial, $temp);
        }

        array_sort_by($historial, 3, $order = SORT_ASC);

        foreach ($historial as $key => $value) {

            if ($key == 0) {

                $saldo = 0;
            }
            else {
                $saldo = $saldoAnterior;
            }

            if (intval($historial[$key][5]) != 0) {
                $historial[$key][7] = $saldo + intval($historial[$key][5]);
            }
            else if (intval($historial[$key][6]) != 0) {
                $historial[$key][7] = $saldo - intval($historial[$key][6]);
            }

            $saldoAnterior = intval($historial[$key][7]);
        }

        $out['historial'] = $historial; 
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();