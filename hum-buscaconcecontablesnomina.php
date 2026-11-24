<!--V 1000 14/12/16 -->
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>IDEAL 10 SAS - Contabilidad</title>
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

        //************* genera reporte ************
        //***************************************
        function guardar() {
            if (document.form2.documento.value != '') {
                if (confirm("Esta Seguro de Guardar")) {
                    document.form2.oculto.value = 2;
                    document.form2.submit();
                }
            } else {
                alert('Faltan datos para completar el registro');
            }
        }

        function validar(formulario) {
            document.form2.action = "teso-buscaconcecontablescausa.php";
            document.form2.submit();
        }

        function cleanForm() {
            document.form2.nombre1.value = "";
            document.form2.nombre2.value = "";
            document.form2.apellido1.value = "";
            document.form2.apellido2.value = "";
            document.form2.documento.value = "";
            document.form2.codver.value = "";
            document.form2.telefono.value = "";
            document.form2.direccion.value = "";
            document.form2.email.value = "";
            document.form2.web.value = "";
            document.form2.celular.value = "";
            document.form2.razonsocial.value = "";
        }
    </script>
    <script type="text/javascript" src="jquery-1.11.0.min.js"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script>
        function verUltimaPos(idcta, filas, filtro) {
            var scrtop = $('#divdet').scrollTop();
            var altura = $('#divdet').height();
            var numpag = $('#nummul').val();
            var limreg = $('#numres').val();
            if ((numpag <= 0) || (numpag == ""))
                numpag = 0;
            if ((limreg == 0) || (limreg == ""))
                limreg = 10;
            numpag++;
            location.href = "hum-editaconcecontablesnomina.php?is=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
        }
    </script>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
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
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onclick="location.href='hum-concecontablesnomina.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onclick="location.href='hum-concecontables.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atrás</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
        </div>
    <tr>
        <td colspan="3" class="tablaprin">
            <?php
            if ($_GET['numpag'] != "") {
                $oculto = $_POST['oculto'];
                if ($oculto != 2) {
                    $_POST['numres'] = $_GET['limreg'];
                    $_POST['numpos'] = $_GET['limreg'] * ($_GET['numpag'] - 1);
                    $_POST['nummul'] = $_GET['numpag'] - 1;
                }
            } else {
                if ($_POST['nummul'] == "") {
                    $_POST['numres'] = 10;
                    $_POST['numpos'] = 0;
                    $_POST['nummul'] = 0;
                }
            }
            ?>
            <form name="form2" method="post" action="hum-buscaconcecontablesnomina.php">
                <input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
                <input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
                <input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
                <input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
                <table class="inicio" align="center">
                    <tr>
                        <td class="titulos" colspan="2">:: Buscar Concepto Contable Nomina</td>
                        <td style="width:7%" class="cerrar"><a href="hum-principal.php">Cerrar</a></td>
                    </tr>
                    <tr>
                        <td style="width:3.5cm" class="saludo1">:. Codigo o Nombre:</td>
                        <td style="width:80%">
                            <input name="nombre" type="text" style="width:50%" value="<?php echo $_POST['nombre']; ?>">
                            <input name="oculto" id="oculto" type="hidden" value="1">
                        </td>
        </td>
        <td style="width:7%"></td>
    </tr>
    </table>
    <div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden;" id="divdet">
        <?php
        $oculto = $_POST['oculto'];
        $linkbd = conectar_bd();
        $crit1 = "";
        $cond2 = "";
        if ($_POST['nombre'] != "")
            $crit1 = "and concat_ws(' ', codigo, nombre) LIKE '%$_POST[nombre]%'";

        if ($_POST['numres'] != "-1") {
            $cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
        }
        //sacar el consecutivo 
        $sqlr = "select *from conceptoscontables where conceptoscontables.tipo='H' and conceptoscontables.modulo='2' " . $crit1 . " order by conceptoscontables.codigo";
        $resp = mysql_query($sqlr, $linkbd);
        $ntr = mysql_num_rows($resp);
        $_POST['numtop'] = $ntr;
        $nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
        $sqlr = "select *from conceptoscontables where conceptoscontables.tipo='H' and conceptoscontables.modulo='2' " . $crit1 . " order by conceptoscontables.codigo " . $cond2;
        $resp = mysql_query($sqlr, $linkbd);
        $co = 'saludo1a';
        $co2 = 'saludo2';
        $numcontrol = $_POST['nummul'] + 1;
        $i = ($_POST['nummul'] * $_POST['numres']) + 1;
        if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
            $imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
            $imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
        } else {
            $imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
            $imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
        }
        if (($_POST['numpos'] == 0) || ($_POST['numres'] == "-1")) {
            $imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
            $imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
        } else {
            $imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
            $imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
        }

        $con = 1;
        echo "<table class='inicio' align='center'>
                            <tr>
                                <td colspan='3' class='titulos'>.: Resultados Busqueda:</td>
                                <td class='submenu'>
                                    <select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
                                        <option value='10'";
        if ($_POST['renumres'] == '10') {
            echo "selected";
        }
        echo ">10</option>
                                        <option value='20'";
        if ($_POST['renumres'] == '20') {
            echo "selected";
        }
        echo ">20</option>
                                        <option value='30'";
        if ($_POST['renumres'] == '30') {
            echo "selected";
        }
        echo ">30</option>
                                        <option value='50'";
        if ($_POST['renumres'] == '50') {
            echo "selected";
        }
        echo ">50</option>
                                        <option value='100'";
        if ($_POST['renumres'] == '100') {
            echo "selected";
        }
        echo ">100</option>
                                        <option value='-1'";
        if ($_POST['renumres'] == '-1') {
            echo "selected";
        }
        echo ">Todos</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td colspan='3'>Concepto Contable Causacion Ingresos Encontrados: $ntr</td>
                            </tr>
                            <tr>
                                <td width='150' class='titulos2'>Fecha</td>
                                <td width='5%' class='titulos2'>Codigo</td>
                                <td class='titulos2'>Nombre</td>
                                <td class='titulos2' width='5%'>Editar</td>
                            </tr>";
        $con = 1;
        $iter = 'saludo1a';
        $iter2 = 'saludo2';
        $filas = 1;
        while ($row = mysql_fetch_row($resp)) {
            $sq = "select fechainicial from conceptoscontables_det where codigo='$row[0]' and modulo='$row[2]' and tipo='$row[3]'";
            $rs = mysql_query($sq, $linkbd);
            $rw = mysql_fetch_row($rs);
            if ($gidcta != "") {
                if ($gidcta == $row[0]) {
                    $estilo = 'background-color: yellow;';
                } else {
                    $estilo = "";
                }
            } else {
                $estilo = "";
            }
            $idcta = "'" . $row[0] . "'";
            $numfil = "'" . $filas . "'";
            $filtro = "'" . $_POST['nombre'] . "'";
            echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#36c689';\"
                            onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='text-transform:uppercase; $estilo' >
                                    <td>$rw[0]</td>
                                    <td>" . strtoupper($row[0]) . "</td>
                                    <td>" . strtoupper($row[1]) . "</td>";
            echo "<td style='text-align:center;'>
                                            <a onClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='cursor:pointer;'>
                                                <img src='imagenes/b_edit.png' style='width:18px' title='Editar'>
                                            </a>
                                        </td>
                                    </tr>";
            $con += 1;
            $aux = $iter;
            $iter = $iter2;
            $iter2 = $aux;
            $filas++;
        }
        echo "</table>";
        echo "<table class='inicio'>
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
        echo "&nbsp;&nbsp;<a href='#'>$imagenforward</a>
                                                &nbsp;<a href='#'>$imagensforward</a>
                                        </td>
                                    </tr>
                                </table>";
        ?>
    </div>
    </form>
    </td>
    </tr>
    </table>
    </div>
    </div>
</body>

</html>