<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>IDEAL 10 - Servicios P&uacute;blicos</title>
    <script>
        //**************FUNCIONES*********
        function despliegamodal2(_valor, _pag) {
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventana2').src = "";
            } else if (_pag == "1") {
                document.getElementById('ventana2').src = "serv-tipocomp.php";
            } else {
                document.getElementById('ventana2').src = "serv-tipocomp.php";
            }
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

                    case "5":
                        document.getElementById('ventanam').src = "serv-tipocomp.php";
                        break;
                }
            }
        }

        function funcionmensaje() {}

        function respuestaconsulta(pregunta) {
            switch (pregunta) {
                case "1":
                    document.form2.oculto.value = "2";
                    document.form2.submit();
                    break;
            }
        }

        //************* guardar ************
        function guardar() {
            var validacion00 = document.getElementById('numero').value;
            var validacion01 = document.getElementById('nombre').value;

            if ((validacion00.trim() != '') && (validacion01.trim() != '')) {
                despliegamodalm('visible', '4', 'Esta Seguro de Modificar la Informaci�n del Tipo de Movimiento', '1');
            } else {
                despliegamodalm('visible', '2', 'Faltan Datos para Completar el Registro');
            }
        }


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

        function clasifica(formulario) {
            document.form2.submit();
        }

        function agregardetalle() {
            if (document.form2.cuenta.value != "" && document.form2.cc.value != "") {
                document.form2.agregadet.value = 1;
                document.form2.oculto.value = 9;
                document.form2.submit();
            } else {
                alert("Falta informacion para poder Agregar");
            }
        }

        function eliminar(variable) {
            if (confirm("Esta Seguro de Eliminar")) {
                document.form2.oculto.value = 9;
                document.form2.elimina.value = variable;
                //eli=document.getElementById(elimina);
                vvend = document.getElementById('elimina');
                //eli.value=elimina;
                vvend.value = variable;
                document.form2.submit();
            }
        }

        function buscacta(e) {
            if (document.form2.cuenta.value != "") {
                document.form2.bc.value = '1';
                document.form2.oculto.value = 9;
                document.form2.submit();
            }
        }

        function buscacc(e) {
            if (document.form2.cc.value != "") {
                document.form2.bcc.value = '1';
                document.form2.submit();
            }
        }

        function validar() {
            document.form2.oculto.value = 9;
            document.form2.submit();
        }

        function rever() {
            document.form2.nomrev.value = document.form2.nombre.value;
        }
    </script>

    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <script>
        function iratras(scrtop, numpag, limreg, filtro) {
            var codmov = document.getElementById('codmov').value;
            var codtm = document.getElementById('codtm').value;
            var idcta = codtm + codmov;
            location.href = "serv-buscaTipoMovimiento.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
        }
    </script>
    <?php titlepag(); ?>
</head>

<body>

    <span id="todastablas2"></span>

    <?php
    $numpag = $_GET['numpag'];
    $limreg = $_GET['limreg'];
    $scrtop = 26 * $totreg;
    ?>

    <table>
        <tr>
            <script>
                barra_imagenes("serv");
            </script><?php cuadro_titulos(); ?>
        </tr>
        <tr><?php menu_desplegable("serv"); ?></tr>
    </table>
        <div class="bg-white group-btn p-1">
            <button type="button" onclick="location.href='serv-tipoMovimiento.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Guardar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='serv-buscaTipoMovimiento.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                </svg>
            </button>
            <button type="button" onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="iratras(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atr&aacute;s</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>

    <?php
    $_POST['codtm'] = $_GET['tm'];
    $_POST['codmov'] = $_GET['codigo'];
    ?>

    <?php
    if ($_POST['oculto'] == 0) {
        $linkbd = conectar_v7();

        if ($_GET['tm'] > 2)
            $vartm = $_GET['tm'] - 2;
        else
            $vartm = $_GET['tm'];

        $sqlr = "SELECT * FROM srvtipo_Movimiento WHERE srvtipo_Movimiento.codigo='$_GET[codigo]' AND tipo_movimiento='$vartm'";

        $res = mysqli_query($linkbd, $sqlr);

        while ($row = mysqli_fetch_row($res)) {
            $_POST['tipo_movimiento'] = $row[1];
            $_POST['nombre'] = $row[2];
            $_POST['numero'] = $row[0];
            $_POST['tmov'] = $row[1];
            $_POST['nomrev'] = $row[2];
            $_POST['numrev'] = $row[0];
            $_POST['tipocomp'] = $row[4];
            $_POST['requiereActo'] = $row[5];
        }

        $sqlrTipoComp = "SELECT nombre FROM tipo_comprobante WHERE codigo = '$_POST[tipocomp]'";

        $resTipoComp = mysqli_query($linkbd, $sqlrTipoComp);

        $rowTipoComp = mysqli_fetch_row($resTipoComp);

        $_POST['ntipocomp'] = $rowTipoComp[0];
    } else {
        $linkbd = conectar_v7();

        $sqlr = "SELECT * FROM srvtipo_Movimiento WHERE srvtipo_Movimiento.codigo='$_POST[numero]' AND tipo_movimiento='$_POST[tmov]' ";

        $res = mysqli_query($linkbd, $sqlr);

        while ($row = mysqli_fetch_row($res)) {
            $_POST['tipo_movimiento'] = $row[1];
            $_POST['numero'] = $row[0];
            $_POST['numrev'] = $row[0];
        }
    }

    ?>

    <div id="bgventanamodalm" class="bgventanamodalm">
        <div id="ventanamodalm" class="ventanamodalm">
            <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
            </IFRAME>
        </div>
    </div>

    <form name="form2" method="post" action="">

        <table class="inicio" align="center">
            <tr>
                <td class="titulos" colspan="10">.: Editar Tipo Movimiento</td>
                <td width="61" class="cerrar"><a href="serv-principal.php">Cerrar</a></td>
            </tr>

            <tr>
                <td class="saludo1" style="width:10%">Tipo Mov:</td>
                <td style="width:8%">
                    <select name="tipo_movimiento" style="width:90%" onChange="validar()">
                        <option value="1" <?php if ($_POST['tipo_movimiento'] == '1') echo "SELECTED"; ?>>1 - Entrada</option>
                        <option value="2" <?php if ($_POST['tipo_movimiento'] == '2') echo "SELECTED"; ?>>2 - Salida</option>
                    </select>

                    <input type="hidden" value="" id="oculto" name="oculto"> <input type="hidden" value="<?php echo $_POST['tmov'] ?>" name="tmov">
                </td>
                <td class="saludo1" style="width:10%">Codigo Tipo Mov.:</td>
                <td valign="middle" style="width:8%">
                    <input type="text" id="codtipomov" name="codtipomov" style="width:90%" value="<?php if ($_POST['tipo_movimiento'] == "") echo 1;
                                                                                                    else echo $_POST['tipo_movimiento']; ?>" readonly=readonly><input type="hidden" id="codtm" name="codtm" value="<?php echo $_POST['codtm'] ?>"><input type="hidden" id="codmov" name="codmov" value="<?php echo $_POST['codmov'] ?>">
                </td>
                <td class="saludo1" style="width:10%">Nombre:</td>
                <td valign="middle" style="width:40%">
                    <input type="text" id="nombre" name="nombre" style="width:90%" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['nombre'] ?>" onClick="document.getElementById('acuerdo').focus();document.getElementById('acuerdo').select();" onKeyDown="rever()" onChange="rever()">
                </td>
                <td class="saludo1" style="width:8%">Requiere Acto:</td>
                <td style="width:30%">
                    <select name="requiereActo" id="requiereActo" onKeyUp="return tabular(event,this)" onChange="validar()">
                        <option value="1" <?php if ($_POST['requiereActo'] == '1') echo "SELECTED"; ?>>NO</option>
                        <option value="2" <?php if ($_POST['requiereActo'] == '2') echo "SELECTED"; ?>>SI</option>
                    </select>
                </td>
            </tr>

            <tr>
                <td class="saludo1">Codigo:</td>
                <td valign="middle" style="width:10%">
                    <input type="text" id="numero" name="numero" style="width:90%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['numero'] ?>" onClick="document.getElementById('numero').focus();document.getElementById('numero').select();" readonly>
                </td>
                <td class="saludo1">Codigo Tipo Mov.:</td>
                <td valign="middle"><input type="text" id="codtipomov" name="codtipomov" style="width:90%" value="<?php if ($_POST['tipo_movimiento'] == "") echo 3;
                                                                                                                    else echo $_POST['tipo_movimiento'] + 2; ?>" readonly=readonly></td>
                <td class="saludo1">Codigo Reversi&oacute;n:</td>
                <td valign="middle" style="width:10%"><input type="text" id="numrev" name="numrev" value="<?php echo $_POST['numrev'] ?>" style="width:90%" readonly=readonly></td>
            </tr>

            <tr>
                <td class="saludo1">Tipo Comprobnte:</td>
                <td>
                    <input type="text" id="tipocomp" name="tipocomp" style="width:70%" value="<?php echo $_POST['tipocomp'] ?>">
                    <img class='icobut' src='imagenes/find02.png' title='Listado de Articulos' onClick="despliegamodal2('visible','1');" />
                </td>
                <td valign="middle" colspan="2">
                    <input type="text" id="ntipocomp" name="ntipocomp" style="width:100%" value="<?php echo $_POST['ntipocomp'] ?>" readonly=readonly>
                </td>
                <td class="saludo1">Nombre Reversi&oacute;n:</td>
                <td valign="middle">
                    <input type="text" id="nomrev" name="nomrev" style="width:90%" value="<?php echo $_POST['nomrev'] ?>" readonly=readonly>
                </td>
            </tr>
        </table>

        <div id="bgventanamodal2">
            <div id="ventanamodal2">
                <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
                </IFRAME>
            </div>
        </div>
    </form>
    <?php
    //********** GUARDAR EL COMPROBANTE ***********
    if ($_POST['oculto'] == '2') {
        //rutina de guardado cabecera
        $linkbd = conectar_v7();

        $sqlr = "UPDATE srvtipo_Movimiento SET nombre='$_POST[nombre]', tipo_comp='$_POST[tipocomp]', requiereacto='$_POST[requiereActo]' WHERE codigo='$_POST[numero]' AND tipo_movimiento='$_POST[tipo_movimiento]'";

        if (!mysqli_query($linkbd, $sqlr)) {
            echo "<script>despliegamodalm('visible','2','Error no se almaceno');</script>";
        } else {
            $sqlr = "UPDATE srvtipo_Movimiento SET nombre='$_POST[nombre]' WHERE codigo='$_POST[numero]' AND tipo_movimiento='" . ($_POST['tipo_movimiento'] + 2) . "'";

            if (!mysqli_query($linkbd, $sqlr)) {
                echo "<script>despliegamodalm('visible','2','Error no se almaceno');</script>";
            } else {
                echo "<script>despliegamodalm('visible','3','Se ha modificado con Exito');</script>";
            }
        }
        //**** crear el detalle del concepto		
    }
    ?>
    </td>
    </tr>
    </table>
</body>

</html>