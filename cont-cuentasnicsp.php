<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require 'comun.inc';
require 'funciones.inc';

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "cont-cuentasnicsp")) {
    header("location: index2");
    die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 - Contabilidad</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
    <script>
        $(window).load(function() {
            $('#cargando').hide();
        });

        function verUltimaPos(idcta, filas, filtro) {
            var scrtop = $('#divdet').scrollTop();
            var altura = $('#divdet').height();
            var numpag = $('#nummul').val();
            var limreg = $('#numres').val();
            if ((numpag <= 0) || (numpag == "")) {
                numpag = 0;
            }
            if ((limreg == 0) || (limreg == "")) {
                limreg = 20;
            }
            numpag++;
            location.href = "cont-editarplancuentanicsp.php?idtipocom=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
        }
    </script>
    <script>
        function anular(id) {
            document.form2.cod.value = id;
            despliegamodalm('visible', '4', "Esta Seguro de Eliminar la Cuenta " + id, '3');
        }

        function cambioswitch(id, valor) {
            document.getElementById('idestado').value = id;
            if (valor == 1) {
                despliegamodalm('visible', '4', 'Desea Activar este Plan de Cuentas', '1');
            } else {
                despliegamodalm('visible', '4', 'Desea Desactivar este Plan de Cuentas', '2');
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
                        document.getElementById('ventanam').src = "ventana-consulta2.php?titulos=" + mensa + "&idresp=" + pregunta;
                        break;
                }
            }
        }

        function crearexcel() {
            document.form2.action = "cont-cuentasnicspxls1.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function funcionmensaje() {}

        function respuestaconsulta(estado, pregunta) {
            if (estado == "S") {
                switch (pregunta) {
                    case "1":
                        document.form2.cambioestado.value = "1";
                        break;
                    case "2":
                        document.form2.cambioestado.value = "0";
                        break;
                    case "3":
                        document.form2.ac.value = 2;
                        break;
                }
            } else {
                switch (pregunta) {
                    case "1":
                        document.form2.nocambioestado.value = "1";
                        break;
                    case "2":
                        document.form2.nocambioestado.value = "0";
                        break;
                    case "3":
                        break;
                }
            }
            document.form2.submit();
        }
    </script>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

    <span id="todastablas2"></span>

    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex">
        <button type="button" onclick="location.href='cont-cuentasaddnicsp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span><?= $data['botones']['nuevo']['nombre'] != "" ? $data['botones']['nuevo']['nombre'] : "Nuevo" ?></span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
            </svg>
        </button>
        <button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span class="group-hover:text-white">Agenda</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
            </svg>
        </button>
        <button type="button" onclick="window.open('cont-principal');" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span><?= $data['botones']['ventana']['nombre'] != "" ? $data['botones']['ventana']['nombre'] : "Nueva ventana" ?></span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
            </svg>
        </button>
        <button type="button" onclick="mypop=window.open('/financiero/cont-cuentasnicsp.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span><?= $data['botones']['duplicar_ventana']['nombre'] != "" ? $data['botones']['duplicar_ventana']['nombre'] : "Duplicar ventana" ?></span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
            </svg>
        </button>
        <button type="button" onclick="crearexcel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
            <span><?= $data['botones']['excel']['nombre'] != "" ? $data['botones']['excel']['nombre'] : "Exportar Excel" ?></span>
            <svg class="fill-black group-hover:fill-white w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. -->
                <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
            </svg>
        </button>
    </div>
    	<?php getTemplateLegacy('legacyMenuSearch'); ?>
    </div>
    <div id="bgventanamodalm" class="bgventanamodalm">
        <div id="ventanamodalm" class="ventanamodalm">
            <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
            </IFRAME>
        </div>
    </div>
    <?php
    if ($_POST['oculto'] == "") {
        $_POST['scrtop'] = $_GET['scrtop'];
        if ($_POST['scrtop'] == "") {
            $_POST['scrtop'] = 0;
        }
        $_POST['gidcta'] = $_GET['idcta'];
        if (isset($_GET['filtro'])) {
            $_POST['numero'] = $_GET['filtro'];
        }
    }
    echo "<script>window.onload=function(){ $('#divdet').scrollTop(" . $_POST['scrtop'] . ")}</script>";
    if ($_GET['numpag'] != "") {
        $oculto = $_POST['oculto'];
        if ($oculto != 2) {
            $_POST['numres'] = $_GET['limreg'];
            $_POST['numpos'] = $_GET['limreg'] * ($_GET['numpag'] - 1);
            $_POST['nummul'] = $_GET['numpag'] - 1;
        }
    } else {
        if ($_POST['nummul'] == "") {
            $_POST['numres'] = 20;
            $_POST['numpos'] = 0;
            $_POST['nummul'] = 0;
        }
    }
    ?>
    <form name="form2" action="cont-cuentasnicsp.php" method="post">
        <?php
        //	if($_POST[oculto]==""){$_POST[numpos]=0;$_POST[numres]=10;$_POST[nummul]=0;}
        if ($_POST['oculto2'] == "") {
            $_POST['oculto2'] = "0";
            $_POST['cambioestado'] = "";
            $_POST['nocambioestado'] = "";
        }
        //*****************************************************************

        if ($_POST['cambioestado'] != "") {
            if ($_POST['cambioestado'] == "1") {
                $sqlr = "UPDATE cuentasnicsp SET estado='S' WHERE cuenta='" . $_POST['idestado'] . "'";
                ($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
            } else {
                $sqlr = "UPDATE cuentasnicsp SET estado='N' WHERE cuenta='" . $_POST['idestado'] . "'";
                ($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
            }
            echo "<script>document.form2.cambioestado.value=''</script>";
        }
        //*****************************************************************
        if ($_POST['nocambioestado'] != "") {
            if ($_POST['nocambioestado'] == "1") {
                $_POST['lswitch1'][$_POST['idestado']] = 1;
            } else {
                $_POST['lswitch1'][$_POST['idestado']] = 0;
            }
            echo "<script>document.form2.nocambioestado.value=''</script>";
        }
        ?>
        <table class="inicio">
            <tr>
                <td colspan="4" class="titulos">:.Buscar Cuentas </td>
                <td class="cerrar" style="width:7%;"><a onClick="location.href='cont-principal.php'">&nbsp;Cerrar</a></td>
            </tr>
            <tr>
                <td colspan="5" class="titulos2">:&middot; Por Descripcion </td>
            </tr>
            <tr>
                <td style="width:4cm;" class="saludo1">:&middot; Cuenta o Descripci&oacute;n:</td>
                <td colspan="2">
                    <input type="search" name="numero" id="numero" value="<?php echo $_POST['numero']; ?>" style="width:90%;" />
                    <input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
                </td>
                <td class="tamano03">
                    <input type="checkbox" name="todos" id="todos" class="defaultcheckbox" <?php if (!empty($_POST['todos'])) {
                                                                                                echo "CHECKED";
                                                                                            } ?> />Todos
                </td>
            </tr>
        </table>
        <div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
            <img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
        </div>
        <input type="hidden" name="oculto" id="oculto" value="1">
        <input type="hidden" name="ac" id="ac" value="1">
        <input type="hidden" name="cod" id="cod" value="1">
        <input type="hidden" name="oculto2" id="oculto2" value="<?php echo $_POST['oculto2']; ?>">
        <input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo $_POST['cambioestado']; ?>">
        <input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo $_POST['nocambioestado']; ?>">
        <input type="hidden" name="idestado" id="idestado" value="<?php echo $_POST['idestado']; ?>">
        <input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
        <input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
        <input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
        <input type="hidden" name="scrtop" id="scrtop" value="<?php echo $_POST['scrtop']; ?>" />
        <input type="hidden" name="gidcta" id="gidcta" value="<?php echo $_POST['gidcta']; ?>" />
        <div class="subpantallap" style="height:65%; width:99.6%; overflow-x:hidden;" id="divdet">
            <?php
            $ca = $_POST['ac'];
            if ($ca == 2) {
                $sqlr = "select count(*) from comprobante_det where  cuenta='$_POST[cod]'";
                $res = mysqli_query($linkbd, $sqlr);
                $cf = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
                if ($cf[0] == 0) {
                    $sqlr = "delete from cuentasnicsp  where cuenta='$_POST[cod]' ";
                    $cont = 0;
                    $resp = mysqli_query($linkbd, $sqlr);
                    if (!$resp) {
                        echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
                        //$e =mysql_error($respquery);
                        echo "Ocurri� el siguiente problema:<br>";
                        echo "<pre>";
                        echo "</pre></center></td></tr></table>";
                    } else {
                        $ntr = mysqli_affected_rows($linkbd);
                        if ($ntr == 0) {
                            echo "<script>despliegamodalm('visible','2','No se puede anular la cuenta por ser de tipo Mayor');</script>";
                        }
                    }
                } else {
                    echo "<script>despliegamodalm('visible','2','No se puede anular, la cuenta tiene movimientos contables anteriores');</script>";
                }
            }
            $oculto = $_POST['oculto'];
            //if($oculto!="")
            {
                $cond = "";
                if ($_POST['numero'] != "") {
                    $cond = "WHERE concat_ws(' ', tabla.cuenta, tabla.nombre) LIKE '%$_POST[numero]%'";
                    $cond1 = "WHERE concat_ws(' ', cuenta, nombre) LIKE '%$_POST[numero]%'";
                }
                if (!empty($_POST['todos'])) {
                    $sqlr = "SELECT * FROM cuentasnicsp $cond1";
                } else {
                    $sqlr = "SELECT * FROM (SELECT cn1.cuenta FROM cuentasnicsp AS cn1 INNER JOIN cuentasnicsp AS cn2 ON cn2.tipo='Auxiliar'  AND cn2.cuenta LIKE CONCAT( cn1.cuenta,  '%' ) WHERE cn1.tipo='Mayor' GROUP BY cn1.cuenta UNION SELECT cuenta FROM cuentasnicsp WHERE tipo='Auxiliar') AS tabla  $cond";
                }


                if ($_POST['oculto'] != 2) {
                    $resp = mysqli_query($linkbd, $sqlr);
                    $_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
                }

                $nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
                $cond2 = "";
                if ($_POST['numres'] != "-1") {
                    $cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
                }
                if (!empty($_POST['todos'])) {
                    $sqlr = "SELECT * FROM cuentasnicsp $cond1 ORDER BY cuenta $cond2";
                } else {
                    $sqlr = "SELECT * FROM (SELECT cn1.cuenta,cn1.nombre,cn1.naturaleza,cn1.centrocosto,cn1.tercero,cn1.tipo,cn1.estado FROM cuentasnicsp AS cn1 INNER JOIN cuentasnicsp AS cn2 ON cn2.tipo='Auxiliar'  AND cn2.cuenta LIKE CONCAT( cn1.cuenta,  '%' ) WHERE cn1.tipo='Mayor' GROUP BY cn1.cuenta UNION SELECT cuenta,nombre,naturaleza,centrocosto,tercero,tipo,estado FROM cuentasnicsp WHERE tipo='Auxiliar') AS tabla $cond ORDER BY 1 $cond2";
                }
                $resp = mysqli_query($linkbd, $sqlr);
                $numcontrol = $_POST['nummul'] + 1;
                if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
                    $imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
                    $imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
                } else {
                    $imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
                    $imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
                }
                if ($_POST['numpos'] == 0) {
                    $imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
                    $imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
                } else {
                    $imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
                    $imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
                }
                $ntips1 = 6;
                $ntips2 = 8;
                if ($_SESSION["prdesactivar"] != 1) {
                    $ntips1 = $ntips1 - 1;
                    $ntips2 = $ntips2 - 1;
                }
                if ($_SESSION["preditar"] != 1) {
                    $ntips1 = $ntips1 - 1;
                    $ntips2 = $ntips2 - 1;
                }
                if ($_SESSION["preliminar"] != 1) {
                    $ntips1 = $ntips1 - 1;
                    $ntips2 = $ntips2 - 1;
                }
                echo "
				<table class='inicio'>
					<tr>
						<td colspan='$ntips1' class='titulos'>:.Resultados Busqueda </td>
						<td class='submenu'>
							<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
								<option value='20'";
                if ($_POST['renumres'] == '20') {
                    echo 'selected';
                }
                echo ">20</option>
								<option value='40'";
                if ($_POST['renumres'] == '40') {
                    echo 'selected';
                }
                echo ">40</option>
								<option value='80'";
                if ($_POST['renumres'] == '80') {
                    echo 'selected';
                }
                echo ">80</option>
								<option value='100'";
                if ($_POST['renumres'] == '100') {
                    echo 'selected';
                }
                echo ">100</option>
								<option value='200'";
                if ($_POST['renumres'] == '200') {
                    echo 'selected';
                }
                echo ">200</option>
								<option value='-1'";
                if ($_POST['renumres'] == '-1') {
                    echo 'selected';
                }
                echo ">Todos</option>
							</select>
						</td>
					</tr>
					<tr><td colspan='$ntips2'>Cuentas Encontradas: $_POST[numtop]</td></tr>
					<tr>
						<td class='titulos2' style='width:5%;'>Item</td>
						<td class='titulos2' style='width:12%;'>Cuenta </td>
						<td class='titulos2'>Descripcion</td>
						<td class='titulos2' style='width:15%;'>Tipo</td>";
                if ($_SESSION["prdesactivar"] == 1) {
                    echo "<td class='titulos2' colspan='2' style='width:6%;' >Estado</td>";
                } else {
                    echo "<td class='titulos2' style='width:6%;' >Estado</td>";
                }
                echo "<td class='titulos2' style='width:4%;'>Naturaleza</td>";
                echo "</tr>";
                $co = 'saludo1a';
                $co2 = 'saludo2';
                $i = 1;
                $filas = 1;
                while ($r = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
                    $con2 = $i + $_POST['numpos'];
                    if ($r[6] == 'S') {
                        $imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
                        $coloracti = "#0F0";
                        $_POST['lswitch1'][$r[0]] = 0;
                    } else {
                        $imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
                        $coloracti = "#C00";;
                        $_POST['lswitch1'][$r[0]] = 1;
                    }
                    if ($_POST['gidcta'] != "") {
                        if ($_POST['gidcta'] == $r[0]) {
                            $estilo = 'background-color:yellow';
                        } else {
                            $estilo = "";
                        }
                    } else {
                        $estilo = "";
                    }
                    $idcta = "'$r[0]'";
                    $numfil = "'$filas'";
                    $filtro = "'$_POST[numero]'";
                    if ($_SESSION["preditar"] == 1) {
                        echo "<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
		onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='text-transform:uppercase; $estilo' >";
                    } else {
                        echo "<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
		onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase; $estilo' >";
                    }
                    echo "
					<input type='hidden' name='item[]' id='item[]' value='$con2'>
					<input type='hidden' name='cuenta[]' id='cuenta[]' value='$r[0]'>
					<input type='hidden' name='descripcion[]' id='descripcion[]' value='$r[1]'>
					<input type='hidden' name='tipo[]' id='tipo[]' value='$r[5]'>
					<input type='hidden' name='estado[]' id='estado[]' value='$r[6]'>
					<input type='hidden' name='naturaleza[]' id='naturaleza[]' value='$r[2]'>
					<td>$con2</td>
					<td>$r[0]</td>
					<td>$r[1]</td>
					<td>$r[5]</td>
					<td style='text-align:center;'><img $imgsem style='width:20px'/></td>";
                    if ($_SESSION["prdesactivar"] == 1) {
                        echo "<td style='text-align:center;'><input type='range' name='lswitch1[]' value='" . $_POST['lswitch1'][$r[0]] . "' min ='0' max='1' step ='1' style='background:$coloracti; width:60%' onChange='cambioswitch(\"$r[0]\",\"" . $_POST['lswitch1'][$r[0]] . "\")' /></td>";
                    }
                    echo "<td>$r[2]</td>";
                    echo "</tr>";
                    $aux = $co;
                    $co = $co2;
                    $co2 = $aux;
                    $i = 1 + $i;
                    $filas++;
                }
                if ($_POST['numtop'] == 0) {
                    echo "
					<table class='inicio'>
						<tr>
							<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda $tibusqueda<img src='imagenes\alert.png' style='width:25px'></td>
						</tr>
					</table>";
                }
                echo "
						</table>
						<table class='inicio'>
							<tr>
								<td style='text-align:center;'>
									<a>$imagensback</a>&nbsp;
									<a>$imagenback</a>&nbsp;&nbsp;";
                if ($nuncilumnas <= 9) {
                    $numfin = $nuncilumnas;
                } else {
                    $numfin = 9;
                }
                for ($xx = 1; $xx <= $numfin; $xx++) {
                    if ($numcontrol <= 9) {
                        $numx = $xx;
                    } else {
                        $numx = $xx + ($numcontrol - 9);
                    }
                    if ($numcontrol == $numx) {
                        echo "<a  onClick='saltocol(\"$numx\")'; style='color:#24D915;cursor:pointer;'> $numx </a>";
                    } else {
                        echo "<a onClick='saltocol(\"$numx\")'; style='color:#000000;cursor:pointer;'> $numx </a>";
                    }
                }
                echo "			&nbsp;&nbsp;<a>$imagenforward</a>
									&nbsp;<a>$imagensforward</a>
								</td>
							</tr>
						</table>";
            }
            ?>
        </div>
        <input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
    </form>
    </div>
    </div>
</body>

</html>