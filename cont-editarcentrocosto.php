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

$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";

?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 SAS - Parametrización</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
    <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">

    <link href="css/style.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
    <script type="text/javascript" src="node_modules/jquery.alphanum/jquery.alphanum.js"></script>
    <script>
        function guardar() {
            var validacion01 = document.getElementById('nombre').value;
            if (validacion01.trim() != '') {
                despliegamodalm('visible', '4', 'Esta Seguro de Modificar', '1');
            } else {
                despliegamodalm('visible', '2', 'Falta informacion para modificar el Centro Costo');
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

        function funcionmensaje() {}

        function respuestaconsulta(pregunta) {
            switch (pregunta) {
                case "1":
                    document.getElementById('oculto').value = '2';
                    document.form2.submit();
                    break;
            }
        }

        function adelante(scrtop, numpag, limreg, filtro, next) {
            location.href = "cont-editarcentrocosto.php?idtipocom=" + next + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
        }

        function atrasc(scrtop, numpag, limreg, filtro, prev) {
            location.href = "cont-editarcentrocosto.php?idtipocom=" + prev + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
        }

        function iratras(scrtop, numpag, limreg, filtro) {
            var idcta = document.getElementById('codigo').value;
            location.href = "cont-buscacentrocosto.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
        }

        function despliegamodal2(_valor) {
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventana2').src = "";
                document.form2.submit();
            } else {
                document.getElementById('ventana2').src = "ventana-cuentaspatrimonio.php";
            }
        }
    </script>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>

    <span id="todastablas2"></span>
    <?php
    $numpag = $_GET['numpag'];
    $limreg = $_GET['limreg'];
    $scrtop = 26 * (int) $totreg;
    ?>
    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex"><button type="button" onclick="location.href='cont-centrocostos.php'"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nuevo</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
            </svg>
        </button>
        <button type="button" onclick="guardar();"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Guardar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z">
                </path>
            </svg>
        </button>
        <button type="button" onclick="location.href='cont-buscacentrocosto.php'"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Buscar</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z">
                </path>
            </svg>
        </button>
        <button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span class="group-hover:text-white">Agenda</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z">
                </path>
            </svg>
        </button>
        <button type="button" onclick="window.open('cont-principal');"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                </path>
            </svg>
        </button>
        <button type="button" onclick="mypop=window.open('/financiero/cont-editarcentrocosto.php','','');mypop.focus();"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span class="group-hover:text-white">Duplicar pantalla</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z">
                </path>
            </svg>
        </button><button type="button" onclick="iratras(26, 1, 10, '')"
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
    <div id="bgventanamodalm" class="bgventanamodalm">
        <div id="ventanamodalm" class="ventanamodalm">
            <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0
                style=" width:700px; height:130px; top:200; overflow:hidden;">
            </IFRAME>
        </div>
    </div>
    <form name="form2" method="post" action="">
        <?php
        unset($numcc);
        $concc = 0;
        $indicc = '';
        $sqlx = "SELECT id_cc FROM centrocosto ORDER BY id_cc ASC";
        $resx = mysqli_query($linkbd, $sqlx);
        while ($rowx = $resx instanceof \mysqli_result ? mysqli_fetch_row($resx) : null) {
            $numcc[] = $rowx[0];
            if ($rowx[0] == $_GET['idtipocom']) {
                $indicc = $concc;
            }
            $concc++;
        }
        $concc--;
        if (((int)$indicc - 1) >= 0) {
            $mincc = (int)$indicc - 1;
        } else {
            $mincc = $indicc;
        }
        if (((int)$indicc + 1) <= $concc) {
            $maxcc = (int)$indicc + 1;
        } else {
            $maxcc = $indicc;
        }
        if (!$_POST['oculto']) {
            $sqlr = "Select * from centrocosto where id_cc='" . $_GET['idtipocom'] . "'";
            $res = mysqli_query($linkbd, $sqlr);
            while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                $_POST['idcomp'] = $row[0];
                $_POST['nombre'] = $row[1];
                $_POST['estado'] = $row[2];
                $_POST['tipo'] = $row[3];
                $_POST['codigo'] = $row[0];
                if ($row[4] != '') {
                    $_POST['cuenta'] = $row[4];
                    $_POST['ncuenta'] = buscacuenta($row[4]);
                } else {
                    $_POST['cuenta'] = $_POST['ncuenta'] = '';
                }
            }
        }
        //NEXT
        $sqln = "select * from centrocosto where id_cc > '" . $_POST['idcomp'] . "' ORDER BY id_cc ASC LIMIT 1";
        $resn = mysqli_query($linkbd, $sqln);
        $row = $resn instanceof \mysqli_result ? mysqli_fetch_row($resn) : null;
        $next = $row[0];
        //PREV
        $sqlp = "select *from centrocosto where id_cc < '" . $_POST['idcomp'] . "' ORDER BY id_cc DESC LIMIT 1";
        $resp = mysqli_query($linkbd, $sqlp);
        $row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
        $prev = $row[0];
        ?>
        <table class="inicio ancho" align="center">
            <tr>
                <td class="titulos" colspan="7">.: Editar Centro Costo</td>
                <td class="cerrar" style="width:7%" onClick="location.href='cont-principal.php'">Cerrar</td>
            </tr>
            <tr>
                <td class="saludo1" style="width:8%;">.: C&oacute;digo:</td>
                <td style="width:13%;">
                    <a onClick="atrasc(<?php echo "'$scrtop', '$numpag', '$limreg', '$filtro', '" . $numcc[$mincc] . "'" ?>)"
                        style="cursor:pointer;"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
                    <input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo'] ?>"
                        style="width:50%;" maxlength="2" readonly />
                    <a onClick="adelante(<?php echo "'$scrtop', '$numpag', '$limreg', '$filtro', '" . $numcc[$maxcc] . "'" ?>)"
                        style="cursor:pointer;"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
                    <input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
                    <input type="hidden" value="<?php echo is_object($linkbd) ? null : $_POST[$linkbd] ?>" name="codrec" id="codrec">
                </td>
                <td class="saludo1" style="width:15%;">.: Nombre Centro Costo:</td>
                <td colspan="4"><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre'] ?>"
                        style="width:100%;" onKeyUp="return tabular(event,this)" /></td>
            </tr>
            <tr>
                <td class="saludo1">.: Tipo:</td>
                <td>
                    <select name="tipo" id="tipo" style="width:98%;">
                        <option value="S" <?php if ($_POST['tipo'] == 'S')
                                                echo "selected" ?>>Entidad</option>
                        <option value="N" <?php if ($_POST['tipo'] == 'N')
                                                echo "selected" ?>>Externo</option>
                    </select>
                </td>
                <td class="saludo1">.: Cuenta Patrimonio:</td>
                <td style="width:15%"><input class="colordobleclik" name="cuenta" id="cuenta" type="text"
                        value="<?php echo $_POST['cuenta'] ?>" onKeyUp="return tabular(event,this) " style="width:100%;"
                        onChange="buscacta(event)" ondblClick="despliegamodal2('visible');" autocomplete="off"></td>
                <td style="width:30%"><input name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>"
                        style="width:100%" readonly></td>
                <td class="saludo1" style="width:8%;">Activo:</td>
                <td>
                    <select name="estado" id="estado" style="width:100%;">
                        <option value="S" <?php if ($_POST['estado'] == 'S')
                                                echo "selected" ?>>SI</option>
                        <option value="N" <?php if ($_POST['estado'] == 'N')
                                                echo "selected" ?>>NO</option>
                    </select>
                </td>
            </tr>
        </table>
        <input type="hidden" name="oculto" id="oculto" value="1">
        <input type="hidden" name="idcomp" id="idcomp" value="<?php echo $_POST['idcomp'] ?>">
        <?php
        if ($_POST['oculto'] == "2") {
            $sqlr = "UPDATE centrocosto SET nombre = '" . $_POST['nombre'] . "', estado = '" . $_POST['estado'] . "', entidad = '" . $_POST['tipo'] . "', cuenta_patrimonio = '" . $_POST['cuenta'] . "' WHERE id_cc = '" . $_POST['idcomp'] . "'";
            if (!mysqli_query($linkbd, $sqlr)) {
                echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la petición');</script>";
            } else {
                echo "<script>despliegamodalm('visible','3','Se ha modificado con Exito el centro de costo');</script>";
            }
        }
        ?>
        <script type="text/javascript">
            $('#nombre').alphanum({
                allow: ''
            });
        </script>
        <script
            type="text/javascript">
            $('#codigo').numeric({
                allowThouSep: false,
                allowDecSep: false,
                allowMinus: false,
                maxDigits: 2
            });
        </script>
    </form>
    <div id="bgventanamodal2">
        <div id="ventanamodal2">
            <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0
                style="left:500px; width:900px; height:500px; top:200;">
            </IFRAME>
        </div>
    </div>
    </div>
    </div>
</body>

</html>