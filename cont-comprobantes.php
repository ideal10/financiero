<?php
use PhpOffice\PhpSpreadsheet\IOFactory;

header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require 'comun.inc';
require 'funciones.inc';
require "conversor.php";
require "funcionesSP.inc.php";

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
    <title>IDEAL 10 SAS - Contabilidad</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>

    <script>
        function agregardetalle() {
            valordeb = quitarpuntos(document.form2.vlrdeb.value)
            valorcred = quitarpuntos(document.form2.vlrcre.value)
            if ((document.form2.cuenta.value != "") && (document.form2.tercero.value != "") && (document.form2.cc.value != "") && (document.form2.detalle.value != "") && (valordeb > 0 || valorcred > 0)) {
                document.form2.agregadet.value = 1;
                document.form2.submit();
            } else {
                despliegamodalm('visible', '2', 'Falta informaci�n para poder Agregar');
            }
        }

        function eliminar(variable) {
            document.form2.elimina.value = variable;
            despliegamodalm('visible', '4', 'Esta Seguro de Eliminar', '3');
        }

        function validar() {
            document.form2.submit();
        }

        function guardar() {
            //valor=Math.round(Math.abs(parseFloat(document.form2.diferencia.value)));
            let valor1 = parseFloat(document.form2.diferencia.value);
            if (valor1 == '0') {
                var validacion01 = document.getElementById('concepto').value;
                if ((document.form2.fecha.value != '') && (document.form2.tipocomprobante.value != "") && (validacion01.trim() != '')) {
                    despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '2');
                } else {
                    despliegamodalm('visible', '2', "Falta informaci�n para poder guardar")
                }
            } else {
                var nomtitul = 'Comprobante descuadrado Diferencia: \"' + valor1 + '\"';
                despliegamodalm('visible', '2', nomtitul)
            }
        }

        function buscacta(e) {
            if (document.form2.cuenta.value != "") {
                document.form2.bc.value = '1';
                document.form2.submit();
            }
        }

        function buscacc(e) {
            if (document.form2.cc.value != "") {
                document.form2.bcc.value = '1';
                document.form2.submit();
            }
        }

        function buscater(e) {
            if (document.form2.tercero.value != "") {
                document.form2.bt.value = '1';
                document.form2.submit();
            }
        }

        function llamarventanacta(e) {
            tecla = (document.all) ? e.keyCode : e.which;
            if (tecla == 27) {
                mypop = window.open('cuentas-ventana.php', '', 'menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');
                mypop.focus();
            }
        }

        function llamarventanater(e) {
            tecla = (document.all) ? e.keyCode : e.which;
            if (tecla == 27) {
                mypop = window.open('terceros-ventana.php', '', 'menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');
                mypop.focus();
            }
        }

        function despliegamodal2(_valor, _nomve) {
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventana2').src = "";
            } else {
                switch (_nomve) {
                    case "1":
                        document.getElementById('ventana2').src = "terceros-ventana1.php";
                        break;
                    case "2":
                        document.getElementById('ventana2').src = "cuentas-ventana01.php";
                        break;
                    case "3":
                        document.getElementById('ventana2').src = "cc-ventana01.php";
                        break;
                }

            }
        }

        function despliegamodalm(_valor, _tip, mensa, pregunta) {
            document.getElementById("bgventanamodalm").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventanam').src = "";
                switch (document.getElementById('valfocus').value) {
                    case "2":
                        document.getElementById('valfocus').value = '1';
                        document.getElementById('cuenta').focus();
                        document.getElementById('cuenta').select();
                        break;
                    case "3":
                        document.getElementById('valfocus').value = '1';
                        document.getElementById('cc').focus();
                        document.getElementById('cc').select();
                        break;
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
                        document.getElementById('ventanam').src = "ventana-consulta2.php?titulos=" + mensa + "&idresp=" + pregunta;
                        break;
                }
            }
        }

        function funcionmensaje() {
            document.location.href = "cont-comprobantes.php";
        }

        function respuestaconsulta(estado, pregunta) {
            if (estado == "S") {
                switch (pregunta) {
                    case "1":
                        document.getElementById('bt').value = "0";
                        mypop = window.open('cont-terceros.php', '', '');
                        break;
                    case "2":
                        document.form2.oculto.value = 2;
                        document.form2.action = "cont-comprobantes.php";
                        document.form2.submit();
                        break;
                    case "3":
                        document.form2.elidet.value = "1";
                        document.form2.submit();
                        break;
                }
            } else {
                switch (pregunta) {
                    case "1":
                        document.getElementById('bt').value = "0";
                        document.getElementById('tercero').focus();
                        document.getElementById('tercero').select();
                        break;
                    case "2":
                        break;
                    case "3":
                        document.form2.elimina.value = "";
                        break;
                }
            }
        }

        function llamadoesc(e, _opc) {
            tecla = (document.all) ? e.keyCode : e.which;
            if (tecla == 27) {
                switch (_opc) {
                    case "1":
                        document.getElementById("bgventanamodal2").style.visibility = "visible";
                        document.getElementById('ventana2').src = "cuentas-ventana01.php";
                        break;
                    case "2":
                        document.getElementById("bgventanamodal2").style.visibility = "visible";
                        document.getElementById('ventana2').src = "terceros-ventana1.php";
                        break;
                    case "3":
                        document.getElementById("bgventanamodal2").style.visibility = "visible";
                        document.getElementById('ventana2').src = "cc-ventana01.php";
                        break;
                }
            }
        }

        function valtipcom() {
            document.getElementById('oculto').value = "6";
            document.form2.submit();
        }

        function downloadPlantilla() {
            document.form2.action = "cont-formato-comprobante.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }
    </Script>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

    <span id="todastablas2"></span>
    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex"><button type="button" onclick="window.location.href='cont-comprobantes.php'"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nuevo</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
            </svg>
        </button><button type="button" onclick="guardar()"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Guardar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z">
                </path>
            </svg>
        </button><button type="button" onclick="window.location.href='cont-buscacomprobantes.php'"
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
        </button><button type="button" onclick="mypop=window.open('cont-principal.php','','');mypop.focus();"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                </path>
            </svg>
        </button><button type="button"
            onclick="mypop=window.open('/financiero/cont-comprobantes.php','','');mypop.focus();"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span class="group-hover:text-white">Duplicar pantalla</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z">
                </path>
            </svg>
        </button><button type="button" onclick="window.location.href='cont-buscacomprobantes.php'"
            class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
            <span>Atrás</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z">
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
    $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
    if ($_POST['oculto'] == "") {
        $_POST['fecha'] = date("Y-m-d");
    }
    if ($_POST['oculto'] == '6') {
        $sqlr = "select fijo,nombre from tipo_comprobante where codigo='$_POST[tipocomprobante]'";
        $res2 = mysqli_query($linkbd, $sqlr);
        $rt = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
        if ($rt[0] == 'N') {
            $sqlr = "select max(numerotipo) from comprobante_cab where tipo_comp=$_POST[tipocomprobante] ";
            $res = mysqli_query($linkbd, $sqlr);
            while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                $maximo = $r[0];
            }
            if (!$maximo) {
                $_POST['ncomp'] = 1;
            } else {
                $_POST['ncomp'] = $maximo + 1;
                $bloqtipo = " ";
            }
        } else {
            echo "<script>despliegamodalm('visible','2','Para este Tipo de Comprobantes \"$rt[1]\" no se pueden crear manualmente los comprobantes');</script>";
            $_POST['tipocomprobante'] = '-1';
            $_POST['ncomp'] = "";
            $bloqtipo = " readonly";
        }
    }

    if (isset($_FILES["excelFile"]) && !empty($_FILES["excelFile"]) && $_FILES['excelFile']['tmp_name'] != "") {

        $_POST["dcuentas"] = $_POST["dncuentas"] = $_POST["dterceros"] = $_POST["dccs"] = $_POST["ddetalles"] = $_POST["ddebitos"] = $_POST["dcreditos"] = [];

        $tmpfname = $_FILES['excelFile']['tmp_name'];
        $excelReader = IOFactory::createReaderForFile($tmpfname);
        $excelObj = $excelReader->load($tmpfname);
        $hojaDatos = $excelObj->getSheet(0);
        $lastRowFormatos = $hojaDatos->getHighestRow();
        $status = true;

        for ($i = 4; $i <= $lastRowFormatos; $i++) {
            $cuenta = (int) $hojaDatos->getCell("A$i")->getValue(); //Validar si existe
            $tercero = (int) $hojaDatos->getCell("B$i")->getValue(); //Validar si existe
            $centroCostos = str_pad($hojaDatos->getCell("C$i")->getValue(), 2, "0", STR_PAD_LEFT); //Agregar un cero por delante y validar si existe
            $detalle = replaceChar(strClean($hojaDatos->getCell("D$i")->getValue())); //Limpiar
            $valorDebito = round($hojaDatos->getCell("E$i")->getValue(), 2); //redondear a dos cifras
            $valorCredito = round($hojaDatos->getCell("F$i")->getValue(), 2); //redondear a dos cifras

            $sql_cuenta = "SELECT nombre FROM cuentasnicsp WHERE cuenta = '$cuenta' AND tipo = 'Auxiliar'";
            $row_cuenta = ($legacyQueryResult = mysqli_query($linkbd, $sql_cuenta)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            if ($row_cuenta["nombre"] == "" || $row_cuenta["nombre"] == null) {
                $error = "Cuenta contable no encontrada en la posicion $i";
                $status = false;
                goto salir;
            }

            $sql_tercero = "SELECT COUNT(*) AS total_row
            FROM terceros WHERE cedulanit LIKE '$tercero'";
            $row_tercero = ($legacyQueryResult = mysqli_query($linkbd, $sql_tercero)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            if ($row_tercero["total_row"] == 0 || $row_tercero["total_row"] == null) {
                $error = "Tercero no encontrado en la posicion $i";
                $status = false;
                goto salir;
            }

            $sql_cc = "SELECT COUNT(*) AS total_row FROM centrocosto WHERE id_cc = '$centroCostos'";
            $row_cc = ($legacyQueryResult = mysqli_query($linkbd, $sql_cc)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            if ($row_cc["total_row"] == 0 || $row_cc["total_row"] == null) {
                $error = "Centro de costos no encontrado en la posicion $i";
                $status = false;
                goto salir;
            }

            $_POST["dcuentas"][] = $cuenta;
            $_POST["dncuentas"][] = $row_cuenta["nombre"];
            $_POST["dterceros"][] = $tercero;
            $_POST["dccs"][] = $centroCostos;
            $_POST["ddetalles"][] = $detalle;
            $_POST["ddebitos"][] = $valorDebito;
            $_POST["dcreditos"][] = $valorCredito;
        }

        salir:
        if ($status == false) {
            $_POST["dcuentas"] = $_POST["dncuentas"] = $_POST["dterceros"] = $_POST["dccs"] = $_POST["ddetalles"] = $_POST["ddebitos"] = $_POST["dcreditos"] = [];
            echo "<script>despliegamodalm('visible','2','$error');</script>";
        }
    }
    ?>

    <form name="form2" method="post" action="" enctype="multipart/form-data">
        <input type="hidden" name="valfocus" id="valfocus" value="1" />
        <table class="inicio">
            <tr>
                <td class="titulos" colspan="9">Comprobantes</td>
                <td class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
            </tr>
            <tr>
                <td class="saludo1" style="width:12.5%;">Tipo Comprobante:</td>
                <td style="width:20%;">
                    <select name="tipocomprobante" id="tipocomprobante" onKeyUp='return tabular(event,this)'
                        onChange="valtipcom()" style="width:100%;">
                        <option value="-1">Seleccion Tipo Comprobante</option>
                        <?php
                        $sqlr = "Select * from tipo_comprobante  where estado='S' AND fijo='N' order by nombre";
                        $resp = mysqli_query($linkbd, $sqlr);
                        while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
                            if ($row[3] == $_POST['tipocomprobante']) {
                                $_POST['ntipocomp'] = $row[1];
                                echo "<option value=$row[3] SELECTED>$row[1]</option>";
                            } else {
                                echo "<option value=$row[3]>$row[1]</option>";
                            }
                        }
                        ?>
                    </select>
                    <input type="hidden" name="ntipocomp" id="ntipocomp" value="<?php echo $_POST['ntipocomp'] ?>">
                </td>
                <td class="saludo1">N&uacute;mero:</td>
                <td>
                    <input name="ncomp" type="text" onKeyPress="javascript:return solonumeros(event)"
                        onKeyUp="return tabular(event,this)" value="<?php echo $_POST['ncomp'] ?>" size="7" readonly>
                    <input type="hidden" value="a" name="atras">
                    <input type="hidden" value="s" name="siguiente">
                    <input type="hidden" value="<?php echo $_POST['nuevo'] ?>" name="nuevo"><a href="#"></a><a
                        href="#"></a>
                </td>
                <td class="saludo1">Fecha: </td>
                <td><input type="date" name="fecha" id="fecha" value="<?php echo $_POST['fecha']; ?>"
                        onKeyUp="return tabular(event,this)"></td>
                <td class="saludo1">Estado:</td>
                <td colspan="2"><input type="text" name="estado" value="<?php echo $_POST['estado']; ?>" readonly></td>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td class="saludo1">Concepto:</td>
                <td colspan="5"><input type="text" name="concepto" id="concepto" onKeyUp="return tabular(event,this)"
                        value="<?php echo $_POST['concepto']; ?>" placeholder='Descripcion del Comprobante Contable'
                        style="width:100%;"></td>
                <td class="saludo1">Total:</td>
                <td><input type="text" name="total" onKeyUp="return tabular(event,this)"
                        value="<?php echo $_POST['total']; ?>" readonly></td>
            </tr>

            <tr>
                <td class="saludo1">Cargue detalle:</td>
                <td>
                    <input type="file" name="excelFile" accept="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel">
                </td>
                <td>
                    <button class="button" onclick="validar()">Cargar Excel</button>
                </td>
                <td>
                    <button class="button" onclick="downloadPlantilla()">Descargar plantilla</button>
                </td>
            </tr>
        </table>
        <table class="inicio">
            <tr>
                <td class="titulos2" colspan="30">Agregar Detalle</td>
            </tr>
            <tr>
                <td class="saludo1" style="width:10%;">Cuenta:</td>
                <td valign="middle" style="width:12%;"><input type="text" id="cuenta" name="cuenta"
                        onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                        onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onKeyDown="llamadoesc(event,'1')"
                        style="width:80%;" /><input type="hidden" value="0" name="bc">&nbsp;<a href="#"
                        onClick="despliegamodal2('visible','2');"><img src="imagenes/buscarep.png" align="absmiddle"
                            border="0"></a></td>
                <td style="width:30%;"><input type="text" name="ncuenta" id="ncuenta"
                        value="<?php echo $_POST['ncuenta'] ?>" style="width:100%;" readonly></td>
                <td class="saludo1" style="width:8%;">Tercero:</td>
                <td style="width:12%;"><input type="text" id="tercero" name="tercero"
                        onKeyUp="return tabular(event,this)" onKeyDown="llamadoesc(event,'2')" onBlur="buscater(event)"
                        value="<?php echo $_POST['tercero'] ?>" style="width:80%;" /><input type="hidden" name="bt"
                        id="bt" value="0">&nbsp;<a href="#" onClick="despliegamodal2('visible','1');"><img
                            src="imagenes/buscarep.png" align="absmiddle" border="0"></a></td>
                <td><input type="text" name="ntercero" id="ntercero" value="<?php echo $_POST['ntercero'] ?>"
                        style="width:100%" readonly /></td>
            </tr>
            <tr>
                <td class="saludo1">Centro Costo:</td>
                <td><input type="text" id="cc" name="cc" onKeyUp="return tabular(event,this)" onBlur="buscacc(event)"
                        value="<?php echo $_POST['cc'] ?>" onKeyDown="llamadoesc(event,'3')" style="width:80%;"><input
                        type="hidden" value="0" name="bcc">&nbsp;<a href="#"
                        onClick="despliegamodal2('visible','3');"><img src="imagenes/buscarep.png" align="absmiddle"
                            border="0"></a></td>
                <td><input name="ncc" type="text" id="ncc" value="<?php echo $_POST['ncc'] ?>" style="width:100%;"
                        readonly></td>
                <td class="saludo1">Detalle:</td>
                <td colspan="2"><input type="text" name="detalle" id="detalle" onKeyUp="return tabular(event,this)"
                        value="<?php echo $_POST['detalle'] ?>" placeholder='Descripcion del registro'
                        style="width:100%;"></td>
            </tr>
            <tr>
                <td class="saludo1">Vlr Debito:</td>
                <td colspan="2"><input type="text" name="vlrdeb" onKeyPress="javascript:return solonumeros(event)"
                        onKeyDown="return tabular(event,this)" value="0" /></td>
                <td class="saludo1">Vlr Credito:</td>
                <td><input type="text" name="vlrcre" onKeyPress="javascript:return solonumeros(event)"
                        onKeyDown="return tabular(event,this)" value="0" /></td>
                <td colspan="2">
                    <input type="button" name="agrega" value="  Agregar  " onClick="agregardetalle()">
                    <input type="hidden" value="0" name="agregadet">
                    <?php if ($_POST['oculto'] == "") {
                        echo "<script>document.form2.tipocomprobante.focus();</script>";
                    } ?>
                    <input type="hidden" name="oculto" id="oculto" value="0">
                </td>
                <?php
                if ($_POST['bc'] == '1') {
                    $nresul = busca_cuenta_contable($_POST['cuenta']);
                    if ($nresul != '') {
                        echo "<script>document.getElementById('ncuenta').value='$nresul';document.getElementById('tercero').focus(); document.getElementById('tercero').select();</script>";
                    } else {
                        $_POST['ncuenta'] = "";
                        echo "<script>document.getElementById('valfocus').value='2';despliegamodalm('visible','2','Cuenta Incorrecta');</script>";
                    }
                }
                //***** busca tercero
                if ($_POST['bt'] == '1') {
                    $nresul = buscatercero($_POST['tercero']);
                    if ($nresul != '') {
                        echo "<script>document.getElementById('ntercero').value='$nresul';document.getElementById('cc').focus(); document.getElementById('cc').select();</script>";
                    } else {
                        echo "<script>despliegamodalm('visible','4','Tercero Incorrecto o no Existe, �Desea Agregar un Tercero?','1');</script>";
                    }
                }
                //*** centro  costo
                if ($_POST['bcc'] == '1') {
                    $nresul = buscacentro($_POST['cc']);
                    if ($nresul != '') {
                        echo "<script>document.getElementById('ncc').value='$nresul';document.getElementById('detalle').focus(); document.getElementById('detalle').select();</script>";
                    } else {
                        echo "<script>document.getElementById('valfocus').value='3';despliegamodalm('visible','2','Centro de Costos Incorrecto');</script>";
                    }
                }
                ?>
            </tr>
        </table>
        <div class="subpantallac2" style="height:47.2%; width:99.6%; overflow-x:hidden;">
            <table class="inicio" width="100%">
                <tr>
                    <td class="titulos" colspan="20">Detalle Comprobantes</td>
                </tr>
                <tr>
                    <td class="titulos2" style='width:7%'>Cuenta</td>
                    <td class="titulos2" style='width:30%'>Nombre Cuenta</td>
                    <td class="titulos2" style='width:8%'>Tercero</td>
                    <td class="titulos2" style='width:3%'>C C</td>
                    <td class="titulos2" style='width:30%'>Detalle</td>
                    <td class="titulos2" style='width:10%'>Vlr Debito</td>
                    <td class="titulos2" style='width:10%'>Vlr Credito</td>
                    <td class="titulos2" style='width:2%'><img src="imagenes/del.png"></td>
                </tr>
                <input type='hidden' name='elimina' id='elimina'>
                <input type='hidden' name='elidet' id='elidet' value="0">
                <?php
                if ($_POST['elidet'] == '1') {
                    $posi = $_POST['elimina'];
                    $cuentacred = 0;
                    $cuentadeb = 0;
                    $diferencia = 0;
                    unset($_POST['dcuentas'][$posi]);
                    unset($_POST['dncuentas'][$posi]);
                    unset($_POST['dterceros'][$posi]);
                    unset($_POST['dccs'][$posi]);
                    unset($_POST['ddetalles'][$posi]);
                    unset($_POST['dcheques'][$posi]);
                    unset($_POST['dcreditos'][$posi]);
                    unset($_POST['ddebitos'][$posi]);
                    $_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
                    $_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
                    $_POST['dterceros'] = is_array($_POST['dterceros']) ? array_values($_POST['dterceros']) : null;
                    $_POST['dccs'] = is_array($_POST['dccs']) ? array_values($_POST['dccs']) : null;
                    $_POST['ddetalles'] = is_array($_POST['ddetalles']) ? array_values($_POST['ddetalles']) : null;
                    $_POST['dcheques'] = is_array($_POST['dcheques']) ? array_values($_POST['dcheques']) : null;
                    $_POST['dcreditos'] = is_array($_POST['dcreditos']) ? array_values($_POST['dcreditos']) : null;
                    $_POST['ddebitos'] = is_array($_POST['ddebitos']) ? array_values($_POST['ddebitos']) : null;
                }
                if ($_POST['agregadet'] == '1') {
                    $cuentacred = 0;
                    $cuentadeb = 0;
                    $diferencia = 0;
                    $_POST['dcuentas'][] = $_POST['cuenta'];
                    $_POST['dncuentas'][] = $_POST['ncuenta'];
                    $_POST['dterceros'][] = $_POST['tercero'];
                    $_POST['dccs'][] = $_POST['cc'];
                    $_POST['ddetalles'][] = $_POST['detalle'];
                    $_POST['dcheques'][] = $_POST['cheque'];
                    $_POST['vlrcre'] = str_replace(",", ".", $_POST['vlrcre']);
                    $_POST['vlrdeb'] = str_replace(",", ".", $_POST['vlrdeb']);
                    $_POST['dcreditos'][] = $_POST['vlrcre'];
                    $_POST['ddebitos'][] = $_POST['vlrdeb'];
                    $_POST['agregadet'] = 0;
                    echo "
								<script>
									document.form2.cuenta.value='';
									document.form2.ncuenta.value='';
									document.form2.tercero.value='';
									document.form2.ntercero.value='';
									document.form2.cc.value='';
									document.form2.ncc.value='';
									document.form2.detalle.value='';
									document.form2.vlrcre.value=0;
									document.form2.vlrdeb.value=0;
									document.form2.cuenta.focus();
									document.form2.cuenta.select();
							 	</script>";
                }
                $iter = 'saludo1a';
                $iter2 = 'saludo2';

                for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
                    echo "
							<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
							onMouseOut=\"this.style.backgroundColor=anterior\" >
		 						<td>
									<input name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "' type='text' class='inpnovisibles' $bloqtipo style='width:100%'>
								</td>
		 						<td>
									<input name='dncuentas[]' value='" . ucfirst(strtolower($_POST['dncuentas'][$x])) . "' type='text' class='inpnovisibles' $bloqtipo style='width:100%'>
								</td>
								<td>
									<input name='dterceros[]' value='" . $_POST['dterceros'][$x] . "' type='text' class='inpnovisibles' $bloqtipo style='width:100%'>
								</td>
		 						<td>
									<input name='dccs[]' value='" . $_POST['dccs'][$x] . "' type='text'  class='inpnovisibles' $bloqtipo style='width:100%'>
								</td>
		 						<td>
									<input name='ddetalles[]' value='" . ucfirst(strtolower($_POST['ddetalles'][$x])) . "' type='text' onDblClick='llamarventana(this,$x)' onKeyUp='return tabular(event,this)' onBlur='' class='inpnovisibles' style='width:100%'>
								</td>
		 						<td>
									<input name='ddebitos[]' value='" . $_POST['ddebitos'][$x] . "' type='text' onDblClick='llamarventanadeb(this,$x)' onBlur='validar()' onKeyUp='return tabular(event,this)' onKeyPress='javascript:return solonumeros(event)' class='inpnovisibles' style='text-align:right;width:100%'>
								</td>
		 						<td>
									<input name='dcreditos[]' value='" . $_POST['dcreditos'][$x] . "' type='text'  onDblClick='llamarventanacred(this,$x)' onBlur='validar()' onKeyUp='return tabular(event,this)' onKeyPress='javascript:return solonumeros(event)' class='inpnovisibles' style='text-align:right;width:100%'>
								</td>
		 						<td>
									<a href='#' onclick='eliminar($x)'>
										<img src='imagenes/del.png'>
									</a>
								</td>
							</tr>";
                    $cred = $_POST['dcreditos'][$x];
                    $deb = $_POST['ddebitos'][$x];
                    /* $cred=$cred;
                                         $deb=$deb; */
                    $cuentacred = (float)($cuentacred + $cred);
                    $cuentadeb = (float)($cuentadeb + $deb);
                    $diferencia = round(($cuentadeb - $cuentacred), 2);
                    $total = number_format(floatval($total), 2, ",", "");
                    $_POST['cuentadeb'] = $cuentadeb;
                    $_POST['cuentacred'] = $cuentacred;
                    $_POST['diferencia'] = $diferencia;
                    $_POST['diferencia2'] = number_format(floatval($diferencia), 2, ".", ",");
                    $_POST['cuentadeb2'] = number_format(floatval($cuentadeb), 2, ".", ",");
                    $_POST['cuentacred2'] = number_format(floatval($cuentacred), 2, ".", ",");
                    $aux = $iter;
                    $iter = $iter2;
                    $iter2 = $aux;
                }
                $resultado = convertir(floatval($_POST['cuentadeb']));
                $_POST['letras'] = $resultado . " PESOS";

                echo "
						<tr>
		 					<td colspan='2' style='text-align:right;'>Diferencia:</td>
		 					<td colspan='2'>
								<input type='hidden' id='diferencia' name='diferencia' value='$_POST[diferencia]'>
								<input id='diferencia2' name='diferencia2' value='$_POST[diferencia2]' type='text' style='text-align:right;' readonly>
							</td>
		 					<td style='text-align:right;'>Totales:</td>
		 					<td>
								<input name='cuentadeb2' id='cuentadeb2' value='$_POST[cuentadeb2]' type='text' style='text-align:right;' readonly>
								<input name='cuentadeb' id='cuentadeb' value='$_POST[cuentadeb]' type='hidden'>
							</td>
		 					<td>
								<input id='cuentacred2' name='cuentacred2' value='$_POST[cuentacred2]' style='text-align:right;' readonly>
								<input name='cuentadeb' id='cuentadeb' value='$_POST[cuentadeb]' type='hidden'>
							</td>
						</tr>";

                echo "<tr>
									<td>Son: </td>
									<td colspan='7'>
										<input name='letras' id='letras' value='$_POST[letras]' style='width:100%' readonly>
									</td>
								</tr>";
                ?>
            </table>
        </div>

        <?php
        //********** GUARDAR EL COMPROBANTE ***********
        if ($_POST['oculto'] == '2') {
            //rutina de guardado cabecera
            $fechaf = $_POST['fecha'];
            $bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
            if ($bloq >= 1) {
                $sqlr = "select count(*) from comprobante_cab where tipo_comp=$_POST[tipocomprobante] and numerotipo=$_POST[ncomp]";
                $res = mysqli_query($linkbd, $sqlr);
                $nc = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
                if ($nc[0] > 0) {
                    $sqlr = "update comprobante_cab set numerotipo=$_POST[ncomp],tipo_comp=$_POST[tipocomprobante],fecha='$fechaf',concepto='$_POST[concepto]',total=0,total_debito=$_POST[cuentadeb2],total_credito=$_POST[cuentadeb2],diferencia=$_POST[diferencia] where tipo_comp='$_POST[tipocomprobante]' and numerotipo='$_POST[ncomp]'";
                } else {
                    $sqlr = "insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia, estado) values ($_POST[ncomp],$_POST[tipocomprobante],'$fechaf','$_POST[concepto]',0,$_POST[cuentadeb],$_POST[cuentacred],$_POST[diferencia],'1')";
                }
                if (!mysqli_query($linkbd, $sqlr)) {
                    echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>Ocurri� el siguiente problema:<br><pre></pre></center></td></tr></table>";
                } else {
                    $sqlr = "delete from comprobante_det where id_comp='$_POST[tipocomprobante] $_POST[ncomp]'";
                    mysqli_query($linkbd, $sqlr);
                    echo "<script>despliegamodalm('visible','3','Se ha almacenado el Encabezado del Comprobante con Exito');</script>";
                    echo "<script>despliegamodalm('visible','3','Para MODIFICAR el Comprobante Creado Vaya a Buscar Comprobante dando Click en la Lupa de la Barra de Herramientas');</script>";
                    $idcomp = mysqli_insert_id($linkbd);
                    for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
                        $sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado, vigencia) values ('$_POST[tipocomprobante] $_POST[ncomp]','" . $_POST['dcuentas'][$x] . "','" . $_POST['dterceros'][$x] . "','" . $_POST['dccs'][$x] . "','" . $_POST['ddetalles'][$x] . "',''," . $_POST['ddebitos'][$x] . "," . $_POST['dcreditos'][$x] . ",'1','" . $vigusu . "')";
                        if (!mysqli_query($linkbd, $sqlr)) {
                            echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
                            $e = mysqli_error($respquery);
                            echo "Ocurri� el siguiente problema:<br><pre></pre></center></td></tr></table>";
                        } else {
                            echo "<script>despliegamodalm('visible','1','Se ha almacenado el detalle con Exito ');</script>";
                        }
                    }
                }
            } else {
                echo "<script>despliegamodalm('visible','2','o Tiene los Permisos para Modificar este Documento');</script>";
            }
        }
        ?>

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