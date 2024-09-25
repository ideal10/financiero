<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require 'comun.inc';
require 'funciones.inc';

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

session_start();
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
    <title>:: IDEAL 10 - Contabilidad</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js"></script>
    <script type="text/javascript" src="css/funciones.js"></script>
    <script type="text/javascript" src="css/sweetalert.js"></script>
    <script type="text/javascript" src="css/sweetalert.min.js"></script>
    <script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
    <script type="text/javascript" src="JQuery/alphanum/jquery.alphanum.js"></script>
    <link href="css/sweetalert.css" rel="stylesheet" type="text/css" />
    <script>
        function validar(formulario) {
            document.getElementById('oculto').value = '7';
            document.form2.submit();
        }
        function validarR(formulario) {
            document.getElementById('bt').value = '1';
            document.form2.submit();
        }
        function guardar() {
            if (document.getElementById('persona').value != "-1") {
                if (document.getElementById('persona').value == "1") {
                    var validacion00 = document.getElementById('documento').value;
                    var validacion01 = document.getElementById('razonsocial').value;
                    var validacion02 = document.getElementById('direccion').value;
                    var validacion03 = document.getElementById("contribuyente");
                    var validacion04 = document.getElementById("proveedor");
                    var validacion05 = document.getElementById("empleado");
                    if (!validacion03.checked) { var valcheck01 = "0"; }
                    else { var valcheck01 = "1"; }
                    if (!validacion04.checked) { var valcheck02 = "0"; }
                    else { var valcheck02 = "1"; }
                    if (!validacion05.checked) { var valcheck03 = "0"; }
                    else { var valcheck03 = "1"; }
                    if ((validacion00.trim() != '') && (validacion01.trim() != '') && (validacion02.trim() != '') && (document.getElementById('mnpio').value != "-1") && ((valcheck01 == "1") || (valcheck02 == "1") || (valcheck03 == "1"))) { despliegamodalm('visible', '4', 'Esta Seguro de Modificar', '1'); }
                    else { despliegamodalm('visible', '2', 'Falta informacion para modificar el Tercero'); }
                }
                else {
                    var validacion00 = document.getElementById('documento').value;
                    var validacion01 = document.getElementById('apellido1').value;
                    var validacion06 = document.getElementById('nombre1').value;
                    var validacion02 = document.getElementById('direccion').value;
                    var validacion03 = document.getElementById("contribuyente");
                    var validacion04 = document.getElementById("proveedor");
                    var validacion05 = document.getElementById("empleado");
                    if (!validacion03.checked) { var valcheck01 = "0"; }
                    else { var valcheck01 = "1"; }
                    if (!validacion04.checked) { var valcheck02 = "0"; }
                    else { var valcheck02 = "1"; }
                    if (!validacion05.checked) { var valcheck03 = "0"; }
                    else { var valcheck03 = "1"; }
                    if ((validacion06.trim() != '') && (validacion00.trim() != '') && (validacion01.trim() != '') && (validacion02.trim() != '') && (document.getElementById('mnpio').value != "-1") && ((valcheck01 == "1") || (valcheck02 == "1") || (valcheck03 == "1"))) { despliegamodalm('visible', '4', 'Esta Seguro de Modificar', '1'); }
                    else { despliegamodalm('visible', '2', 'Falta informacion para modificar el Tercero'); }

                }
            }
            else { despliegamodalm('visible', '2', 'Falta informacion para modificar el Tercero'); }
        }
        function despliegamodalm(_valor, _tip, mensa, pregunta) {
            document.getElementById("bgventanamodalm").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventanam').src = "";
                if (document.getElementById('valfocus').value == "2") {
                    document.getElementById('valfocus').value = '1';
                    document.getElementById('documento').focus();
                    document.getElementById('documento').select();
                }
            }
            else {
                switch (_tip) {
                    case "1":
                        document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa; break;
                    case "2":
                        document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa; break;
                    case "3":
                        document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa; break;
                    case "4":
                        document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta; break;
                }
            }
        }
        function funcionmensaje() { }
        function respuestaconsulta(pregunta) {
            switch (pregunta) {
                case "1":
                    document.getElementById('oculto').value = '2';
                    document.form2.submit();
                    break;
                case "2":
                    document.getElementById('oculto').value = '3';
                    document.form2.submit();
                    break;
            }
        }
        function guardarEntidad() {
            if (document.getElementById('idEntidad').value != "") {
                despliegamodalm('visible', '4', 'Esta Seguro de Guardar Entidad Reciproca?', '2');
            }
            else {
                despliegamodalm('visible', '2', 'Falta escoger entidad reciproca');
            }
        }
    </script>
    <script>
        function adelante(scrtop, numpag, limreg, filtro, totreg, next) {
            document.getElementById('oculto').value = '1';
            document.getElementById('idtercero').value = next;
            if (document.getElementById('idEntidad')) {
                document.getElementById('idEntidad').value = '';
                document.getElementById('entidad').value = '';
            }
            var idcta = document.getElementById('idtercero').value;
            totreg++;
            document.form2.action = "cont-editaterceros.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&totreg=" + totreg + "&filtro=" + filtro;

            document.form2.submit();
        }

        function atrasc(scrtop, numpag, limreg, filtro, totreg, prev) {
            document.getElementById('oculto').value = '1';
            document.getElementById('idtercero').value = prev;
            if (document.getElementById('idEntidad')) {
                document.getElementById('idEntidad').value = '';
                document.getElementById('entidad').value = '';
            }

            var idcta = document.getElementById('idtercero').value;
            totreg--;
            document.form2.action = "cont-editaterceros.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&totreg=" + totreg + "&filtro=" + filtro;
            document.form2.submit();
        }

        function iratras(scrtop, numpag, limreg, filtro) {
            var idcta = document.getElementById('idtercero').value;
            location.href = "cont-buscaterceros.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
        }

        function despliegamodal2(_valor, _nomve) {
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventana2').src = "";
            }
            else {
                switch (_nomve) {
                    case "1": document.getElementById('ventana2').src = "entidadesReciprocas.php?objeto=idEntidad&nobjeto=entidad"; break;
                }
            }
        }
    </script>
</head>

<body>
    <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
    <span id="todastablas2"></span>
    <?php
    $numpag = $_GET['numpag'];
    $limreg = $_GET['limreg'];
    $scrtop = 26 * $totreg;
    ?>
    <table>
        <tr>
            <script>barra_imagenes("cont");</script><?php cuadro_titulos(); ?>
        </tr>
        <tr><?php menu_desplegable("cont"); ?></tr>
    </table>
    <div class="bg-white group-btn p-1"><button type="button" onclick="location.href='cont-terceros.php'"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nuevo</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
            </svg>
        </button><button type="button" onclick="guardar();"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Guardar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z">
                </path>
            </svg>
        </button><button type="button" onclick="location.href='cont-buscaterceros.php'"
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
        </button><button type="button" onclick="window.open('cont-principal');"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                </path>
            </svg>
        </button><button type="button"
            onclick="mypop=window.open('/financiero/cont-editaterceros.php','','');mypop.focus();"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span class="group-hover:text-white">Duplicar pantalla</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z">
                </path>
            </svg>
        </button><button type="button" onclick="iratras(78, 1, 10, '')"
            class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
            <span>Atras</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z">
                </path>
            </svg>
        </button></div>
    <div id="bgventanamodalm" class="bgventanamodalm">
        <div id="ventanamodalm" class="ventanamodalm">
            <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0
                style=" width:700px; height:130px; top:200; overflow:hidden;">
            </IFRAME>
        </div>
    </div>
    <form name="form2" method="post" action="">
        <?php
        if ($_GET['idter'] != "") {
            echo "<script>document.getElementById('codrec').value=$_GET[idter];</script>";
        }
        $sqlr = "select * from  terceros ORDER BY id_tercero DESC";
        $res = mysqli_query($linkbd, $sqlr);
        $r = mysqli_fetch_row($res);
        $_POST['maximo'] = $r[0];
        if ($_POST['oculto'] == "") {

            if ($_POST['codrec'] != "" || $_GET['idter'] != "") {
                if ($_POST['codrec'] != "") {
                    $sqlr = "select *from terceros where id_tercero='$_POST[codrec]'";
                } else {
                    $sqlr = "select *from terceros where id_tercero ='$_GET[idter]'";
                }
            } else {
                $sqlr = "select * from terceros ORDER BY id_tercero DESC";
            }
            $res = mysqli_query($linkbd, $sqlr);
            $row = mysqli_fetch_row($res);
            $_POST['idtercero'] = $row[0];
        }
        if (($_POST['oculto'] != "2") && ($_POST['oculto'] != "7")) {
            $sqlr = "select *from terceros where id_tercero=$_POST[idtercero]";
            $resp = mysqli_query($linkbd, $sqlr);
            $row = mysqli_fetch_row($resp);
            $_POST['idtercero'] = $row[0];
            $_POST['nombre1'] = $row[1];
            $_POST['nombre2'] = $row[2];
            $_POST['apellido1'] = $row[3];
            $_POST['apellido2'] = $row[4];
            $_POST['razonsocial'] = $row[5];
            $_POST['direccion'] = $row[6];
            $_POST['telefono'] = $row[7];
            $_POST['celular'] = $row[8];
            $_POST['email'] = $row[9];
            $_POST['web'] = $row[10];
            $_POST['tipodoc'] = $row[11];
            $_POST['documento'] = $row[12];
            $_POST['codver'] = $row[13];
            $_POST['dpto'] = $row[14];
            $_POST['mnpio'] = $row[15];
            $_POST['persona'] = $row[16];
            $_POST['regimen'] = $row[17];
            $_POST['contribuyente'] = $row[18];
            $_POST['proveedor'] = $row[19];
            $_POST['empleado'] = $row[20];
            $_POST['estado'] = $row[21];
        }
        //NEXT
        if ($_POST['apellido1'] != "") {
            $sqln = "select *from terceros where apellido1 > '$_POST[apellido1]' ORDER BY apellido1 ASC LIMIT 1";
            $resn = mysqli_query($linkbd, $sqln);
            $row = mysqli_fetch_row($resn);
            $next = $row[0];
        } else {
            $sqln = "select *from terceros where razonsocial > '$_POST[razonsocial]' ORDER BY razonsocial ASC LIMIT 1";
            $resn = mysqli_query($linkbd, $sqln);
            $row = mysqli_fetch_row($resn);
            $next = $row[0];
        }
        //PREV
        if ($_POST['apellido1'] != "") {
            $sqlp = "select *from terceros where apellido1 < '$_POST[apellido1]' ORDER BY  apellido1 DESC LIMIT 1";
            $resp = mysqli_query($linkbd, $sqlp);
            $row = mysqli_fetch_row($resp);
            $prev = $row[0];
        } else {
            $sqlp = "select *from terceros where razonsocial < '$_POST[razonsocial]' ORDER BY  razonsocial DESC LIMIT 1";
            $resp = mysqli_query($linkbd, $sqlp);
            $row = mysqli_fetch_row($resp);
            $prev = $row[0];
        }
        $sqlr = "SELECT id_entidad FROM entidadreciprocatercero WHERE tercero = '$_POST[documento]'";
        $resp = mysqli_query($linkbd, $sqlr);
        $row = mysqli_num_rows($resp);
        //echo $row;

        if (($_POST['persona'] == '1' && $_POST['bt']) || $row > 0) {
            $sqlrEntidadReciproca = "SELECT id_entidad, nombre FROM codigoscun WHERE nit='$_POST[documento]'";
            $respEntidadReciproca = mysqli_query($linkbd, $sqlrEntidadReciproca);
            $rowEntidadReciproca = mysqli_fetch_row($respEntidadReciproca);
            $_POST['idEntidad'] = $rowEntidadReciproca[0];
            $_POST['entidad'] = $rowEntidadReciproca[1];
        }
        ?>
        <table class="inicio">
            <tr>
                <td class="titulos" colspan="5">.: Editar Terceros</td>
                <td class="cerrar" style='width:7%'><a onClick="location.href='cont-principal.php'">&nbsp;Cerrar</a>
                </td>
            </tr>
            <tr>
                <td class="saludo1" style="width:3.5cm;">.: Tipo Persona:</td>
                <td style="width:30%;">
                    <select name="persona" id="persona" style="width:30%;" onChange="validar()">
                        <option value="-1">...</option>
                        <?php
                        $sqlr = "Select * from personas where estado='1'";
                        $resp = mysqli_query($linkbd, $sqlr);
                        while ($row = mysqli_fetch_row($resp)) {
                            if ($row[0] == $_POST['persona']) {
                                echo "<option value=$row[0] SELECTED>$row[1]</option>";
                            } else {
                                echo "<option value=$row[0]>$row[1]</option>";
                            }
                        }
                        ?>
                    </select>
                </td>
                <td class="saludo1" style="width:3.5cm;">.: Regimen:</td>
                <td style='width:30%'>
                    <select name="regimen" id="regimen" style="width:44%;">
                        <?php
                        $sqlr = "Select * from regimen where estado='1' order by id_regimen";
                        $resp = mysqli_query($linkbd, $sqlr);
                        while ($row = mysqli_fetch_row($resp)) {
                            if ("$row[0]" == $_POST['regimen']) {
                                echo "<option value='$row[0]' SELECTED>$row[1]</option>";
                            } else {
                                echo "<option value='$row[0]'>$row[1]</option>";
                            }
                        }
                        ?>
                    </select>
                </td>
                <td rowspan="10" colspan="2"
                    style="background:url(imagenes/useradd02.png); background-repeat:no-repeat; background-position:right; background-size: 80% 80%">
                </td>
            </tr>
            <tr>
                <td class="saludo1">.: Tipo Doc:</td>
                <td>
                    <select name="tipodoc" id="tipodoc" style="width:30%;">
                        <?php
                        $sqlr = "Select docindentidad.id_tipodocid,docindentidad.nombre from  docindentidad, documentopersona where docindentidad.estado='1' and documentopersona.persona=$_POST[persona] and documentopersona.tipodoc=docindentidad.id_tipodocid";
                        $resp = mysqli_query($linkbd, $sqlr);
                        while ($row = mysqli_fetch_row($resp)) {
                            if ($row[0] == $_POST['tipodoc']) {
                                echo "<option value=$row[0] SELECTED>$row[1]</option>";
                            } else {
                                echo "<option value=$row[0]>$row[1]</option>";
                            }
                        }
                        ?>
                    </select>
                </td>
                <td class="saludo1">.: Documento:</td>
                <td>
                    <a onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $totreg; ?>, <?php echo $prev; ?>)"
                        style='cursor:pointer;'><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
                    <input type="text" name="documento" id="documento" onBlur="validarR()"
                        onKeyUp="return tabular(event,this)" value="<?php echo $_POST['documento'] ?>" style="width:30%"
                        readonly />&nbsp;-&nbsp;<input type="text" name="codver" id="codver" size="1" maxlength="1"
                        value="<?php echo $_POST['codver'] ?>" readonly />
                    <a onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $totreg; ?>, <?php echo $next; ?>)"
                        style='cursor:pointer;'><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
                    <?php
                    if ($_POST['idEntidad'] != '') {
                        ?>
                        <label for="idEntidad">Reciproca:</label>
                        <input type="text" id="idEntidad" name="idEntidad" value="<?php echo $_POST['idEntidad'] ?>"
                            style="width:30%" readonly>
                        <?php
                    }
                    ?>
                    <input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
                    <input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
                </td>
            </tr>
            <tr>
                <td class="saludo1">.: Primer Apellido:</td>
                <td><input type="text" name="apellido1" id="apellido1" value="<?php echo $_POST['apellido1'] ?>"
                        style="width:98%;" onKeyUp="return tabular(event,this)" /></td>
                <td class="saludo1">.: Segundo Apellido:</td>
                <td><input type="text" name="apellido2" id="apellido2" value="<?php echo $_POST['apellido2'] ?>"
                        style="width:100%;" onKeyUp="return tabular(event,this)" /></td>
            </tr>
            <tr>
                <td class="saludo1">.: Primer Nombre:</td>
                <td><input type="text" name="nombre1" id="nombre1" value="<?php echo $_POST['nombre1'] ?>"
                        style="width:98%;" onKeyUp="return tabular(event,this)" /></td>
                <td class="saludo1">.: Segundo Nombre:</td>
                <td><input type="text" name="nombre2" id="nombre2" value="<?php echo $_POST['nombre2'] ?>"
                        style="width:100%;" onKeyUp="return tabular(event,this)" /></td>
            </tr>
            <?php
            if ($_POST['idEntidad'] != '') {
                ?>
                <tr>
                    <td class="saludo1">.: Entidad Reciproca:</td>
                    <td colspan="3">
                        <input type="text" id="entidad" name="entidad" value="<?php echo $_POST['entidad'] ?>"
                            style="width:100%;" readonly>
                    </td>

                </tr>
                <?php
            }
            ?>
            <tr>
                <td class="saludo1">.: Razon Social:</td>
                <td colspan="3"><input type="text" name="razonsocial" id="razonsocial"
                        value="<?php echo $_POST['razonsocial'] ?>" style="width:100%;"
                        onKeyUp="return tabular(event,this)"></td>
            </tr>
            <tr>
                <td class="saludo1">.: Direccion:</td>
                <td colspan="3"><input type="text" name="direccion" id="direccion"
                        value="<?php echo $_POST['direccion'] ?>" style="width:100%;"
                        onKeyUp="return tabular(event,this)" /></td>
            </tr>
            <tr>
                <td class="saludo1">.: Telefono:</td>
                <td><input type="text" name="telefono" id="telefono" value="<?php echo $_POST['telefono'] ?>"
                        style="width:98%;" onKeyUp="return tabular(event,this)" /></td>
                <td class="saludo1">.: Celular: </td>
                <td><input type="text" name="celular" id="celular" value="<?php echo $_POST['celular'] ?>"
                        style="width:100%;" onKeyUp="return tabular(event,this)" /></td>
            </tr>
            <tr>
                <td class="saludo1">.: E-mail:</td>
                <td><input type="text" name="email" id="email" value="<?php echo $_POST['email'] ?>" style="width:98%;"
                        onKeyUp="return tabular(event,this)" /></td>
                <td class="saludo1">.: Pagina Web:</td>
                <td><input type="text" name="web" id="web" value="<?php echo $_POST['web'] ?>" style="width:100%;"
                        onKeyUp="return tabular(event,this)" /></td>
            </tr>
            <tr>
                <td class="saludo1">:: Dpto : </td>
                <td>
                    <select name="dpto" id="dpto" onChange="validar()">
                        <option value="-1">:::: Seleccione Departamento :::</option>
                        <?php
                        $sqlr = "Select * from danedpto order by nombredpto";
                        $resp = mysqli_query($linkbd, $sqlr);
                        while ($row = mysqli_fetch_row($resp)) {
                            if ($row[1] == $_POST['dpto']) {
                                echo "<option value=$row[1] SELECTED>$row[2]</option>";
                            } else {
                                echo "<option value=$row[1]>$row[2]</option>";
                            }
                        }
                        ?>
                    </select>
                </td>
                <td class="saludo1">:: Municipio :</td>
                <td>
                    <select name="mnpio" id="mnpio">
                        <option value="-1">:::: Seleccione Municipio ::::</option>
                        <?php
                        $sqlr = "Select * from danemnpio where  danemnpio.danedpto='$_POST[dpto]' order by nom_mnpio";
                        $resp = mysqli_query($linkbd, $sqlr);
                        while ($row = mysqli_fetch_row($resp)) {
                            if ($row[2] == $_POST['mnpio']) {
                                echo "<option value=$row[2] SELECTED>$row[3]</option>";
                            }
                            echo "<option value=$row[2]>$row[3]</option>";
                        }
                        ?>
                    </select>
                </td>
            </tr>
            <tr style="height:22px;">
                <td class="saludo1">.: Tipo Tercero: </td>
                <td>
                    :: Contribuyente:&nbsp;<input type="checkbox" name="contribuyente" id="contribuyente"
                        class="defaultcheckbox" value="<?php echo $_POST['contribuyente']; ?>" <?php if (isset($_REQUEST['contribuyente'])) {
                               echo "checked";
                           } ?> />&nbsp;&nbsp;
                    :: Proveedor:&nbsp;<input type="checkbox" name="proveedor" id="proveedor" class="defaultcheckbox"
                        value="<?php echo $_POST['proveedor']; ?>" <?php if (isset($_REQUEST['proveedor'])) {
                               echo "checked";
                           } ?> />&nbsp;&nbsp;
                    :: Empleado:&nbsp;<input type="checkbox" name="empleado" id="empleado" class="defaultcheckbox"
                        value="<?php echo $_POST['empleado']; ?>" <?php if (isset($_REQUEST['empleado'])) {
                               echo "checked";
                           } ?> />
                </td>
                <td class="saludo1">:: Estado: </td>
                <td>
                    <select name="estado">
                        <option value="S" <?php if ($_POST['estado'] == 'S') {
                            echo "SELECTED";
                        } ?>>SI</option>
                        <option value="N" <?php if ($_POST['estado'] == 'N') {
                            echo "SELECTED";
                        } ?>>NO</option>
                    </select>
                </td>
            </tr>
        </table>
        <input name="oculto" id="oculto" type="hidden" value="1">
        <input name="idtercero" id="idtercero" type="hidden" value="<?php echo $_POST['idtercero']; ?>"> </td>
        <input type="hidden" name="bt" id="bt" value="0" />
        <?php
        if (($_POST['oculto'] == "") || ($_POST['oculto'] != "2") && ($_POST['oculto'] != "7")) {
            echo "
						<script>
							codigover();
							if(document.getElementById('contribuyente').value=='1'){document.getElementById('contribuyente').checked=true}
							if(document.getElementById('proveedor').value=='1'){document.getElementById('proveedor').checked=true}
							if(document.getElementById('empleado').value=='1'){document.getElementById('empleado').checked=true}
						</script>";
        }
        $valor = $_POST['persona'];
        switch ($valor) {
            case '1':
                echo "
						<script>
								document.form2.nombre1.disabled = true;
								document.form2.nombre1.value = '';
								document.form2.nombre2.disabled = true;
								document.form2.nombre2.value = '';
								document.form2.apellido1.disabled = true;
								document.form2.apellido1.value = '';
								document.form2.apellido2.disabled = true;
								document.form2.apellido2.value = '';
								document.form2.razonsocial.disabled = false;
								document.getElementById('nombre1').style.backgroundColor=668;
								document.getElementById('nombre2').style.backgroundColor=668;
								document.getElementById('apellido1').style.backgroundColor=668;
								document.getElementById('apellido2').style.backgroundColor=668;
							</script>";
                break;
            case '2':
                echo "
							<script>
								document.form2.nombre1.disabled = false;
								document.form2.nombre2.disabled = false;
								document.form2.apellido1.disabled = false;
								document.form2.apellido2.disabled = false;
								document.form2.razonsocial.disabled = true;
								document.form2.razonsocial.value = '';
								document.getElementById('razonsocial').style.backgroundColor=668;
							</script>";
                break;
            default:
        }
        if ($_POST['oculto'] == '2') {
            $sqlr = "UPDATE terceros SET nombre1='$_POST[nombre1]',nombre2='$_POST[nombre2]',apellido1='$_POST[apellido1]', apellido2='$_POST[apellido2]',razonsocial='$_POST[razonsocial]',direccion='$_POST[direccion]',telefono='$_POST[telefono]', celular='$_POST[celular]',email='$_POST[email]',web='$_POST[web]',tipodoc=$_POST[tipodoc],cedulanit='$_POST[documento]', codver='$_POST[codver]',depto='$_POST[dpto]',mnpio='$_POST[mnpio]',persona=$_POST[persona],regimen=$_POST[regimen],  contribuyente='$_POST[contribuyente]',proveedor='$_POST[proveedor]',empleado='$_POST[empleado]',estado='$_POST[estado]' WHERE id_tercero=$_POST[idtercero]";
            if (!mysqli_query($linkbd, $sqlr)) {
                echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la petici�n');</script>";
            } else {
                $sqlr = "DELETE FROM entidadreciprocatercero WHERE tercero = '$_POST[documento]'";
                mysqli_query($linkbd, $sqlr);

                $sqlrInsert = "INSERT INTO entidadreciprocatercero (id_entidad, tercero) VALUES ($_POST[idEntidad], $_POST[documento])";
                mysqli_query($linkbd, $sqlrInsert);
                echo "<script>despliegamodalm('visible','3','Se ha modificado con Exito');</script>";
            }
        }
        if ($_POST['idEntidad'] != '') {
            echo "<script>buscaNombreEntidad('idEntidad','entidad');</script>";
        }
        ?>
        <script type="text/javascript">$('#apellido1,#apellido2,#nombre1,#nombre2').alphanum({ allow: '' });</script>
        <script type="text/javascript">$('#razonsocial').alphanum({ allow: '&' });</script>
        <script type="text/javascript">$('#direccion').alphanum({ allow: '-' });</script>
        <script type="text/javascript">$('#email').alphanum({ allow: '@._-' });</script>
        <script type="text/javascript">$('#web').alphanum({ allow: ':._-/&@' });</script>
        <script
            type="text/javascript">$('#telefono,#celular').alphanum({ allow: '-', allowSpace: true, allowLatin: false });</script>
        <script
            type="text/javascript">$('#documento').numeric({ allowThouSep: false, allowDecSep: false, allowMinus: false });</script>
        <div id="bgventanamodal2">
            <div id="ventanamodal2">
                <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0
                    style="left:500px; width:900px; height:500px; top:200;">
                </IFRAME>
            </div>
        </div>
    </form>
</body>

</html>
