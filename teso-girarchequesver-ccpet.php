<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");

$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro1 = "'" . $_GET['filtro1'] . "'";
$filtro2 = "'" . $_GET['filtro2'] . "'";
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 SAS - Tesoreria</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css" rel="stylesheet" type="text/css" />
    <link href="css/style.css" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script language="JavaScript1.2">
        function validar() {
            var x = document.getElementById("tipomov").value;
            document.form2.movimiento.value = x;
            document.form2.submit();
        }

        function buscaop(e) {
            if (document.form2.orden.value != "") {
                document.form2.bop.value = '1';
                document.form2.submit();
            }
        }

        function agregardetalle() {
            if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
                document.form2.agregadet.value = 1;
                document.form2.submit();
            } else {
                alert("Falta informacion para poder Agregar");
            }
        }

        function agregardetalled() {
            if (document.form2.retencion.value != "" && document.form2.vporcentaje.value != "") {
                document.form2.agregadetdes.value = 1;
                document.form2.submit();
            } else {
                alert("Falta informacion para poder Agregar");
            }
        }

        function eliminar(variable) {
            if (confirm("Esta Seguro de Eliminar")) {
                document.form2.elimina.value = variable;
                document.form2.submit();
            }
        }

        function eliminard(variable) {
            if (confirm("Esta Seguro de Eliminar")) {
                document.form2.eliminad.value = variable;
                document.form2.submit();
            }
        }

        function calcularpago() {
            valorp = document.form2.valor.value;
            descuentos = document.form2.totaldes.value;
            valorc = valorp - descuentos;
            document.form2.valorcheque.value = valorc;
            document.form2.valoregreso.value = valorp;
            document.form2.valorretencion.value = descuentos;
        }

        function pdfMunicipal() {
            document.form2.action = "pdfegreso.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function pdfDpto() {
            document.form2.action = "egresoPdf.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function adelante() {
            if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
                document.form2.oculto.value = 1;
                document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
                document.form2.egreso.value = parseFloat(document.form2.egreso.value) + 1;
                var idcta = document.getElementById('egreso').value;
                document.form2.action = "teso-girarchequesver-ccpet.php?idcta=" + idcta;
                document.form2.submit();
            } else {
                // alert("Balance Descuadrado"+parseFloat(document.form2.maximo.value));
            }
        }

        function atrasc() {
            //document.form2.oculto.value=2;
            if (document.form2.ncomp.value > 1) {
                document.form2.oculto.value = 1;
                //document.form2.agregadet.value='';
                //document.form2.elimina.value='';
                document.form2.ncomp.value = document.form2.ncomp.value - 1;
                document.form2.egreso.value = document.form2.egreso.value - 1;
                var idcta = document.getElementById('egreso').value;
                document.form2.action = "teso-girarchequesver-ccpet.php?idcta=" + idcta;
                document.form2.submit();
            }
        }

        function iratras() {
            var idcta = document.getElementById('egreso').value;
            location.href = "teso-girarcheques-buscar.php?idcta=" + idcta;
        }

        function validar2() {
            //   alert("Balance Descuadrado");
            document.form2.oculto.value = 1;
            document.form2.ncomp.value = document.form2.egreso.value;
            //document.form2.agregadet.value='';
            //document.form2.elimina.value='';
            document.form2.action = "teso-girarchequesver-ccpet.php";
            document.form2.submit();
        }

        function despliegamodal2(_valor, _num) {
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventana2').src = "";
            } else {
                let tercero = document.getElementById('tercero').value;
                switch (_num) {
                    case 1: {
                        document.getElementById('ventana2').src = "cuentaBancaria-terceros-ventana.php?tercero=" + tercero;
                    }
                    break;
                }
            }
        }

        function despliegamodalm(_valor, _tip, mensa, pregunta) {
            document.getElementById("bgventanamodalm").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventanam').src = "";
            } else {
                switch (_tip) {
                    case "1":
                        document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
                        break;
                    case "2":
                        document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
                        break;
                    case "3":
                        document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
                        break;
                    case "4":
                        document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
                        break;
                }
            }
        }

        function funcionmensaje() {
            var _cons = document.getElementById('egreso').value;
            document.location.href = "teso-girarchequesver-ccpet.php?idegre=" + _cons + "&scrtop=0&numpag=1&limreg=10&filtro1=&filtro2=";
        }

        function respuestaconsulta(pregunta) {
            switch (pregunta) {
                case "1":
                    // alert("case 1");
                    document.form2.oculto.value = '2';
                    document.form2.submit();
                    break;
            }
        }
    </script>

</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

    <span id="todastablas2"></span>
    <?php
    $numpag = $_GET['numpag'];
    $limreg = $_GET['limreg'];
    $scrtop = 26 * (int) $totreg;
    ?>
    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex"><button type="button"
            onclick="window.location.href='teso-girarcheques-ccpet.php'"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nuevo</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
            </svg>
        </button><button type="button" onclick="window.location.href='teso-girarcheques-buscar.php'"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Buscar</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z">
                </path>
            </svg>
        </button><button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span class="group-hover:text-white">Agenda</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z">
                </path>
            </svg>
        </button><button type="button" onclick="window.open('teso-principal');"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                </path>
            </svg>
        </button><button type="button"
            onclick="mypop=window.open('/financiero/teso-girarchequesver-ccpet.php','','');mypop.focus();"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span class="group-hover:text-white">Duplicar pantalla</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z">
                </path>
            </svg>
        </button>
        <div id="bgventanamodalm" class="bgventanamodalm">
            <div id="ventanamodalm" class="ventanamodalm">
                <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0
                    style=" width:700px; height:130px; top:200; overflow:hidden;">
                </IFRAME>
            </div>
        </div>
        <?php
        $sqlr = "SELECT version FROM configbasica";
        $resr = mysqli_query($linkbd, $sqlr);
        $rowr = ($resr ? mysqli_fetch_array($resr) : null);
        $orden = $rowr['version'];
        if ($orden == 2) {
        ?>
            <button type="button" onclick="pdfDpto()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">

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
        <button type="button" onclick="iratras()"
            class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
    $maxVersion = ultimaVersionGastosCCPET();
    $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
    $_POST['vigencia'] = $vigusu;
    $sqlr = "select *from cuentapagar where estado='S' ";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = ($res ? mysqli_fetch_row($res) : null)) {
        $_POST['cuentapagar'] = $row[1];
    }
    //*********** cuenta origen va al credito y la destino al debito
    if (!$_POST['oculto']) {
        $sqlr = "select *from cuentapagar where estado='S' ";
        $res = mysqli_query($linkbd, $sqlr);
        while ($row = ($res ? mysqli_fetch_row($res) : null)) {
            $_POST['cuentapagar'] = $row[1];
        }
        $sqlr = "select * from tesoegresos ORDER BY id_egreso DESC";
        $res = mysqli_query($linkbd, $sqlr);
        $r = ($res ? mysqli_fetch_row($res) : null);
        $_POST['maximo'] = $r[0];
        $_POST['ncomp'] = $_GET['idegre'];
        $_POST['concepto'] = $r[8];

        $check1 = "checked";
    }
    $_POST['vigencia'] = $vigusu;
    if ($_POST['oculto'] == '1' || !$_POST['oculto']) {
        $sqlr = "select * from tesoegresos where id_egreso=$_POST[ncomp]";
        $res = mysqli_query($linkbd, $sqlr);
        $consec = 0;
        while ($r = ($res ? mysqli_fetch_row($res) : null)) {
            $consec = $r[0];
            $_POST['orden'] = $r[2];
            $_POST['estado'] = $r[13];
            $_POST['tipop'] = $r[14];
            $_POST['banco'] = $r[9];
            $_POST['user'] = $r[17];
            if ($_POST['tipop'] == 'transferencia') {
                $_POST['ntransfe'] = $r[10];
            } else {
                $_POST['ncheque'] = $r[10];
            }

            $_POST['cb'] = $r[12];
            $_POST['transferencia'] = $r[12];
            $_POST['fecha'] = $r[3];
            $_POST['codingreso'] = $r[15];
            $_POST['ningreso'] = buscaEntidadAdministradora($r[15]);
            $_POST['concepto'] = $r[8];
        }
        preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
        $fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
        $_POST['vigencia'] = $fecha[1];
        $_POST['fecha'] = $fechaf;
        $_POST['egreso'] = $consec;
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
            break;
    }
    ?>
    <form name="form2" method="post" action="">
        <?php
        if ($_POST['orden'] != '') {
            //*** busca detalle cdp
            $sqlr = "select * from tesoordenpago where id_orden='$_POST[orden]' ";
            $resp = mysqli_query($linkbd, $sqlr);
            $row = ($resp ? mysqli_fetch_row($resp) : null);
            $sqlRp = "SELECT DISTINCT contrato FROM ccpetrp WHERE ccpetrp.vigencia = '$row[3]' AND ccpetrp.consvigencia = '$row[4]'";
            $intContrato = ((($__q = mysqli_query($linkbd, $sqlRp)) && ($__r = $__q->fetch_assoc())) ? ($__r['contrato'] ?? null) : null);
            //$_POST['concepto'] = $row[7];
            if ($_POST['movimiento'] == '401') {
                $sql1 = "select concepto from tesoegresos where id_orden='$_POST[orden]' AND tipo_mov='401' ";
                $resp1 = mysqli_query($linkbd, $sql1);
                $row1 = ($resp1 ? mysqli_fetch_row($resp1) : null);
                $_POST['concepto'] = $row1[0];
            }
            $_POST['tercero'] = $row[6];
            $_POST['ntercero'] = buscatercero($_POST['tercero']);
            $_POST['tercerocta'] = buscatercero_cta($_POST['tercero']);
            if ($_POST['tercerocta'] == '' && $_POST['numeroCuentaSel'] == '') {
                $sqlr_rp_banco = "SELECT banco FROM ccpetrp_banco WHERE vigencia = '$row[3]' AND consvigencia = '$row[4]'";
                $resp_rp_banco = mysqli_query($linkbd, $sqlr_rp_banco);
                $row_rp_banco = ($resp_rp_banco ? mysqli_fetch_row($resp_rp_banco) : null);

                $sqlr_ter_ban = "select tipo_cuenta, codigo_banco from teso_cuentas_terceros where numero_cuenta='$row_rp_banco[0]' ";
                $res_ter_ban = mysqli_query($linkbd, $sqlr_ter_ban);
                $r_ter_ban = ($res_ter_ban ? mysqli_fetch_row($res_ter_ban) : null);

                $sqlr_banco = "SELECT nombre FROM hum_bancosfun WHERE codigo = '$r_ter_ban[1]'";
                $res_banco = mysqli_query($linkbd, $sqlr_banco);
                $r_banco = ($res_banco ? mysqli_fetch_row($res_banco) : null);

                $_POST['tercerocta'] = $r_banco[0] . " CTA DE " . $r_ter_ban[0] . " " . $row_rp_banco[0];
            }

            $_POST['valororden'] = $row[10];
            $_POST['retenciones'] = $row[12];
            $_POST['totaldes'] = number_format((float) ($_POST['retenciones'] ?? 0), 2);
            $_POST['valorpagar'] = doubleVal($_POST['valororden']) - doubleVal($_POST['retenciones']);
            $_POST['bop'] = "";

            $_POST['medioDePago'] = $row[19];
            if ($_POST['medioDePago'] == '')
                $_POST['medioDePago'] = '-1';
        } else {
            $_POST['cdp'] = "";
            $_POST['detallecdp'] = "";
            $_POST['tercero'] = "";
            $_POST['ntercero'] = "";
            $_POST['bop'] = "";
        }
        ?>
        <div class="tabsic" style="height:34.5%; width:99.6%;">
            <div class="tab">
                <input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
                <input type="hidden" name="contrato" value="<?= $intContrato ?>">
                <label for="tab-1">Egreso</label>
                <div class="content" style="overflow-x:hidden;">
                    <table class="inicio" align="center">
                        <tr>
                            <td class="titulos" colspan="8">Comprobante de Egreso</td>
                            <td class="cerrar" style="width:7%"><a href="teso-principal.php">&nbsp;Cerrar</a></td>
                        </tr>
                        <tr>
                            <td class="saludo1" style="width:2.7cm;">N&deg; Egreso:</td>
                            <td style="width:16%">
                                <a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior"
                                        align="absmiddle"></a>
                                <input name="cuentapagar" type="hidden" value="<?php echo $_POST['cuentapagar'] ?>">
                                <input type="hidden" name="estado" value="<?php echo $_POST['estado'] ?>">

                                <input id="egreso" name="egreso" type="text" value="<?php echo $_POST['egreso'] ?>"
                                    onKeyUp="return tabular(event,this)" onBlur="validar2()" style="width:50%">
                                <input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
                                <input name="user" type="hidden" id="user" value="<?php echo $_POST['user'] ?>">
                                <input name="numeroCuentaSel" type="hidden" id="numeroCuentaSel" value="<?php echo $_POST['numeroCuentaSel'] ?>"
                                    readonly />
                                <a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente"
                                        align="absmiddle"></a>
                                <input type="hidden" value="a" name="atras"><input type="hidden" value="s"
                                    name="siguiente">
                                <input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
                                <input type="text" name="vigencia" value="<?php echo $_POST['vigencia'] ?>"
                                    onKeyUp="return tabular(event,this)" style="width:22%;" readonly>
                            </td>
                            <td class="saludo1" style="width:2.7cm;">Fecha: </td>
                            <td style="width:12%"><input type="text" id="fc_1198971545" name="fecha"
                                    value="<?php echo $_POST['fecha'] ?>" maxlength="10" size="10"
                                    onKeyPress="javascript:return solonumeros(event)"
                                    onKeyUp="return tabular(event,this)" style="width:80%">&nbsp;<a href="#"
                                    onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img
                                        src="imagenes/calendario04.png" style="width:20px;"></a></td>
                            <?php
                            if ($_POST['medioDePago'] != '2') {
                            ?>
                                <td class="saludo1" style="width:10%">Forma de Pago:</td>
                                <td>
                                    <select name="tipop" onChange="validar();"="return tabular(event,this)">
                                        <option value="">Seleccione ...</option>
                                        <option value="cheque" <?php if ($_POST['tipop'] == 'cheque')
                                                                    echo "SELECTED" ?>>Cheque
                                        </option>
                                        <option value="transferencia" <?php if ($_POST['tipop'] == 'transferencia')
                                                                            echo "SELECTED" ?>>Transferencia</option>
                                        <option value="caja" <?php if ($_POST['tipop'] == 'caja')
                                                                    echo "SELECTED" ?>>Efectivo
                                        </option>
                                    </select>
                                </td>
                            <?php
                            } else {
                                $_POST['tipop'] = '';
                                //echo "<td style='width:2.8cm;'></td><td style='width:14%'></td>";
                            ?>
                                <td class="saludo1" style="width:10%">Ingreso:</td>
                                <td style="width:6%;">
                                    <input type="text" id="codingreso" name="codingreso"
                                        value="<?php echo $_POST['codingreso'] ?>" onKeyUp="return tabular(event,this)"
                                        onBlur="buscaing(event)" style="width:100%;" readonly>
                                    <input type="hidden" value="0" name="bin">
                                </td>
                                <td><input type="text" name="ningreso" id="ningreso"
                                        value="<?php echo $_POST['ningreso'] ?>" style="width:100%;" readonly></td>
                            <?php
                            }
                            ?>
                        </tr>
                        <tr>
                            <td class="saludo1">Estado:</td>

                            <td>
                                <?php
                                if ($_POST['estado'] == "S") {
                                    echo "<input name='estado' type='text' value='ACTIVO' size='5' style='width:98%; background-color:#0CD02A; color:white; text-align:center;' readonly >";
                                } else if ($_POST['estado'] == "R") {
                                    echo "<input name='estado' type='text' value='REVERSADO' size='5' style='width:98%; background-color:#FF0000; color:white; text-align:center;' readonly >";
                                } else if ($_POST['estado'] == "N") {
                                    echo "<input name='estado' type='text' value='ANULADO' size='5' style='width:98%; background-color:#FF0000; color:white; text-align:center;' readonly >";
                                }
                                ?>

                            </td>
                            <td class="saludo1">No Orden Pago:</td>
                            <td><input name="orden" type="text" value="<?php echo $_POST['orden'] ?>"
                                    onKeyUp="return tabular(event,this)" onBlur="buscaop(event)" style="width:80%"
                                    readonly><input type="hidden" value="0" name="bop">

                            </td>

                            <td>
                                <select name="tipomov" id="tipomov" onKeyUp="return tabular(event,this)"
                                    onChange="validar()">
                                    <?php
                                    $codMovimiento = '201';
                                    if (isset($_POST['movimiento'])) {
                                        if (!empty($_POST['movimiento']))
                                            $codMovimiento = $_POST['movimiento'];
                                    }
                                    $sql = "SELECT tipo_mov FROM tesoegresos where id_egreso=$_POST[egreso] ORDER BY tipo_mov";

                                    $resultMov = mysqli_query($linkbd, $sql);
                                    $movimientos = [];
                                    $movimientos["201"]["nombre"] = "201-Documento de Creacion";
                                    $movimientos["201"]["estado"] = "";
                                    $movimientos["401"]["nombre"] = "401-Reversion Total";
                                    $movimientos["401"]["estado"] = "";
                                    while ($row = ($resultMov ? mysqli_fetch_row($resultMov) : null)) {
                                        $mov = $movimientos[$row[0]]["nombre"];
                                        $movimientos[$codMovimiento]["estado"] = "selected";
                                        $state = $movimientos[$row[0]]["estado"];
                                        echo "<option value='$row[0]' $state>$mov</option>";
                                    }
                                    $movimientos[$codMovimiento]["estado"] = "";
                                    echo "<input type='hidden' id='movimiento' name='movimiento' value='$_POST[movimiento]' />";
                                    ?>
                                </select>
                            </td>

                        </tr>
                        <tr>
                            <td class="saludo1">Tercero:</td>
                            <td>
                                <input type="text" id="tercero" name="tercero" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>" style="width:98%" readonly>
                            </td>
                            <td colspan="2">
                                <input name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>"
                                    style="width:100%" readonly>
                            </td>
                            <td class="saludo1">Cuenta Bancaria:</td>
                            <td colspan="2">
                                <input name="tercerocta" type="text"
                                    value="<?php echo $_POST['tercerocta'] ?>"
                                    style="width:100%" readonly
                                    class="colordobleclik"
                                    onClick="despliegamodal2('visible',1);">
                            </td>
                        </tr>
                        <tr>
                            <td class="saludo1">Concepto:</td>
                            <td colspan="6"><textarea id="concepto" name="concepto"
                                    style="width:100%; height:40px;resize:none;background-color:#E8F8EF;color:#333;border-color:#ccc;"
                                    readonly><?php echo $_POST['concepto']; ?></textarea></td>
                        </tr>
                        <?php
                        if ($_POST['tipop'] == 'cheque') //**** if del cheques
                        {
                        ?>
                            <tr>
                                <td class="saludo1">Cuenta Bancaria:</td>
                                <td>
                                    <select id="banco" name="banco" onChange="validar()"
                                        onKeyUp="return tabular(event,this)">
                                        <option value="">Seleccione....</option>
                                        <?php
                                        $sqlr = "select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban, tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S'  and tesobancosctas.tipo='Corriente' ";
                                        $res = mysqli_query($linkbd, $sqlr);
                                        while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                                            if ($row[1] == $_POST['banco']) {
                                                echo "<option value='$row[1]' SELECTED>$row[2] - Cuenta $row[3]</option>";
                                                $_POST['nbanco'] = $row[4];
                                                $_POST['ter'] = $row[5];
                                                $_POST['cb'] = $row[2];
                                                $_POST['tcta'] = $row[3];
                                            } else {
                                                echo "<option value='$row[1]'>$row[2] - Cuenta $row[3]</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                    <input name="tcta" type="hidden" value="<?php echo $_POST['tcta'] ?>">
                                    <input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>">
                                    <input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
                                </td>
                                <td colspan="2"><input type="text" id="nbanco" name="nbanco"
                                        value="<?php echo $_POST['nbanco'] ?>" style="width:100%" readonly></td>
                                <td class="saludo1">Cheque:</td>
                                <td><input type="text" id="ncheque" name="ncheque" value="<?php echo $_POST['ncheque'] ?>"
                                        style="width:100%" readonly></td>
                            </tr>
                        <?php
                        } //cierre del if de cheques
                        if ($_POST['tipop'] == 'transferencia') //**** if del transferencias
                        {
                        ?>
                            <tr>
                                <td class="saludo1">Cuenta Bancaria:</td>
                                <td>
                                    <select id="banco" name="banco" onChange="validar()"
                                        onKeyUp="return tabular(event,this)">
                                        <option value="">Seleccione....</option>
                                        <?php
                                        $sqlr = "select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban, tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' ";
                                        $res = mysqli_query($linkbd, $sqlr);
                                        while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                                            echo "";
                                            $i = $row[1];
                                            if ($i == $_POST['banco']) {
                                                echo "<option value='$row[1]' SELECTED>$row[2] - Cuenta $row[3]</option>";
                                                $_POST['nbanco'] = $row[4];
                                                $_POST['ter'] = $row[5];
                                                $_POST['cb'] = $row[2];
                                                $_POST['tcta'] = $row[3];
                                            } else {
                                                echo "<option value='$row[1]'>$row[2] - Cuenta $row[3]</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                    <input name="tcta" type="hidden" value="<?php echo $_POST['tcta'] ?>">
                                    <input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>">
                                    <input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
                                </td>
                                <td colspan="2"><input type="text" id="nbanco" name="nbanco" value="<?php echo $_POST['nbanco'] ?>" style="width:100%" readonly></td>
                                <td class="saludo1">No Transferencia:</td>
                                <td><input type="text" id="ntransfe" name="ntransfe" value="<?php echo $_POST['ntransfe'] ?>" style="width:100%" readonly></td>
                            </tr>
                        <?php
                        } //cierre del if de cheques
                        if ($_POST['tipop'] == 'caja') //**** if del transferencias
                        {
                        ?>
                            <tr>
                                <td class="saludo1">Cuenta Caja:</td>
                                <td>
                                    <select id="banco" name="banco" onChange="validar()"
                                        onKeyUp="return tabular(event,this)">
                                        <option value="">Seleccione....</option>
                                        <?php
                                        $sqlr = "select cuentacaja from tesoparametros";
                                        $res = mysqli_query($linkbd, $sqlr);
                                        while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                                            $_POST['nbanco'] = buscacuenta($row[0]);
                                            echo "";
                                            $i = $row[0];
                                            if ($i == $_POST['banco']) {
                                                echo "<option value='$row[0]' SELECTED>$row[0] - Cuenta $_POST[nbanco]</option>";
                                            } else {
                                                echo "<option value='$row[0]'>$row[0] - Cuenta $_POST[nbanco]</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td colspan="2"><input type="text" id="nbanco" name="nbanco"
                                        value="<?php echo $_POST['nbanco'] ?>" style="width:100%" readonly></td>
                            </tr>
                        <?php
                        } //cierre del if de efectivo
                        ?>
                        <tr>
                            <td class="saludo1">Valor Orden:</td>
                            <td><input name="valororden" type="text" id="valororden"
                                    onKeyUp="return tabular(event,this)" value="<?php echo $_POST['valororden'] ?>"
                                    style="width:98%" readonly></td>
                            <td class="saludo1">Retenciones:</td>
                            <td><input name="retenciones" type="text" id="retenciones"
                                    onKeyUp="return tabular(event,this)" value="<?php echo $_POST['retenciones'] ?>"
                                    style="width:100%" readonly></td>
                            <td class="saludo1">Valor a Pagar:</td>
                            <td><input name="valorpagar" type="text" id="valorpagar"
                                    onKeyUp="return tabular(event,this)" value="<?php echo $_POST['valorpagar'] ?>"
                                    style="width:100%" readonly> <input type="hidden" value="1" name="oculto"></td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="tab">
                <input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
                <label for="tab-2">Retenciones</label>
                <div class="content">
                    <table class="inicio" style="overflow:scroll">
                        <tr>
                            <td class="titulos" colspan="8">Retenciones</td>
                        </tr>
                        <tr>
                            <td></td>
                            <td class="saludo1">Total:</td>
                            <td><input id="totaldes" name="totaldes" type="text" size="10"
                                    value="<?php echo $_POST['totaldes'] ?>" readonly></td>
                        </tr>
                        <tr>
                            <td class="titulos2">Descuento</td>
                            <td class="titulos2">%</td>
                            <td class="titulos2">Valor</td>
                        </tr>
                        <?php
                        if ($_POST['oculto'] != '2') {
                            $totaldes = 0;
                            $_POST['dndescuentos'] = [];
                            $_POST['ddescuentos'] = [];
                            $_POST['dporcentajes'] = [];
                            $_POST['ddesvalores'] = [];
                            $sqlr = "select *from tesoordenpago_retenciones where id_orden=$_POST[orden] and estado='S'";
                            //echo $sqlr;
                            $resd = mysqli_query($linkbd, $sqlr);
                            while ($rowd = ($resd ? mysqli_fetch_row($resd) : null)) {
                                $sqlr2 = "SELECT *from tesoretenciones where id=" . $rowd[0];
                                //echo $sqlr2;
                                $resd2 = mysqli_query($linkbd, $sqlr2);
                                $rowd2 = ($resd2 ? mysqli_fetch_row($resd2) : null);
                                echo "<tr><td class='saludo2'><input name='dndescuentos[]' value='" . $rowd2[1] . " - " . $rowd2[2] . "' type='text' size='100' readonly><input name='ddescuentos[]' value='" . $rowd2[1] . "' type='hidden'></td>";
                                echo "<td class='saludo2'><input name='dporcentajes[]' value='" . $rowd[2] . "' type='text' size='5' readonly></td>";
                                echo "<td class='saludo2'><input name='ddesvalores[]' value='" . ($rowd[3]) . "' type='text' size='15' readonly></td></tr>";
                                // 		 echo "<td class='saludo2'><input name='ddesvalores[]' value='".$_POST[ddesvalores][$x]."' type='text' size='15'></td><td class='saludo2'><a href='#' onclick='eliminard($x)'><img src='imagenes/del.png'></a></td></tr>";
                                $totaldes = $totaldes + ($rowd[3]);
                            }
                        }
                        ?>
                        <script>
                            document.form2.totaldes.value = <?php echo $totaldes; ?>;
                            calcularpago();
                            //       document.form2.valorretencion.value=<?php echo $totaldes; ?>;
                        </script>
                    </table>

                    </table>
                </div>
            </div>

            <div class="tab">
                <input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3; ?>>
                <label for="tab-3">Afectacion Presupuestal</label>
                <div class="content" style="overflow-x:hidden;">
                    <table class="inicio" style="overflow:scroll">
                        <tr>
                            <td class="titulos" colspan="3">Detalle Comprobantes</td>
                        </tr>
                        <tr>
                            <td class="titulos2">Cuenta</td>
                            <td class="titulos2">Nombre Cuenta</td>
                            <td class="titulos2">Valor</td>
                        </tr>
                        <input type="hidden" id="totaldes" name="totaldes" value="<?php echo $_POST['totaldes'] ?>"
                            readonly>

                        <?php

                        //echo "hola";
                        $totaldes = 0;
                        $_POST['dcuenta'] = [];
                        $_POST['ncuenta'] = [];
                        $_POST['rvalor'] = [];
                        $sqlr = "select *from pptoretencionpago where idrecibo=$_POST[egreso] and vigencia=$_POST[vigencia] and cuenta!='' and tipo='egreso'";
                        //echo $sqlr;
                        $resd = mysqli_query($linkbd, $sqlr);

                        $iter = 'saludo1a';
                        $iter2 = 'saludo2';
                        $cr = 0;
                        while ($rowd = ($resd ? mysqli_fetch_row($resd) : null)) {
                            $nresult = buscaNombreCuentaCCPET($rowd[1], 1);
                            echo "<tr class=$iter>
												<td >
													<input name='dcuenta[]' value='$rowd[1]' type='text' size='20' readonly>
												</td>
												<td >
													<input name='ncuenta[]' value='$nresult' type='text' size='55' readonly>
												</td>
												<td >
													<input name='rvalor[]' value='" . number_format((float) ($rowd[3] ?? 0), 2) . "' type='text' size='10' readonly>
												</td>
											</tr>";
                            $var1 = $rowd[3];
                            $var1 = $var1;
                            $cuentavar1 = $cuentavar1 + $var1;
                            $_POST['varto'] = number_format((float) ($cuentavar1 ?? 0), 2, ".", ",");
                        }
                        echo "<tr class=$iter><td> </td></tr>";
                        echo "<tr >
											<td ></td>
											<td>Total:</td>
											<td >
												<input name='varto' id='varto' value='$_POST[varto]' size='10' readonly>
											</td>
										 </tr>";

                        ?>
                        <input type='hidden' name='contrete' value="<?php echo $_POST['contrete'] ?>" />
                    </table>

                </div>
            </div>


        </div>

        <div class="subpantallac4" style="height:40%; width:99.6%; overflow-x:hidden;">
            <table class="inicio">
                <tr>
                    <td colspan="8" class="titulos">Detalle Orden de Pago</td>
                </tr>
                <tr>
                    <td class="titulos2">Cuenta</td>
                    <td class="titulos2">Nombre Cuenta</td>
                    <td class="titulos2">Recurso</td>
                    <td class="titulos2">Valor</td>
                </tr>
                <?php
                if ($_POST['elimina'] != '') {
                    $posi = $_POST['elimina'];
                    unset($_POST['dccs'][$posi]);
                    unset($_POST['dvalores'][$posi]);
                    $_POST['dccs'] = is_array($_POST['dccs']) ? array_values($_POST['dccs']) : null;
                }
                if ($_POST['agregadet'] == '1') {
                    $_POST['dccs'][] = $_POST['cc'];
                    $_POST['agregadet'] = '0';
                ?>
                    <script>
                        //document.form2.cuenta.focus();
                        document.form2.banco.value = "";
                        document.form2.nbanco.value = "";
                        document.form2.banco2.value = "";
                        document.form2.nbanco2.value = "";
                        document.form2.cb.value = "";
                        document.form2.cb2.value = "";
                        document.form2.valor.value = "";
                        document.form2.numero.value = "";
                        document.form2.agregadet.value = "0";
                        document.form2.numero.select();
                        document.form2.numero.focus();
                    </script>
                <?php
                }
                $_POST['totalc'] = 0;
                $sqlr = "select *from tesoordenpago_det where id_orden=$_POST[orden] and tipo_mov='201' ";
                //echo $sqlr;
                $dcuentas[] = [];
                $dncuentas[] = [];
                $resp2 = mysqli_query($linkbd, $sqlr);
                $iter = 'saludo1a';
                $iter2 = 'saludo2';
                while ($row2 = ($resp2 ? mysqli_fetch_row($resp2) : null)) {
                    $sql = "select vigencia,iva FROM tesoordenpago where id_orden=$_POST[orden]";
                    $result = mysqli_query($linkbd, $sql);
                    $vigDocumento = ($result ? mysqli_fetch_array($result) : null);
                    //$_POST[dcuentas][]=$row2[2];
                    $_POST['iva'] = $vigDocumento[1];
                    $nombre = buscacuentaccpetgastos($row2[2], $maxVersion);
                    $nfuente = buscafuenteccpet($row2[2]);
                    //$_POST[dvalores][]=$row2[4];
                    echo "
		 <tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor; this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\">
		 	<td><input name='iva' id='iva' value='" . $_POST['iva'] . "' type='hidden'><input name='dcuentas[]' value='" . $row2[2] . "' type='hidden'>$row2[2]</td>
			<td><input name='dncuentas[]' value='" . $nombre . "' type='hidden' >$nombre</td>
			<td><input name='drecursos[]' value='" . $nfuente . "' type='hidden' >$nfuente</td>
			<td style='text-align:right;'><input name='dvalores[]' value='" . $row2[4] . "' type='hidden' readonly>$row2[4]</td>
		</tr>";
                    $_POST['totalc'] = $_POST['totalc'] + $row2[4];
                    $_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2, ".", ",");
                    $aux = $iter;
                    $iter = $iter2;
                    $iter2 = $aux;
                }
                $resultado = convertir($_POST['valorpagar']);
                $_POST['letras'] = $resultado . " PESOS M/CTE";
                echo "
		<tr class='$iter'>
			<td style='text-align:right;' colspan='3'>Total:</td>
			<td style='text-align:right;'><input name='totalcf' type='hidden' value='$_POST[totalcf]'><input name='totalc' type='hidden' value='$_POST[totalc]'>$_POST[totalcf]</td>
		</tr>
		<tr class='titulos2'>
			<td>Son:</td>
			<td colspan='5'><input name='letras' type='hidden' value='$_POST[letras]'>$_POST[letras]</td>
		</tr>";
                ?>
                <script>
                    document.form2.valor.value = <?php echo $_POST['totalc']; ?>;
                    //calcularpago();
                </script>
            </table>
        </div>
        <?php
        if ($_POST['oculto'] == '2') {
            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
            $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
            //************CREACION DEL COMPROBANTE CONTABLE ************************
            /* $sqlr = "update  tesoegresos set fecha='$fechaf' where id_egreso=$_POST[egreso]";
            $res = mysqli_query($linkbd, $sqlr);
            $sqlr = "update  comprobante_cab set fecha='$fechaf' where 	numerotipo=$_POST[egreso] and tipo_comp=6";
            $res = mysqli_query($linkbd, $sqlr); */

            if ($_POST['numeroCuentaSel'] != '') {
                $sqlRp = "SELECT id_rp, vigencia FROM tesoordenpago where id_orden=$_POST[orden]";
                $resRp = mysqli_query($linkbd, $sqlRp);
                $rowRp = ($resRp ? mysqli_fetch_row($resRp) : null);

                $sqlrBanco = "UPDATE ccpetrp_banco SET banco = '" . $_POST['numeroCuentaSel'] . "' WHERE consvigencia = '" . $rowRp[0] . "' AND vigencia = '" . $rowRp[1] . "'";
                $resBanco = mysqli_query($linkbd, $sqlrBanco);

                echo "<script>despliegamodalm('visible','1','Se ha almacenado el Egreso con Exito');</script>";

                /* echo "<script>
                    document.form2.numeroCuentaSel.value = '';
                    document.form2.oculto.value = '';
                    alert('Se actualizo la cuenta bancaria del RP');
                </script>"; */
            }

            //echo $sqlr;
        } //************ FIN DE IF OCULTO************
        ?>
        <div id="bgventanamodal2">
            <div id="ventanamodal2">
                <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0
                    style="left:500px; width:900px; height:500px; top:200;">
                </IFRAME>
            </div>
        </div>
    </form>
    </td>
    </tr>
    </table>
    </div>
    </div>
</body>

</html>