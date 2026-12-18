<?php
/**
 * RETIRED: Presupuesto > Registro presupuestal (ver) now lives at
 * presupuesto/procesos/registro-presupuestal/ver/{consecutivo}?vigencia=
 * (app/Http/Controllers/Presupuesto/Procesos/RegistroPresupuestal/RpController.php,
 * Modules\Presupuesto\Rp\RpRepository and EdicionRpRecorder), which shows,
 * edits and prints the same RP movements. This page only forwards old links
 * and bookmarks there, keeping ?is= as the number and ?vig= as the year
 * (without a number it goes to the RP search); the code below is kept only
 * as a record.
 */
$number = (int) ($_GET['is'] ?? 0);
$fiscalYear = preg_match('/^\d{4}$/', (string) ($_GET['vig'] ?? '')) === 1 ? (string) $_GET['vig'] : '';
header('Location: '.($number > 0 ? "presupuesto/procesos/registro-presupuestal/ver/{$number}".($fiscalYear !== '' ? "?vigencia={$fiscalYear}" : '') : 'presupuesto/procesos/registro-presupuestal/buscar'));
exit;
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 - Presupuesto</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script type="text/javascript" src="assets/plugins/jquery/jquery.min.js"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script>
        function guardar() {
            Swal.fire({
                icon: 'question',
                title: '¿Esta seguro de actualizar los Datos?',
                showDenyButton: true,
                confirmButtonText: 'Guardar',
                confirmButtonColor: '#01CC42',
                denyButtonText: 'Cancelar',
                denyButtonColor: '#FF121A',
            }).then(
                (result) => {
                    if (result.isConfirmed) {
                        document.form2.oculto.value = 2;
                        document.form2.submit();
                    } else if (result.isDenied) {
                        Swal.fire({
                            icon: 'info',
                            title: 'No se actualizo',
                            confirmButtonText: 'Continuar',
                            confirmButtonColor: '#FF121A',
                            timer: 2500
                        });
                    }
                }
            )
        }

        function validar(formulario) {
            var x = document.getElementById("tipomov").value;
            document.form2.movimiento.value = x;
            let ncomp = document.form2.ncomp.value;
            let vigencia = document.form2.vigencia.value;
            document.form2.action = "ccp-rpVisualizar.php?is=" + ncomp + "&vig=" + vigencia;
            document.form2.submit();
        }

        function pdfMunicipal() {
            document.form2.action = "ccp-rpPdf";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function pdfDepartamental() {
            document.form2.action = "rpPdf.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function finaliza() {
            if (confirm("Confirme Guardando el Documento, al completar el Proceso")) {
                document.form2.fin.value = 1;
                document.form2.fin.checked = true;
            } else {
                document.form2.fin.value = 0;
            }
            document.form2.fin.checked = false;
        }

        function capturaTecla(e) {
            var tcl = (document.all) ? e.keyCode : e.which;
            if (tcl == 115) {
                alert(tcl);
                return tabular(e, elemento);
            }
        }

        function adelante() {
            if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
                document.form2.oculto.value = 1;
                document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
                document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
                document.form2.action = "ccp-rpVisualizar.php";
                document.form2.submit();
            }
        }

        function atrasc() {
            if (document.form2.ncomp.value > 1) {
                document.form2.oculto.value = 1;
                document.form2.ncomp.value = document.form2.ncomp.value - 1;
                document.form2.idcomp.value = document.form2.idcomp.value - 1;
                document.form2.action = "ccp-rpVisualizar.php";
                document.form2.submit();
            }
        }

        function validar2() {
            document.form2.oculto.value = 1;
            document.form2.ncomp.value = document.form2.idcomp.value;
            document.form2.action = "ccp-rpVisualizar.php";
            document.form2.submit();
        }

        function desplegarmodal(_valor, pos) {
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventana2').src = "";
            } else {
                document.getElementById('ventana2').src = "fuentesCuipo-ventana.php?pos=" + pos;
            }
        }

        function despliegamodal2(_valor, ventana, pos) {
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden" && ventana == "") {
                document.getElementById('ventana2').src = "";
            } else if (ventana == 1) {
                document.getElementById('ventana2').src = "ventana-funcionarios.php?documento=supervisor&nombre=nsupervisor";
            } else if (ventana == 2) {
                document.getElementById('ventana2').src = "terceros-ventana-rp";
            }
        }
        var ctrlPressed = false;
        var tecla01 = 17,
            tecla02 = 37,
            tecla03 = 39;
        $(document).keydown(function(e) {
            if (e.keyCode == tecla01) {
                ctrlPressed = true;
            }
            if (ctrlPressed && (e.keyCode == tecla02)) {
                atrasc();
            }
        });
        $(document).keydown(function(e) {
            if (ctrlPressed && (e.keyCode == tecla03)) {
                adelante();
            }
        });
        $(document).keyup(function(e) {
            if (e.keyCode == tecla01) {
                ctrlPressed = false;
            }
        });
    </script>
    <?php titlepag(); ?>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

    <span id="todastablas2"></span>
    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex">
        <button type="button" onclick="location.href='ccp-rpbasico'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nuevo</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
            </svg>
        </button>
        <button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Guardar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z">
                </path>
            </svg>
        </button>
        <button type="button" onclick="location.href='ccp-rrp-buscar'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Buscar</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z">
                </path>
            </svg>
        </button>
        <button type="button" onclick="window.open('ccp-principal');" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                </path>
            </svg>
        </button>

        <?php
        $sqlr = "SELECT version FROM configbasica";
        $resr = mysqli_query($linkbd, $sqlr);
        $rowr = $resr ? mysqli_fetch_array($resr) : null;
        $orden = $rowr['version'];
        if ($orden == 2) {
        ?>
            <button type="button" onclick="pdfDepartamental()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">

                <span>Exportar PDF</span>
                <svg xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 512 512">
                    <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z">
                    </path>
                </svg>
            </button>
        <?php
        } else {
        ?>
            <button type="button" onclick="pdfMunicipal()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">

                <span>Exportar PDF</span>
                <svg xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 512 512">
                    <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z">
                    </path>
                </svg>
            </button>
        <?php
        }
        ?>

        <button type="button" onclick="location.href='ccp-rrp-buscar'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
            <span>Atrás</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z">
                </path>
            </svg>
        </button>
    </div>
    	<?php getTemplateLegacy('legacyMenuSearch'); ?>
    </div>
    <?php
    $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
    if ($_GET['vig'] != '') {
        $vigusu = $_GET['vig'];
    }
    //***************PARTE PARA INSERTAR Y ACTUALIZAR LA INFORMACION
    $oculto = $_POST['oculto'];
    $codMovimiento = '201';
    if (isset($_POST['movimiento'])) {
        if (!empty($_POST['movimiento'])) {
            $codMovimiento = $_POST['movimiento'];
        }
    }
    if (!$_POST['oculto'] || $_POST['oculto'] == '1') {
        $_POST['vigencia'] = $vigusu;
        if ($_GET['is']) {
            $_POST['ncomp'] = $_GET['is'];
            $_POST['idcomp'] = $_GET['is'];
        }
        $sqlr = "SELECT consvigencia FROM  ccpetrp WHERE vigencia = '$vigusu' AND tipo_mov='$codMovimiento' ORDER BY consvigencia DESC";
        $res = mysqli_query($linkbd, $sqlr);
        $r = $res ? mysqli_fetch_row($res) : null;
        $_POST['maximo'] = $r[0];
        $_POST['solicita'] = "";
        $_POST['objeto'] = "";
        $_POST['estadoc'] = "";
        $sqlr = "SELECT DISTINCT * FROM ccpetrp WHERE ccpetrp.vigencia = '$vigusu' AND ccpetrp.consvigencia = '" . $_POST['ncomp'] . "' AND ccpetrp.tipo_mov = '$codMovimiento'";
        $res = mysqli_query($linkbd, $sqlr);
        $_POST['agregadet'] = '';
        $cont = 0;
        while ($res && ($row = mysqli_fetch_row($res))) {
            $_POST['vigencia'] = $row[0];
            $_POST['estado'] = $row[3];
            $_POST['ncontrato'] = $row[8];
            $_POST['numerocdp'] = $row[2];
            $_POST['valorrp'] = $row[6];
            $_POST['saldo'] = $row[7];
            $_POST['tercero'] = $row[5];

            $sqlTercero = "SELECT id_tercero FROM terceros WHERE cedulanit = $row[5]";
            $rowTercero = ($legacyQueryResult = mysqli_query($linkbd, $sqlTercero)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            $_POST['tercero_id'] = $rowTercero['id_tercero'];

            $sqlBanco = "
                SELECT rp.banco AS numero_cuenta, tercero.tipo_cuenta, hum.nombre AS nombre_banco
                FROM ccpetrp_banco AS rp
                INNER JOIN teso_cuentas_terceros AS tercero ON rp.banco = tercero.numero_cuenta 
                INNER JOIN hum_bancosfun AS hum ON hum.codigo = tercero.codigo_banco
                WHERE rp.vigencia = '$row[0]' AND rp.consvigencia = '$_POST[ncomp]'
            ";
            $rowBanco = ($legacyQueryResult = mysqli_query($linkbd, $sqlBanco)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            $_POST['numero_banco'] = $rowBanco['numero_cuenta'];
            $_POST['nombre_banco'] = "$rowBanco[numero_cuenta] - $rowBanco[tipo_cuenta] - $rowBanco[nombre_banco]";

            $_POST['user'] = $row[12];
            $_POST['ntercero'] = buscatercero($row[5]);
            $_POST['supervisor'] = $row[13];
            $_POST['nsupervisor'] = buscatercero($row[13]);
            $sqlrCdp = "SELECT fecha, solicita FROM ccpetcdp WHERE vigencia = '$row[0]' AND consvigencia = '$row[2]' AND tipo_mov = '$codMovimiento'";
            $resCdp = mysqli_query($linkbd, $sqlrCdp);
            $rowCdp = $resCdp ? mysqli_fetch_row($resCdp) : null;
            $_POST['fechacdp'] = $rowCdp[0];
            $_POST['solicita'] = $rowCdp[1];
            switch ($row[3]) {
                case 'S':
                    $_POST['estadoc'] = 'ACTIVO';
                    $_POST['estadocolor'] = " style='background-color:#0CD02A; color:#fff; text-align:center;'";
                    break;
                case 'C':
                    $_POST['estadoc'] = 'COMPLETO';
                    $_POST['estadocolor'] = " style='background-color:#4DD699; color:#fff; text-align:center;'";
                    break;
                case 'N':
                    $_POST['estadoc'] = 'ANULADO';
                    $_POST['estadocolor'] = " style='background-color:#aa0000; color:#fff; text-align:center;'";
                    break;
                case 'R':
                    $_POST['estadoc'] = 'REVERSADO';
                    $_POST['estadocolor'] = " style='background-color:#aa0000; color:#fff; text-align:center;'";
                    break;
            }
            $p1 = substr($row[4], 0, 4);
            $p2 = substr($row[4], 5, 2);
            $p3 = substr($row[4], 8, 2);
            $_POST['fecha'] = $row[4];
            // preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
            // $_POST['fecha'] = "$fecha[3]/$fecha[2]/$fecha[1]";
            $_POST['objeto'] = $row[11];
            $_POST['numero'] = $row[1];
        }
        $_POST['dtipoGasto'] = [];
        $_POST['dsecPresupuestal'] = [];
        $_POST['dmedioPago'] = [];
        $_POST['dvigGasto'] = [];
        $_POST['dcuenta'] = [];
        $_POST['dprogramatico'] = [];
        $_POST['dfuente'] = [];
        $_POST['dproductoservicio'] = [];
        $_POST['ddivipola'] = [];
        $_POST['dchip'] = [];
        $_POST['dbpim'] = [];
        $_POST['dvalor'] = [];
        $sqlr = "SELECT DISTINCT * FROM ccpetrp_detalle WHERE ccpetrp_detalle.consvigencia = '" . $_POST['ncomp'] . "' AND ccpetrp_detalle.vigencia='" . $vigusu . "' AND ccpetrp_detalle.tipo_mov = '$codMovimiento' AND ccpetrp_detalle.valor > 0 ORDER BY CUENTA ";
        $res = mysqli_query($linkbd, $sqlr);
        $_POST['agregadet'] = '';
        $cont = 0;
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $_POST['dtipoGasto'][$cont] = $row['tipo_gasto'];
            $sqlSeccionPresupuestal = "SELECT nombre FROM pptoseccion_presupuestal WHERE id_seccion_presupuestal = '" . $row['seccion_presupuestal'] . "'";
            $resSeccionPresupuestal = mysqli_query($linkbd, $sqlSeccionPresupuestal);
            $rowSeccionPresupuestal = $resSeccionPresupuestal ? mysqli_fetch_row($resSeccionPresupuestal) : null;
            $_POST['dsecPresupuestal'][$cont] = $row['seccion_presupuestal'] . ' - ' . $rowSeccionPresupuestal[0];
            $_POST['dmedioPago'][$cont] = $row['medio_pago'];
            $nomCpc = '';
            $primerDigitoCpc = substr($row['productoservicio'], 0, 1);
            if ($primerDigitoCpc < 5) {
                $sqlrBienesT = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[productoservicio]'";
                $respBienesT = mysqli_query($linkbd, $sqlrBienesT);
                $rowBienesT = $respBienesT ? mysqli_fetch_row($respBienesT) : null;
                $nomCpc = $rowBienesT[0];
            } else {
                $sqlrServicio = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[productoservicio]'";
                $respServicio = mysqli_query($linkbd, $sqlrServicio);
                $rowServicio = $respServicio ? mysqli_fetch_row($respServicio) : null;
                $nomCpc = $rowServicio[0];
            }

            $sqlrIndPro = "SELECT producto FROM ccpetproductos WHERE codigo_indicador = '" . $row['indicador_producto'] . "'";
            $respIndPro = mysqli_query($linkbd, $sqlrIndPro);
            $rowNomIndPro = $respIndPro ? mysqli_fetch_row($respIndPro) : null;
            $_POST['indpro'][$cont] = $rowNomIndPro[0];

            $sqlrNomProy = "SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = '" . $row['bpim'] . "' AND vigencia = '" . $row['vigencia'] . "'";
            $respNomProy = mysqli_query($linkbd, $sqlrNomProy);
            $rowNomProy = $respNomProy ? mysqli_fetch_row($respNomProy) : null;
            $_POST['nombreProyecto'][$cont] = $rowNomProy[0];

            $sqlVigencia = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = '" . $row['codigo_vigenciag'] . "'";
            $resVigencia = mysqli_query($linkbd, $sqlVigencia);
            $rowVigencia = $resVigencia ? mysqli_fetch_row($resVigencia) : null;
            $_POST['dvigGasto'][$cont] = $row['codigo_vigenciag'] . ' - ' . $rowVigencia[0];

            $sqlCuenta = "SELECT nombre FROM cuentasccpet WHERE codigo = '" . $row['cuenta'] . "'";
            $resCuenta = mysqli_query($linkbd, $sqlCuenta);
            $rowCuenta = $resCuenta ? mysqli_fetch_row($resCuenta) : null;
            $_POST['dcuenta'][$cont] = $row['cuenta'] . ' - ' . $rowCuenta[0];
            $_POST['dbpim'][$cont] = $row['bpim'];
            $_POST['dprogramatico'][$cont] = $row['indicador_producto'];
            $_POST['dproductoservicio'][$cont] = $row['productoservicio'];
            $_POST['ddivipola'][$cont] = $row['divipola'];
            $_POST['dchip'][$cont] = $row['chip'];
            $_POST['nomCpc'][$cont] = $nomCpc;
            $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '" . $row['fuente'] . "'";
            $resFuente = mysqli_query($linkbd, $sqlFuente);
            $rowFuente = $resFuente ? mysqli_fetch_row($resFuente) : null;
            $_POST['dfuente'][$cont] = $row['fuente'] . ' - ' . $rowFuente[0];
            $_POST['dvalor'][$cont] = $row['valor'];



            $cont++;
        }
    }
    ?>
    <form name="form2" method="post" action="">
        <input type="hidden" name="estadoc" id="estadoc" value="<?php echo $_POST['estadoc'] ?>" />
        <input type="hidden" name="estadocolor" id="estadocolor" value="<?php echo $_POST['estadocolor'] ?>" />
        <input type="hidden" name="ncomp" value="<?php echo $_POST['ncomp'] ?>" />
        <input type="hidden" value="a" name="atras">
        <input type="hidden" value="s" name="siguiente" />
        <input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" />
        <input name="user" type="hidden" id="user" value="<?php echo $_POST['user'] ?>" />
        <input type="hidden" name="numero" id="numero" value="<?php echo $_POST['numero'] ?>" />
        <input type="hidden" value="1" name="oculto">
        <table class="inicio ancho">
            <tr>
                <td class="titulos" colspan="9">.: Certificado de Registro Presupuestal </td>
                <td <?php echo $_POST['estadocolor']; ?>><?php echo $_POST['estadoc'] ?></td>
                <td class="cerrar" style='width:7%' onClick="location.href='ccp-principal.php'">Cerrar</td>
            </tr>
            <tr>
                <td class="textonew01" style="width:2.8cm">N&uacute;mero:</td>
                <td style="width:8%">
                    <img src="imagenes/back.png" title="Anterior" onClick="atrasc()" class="icobut">
                    <input type="text" style="width:50%" name="idcomp" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this)" onBlur="validar2()" readonly />
                    <img src="imagenes/next.png" title="Siguiente" onClick="adelante()" class="icobut">
                </td>

                <td class="textonew01" style="width:2.8cm">Fecha:</td>
                <td style="width:9%"><input type="date" name="fecha" id="fc_1198971545"
                        value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " style="width:100%" /></td>
                <td class="textonew01" style="width:2.8cm">Vigencia:</td>
                <td style="width:9%"><input type="text" name="vigencia" value="<?php echo $_POST['vigencia'] ?>"
                        style="width:100%" readonly></td>
                <td class="textonew01" style="width:2.8cm">Contrato:</td>
                <td style="width:9%"><input type="text" id="ncontrato" name="ncontrato"
                        onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)"
                        value="<?php echo $_POST['ncontrato'] ?>" style="width:100%"></td>
                <td class="textonew01" style="width:2.8cm">Movimiento:</td>
                <td>
                    <select name="tipomov" id="tipomov" onKeyUp="return tabular(event,this)" onChange="validar()"
                        style="width:100%">
                        <?php
                        $codMovimiento = '201';
                        if (isset($_POST['movimiento'])) {
                            if (!empty($_POST['movimiento'])) {
                                $codMovimiento = $_POST['movimiento'];
                            }
                        }
                        $sql = "SELECT tipo_mov FROM ccpetrp where consvigencia=" . $_POST['ncomp'] . " AND vigencia='$vigusu' ORDER BY tipo_mov";
                        $resultMov = mysqli_query($linkbd, $sql);
                        $movimientos = [];
                        $movimientos["201"]["nombre"] = "201-Documento de Creacion";
                        $movimientos["201"]["estado"] = "";
                        $movimientos["401"]["nombre"] = "401-Reversion Total";
                        $movimientos["401"]["estado"] = "";
                        $movimientos["402"]["nombre"] = "402-Reversion Parcial";
                        $movimientos["402"]["estado"] = "";
                        while ($resultMov && ($row = mysqli_fetch_row($resultMov))) {
                            $mov = $movimientos[$row[0]]["nombre"];
                            $movimientos[$codMovimiento]["estado"] = "selected";
                            $state = $movimientos[$row[0]]["estado"];
                            echo "<option value='$row[0]' $state>$mov</option>";
                        }
                        $movimientos[$codMovimiento]["estado"] = "";
                        echo "<input type='hidden' id='movimiento' name='movimiento' value='" . $_POST['movimiento'] . "' />";
                        ?>
                    </select>
                </td>
                <td>
                <td>
            </tr>

            <tr>
                <td class="textonew01">Numero CDP:</td>
                <td>
                    <input type="text" name="numerocdp" id="numerocdp" onKeyUp="return tabular(event,this)"
                        value="<?php echo $_POST['numerocdp'] ?>" style="width:100%" readonly>
                </td>

                <td class="textonew01">Fecha CDP:</td>
                <td>
                    <input type="text" name="fechacdp" id="fc_1198971546" value="<?php echo $_POST['fechacdp']; ?>"
                        onKeyUp="return tabular(event,this)" style="width:100%" readonly>
                </td>

                <td class="textonew01">Tercero:</td>
                <td>
                    <input id="tercero" type="text" name="tercero" class="colordobleclik" ondblclick="despliegamodal2('visible', '2');" value="<?php echo $_POST['tercero'] ?>" style="width:100%" readonly>
                    <input type="hidden" id="tercero_id" name="tercero_id" value="<?php echo $_POST['tercero_id'] ?>">
                </td>

                <td colspan="2">
                    <input type="text" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%" readonly>
                </td>

                <td class="textonew01">Banco:</td>
                <td>
                    <input class="colordobleclik" style="width:100%" id="nombre_banco" type="text" name="nombre_banco" value="<?php echo $_POST['nombre_banco'] ?>" readonly>
                    <input type="hidden" id="numero_banco" name="numero_banco" value="<?php echo $_POST['numero_banco'] ?>">
                </td>
            </tr>

            <tr>
                <td class="textonew01">Solicita:</td>
                <td colspan="3">
                    <input name="solicita" type="text" id="solicita" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['solicita'] ?>" style="width:100%" readonly>
                </td>

                <td class="textonew01">Supervisor:</td>
                <td>
                    <input type="text" id="supervisor" name="supervisor" onKeyUp="return tabular(event,this)" onchange="buscater(event)" value="<?php echo $_POST['supervisor'] ?>" style="width:100%" title="Lista de Funcionarios" onDblClick="despliegamodal2('visible','1');" class="colordobleclik" autocomplete="off">
                </td>

                <td colspan="4">
                    <input type="text" name="nsupervisor" id='nsupervisor' value="<?php echo $_POST['nsupervisor'] ?>" style="width:100%">
                </td>
            </tr>

            <tr>
                <td class="textonew01">Objeto:</td>
                <td colspan="9">
                    <input type="text" name="objeto" id="objeto" onKeyUp="return tabular(event,this)"
                        value="<?php echo htmlspecialchars($_POST['objeto']) ?>" style="width:100%">
                </td>
            </tr>
            <tr>
                <!-- <td class="textonew01">Versión TRD:</td>
                <td>
                    <input type="text" name="versionTRD" id="versionTRD" value="<?php echo $_POST['versionTRD'] ?>"
                        style="width:100%;">
                </td>
                <td class="textonew01">Fecha TRD:</td>
                <td style="width:10%;"><input type="text" name="fechaTRD" id="fc_1198971547" title="DD/MM/YYYY"
                        value="<?php echo $_POST['fechaTRD']; ?>" onKeyUp="return tabular(event,this)"
                        onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:100%;" onChange=""
                        class="colordobleclik" onDblClick="displayCalendarFor('fc_1198971547');" autocomplete="off">
                </td>
                <td class="textonew01">Código TRD:</td>
                <td>
                    <input type="text" name="codigoTRD" id="codigoTRD" value="<?php echo $_POST['codigoTRD'] ?>">
                </td> -->

            </tr>
        </table>
        <?php
        if (!$_POST['oculto']) {
            echo "<script>document.form2.fecha.focus();</script>";
        }
        //**** busca cuenta
        if ($_POST['bc'] != '') {
            $nresul = buscacuentaccpetgastos($_POST['cuenta']);
            if ($nresul != '') {
                $_POST['ncuenta'] = $nresul;
                echo "
						<script>
							document.getElementById('valor').focus();
							document.getElementById('valor').select();
						</script>";
            } else {
                $_POST['ncuenta'] = "";
                echo " <script>alert('Cuenta Incorrecta');document.form2.cuenta.focus();</script>";
            }
        }
        ?>
        <!-- TABLA CDP -->
        <div class="subpantalla" style="height:49%; width:99.6%; overflow-x:hidden;">
            <table class="inicio">
                <tr>
                    <td class="titulos" colspan="12">Detalle RP</td>
                </tr>
                <tr style="text-align: center;">
                    <!-- <td class="titulos2">Tipo de Gasto</td> -->
                    <td class="titulos2">Dependencia</td>
                    <td class="titulos2">Medio de Pago</td>
                    <td class="titulos2">Vig. de Gasto</td>
                    <td class="titulos2">Proyecto</td>
                    <td class="titulos2">Program&aacute;tico</td>
                    <td class="titulos2">Cuenta</td>
                    <td class="titulos2">Fuente</td>
                    <td class="titulos2">CPC</td>
                    <!-- <td class="titulos2">Divipola</td>
                    <td class="titulos2">CHIP</td> -->
                    <td class="titulos2">Valor</td>
                </tr>
                <?php
                $iter1 = 'saludo1a';
                $iter2 = 'saludo2';
                for ($x = 0; $x < count((array) $_POST['dcuenta']); $x++) {
                    echo "
							<input type='hidden' name='dtipoGasto[]' value='" . $_POST['dtipoGasto'][$x] . "'/>
							<input type='hidden' name='dsecPresupuestal[]' value='" . $_POST['dsecPresupuestal'][$x] . "'/>
							<input type='hidden' name='dmedioPago[]' value='" . $_POST['dmedioPago'][$x] . "'/>
							<input type='hidden' name='dvigGasto[]' value='" . $_POST['dvigGasto'][$x] . "'/>
							<input type='hidden' name='dbpim[]' value='" . $_POST['dbpim'][$x] . "'/>
							<input type='hidden' name='dprogramatico[]' value='" . $_POST['dprogramatico'][$x] . "'/>
							<input type='hidden' name='dcuenta[]' value='" . $_POST['dcuenta'][$x] . "'/>
							<input type='hidden' name='dfuente[]' value='" . $_POST['dfuente'][$x] . "'/>
							<input type='hidden' name='nombreProyecto[]' value='" . $_POST['nombreProyecto'][$x] . "'/>
							<input type='hidden' name='dproductoservicio[]' value='" . $_POST['dproductoservicio'][$x] . "'/>
							<input type='hidden' name='ddivipola[]' value='" . $_POST['ddivipola'][$x] . "'/>
							<input type='hidden' name='dchip[]' value='" . $_POST['dchip'][$x] . "'/>
							<input type='hidden' name='nomCpc[]' value='" . $_POST['nomCpc'][$x] . "'/>
							<input type='hidden' name='dvalor[]' value='" . $_POST['dvalor'][$x] . "'/>
							<input type='hidden' name='indpro[]' value='" . $_POST['indpro'][$x] . "'/>
							<tr style='text-align:center;' class=$iter1>
								<td style='width:10%;>1</td>
								<td style='width:15%;'>" . $_POST['dsecPresupuestal'][$x] . "</td>
								<td style='width:5%;'>" . $_POST['dmedioPago'][$x] . "</td>
								<td style='width:5%;'>" . $_POST['dvigGasto'][$x] . "</td>
								<td style='width:5%; text-align:left;'>" . $_POST['dbpim'][$x] . "</td>
								<td style='width:5%; text-align:left;'>" . $_POST['dprogramatico'][$x] . "</td>
								<td style='width:20%; text-align:left;'>" . $_POST['dcuenta'][$x] . "</td>
								<td style='width:10%; text-align:left;'>" . $_POST['dfuente'][$x] . "</td>
								<td style='width:20%; text-align:left;'>" . $_POST['dproductoservicio'][$x] . ' - ' . $_POST['nomCpc'][$x] . "</td>
								
								<td style='width:10%;text-align:right;'>$" . number_format((float) ($_POST['dvalor'][$x] ?? 0), 2, $_SESSION["spdecimal"], $_SESSION["spmillares"]) . "</td>
							</tr>";
                    $gas = $_POST['dvalor'][$x];
                    $aux = $iter1;
                    $iter1 = $iter2;
                    $iter2 = $aux;
                    $gas = $gas;
                    $cuentagas = $cuentagas + $gas;
                    $_POST['cuentagas2'] = $cuentagas;
                    $total = number_format((float) ($total ?? 0), 2, $_SESSION["spdecimal"], "");
                    $_POST['cuentagas'] = number_format((float) ($cuentagas ?? 0), 2, $_SESSION["spdecimal"], $_SESSION["spmillares"]);
                    $resultado = convertir($_POST['cuentagas2']);
                    $_POST['letras'] = $resultado . " Pesos";
                }
                echo "
						<input type='hidden' name='cuentagas' id='cuentagas' value='" . $_POST['cuentagas'] . "'/>
						<input type='hidden' name='cuentagas2' id='cuentagas2' value='" . $_POST['cuentagas2'] . "'/>   
						<input type='hidden' name='letras' id='letras' value='" . $_POST['letras'] . "'/>
						<tr class=$iter1>
							<td colspan='8' style='text-align:right;'>Total:</td>
							<td style='text-align:right;'>$" . $_POST['cuentagas'] . "</td>
						</tr>
						<tr>
							<td class='saludo1'>Son:</td>
							<td class='saludo1' colspan= '11'>$resultado</td>
						</tr>";
                ?>
            </table>
        </div>
        <div id="bgventanamodal2">
            <div id="ventanamodal2">
                <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0
                    style="left:500px; width:900px; height:500px; top:200;">
                </IFRAME>
            </div>
        </div>
        <!-- Modal para mostrar bancos del tercero -->
        <div id="bgModalBancos" style="display:none; position:fixed; left:0; top:0; right:0; bottom:0; background:rgba(0,0,0,0.6); z-index:9999;">
            <div id="modalBancos" style="background:#fff; width:760px; max-width:95%; margin:6% auto; border-radius:6px; overflow:hidden;">
                <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 12px; border-bottom:1px solid #ddd;">
                    <h3 style="margin:0; font-size:16px;">Cuentas bancarias</h3>
                    <button type="button" id="closeModalBancos" style="background:transparent; border:none; font-size:18px; cursor:pointer;">&times;</button>
                </div>
                <div class="modal-body" style="padding:12px; max-height:60vh; overflow:auto;">Cargando...</div>
            </div>
        </div>
        <?php
        if ($_POST['oculto'] == '2') {

            $sqlAnterior = "SELECT fecha FROM ccpetrp WHERE consvigencia = '$_POST[idcomp]'-1 AND vigencia = '$_POST[vigencia]' AND estado != 'R' AND estado != 'N' ORDER BY consvigencia";
            $sqlSiguiente = "SELECT fecha FROM ccpetrp WHERE consvigencia = '$_POST[idcomp]'+1 AND vigencia = '$_POST[vigencia]' AND estado != 'R' AND estado != 'N' ORDER BY consvigencia";
            $sqlActual = "SELECT fecha FROM ccpetrp WHERE consvigencia = '$_POST[idcomp]' AND vigencia = '$_POST[vigencia]' AND estado != 'R' AND estado != 'N' ORDER BY consvigencia";

            $resAnterior = mysqli_query($linkbd, $sqlAnterior);
            $rowAnterior = $resAnterior ? mysqli_fetch_assoc($resAnterior) : null;

            $resSiguiente = mysqli_query($linkbd, $sqlSiguiente);
            $rowSiguiente = $resSiguiente ? mysqli_fetch_assoc($resSiguiente) : null;

            $resActual = mysqli_query($linkbd, $sqlActual);
            $rowActual = $resActual ? mysqli_fetch_assoc($resActual) : null;

            /* var_dump( $rowAnterior);
            var_dump( $rowSiguiente);
            var_dump( $rowActual); */

            $fechaImput = $_POST['fecha'];

            $fechaNuevo = date('Y-m-d', strtotime($fechaImput));

            //echo $rowActual." - ".$rowAnterior." - ".$rowSiguiente."<br>";
            //echo $rowActual['fecha']." - ".$rowAnterior['fecha']." - ".$rowSiguiente['fecha']."<br>";
            if (($rowAnterior['fecha'] !== null && $fechaNuevo < $rowAnterior['fecha']) || ($rowSiguiente['fecha'] !== null && $fechaNuevo > $rowSiguiente['fecha']) || ($_POST['numero_banco'] == "")) {
                //echo " No se puede guardar: la fecha actual está fuera del rango permitido.";
                echo "
                    <script>
                        Swal.fire({
                            icon: 'error',
                            title: 'No se puede guardar: la fecha actual está fuera del rango permitido.',
                            confirmButtonText: 'Continuar',
                            confirmButtonColor: '#FF121A',
                            timer: 3000
                        });
                    </script>";
                $_POST['fecha'] = $rowActual['fecha'];
                echo "
                        <script>
                            document.form2.fecha.value = '" . $_POST['fecha'] . "';
                            document.form2.oculto.value = '1';
                        </script>";
                echo "<script>document.form2.fecha.focus();</script>";
            } else {
                //echo " Fecha válida. Se puede continuar con el guardado.";

                $sqlr = "UPDATE ccpetrp 
                SET 
                contrato='$_POST[ncontrato]', 
                fecha='$fechaNuevo',
                supervisor='$_POST[supervisor]', 
                detalle='$_POST[objeto]',
                tercero = '$_POST[tercero]'
                WHERE vigencia = '$_POST[vigencia]' AND consvigencia = '$_POST[idcomp]' AND tipo_mov = '$_POST[tipomov]'";
                mysqli_query($linkbd, $sqlr);

                $sql_banco = "
                    UPDATE
                        ccpetrp_banco
                    SET
                        banco = '$_POST[numero_banco]'
                    WHERE
                        vigencia = '$_POST[vigencia]' AND consvigencia = '$_POST[idcomp]'
                ";
                mysqli_query($linkbd, $sql_banco);

                echo "
                <script>
                    Swal.fire({
                        icon: 'success',
                        title: 'Se actualizó el Registro Presupuestal correctamente',
                        confirmButtonText: 'Continuar',
                        confirmButtonColor: '#FF121A',
                        timer: 3000
                    });
                    document.form2.oculto.value = '1';
                </script>";
            }
        }


        ?>

    </form>
    </div>
    </div>
</body>
<script>
    jQuery(function($) {
        var user = "<?php echo $_SESSION['cedulausu']; ?>";
        var bloque = '';
        $.post('peticionesjquery/seleccionavigencia.php', {
            usuario: user
        }, selectresponse);
        $('#cambioVigencia').change(function(event) {
            var valor = $('#cambioVigencia').val();
            var user = "<?php echo $_SESSION['cedulausu']; ?>";
            var confirma = confirm('¿Realmente desea cambiar la vigencia?');
            if (confirma) {
                var anobloqueo = bloqueo.split("-");
                var ano = anobloqueo[0];
                if (valor < ano) {
                    if (confirm("Tenga en cuenta va a entrar a un periodo bloqueado. Desea continuar")) {
                        $.post('peticionesjquery/cambiovigencia.php', {
                            valor: valor,
                            usuario: user
                        }, updateresponse);
                    } else {
                        location.reload();
                    }
                } else {
                    $.post('peticionesjquery/cambiovigencia.php', {
                        valor: valor,
                        usuario: user
                    }, updateresponse);
                }
            } else {
                location.reload();
            }
        });

        function updateresponse(data) {
            json = eval(data);
            if (json[0].respuesta == '2') {
                alert("Vigencia modificada con exito");
            } else if (json[0].respuesta == '3') {
                lert("Error al modificar la vigencia");
            }
            location.reload();
        }

        function selectresponse(data) {
            json = eval(data);
            $('#cambioVigencia').val(json[0].vigencia);
            bloqueo = json[0].bloqueo;
        }
    });
</script>

<script>
    (function($) {
        window.selectBanco = function(numero, tipo, nombre) {
            $('#numero_banco').val(numero);
            $('#nombre_banco').val(numero + ' - ' + tipo + ' - ' + nombre);
            $('#bgModalBancos').hide();
        }

        $(function() {
            $('#nombre_banco').on('click', function() {
                var tercero_id = $('#tercero_id').val();
                if (!tercero_id) {
                    Swal.fire({
                        icon: 'info',
                        title: 'No hay tercero seleccionado',
                        timer: 2000
                    });
                    return;
                }
                $('#bgModalBancos .modal-body').html('Cargando...');
                $('#bgModalBancos').show();
                $.post('peticionesjquery/getBancosTercero.php', {
                    tercero_id: tercero_id
                }, function(data) {
                    $('#bgModalBancos .modal-body').html(data);
                });
            });

            $('#closeModalBancos').on('click', function() {
                $('#bgModalBancos').hide();
            });
            // click fuera del modal para cerrar
            $('#bgModalBancos').on('click', function(e) {
                if (e.target.id === 'bgModalBancos') {
                    $('#bgModalBancos').hide();
                }
            });
            // evitar que click dentro del contenido cierre
            $('#modalBancos').on('click', function(e) {
                e.stopPropagation();
            });
        });
    })(jQuery);
</script>

</html>