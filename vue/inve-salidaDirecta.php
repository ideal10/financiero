<?php
require_once __DIR__.'/../vendor/autoload.php';
App\Http\LoginRequired::check();
    require '../comun.inc';
    require '../funciones.inc';
    require '../funcionesSP.inc.php';
    header('Cache-control: private'); // Arregla IE 6
    header("Cache-control: no-cache, no-store, must-revalidate");
    header("Content-Type: text/html;charset=utf8");
    date_default_timezone_set('America/Bogota');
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

    if($action == 'show')
    {
        $bodegas = [];
        $centroCostos = [];
        $destinoSalida = [];
        $sectores = [];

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

        $sqlSectores = "SELECT S.nombre, CS.id_cuenta FROM ccpet_cuentasectores AS CS INNER JOIN ccpetsectores AS S ON CS.id_sector = S.codigo";
        $resSectores = mysqli_query($linkbd, $sqlSectores);
        while ($rowSectores = $resSectores instanceof \mysqli_result ? mysqli_fetch_row($resSectores) : null) {

            array_push($sectores, $rowSectores);
        }

        $sqlDependencias = "SELECT codarea, nombrearea FROM planacareas WHERE estado = 'S' ORDER BY codarea ASC";
        $rowDependencias = ($legacyQueryResult = mysqli_query($linkbd, $sqlDependencias)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
    
        $out['bodegas'] = $bodegas;
        $out['centroCostos'] = $centroCostos;
        $out['sectores'] = $sectores;
        $out["dependencias"] = $rowDependencias;
    }

    if ($action == "searchTercero") {
        $documento = $_GET["documento"];
        $nombreTercero = buscatercero($documento);

        if ($nombreTercero != "") {
            $arrData = ["status" => true, "nombre" => $nombreTercero];       
        } else {
            $arrData = ["status" => false, "msg" => "Tercero no ha sido creado aún"];       
        }

        $out["tercero"] = $arrData;
    }

    if ($action == 'consecutivo') {

        $movimiento = $_GET['movimiento'];
        $sqlConsecutivo = "SELECT consec FROM almginventario WHERE tipomov = '$movimiento' AND tiporeg = '06' ORDER BY consec DESC";
        $rowConsecutivo = ($legacyQueryResult = mysqli_query($linkbd, $sqlConsecutivo)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $consecutivo = $rowConsecutivo[0] + 1;

        $out['consecutivo'] = $consecutivo;
    }

    if ($action == 'listaArticulos') {

        //Inicializa variables
        $bodega = $_GET['bodega'];
        $cc = $_GET['cc'];
        $modulo = 3;
        $listadoArticulos = [];

        $sqlArticulos = "SELECT 
        det.codart AS cod_articulo,
        SUM(det.cantidad_entrada) - SUM(det.cantidad_salida) AS saldo,
        SUM(CASE WHEN det.cantidad_entrada > 0 THEN det.valortotal ELSE 0 END) AS total_valor_entradas,
        SUM(CASE WHEN det.cantidad_salida > 0 THEN det.valortotal ELSE 0 END) AS total_valor_salidas
        FROM almginventario_det det
        INNER JOIN almginventario cab ON cab.consec = det.codigo AND cab.tipomov = det.tipomov AND cab.tiporeg = det.tiporeg
        WHERE det.bodega = 01 
        AND det.cc = 01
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

            array_push($listadoArticulos, $datos);
        }

        $out['articulos'] = $listadoArticulos;
    }

    if ($action == 'filtrarArticulos') {

        $keywordArticulo = $_POST['keywordArticulo'];
        $condicion = '';

        if ($keywordArticulo != '') {
            $condicion = "AND concat_ws('', grupoinven, codigo) LIKE '%$keywordArticulo%' ";
        }
        
        $bodega = $_POST['bodega'];
        $cc = $_POST['cc'];
        $modulo = 3;
        $codigosEntrada = [];
        $codigosSalida = [];
        $listadoArticulos = [];
        //Tipo de comprobantes
        
        //Entrada
        $sqlComprobanteEntrada = "SELECT codigo FROM tipo_comprobante WHERE id_cat = $modulo AND tipo_movimiento = 1";
        $resComprobanteEntrada = mysqli_query($linkbd, $sqlComprobanteEntrada);
        while ($rowComprobanteEntrada = $resComprobanteEntrada instanceof \mysqli_result ? mysqli_fetch_row($resComprobanteEntrada) : null) {
            $codigosEntrada[] = $rowComprobanteEntrada[0];
        }

        //Salida
        $sqlComprobanteSalida = "SELECT codigo FROM tipo_comprobante WHERE id_cat = $modulo AND tipo_movimiento = 2";
        $resComprobanteSalida = mysqli_query($linkbd, $sqlComprobanteSalida);
        while ($rowComprobanteSalida = $resComprobanteSalida instanceof \mysqli_result ? mysqli_fetch_row($resComprobanteSalida) : null) {
            $codigosSalida[] = $rowComprobanteSalida[0];
        }

        $sqlArticulos = "SELECT codigo, grupoinven, nombre, codunspsc FROM almarticulos WHERE estado = 'S' $condicion";
        $resArticulos = mysqli_query($linkbd, $sqlArticulos);
        while ($rowArticulos = $resArticulos instanceof \mysqli_result ? mysqli_fetch_assoc($resArticulos) : null) {
            $codArticulo = $rowArticulos['grupoinven'].$rowArticulos['codigo'];
            $valorEntradas = 0;
            $valorSalidas = 0;
            $saldoArticulo = 0;
            $valorTotalEntradas = 0;
            $valorTotalSalidas = 0;
            $datos = [];

            for ($i=0; $i < count($codigosEntrada); $i++) { 
                $sqlComprobantesEntrada = "SELECT SUM(cantarticulo), SUM(valdebito) FROM comprobante_det WHERE tipo_comp = $codigosEntrada[$i] AND numacti = '$codArticulo' AND centrocosto = '$cc' AND bodega_ubicacion = '$bodega' AND valdebito != 0";
                $rowComprobantesEntrada = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobantesEntrada)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                if ($rowComprobantesEntrada[0] != NULL) {
                    $valorEntradas += $rowComprobantesEntrada[0];
                    $valorTotalEntradas += $rowComprobantesEntrada[1];
                }
            }

            for ($i=0; $i < count($codigosSalida); $i++) { 
                $sqlComprobantesSalida = "SELECT SUM(cantarticulo), SUM(valcredito) FROM comprobante_det WHERE tipo_comp = $codigosSalida[$i] AND numacti = '$codArticulo' AND centrocosto = '$cc' AND bodega_ubicacion = '$bodega' AND valcredito != 0";
                $rowComprobantesSalida = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobantesSalida)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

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
                $rowGrupoInventario = ($legacyQueryResult = mysqli_query($linkbd, $sqlGrupoInventario)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                $sqlCuentaContableArticulo = "SELECT cuenta FROM conceptoscontables_det WHERE codigo = '$rowGrupoInventario[1]' AND tipo = 'AE' AND debito = 'S' ";
                $rowCuentaContableArticulo = ($legacyQueryResult = mysqli_query($linkbd, $sqlCuentaContableArticulo)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                $sqlArticulosDet = "SELECT unidad FROM almarticulos_det WHERE articulo = '$codArticulo'";
                $rowArticulosDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlArticulosDet)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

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

    if ($action == 'buscarArticulos') {

        $bodega = $_GET['bodega'];
        $cc = $_GET['cc'];
        $articulo = $_GET['articulo'];
        $modulo = 3;
        $codigosEntrada = [];
        $codigosSalida = [];
        $listadoArticulos = [];
        //Tipo de comprobantes
        
        //Entrada
        $sqlComprobanteEntrada = "SELECT codigo FROM tipo_comprobante WHERE id_cat = $modulo AND tipo_movimiento = 1";
        $resComprobanteEntrada = mysqli_query($linkbd, $sqlComprobanteEntrada);
        while ($rowComprobanteEntrada = $resComprobanteEntrada instanceof \mysqli_result ? mysqli_fetch_row($resComprobanteEntrada) : null) {
            $codigosEntrada[] = $rowComprobanteEntrada[0];
        }

        //Salida
        $sqlComprobanteSalida = "SELECT codigo FROM tipo_comprobante WHERE id_cat = $modulo AND tipo_movimiento = 2";
        $resComprobanteSalida = mysqli_query($linkbd, $sqlComprobanteSalida);
        while ($rowComprobanteSalida = $resComprobanteSalida instanceof \mysqli_result ? mysqli_fetch_row($resComprobanteSalida) : null) {
            $codigosSalida[] = $rowComprobanteSalida[0];
        }

        $sqlArticulos = "SELECT codigo, grupoinven, nombre, codunspsc FROM almarticulos WHERE estado = 'S' AND concat_ws('', grupoinven, codigo) LIKE '%$articulo%'";
        $resArticulos = mysqli_query($linkbd, $sqlArticulos);
        while ($rowArticulos = $resArticulos instanceof \mysqli_result ? mysqli_fetch_assoc($resArticulos) : null) {
            $codArticulo = $rowArticulos['grupoinven'].$rowArticulos['codigo'];
            $valorEntradas = 0;
            $valorSalidas = 0;
            $saldoArticulo = 0;
            $valorTotalEntradas = 0;
            $valorTotalSalidas = 0;
            $datos = [];

            for ($i=0; $i < count($codigosEntrada); $i++) { 
                $sqlComprobantesEntrada = "SELECT SUM(cantarticulo), SUM(valdebito) FROM comprobante_det WHERE tipo_comp = $codigosEntrada[$i] AND numacti = '$codArticulo' AND centrocosto = '$cc' AND bodega_ubicacion = '$bodega' AND valdebito != 0";
                $rowComprobantesEntrada = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobantesEntrada)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                if ($rowComprobantesEntrada[0] != NULL) {
                    $valorEntradas += $rowComprobantesEntrada[0];
                    $valorTotalEntradas += $rowComprobantesEntrada[1];
                }
            }

            for ($i=0; $i < count($codigosSalida); $i++) { 
                $sqlComprobantesSalida = "SELECT SUM(cantarticulo), SUM(valcredito) FROM comprobante_det WHERE tipo_comp = $codigosSalida[$i] AND numacti = '$codArticulo' AND centrocosto = '$cc' AND bodega_ubicacion = '$bodega' AND valcredito != 0";
                $rowComprobantesSalida = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobantesSalida)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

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
                $rowGrupoInventario = ($legacyQueryResult = mysqli_query($linkbd, $sqlGrupoInventario)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                $sqlCuentaContableArticulo = "SELECT cuenta FROM conceptoscontables_det WHERE codigo = '$rowGrupoInventario[1]' AND tipo = 'AE' AND debito = 'S' ";
                $rowCuentaContableArticulo = ($legacyQueryResult = mysqli_query($linkbd, $sqlCuentaContableArticulo)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                $sqlArticulosDet = "SELECT unidad FROM almarticulos_det WHERE articulo = '$codArticulo'";
                $rowArticulosDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlArticulosDet)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                $saldoValorTotal = $valorTotalEntradas - $valorTotalSalidas;
                $valorUnitario = $saldoValorTotal / $saldoArticulo;

                
            }
            else {

            }
        }

    }

    if ($action == 'buscarContrucciones') {
        
        $contrucciones = [];

        $sqlContruccion = "SELECT orden, fecha, descripcion, cuenta FROM acti_construccion WHERE estado = 'S' ORDER BY orden ASC";
        $resContruccion = mysqli_query($linkbd, $sqlContruccion);
        while ($rowContruccion = $resContruccion instanceof \mysqli_result ? mysqli_fetch_row($resContruccion) : null) {
            array_push($contrucciones, $rowContruccion);
        }

        $out['contrucciones'] = $contrucciones;
    }

    if ($action == 'buscarMontajes') {
        
        $montajes = [];

        $sqlMontajes = "SELECT orden, fecha, descripcion, supervisor, cuenta FROM acti_montajes WHERE estado = 'S' ORDER BY orden ASC";
        $resMontajes = mysqli_query($linkbd, $sqlMontajes);
        while ($rowMontajes = $resMontajes instanceof \mysqli_result ? mysqli_fetch_row($resMontajes) : null) {

            array_push($montajes, $rowMontajes);
        }

        $out['montajes'] = $montajes;
    }

    if($action == 'buscarCuentasDebito') {

        $modulo = "5";
        $destino = $_GET['destino'];
        
        if ($destino == 'AG' || $destino == 'AC' || $destino == 'AP') {

            $cuentas = [];
            $cc = $_GET['cc'];

            $sqlConceptosContables = "SELECT CC.codigo, CC.nombre, CCD.cuenta FROM conceptoscontables AS CC INNER JOIN conceptoscontables_det AS CCD ON CCD.codigo = CC.codigo WHERE CC.modulo = $modulo AND CC.tipo = '$destino' AND CCD.tipo = '$destino' AND CCD.cc = '$cc' ORDER BY CCD.fechainicial DESC";
            $resConceptosContables = mysqli_query($linkbd, $sqlConceptosContables);
            while ($rowConceptosContables = $resConceptosContables instanceof \mysqli_result ? mysqli_fetch_row($resConceptosContables) : null) {
                
                array_push($cuentas, $rowConceptosContables);
            }
            
            $out['cuentas'] = $cuentas;
        }

        if ($destino == 'AI') {

            $cuentas = [];
            $sector = $_GET['sector'];
            $cc = $_GET['cc'];

            $sqlConceptosContables = "SELECT CC.codigo, CC.nombre, CCD.cuenta FROM conceptoscontables AS CC INNER JOIN conceptoscontables_det AS CCD ON CCD.codigo = CC.codigo WHERE CC.modulo = $modulo AND CC.tipo = '$destino' AND CCD.tipo = '$destino' AND CCD.cc = '$cc' AND CCD.cuenta LIKE '$sector%' ORDER BY CCD.fechainicial DESC";
            $resConceptosContables = mysqli_query($linkbd, $sqlConceptosContables);
            while ($rowConceptosContables = $resConceptosContables instanceof \mysqli_result ? mysqli_fetch_row($resConceptosContables) : null) {
                
                array_push($cuentas, $rowConceptosContables);
            }
            
            $out['cuentas'] = $cuentas;
        }
    }

    if ($action == 'guardar') {
        \Modules\Almacen\Inventario\Corte::detenerEscritura();

       
        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $f);
        $fecha = $f[3]."-".$f[2]."-".$f[1];

        $sqlr = "SELECT count(*) From dominios dom  where dom.nombre_dominio = 'PERMISO_MODIFICA_DOC'  and dom.valor_final <= '$fecha'  AND dom.valor_inicial =  '$_SESSION[cedulausu]' ";
        $res = mysqli_query($linkbd,$sqlr);
        $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

        if ($row[0] > 0) {

            $out['bloqueo'] = true;

            $sqlEntidad = "SELECT nit FROM configbasica";
            $rowEntidad = ($legacyQueryResult = mysqli_query($linkbd, $sqlEntidad)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $nitEntidad = $rowEntidad[0];
            $tipoComprobante = '65';

            $usuario = $_SESSION['cedulausu'];
            $tipoMovimiento = $_POST['tipoMovimiento'];
            $consecutivo = $_POST['consecutivo'];
            $vigencia = $_POST['vigencia'];
            $descripcion = $_POST['descripcion'];
            $totalSalida = $_POST['totalSalida'];
            $bodega = $_POST['bodega'];
            $terceroDestino = $_POST["tercero"];
            $codDependencia = $_POST["cod_dependencia"];

            //var_dump($_POST['detalles']);
            /* The issue and its voucher (type 65, through VoucherStore) are written in one transaction. */
            $linkbd->begin_transaction();
            $sqlInventarioCabecera = "INSERT INTO almginventario (consec, fecha, tipomov, tiporeg, valortotal, usuario, estado, nombre, bodega1, bodega2, vigenciadoc, tercero, cod_dependencia) VALUES ('$consecutivo', '$fecha', '$tipoMovimiento', '06', $totalSalida, '$usuario', 'S', '$descripcion', '$bodega', '$bodega', '$vigencia', '$terceroDestino', '$codDependencia')";
            mysqli_query($linkbd, $sqlInventarioCabecera);        

            $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $tipoComprobante, (int) $consecutivo);
            $draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fecha, (string) $descripcion);
            
            for($x = 0; $x < count((array) $_POST["detalles"]); $x++) {
                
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


                $extra = ['asset_number' => (float) $codigoArticulo, 'quantity' => (float) $cantidadSalida, 'warehouse_location' => (string) $bodega];

                //ComprobanteDebito
                $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $codigoCuentaContable, (string) $nitEntidad, (string) $centroCostosArticulo, (string) $descripcion, (float) $valorTotal, 0.0, $extra));

                //ComprobanteCredito
                $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaContableArticulo, (string) $nitEntidad, (string) $centroCostosArticulo, (string) $descripcion, 0.0, (float) $valorTotal, $extra));
            }

            $resultadoComprobante = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::saveForUser($voucherKey, $linkbd, (string) $usuario);
            if ($resultadoComprobante['status']) {
                $linkbd->commit();
                $out['insertaBien'] = true;
            } else {
                $linkbd->rollback();
                $out['insertaBien'] = false;
                $out['msg'] = $resultadoComprobante['msg'];
            }
        }
        else {

        }
    }

    if ($action == "buscaSalidas") {
        
        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fechaRev"], $f);
        $fechaRev = $f[3]."-".$f[2]."-".$f[1];

        $salidas = [];
        
        $sqlSalidas = "SELECT consec, fecha, nombre, valortotal FROM almginventario WHERE tipomov = '2' AND tiporeg = '06' AND fecha <= '$fechaRev' AND estado = 'S' ORDER BY consec DESC";
        $resSalidas = mysqli_query($linkbd, $sqlSalidas);
        while ($rowSalidas = $resSalidas instanceof \mysqli_result ? mysqli_fetch_row($resSalidas) : null) {
            
            array_push($salidas, $rowSalidas);
        }

        $out['salidas'] = $salidas;
    }

    if ($action == "buscaDatosSalida") {
        
        $consecutivo = $_POST['consecutivo'];
        $tipoMov = "2";
        $tipoReg = "06";
        $listadoArticulos = [];
        $total = 0;

        $sqlAlmacen = "SELECT codart, cantidad_salida, valorunit, valortotal, unidad, bodega, cc, codcuentacre, concepto FROM almginventario_det WHERE codigo = '$consecutivo' AND tipomov = '$tipoMov' AND tiporeg = '$tipoReg'";
        $resAlmacen = mysqli_query($linkbd, $sqlAlmacen);
        while ($rowAlmacen = $resAlmacen instanceof \mysqli_result ? mysqli_fetch_assoc($resAlmacen) : null) {
            
            $datosTemp = [];
            $codArticulo = $grupo = $codigo = $bodega = $unidad = $cc = "";
            $cantidad = $valorUni = $subTotal;

            $codArticulo = $rowAlmacen['codart'];
            $grupo = substr($codArticulo, 0, -5);
            $codigo = substr($codArticulo, 4);
            $bodega = $rowAlmacen['bodega'];
            $unidad = $rowAlmacen['unidad'];
            $cc = $rowAlmacen['cc'];
            $cantidad = $rowAlmacen['cantidad_salida'];
            $valorUni = $rowAlmacen['valorunit'];
            $subTotal = $rowAlmacen['valortotal'];
            $cuentaCredito = $rowAlmacen['codcuentacre'];
            $cuentaDebito = $rowAlmacen['concepto'];
            $total += $rowAlmacen['valortotal'];

            $sqlName = "SELECT nombre FROM almarticulos WHERE codigo = '$codigo' AND grupoinven = '$grupo'";
            $resName = mysqli_query($linkbd, $sqlName);
            $rowName = $resName instanceof \mysqli_result ? mysqli_fetch_assoc($resName) : null;

            $codName = $rowName['nombre'];

            $datosTemp[] = $bodega;
            $datosTemp[] = $cc;
            $datosTemp[] = $codArticulo;
            $datosTemp[] = $codName;
            $datosTemp[] = $unidad;
            $datosTemp[] = $cantidad;
            $datosTemp[] = $valorUni;
            $datosTemp[] = $subTotal;
            $datosTemp[] = $cuentaCredito;
            $datosTemp[] = $cuentaDebito;
            array_push($listadoArticulos, $datosTemp);
        }

        $out['listadoArticulos'] = $listadoArticulos;
        $out['total'] = $total;
    }

    if ($action == "guardarRev") {
        \Modules\Almacen\Inventario\Corte::detenerEscritura();

        $fecha = $consecutivo = $documento = "";
        $total = 0;
        $listaArticulos = $valuesInve = $valuesCont = [];

        $sqlEntidad = "SELECT nit FROM configbasica";
        $rowEntidad = ($legacyQueryResult = mysqli_query($linkbd, $sqlEntidad)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

        $nitEntidad = $rowEntidad[0];

        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fechaRev"], $f);
        $fecha = $f[3]."-".$f[2]."-".$f[1];
        $vigencia = $f[3];
        $consecutivo = $_POST['consecutivo'];
        $documento = $_POST['documento'];
        $total = $_POST['valorDocumento'];
        $listaArticulos = $_POST['listaArticulos'];
        $usuario = $_SESSION['cedulausu'];
        $descripcion = "REVERSIÓN DE LA SALIDA DIRECTA NÚMERO $documento";
        $tipoComprobante = "2065";

        $sqlr = "SELECT count(*) From dominios dom  where dom.nombre_dominio = 'PERMISO_MODIFICA_DOC'  and dom.valor_final <= '$fecha'  AND dom.valor_inicial =  '$usuario' ";
        $res = mysqli_query($linkbd,$sqlr);
        $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

        if ($row[0] >= 1) {

            $sqlInveCab = "INSERT INTO almginventario (fecha, tipomov, tiporeg, valortotal, usuario, estado, nombre, consec, vigenciadoc) VALUES ('$fecha', '4', '06', $total, '$usuario', 'S', '$descripcion', $consecutivo, '$vigencia')";
            
            /* The reversal voucher (type 2065, through VoucherStore) is written with the reversal in one transaction. */
            $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $tipoComprobante, (int) $consecutivo);
            $draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fecha, $descripcion);

            $sql_update = "UPDATE almginventario SET estado = 'R' WHERE tipomov = 2 AND tiporeg = '06' AND consec = $documento";

            foreach ($listaArticulos as $i => $articulos) {
                
                $bodega = $cc = $codArticulo = $unidadMedidad = "";
                $cantidad = $valorUnitario = $valorTotal = 0;

                $bodega = $articulos[0];
                $cc = $articulos[1];
                $codArticulo = $articulos[2];
                $unidadMedida = $articulos[4];
                $cantidad = $articulos[5];
                $valorUnitario = $articulos[6];
                $valorTotal = $articulos[7];
                $cuentaCredito = $articulos[8];
                $cuentaDebito = $articulos[9];

                $valuesInve[] = "($consecutivo, '$codArticulo', $cantidad, $valorUnitario, $valorTotal, '$unidadMedida', '4', '06', '$bodega', '$cuentaCredito', '$cc', '$cuentaDebito')";
                $extra = ['asset_number' => (float) $codArticulo, 'quantity' => (float) $cantidad, 'warehouse_location' => (string) $bodega];
                $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaCredito, (string) $nitEntidad, (string) $cc, $descripcion, 0.0, (float) $valorTotal, $extra));
                $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaDebito, (string) $nitEntidad, (string) $cc, $descripcion, (float) $valorTotal, 0.0, $extra));
            }

            $sqlInve = "INSERT INTO almginventario_det (codigo, codart, cantidad_entrada, valorunit, valortotal, unidad, tipomov, tiporeg, bodega, codcuentacre, cc, concepto) VALUES \n" . implode(",\n", $valuesInve);

            $linkbd->begin_transaction();
            mysqli_query($linkbd, $sqlInveCab);
            mysqli_query($linkbd, $sql_update);
            mysqli_query($linkbd, $sqlInve);

            $resultadoComprobante = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::saveForUser($voucherKey, $linkbd, (string) $usuario);
            if ($resultadoComprobante['status']) {
                $linkbd->commit();
                $out['respuesta'] = "0";
            } else {
                $linkbd->rollback();
                $out['respuesta'] = "2";
                $out['msg'] = $resultadoComprobante['msg'];
            }
        }
        else {
            //Fecha bloqueada
            $out['respuesta'] = "1";
        }
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();