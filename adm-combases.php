<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
titlepag();
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <meta http-equiv="expira" content="no-cache">
    <title>IDEAL 10 - Administración</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
    <script type="text/javascript" src="node_modules/jquery.alphanum/jquery.alphanum.js"></script>
    <script type="text/javascript" src="css/cssrefresh.js"></script>
    <script>
        function comparar() {
            if (document.getElementById('base1').value != "" && document.getElementById('base2').value != "") {
                document.getElementById('oculto').value = "2";
                document.form2.submit();
            }
        }
    </script>
    <?php

    $lista_bd = mysql_list_dbs($linkbd);
    $xx = 0;
    while ($fbases = mysql_fetch_object($lista_bd)) {
        $bases[$xx] = $fbases->Database;
        $xx++;
    }
    ?>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'adm']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'adm']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Guardar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                </svg>
            </button>
            <button type="button" onClick="comparar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('adm-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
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
    <form name="form2" method="post" action="">
        <?php
        if ($_POST['oculto'] == "") {
            $_POST['tabgroup1'] = 1;
        }
        switch ($_POST['tabgroup1']) {
            case 1:
                $check1 = 'checked';
                break;
            case 2:
                $check2 = 'checked';
                break;
        }
        ?>
        <div class="tabsmeci" style="height:76.5%; width:99.6%">
            <div class="tab">
                <input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
                <label for="tab-1">Bases de Datos</label>
                <div class="content" style="overflow:hidden;">
                    <!--Primera Base de Datos-->
                    <div class="subpantallap" style="height:98%; width:49%; overflow:hidden; float: left;">
                        <table class="inicio">
                            <tr>
                                <td class="titulos" style="width:4cm;">Seleccionar Base 1:</td>
                                <td>
                                    <select name="base1" id="base1" onChange="document.form2.submit();" style='text-transform:uppercase'>
                                        <option value="">Sel..</option>
                                        <?php
                                        $xb1 = count($bases);
                                        for ($x = 0; $x < $xb1; $x++) {
                                            if ($bases[$x] == $_POST['base1']) {
                                                echo "<option value='$bases[$x]' SELECTED>- $bases[$x]</option>";
                                            } else {
                                                echo "<option value='$bases[$x]'>- $bases[$x]</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                </td>
                            </tr>
                        </table>
                        <div class="subpantallap" style="height:92%; width:99%; overflow-x:hidden; margin-left:3">
                            <table class="inicio">
                                <tr class='titulos2' style='text-align:center;'>
                                    <td>Tablas</td>
                                    <td>Campos</td>
                                    <td>Estado</td>
                                </tr>
                                <?php

                                if ($_POST['base1'] != "") {
                                    $sqlr = "SHOW TABLES FROM $_POST[base1]";
                                    $resp = mysql_query($sqlr, $linkbd);
                                    $iter = 'zebra1';
                                    $iter2 = 'zebra2';
                                    while ($fila = mysql_fetch_row($resp)) {
                                        $sqlr2 = "SHOW COLUMNS FROM $_POST[base1].$fila[0]";
                                        $resp2 = mysql_query($sqlr2, $linkbd);
                                        $numcam = mysql_num_rows($resp2);
                                        if ($_POST['base2'] != "") {
                                            $sqlr3 = "SHOW TABLES FROM $_POST[base2] LIKE '$fila[0]'";
                                            $result = mysql_query($sqlr3, $linkbd);
                                            $existe = mysql_num_rows($result);
                                            if (mysql_num_rows($result) != 0) {
                                                $sqlr4 = "SHOW COLUMNS FROM $_POST[base2].$fila[0]";
                                                $resp4 = mysql_query($sqlr4, $linkbd);
                                                $numcam2 = mysql_num_rows($resp4);
                                                if ($numcam == $numcam2) {
                                                    $desc1a = "";
                                                    $desc1b = "";
                                                    $desc1c = "";
                                                    $desc1d = "";
                                                    $desc1e = "";
                                                    $desc2a = "";
                                                    $desc2b = "";
                                                    $desc2c = "";
                                                    $desc2d = "";
                                                    $desc2e = "";
                                                    $sqlrf = "SHOW FULL FIELDS FROM $_POST[base1].$fila[0]";
                                                    $respf = mysql_query($sqlrf, $linkbd);
                                                    while ($rcampos = mysql_fetch_row($respf)) {
                                                        $desc1a = "$desc1a $rcampos[0]<br>";
                                                        $desc1b = "$desc1b $rcampos[1]<br>";
                                                        $desc1c = "$desc1c $rcampos[3]<br>";
                                                        $desc1d = "$desc1d $rcampos[4]<br>";
                                                        $desc1e = "$desc1e " . substr($rcampos[6], 0, 4) . "<br>";
                                                    }
                                                    $sqlrf = "SHOW FULL FIELDS FROM $_POST[base2].$fila[0]";
                                                    $respf = mysql_query($sqlrf, $linkbd);
                                                    while ($rcampos = mysql_fetch_row($respf)) {
                                                        $desc2a = "$desc2a $rcampos[0]<br>";
                                                        $desc2b = "$desc2b $rcampos[1]<br>";
                                                        $desc2c = "$desc2c $rcampos[3]<br>";
                                                        $desc2d = "$desc2d $rcampos[4]<br>";
                                                        $desc2e = "$desc2e " . substr($rcampos[6], 0, 4) . "<br>";
                                                    }
                                                    if ($desc1a == $desc2a && $desc1b == $desc2b && $desc1c == $desc2c && $desc1d == $desc2d && $desc1e == $desc2e) {
                                                        $existe = "<img src='imagenes/sema_verdeON.jpg' style='width:20px;'/>";
                                                    } else {
                                                        $camposdifb1[] = "$fila[0]";
                                                        $existe = "<img src='imagenes/sema_azulON.jpg' style='width:20px;' title='Campos Diferentes'/>";
                                                    }
                                                } else {
                                                    if ($numcam == '' || $numcam2 == '') {
                                                        $existe = "<img src='imagenes/sema_amarilloON.jpg' style='width:20px;' title='Error Archivo .MYD'/>";
                                                    } else {
                                                        $camposdifb1[] = "$fila[0]";
                                                        $existe = "<img src='imagenes/sema_azulON.jpg' style='width:20px;' title='Campos Diferentes'/>";
                                                    }
                                                }
                                            } else {
                                                $existe = "<img src='imagenes/sema_rojoON.jpg' style='width:20px;' title='No existe en: $_POST[base2]'/>";
                                            }
                                        } else {
                                            $existe = "<img src='imagenes/sema_amarilloOFF.jpg' style='width:20px;'/>";
                                        }
                                        echo "
                                                <tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
                    onMouseOut=\"this.style.backgroundColor=anterior\">
                                                    <td>- $fila[0]</td>
                                                    <td>$numcam</td>
                                                    <td style='text-align:center;'>$existe</td>
                                                </tr>";
                                        $aux = $iter;
                                        $iter = $iter2;
                                        $iter2 = $aux;
                                    }
                                }
                                ?>
                            </table>
                        </div>
                    </div>
                    <!--Segunda Base de Datos-->
                    <div class="subpantallap" style="height:98%; width:49%; overflow:hidden; float: left; margin-left:15; margin-bottom:10">
                        <table class="inicio">
                            <tr>
                                <td class="titulos" style="width:4cm;">Seleccionar Base 2:</td>
                                <td>
                                    <select name="base2" id="base2" onChange="document.form2.submit();" style='text-transform:uppercase'>
                                        <option value="">Sel..</option>
                                        <?php
                                        $xb1 = count($bases);
                                        for ($x = 0; $x < $xb1; $x++) {
                                            if ($bases[$x] == $_POST['base2']) {
                                                echo "<option value='$bases[$x]' SELECTED>- $bases[$x]</option>";
                                            } else {
                                                echo "<option value='$bases[$x]'>- $bases[$x]</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                </td>
                            </tr>
                        </table>
                        <div class="subpantallap" style="height:92%; width:99%; overflow-x:hidden; margin-left:3">
                            <table class="inicio">
                                <tr class='titulos2'>
                                    <td>Tablas</td>
                                    <td>Campos</td>
                                    <td>Estado</td>
                                </tr>
                                <?php
                                if ($_POST['base2'] != "") {
                                    $sqlr = "SHOW TABLES FROM $_POST[base2]";
                                    $resp = mysql_query($sqlr, $linkbd);
                                    $iter = 'zebra1';
                                    $iter2 = 'zebra2';
                                    while ($fila = mysql_fetch_row($resp)) {
                                        $sqlr2 = "SHOW COLUMNS FROM $_POST[base2].$fila[0]";
                                        $resp2 = mysql_query($sqlr2, $linkbd);
                                        $numcam = mysql_num_rows($resp2);
                                        if ($_POST['base1'] != "") {
                                            $sqlr3 = "SHOW TABLES FROM $_POST[base1] LIKE '$fila[0]'";
                                            $result = mysql_query($sqlr3, $linkbd);
                                            if (mysql_num_rows($result) != 0) {
                                                $sqlr4 = "SHOW COLUMNS FROM $_POST[base1].$fila[0]";
                                                $resp4 = mysql_query($sqlr4, $linkbd);
                                                $numcam2 = mysql_num_rows($resp4);
                                                if ($numcam == $numcam2) {
                                                    $desc1a = "";
                                                    $desc1b = "";
                                                    $desc1c = "";
                                                    $desc1d = "";
                                                    $desc1e = "";
                                                    $desc2a = "";
                                                    $desc2b = "";
                                                    $desc2c = "";
                                                    $desc2d = "";
                                                    $desc2e = "";
                                                    $sqlrf = "SHOW FULL FIELDS FROM $_POST[base1].$fila[0]";
                                                    $respf = mysql_query($sqlrf, $linkbd);
                                                    while ($rcampos = mysql_fetch_row($respf)) {
                                                        $desc1a = "$desc1a $rcampos[0]<br>";
                                                        $desc1b = "$desc1b $rcampos[1]<br>";
                                                        $desc1c = "$desc1c $rcampos[3]<br>";
                                                        $desc1d = "$desc1d $rcampos[4]<br>";
                                                        $desc1e = "$desc1e " . substr($rcampos[6], 0, 4) . "<br>";
                                                    }
                                                    $sqlrf = "SHOW FULL FIELDS FROM $_POST[base2].$fila[0]";
                                                    $respf = mysql_query($sqlrf, $linkbd);
                                                    while ($rcampos = mysql_fetch_row($respf)) {
                                                        $desc2a = "$desc2a $rcampos[0]<br>";
                                                        $desc2b = "$desc2b $rcampos[1]<br>";
                                                        $desc2c = "$desc2c $rcampos[3]<br>";
                                                        $desc2d = "$desc2d $rcampos[4]<br>";
                                                        $desc2e = "$desc2e " . substr($rcampos[6], 0, 4) . "<br>";
                                                    }
                                                    if ($desc1a == $desc2a && $desc1b == $desc2b && $desc1c == $desc2c && $desc1d == $desc2d && $desc1e == $desc2e) {
                                                        $existe = "<img src='imagenes/sema_verdeON.jpg' style='width:20px;'/>";
                                                    } else {
                                                        $camposdifb1[] = "$fila[0]";
                                                        $existe = "<img src='imagenes/sema_azulON.jpg' style='width:20px;' title='Campos Diferentes'/>";
                                                    }
                                                } else {
                                                    if ($numcam == '' || $numcam2 == '') {
                                                        $existe = "<img src='imagenes/sema_amarilloON.jpg' style='width:20px;' title='Error Archivo .MYD'/>";
                                                    } else {
                                                        $existe = "<img src='imagenes/sema_azulON.jpg' style='width:20px;' title='Campos Diferentes'/>";
                                                    }
                                                }
                                            } else {
                                                $existe = "<img src='imagenes/sema_rojoON.jpg' style='width:20px;' title='No existe en: $_POST[base1]'/>";
                                            }
                                        } else {
                                            $existe = "<img src='imagenes/sema_amarilloOFF.jpg' style='width:20px;'/>";
                                        }
                                        echo "
                                                <tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
                    onMouseOut=\"this.style.backgroundColor=anterior\">
                                                    <td>- $fila[0]</td>
                                                    <td>$numcam</td>
                                                    <td>$existe</td>
                                                </tr>";
                                        $aux = $iter;
                                        $iter = $iter2;
                                        $iter2 = $aux;
                                    }
                                }
                                ?>
                            </table>
                        </div>
                    </div>
                    <input type="hidden" name="oculto" id="oculto" value="" />
                </div>
            </div>
            <div class="tab">
                <input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
                <label for="tab-2">Campos Inconsistentes</label>
                <div class="content" style="overflow:hidden;">
                    <!--Respuestas Comparaci�n-->
                    <div class="subpantallap" style="height:98%; width:99.5%; overflow-x:hidden; margin-left:3">
                        <table class="inicio">
                            <tr class="titulos">
                                <td colspan="6" style='text-align:center;text-transform:uppercase;'>Base 1: <?php echo $_POST['base1']; ?></td>
                                <td colspan="6" style='text-align:center;text-transform:uppercase;'>Base 2: <?php echo $_POST['base2']; ?></td>
                            </tr>
                            <tr class='titulos2' style='text-align:center;'>
                                <td rowspan="2">Tabla</td>
                                <td colspan="5">Campo</td>
                                <td rowspan="2">Tabla</td>
                                <td colspan="5">Campo</td>
                            </tr>
                            <tr class='titulos2' style='text-align:center;'>
                                <td>Nombre</td>
                                <td>Tipo</td>
                                <td>Null</td>
                                <td>Key</td>
                                <td>Auto</td>
                                <td>Nombre</td>
                                <td>Tipo</td>
                                <td>Null</td>
                                <td>Key</td>
                                <td>Auto</td>
                            </tr>
                            <?php
                            if ($_POST['base1'] != "" && $_POST['base2'] != "") {
                                $ctad = count($camposdifb1);
                                $iter = 'zebra1';
                                $iter2 = 'zebra2';
                                for ($x = 0; $x < $ctad; $x++) {
                                    $sqlrf = "SHOW FULL FIELDS FROM $_POST[base1].$camposdifb1[$x]";
                                    $respf = mysql_query($sqlrf, $linkbd);
                                    $descampo1a = "";
                                    $descampo1b = "";
                                    $descampo1c = "";
                                    $descampo1d = "";
                                    $descampo1e = "";
                                    while ($rcampos = mysql_fetch_row($respf)) {
                                        $descampo1a = "$descampo1a $rcampos[0]<br>";
                                        $descampo1b = "$descampo1b $rcampos[1]<br>";
                                        $descampo1c = "$descampo1c $rcampos[3]<br>";
                                        $descampo1d = "$descampo1d $rcampos[4]<br>";
                                        $descampo1e = "$descampo1e " . substr($rcampos[6], 0, 4) . "<br>";
                                    }
                                    $sqlrf = "SHOW FULL FIELDS FROM $_POST[base2].$camposdifb1[$x]";
                                    $respf = mysql_query($sqlrf, $linkbd);
                                    $descampo2a = "";
                                    $descampo2b = "";
                                    $descampo2c = "";
                                    $descampo2d = "";
                                    $descampo2e = "";
                                    while ($rcampos = mysql_fetch_row($respf)) {
                                        $descampo2a = "$descampo2a $rcampos[0]<br>";
                                        $descampo2b = "$descampo2b $rcampos[1]<br>";
                                        $descampo2c = "$descampo2c $rcampos[3]<br>";
                                        $descampo2d = "$descampo2d $rcampos[4]<br>";
                                        $descampo2e = "$descampo2e " . substr($rcampos[6], 0, 4) . "<br>";
                                    }
                                    echo "
											<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
						onMouseOut=\"this.style.backgroundColor=anterior\">
												<td style='width:10%'>$camposdifb1[$x]</td>
												<td style='width:10%'>$descampo1a</td>
												<td style='width:12%'>$descampo1b</td>
												<td style='width:5%'>$descampo1c</td>
												<td style='width:5%'>$descampo1d</td>
												<td style='width:5%'>$descampo1e</td>
												<td style='width:10%'>$camposdifb1[$x]</td>
												<td style='width:10%'>$descampo2a</td>
												<td style='width:12%'>$descampo2b</td>
												<td style='width:5%'>$descampo2c</td>
												<td style='width:5%'>$descampo2d</td>
												<td >$descampo2e</td>
											</tr>";
                                    $aux = $iter;
                                    $iter = $iter2;
                                    $iter2 = $aux;
                                }
                            }
                            ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </form>
    </div>
    </div>
</body>

</html>