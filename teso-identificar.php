<?php
/**
 * RETIRED: Tesorería > Identificar recaudo por clasificar (crear) now lives at
 * tesoreria/recaudos/identificar/crear
 * (app/Http/Controllers/Tesoreria/Recaudos/IdentificarRecaudoController.php,
 * Modules\Tesoreria\RecaudoPorClasificar\Identificacion), which does the same
 * for movement 201. The reversal branch (movement 401), which no screen
 * reached, was not ported. This page only forwards the menu option, old links
 * and bookmarks there; the code below is kept only as a record.
 */
header('Location: tesoreria/recaudos/identificar/crear');
exit;
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
require 'conversor.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
titlepag();
if (!checkPermisoLegacy("w", "teso-identificar")) {
    header("location: index2");
    die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 - Tesoreria</title>
    <link href="favicon.ico" rel="shortcut icon" />

    <script>
        //************* ver reporte ************
        //***************************************
        function verep(idfac) {
            document.form1.oculto.value = idfac;
            document.form1.submit();
        }

        //************* genera reporte ************
        //***************************************
        function genrep(idfac) {
            document.form2.oculto.value = idfac;
            document.form2.submit();
        }

        function buscacta(e) {
            if (document.form2.cuenta.value != "") {
                document.form2.bc.value = '1';
                document.form2.submit();
            }
        }

        function validar() {
            document.form2.oculto.value = '3';
            document.form2.submit();
        }

        function validar1() {
            document.form2.submit();
        }

        function buscater(e) {
            if (document.form2.tercero.value != "") {
                document.form2.bt.value = '1';
                document.form2.submit();
            }
        }

        function agregardetalle() {
            if (document.form2.codingreso.value != "" && document.form2.valor.value > 0) {
                document.form2.agregadet.value = 1;
                //document.form2.chacuerdo.value=2;
                document.form2.submit();
            } else {
                alert("Falta informacion para poder Agregar");
            }
        }

        function eliminar(variable) {
            if (confirm("Esta Seguro de Eliminar")) {
                document.form2.elimina.value = variable;
                //eli=document.getElementById(elimina);
                vvend = document.getElementById('elimina');
                //eli.value=elimina;
                vvend.value = variable;
                document.form2.submit();
            }
        }

        //************* genera reporte ************
        //***************************************
        /*function guardar()
        {
            ingresos2=document.getElementsByName('dcoding[]');
            if (document.form2.fecha.value!='' && ingresos2.length>0 && document.form2.presupuesto.value!='-1')
            {
                if (confirm("Esta Seguro de Guardar"))
                {
                document.form2.oculto.value=2;
                document.form2.submit();
                }
            }
            else{
            alert('Faltan datos para completar el registro');
                document.form2.fecha.focus();
                document.form2.fecha.select();
            }
        }*/
        function guardar() {
            if (document.form2.tipomovimiento.value == '201') {
                var validacion01 = document.form2.concepto.value;
                if (validacion01.trim() != '' && document.form2.fecha.value != '') {
                    if (document.getElementById('nbanco').value != '') {
                        despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
                    } else {
                        despliegamodalm('visible', '2', 'Falta informacion para Crear la Cuenta');
                    }

                } else {
                    despliegamodalm('visible', '2', 'Falta informacion para Crear la Cuenta');
                }

            } else {
                despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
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

        function respuestaconsulta(pregunta) {
            switch (pregunta) {
                case "1":
                    document.getElementById('oculto').value = "2";
                    document.form2.submit();
                    break;
                case "2":
                    document.getElementById('tipoelimina').value = "1";
                    document.form2.submit();
                    break;
                case "3":
                    document.getElementById('tipoelimina').value = "2";
                    document.form2.submit();
                    break;
            }
        }

        function funcionmensaje() {
            if (document.form2.tipomovimiento.value == '201') {
                var codig = document.form2.idcomp.value;
                document.location.href = "teso-editaidentificar.php?idrecaudo=" + codig;
            } else {
                var codig = document.form2.numIngreso.value;
                document.location.href = "teso-editaidentificar.php?idrecaudo=" + codig;
            }

        }

        function pdf() {
            document.form2.action = "teso-pdfrecaudostrans.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function buscater(e) {
            if (document.form2.tercero.value != "") {
                document.form2.bt.value = '1';
                document.form2.submit();
            }
        }

        function buscaing(e) {
            if (document.form2.codingreso.value != "") {
                document.form2.bin.value = '1';
                document.form2.submit();
            }
        }

        function despliegamodal2(_valor, _num) {
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventana2').src = "";
            } else {
                switch (_num) {
                    case '1':
                        document.getElementById('ventana2').src = "cuentasbancarias-ventana02.php?tipoc=D&obj01=banco&obj02=nbanco&obj03=&obj04=cb&obj05=ter";
                        break;
                    case '2':
                        document.getElementById('ventana2').src = "teso-sinidentificar-ventana.php";
                        break;
                    case '3':
                        document.getElementById('ventana2').src = "reversar-identificar.php";
                        break;
                }
            }
        }

        function respuestamensaje() {
            location.href = "teso-editaidentificar.php?idrecaudo=" + document.form2.idcomp.value;
        }
    </script>
    <script src="css/programas.js"></script>
    <script src="css/calendario.js"></script>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css" rel="stylesheet" type="text/css" />
    <?php titlepag(); ?>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onclick="location.href='teso-identificar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Guardar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='teso-buscaidentificar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Agenda</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Duplicar pantalla</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
                </svg>
            </button>
            <button type="button" <?php if (\App\LegacyNumber::of($_POST['oculto']) == 2) { ?> onClick="pdf()" <?php } ?> class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
                <span>Exportar PDF</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                    <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
                </svg>
            </button>
        </div>
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
        </div>
    <tr>
        <td colspan="3" class="tablaprin" align="center">
            <?php
            $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
            $vigencia = $vigusu;
            $_POST['vigencia'] = $vigencia;
            //*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
            // echo $_POST[oculto];
            $_POST['tipomovimiento'] = '201';
            if ($_POST['oculto'] == '3') {
                unset($_POST['dcoding']);
                unset($_POST['dncoding']);
                unset($_POST['dvalores']);
                unset($_POST['concepto']);
                unset($_POST['totalc']);
                unset($_POST['totalcf']);
                $sqlr = "select max(id) from tesoidentificar";
                $res = mysqli_query($linkbd, $sqlr);
                $consec = 0;
                while ($r = ($res ? mysqli_fetch_row($res) : null)) {
                    $consec = $r[0];
                }
                $consec = \App\LegacyNumber::of($consec) + (1);
                $_POST['idcomp'] = $consec;
                $fec = date("d/m/Y");
                $_POST['fecha'] = $fec;
                $_POST['valor'] = 0;
                $_POST['oculto'] = '1';
                $_POST['idrecaudo'] = '';
            }
            if (!$_POST['oculto']) {
                $check1 = "checked";
                $_POST['tipomovimiento'] = '201';
                $fec = date("d/m/Y");
                $_POST['vigencia'] = $vigencia;

                $sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_CAJA'";
                $res = mysqli_query($linkbd, $sqlr);
                while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                    $_POST['cuentacaja'] = $row[0];
                }
                $sqlr = "select max(id) from tesoidentificar ";
                $res = mysqli_query($linkbd, $sqlr);
                $consec = 0;
                while ($r = ($res ? mysqli_fetch_row($res) : null)) {
                    $consec = $r[0];
                }
                $consec = \App\LegacyNumber::of($consec) + (1);
                $_POST['idcomp'] = $consec;
                $fec = date("d/m/Y");
                $_POST['fecha'] = $fec;
                $_POST['valor'] = 0;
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

            $_POST['dcoding'] = [];
            $_POST['dncoding'] = [];
            $_POST['dvalores'] = [];
            $sqlr = "select distinct *from  tesosinidentificar_det where tesosinidentificar_det.id_recaudo=$_POST[idrecaudo]";
            $res = mysqli_query($linkbd, $sqlr);
            $cont = 0;
            //echo $sqlr;
            //$_POST[idcomp]=$_GET[idrecaudo];	
            $total = 0;
            while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                $_POST['dcoding'][] = $row[2];
                $_POST['dncoding'][] = buscaingresoPorIdentificar($row[2]);
                $_POST['dvalores'][] = $row[3];
            }

            $sqlr = "select distinct *from tesosinidentificar where tesosinidentificar.id_recaudo=$_POST[idrecaudo]";
            $res = mysqli_query($linkbd, $sqlr);
            $cont = 0;
            //echo $sqlr;
            //$_POST[idcomp]=$_GET[idrecaudo];	
            $total = 0;
            while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                //$_POST[concepto]=$row[6];			
                $_POST['tercero'] = $row[7];
                $_POST['ntercero'] = buscatercero($row[7]);
                $_POST['cc'] = $row[8];
                $_POST['medioDePago'] = $row[11];
                $_POST['banco'] = $row[5];
                //echo ";}";
                $_POST['dnbanco'] = buscatercero($row[4]);
            }
            $sqlr = "select distinct *from tesosinidentificar,tesobancosctas where tesobancosctas.ncuentaban= tesosinidentificar.ncuentaban AND tesosinidentificar.id_recaudo=$_POST[idrecaudo]";

            $res = mysqli_query($linkbd, $sqlr);
            while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                $_POST['banco'] = $row[13];
                $_POST['dnbanco'] = buscatercero($row[4]);
            }
            ?>
            <div id="bgventanamodalm" class="bgventanamodalm">
                <div id="ventanamodalm" class="ventanamodalm">
                    <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
                    </IFRAME>
                </div>
            </div>
            <form name="form2" method="post" action="">
                <?php
                //***** busca tercero
                if ($_POST['bt'] == '1') {
                    $nresul = buscatercero($_POST['tercero']);
                    if ($nresul != '') {
                        $_POST['ntercero'] = $nresul;
                    } else {
                        $_POST['ntercero'] = "";
                    }
                }
                //******** busca ingreso *****
                //***** busca tercero
                if ($_POST['bin'] == '1') {
                    $nresul = buscaingresoPorIdentificar($_POST['codingreso']);
                    if ($nresul != '') {
                        $_POST['ningreso'] = $nresul;
                    } else {
                        $_POST['ningreso'] = "";
                    }
                }
                ?>
                <table class="inicio">
                    <tr>
                        <td class="titulos" style="width:100%;">.: Tipo de Movimiento
                            <input type="hidden" value="1" name="oculto" id="oculto">
                            <select name="tipomovimiento" id="tipomovimiento" onKeyUp="return tabular(event,this)" onChange="validar()" style="width:20%;" disabled>
                                <?php
                                $user = $_SESSION['cedulausu'];
                                $sql = "SELECT * from permisos_movimientos WHERE usuario='$user' AND estado='T' ";
                                $res = mysqli_query($linkbd, $sql);
                                $num = ($res ? mysqli_num_rows($res) : 0);
                                if ($num == 1) {
                                    $sqlr = "select * from tipo_movdocumentos where estado='S' and modulo=4 AND (id='2' OR id='4')";
                                    $resp = mysqli_query($linkbd, $sqlr);
                                    while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
                                        if ($_POST['tipomovimiento'] == $row[0] . $row[1]) {
                                            echo "<option value='$row[0]$row[1]' SELECTED >$row[0]$row[1]-$row[2]</option>";
                                        } else {
                                            echo "<option value='$row[0]$row[1]'>$row[0]$row[1]-$row[2]</option>";
                                        }
                                    }
                                } else {
                                    $sql = "SELECT codmov,tipomov from permisos_movimientos WHERE usuario='$user' AND estado='S' AND modulo='4' AND transaccion='TPB' ";
                                    $res = mysqli_query($linkbd, $sql);
                                    while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                                        if ($_POST['tipomovimiento'] == $row[0]) {
                                            echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
                                        } else {
                                            echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
                                        }
                                    }
                                }
                                ?>
                            </select>
                        </td>
                        <td style="width:80%;">
                        </td>
                    </tr>
                </table>
                <?php if ($_POST['tipomovimiento'] == '201') { ?>
                    <table class="inicio" align="center">
                        <tr>
                            <td class="titulos" style="width:93%;" colspan="3"> Identificar Ingresos</td>
                            <td class="cerrar" style="width:7%;"><a href="teso-principal.php">Cerrar</a></td>
                        </tr>
                        <tr>
                            <td style="width:80%;">
                                <table>
                                    <tr>
                                        <td style="width:8%;" class="saludo1">No Recaudo:</td>
                                        <td style="width:10%;">
                                            <input name="idcomp" id="idcomp" type="text" value="<?php echo $_POST['idcomp'] ?>" style="width:75%;" onKeyUp="return tabular(event,this) " readonly>
                                        </td>
                                        <td style="width:5%;" class="saludo1">Fecha:</td>
                                        <td style="width:7%;">
                                            <input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onchange="" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:80%;">
                                            <a href="#" onClick="displayCalendarFor('fc_1198971545');">
                                                <img src="imagenes/buscarep.png" align="absmiddle" border="0">
                                            </a>
                                        </td>
                                        <td style="width:3%;" class="saludo1">No Ingreso:</td>
                                        <td style="width:5%;">
                                            <input type="text" id="idrecaudo" name="idrecaudo" value="<?php echo $_POST['idrecaudo'] ?>" style="width:70%;" onKeyUp="return tabular(event,this)" onBlur="validar1()" readonly><a onClick="despliegamodal2('visible','2');" style="cursor:pointer;" title="Listado Ordenes Pago"><img src="imagenes/find02.png" style="width:20px;" /></a>
                                        </td>
                                        <td style="width:8%;" class="saludo1">Centro Costo:</td>
                                        <td style="width:10%;">
                                            <select name="cc" style="width:100%;" onKeyUp="return tabular(event,this)">
                                                <?php
                                                $sqlr = "select *from centrocosto where estado='S'";
                                                $res = mysqli_query($linkbd, $sqlr);
                                                while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                                                    echo "<option value=$row[0] ";
                                                    $i = $row[0];
                                                    if ($i == $_POST['cc']) {
                                                        echo "SELECTED";
                                                    }
                                                    echo ">" . $row[0] . " - " . $row[1] . "</option>";
                                                }
                                                ?>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width:6%;" class="saludo1">Concepto:</td>
                                        <td colspan="7">
                                            <input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width:10%;" class="saludo1">Recaudado:</td>
                                        <td colspan="3">
                                            <select id="banco" name="banco" style="width:100%;" onChange="validar()" onKeyUp="return tabular(event,this)" disabled>
                                                <option value="">Seleccione....</option>
                                                <?php

                                                $sqlr = "select tesobancosctas.estado, tesobancosctas.cuenta, tesobancosctas.ncuentaban, tesobancosctas.tipo, terceros.razonsocial, tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' order by tesobancosctas.cuenta";
                                                $res = mysqli_query($linkbd, $sqlr);
                                                while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                                                    echo "<option value=$row[1] ";
                                                    $i = $row[1];
                                                    $ncb = buscacuenta($row[1]);
                                                    if ($i == $_POST['banco']) {
                                                        echo "SELECTED";
                                                        $_POST['nbanco'] = $row[4];
                                                        $_POST['ter'] = $row[5];
                                                        $_POST['cb'] = $row[2];
                                                    }
                                                    echo ">" . $row[1] . "-" . substr($ncb, 0, 70) . " - Cuenta " . $row[3] . "</option>";
                                                }
                                                ?>
                                            </select>
                                            <input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>">
                                            <input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
                                        </td>
                                        <td colspan="4">
                                            <input type="text" id="nbanco" name="nbanco" style="width:100%;" value="<?php echo $_POST['nbanco'] ?>" readonly>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width:5%;" class="saludo1">NIT: </td>
                                        <td style="width:10%;">
                                            <input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" readonly>
                                        </td>
                                        <td colspan="5">
                                            <input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" onKeyUp="return tabular(event,this) " readonly>
                                            <input type="hidden" value="0" name="bt">
                                            <input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>">
                                            <input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
                                        </td>
                                        <td style="width:5%;">
                                            <input type="hidden" id="vigencia" name="vigencia" style="width:100%;" onKeyPress="javas cript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus(); document.getElementById('tipocta').select();" readonly>
                                        </td>
                                    </tr>
                                    <tr>
                                    </tr>
                                </table>
                            </td>
                            <td colspan="3" style="width:20%; background:url(imagenes/siglasideal.png); background-repeat:no-repeat; background-position:center; background-size: 70% 100%;"></td>
                        </tr>
                    </table>
                    <?php
                    //***** busca tercero
                    if ($_POST['bt'] == '1') {
                        $nresul = buscatercero($_POST['tercero']);
                        if ($nresul != '') {
                            $_POST['ntercero'] = $nresul;
                    ?>
                            <script>
                                document.getElementById('codingreso').focus();
                                document.getElementById('codingreso').select();
                            </script>
                        <?php
                        } else {
                            $_POST['ntercero'] = "";
                        ?>
                            <script>
                                alert("Tercero Incorrecto o no Existe")
                                document.form2.tercero.focus();
                            </script>
                        <?php
                        }
                    }
                    //*** ingreso
                    if ($_POST['bin'] == '1') {
                        $nresul = buscaingresoPorIdentificar($_POST['codingreso']);
                        if ($nresul != '') {
                            $_POST['ningreso'] = $nresul;
                        ?>
                            <script>
                                document.getElementById('valor').focus();
                                document.getElementById('valor').select();
                            </script>
                        <?php
                        } else {
                            $_POST['codingreso'] = "";
                        ?>
                            <script>
                                alert("Codigo Ingresos Incorrecto");
                                document.form2.codingreso.focus();
                            </script>
                    <?php
                        }
                    }
                } else {
                    $sqlr = "select distinct *from tesosinidentificar,tesobancosctas where tesobancosctas.ncuentaban= tesosinidentificar.ncuentaban AND tesosinidentificar.id_recaudo=$_POST[idIngreso]";

                    $res = mysqli_query($linkbd, $sqlr);
                    while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                        $_POST['banco'] = $row[12];
                        $_POST['dnbanco'] = buscatercero($row[4]);
                    }
                    ?>
                    <table class="inicio" aling="center">
                        <tr>
                            <td style="width:95%" class="titulos">Reversion de ingresos por identificar</td>
                            <td style="width:5%" class="cerrar">
                                <a href="teso-principal.php">Cerrar</a>
                            </td>
                        </tr>
                    </table>
                    <table class="inicio" aling="center">
                        <tr>
                            <td class="saludo1" style="width:10%">N&uacute;mero Ingreso:
                            <td>
                            <td style="width:12%">
                                <input type="text" name="numIngreso" id="numIngreso" value="<?php echo $_POST['numIngreso'] ?>" style="width:80%" readonly>
                                <a href="#" onClick="despliegamodal2('visible','3');" title="Buscar Ingreso"><img src="imagenes/find02.png" style="width:20px;"></a>
                            </td>
                            <td class="saludo1" style="width:10%;">Fecha:</td>
                            <td style="width:10%;">
                                <input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" style="width:80%;" title="DD/MM/YYYY" />&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;" /></a>
                            </td>
                            <td class="saludo1" style="width:10%;">Descripcion: </td>
                            <td style="width:60%;" colspan="3">
                                <input type="text" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion'] ?>" style="width:80%;">
                                <input type="hidden" id="idrecaudo" name="idrecaudo" value="<?php echo $_POST['idrecaudo'] ?>">
                            </td>
                        </tr>
                        <tr>
                            <td style="width:10%;" class="saludo1">Recaudado:</td>
                            <td colspan="3">
                                <select id="banco" name="banco" style="width:100%;" onChange="validar()" onKeyUp="return tabular(event,this)" disabled>
                                    <option value="">Seleccione....</option>
                                    <?php

                                    $sqlr = "select tesobancosctas.estado, tesobancosctas.cuenta, tesobancosctas.ncuentaban, tesobancosctas.tipo, terceros.razonsocial, tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' order by tesobancosctas.cuenta";
                                    $res = mysqli_query($linkbd, $sqlr);
                                    while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                                        echo "<option value=$row[1] ";
                                        $i = $row[1];
                                        $ncb = buscacuenta($row[1]);
                                        if ($i == $_POST['banco']) {
                                            echo "SELECTED";
                                            $_POST['nbanco'] = $row[4];
                                            $_POST['ter'] = $row[5];
                                            $_POST['cb'] = $row[2];
                                        }
                                        echo ">" . $row[1] . "-" . substr($ncb, 0, 70) . " - Cuenta " . $row[3] . "</option>";
                                    }
                                    ?>
                                </select>
                                <input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>">
                                <input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
                            </td>
                            <td colspan="4">
                                <input type="text" id="nbanco" name="nbanco" style="width:100%;" value="<?php echo $_POST['nbanco'] ?>" readonly>
                            </td>
                        </tr>
                        <tr>
                            <td class="saludo1">Concepto:
                            <td>
                            <td colspan="3">
                                <input type="text" name="concepto" id="concepto" value="<?php echo $_POST['concepto'] ?>" style="width:100%;" readonly>
                            </td>
                            <td class="saludo1">Valor: </td>
                            <td style="width:10%;">
                                <input type="text" name="valorIngreso" id="valorIngreso" value="<?php echo $_POST['valorIngreso'] ?>" style="width:100%;" readonly>
                            </td>
                            <td class="saludo1" style="width:12%;">Ingreso por identificar: </td>
                            <td>
                                <input type="text" name="idIngreso" id="idIngreso" value="<?php echo $_POST['idIngreso'] ?>" readonly>
                            </td>
                        </tr>
                    </table>
                <?php

                    $sqlr = "SELECT ingreso, valor FROM tesosinidentificar_det WHERE id_recaudo='$_POST[idIngreso]'";
                    $res = mysqli_query($linkbd, $sqlr);
                    while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                        $_POST['dcoding'][] = $row[0];
                        $_POST['dncoding'][] = buscaingresoPorIdentificar($row[0]);
                        $_POST['dvalores'][] = $row[1];
                    }
                }
                ?>
                <div class="subpantalla" style="height:42%">
                    <table class="inicio">
                        <tr>
                            <td colspan="4" class="titulos">Detalle Ingresos por Identificar</td>
                        </tr>
                        <tr>
                            <td class="titulos2">Codigo</td>
                            <td class="titulos2">Ingreso</td>
                            <td class="titulos2">Valor</td>
                            <td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='elimina' id='elimina'></td>
                        </tr>
                        <?php
                        if ($_POST['elimina'] != '') {
                            //echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
                            $posi = $_POST['elimina'];
                            unset($_POST['dcoding'][$posi]);
                            unset($_POST['dncoding'][$posi]);
                            unset($_POST['dvalores'][$posi]);
                            $_POST['dcoding'] = is_array($_POST['dcoding']) ? array_values($_POST['dcoding']) : null;
                            $_POST['dncoding'] = is_array($_POST['dncoding']) ? array_values($_POST['dncoding']) : null;
                            $_POST['dvalores'] = is_array($_POST['dvalores']) ? array_values($_POST['dvalores']) : null;
                        }
                        if ($_POST['agregadet'] == '1') {
                            $_POST['dcoding'][] = $_POST['codingreso'];
                            $_POST['dncoding'][] = $_POST['ningreso'];
                            $_POST['dvalores'][] = $_POST['valor'];
                            $_POST['agregadet'] = 0;
                        ?>
                            <script>
                                //document.form2.cuenta.focus();	
                                document.form2.codingreso.value = "";
                                document.form2.valor.value = "";
                                document.form2.ningreso.value = "";
                                document.form2.codingreso.select();
                                document.form2.codingreso.focus();
                            </script>
                        <?php
                        }
                        $_POST['totalc'] = 0;
                        for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
                            echo "<tr class='saludo1'>
                                        <td style='width:5%;'>
                                            <input name='dcoding[]' value='" . $_POST['dcoding'][$x] . "' type='text' style='width:100%;' readonly>
                                        </td>
                                        <td style='width:80%;'>
                                            <input name='dncoding[]' value='" . $_POST['dncoding'][$x] . "' type='text' style='width:100%;' readonly>
                                        </td>
                                        <td style='width:15%;'>
                                            <input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='text' style='width:100%;' readonly>
                                        </td>
                                        <td >
                                            <a href='#' onclick='eliminar($x)'>
                                                <img src='imagenes/del.png'>
                                            </a>
                                        </td>
                                        </tr>";
                            $_POST['totalc'] = \App\LegacyNumber::of($_POST['totalc']) + \App\LegacyNumber::of($_POST['dvalores'][$x]);
                            $_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2);
                        }
                        $resultado = convertir($_POST['totalc']);
                        $_POST['letras'] = $resultado . " Pesos";
                        echo "<tr class='saludo1'>
                                        <td style='width:5%;'>
                                        </td>
                                        <td style='width:80%;'>Total</td>
                                        <td style='width:15%;'>
                                            <input name='totalcf' type='text' value='$_POST[totalcf]' style='width:100%;' readonly>
                                            <input name='totalc' type='hidden' value='$_POST[totalc]'>
                                        </td>
                                        </tr>
                                        <tr>
                                            <td style='width:5%;' class='saludo1'>Son:</td>
                                            <td style='width:80%;'>
                                                <input name='letras' type='text' value='$_POST[letras]' style='width:100%;'>
                                            </td>
                                        </tr>";
                        ?>
                    </table>
                </div>
                <?php

                if ($_POST['oculto'] == '2') {
                    if ($_POST['tipomovimiento'] == '201') {
                        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
                        $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                        //*********************CREACION DEL COMPROBANTE CONTABLE ***************************
                        //***busca el consecutivo del comprobante contable
                        $consec = 0;
                        $consec = $_POST['idcomp'];
                        /* The voucher (type 35) is written through VoucherStore, in one transaction with the identification: closed period, balance, unique number. */
                        $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(35, (int) $consec);
                        \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, strtoupper((string) $_POST['concepto']));
                        $draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($voucherKey);
                        //$idcomp=$_POST[idcomp];
                        $idcomp = $consec;
                        //***ppto		
                        echo "<input type='hidden' name='ncomp' value='$idcomp'>";
                        //******************* DETALLE DEL COMPROBANTE CONTABLE *********************
                        for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
                            //***** BUSQUEDA INGRESO ********
                            $sqlri = "Select * from tesoingresos_det where codigo='" . $_POST['dcoding'][$x] . "'  and vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '" . $_POST['dcoding'][$x] . "')";
                            $resi = mysqli_query($linkbd, $sqlri);
                            //	echo "$sqlri <br>";	    
                            while ($rowi = ($resi ? mysqli_fetch_row($resi) : null)) {
                                //**** busqueda concepto contable*****
                                $sq = "select fechainicial from conceptoscontables_det where codigo=" . $rowi[2] . " and modulo='4' and tipo='C' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
                                $re = mysqli_query($linkbd, $sq);
                                while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
                                    $_POST['fechacausa'] = $ro["fechainicial"];
                                }
                                $sqlrc = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo=" . $rowi[2] . " and tipo='C' and fechainicial='" . $_POST['fechacausa'] . "'";
                                $resc = mysqli_query($linkbd, $sqlrc);
                                //		echo "con: $sqlrc <br>";	      
                                while ($rowc = ($resc ? mysqli_fetch_row($resc) : null)) {
                                    $porce = $rowi[5];
                                    if ($_POST['cc'] == $rowc[5]) {
                                        if ($rowc[6] == 'N') {
                                            $valorcred = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
                                            $valordeb = 0;
                                            $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $rowc[4], (string) $_POST['tercero'], (string) $_POST['cc'], "Ingreso por Identificar " . strtoupper($_POST['dncoding'][$x]), (float) $valorcred, (float) $valordeb));

                                            $valordeb = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
                                            $valorcred = 0;
                                            $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['banco'], (string) $_POST['tercero'], (string) $_POST['cc'], "Ingreso por Identificar " . strtoupper($_POST['dncoding'][$x]), (float) $valorcred, (float) $valordeb));

                                            $vi = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
                                        }
                                    }
                                }
                            }
                        }
                        $linkbd->begin_transaction();
                        $resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::saveForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu']);
                        if (!$resultado['status']) {
                            $linkbd->rollback();
                            echo "<script>despliegamodalm('visible','2'," . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
                        } else {
                        //************ insercion de cabecera recaudos ************
                        $sqlrIdentificar = "UPDATE tesosinidentificar SET estado='I' WHERE id_recaudo='$_POST[idrecaudo]'";
                        mysqli_query($linkbd, $sqlrIdentificar);
                        $sqlr = "insert into tesoidentificar (idcomp,fecha,vigencia,banco,ncuentaban,concepto,tercero,cc,valortotal,estado,tipo_mov) values('$_POST[idrecaudo]','$fechaf','" . $_POST["vigencia"] . "','$_POST[ter]','$_POST[cb]','" . strtoupper($_POST['concepto']) . "','$_POST[tercero]','$_POST[cc]','$_POST[totalc]','S','$_POST[tipomovimiento]')";
                        mysqli_query($linkbd, $sqlr);
                        $idrec = mysqli_insert_id($linkbd);
                        //$idrec=$_POST[idcomp];
                        //************** insercion de consignaciones **************
                        for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
                            $sqlr = "insert into tesoidentificar_det (id_identificar,ingreso,valor,estado,tipo_mov) values($idrec,'" . $_POST['dcoding'][$x] . "'," . $_POST['dvalores'][$x] . ",'S','$_POST[tipomovimiento]')";
                            //echo $sqlr;
                            if (!mysqli_query($linkbd, $sqlr)) {
                                echo "<table >
                                                    <tr>
                                                        <td class='saludo1'><center><font color=blue><img src='imagenes/alert.png'> Manejador de Errores de la Clase BD<br><	font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
                                //$e =mysql_error($respquery);
                                echo "Ocurrió el siguiente problema:<br>";
                                //echo htmlentities($e['message']);
                                echo "<pre>";
                                ///echo htmlentities($e['sqltext']);
                                // printf("\n%".($e['offset']+1)."s", "^");
                                echo "</pre></center></td></tr></table>";
                            } else {
                                $sqlri = "Select * from tesoingresos_det where codigo='" . $_POST['dcoding'][$x] . "' and vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '" . $_POST['dcoding'][$x] . "')";
                                $resi = mysqli_query($linkbd, $sqlri);
                                //	echo "$sqlri <br>";	    
                                while ($rowi = ($resi ? mysqli_fetch_row($resi) : null)) {
                                    $porce = $rowi[5];
                                    $vi = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
                                }

                                echo "<table  class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Ingreso por Identificar con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
                ?>
                                <script>
                                    document.form2.numero.value = "";
                                    document.form2.valor.value = 0;
                                </script>
                            <?php
                            }
                        }

                        $linkbd->commit();
                        echo "<script>despliegamodalm('visible','1','Se ha almacenado el Ingreso por identificar con Exito');</script>";
                        }
                    } else {
                        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
                        $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                        $vigenciaReversion = $fecha[3];
                        $consec = $_POST['numIngreso'];
                        /* The reversal is written through VoucherStore as its own voucher, type 35 + 2000 with the identification's number (it was a type 35 header with estado '2'). */
                        $voucherKey = (new \Modules\Contabilidad\Comprobante\ComprobanteKey(35, (int) $consec))->reversal();
                        \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, strtoupper((string) $_POST['descripcion']));
                        $draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($voucherKey);

                        for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
                            //***** BUSQUEDA INGRESO ********
                            $sqlri = "Select * from tesoingresos_det where codigo='" . $_POST['dcoding'][$x] . "'  and vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '" . $_POST['dcoding'][$x] . "')";
                            $resi = mysqli_query($linkbd, $sqlri);
                            //	echo "$sqlri <br>";	    
                            while ($rowi = ($resi ? mysqli_fetch_row($resi) : null)) {
                                //**** busqueda concepto contable*****
                                $sq = "select fechainicial from conceptoscontables_det where codigo=" . $rowi[2] . " and modulo='4' and tipo='C' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
                                $re = mysqli_query($linkbd, $sq);
                                while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
                                    $_POST['fechacausa'] = $ro["fechainicial"];
                                }
                                $sqlrc = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo=" . $rowi[2] . " and tipo='C' and fechainicial='" . $_POST['fechacausa'] . "'";
                                $resc = mysqli_query($linkbd, $sqlrc);
                                //		echo "con: $sqlrc <br>";	      
                                while ($rowc = ($resc ? mysqli_fetch_row($resc) : null)) {
                                    $porce = $rowi[5];
                                    if ($rowc[6] == 'N') {
                                        $valorcred = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
                                        $valordeb = 0;
                                        $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $rowc[4], (string) $_POST['tercero'], (string) $_POST['cc'], "Reversion de Ingreso por Identificar " . strtoupper($_POST['dncoding'][$x]), (float) $valordeb, (float) $valorcred));
                                        //echo "<br>".$sqlr;
                                        $valordeb = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
                                        $valorcred = 0;
                                        $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['banco'], (string) $_POST['tercero'], (string) $_POST['cc'], "Reversion de Ingreso por Identificar " . strtoupper($_POST['dncoding'][$x]), (float) $valordeb, (float) $valorcred));
                                        $vi = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
                                    }
                                    //echo "Conc: $sqlr <br>";
                                }
                            }
                        }
                        $linkbd->begin_transaction();
                        $resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::saveForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu']);
                        if (!$resultado['status']) {
                            $linkbd->rollback();
                            echo "<script>despliegamodalm('visible','2'," . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
                        } else {
                        $sqlr = "UPDATE tesoidentificar SET estado='R' WHERE id='$consec'";
                        mysqli_query($linkbd, $sqlr);
                        $sqlrIdentificar = "UPDATE tesosinidentificar SET estado='S' WHERE id_recaudo='$_POST[idIngreso]'";
                        mysqli_query($linkbd, $sqlrIdentificar);
                        $sqlr = "insert into tesoidentificar (id,idcomp,fecha,vigencia,banco,ncuentaban,concepto,tercero,cc,valortotal,estado,tipo_mov) values($consec,$_POST[idIngreso],'$fechaf','" . $_POST["vigencia"] . "','$_POST[ter]','$_POST[cb]','" . strtoupper($_POST['descripcion']) . "','$_POST[tercero]','$_POST[cc]','$_POST[totalc]','R','$_POST[tipomovimiento]')";
                        mysqli_query($linkbd, $sqlr);
                        $idrec = mysqli_insert_id($linkbd);

                        //************** insercion de consignaciones **************
                        for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
                            $sqlr = "UPDATE tesoidentificar_det SET estado='R' WHERE id_identificar='$consec'";
                            mysqli_query($linkbd, $sqlr);
                            $sqlr = "insert into tesoidentificar_det (id_identificar,ingreso,valor,estado,tipo_mov) values($idrec,'" . $_POST['dcoding'][$x] . "'," . $_POST['dvalores'][$x] . ",'R','$_POST[tipomovimiento]')";
                            if (!mysqli_query($linkbd, $sqlr)) {
                                echo "<table >
                                                    <tr>
                                                        <td class='saludo1'><center><font color=blue><img src='imagenes/alert.png'> Manejador de Errores de la Clase BD<br><	font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
                                echo "Ocurrió el siguiente problema:<br>";
                                echo "<pre>";
                                echo "</pre></center></td></tr></table>";
                            } else {
                                $sqlri = "Select * from tesoingresos_det where codigo='" . $_POST['dcoding'][$x] . "' and vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '" . $_POST['dcoding'][$x] . "')";
                                $resi = mysqli_query($linkbd, $sqlri);
                                while ($rowi = ($resi ? mysqli_fetch_row($resi) : null)) {
                                    $porce = $rowi[5];
                                    $vi = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
                                }

                                echo "<table  class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Ingreso por Identificar con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
                            ?>
                                <script>
                                    document.form2.numero.value = "";
                                    document.form2.valor.value = 0;
                                </script>
                <?php
                            }
                        }
                        $linkbd->commit();
                        echo "<script>despliegamodalm('visible','1','Se ha reversado el Ingreso por identificar con Exito');</script>";
                        }
                    }
                }
                ?>
                <div id="bgventanamodal2">
                    <div id="ventanamodal2">
                        <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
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