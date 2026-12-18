<?php
/**
 * RETIRED: Presupuesto > CDP (ver) now lives at
 * presupuesto/procesos/cdp/ver/{consecutivo}?vigencia=
 * (app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpController.php,
 * Modules\Presupuesto\Cdp\CdpRepository and EdicionCdpRecorder), which shows,
 * edits and prints the same CDP movements. This page only forwards old links
 * and bookmarks there, keeping ?is= as the number and ?vig= as the year; the
 * code below is kept only as a record.
 */
$number = (int) ($_GET['is'] ?? 0);
$fiscalYear = preg_match('/^\d{4}$/', (string) ($_GET['vig'] ?? '')) === 1 ? (string) $_GET['vig'] : '';
header('Location: '.($number > 0 ? "presupuesto/procesos/cdp/ver/{$number}".($fiscalYear !== '' ? "?vigencia={$fiscalYear}" : '') : 'ccp-cdp-buscar.php'));
exit;
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require 'comun.inc';
require 'funciones.inc';
require "conversor.php";
require "validaciones.inc";

if (!checkPermisoLegacy("r", "ccp-gestioncdp")) {
    header("location: index2");
    die();
}

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");

?>
<!DOCTYPE>
<html lang=es>

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 - Presupuesto</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
    <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
    <link href="css/style.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
    <script>
        function guardar() {
            if (document.form2.vigencia.value != '' && document.form2.fecha.value != '' && document.form2.solicita.value != '') {
                Swal.fire({
                    icon: 'question',
                    title: '¿Seguro que quieres guardar la información?',
                    showDenyButton: true,
                    confirmButtonText: 'Guardar',
                    denyButtonText: 'Cancelar',
                }).then(
                    (result) => {
                        if (result.isConfirmed) {
                            document.form2.oculto.value = 2;
                            document.form2.submit();
                        } else if (result.isDenied) {
                            Swal.fire('No se guardo la información', '', 'info');
                        }
                    }
                )
            } else {
                Swal.fire(
                    'Error!',
                    'Faltan datos para completar el registro',
                    'error'
                );
                document.form2.fecha.focus();
                document.form2.fecha.select();
            }
        }

        function validar(formulario) {
            var x = document.getElementById("tipomov").value;
            document.form2.movimiento.value = x;
            let ncomp = document.form2.ncomp.value;
            let vigencia = document.form2.vigencia.value;
            document.form2.action = "ccp-cdpVisualizar.php?is=" + ncomp + "&vig=" + vigencia;
            document.form2.submit();
        }

        function pdf() {
            document.form2.action = "cdpPdf.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function pdf2() {
            document.form2.action = "ccp-cdpPdf";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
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
                document.form2.action = "ccp-cdpVisualizar.php";
                document.form2.submit();
            }
        }

        function atrasc() {
            if (document.form2.ncomp.value > 1) {
                document.form2.oculto.value = 1;
                document.form2.ncomp.value = document.form2.ncomp.value - 1;
                document.form2.idcomp.value = document.form2.idcomp.value - 1;
                document.form2.action = "ccp-cdpVisualizar.php";
                document.form2.submit();
            }
        }

        function validar2() {
            document.form2.oculto.value = 1;
            document.form2.ncomp.value = document.form2.idcomp.value;
            document.form2.action = "ccp-cdpVisualizar.php";
            document.form2.submit();
        }

        function anular() {
            Swal.fire({
                title: 'ANULAR CDP:',
                input: 'text',
                inputLabel: '¿por que desea anular el CDP?',
                width: 500,
                inputAttributes: {
                    autocapitalize: 'off',
                    step: 'any'
                },
                showCancelButton: true,
                confirmButtonColor: '#01CC42',
                cancelButtonColor: '#FF121A',
                confirmButtonText: 'Aceptar',
                cancelButtonText: 'Cancelar',
                showLoaderOnConfirm: true,
                preConfirm: (observacion) => {
                    let digitos = observacion.length;
                    if (digitos > 10) {
                        procesoanular(observacion);
                    } else {
                        Swal.showValidationMessage(
                            `La descripción debe contener por lo menos 10 caracteres`
                        )
                    }

                },
            });
        }

        function procesoanular(observacion) {
            document.form2.oculto.value = 3;
            document.form2.obanular.value = observacion;
            document.form2.submit();
        }


        function agregarDetalleVigenciasFuturas() {
            //document.form2.agregaDetalleVigenciasFuturas.value=1;
            //document.form2.tabgroup1.value=2;
            //document.form2.submit();

            if (document.form2.vigenciafutura.value != "" && document.form2.sectorfuturo.value != "" && document.form2.fuentefutura.value != "" && document.form2.proyectofuturo.value != "" && document.form2.valorfuturo.value != "") {

                /* Swal.fire(
                    'Agregado!',
                    'El detalle de vigencia futura ha sido agregado.',
                    'success'
                ); */
                document.form2.oculto.value = '0';
                document.form2.agregaDetalleVigenciasFuturas.value = 1;
                document.form2.submit();
            } else {
                Swal.fire(
                    'Error!',
                    'Por favor complete todos los campos para agregar el detalle de vigencia futura.',
                    'error'
                );
            }
        }

        function eliminarDetalleVigenciasFuturas(id) {
            Swal.fire({
                title: '¿Estás seguro de eliminar este detalle de vigencia futura?',
                text: "¡Esta acción no se puede deshacer!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminarlo',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.form2.eliminaVigenciaFutura.value = id;
                    document.form2.submit();
                }
            });
        }
    </script>

</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

    <span id="todastablas2"></span>
    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex">
        <button type="button" onclick="location.href='ccp-gestioncdp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
        <button type="button" onclick="location.href='ccp-cdp-buscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Buscar</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z">
                </path>
            </svg>
        </button>
        <button type="button" onclick="window.open('ccp-principal');" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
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
            <button type="button" onclick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">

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
            <button type="button" onclick="pdf2()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">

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

        <button type="button" onclick="location.href='ccp-cdp-buscar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
            <span>Atrás</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z">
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

    if ($_POST['oculto'] == '1' || !$_POST['oculto']) {
    }
    if (!$_POST['oculto'] || $_POST['oculto'] == '1') {
        $_POST['vigencia'] = $vigusu;
        if ($_GET['is']) {
            $_POST['ncomp'] = $_GET['is'];
            $_POST['idcomp'] = $_GET['is'];
        }
        $sqlr = "SELECT consvigencia FROM  ccpetcdp WHERE vigencia = '$vigusu' AND tipo_mov='$codMovimiento' ORDER BY consvigencia DESC";
        $res = mysqli_query($linkbd, $sqlr);
        $r = $res ? mysqli_fetch_row($res) : null;
        $_POST['maximo'] = $r[0];
        $_POST['solicita'] = "";
        $_POST['objeto'] = "";
        $_POST['estadoc'] = "";
        $sqlr = "SELECT DISTINCT * FROM ccpetcdp WHERE ccpetcdp.vigencia = '$vigusu' AND ccpetcdp.consvigencia = " . $_POST['ncomp'] . " AND ccpetcdp.tipo_mov = '$codMovimiento' ";
        $res = mysqli_query($linkbd, $sqlr);
        $_POST['agregadet'] = '';
        $cont = 0;
        while ($res && ($row = mysqli_fetch_row($res))) {
            $_POST['vigencia'] = $row[1];
            $_POST['estado'] = $row[5];
            switch ($row[5]) {
                case 'S':
                    $_POST['estadoc'] = 'ACTIVO';
                    $color = " style='background-color:#6eb08e ;color:#fff'";
                    break;
                case 'C':
                    $_POST['estadoc'] = 'COMPLETO';
                    $color = " style='background-color:#4DD699 ; color:#fff'";
                    break;
                case 'N':
                    $_POST['estadoc'] = 'ANULADO';
                    $color = " style='background-color:#aa0000 ; color:#fff'";
                    break;
                case 'R':
                    $_POST['estadoc'] = 'REVERSADO';
                    $color = " style='background-color:#aa0000 ; color:#fff'";
                    break;
            }
            $p1 = substr($row[3], 0, 4);
            $p2 = substr($row[3], 5, 2);
            $p3 = substr($row[3], 8, 2);
            $_POST['fecha'] = $row[3];
            /* preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
            $_POST['fecha'] = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1]; */
            $_POST['solicita'] = $row[6];
            $_POST['objeto'] = $row[7];
            $_POST['numero'] = $row[2];
            $_POST['user'] = $row[10];
        }

        $sqlrVigFut = "SELECT * FROM ccpetcdp_vigencias_futuras WHERE vigencia = '$vigusu' AND consvigencia = '" . $_POST['ncomp'] . "'";
        $resVigFut = mysqli_query($linkbd, $sqlrVigFut);
        $rowVigFut = $resVigFut ? mysqli_fetch_row($resVigFut) : null;
        if ($rowVigFut[0] !== null && $rowVigFut[0] != '') {
            $_POST['numacuerdo'] = $rowVigFut[3];
            $_POST['objacuerdo'] = $rowVigFut[4];


            $_POST['dvigenciafutura'] = [];
            $_POST['dsectorfuturo'] = [];
            $_POST['dfuentefutura'] = [];
            $_POST['dproyectofuturo'] = [];
            $_POST['dvalorfuturo'] = [];

            $sqlrVigFutDet = "SELECT * FROM ccpetcdp_vigencias_futuras_det WHERE idccpetcdp_vigencia_futura = '" . $rowVigFut[0] . "'";
            $resVigFutDet = mysqli_query($linkbd, $sqlrVigFutDet);
            while ($resVigFutDet && ($rowVigFutDet = mysqli_fetch_row($resVigFutDet))) {
                is_array($_POST['dvigenciafutura']) ? array_push($_POST['dvigenciafutura'], $rowVigFutDet[2]) : null;
                is_array($_POST['dsectorfuturo']) ? array_push($_POST['dsectorfuturo'], $rowVigFutDet[3]) : null;
                is_array($_POST['dfuentefutura']) ? array_push($_POST['dfuentefutura'], $rowVigFutDet[4]) : null;
                is_array($_POST['dproyectofuturo']) ? array_push($_POST['dproyectofuturo'], $rowVigFutDet[5]) : null;
                is_array($_POST['dvalorfuturo']) ? array_push($_POST['dvalorfuturo'], $rowVigFutDet[6]) : null;
            }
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
        $sqlr = "SELECT DISTINCT * FROM ccpetcdp_detalle WHERE ccpetcdp_detalle.consvigencia = $_POST[ncomp] AND ccpetcdp_detalle.vigencia='" . $vigusu . "' AND ccpetcdp_detalle.tipo_mov = '$codMovimiento' ORDER BY CUENTA ";
        $res = mysqli_query($linkbd, $sqlr);
        $_POST['agregadet'] = '';
        $cont = 0;
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $_POST['dtipoGasto'][$cont] = $row['tipo_gasto'];
            $sqlSeccionPresupuestal = "SELECT nombre FROM pptoseccion_presupuestal WHERE (id_seccion_presupuestal = '" . intVal($row['seccion_presupuestal']) . "' OR id_seccion_presupuestal = '$row[seccion_presupuestal]')";
            $resSeccionPresupuestal = mysqli_query($linkbd, $sqlSeccionPresupuestal);
            $rowSeccionPresupuestal = $resSeccionPresupuestal ? mysqli_fetch_row($resSeccionPresupuestal) : null;
            $_POST['dsecPresupuestal'][$cont] = $row['seccion_presupuestal'] . ' - ' . $rowSeccionPresupuestal[0];
            $_POST['dmedioPago'][$cont] = $row['medio_pago'];
            $sqlVigencia = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = '$row[codigo_vigenciag]'";
            $resVigencia = mysqli_query($linkbd, $sqlVigencia);
            $rowVigencia = $resVigencia ? mysqli_fetch_row($resVigencia) : null;
            $_POST['dvigGasto'][$cont] = $row['codigo_vigenciag'] . ' - ' . $rowVigencia[0];

            $sqlCuenta = "SELECT nombre FROM cuentasccpet WHERE codigo = '$row[cuenta]'";
            $resCuenta = mysqli_query($linkbd, $sqlCuenta);
            $rowCuenta = $resCuenta ? mysqli_fetch_row($resCuenta) : null;
            $_POST['dcuenta'][$cont] = $row['cuenta'] . ' - ' . $rowCuenta[0];
            //echo  $_POST['dcuenta'][$cont]."<br>";
            $_POST['dbpim'][$cont] = $row['bpim'];

            $sqlrNomProy = "SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = '" . $row['bpim'] . "' AND vigencia = '" . $row['vigencia'] . "'";
            $respNomProy = mysqli_query($linkbd, $sqlrNomProy);
            $rowNomProy = $respNomProy ? mysqli_fetch_row($respNomProy) : null;
            $_POST['nombreProyecto'][$cont] = $rowNomProy[0];

            $sqlrIndPro = "SELECT producto FROM ccpetproductos WHERE codigo_indicador = '" . $row['indicador_producto'] . "'";
            $respIndPro = mysqli_query($linkbd, $sqlrIndPro);
            $rowNomIndPro = $respIndPro ? mysqli_fetch_row($respIndPro) : null;
            $_POST['indpro'][$cont] = $rowNomIndPro[0];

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


            /* if ($_POST['dproductoservicio'][0] < 4){

                               $sqlcp = "SELECT * FROM `ccpetbienestransportables`";
                               $rescp = mysqli_query($linkbd,$sqlcp);
                               $rowcp = $rescp ? mysqli_fetch_row($rescp) : null;
                               $_POST['dproductoservicio'][$cont] = $rowcp;
                               echo $rowcp;
                           }
                           else {
                               $sqlcp = "SELECT * FROM 'ccpetservicios'";
                           } */

            $_POST['nomCpc'][$cont] = $nomCpc;

            $_POST['dprogramatico'][$cont] = $row['indicador_producto'];
            $_POST['dproductoservicio'][$cont] = $row['productoservicio'];
            $_POST['ddivipola'][$cont] = $row['divipola'];
            $_POST['dchip'][$cont] = $row['chip'];
            $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$row[fuente]' AND  LENGTH(codigo_fuente) > 6";
            $resFuente = mysqli_query($linkbd, $sqlFuente);
            $rowFuente = $resFuente ? mysqli_fetch_row($resFuente) : null;
            $_POST['dfuente'][$cont] = $row['fuente'] . ' - ' . $rowFuente[0];
            $_POST['dvalor'][$cont] = $row['valor'];
            $cont++;
        }
        $sqlrp = "SELECT valor FROM ccpetrp WHERE estado <> 'R' AND estado <> 'N' AND tipo_mov = '201' AND vigencia = '$vigusu' AND idcdp = '" . $_POST['ncomp'] . "'";
        $resrp = mysqli_query($linkbd, $sqlrp);
        $_POST['numrp'] = $resrp ? mysqli_num_rows($resrp) : null;
    }
    if (!$_POST['oculto']) {


        $check1 = "checked";
    }
    switch ($_POST['tabgroup1']) {
        case 1:
            $check1 = 'checked';
            break;
        case 2:
            $check2 = 'checked';
            break;
        case 3:
            $check3 = 'checked';
    }
    ?>
    <form name="form2" method="post" action="">
        <div class="tabsic" style="height:80%; width:99.6%;">
            <div class="tab">
                <input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
                <label for="tab-1">Información General</label>
                <div class="content" style="overflow-x:hidden;">
                    <table class="inicio ancho">
                        <tr>
                            <td class="titulos" colspan="10">.: Certificado Disponibilidad Presupuestal </td>
                        </tr>
                        <tr>
                            <td style="width:9%;" class="saludo1">N&uacute;mero:</td>
                            <input type="hidden" name="obanular" id="obanular" value="<?php echo $_POST['obanular'] ?>" />
                            <input type="hidden" name="cuentacaja" value="<?php echo $_POST['cuentacaja'] ?>" />
                            <input type="hidden" name="ncomp" value="<?php echo $_POST['ncomp'] ?>" />
                            <input type="hidden" name="numrp" id='numrp' value="<?php echo $_POST['numrp'] ?>" />
                            <input type="hidden" name="atras" value="a" />
                            <input type="hidden" value="s" name="siguiente" />
                            <input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" />
                            <input name="numero" type="hidden" id="numero" value="<?php echo $_POST['numero'] ?>" readonly />
                            <input name="user" type="hidden" id="user" value="<?php echo $_POST['user'] ?>" readonly />
                            <td style="width:15%;"><img src="imagenes/back.png" title="Anterior" onClick="atrasc()"
                                    class="icobut">&nbsp;<input type="text" name="idcomp" value="<?php echo $_POST['idcomp'] ?>"
                                    onKeyUp="return tabular(event,this) " style="width:50%;" onBlur="validar2()" />&nbsp;<img
                                    src="imagenes/next.png" title="Siguiente" onClick="adelante()" class="icobut" /></td>
                            <td style="width:9%;" class="saludo1">Vigencia:</td>
                            <td style="width:10%;"><input style="width:100%;" type="text" name="vigencia"
                                    value="<?php echo $_POST['vigencia'] ?>" readonly></td>
                            <td class="saludo1" style="width:9%;">Fecha:</td>
                            <td style="width:12%;"><input name="fecha" type="date" id="fc_1198971545" title="DD/MM/YYYY"
                                    value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this)"
                                    onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:80%;">&nbsp;</a>
                            </td>
                            <input type="hidden" name="chacuerdo" value="1">
                            <td class="saludo1">Estado</td>
                            <td>
                                <input name="estadoc" type="text" id="estadoc" value="<?php echo $_POST['estadoc'] ?>" <?php echo $color; ?> readonly>
                            </td>
                            <td>
                                <select name="tipomov" id="tipomov" onKeyUp="return tabular(event,this)" onChange="validar()"
                                    style="float:right">
                                    <?php
                                    $codMovimiento = '201';
                                    if (isset($_POST['movimiento'])) {
                                        if (!empty($_POST['movimiento'])) {
                                            $codMovimiento = $_POST['movimiento'];
                                        }
                                    }
                                    $sql = "SELECT tipo_mov FROM ccpetcdp where consvigencia=$_POST[ncomp] AND vigencia='$vigusu' ORDER BY tipo_mov";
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

                                    ?>
                                </select>
                                <?php
                                echo "<input type='hidden' id='movimiento' name='movimiento' value='$_POST[movimiento]' />";
                                /* if (($_POST['numrp'] == 0) && ($_POST['estadoc'] == 'ACTIVO')) {

                                    echo "<td><em class='botonflecharoja' onClick='anular();'>Anular</em></td>";
                                } */
                                ?>
                                <input name="estado" type="hidden" id="estado" value="<?php echo $_POST['estado'] ?>">
                            </td>
                        </tr>
                        <tr>
                            <td class="saludo1"><input type="hidden" value="1" name="oculto">Solicita:</td>
                            <?php
                            if ((\App\LegacyNumber::of($_POST['numrp']) == 0) && ($_POST['estadoc'] == 'ACTIVO')) {
                                echo "
                                            <td colspan='8'>
                                                <input type='text' name='solicita' id='solicita' onKeyUp='return tabular(event,this)' style='width:100%;' value='" . $_POST['solicita'] . "'>
                                            </td>";
                            } else {
                                echo "
                                            <td colspan='8'><input type='text' name='solicita' id='solicita' onKeyUp='return tabular(event,this)' style='width:100%;' value='" . $_POST['solicita'] . "'></td>";
                            }
                            ?>
                        </tr>
                        <tr>
                            <td class="saludo1">Objeto:</td>
                            <td colspan="8">
                                <textarea name="objeto" id="objeto" style="width:100%; form-sizing: content; max-height: 100px; min-height: 20px; resize: vertical; " class="estilos-scroll"><?php echo htmlspecialchars($_POST['objeto']) ?></textarea>

                            </td>
                        </tr>
                        <tr>
                            <!-- <td class="saludo1">Versión TRD:</td>
                                <td>
                                    <input type="text" name="versionTRD" id="versionTRD" value="<?php echo $_POST['versionTRD'] ?>"
                                        style="width:100%;">
                                </td>
                                <td class="saludo1">Fecha TRD:</td>
                                <td style="width:10%;"><input type="text" name="fechaTRD" id="fc_1198971546" title="DD/MM/YYYY"
                                        value="<?php echo $_POST['fechaTRD']; ?>" onKeyUp="return tabular(event,this)"
                                        onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:100%;" onChange=""
                                        class="colordobleclik" onDblClick="displayCalendarFor('fc_1198971546');" autocomplete="off">
                                </td>
                                <td class="saludo1">Código TRD:</td>
                                <td>
                                    <input type="text" name="codigoTRD" id="codigoTRD" value="<?php echo $_POST['codigoTRD'] ?>">
                                </td> -->

                        </tr>
                    </table>
                    <?php
                    if (!$_POST['oculto']) {
                        //echo "<script>document.form2.fecha.focus();</script>";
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
                    <!-- <div class="subpantalla" style="height:70%; width:99.6%; overflow-x:hidden;"> -->
                    <table class="inicio" width="99%">
                        <tr>
                            <td class="titulos" colspan="11">Detalle CDP</td>
                        </tr>
                        <tr style="text-align: center;">
                            <!-- <td class="titulos2">Tipo de Gasto</td> -->
                            <td class="titulos2">Dependencia</td>
                            <td class="titulos2">Medio de Pago</td>
                            <td class="titulos2">Vig. de Gasto</td>
                            <td class="titulos2">Proyecto</td>
                            <td class="titulos2">Program&aacute;tico</td>
                            <td class="titulos2">Cuenta CCPET</td>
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
                                            <input type='hidden' name='nombreProyecto[]' value='" . $_POST['nombreProyecto'][$x] . "'/>
                                            <input type='hidden' name='indpro[]' value='" . $_POST['indpro'][$x] . "'/>
                                            <input type='hidden' name='dprogramatico[]' value='" . $_POST['dprogramatico'][$x] . "'/>
                                            <input type='hidden' name='dcuenta[]' value='" . $_POST['dcuenta'][$x] . "'/>
                                            <input type='hidden' name='dfuente[]' value='" . $_POST['dfuente'][$x] . "'/>
                                            <input type='hidden' name='dproductoservicio[]' value='" . $_POST['dproductoservicio'][$x] . "'/>
                                            <input type='hidden' name='nomCpc[]' value='" . $_POST['nomCpc'][$x] . "'/>
                                            <input type='hidden' name='ddivipola[]' value='" . $_POST['ddivipola'][$x] . "'/>
                                            <input type='hidden' name='dchip[]' value='" . $_POST['dchip'][$x] . "'/>
                                            <input type='hidden' name='dvalor[]' value='" . $_POST['dvalor'][$x] . "'/>
                                            <tr style='text-align:center;' class=$iter1>
                                                <td style='width:10%;></td>
                                                <td style='width:15%;'>" . $_POST['dsecPresupuestal'][$x] . "</td>
                                                <td style='width:5%;'>" . $_POST['dmedioPago'][$x] . "</td>
                                                <td style='width:5%;'>" . $_POST['dvigGasto'][$x] . "</td>
                                                <td style='width:5%;'>" . $_POST['dbpim'][$x] . " - " . $_POST['nombreProyecto'][$x] . "</td>
                                                <td style='width:5%;'>" . $_POST['dprogramatico'][$x] . ' - ' . $_POST['indpro'][$x] . "</td>
                                                <td style='width:20%;'>" . $_POST['dcuenta'][$x] . "</td>
                                                <td style='width:10%;'>" . $_POST['dfuente'][$x] . "</td>
                                                <td style='width:20%;'>" . $_POST['dproductoservicio'][$x] . " - " . $_POST['nomCpc'][$x] . "</td>
                                                <td style='width:10%;text-align:right;'>" . number_format((float) ($_POST['dvalor'][$x] ?? 0), 2, $_SESSION["spdecimal"], $_SESSION["spmillares"]) . "</td>
                                            </tr>";
                            $gas = $_POST['dvalor'][$x];
                            $aux = $iter1;
                            $iter1 = $iter2;
                            $iter2 = $aux;
                            $gas = $gas;
                            $cuentagas = $cuentagas + \App\LegacyNumber::of($gas);
                            $_POST['cuentagas2'] = $cuentagas;
                            $total = number_format((float) ($total ?? 0), 2, $_SESSION["spdecimal"], "");
                            $_POST['cuentagas'] = number_format((float) ($cuentagas ?? 0), 2, $_SESSION["spdecimal"], $_SESSION["spmillares"]);
                            $resultado = convertir($_POST['cuentagas2']);
                            $_POST['letras'] = $resultado . " Pesos";
                        }
                        echo "
                                        <input type='hidden' name='cuentagas' id='cuentagas' value='$_POST[cuentagas]'/>
                                        <input type='hidden' name='cuentagas2' id='cuentagas2' value='$_POST[cuentagas2]'/>
                                        <input type='hidden' name='letras' id='letras' value='$_POST[letras]'/>
                                        <tr class=$iter1>
                                            <td colspan='8' style='text-align:right;'>Total:</td>
                                            <td style='text-align:right;'>$_POST[cuentagas]</td>
                                        </tr>
                                        <tr>
                                            <td class='saludo1'>Son:</td>
                                            <td class='saludo1' colspan= '11'>$resultado</td>
                                        </tr>";
                        $errorFecha = '';
                        if ($_POST['oculto'] == '2' && $_POST['tipomov'] == '201') {
                            $sqlrAnt = "SELECT consvigencia, fecha FROM ccpetcdp WHERE vigencia = '" . $_POST['vigencia'] . "' AND tipo_mov = '201' AND estado != 'N' AND consvigencia < '" . $_POST['idcomp'] . "' ORDER BY consvigencia DESC LIMIT 1";
                            $resAnt = mysqli_query($linkbd, $sqlrAnt);
                            $rowAnt = $resAnt ? mysqli_fetch_row($resAnt) : null;

                            $sqlrSig = "SELECT consvigencia, fecha FROM ccpetcdp WHERE vigencia = '" . $_POST['vigencia'] . "' AND tipo_mov = '201' AND estado != 'N' AND consvigencia > '" . $_POST['idcomp'] . "' ORDER BY consvigencia ASC LIMIT 1";
                            $resSig = mysqli_query($linkbd, $sqlrSig);
                            $rowSig = $resSig ? mysqli_fetch_row($resSig) : null;

                            if ($rowAnt && $_POST['fecha'] < $rowAnt[1]) {
                                $errorFecha = "La fecha del CDP no puede ser anterior a la del CDP Nº " . $rowAnt[0] . " (" . $rowAnt[1] . ")";
                            } elseif ($rowSig && $_POST['fecha'] > $rowSig[1]) {
                                $errorFecha = "La fecha del CDP no puede ser posterior a la del CDP Nº " . $rowSig[0] . " (" . $rowSig[1] . ")";
                            }
                        }
                        if ($errorFecha != '') {
                            echo "
                                                <script>
                                                    Swal.fire('Error!', '$errorFecha', 'error');
                                                </script>";
                        } elseif ($_POST['oculto'] == '2') {
                            //echo $_POST['fecha'];
                            //$fechaNuevo = date('Y-m-d', strtotime($_POST['fecha']));
                            $sqlrVDel = "DELETE FROM ccpetcdp_vigencias_futuras WHERE vigencia = '" . $_POST['vigencia'] . "' AND consvigencia = '" . $_POST['idcomp'] . "'";
                            mysqli_query($linkbd, $sqlrVDel);
                            $sqlrVSel = "SELECT * FROM ccpetcdp_vigencias_futuras WHERE vigencia = '" . $_POST['vigencia'] . "' AND consvigencia = '" . $_POST['idcomp'] . "'";
                            $resVSel = mysqli_query($linkbd, $sqlrVSel);
                            $rowVSel = $resVSel ? mysqli_fetch_row($resVSel) : null;
                            $sqlrVDetDel = "DELETE FROM ccpetcdp_vigencias_futuras_det WHERE idccpetcdp_vigencia_futura = '" . $rowVSel[0] . "'";
                            mysqli_query($linkbd, $sqlrVDetDel);

                            if (count((array) $_POST['dvigenciafutura']) > 0) {

                                /* $sqlrVSel = "SELECT * FROM ccpetcdp_vigencias_futuras WHERE vigencia = '" . $_POST['vigencia'] . "' AND consvigencia = '" . $_POST['idcomp'] . "'";
                                        $resVSel = mysqli_query($linkbd, $sqlrVSel);
                                        $rowVSel = $resVSel ? mysqli_fetch_row($resVSel) : null; */
                                /* if ($rowVSel[0] == '' || $rowVSel[0] == null) { */
                                $sqlrVIns = "INSERT INTO ccpetcdp_vigencias_futuras (vigencia, consvigencia, num_acuerdo, objeto) VALUES ('" . $_POST['vigencia'] . "', '" . $_POST['idcomp'] . "', '" . $_POST['numacuerdo'] . "', '" . $_POST['objacuerdo'] . "')";
                                mysqli_query($linkbd, $sqlrVIns);
                                $id = mysqli_insert_id($linkbd);
                                foreach ($_POST['dvigenciafutura'] as $key => $value) {
                                    $sqlrVDetIns = "INSERT INTO ccpetcdp_vigencias_futuras_det (idccpetcdp_vigencia_futura, vigencia, sector, fuente, proyecto, valor) VALUES ( '" . $id . "', '" . $_POST['dvigenciafutura'][$key] . "', '" . $_POST['dsectorfuturo'][$key] . "', '" . $_POST['dfuentefutura'][$key] . "', '" . $_POST['dproyectofuturo'][$key] . "', '" . str_replace(',', '', $_POST['dvalorfuturo'][$key]) . "')";
                                    mysqli_query($linkbd, $sqlrVDetIns);
                                }

                                /* }else{

                                            $sqlrVDel = "DELETE FROM ccpetcdp_vigencias_futuras WHERE vigencia = '" . $_POST['vigencia'] . "' AND consvigencia = '" . $_POST['idcomp'] . "'";
                                            mysqli_query($linkbd, $sqlrVDel);
                                            $sqlrVDetDel = "DELETE FROM ccpetcdp_vigencias_futuras_det WHERE idccpetcdp_vigencia_futura = '" . $rowVSel[0] . "'";
                                            mysqli_query($linkbd, $sqlrVDetDel);
                                        } */
                            }

                            $sqlr = "UPDATE ccpetcdp SET objeto = '" . $_POST['objeto'] . "', solicita = '" . $_POST['solicita'] . "', fecha = '" . $_POST['fecha'] . "' WHERE vigencia = '" . $_POST['vigencia'] . "' AND consvigencia = '" . $_POST['idcomp'] . "' AND tipo_mov = '" . $_POST['tipomov'] . "'";
                            mysqli_query($linkbd, $sqlr);

                            echo "
                                                <script>
                                                    Swal.fire({
                                                        icon: 'success',
                                                        title: 'Se actualizo con exito el CDP Nº " . $_POST['idcomp'] . "',
                                                        showConfirmButton: false,
                                                        timer: 2500
                                                    }).then((response) => {
                                                        
                                                    });
                                                </script>";
                        }
                        if ($_POST['oculto'] == '3') {
                            $sqlr = "UPDATE ccpetcdp SET estado = 'N' WHERE vigencia = '" . $_POST['vigencia'] . "' AND consvigencia = '" . $_POST['idcomp'] . "' AND tipo_mov = '" . $_POST['tipomov'] . "'";
                            if (!mysqli_query($linkbd, $sqlr)) {
                                echo "<script>Swal.fire('No se pudo anular', '', 'error');</script>
                                                ";
                            } else {
                                $sqldet = "UPDATE ccpetcdp_detalle SET valor = '0' WHERE vigencia = '" . $_POST['vigencia'] . "' AND consvigencia = '" . $_POST['idcomp'] . "'";
                                mysqli_query($linkbd, $sqldet);
                                cargartrazas('presu', 'ccpetcdp', 'anular', $_POST['idcomp'], '0', '0', $_POST['vigencia'], $_POST['obanular'], $sqlr);
                                cargartrazas('presu', 'ccpetcdp_detalle', 'anular', $_POST['idcomp'], '0', '0', $_POST['vigencia'], $_POST['obanular'], $sqldet);
                                $sqlunion = "SELECT nomina FROM hum_nom_cdp_rp WHERE vigencia = '$vigusu' AND cdp = '" . $_POST['idcomp'] . "'";
                                $resunion = mysqli_query($linkbd, $sqldet);
                                $rowunion = $resunion ? mysqli_num_rows($resunion) : null;
                                if ($rowunion[0] != '') {
                                    $sqluni = "UPDATE hum_nom_cdp_rp SET cdp = '0' WHERE nomina = '$rowunion[0]'";
                                    mysqli_query($linkbd, $sqluni);
                                    cargartrazas('hum', 'hum_nom_cdp_rp', 'anular', $rowunion[0], '0', '0', $_POST['vigencia'], $_POST['obanular'], $sqldet);
                                }
                                echo "
                                                <script>
                                                    Swal.fire({
                                                        icon: 'success',
                                                        title: 'Se anulo con exito el CDP Nº " . $_POST['idcomp'] . "',
                                                        showConfirmButton: false,
                                                        timer: 2500
                                                    }).then((response) => {
                                                        validar2();
                                                    });
                                                </script>";
                            }
                        }
                        ?>
                    </table>
                    <!-- </div> -->
                </div>
            </div>
            <div class="tab">
                <input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
                <label for="tab-2">Vigencias Futuras</label>
                <div class="content" style="overflow-x:hidden;">
                    <table class="inicio ancho">
                        <tr>
                            <td class="titulos" colspan="10">.: Información del Acuerdo </td>
                        </tr>
                        <tr>
                            <td class="saludo1" style="width:9%;">
                                Número del Acuerdo:
                            </td>
                            <td style="width:10%;">
                                <input type="text" name="numacuerdo" id="numacuerdo" onKeyUp="return tabular(event,this)" style="width:100%;"
                                    value="<?php echo $_POST['numacuerdo']; ?>">
                            </td>
                            <td class="saludo1" style="width:9%;">
                                Objeto del Acuerdo:
                            </td>
                            <td colspan="5">
                                <input type="text" name="objacuerdo" id="objacuerdo" onKeyUp="return tabular(event,this)" style="width:100%;"
                                    value="<?php echo $_POST['objacuerdo']; ?>">
                            </td>
                        </tr>
                        <tr>
                            <td class="titulos" colspan="10">.: Detalles </td>
                        </tr>
                        <tr>
                            <td class="saludo1">.: Vigencia </td>
                            <td style="width:10%;">
                                <input type="text" name="vigenciafutura" id="vigenciafutura" onKeyUp="return tabular(event,this)" style="width:100%;"
                                    value="<?php echo $_POST['vigenciafutura']; ?>">
                            </td>
                            <td class="saludo1">.: Sector </td>
                            <td style="width:30%;">
                                <input type="text" name="sectorfuturo" id="sectorfuturo" onKeyUp="return tabular(event,this)" style="width:100%;"
                                    value="<?php echo $_POST['sectorfuturo']; ?>">
                            </td>
                            <td class="saludo1" style="width:10%;"> .: Fuente</td>
                            <td colspan="2">
                                <input type="text" name="fuentefutura" id="fuentefutura" onKeyUp="return tabular(event,this)" style="width:100%;"
                                    value="<?php echo $_POST['fuentefutura']; ?>">
                            </td>

                        </tr>
                        <tr>
                            <td class="saludo1" style="width:9%;">.: Proyecto</td>
                            <td colspan="3">
                                <input type="text" name="proyectofuturo" id="proyectofuturo" onKeyUp="return tabular(event,this)" style="width:100%;"
                                    value="<?php echo $_POST['proyectofuturo']; ?>">
                            </td>
                            <td class="saludo1" style="width:9%;">.: Valor</td>
                            <td style="width:10%;">
                                <input type="text" name="valorfuturo" id="valorfuturo" onKeyUp="return tabular(event,this)" style="width:100%;"
                                    value="<?php echo $_POST['valorfuturo']; ?>">
                            </td>
                            <td style="width:9%;">
                                <input type="button" name="agregard" id="agregard" value="   Agregar   " onClick="agregarDetalleVigenciasFuturas()" style="width:100%;">
                                <input type="hidden" name="agregaDetalleVigenciasFuturas" id="agregaDetalleVigenciasFuturas" value="0">
                            </td>
                        </tr>
                    </table>
                    <?php
                    if ($_POST['eliminaVigenciaFutura'] != '') {
                        $indiceEliminar = $_POST['eliminaVigenciaFutura'];
                        is_array($_POST['dvigenciafutura']) ? array_splice($_POST['dvigenciafutura'], $indiceEliminar, 1) : null;
                        is_array($_POST['dsectorfuturo']) ? array_splice($_POST['dsectorfuturo'], $indiceEliminar, 1) : null;
                        is_array($_POST['dfuentefutura']) ? array_splice($_POST['dfuentefutura'], $indiceEliminar, 1) : null;
                        is_array($_POST['dproyectofuturo']) ? array_splice($_POST['dproyectofuturo'], $indiceEliminar, 1) : null;
                        is_array($_POST['dvalorfuturo']) ? array_splice($_POST['dvalorfuturo'], $indiceEliminar, 1) : null;
                        echo "<script>
                                        document.getElementById('eliminaVigenciaFutura').value = '';
                                    </script>";
                    }

                    if ($_POST['agregaDetalleVigenciasFuturas'] == '1') {
                        $_POST['dvigenciafutura'][] = $_POST['vigenciafutura'];
                        $_POST['dsectorfuturo'][] = $_POST['sectorfuturo'];
                        $_POST['dfuentefutura'][] = $_POST['fuentefutura'];
                        $_POST['dproyectofuturo'][] = $_POST['proyectofuturo'];
                        $_POST['dvalorfuturo'][] = $_POST['valorfuturo'];
                        $_POST['agregaDetalleVigenciasFuturas'] = '0';
                        echo "
                                    <script>
                                        document.form2.vigenciafutura.value = '';
                                        document.form2.sectorfuturo.value = '';
                                        document.form2.fuentefutura.value = '';
                                        document.form2.proyectofuturo.value = '';
                                        document.form2.valorfuturo.value = '';
                                    </script>";
                    }
                    ?>
                    <table class="inicio">
                        <tr>
                            <td class="titulos" colspan="10">.: Vigencias Futuras </td>
                        </tr>
                        <tr>
                            <td class="saludo1">.: Vigencia</td>
                            <td class="saludo1">.: Sector</td>
                            <td class="saludo1">.: Fuente</td>
                            <td class="saludo1">.: Proyecto</td>
                            <td class="saludo1">.: Valor</td>
                            <td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='eliminaVigenciaFutura' id='eliminaVigenciaFutura'></td>
                        </tr>
                        <?php
                        $contador = 0;
                        foreach ($_POST['dvigenciafutura'] as $vigenciafutura) {
                            echo "<tr>";
                            echo "<td class='saludo2'><input type='hidden' name='dvigenciafutura[]' value='" . $_POST['dvigenciafutura'][$contador] . "'>" . $_POST['dvigenciafutura'][$contador] . "</td>";
                            echo "<td class='saludo2'><input type='hidden' name='dsectorfuturo[]' value='" . $_POST['dsectorfuturo'][$contador] . "'>" . $_POST['dsectorfuturo'][$contador] . "</td>";
                            echo "<td class='saludo2'> <input type='hidden' name='dfuentefutura[]' value='" . $_POST['dfuentefutura'][$contador] . "'>" . $_POST['dfuentefutura'][$contador] . "</td>";
                            echo "<td class='saludo2'> <input type='hidden' name='dproyectofuturo[]' value='" . $_POST['dproyectofuturo'][$contador] . "'>" . $_POST['dproyectofuturo'][$contador] . "</td>";
                            echo "<td class='saludo2'> <input type='hidden' name='dvalorfuturo[]' value='" . $_POST['dvalorfuturo'][$contador] . "'>" . $_POST['dvalorfuturo'][$contador] . "</td>";
                            echo "<td class='saludo2' style='text-align:center; cursor:pointer'><img src='imagenes/del.png' onClick='eliminarDetalleVigenciasFuturas(" . $contador . ")'></td>";
                            echo "</tr>";
                            $contador++;
                        }
                        ?>
                    </table>
                </div>
            </div>
        </div>
    </form>
    </div>
    </div>
</body>

</html>