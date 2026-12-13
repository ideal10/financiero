<?php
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
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 SAS - Parametrización</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css" rel="stylesheet" type="text/css" />
    <link href="css/style.css" rel="stylesheet" type="text/css" />
    <style>
    </style>
    <script type="text/javascript" src="jquery-1.11.0.min.js"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script>
        function verUltimaPos(idcta, filas) {
            var scrtop = $('#divdet').scrollTop();
            var altura = $('#divdet').height();
            var numpag = $('#nummul').val();
            var limreg = $('#numres').val();
            if ((numpag <= 0) || (numpag == ""))
                numpag = 0;
            if ((limreg == 0) || (limreg == ""))
                limreg = 10;
            numpag++;
            location.href = "cont-editartipodoc.php?idtipocom=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg;
        }
    </script>
    <script>
        function cambioswitch(id, valor) {
            document.getElementById('idestado').value = id;
            if (valor == 1) {
                despliegamodalm('visible', '4', 'Desea activar Estado', '1');
            } else {
                despliegamodalm('visible', '4', 'Desea Desactivar Estado', '2');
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
                }
            } else {
                switch (pregunta) {
                    case "1":
                        document.form2.nocambioestado.value = "1";
                        break;
                    case "2":
                        document.form2.nocambioestado.value = "0";
                        break;
                }
            }
            document.form2.submit();
        }

        function cambionum2() {
            document.getElementById('numresRev').value = document.getElementById('renumresRev').value;
            document.getElementById('nummulRev').value = 0;
            document.getElementById('numposRev').value = 0;
            document.getElementById('ocultoRev').value = 2;
            document.form2.submit();
        }

        function saltocol2(pag) {
            document.getElementById('nummulRev').value = parseInt(pag) - 1;
            document.getElementById('numposRev').value = parseInt(document.getElementById('numresRev').value) * parseInt(document.getElementById('nummulRev').value);
            document.getElementById('ocultoRev').value = 2;
            document.form2.submit();
        }

        function numsiguiente2() {
            document.getElementById('nummulRev').value = parseInt(document.getElementById('nummulRev').value) + 1;
            document.getElementById('numposRev').value = parseInt(document.getElementById('numresRev').value) * parseInt(document.getElementById('nummulRev').value);
            document.getElementById('ocultoRev').value = 2;
            document.form2.submit();
        }

        function numanterior2() {
            document.getElementById('nummulRev').value = parseInt(document.getElementById('nummulRev').value) - 1;
            document.getElementById('numposRev').value = parseInt(document.getElementById('numresRev').value) * parseInt(document.getElementById('nummulRev').value);
            document.getElementById('ocultoRev').value = 2;
            document.form2.submit();
        }
    </script>
    <?php
    $scrtop = $_GET['scrtop'];
    if ($scrtop == "")
        $scrtop = 0;
    echo "<script>
			window.onload=function(){
				$('#divdet').scrollTop(" . $scrtop . ")
			}
		</script>";
    $gidcta = $_GET['idcta'];
    ?>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>

    <span id="todastablas2"></span>
    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex"><button type="button" onclick="window.location.href='cont-tipodoc.php'"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nuevo</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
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
        </button><button type="button" onclick="mypop=window.open('para-principal.php','','');mypop.focus();"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                </path>
            </svg>
        </button><button type="button"
            onclick="mypop=window.open('/financiero/cont-buscatipodoc.php','','');mypop.focus();"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span class="group-hover:text-white">Duplicar pantalla</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z">
                </path>
            </svg>
        </button></div>
    	<?php getTemplateLegacy('legacyMenuSearch'); ?>
    </div>
    <div id="bgventanamodalm" class="bgventanamodalm">
        <div id="ventanamodalm" class="ventanamodalm">
            <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0
                style=" width:700px; height:130px; top:200; overflow:hidden;">
            </IFRAME>
        </div>
    </div>
    <?php
    if ($_GET['numpag'] != "") {
        $oculto = $_POST['oculto'];
        if (\App\LegacyNumber::of($oculto) != 2) {
            $_POST['numres'] = $_GET['limreg'];
            $_POST['numpos'] = \App\LegacyNumber::of($_GET['limreg']) * (\App\LegacyNumber::of($_GET['numpag']) - 1);
            $_POST['nummul'] = \App\LegacyNumber::of($_GET['numpag']) - 1;
        }

        $oculto = $_POST['ocultoRev'];
        if (\App\LegacyNumber::of($ocultoRev) != 2) {
            $_POST['numresRev'] = $_GET['limreg'];
            $_POST['numposRev'] = \App\LegacyNumber::of($_GET['limreg']) * (\App\LegacyNumber::of($_GET['numpag']) - 1);
            $_POST['nummulRev'] = \App\LegacyNumber::of($_GET['numpag']) - 1;
        }
    } else {
        if ($_POST['nummul'] == "") {
            $_POST['numres'] = 10;
            $_POST['numpos'] = 0;
            $_POST['nummul'] = 0;
        }

        if ($_POST['nummulRev'] == "") {
            $_POST['numresRev'] = 10;
            $_POST['numposRev'] = 0;
            $_POST['nummulRev'] = 0;
        }
    }
    ?>
    <form name="form2" method="post" action="cont-buscatipodoc.php">
        <?php
        if ($_POST['oculto2'] == "") {
            $_POST['oculto2'] = "0";
            $_POST['cambioestado'] = "";
            $_POST['nocambioestado'] = "";
            $_POST['tabgroup1'] = 1;
        }
        //*****************************************************************
        if ($_POST['cambioestado'] != "") {
            $linkbd = conectar_v7();
            $linkbd->set_charset("utf8");

            if ($_POST['cambioestado'] == "1") {
                $sqlr = "UPDATE tipo_comprobante SET estado='S' WHERE id_tipo='" . $_POST['idestado'] . "'";
                ($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
            } else {
                $sqlr = "UPDATE tipo_comprobante SET estado='N' WHERE id_tipo='" . $_POST['idestado'] . "'";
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
            case 4:
                $check4 = 'checked';
                break;
            case 5:
                $check5 = 'checked';
                break;
        }
        ?>

        <div class="tabsmeci" style="height:77%; width:99.6%">
            <div class="tab">
                <input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
                <label for="tab-1">Comprobantes</label>
                <div class="content" style="overflow:hidden;">
                    <table class="inicio" align="center">
                        <tr>
                            <td class="titulos" colspan="4">:: Buscar Tipo Comprobantes </td>

                            <td class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
                        </tr>

                        <tr>
                            <td class="saludo1" style='width:3.5cm;'>C&oacute;digo o Nombre:</td>

                            <td>
                                <input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>"
                                    style='width:50%;' />

                                <input type="button" name="bboton" onClick="limbusquedas();"
                                    value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
                            </td>
                        </tr>
                    </table>

                    <input type="hidden" name="oculto" id="oculto" value="1">
                    <input type="hidden" name="oculto2" id="oculto2" value="<?php echo $_POST['oculto2']; ?>">
                    <input type="hidden" name="cambioestado" id="cambioestado"
                        value="<?php echo $_POST['cambioestado']; ?>">
                    <input type="hidden" name="nocambioestado" id="nocambioestado"
                        value="<?php echo $_POST['nocambioestado']; ?>">
                    <input type="hidden" name="idestado" id="idestado" value="<?php echo $_POST['idestado']; ?>">
                    <input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
                    <input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
                    <input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />

                    <div class="subpantalla" style="height:85%; width:99.6%; overflow-x:hidden;" id="divdet">
                        <?php
                        $ocultoRev = $_POST['ocultoRev'];
                        $cedula = $_SESSION['cedulausu'];
                        $sql = "SELECT usu_usu FROM usuarios WHERE cc_usu = $cedula";
                        $result = mysqli_query($linkbd, $sql);
                        $user = $result instanceof \mysqli_result ? mysqli_fetch_row($result) : null;

                        //if($_POST[oculto])
                        {
                            $crit1 = "";
                            if ($_POST['nombre'] != "") {
                                $crit1 = "AND concat_ws(' ', nombre, codigo) LIKE '%$_POST[nombre]%'";
                            }

                            $sqlr = "SELECT * FROM tipo_comprobante WHERE CONVERT(codigo, SIGNED INTEGER) < 2000 $crit1";
                            $resp = mysqli_query($linkbd, $sqlr);
                            $_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
                            $nuncilumnas = ceil(\App\LegacyNumber::divide($_POST['numtop'], $_POST['numres']));

                            $cond2 = "";
                            if ($_POST['numres'] != "-1") {
                                $cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
                            }
                            $crit2 = "";
                            if (empty($crit1)) {
                                $crit2 = "AND cc.id=tc.id_cat";
                            } else {
                                $crit2 = "AND cc.id=tc.id_cat";
                            }

                            $sqlr = "SELECT tc.id_tipo,tc.nombre,tc.estado,tc.codigo,tc.fijo,cc.nombre FROM tipo_comprobante as tc,categoria_compro as cc WHERE CONVERT(tc.codigo, SIGNED INTEGER) < 2000 $crit1 $crit2 ORDER BY tc.id_tipo " . $cond2;
                            //echo $sqlr;
                            $resp = mysqli_query($linkbd, $sqlr);

                            $con = 1;
                            $numcontrol = \App\LegacyNumber::of($_POST['nummul']) + 1;

                            if ($nuncilumnas == $numcontrol) {
                                $imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
                                $imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
                            } else {
                                $imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
                                $imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
                            }
                            if (\App\LegacyNumber::of($_POST['numpos']) == 0) {
                                $imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
                                $imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
                            } else {
                                $imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
                                $imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
                            }

                            echo "
									<table class='inicio' align='center' width='80%'>
										<tr>
											<td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
											<td class='submenu'>
												<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
													<option value='10'";
                            if ($_POST['renumres'] == '10') {
                                echo 'selected';
                            }
                            echo ">10</option>
													<option value='20'";
                            if ($_POST['renumres'] == '20') {
                                echo 'selected';
                            }
                            echo ">20</option>
													<option value='30'";
                            if ($_POST['renumres'] == '30') {
                                echo 'selected';
                            }
                            echo ">30</option>
													<option value='50'";
                            if ($_POST['renumres'] == '50') {
                                echo 'selected';
                            }
                            echo ">50</option>
													<option value='100'";
                            if ($_POST['renumres'] == '100') {
                                echo 'selected';
                            }
                            echo ">100</option>
													<option value='-1'";
                            if ($_POST['renumres'] == '-1') {
                                echo 'selected';
                            }
                            echo ">Todos</option>
												</select>
											</td>
										</tr>
										<tr><td colspan='5'>Tipos de Comprobantes Encontrados: $_POST[numtop]</td></tr>
										<tr>
											<td class='titulos2' rowspan='2' style='width:5%;'>Item</td>
											<td class='titulos2' rowspan='2' style='width:5%;'>Codigo</td>
											<td class='titulos2' rowspan='2'>Nombre Comprobante</td>
											<td class='titulos2' rowspan='2'>Categoria Comprobante</td>
											<td class='titulos2'colspan='2' style='text-align:center;'>Fijo</td>
											<td class='titulos2' colspan='2' rowspan='2'  style='width:6%;'>Estado</td>
											<td class='titulos2' width='5%' rowspan='2'>Editar</td>
										</tr>
										<tr>
											<td class='titulos2' style='width:2%;'>Si</td>
											<td class='titulos2' style='width:2%;'>No</td>
										</tr>";

                            $iter = 'saludo1a';
                            $iter2 = 'saludo2';
                            $filas = 1;

                            while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
                                $con2 = $con + \App\LegacyNumber::of($_POST['numpos']);

                                if ($row[4] == 'N') {
                                    $ddt = 'cont-editartipodoc.php?idtipocom=';
                                    $acti = "";
                                    $imgedit = "src='imagenes/b_edit.png' title='Editar'";
                                    $imgfig1 = "src='imagenes/sema_amarilloOFF.jpg' ";
                                    $imgfig2 = "src='imagenes/sema_rojoON.jpg' title='No Fijo'";
                                } else {
                                    $ddt = '#';
                                    $acti = "disabled";
                                    $imgedit = "src='imagenes/candado.png' title='No Editable'";
                                    $imgfig1 = "src='imagenes/sema_verdeON.jpg' title='Fijo'";
                                    $imgfig2 = "src='imagenes/sema_amarilloOFF.jpg' ";
                                }
                                if ($row[2] == 'S') {
                                    $imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
                                    $coloracti = "#0F0";
                                    $_POST['lswitch1'][$row[0]] = 0;
                                } else {
                                    $imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
                                    $coloracti = "#C00";;
                                    $_POST['lswitch1'][$row[0]] = 1;
                                }

                                if ($gidcta != "") {
                                    if ($gidcta == $row[0]) {
                                        $estilo = 'background-color:yellow';
                                    } else {
                                        $estilo = "";
                                    }
                                } else {
                                    $estilo = "";
                                }

                                $idcta = "'" . $row[0] . "'";
                                $numfil = "'" . $filas . "'";

                                echo "
											<tr class='$iter' style='text-transform:uppercase; $estilo' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\"onDblClick=\"verUltimaPos($idcta, $numfil)\">
												<td>$con2</td>
												<td>$row[3]</td>
												<td>$row[1]</td>
												<td>$row[5]</td>
												<td style='text-align:center;'><img $imgfig1 style='width:18px'/></td>
												<td style='text-align:center;'><img $imgfig2 style='width:18px'/></td>
												<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
												<td><input type='range' name='lswitch1[]' value='" . $_POST['lswitch1'][$row[0]] . "' min ='0' max='1' step ='1' style='background:$coloracti; width:60%' onChange='cambioswitch(\"$row[0]\",\"" . $_POST['lswitch1'][$row[0]] . "\")' $acti /></td>";
                                $opt = "N";
                                if ($user[0] == 'spid') {
                                    $opt = "S";
                                }

                                if ($row[4] == $opt) {

                                    echo "
													<td style='text-align:center;'>
														<a onClick=\"verUltimaPos($idcta, $numfil)\" style='cursor:pointer;'>
															<img src='imagenes/b_edit.png' style='width:18px' title='Editar'>
														</a>
													</td>";
                                } else {
                                    echo "
													<td style='text-align:center;'>
														<a href='$ddt$row[0]'><img $imgedit style='width:18px' ></a>
													</td>";
                                }

                                echo "
											</tr>";

                                $con += 1;
                                $aux = $iter;
                                $iter = $iter2;
                                $iter2 = $aux;
                                $filas++;
                            }

                            if (\App\LegacyNumber::of($_POST['numtop']) == 0) {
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
												<a href='#'>$imagensback</a>&nbsp;
												<a href='#'>$imagenback</a>&nbsp;&nbsp;";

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
                                    echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#24D915'> $numx </a>";
                                } else {
                                    echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#000000'> $numx </a>";
                                }
                            }

                            echo "
												&nbsp;&nbsp;<a href='#'>$imagenforward</a>
												&nbsp;<a href='#'>$imagensforward</a>
											</td>
										</tr>
									</table>";
                        }
                        ?>
                    </div>
                </div>
            </div>

            <!-- ////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////// -->

            <div class="tab">
                <input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
                <label for="tab-2">Rev. Comprobantes</label>
                <div class="content" style="overflow:hidden;">
                    <table class="inicio" align="center">
                        <tr>
                            <td class="titulos" colspan="4">:: Buscar Revers&oacute;n de Comprobantes </td>

                            <td class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
                        </tr>

                        <tr>
                            <td class="saludo1" style='width:3.5cm;'>C&oacute;digo o Nombre:</td>

                            <td>
                                <input type="text" name="nombreRev" id="nombreRev"
                                    value="<?php echo $_POST['nombreRev']; ?>" style='width:50%;' />

                                <input type="button" name="bboton" onClick="limbusquedas();"
                                    value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
                            </td>
                        </tr>
                    </table>

                    <input type="hidden" name="ocultoRev" id="ocultoRev" value="1">
                    <input type="hidden" name="oculto2Rev" id="oculto2Rev" value="<?php echo $_POST['oculto2Rev']; ?>">
                    <input type="hidden" name="numresRev" id="numresRev" value="<?php echo $_POST['numresRev']; ?>" />
                    <input type="hidden" name="numposRev" id="numposRev" value="<?php echo $_POST['numposRev']; ?>" />
                    <input type="hidden" name="nummulRev" id="nummulRev" value="<?php echo $_POST['nummulRev']; ?>" />
                    <input type="hidden" name="numtopRev" id="numtopRev" value="<?php echo $_POST['numtopRev']; ?>" />

                    <div class="subpantalla" style="height:85%; width:99.6%; overflow-x:hidden;" id="divdet">
                        <?php
                        $oculto = $_POST['ocultoRev'];
                        $cedula = $_SESSION['cedulausu'];
                        $sql = "SELECT usu_usu FROM usuarios WHERE cc_usu = $cedula";
                        $result = mysqli_query($linkbd, $sql);
                        $user = $result instanceof \mysqli_result ? mysqli_fetch_row($result) : null;

                        //if($_POST[oculto])
                        {
                            $crit1 = "";
                            if ($_POST['nombreRev'] != "") {
                                $crit1 = "AND concat_ws(' ', tc.nombre, tc.codigo) LIKE '%$_POST[nombreRev]%'";
                            }

                            $sqlr = "SELECT * FROM tipo_comprobante AS tc WHERE CONVERT(tc.codigo, SIGNED INTEGER) >= 2000 $crit1";
                            $resp = mysqli_query($linkbd, $sqlr);
                            $_POST['numtopRev'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
                            $nuncilumnasRev = ceil(\App\LegacyNumber::divide($_POST['numtopRev'], $_POST['numresRev']));

                            $cond2 = "";
                            if ($_POST['numresRev'] != "-1") {
                                $cond2 = "LIMIT $_POST[numposRev], $_POST[numresRev]";
                            }
                            $crit2 = "";
                            if (empty($crit1)) {
                                $crit2 = "AND cc.id=tc.id_cat";
                            } else {
                                $crit2 = "AND cc.id=tc.id_cat";
                            }

                            $sqlr = "SELECT tc.id_tipo,tc.nombre,tc.estado,tc.codigo,tc.fijo,cc.nombre FROM tipo_comprobante as tc,categoria_compro as cc WHERE CONVERT(tc.codigo, SIGNED INTEGER) >= 2000 $crit1 $crit2 ORDER BY tc.id_tipo " . $cond2;
                            //echo $sqlr;
                            $resp = mysqli_query($linkbd, $sqlr);

                            $con = 1;
                            $numcontrolRev = \App\LegacyNumber::of($_POST['nummulRev']) + 1;

                            if ($nuncilumnasRev == $numcontrolRev) {
                                $imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
                                $imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
                            } else {
                                $imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente2()'>";
                                $imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol2(\"$nuncilumnasRev\")'>";
                            }
                            if (\App\LegacyNumber::of($_POST['numposRev']) == 0) {
                                $imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
                                $imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
                            } else {
                                $imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior2();'>";
                                $imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol2(\"1\")'>";
                            }

                            echo "
									<table class='inicio' align='center' width='80%'>
										<tr>
											<td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
												<td class='submenu'>
													<select name='renumresRev' id='renumresRev' onChange='cambionum2();' style='width:100%'>
														<option value='10'";
                            if ($_POST['renumresRev'] == '10') {
                                echo 'selected';
                            }
                            echo ">10</option>
														<option value='20'";
                            if ($_POST['renumresRev'] == '20') {
                                echo 'selected';
                            }
                            echo ">20</option>
														<option value='30'";
                            if ($_POST['renumresRev'] == '30') {
                                echo 'selected';
                            }
                            echo ">30</option>
														<option value='50'";
                            if ($_POST['renumresRev'] == '50') {
                                echo 'selected';
                            }
                            echo ">50</option>
														<option value='100'";
                            if ($_POST['renumresRev'] == '100') {
                                echo 'selected';
                            }
                            echo ">100</option>
														<option value='-1'";
                            if ($_POST['renumresRev'] == '-1') {
                                echo 'selected';
                            }
                            echo ">Todos</option>
													</select>
												</td>
											</td>
										</tr>
										<tr><td colspan='5'>Tipos de Comprobantes Encontrados: $_POST[numtopRev]</td></tr>
										<tr>
											<td class='titulos2' rowspan='2' style='width:5%;'>Item</td>
											<td class='titulos2' rowspan='2' style='width:5%;'>Codigo</td>
											<td class='titulos2' rowspan='2'>Nombre Comprobante</td>
											<td class='titulos2' rowspan='2'>Categoria Comprobante</td>
											<td class='titulos2'colspan='2' style='text-align:center;'>Fijo</td>
											<td class='titulos2' colspan='2' rowspan='2'  style='width:6%;'>Estado</td>
											<td class='titulos2' width='5%' rowspan='2'>Editar</td>
										</tr>
										<tr>
											<td class='titulos2' style='width:2%;'>Si</td>
											<td class='titulos2' style='width:2%;'>No</td>
										</tr>";

                            $iter = 'saludo1a';
                            $iter2 = 'saludo2';
                            $filas = 1;

                            while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
                                $con2 = $con + \App\LegacyNumber::of($_POST['numposRev']);

                                if ($row[4] == 'N') {
                                    $ddt = 'cont-editartipodoc.php?idtipocom=';
                                    $acti = "";
                                    $imgedit = "src='imagenes/b_edit.png' title='Editar'";
                                    $imgfig1 = "src='imagenes/sema_amarilloOFF.jpg' ";
                                    $imgfig2 = "src='imagenes/sema_rojoON.jpg' title='No Fijo'";
                                } else {
                                    $ddt = '#';
                                    $acti = "disabled";
                                    $imgedit = "src='imagenes/candado.png' title='No Editable'";
                                    $imgfig1 = "src='imagenes/sema_verdeON.jpg' title='Fijo'";
                                    $imgfig2 = "src='imagenes/sema_amarilloOFF.jpg' ";
                                }
                                if ($row[2] == 'S') {
                                    $imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
                                    $coloracti = "#0F0";
                                    $_POST['lswitch1'][$row[0]] = 0;
                                } else {
                                    $imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
                                    $coloracti = "#C00";;
                                    $_POST['lswitch1'][$row[0]] = 1;
                                }

                                if ($gidcta != "") {
                                    if ($gidcta == $row[0]) {
                                        $estilo = 'background-color:yellow';
                                    } else {
                                        $estilo = "";
                                    }
                                } else {
                                    $estilo = "";
                                }

                                $idcta = "'" . $row[0] . "'";
                                $numfil = "'" . $filas . "'";

                                echo "
											<tr class='$iter' style='text-transform:uppercase; $estilo' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\"onDblClick=\"verUltimaPos($idcta, $numfil)\">
												<td>$con2</td>
												<td>$row[3]</td>
												<td>$row[1]</td>
												<td>$row[5]</td>
												<td style='text-align:center;'><img $imgfig1 style='width:18px'/></td>
												<td style='text-align:center;'><img $imgfig2 style='width:18px'/></td>
												<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
												<td><input type='range' name='lswitch1[]' value='" . $_POST['lswitch1'][$row[0]] . "' min ='0' max='1' step ='1' style='background:$coloracti; width:60%' onChange='cambioswitch(\"$row[0]\",\"" . $_POST['lswitch1'][$row[0]] . "\")' $acti /></td>";
                                $opt = "N";
                                if ($user[0] == 'spid') {
                                    $opt = "S";
                                }

                                if ($row[4] == $opt) {
                                    echo "
													<td style='text-align:center;'>
														<a onClick=\"verUltimaPos($idcta, $numfil)\" style='cursor:pointer;'>
															<img src='imagenes/b_edit.png' style='width:18px' title='Editar'>
														</a>
													</td>";
                                } else {
                                    echo "
													<td style='text-align:center;'>
														<a href='$ddt$row[0]'><img $imgedit style='width:18px' ></a>
													</td>";
                                }

                                echo "
											</tr>";

                                $con += 1;
                                $aux = $iter;
                                $iter = $iter2;
                                $iter2 = $aux;
                                $filas++;
                            }

                            if (\App\LegacyNumber::of($_POST['numtopRev']) == 0) {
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
												<a href='#'>$imagensback</a>&nbsp;
												<a href='#'>$imagenback</a>&nbsp;&nbsp;";

                            if ($nuncilumnasRev <= 9) {
                                $numfinRev = $nuncilumnasRev;
                            } else {
                                $numfinRev = 9;
                            }

                            for ($xx = 1; $xx <= $numfinRev; $xx++) {
                                if ($numcontrolRev <= 9) {
                                    $numx = $xx;
                                } else {
                                    $numx = $xx + ($numcontrolRev - 9);
                                }
                                if ($numcontrolRev == $numx) {
                                    echo "<a href='#' onClick='saltocol2(\"$numx\")'; style='color:#24D915'> $numx </a>";
                                } else {
                                    echo "<a href='#' onClick='saltocol2(\"$numx\")'; style='color:#000000'> $numx </a>";
                                }
                            }

                            echo "
												&nbsp;&nbsp;<a href='#'>$imagenforward</a>
												&nbsp;<a href='#'>$imagensforward</a>
											</td>
										</tr>
									</table>";
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
        <input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
    </form>
    </div>
    </div>
</body>

</html>