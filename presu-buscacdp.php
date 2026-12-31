<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
//V 1001 20/12/16 Modificado implementacion de Reversion, e ingresar al ver con doble clic
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>IDEAL 10 - Presupuesto</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
    <script>
        function validar(formulario) {
            document.form2.action = "presu-buscacdp.php";
            document.form2.submit();
        }

        function verUltimaPos(is, filas, filtro) {

            var scrtop = $('#divdet').scrollTop();
            var altura = $('#divdet').height();
            var numpag = $('#nummul').val();
            var limreg = $('#numres').val();
            if ((numpag <= 0) || (numpag == ""))
                numpag = 0;
            if ((limreg == 0) || (limreg == ""))
                limreg = 10;
            numpag++;
            location.href = "presu-cdpver.php?is=" + is + "&vig=" + vigusu;
        }

        function fundeshacer(iddesha) {
            if (confirm("Esta Seguro de Deshacer el CDP No " + iddesha)) {
                document.getElementById('oculto').value = '4';
                document.getElementById('iddesh').value = iddesha;
                document.form2.submit();
            }
        }
        var ctrlPressed = false;
        var tecla01 = 16,
            tecla02 = 80,
            tecla03 = 81;
        $(document).keydown(
            function(e) {

                if (e.keyCode == tecla01) {
                    ctrlPressed = true;
                }
                if (e.keyCode == tecla03) {
                    tecla3Pressed = true;
                }
                if (ctrlPressed && (e.keyCode == tecla02) && tecla3Pressed) {

                    if (document.form2.iddeshff.value == "0") {
                        document.form2.iddeshff.value = "1";
                    } else {
                        document.form2.iddeshff.value = "0";
                    }
                    document.form2.submit();
                }
            })
        $(document).keyup(function(e) {
            if (e.keyCode == tecla01) {
                ctrlPressed = false;
            }
        })
        $(document).keyup(function(e) {
            if (e.keyCode == tecla03) {
                tecla3Pressed = false;
            }
        })

        function selexcel() {
            tipocdp = document.form2.tabgroup1.value;
            switch (tipocdp) {
                case "1":
                    document.form2.action = "presu-buscacdpexcel.php";
                    break;
                case "2":
                    document.form2.action = "presu-buscacdpexcelr.php";
                    break;
                case "3":
                    document.form2.action = "presu-buscacdpexcelpr.php";
                    break;
            }
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function selpdf() {
            tipocdp = document.form2.tabgroup1.value;
            switch (tipocdp) {
                case "1":
                    document.form2.action = "presu-buscacdppdf.php";
                    break;
                case "2":
                    document.form2.action = "presu-buscacdppdfr.php";
                    break;
                case "3":
                    document.form2.action = "presu-buscacdppdfpr.php";
                    break;
            }
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }
    </script>
    <?php titlepag(); ?>
    <?php
    $scrtop = $_GET['scrtop'];
    if ($scrtop == "") $scrtop = 0;
    echo "<script>
				window.onload=function(){
					$('#divdet').scrollTop(" . $scrtop . ")
				}
			</script>";
    $gidcta = $_GET['idcta'];
    if (isset($_GET['filtro']))
        $_POST['nombre'] = $_GET['filtro'];
    ?>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onClick="location.href='presu-cdp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="<?php echo paginasnuevas("presu"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="selpdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
                <span>Exportar PDF</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                    <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
                </svg>
            </button>
            <button type="button" onclick="selexcel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar Excel</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                    <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
                </svg>
            </button>
            <button type="button" onClick="location.href='presu-gestioncdp.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atrás</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
        </div>
    <form name="form2" method="post" action="presu-buscacdp.php">
        <?php
        if ($_POST['oculto'] == "") {
            $_POST['iddeshff'] = 0;
            $_POST['tabgroup1'] = 1;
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
        <table width="100%" align="center" class="inicio">
            <tr>
                <td class="titulos" colspan="9">:: Buscar .: Certificado Disponibilidad Presupuestal</td>
                <td class="cerrar" style='width:7%' onClick="location.href='presu-principal.php'">Cerrar</td>
                <input type="hidden" name="oculto" id="oculto" value="1">
                <input type="hidden" name="iddeshff" id="iddeshff" value="<?php echo $_POST['iddeshff']; ?>">
            </tr>
            <tr>
                <td class="saludo1">Vigencia:</td>
                <td><input type="search" name="vigencia" value="<?php echo $_POST['vigencia'] ?>" onKeyUp="return tabular(event,this)" /></td>
                <td class="saludo1">Numero:</td>
                <td><input type="search" name="numero" id="numero" value="<?php echo $_POST['numero'] ?>" onKeyUp="return tabular(event,this)" /></td>
                <td class="saludo1">Fecha Inicial: </td>
                <td><input type="search" name="fechaini" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10">&nbsp;<img src="imagenes/calendario04.png" style="width:20px" onClick="displayCalendarFor('fc_1198971545');" class="icobut" title="Calendario"></td>
                <td class="saludo1">Fecha Final: </td>
                <td><input type="search" name="fechafin" id="fc_1198971546" title="DD/MM/YYYY" value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10">&nbsp;<img src="imagenes/calendario04.png" style="width:20px" onClick="displayCalendarFor('fc_1198971546');" class="icobut" title="Calendario"></td>
                <td><input type="button" name="bboton" onClick="document.form2.submit();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" /></td>
            </tr>
        </table>
        <input type="hidden" name="iddesh" id="iddesh" value="<?php echo $_POST['iddesh']; ?>" />
        <?php
        $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
        if ($_POST['oculto'] == '4') {
            $sqlr = "SELECT * FROM pptorp WHERE idcdp='$_POST[iddesh]' AND vigencia='$vigusu'";
            $resp = mysqli_query($linkbd, $sqlr);
            $row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null; {
                $idrp = $row[1];
                $sqlr = "SELECT * FROM pptocdp_detalle WHERE consvigencia='$_POST[iddesh]' AND vigencia='$vigusu'";
                $resp2 = mysqli_query($linkbd, $sqlr);
                while ($row2 = $resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null) {
                    $sqlr = "UPDATE pptocuentaspptoinicial SET saldos= saldos + $row2[5] WHERE cuenta='$row2[3]' AND vigencia='$vigusu'";
                    mysqli_query($linkbd, $sqlr);
                    $sqlr = "UPDATE pptocuentaspptoinicial SET saldoscdprp= saldoscdprp + $row2[5] WHERE cuenta='$row2[3]' AND vigencia='$vigusu'";
                    mysqli_query($linkbd, $sqlr);
                }
                $sqlr = "DELETE FROM pptocdp WHERE consvigencia='$_POST[iddesh]' AND vigencia='$vigusu'";
                mysqli_query($linkbd, $sqlr);
                $sqlr = "DELETE FROM pptorp WHERE idcdp='$_POST[iddesh]' AND vigencia='$vigusu'";
                mysqli_query($linkbd, $sqlr);
                $sqlr = "DELETE FROM pptocomprobante_cab WHERE numerotipo='$idrp' AND tipo_comp='7' AND vigencia='$vigusu'";
                mysqli_query($linkbd, $sqlr);
                $sqlr = "DELETE FROM pptocomprobante_det WHERE numerotipo='$idrp' AND tipo_comp='7' AND vigencia='$vigusu'";
                mysqli_query($linkbd, $sqlr);
                $sqlr = "DELETE FROM pptocomprobante_cab WHERE numerotipo='$_POST[iddesh]' AND tipo_comp='6' AND vigencia='$vigusu'";
                mysqli_query($linkbd, $sqlr);
                $sqlr = "DELETE FROM pptocomprobante_det WHERE numerotipo='$_POST[iddesh]' AND tipo_comp='6' AND vigencia='$vigusu'";
                mysqli_query($linkbd, $sqlr);
            }
            $sqlr = "DELETE FROM pptocdp_detalle WHERE consvigencia='$_POST[iddesh]' AND vigencia='$vigusu'";
            mysqli_query($linkbd, $sqlr);
            $sqlr = "DELETE FROM pptorp_detalle WHERE consvigencia='$idrp' AND vigencia='$vigusu'";
            mysqli_query($linkbd, $sqlr);
            $sqlr = "DELETE FROM humnom_rp WHERE consvigencia='$idrp' AND vigencia='$vigusu'";
            mysqli_query($linkbd, $sqlr);
            $sqlr = "UPDATE hum_nom_cdp_rp SET rp='0', cdp='0' WHERE rp='$idrp' AND cdp='$_POST[iddesh]' AND vigencia='$vigusu'";
            mysqli_query($linkbd, $sqlr);
        }
        $linkbd = conectar_v7();
        $crit1 = " ";
        $crit2 = " ";
        $crit3 = " ";
        $crit4 = " ";
        $crit5 = " ";
        if ($_POST['vigencia'] != "") {
            $crit1 = " AND TB1.vigencia ='$_POST[vigencia]' ";
        } else {
            $crit1 = " AND TB1.vigencia ='$vigusu' ";
        }
        if ($_POST['numero'] != "") {
            $crit2 = " AND TB1.consvigencia like '%$_POST[numero]%' ";
        }
        if ($_POST['fechaini'] != "" and $_POST['fechafin'] != "") {
            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'], $fecha);
            $fechai = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'], $fecha);;
            $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
            $crit3 = " AND TB1.fecha between '$fechai' and '$fechaf'  ";
        }
        ?>
        <div class="tabsmeci" style="height:64.5%; width:99.6%;">
            <div class="tab">
                <input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
                <label for="tab-1">CDP General</label>
                <div class="content" style="overflow-x:hidden;">
                    <?php
                    $sqlr = "SELECT TB1.* FROM pptocdp TB1 WHERE TB1.estado<>'R' AND TB1.tipo_mov='201' $crit1 $crit2 $crit3  ORDER BY TB1.consvigencia DESC";
                    $resp = mysqli_query($linkbd, $sqlr);
                    $ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;

                    $con = 1;
                    if (\App\LegacyNumber::of($_POST['iddeshff']) == 1) {
                        $tff01 = 9;
                        $tff02 = 10;
                    } else {
                        $tff01 = 8;
                        $tff02 = 9;
                    }
                    echo "
                            <table class='inicio' align='center'>
                                <tr><td colspan='$tff01' class='titulos'>.: Resultados Busqueda:</td></tr>
                                <tr><td colspan='$tff02'>Certificado Disponibilidad Presupuestal Encontrados: $ntr</td></tr>
                                <tr>
                                    <td class='titulos2' style='width:5%'>Vigencia</td>
                                    <td class='titulos2' style='width:4%'>Numero</td>
                                    <td class='titulos2' >Valor</td>
                                    <td class='titulos2' style='width:10%'>Solicita</td>
                                    <td class='titulos2'>Objeto</td>
                                    <td class='titulos2' style='width:7%'>Fecha</td>
                                    <td class='titulos2' style='width:4%'>Estado</td>";
                    if (strtoupper($_SESSION["perfil"]) == "SUPERMAN" && \App\LegacyNumber::of($_POST['iddeshff']) == 1) {
                        echo "<td class='titulos2' style='width:4%'>Deshacer</td>";
                    }
                    echo "<td class='titulos2' style='width:4%'>Ver</td></tr>";
                    $iter = 'zebra1';
                    $iter2 = 'zebra2';
                    $filas = 1;
                    while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
                        switch ($row[5]) {
                            case "S":
                                $imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
                                break;
                            case "N":
                                $imgsem = "src='imagenes/sema_verdeR.jpg' title='Anulado'";
                                break;
                            case "C":
                                $imgsem = "src='imagenes/sema_amarilloON.jpg' title='Completo'";
                                break;
                            case "R":
                                $imgsem = "src='imagenes/sema_rojoON.jpg' title='Reversado'";
                                break;
                        }
                        if ($gidcta != "") {
                            if ($gidcta == $row[0]) {
                                $estilo = 'background-color:#FF9';
                            } else {
                                $estilo = "";
                            }
                        } else {
                            $estilo = "";
                        }
                        $idcta = "'$row[0]'";
                        $is = "'$row[2]'";
                        $numfil = "'$filas'";
                        echo "
                                <tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
			onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"location.href='presu-cdpver.php?is=$row[2]&vig=$row[1]'\" style='text-transform:uppercase; $estilo' >
                                    <td>$row[1]</td>
                                    <td>$row[2]</td>
                                    <td style='text-align:right;'>$" . number_format((float) ($row[4] ?? 0), 2) . "</td>
                                    <td>$row[6]</td>

                                    <td>$row[7]</td>
                                    
                                    <td style='text-align:center;'>" . date('d-m-Y', strtotime($row[3])) . "</td>
                                    <td style='text-align:center;'><img $imgsem style='width:18px'/></td>";
                        if (strtoupper($_SESSION["perfil"]) == "SUPERMAN" && \App\LegacyNumber::of($_POST['iddeshff']) == 1) {
                            echo "<td style='text-align:center;'><img src='imagenes/flechades.png' title='Deshacer No: $row[2]' style='width:18px;cursor:pointer;' onClick=\"fundeshacer('$row[2]')\" /></td>";
                        }
                        echo "
                                    <td style='text-align:center;'><img src='imagenes/lupa02.png' style='width:20px' class='icoop' title='Ver' onClick=\"location.href='presu-cdpver.php?is=$row[2]&vig=$row[1]'\"/></td>
                                </tr>";
                        $con += 1;
                        $aux = $iter;
                        $iter = $iter2;
                        $iter2 = $aux;
                    }
                    echo "</table>";
                    ?>
                </div>
            </div>
            <div class="tab">
                <input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
                <label for="tab-2">CDP Reversados</label>
                <div class="content" style="overflow-x:hidden;">
                    <?php
                    $sqlr = "SELECT TB1.*,(SELECT TB2.valor FROM pptocdp TB2 WHERE TB2.consvigencia=TB1.consvigencia AND TB2.estado<>'R' AND TB2.tipo_mov='201' AND TB2.vigencia=TB1.vigencia) FROM pptocdp TB1 WHERE TB1.estado='R' AND TB1.tipo_mov='401' $crit1 $crit2 $crit3 ORDER BY TB1.consvigencia DESC";

                    $resp = mysqli_query($linkbd, $sqlr);
                    $ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
                    $con = 1;
                    if (\App\LegacyNumber::of($_POST['iddeshff']) == 1) {
                        $tff01 = 10;
                        $tff02 = 11;
                    } else {
                        $tff01 = 9;
                        $tff02 = 10;
                    }
                    echo "
                            <table class='inicio' align='center'>
                                <tr><td colspan='$tff01' class='titulos'>.: Resultados Busqueda:</td></tr>
                                <tr><td colspan='$tff02'>Certificado Disponibilidad Presupuestal Encontrados: $ntr</td></tr>
                                <tr>
                                    <td class='titulos2' style='width:5%'>Vigencia</td>
                                    <td class='titulos2' style='width:4%'>Numero</td>
                                    <td class='titulos2' style='width:10%'>Valor CDP</td>
									<td class='titulos2' style='width:10%'>Valor Reintegrado</td>
                                    <td class='titulos2'>Reintegrado Por:</td>
                                    <td class='titulos2'>Detalle</td>
                                    <td class='titulos2' style='width:14%'>Fecha Reintegro</td>
                                    <td class='titulos2' style='width:4%'>Estado</td>";
                    if (strtoupper($_SESSION["perfil"]) == "SUPERMAN" && \App\LegacyNumber::of($_POST['iddeshff']) == 1) {
                        echo "<td class='titulos2' style='width:4%'>Deshacer</td>";
                    }
                    echo "<td class='titulos2' style='width:4%'>Ver</td></tr>";
                    $iter = 'zebra1';
                    $iter2 = 'zebra2';
                    while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
                        $sqlr1 = "SELECT sum(saldo) from pptocdp_detalle where consvigencia=$row[2] and vigencia=$row[1] AND (tipo_mov='401' OR tipo_mov='402')";

                        $resp1 = mysqli_query($linkbd, $sqlr1);
                        $row1 = $resp1 instanceof \mysqli_result ? mysqli_fetch_row($resp1) : null;
                        echo "
                                <tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
			onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"location.href='presu-cdpver.php?is=$row[2]&vig=$row[1]'\" style='text-transform:uppercase; $estilo' >
                                    <td>$row[1]</td>
                                    <td>$row[2]</td>
                                    <td style='text-align:right;'>$" . number_format((float) ($row[10] ?? 0), 2) . "</td>
									<td style='text-align:right;'>$" . number_format((float) ($row1[0] ?? 0), 2) . "</td>
                                    <td>&nbsp;$row[6]</td>
                                    <td>$row[7]</td>
                                    <td style='text-align:center;'>" . date('d-m-Y', strtotime($row[3])) . "</td>
                                    <td style='text-align:center;'><img src='imagenes/sema_rojoON.jpg' title='Reversado' style='width:18px'/></td>";
                        if (strtoupper($_SESSION["perfil"]) == "SUPERMAN" && \App\LegacyNumber::of($_POST['iddeshff']) == 1) {
                            echo "<td style='text-align:center;'><img src='imagenes/flechades.png' title='Deshacer No: $row[2]' style='width:18px;cursor:pointer;' onClick=\"fundeshacer('$row[2]')\" /></td>";
                        }
                        echo "
                                    <td style='text-align:center;'><img src='imagenes/lupa02.png' class='icoop' title='Ver' onClick=\"location.href='presu-cdpver.php?is=$row[2]&vig=$row[1]'\"/></td>
                                </tr>";
                        $con += 1;
                        $aux = $iter;
                        $iter = $iter2;
                        $iter2 = $aux;
                    }
                    echo "</table>";
                    ?>
                </div>
            </div>
            <div class="tab">
                <input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3; ?>>
                <label for="tab-3">CDP Reversados Parciales</label>
                <div class="content" style="overflow-x:hidden;">
                    <?php
                    $sqlr = "SELECT TB1.*,(SELECT TB2.valor FROM pptocdp TB2 WHERE TB2.consvigencia=TB1.consvigencia AND TB2.estado<>'R' AND TB2.tipo_mov='201' AND TB2.vigencia=TB1.vigencia) FROM pptocdp TB1 WHERE TB1.estado='R' AND TB1.tipo_mov='402' $crit1 $crit2 $crit3 ORDER BY TB1.consvigencia DESC";

                    $resp = mysqli_query($linkbd, $sqlr);
                    $ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
                    $con = 1;
                    if (\App\LegacyNumber::of($_POST['iddeshff']) == 1) {
                        $tff01 = 10;
                        $tff02 = 11;
                    } else {
                        $tff01 = 9;
                        $tff02 = 10;
                    }
                    echo "
                            <table class='inicio' align='center'>
                                <tr><td colspan='$tff01' class='titulos'>.: Resultados Busqueda:</td></tr>
                                <tr><td colspan='$tff02'>Certificado Disponibilidad Presupuestal Encontrados: $ntr</td></tr>
                                <tr>
                                    <td class='titulos2' style='width:5%'>Vigencia</td>
                                    <td class='titulos2' style='width:4%'>Numero</td>
                                    <td class='titulos2' style='width:10%'>Valor CDP</td>
									<td class='titulos2' style='width:10%'>Valor Reintegrado</td>
                                    <td class='titulos2'>Reintegrado Por:</td>
                                    <td class='titulos2'>Detalle</td>
                                    <td class='titulos2' style='width:14%'>Fecha Reintegro</td>
                                    <td class='titulos2' style='width:4%'>Estado</td>";
                    if (strtoupper($_SESSION["perfil"]) == "SUPERMAN" && \App\LegacyNumber::of($_POST['iddeshff']) == 1) {
                        echo "<td class='titulos2' style='width:4%'>Deshacer</td>";
                    }
                    echo "<td class='titulos2' style='width:4%'>Ver</td></tr>";
                    $iter = 'zebra1';
                    $iter2 = 'zebra2';
                    while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
                        $sqlr1 = "SELECT sum(saldo) from pptocdp_detalle where consvigencia=$row[2] and vigencia=$row[1] AND (tipo_mov='401' OR tipo_mov='402')";

                        $resp1 = mysqli_query($linkbd, $sqlr1);
                        $row1 = $resp1 instanceof \mysqli_result ? mysqli_fetch_row($resp1) : null;
                        echo "
                                <tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
			onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"location.href='presu-cdpver.php?is=$row[2]&vig=$row[1]'\" style='text-transform:uppercase; $estilo' >
                                    <td>$row[1]</td>
                                    <td>$row[2]</td>
                                    <td style='text-align:right;'>$" . number_format((float) ($row[10] ?? 0), 2) . "</td>
									<td style='text-align:right;'>$" . number_format((float) ($row1[0] ?? 0), 2) . "</td>
                                    <td>&nbsp;$row[6]</td>
                                    <td>$row[7]</td>
                                    <td style='text-align:center;'>" . date('d-m-Y', strtotime($row[3])) . "</td>
                                    <td style='text-align:center;'><img src='imagenes/sema_rojoON.jpg' title='Reversado' style='width:18px'/></td>";
                        if (strtoupper($_SESSION["perfil"]) == "SUPERMAN" && \App\LegacyNumber::of($_POST['iddeshff']) == 1) {
                            echo "<td style='text-align:center;'><img src='imagenes/flechades.png' title='Deshacer No: $row[2]' style='width:18px;cursor:pointer;' onClick=\"fundeshacer('$row[2]')\" /></td>";
                        }
                        echo "
                                    <td style='text-align:center;'><img src='imagenes/lupa02.png' class='icoop' title='Ver' onClick=\"location.href='presu-cdpver.php?is=$row[2]&vig=$row[1]'\"/></td>
                                </tr>";
                        $con += 1;
                        $aux = $iter;
                        $iter = $iter2;
                        $iter2 = $aux;
                    }
                    echo "</table>";
                    ?>
                </div>
            </div>

        </div>
    </form>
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
                    alert("Error al modificar la vigencia");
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
    </div>
    </div>
</body>

</html>