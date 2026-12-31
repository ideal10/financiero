<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED: the backend of the CDP-from-request screen
 * (ccp-solicitudcdp.php), whose actions now live in CdpSolicitudController
 * (presupuesto/procesos/cdp/solicitud/*). The RP básico screen called its
 * tieneCpc action until it moved to RpBasicoController, which reads the
 * CPC classifier itself; nothing posts here any more, so it answers 410
 * Gone. The code below is kept only as a record.
 */
http_response_code(410);
exit;
?>
<?php
require_once '../../comun.inc';
require '../../funciones.inc';
require '../../validaciones.inc';
require '../../vue/presupuesto_ccp/funcionesccp.inc.php';
require '../../Librerias/core/Helpers.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");


$out = ['error' => false];

$maxVersion = ultimaVersionGastosCCPET();

$action = "show";
$mysql = getConexion();

if (isset($_GET['action'])) {
    $action = $_GET['action'];
}

if ($action == 'show') {

    $tiposDeMovimiento = [];

    $user = $_SESSION['cedulausu'];
    $sql = "SELECT * FROM permisos_movimientos WHERE usuario='$user' AND estado='T' ";
    $res = mysqli_query($linkbd, $sql);
    $num = $res instanceof \mysqli_result ? mysqli_num_rows($res) : null;
    if ($num == 1) {
        $sqlr = "SELECT id, codigo, descripcion FROM tipo_movdocumentos WHERE estado='S' AND modulo=3 AND (id='2' OR id='4')";
        $resp = mysqli_query($linkbd, $sqlr);
        while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
            $unionMovimiento = '';
            $codigoMovimiento = [];

            $unionMovimiento = $row[0] . "" . $row[1];

            array_push($codigoMovimiento, $unionMovimiento);
            array_push($codigoMovimiento, $row[2]);

            array_push($tiposDeMovimiento, $codigoMovimiento);
        }
    } else {
        $sql = "SELECT codmov,tipomov FROM permisos_movimientos WHERE usuario='$user' AND estado='S' AND modulo='3' AND transaccion='PGA' ";
        $res = mysqli_query($linkbd, $sql);
        while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
            array_push($tiposDeMovimiento, $row);
        }
    }

    $out['tiposDeMovimiento'] = $tiposDeMovimiento;
}

if ($action == 'solicitudesCdp') {

    $solicitudesCdp = [];
    $sqlr = "SELECT * FROM plan_solicitud_cdp WHERE estado = 'S' ORDER BY consecutivo DESC";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($solicitudesCdp, $row);
    }

    $sql = "SELECT MAX(fecha) AS fecha FROM ccpetcdp WHERE estado = 'S'";
    $res = mysqli_query($linkbd, $sql);
    $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
    $out['fechaMax'] = $row[0];


    $out['solicitudesCdp'] = $solicitudesCdp;

    $areas = [];
    $sqlr = "SELECT codarea AS codigo, nombrearea AS nombre FROM planacareas WHERE estado = 'S' ORDER BY codarea";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($areas, $row);
    }

    $out['areas'] = $areas;
}

if ($action == 'seleccionarSolicitud') {

    $detalles = [];

    $tiposDegasto = [
        '1' => 'Funcionamiento',
        '2' => 'Servicios de la deuda',
        '3' => 'Inversion',
    ];

    $idSolicitud = $_GET['solicitudId'];


    $sqlrDep = "SELECT id_seccion_presupuestal, nombre FROM ".\Modules\Presupuesto\Dependencias\CatalogoDependencias::UNA_POR_CODIGO." dep WHERE estado = 'S'";
    $resDep = mysqli_query($linkbd, $sqlrDep);
    while ($rowDep = $resDep instanceof \mysqli_result ? mysqli_fetch_row($resDep) : null) {
        $dependencias[$rowDep[0]] = $rowDep[1];
    }

    $sqlrVig = "SELECT codigo, nombre FROM ccpet_vigenciadelgasto";
    $resVig = mysqli_query($linkbd, $sqlrVig);
    while ($rowVig = $resVig instanceof \mysqli_result ? mysqli_fetch_row($resVig) : null) {
        $vigencias[$rowVig[0]] = $rowVig[1];
    }



    $sqlr = "SELECT * FROM plan_solicitud_cdp_det WHERE id_solicitud_cdp = '$idSolicitud'";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {

        $det = [];

        $tipoGasto = $tiposDegasto[$row[2]];
        $dependencia = $row[3];
        $nombreDependencia = $dependencias[$dependencia];
        $medio_pago = $row[4];
        $vigencia_gasto = $row[5];
        $nombreVigencia = $vigencias[$vigencia_gasto];

        $idBpim = $row[10];

        $sqlrBpim = "SELECT codigo, nombre FROM ccpproyectospresupuesto WHERE id = '$idBpim'";
        $resBpim = mysqli_query($linkbd, $sqlrBpim);
        $rowBpim = $resBpim instanceof \mysqli_result ? mysqli_fetch_row($resBpim) : null;

        $proyecto = $rowBpim[0];
        $nombreProyecto = $rowBpim[1];

        $indicador = $row[9];

        $sqlrInd = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$indicador'";
        $resInd = mysqli_query($linkbd, $sqlrInd);
        $rowInd = $resInd instanceof \mysqli_result ? mysqli_fetch_row($resInd) : null;

        $indicadorProducto = $rowInd[0];

        $cuentaCcpet = $row[6];
        $sqlrCcpet = "SELECT nombre FROM cuentasccpet WHERE codigo = '$cuentaCcpet' AND version = $maxVersion";
        $resCcpet = mysqli_query($linkbd, $sqlrCcpet);
        $rowCcpet = $resCcpet instanceof \mysqli_result ? mysqli_fetch_row($resCcpet) : null;

        $nombreCuenta = $rowCcpet[0];

        $fuente = $row[7];

        $sqlrFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$fuente'";
        $resFuente = mysqli_query($linkbd, $sqlrFuente);
        $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;

        $nombreFuente = $rowFuente[0];

        $cpc = $row[8];

        $digitoInicial = substr($cpc, 0, 1);
        $nombreCpc = '';
        if ($digitoInicial >= 5) {
            $sqlrCpc = "SELECT titulo FROM ccpetservicios WHERE GRUPO = '$cpc'";
            $resCpc = mysqli_query($linkbd, $sqlrCpc);
            $rowCpc = $resCpc instanceof \mysqli_result ? mysqli_fetch_row($resCpc) : null;
            $nombreCpc = $rowCpc[0];
        } else {
            $sqlrCpc = "SELECT titulo FROM ccpetbienestransportables WHERE GRUPO = '$cpc'";
            $resCpc = mysqli_query($linkbd, $sqlrCpc);
            $rowCpc = $resCpc instanceof \mysqli_result ? mysqli_fetch_row($resCpc) : null;
            $nombreCpc = $rowCpc[0];
        }

        $divipola = '';
        $chip = '';

        $valor = $row[13];

        $detSectorial = $row[11];
        $meta = $row[15];

        array_push($det, $tipoGasto);
        array_push($det, $dependencia);
        array_push($det, $nombreDependencia);
        array_push($det, $medio_pago);
        array_push($det, $vigencia_gasto);
        array_push($det, $nombreVigencia);
        array_push($det, $proyecto);
        array_push($det, $nombreProyecto);
        array_push($det, $indicador);
        array_push($det, $indicadorProducto);
        array_push($det, $cuentaCcpet);
        array_push($det, $nombreCuenta);
        array_push($det, $fuente);
        array_push($det, $nombreFuente);
        array_push($det, $cpc);
        array_push($det, $nombreCpc);
        array_push($det, $divipola);
        array_push($det, $chip);
        array_push($det, $valor);
        array_push($det, $detSectorial);
        array_push($det, $meta);


        array_push($detalles, $det);
    }

    $out['detalles'] = $detalles;
}

if ($action == 'sectores') {
    $sectores = [];

    $sqlr = "SELECT codigo, nombre FROM ccpetsectores ORDER BY codigo ASC";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($sectores, $row);
    }

    $out['sectores'] = $sectores;
}

if ($action == 'programas') {
    $programas = [];

    $sqlr = "SELECT codigo, nombre, codigo_subprograma, nombre_subprograma FROM ccpetprogramas ORDER BY codigo ASC";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($programas, $row);
    }

    $out['programas'] = $programas;
}

if ($action == 'productos') {
    $productos = [];

    $sqlr = "SELECT cod_producto, producto FROM ccpetproductos ORDER BY cod_producto ASC";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($productos, $row);
    }

    $out['productos'] = $productos;
}

if ($action == 'seleccionarConsecutivo') {

    $consecutivo = 0;
    $sqlr = "SELECT MAX(consvigencia) FROM ccpetcdp WHERE vigencia=$_GET[vigencia] AND tipo_mov='201'";
    $res = mysqli_query($linkbd, $sqlr);
    while ($res && ($r = mysqli_fetch_row($res))) {
        $maximo = $r[0];
    }
    if (!$maximo) {
        $consecutivo = 1;
    } else {
        $consecutivo = $maximo + 1;
    }

    $out['consecutivo'] = $consecutivo;
}

if ($action == 'cargarVigencia') {

    $vigencia = vigencia_usuarios($_SESSION['cedulausu']);
    $out['vigencia'] = $vigencia;
}

if ($action == 'cargarTiposDeGasto') {

    $tiposDeGasto = [];

    $sqlr = "SELECT * FROM ccpettipo_gasto WHERE estado = 'S'";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($tiposDeGasto, $row);
    }

    $out['tiposDeGasto'] = $tiposDeGasto;
}

if ($action == 'cargarCuentas') {

    $cuentasCcpet = [];
    $inicioCuenta = $_GET['inicioCuenta'];
    $sqlr = "SELECT * FROM cuentasccpet WHERE version = $maxVersion AND codigo LIKE '$inicioCuenta%' ORDER BY id ASC";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($cuentasCcpet, $row);
    }

    $out['cuentasCcpet'] = $cuentasCcpet;
}

if ($action == 'cargarProgramaticos') {

    $cuentasCcpet = [];

    $programaticos = [];
    $proyecto = $_GET['proyecto'];
    $sqlr = "SELECT id FROM ccpproyectospresupuesto WHERE codigo = '$proyecto'";
    $res = mysqli_query($linkbd, $sqlr);

    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        $sqlrP = "SELECT indicador FROM ccpproyectospresupuesto_productos WHERE codproyecto = '$row[0]' GROUP BY indicador";
        $resP = mysqli_query($linkbd, $sqlrP);
        $programatico = [];
        while ($rowP = $resP instanceof \mysqli_result ? mysqli_fetch_row($resP) : null) {
            $programatico = [];
            $sqlrNom = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$rowP[0]'";
            $resNom = mysqli_query($linkbd, $sqlrNom);
            $rowNom = $resNom instanceof \mysqli_result ? mysqli_fetch_row($resNom) : null;
            array_push($programatico, $rowP[0]);
            array_push($programatico, $rowNom[0]);

            array_push($programaticos, $programatico);
        }
    }


    $out['programaticos'] = $programaticos;
}

if ($action == 'cargarProyecto') {

    $proyectosCcpet = [];
    $vigencia = $_GET['vigencia'];
    $sqlr = "SELECT * FROM ccpproyectospresupuesto WHERE vigencia = '$vigencia'";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($proyectosCcpet, $row);
    }

    $out['proyectosCcpet'] = $proyectosCcpet;
}

if ($action == 'validarCdpRev') {

    $cdpValido = false;
    $fecha = $_GET['fecha'];
    $vigencia = $_GET['vigencia'];
    $consvigencia = (int) $_GET['consvigencia'];
    $stmt = mysqli_prepare($linkbd, "SELECT consvigencia, vigencia, objeto FROM ccpetcdp WHERE vigencia = ? AND tipo_mov = '201' AND consvigencia = ? AND estado != 'N'");
    mysqli_stmt_bind_param($stmt, 'si', $vigencia, $consvigencia);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        $valorCDP = 0;
        $valorCDP = generaSaldoCDPccpetBasico($row[0], $row[1], $fecha);
        if ($valorCDP > 0) {
            $cdpValido = true;
        }
    }
    mysqli_stmt_close($stmt);

    $out['cdpValido'] = $cdpValido;
}

if ($action == 'buscarCuenta') {
    $cuenta = $_GET['cuenta'];
    $resultBusquedaCuenta = [];

    $sqlr = "SELECT nombre, tipo FROM cuentasccpet WHERE version = $maxVersion AND codigo = '$cuenta' ORDER BY id ASC";
    $res = mysqli_query($linkbd, $sqlr); //echo $sqlr;
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($resultBusquedaCuenta, $row);
    }

    $out['resultBusquedaCuenta'] = $resultBusquedaCuenta;
}

if ($action == 'buscarProyecto') {
    $proyecto = $_GET['proyecto'];
    $resultBusquedaProyecto = [];

    $sqlr = "SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = '$proyecto'";
    $res = mysqli_query($linkbd, $sqlr); //echo $sqlr;
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($resultBusquedaProyecto, $row);
    }

    $out['resultBusquedaProyecto'] = $resultBusquedaProyecto;
}

if ($action == 'buscarProgramatico') {
    $programatico = $_GET['programatico'];
    $resultBusquedaProgramatico = [];

    $sqlr = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$programatico'";
    $res = mysqli_query($linkbd, $sqlr); //echo $sqlr;
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($resultBusquedaProgramatico, $row);
    }

    $out['resultBusquedaProgramatico'] = $resultBusquedaProgramatico;
}

if ($action == 'buscarFuente') {
    $fuente = $_GET['fuente'];
    $resultBusquedaFuente = [];

    $sqlr = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE version = (SELECT MAX(version) FROM ccpet_fuentes_cuipo ) AND codigo_fuente = '$fuente' ";
    $res = mysqli_query($linkbd, $sqlr); //echo $sqlr;
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($resultBusquedaFuente, $row);
    }

    $out['resultBusquedaFuente'] = $resultBusquedaFuente;
}

if ($action == 'buscarDivipola') {
    $divipola = $_GET['divipola'];
    $resultBusquedaDivipola = [];

    $sqlr = "SELECT nombre FROM ccpet_divipolas WHERE version = (SELECT MAX(version) FROM ccpet_divipolas ) AND codigo = '$divipola'";
    $res = mysqli_query($linkbd, $sqlr); //echo $sqlr;
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($resultBusquedaDivipola, $row);
    }

    $out['resultBusquedaDivipola'] = $resultBusquedaDivipola;
}

if ($action == 'buscarChip') {
    $chip = $_GET['chip'];
    $resultBusquedaChip = [];

    $sqlr = "SELECT nombre FROM ccpet_chip WHERE version = (SELECT MAX(version) FROM ccpet_chip ) AND codigo = '$chip'";
    $res = mysqli_query($linkbd, $sqlr); //echo $sqlr;
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($resultBusquedaChip, $row);
    }

    $out['resultBusquedaChip'] = $resultBusquedaChip;
}

if ($action == 'buscarCpc') {
    $codigoCpc = $_GET['codigoCpc'];

    $resultBusquedaCpc = [];

    $rest = substr($codigoCpc, 0, 1);

    if ($rest <= 4) {
        $sqlr = "SELECT titulo FROM ccpetbienestransportables WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables ) AND grupo = '$codigoCpc'";
    } else {
        $sqlr = "SELECT titulo FROM ccpetservicios WHERE version = (SELECT MAX(version) FROM ccpetservicios ) AND grupo = '$codigoCpc'";
    }

    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($resultBusquedaCpc, $row);
    }


    $out['resultBusquedaCpc'] = $resultBusquedaCpc;
}



if ($action == 'filtrarCuentas') {

    $keywordCuenta = $_POST['keywordCuenta'];

    $cuentasCcpet = [];
    $inicioCuenta = $_GET['inicioCuenta'];

    $sqlr = "SELECT * FROM cuentasccpet WHERE version = $maxVersion AND codigo LIKE '$inicioCuenta%' AND concat_ws(' ', codigo, nombre) LIKE '%$keywordCuenta%' ORDER BY id ASC"; //echo $sqlr;
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($cuentasCcpet, $row);
    }

    $out['cuentasCcpet'] = $cuentasCcpet;
}

if ($action == 'filtrarProyectos') {

    $keywordProyecto = $_POST['keywordProyecto'];

    $proyectosCcpet = [];
    $vigencia = $_GET['vigencia'];
    $sqlr = "SELECT * FROM ccpproyectospresupuesto WHERE vigencia = '$vigencia' AND concat_ws(' ', codigo, nombre) LIKE '%$keywordProyecto%'";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($proyectosCcpet, $row);
    }

    $out['proyectosCcpet'] = $proyectosCcpet;
}

if ($action == 'cargarFuentes') {

    $fuentes = [];
    $sqlrMaxFuente = "SELECT MAX(version) FROM ccpet_fuentes_cuipo";
    $resMaxFuente = mysqli_query($linkbd, $sqlrMaxFuente);
    $rowMaxFuente = $resMaxFuente instanceof \mysqli_result ? mysqli_fetch_row($resMaxFuente) : null;

    $cuenta = $_GET['cuenta'];
    $tipoGasto = $_GET['tipoGasto'];
    $proyecto = $_GET['proyecto'];
    $programatico = $_GET['programatico'];

    //echo $_GET['programatico'];

    if ($tipoGasto != '3') {
        $sql = "SELECT ccp_f.codigo_fuente, ccp_f.nombre FROM ccpet_fuentes_cuipo AS ccp_f, ccpetinicialgastosfun AS ccp_g_i WHERE ccp_f.version = '$rowMaxFuente[0]' AND ccp_f.codigo_fuente =  ccp_g_i.fuente AND ccp_g_i.cuenta = '$cuenta' AND ccp_g_i.valor > 0 GROUP BY ccp_f.codigo_fuente";
    } else {
        $sql = "SELECT ccp_f.codigo_fuente, ccp_f.nombre FROM ccpet_fuentes_cuipo AS ccp_f, ccpproyectospresupuesto AS ccp_g_i, ccpproyectospresupuesto_presupuesto AS cpp_g_i_d WHERE ccp_f.version = '$rowMaxFuente[0]' AND ccp_f.codigo_fuente =  cpp_g_i_d.id_fuente AND ccp_g_i.codigo = '$proyecto' AND (cpp_g_i_d.valorcsf > 0 OR cpp_g_i_d.valorssf > 0) AND cpp_g_i_d.indicador_producto = '$programatico' AND ccp_g_i.id = cpp_g_i_d.codproyecto GROUP BY ccp_f.codigo_fuente";
    }

    //echo $sql;
    $res = mysqli_query($linkbd, $sql);

    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($fuentes, $row);
    }

    $sqlrAd = "SELECT ccp_f.codigo_fuente, ccp_f.nombre FROM ccpet_fuentes_cuipo AS ccp_f, ccpet_adiciones AS ccp_ad WHERE ccp_f.version = '$rowMaxFuente[0]' AND ccp_f.codigo_fuente = ccp_ad.fuente AND ccp_ad.cuenta LIKE '%$cuenta%' AND ccp_ad.bpim LIKE '%$proyecto%' AND  ccp_ad.programatico LIKE '%$programatico%' GROUP BY ccp_f.codigo_fuente ";

    $resAd = mysqli_query($linkbd, $sqlrAd);

    while ($rowAd = $resAd instanceof \mysqli_result ? mysqli_fetch_row($resAd) : null) {
        array_push($fuentes, $rowAd);
    }

    $sqlrCred = "SELECT ccp_f.codigo_fuente, ccp_f.nombre FROM ccpet_fuentes_cuipo AS ccp_f, ccpet_traslados AS ccp_cred WHERE ccp_f.version = '$rowMaxFuente[0]' AND ccp_cred.tipo='C' AND ccp_f.codigo_fuente = ccp_cred.fuente AND ccp_cred.cuenta LIKE '%$cuenta%' AND ccp_cred.bpim LIKE '%$proyecto' AND ccp_cred.programatico LIKE '%$programatico%' GROUP BY ccp_f.codigo_fuente";

    $resCred = mysqli_query($linkbd, $sqlrCred);

    while ($rowCred = $resCred instanceof \mysqli_result ? mysqli_fetch_row($resCred) : null) {
        array_push($fuentes, $rowCred);
    }

    $out['fuentes'] = $fuentes;
}

if ($action == 'cargarDivipolas') {

    $divipolas = [];
    $sql = "SELECT codigo, nombre FROM ccpet_divipolas WHERE version = (SELECT MAX(version) FROM ccpet_divipolas )";
    $res = mysqli_query($linkbd, $sql);

    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($divipolas, $row);
    }

    $out['divipolas'] = $divipolas;
}

if ($action == 'cargarChips') {

    $chips = [];
    $sql = "SELECT codigo, nombre FROM ccpet_chip WHERE version = (SELECT MAX(version) FROM ccpet_chip )";
    $res = mysqli_query($linkbd, $sql);

    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($chips, $row);
    }

    $out['chips'] = $chips;
}

if ($action == 'filtrarFuentes') {

    $keywordFuente = $_POST['keywordFuente'];

    $sql = "SELECT codigo_fuente, nombre FROM ccpet_fuentes_cuipo WHERE concat_ws(' ', codigo_fuente, nombre) LIKE '%$keywordFuente%' AND version = (SELECT MAX(version) FROM ccpet_fuentes_cuipo )";
    $res = mysqli_query($linkbd, $sql);

    $fuentes = [];

    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($fuentes, $row);
    }

    $out['fuentes'] = $fuentes;
}

if ($action == 'filtrarDivipolas') {

    $keywordDivipola = $_POST['keywordDivipola'];

    $sql = "SELECT codigo, nombre FROM ccpet_divipolas WHERE concat_ws(' ', codigo, nombre) LIKE '%$keywordDivipola%' AND version = (SELECT MAX(version) FROM ccpet_divipolas )";
    $res = mysqli_query($linkbd, $sql);
    $divipolas = [];

    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($divipolas, $row);
    }

    $out['divipolas'] = $divipolas;
}

if ($action == 'filtrarChips') {

    $keywordChip = $_POST['keywordChip'];

    $sql = "SELECT codigo, nombre FROM ccpet_chip WHERE concat_ws(' ', codigo, nombre) LIKE '%$keywordChip%' AND version = (SELECT MAX(version) FROM ccpet_chip )";
    $res = mysqli_query($linkbd, $sql);
    $chips = [];

    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        array_push($chips, $row);
    }

    $out['chips'] = $chips;
}


//[rubro, fuente, vigencia, tipo_gasto, seccion_presupuestal, medio_pago, vigencia_gasto]
if ($action == 'saldoPorCuenta') {

    $parametros = [
        'rubro' => $_POST['rubro'],
        'fuente' => $_POST['fuente'],
        'vigencia' => $_POST['vigencia'],
        'tipo_gasto' => $_POST['tipo_gasto'],
        'seccion_presupuestal' => $_POST['seccion_presupuestal'],
        'medio_pago' => $_POST['medio_pago'],
        'vigencia_gasto' => $_POST['vigencia_gasto'],

        'codProyecto' => $_POST['codProyecto'],
        'programatico' => $_POST['programatico'],
    ];

    $saldoPorCuenta = 0;

    $saldoPorCuenta = saldoPorRubro($parametros);

    $out['saldoPorCuenta'] = round($saldoPorCuenta, 2);
}



if ($action == 'guardarCdp' && checkPermiso("w","presupuesto/procesos/cdp/menu")) {
    
    try{
        $mysql->beginTransaction();

        if ($_POST["tipoDeMovimiento"] != '201') {
            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
            $_POST["fecha"] = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
        }
    
    
        $user = $_SESSION['nickusu'];
        $estado = '';
        $area_solicitante = $_POST["areaSolicitante"];
    
        if ($_POST["tipoDeMovimiento"] == '201') {
    
            $sqlFechaUltimoCDP = "SELECT MAX(fecha) as fecha FROM ccpetcdp WHERE vigencia = '" . $_POST["vigencia"] . "' AND tipo_mov = '201' AND estado != 'N'";
            $fechaUltimo = $mysql->select($sqlFechaUltimoCDP)["fecha"];
    
            if ($fechaUltimo) {
                $fechaNueva = date_create($_POST["fecha"]);
                $fechaAnterior = date_create($fechaUltimo);
    
                if ($fechaNueva < $fechaAnterior) {
                    $out['error'] = "La fecha del nuevo CDP no puede ser anterior a la del último CDP creado (" . $fechaUltimo . ")";
                    echo json_encode($out);
                    return;
                }
            }
    
            $estado = 'S';
    
            $consecutivo = 0;
            $sqlr = "SELECT MAX(consvigencia) as consvigencia FROM ccpetcdp WHERE vigencia='" . $_POST["vigencia"] . "' AND tipo_mov='201'";
            $maximo = $mysql->select($sqlr)["consvigencia"];
    
            if (!$maximo) {
                $consecutivo = 1;
            } else {
                $consecutivo = $maximo + 1;
            }
    
            $_POST["consecutivo"] = $consecutivo;
    
            $sqlrUpdateSolicitud = "UPDATE plan_solicitud_cdp SET estado = ? WHERE id = ?";
            $mysql->update($sqlrUpdateSolicitud,["A",$_POST["solicitud"]]);
    
            $sqlrInsert = "INSERT INTO ccpet_solicitud_cdp (id_solicitud_cdp, vigencia, consecutivo) VALUES (?, ?, ?)";
            $mysql->insert($sqlrInsert,[$_POST["solicitud"],$_POST["vigencia"],$_POST["consecutivo"]]);

            HelperVarios::auditoria($_POST["consecutivo"], 'crear');
        } else {
            $estado = 'R';
            $totalReversar = 0.0;
            if (is_array($_POST["valorRev"] ?? null)) {
                foreach ($_POST["valorRev"] as $v) {
                    $vNum = (float) $v;
                    if ($vNum < 0) {
                        throw new Exception("El valor a reversar no puede ser menor a cero.");
                    }
                    $totalReversar += $vNum;
                }
            }
            if ($totalReversar <= 0.0) {
                throw new Exception("El valor total a reversar debe ser mayor a cero.");
            }
            $sqlr = "UPDATE ccpetcdp SET estado = ? WHERE consvigencia = ? AND vigencia = ?";
            $mysql->update($sqlr,["R",$_POST["consecutivo"],$_POST["vigencia"]]);
            HelperVarios::auditoria($_POST["consecutivo"], 'reversar');
        }
    
        //verificar si ya existe un cdp con el mismo consecutivo y estado
        $sqlrB = "SELECT * 
        FROM 
            ccpetcdp 
        WHERE consvigencia = ? AND 
        vigencia = ? AND 
        tipo_mov LIKE '4%'";
    
        $res = $mysql->select_all($sqlrB,[$_POST["consecutivo"],$_POST["vigencia"]]);
    
    
        // Verificar que no haya CDP duplicado antes de insertar
        if (empty($res)) {
            $sqlr = "INSERT INTO ccpetcdp (
                vigencia, 
                consvigencia, 
                fecha, 
                valor, 
                estado, 
                solicita, 
                objeto, 
                saldo, 
                tipo_mov, 
                user
            ) VALUES (?,?,?,?,?,?,?,?,?,?)";
    
            $mysql->insert($sqlr,[
                $_POST["vigencia"],
                $_POST["consecutivo"],
                $_POST["fecha"],
                $_POST["totalCdp"],
                $estado,
                $_POST["solicita"],
                $_POST["objeto"],
                $_POST["totalCdp"],
                $_POST["tipoDeMovimiento"],
                $user
            ]);
        }
    
        if (count((array) $_POST["detallesCdp"]) > 0) {
    
            for ($x = 0; $x < count((array) $_POST["detallesCdp"]); $x++) {
    
                $vigencia = '';
                $consecutivo = '';
                $rubro = '';
                $fuente = '';
                $valor = '';
                $saldo = '';
                $indicador_producto = '';
                $medio_pago = '';
                $codigo_vigenciag = '';
                $bpim = '';
                $seccion_presupuestal = '';
                $tipo_gasto = '';
                $divipola = '';
                $chip = '';
                $productoservicio = '';
                $detalle_sectorial = '';
                $meta = '';
    
    
                $vigencia = $_POST["vigencia"];
                $consecutivo = $_POST["consecutivo"];
    
                if ($estado == 'S') {
                    $rubro = $_POST["detallesCdp"][$x][10];
                    $fuente = $_POST["detallesCdp"][$x][12];
                    $valor = $_POST["detallesCdp"][$x][18];
                    $saldo = $_POST["detallesCdp"][$x][18];
                    $indicador_producto = $_POST["detallesCdp"][$x][8];
                    $medio_pago = $_POST["detallesCdp"][$x][3];
                    $codigo_vigenciag = $_POST["detallesCdp"][$x][4];
                    $bpim = $_POST["detallesCdp"][$x][6];
                    $seccion_presupuestal = $_POST["detallesCdp"][$x][1];
                    $tipo_gasto = $_POST["detallesCdp"][$x][0];
                    $divipola = $_POST["detallesCdp"][$x][16];
                    $chip = $_POST["detallesCdp"][$x][17];
                    $productoservicio = $_POST["detallesCdp"][$x][14];
                    $detalle_sectorial = $_POST["detallesCdp"][$x][19];
                    $meta = $_POST["detallesCdp"][$x][20];
                } else {
                    $rubro = $_POST["detallesCdp"][$x][3];
                    $fuente = $_POST["detallesCdp"][$x][5];
                    $valor = $_POST["valorRev"][$x];
                    $saldo = $_POST["valorRev"][$x];
                    $indicador_producto = $_POST["detallesCdp"][$x][11];
                    $medio_pago = $_POST["detallesCdp"][$x][12];
                    $codigo_vigenciag = $_POST["detallesCdp"][$x][14];
                    $bpim = $_POST["detallesCdp"][$x][16];
                    $seccion_presupuestal = $_POST["detallesCdp"][$x][17];
                    $tipo_gasto = $_POST["detallesCdp"][$x][18];
                    $divipola = $_POST["detallesCdp"][$x][19];
                    $chip = $_POST["detallesCdp"][$x][20];
                    $productoservicio = $_POST["detallesCdp"][$x][4];
                    $detalle_sectorial = $_POST["detallesCdp"][$x][22]; // falta detalle sectoria reversion
                    $meta = $_POST["detallesCdp"][$x][23];
                    $area_solicitante = $_POST["detallesCdp"][$x][21];
                }
    
                if ($bpim == 'null') {
                    $bpim = '';
                }
    
                $chip = $chip == '' ? 1 : $chip;
    
                $sqlrD = "INSERT INTO ccpetcdp_detalle(
                vigencia, 
                consvigencia, 
                cuenta, 
                productoservicio, 
                fuente, 
                valor, 
                estado, 
                saldo, 
                saldo_liberado,
                tipo_mov, 
                indicador_producto, 
                medio_pago, 
                codigo_vigenciag, 
                codigo_politicap,
                bpim, 
                seccion_presupuestal, 
                tipo_gasto, 
                divipola, 
                chip, 
                area, 
                detalle_sectorial, 
                meta) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
                $mysql->insert($sqlrD,[
                    $vigencia,
                    $consecutivo,
                    trim($rubro),
                    trim($productoservicio),
                    trim($fuente),
                    $valor,
                    $estado,
                    $saldo,
                    0,
                    $_POST["tipoDeMovimiento"],
                    trim($indicador_producto),
                    $medio_pago,
                    $codigo_vigenciag,
                    '',
                    trim($bpim),
                    $seccion_presupuestal,
                    $tipo_gasto,
                    $divipola,
                    $chip,
                    $area_solicitante === 'null' ? null : $area_solicitante,
                    $detalle_sectorial,
                    $meta
                ]);
    
            }
            $out['insertaBien'] = true;
        } else {
            $out['insertaBien'] = false;
        }
    
        $out['consecutivo'] = $_POST["consecutivo"];
        $mysql->commit();

    }catch(Exception $e){
        $mysql->rollback();
        error_log("Error al guardar cdp: " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString());
        $out['msg'] = $e->getMessage();
        $out['insertaBien'] = false;
    }

}

if ($action == 'tieneCpc') {

    $cuenta = $_GET['cuenta'];

    $tieneCpc = '';

    $sqlr = "SELECT clasificadores FROM ccpetprogramarclasificadoresgastos WHERE cuenta = '$cuenta' AND clasificadores != '' ";
    $res = mysqli_query($linkbd, $sqlr);
    $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

    $tieneCpc =  $row[0];

    $out['tieneCpc'] = $tieneCpc;
}

/* function create_auditoria(string $accion, int $consecutivo) {
        $sql_funcion = "SELECT id FROM ccpet_funciones WHERE nombre = 'Cdp'";
        global $linkbd;
        $res = mysqli_query($linkbd, $sql_funcion);
        $row = mysqli_fetch_assoc($res);

        insertAuditoria("ccpet_auditoria","ccpet_funciones_id",$row["id"],$accion,$consecutivo);
    } */

header("Content-type: application/json");
echo json_encode($out);
die();
