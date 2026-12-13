<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "contra-modalidadanexobusca.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IDEAL 10 SAS - Parametrización</title>

    <script type="text/javascript" src="jquery-1.11.0.min.js"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script>
        function verUltimaPos(idcta, subm, filas) {
            var scrtop = $('#divdet').scrollTop();
            var altura = $('#divdet').height();
            var numpag = $('#nummul').val();
            var limreg = $('#numres').val();
            if ((numpag <= 0) || (numpag == ""))
                numpag = 0;
            if ((limreg == 0) || (limreg == ""))
                limreg = 10;
            numpag++;
            location.href = "contra-modalidadanexoedita.php?idproceso=" + idcta + "&idproceso2=" + subm + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg;
        }
    </script>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script>
        function eliminar_inf(codigo) {
            document.getElementById('iddel').value = codigo;
            despliegamodalm('visible', '4', 'Esta Seguro de Eliminar los Datos Basicos de Contrato', '1');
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
            document.location.href = "contra-modalidadanexo.php";
        }

        function respuestaconsulta(pregunta) {
            switch (pregunta) {
                case "1":
                    document.getElementById('ocudel').value = "1";
                    document.form2.submit();
                    break;
            }
        }
    </script>
    <?php titlepag(); ?>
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
    	<div class="d-flex">
        <button type="button" onclick="window.location.href='contra-modalidadanexo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nuevo</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
            </svg>
        </button>
        <button type="button" onclick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Buscar</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z">
                </path>
            </svg>
        </button>
        <button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span class="group-hover:text-white">Agenda</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z">
                </path>
            </svg>
        </button>
        <button type="button" onclick="mypop=window.open('para-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                </path>
            </svg>
        </button>

    </div>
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
    } else {
        if ($_POST['nummul'] == "") {
            $_POST['numres'] = 10;
            $_POST['numpos'] = 0;
            $_POST['nummul'] = 0;
        }
    }
    ?>
    <form name="form2" method="post" action="contra-modalidadanexobusca.php">
        <table class="inicio" align="center">
            <tr>
                <td class="titulos" colspan="5">:: Buscar Datos B&aacute;sicos Contratos </td>
                <td class="cerrar" style="width:7%"><a href="para-principal.php">Cerrar</a></td>
            </tr>
        </table>
        <input type="hidden" name="oculto" id="oculto" value="1" />
        <input type="hidden" name="ocudel" id="ocudel" value="<?php echo $_POST['ocudel'] ?>" />
        <input type="hidden" name="iddel" id="iddel" value="<?php echo $_POST['iddel'] ?>" />
        <input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
        <input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
        <input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
        <div class="subpantallac5" style="height:72.2%; width:99.6%; overflow-x:hidden;">
            <?php
            if ($_POST['ocudel'] == "1") {
                $sqlr = "UPDATE contramodalidadanexos SET estado='N' WHERE idmodalidad='$_POST[iddel]'";
                mysqli_query($linkbd, $sqlr);
                echo "<script>despliegamodalm('visible','2','El Datos Basicos de Contrato Eliminados con exito');</script>";
                $_POST['ocudel'] = "2";
            }
            //if($_POST[oculto])
            {
                $crit1 = " ";
                $crit2 = " ";
                if ($_POST['codigo'] != "") {
                    $crit1 = " where (sn.idmodalidad like '%" . $_POST['codigo'] . "%') ";
                }
                if ($_POST['cliente'] != "") {
                    $crit2 = " and sn.idpadremod like '%$_POST[cliente]%' ";
                }
                $sqlr = "SELECT DISTINCT idmodalidad, idpadremod FROM  contramodalidadanexos $crit1 $crit2";
                $resp = mysqli_query($linkbd, $sqlr);
                $_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
                $nuncilumnas = ceil(\App\LegacyNumber::divide($_POST['numtop'], $_POST['numres']));

                $cond2 = "";
                if ($_POST['numres'] != "-1") {
                    $cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
                }
                $sqlr = "SELECT DISTINCT idmodalidad, idpadremod FROM  contramodalidadanexos $crit1 $crit2 ORDER BY idmodalidad " . $cond2;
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
                            <td colspan='7' class='titulos'>.: Resultados Busqueda:</td>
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
                        <tr>
                            <td colspan='7'>Encontrados: $_POST[numtop]</td>
                        </tr>
                        <tr>
                            <td class='titulos2' style=\"width:3%\">Item</td>
                            <td class='titulos2' style=\"width:20%\">Modalidad</td>
                            <td class='titulos2' style=\"width:20%\">Proceso</td>
                            <td class='titulos2'>Anexos</td>
                            <td class='titulos2' style=\"width:4%\">Soporte</td>
                            <td class='titulos2' style=\"width:4%\">Obligatorio</td>
                            <td class='titulos2' style=\"width:4%\">Editar</td>
                            <td class='titulos2' style=\"width:5%\">Anular</td>
                        </tr>";
                $iter = 'saludo1a';
                $iter2 = 'saludo2';
                $iteru = 'saludo1a';
                $iteru2 = 'saludo2';
                $filas = 1;
                while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
                    $con2 = $con + \App\LegacyNumber::of($_POST['numpos']);
                    $sqlr2 = "SELECT idanexo,obligatorio,estado,fase FROM contramodalidadanexos WHERE idmodalidad='$row[0]' AND idpadremod='$row[1]' ORDER BY idanexo";
                    $resp2 = mysqli_query($linkbd, $sqlr2);
                    $row2 = $resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null;
                    $ntr2 = $resp2 instanceof \mysqli_result ? mysqli_num_rows($resp2) : null;
                    $sqlr3 = "SELECT descripcion_valor FROM dominios WHERE valor_inicial='$row[0]' AND (valor_final IS NULL OR valor_final='' ) AND nombre_dominio='MODALIDAD_SELECCION'";
                    $resp3 = mysqli_query($linkbd, $sqlr3);
                    $row3 = $resp3 instanceof \mysqli_result ? mysqli_fetch_row($resp3) : null;
                    $sqlr4 = "SELECT descripcion_valor,descripcion_dominio FROM dominios WHERE valor_inicial='$row[1]' AND valor_final='$row[0]' AND nombre_dominio='MODALIDAD_SELECCION'";
                    $resp4 = mysqli_query($linkbd, $sqlr4);
                    $row4 = $resp4 instanceof \mysqli_result ? mysqli_fetch_row($resp4) : null;
                    $sqlr5 = "SELECT nombre FROM contraanexos WHERE id='$row2[0]'";
                    $resp5 = mysqli_query($linkbd, $sqlr5);
                    $row5 = $resp5 instanceof \mysqli_result ? mysqli_fetch_row($resp5) : null;
                    if ($row2[1] == "S") {
                        $sino1 = "SI";
                    } else {
                        $sino1 = "NO";
                    }
                    if ($row2[2] == "S") {
                        $sino2 = "SI";
                    } else {
                        $sino2 = "NO";
                    }
                    if ($row2[3] == 1) {
                        $fase = "Precontractual";
                    } else if ($row2[3] == 2) {
                        $fase = "Contractual";
                    } else {
                        $fase = "Postcontractual";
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
                    $subm = "'" . $row[1] . "'";
                    $numfil = "'" . $filas . "'";
                    echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
			onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos($idcta, $subm, $numfil)\" style='text-transform:uppercase; $estilo' >
                                    <td rowspan='$ntr2'>$con2</td>
                                    <td rowspan='$ntr2'>" . strtoupper($row3[0]) . "</td>
                                    <td rowspan='$ntr2'>" . strtoupper($row4[0]) . "</td>
                                    <td>$row5[0] ($fase)</td>
                                    <td>$sino1</td>
                                    <td>$sino2</td>";
                    echo "<td align=\"middle\" rowspan='$ntr2'>
									<a onClick=\"verUltimaPos($idcta, $subm, $numfil)\" style='cursor:pointer;'>
										<img src='imagenes/b_edit.png' style='width:18px' title='Editar'>
									</a>
								</td>";
                    echo "<td align=\"middle\" rowspan='$ntr2'><a href='#' onClick='eliminar_inf($row[0]);'><img src='imagenes/del.png'></a></td>
                                </tr>";
                    if ($ntr2 != 1) {
                        while ($row2 = $resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null) {
                            $sqlr5 = "SELECT nombre FROM contraanexos WHERE id='$row2[0]'";
                            $resp5 = mysqli_query($linkbd, $sqlr5);
                            $row5 = $resp5 instanceof \mysqli_result ? mysqli_fetch_row($resp5) : null;
                            $auxu = $iteru;
                            $iteru = $iteru2;
                            $iteru2 = $auxu;
                            if ($row2[3] == 1) {
                                $fase = "Precontractual";
                            } else if ($row2[3] == 2) {
                                $fase = "Contractual";
                            } else {
                                $fase = "Postcontractual";
                            }
                            echo "
							<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase; $estilo'>
                                                <td>$row5[0] ($fase)</td>
                                                <td>$sino1</td>
                                                <td>$sino2</td>
                                            </tr>";
                        }
                    }
                    $con += 1;
                    $aux = $iter;
                    $iter = $iter2;
                    $iter2 = $aux;
                    $filas++;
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
                echo "			&nbsp;&nbsp;<a href='#'>$imagenforward</a>
										&nbsp;<a href='#'>$imagensforward</a>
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