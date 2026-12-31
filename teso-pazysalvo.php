<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
require 'conversor.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
titlepag();
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>IDEAL 10 - Tesoreria</title>

    <script>
        //************* ver reporte ************
        //***************************************
        function verep(idfac) {
            document.form1.oculto.value = idfac;
            document.form1.submit();
        }
    </script>
    <script>
        //************* genera reporte ************
        //***************************************
        function genrep(idfac) {
            document.form2.oculto.value = idfac;
            document.form2.submit();
        }
    </script>
    <script>
        function buscacta(e) {
            if (document.form2.cuenta.value != "") {
                document.form2.bc.value = '1';
                document.form2.submit();
            }
        }
    </script>
    <script language="JavaScript1.2">
        function validar() {
            document.form2.submit();
        }
    </script>
    <script>
        function buscater(e) {
            if (document.form2.tercero.value != "") {
                document.form2.bt.value = '1';
                document.form2.submit();
            }
        }
    </script>
    <script>
        function agregardetalle() {
            if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
                document.form2.agregadet.value = 1;
                //			document.form2.chacuerdo.value=2;
                document.form2.submit();
            } else {
                alert("Falta informacion para poder Agregar");
            }
        }
    </script>
    <script>
        function eliminar(variable) {
            if (confirm("Esta Seguro de Eliminar")) {
                document.form2.elimina.value = variable;
                //eli=document.getElementById(elimina);
                vvend = document.getElementById('elimina');
                //eli.value=elimina;
                vvend.value = variable;
                document.form2.submit();
            }
        }
    </script>
    <script>
        //************* genera reporte ************
        //***************************************
        function guardar() {
            vvigencias = document.getElementsByName('dselvigencias[]');
            if (!isNaN(document.form2.recibo.value) && parseFloat(vvigencias.length) == 0) {
                if (confirm("Esta Seguro de Guardar")) {
                    document.form2.oculto.value = '2';
                    document.form2.submit();
                }
            } else {
                if (vvigencias.length > 0) {
                    alert('El Predio tiene Pagos Pendientes');
                    document.form2.recibo.focus();
                    document.form2.recibo.select();
                } else {
                    alert('Faltan datos para completar el registro' + document.form2.recibo.value);
                    document.form2.recibo.focus();
                    document.form2.recibo.select();
                }
            }
        }
    </script>
    <script>
        function pdf() {
            document.form2.action = "pdfpazysalvo.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }
    </script>
    <script>
        function buscar() {
            // alert("dsdd");
            document.form2.buscav.value = '1';
            document.form2.submit();
        }
    </script>
    <script>
        function buscarc() {
            // alert("dsdd");
            document.form2.brc.value = '1';
            document.form2.submit();
        }
    </script>
    <script>
        function buscavigencias(objeto) {

            //document.form2.buscarvig.value='1';
            vvigencias = document.getElementsByName('dselvigencias[]');
            vtotalpred = document.getElementsByName("dpredial[]");
            vtotaliqui = document.getElementsByName("dhavaluos[]");
            vtotalbomb = document.getElementsByName("dimpuesto1[]");
            vtotalmedio = document.getElementsByName("dimpuesto2[]");
            vtotalintp = document.getElementsByName("dipredial[]");
            vtotalintb = document.getElementsByName("dinteres1[]");
            vtotalintma = document.getElementsByName("dinteres2[]");
            vtotaldes = document.getElementsByName("ddescuentos[]");
            sumar = 0;
            sumarp = 0;
            sumarb = 0;
            sumarma = 0;
            sumarint = 0;
            sumarintp = 0;
            sumarintb = 0;
            sumarintma = 0;
            sumardes = 0;
            for (x = 0; x < vvigencias.length; x++) {
                if (vvigencias.item(x).checked) {
                    sumar = sumar + parseFloat(vtotaliqui.item(x).value);
                    sumarp = sumarp + parseFloat(vtotalpred.item(x).value);
                    sumarb = sumarb + parseFloat(vtotalbomb.item(x).value);
                    sumarma = sumarma + parseFloat(vtotalmedio.item(x).value);
                    sumarint = sumarint + parseFloat(vtotalintp.item(x).value) + parseFloat(vtotalintb.item(x).value) + parseFloat(vtotalintma.item(x).value);
                    sumarintp = sumarintp + parseFloat(vtotalintp.item(x).value);
                    sumarintb = sumarintb + parseFloat(vtotalintb.item(x).value);
                    sumarintma = sumarintma + parseFloat(vtotalintma.item(x).value);
                    sumardes = sumardes + parseFloat(vtotaldes.item(x).value);
                }
            }

            document.form2.totliquida.value = sumar;
            document.form2.totliquida2.value = sumar;
            document.form2.totpredial.value = sumarp;
            document.form2.totbomb.value = sumarb;
            document.form2.totamb.value = sumarma;
            document.form2.totint.value = sumarint;
            document.form2.intpredial.value = sumarintp;
            document.form2.intbomb.value = sumarintb;
            document.form2.intamb.value = sumarintma;
            document.form2.totdesc.value = sumardes;
        }
    </script>

    <script src="css/programas.js"></script>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css" rel="stylesheet" type="text/css" />
    <link href="css/style.css" rel="stylesheet" type="text/css" />
    <?php titlepag(); ?>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

    <span id="todastablas2"></span>
    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex"><button type="button" onclick="window.location.href='teso-pazysalvo.php'"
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
        </button><button type="button" onclick="window.location.href='teso-buscapazysalvo.php'"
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
        </button><button type="button" onclick="mypop=window.open('teso-principal.php','','');mypop.focus();"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                </path>
            </svg>
        </button></div>
    	<?php getTemplateLegacy('legacyMenuSearch'); ?>
    </div>
    <tr>
        <td colspan="3" class="tablaprin" align="center">
            <?php
            $vigencia = date('Y');

            $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
            $_POST['vigencia'] = $vigusu;

            if (!$_POST['oculto']) {
                $fec = date("d/m/Y");
                $_POST['fecha'] = $fec;
                $_POST['vigencia'] = $vigusu;
                $check1 = "checked";
                $sqlr = "SELECT * FROM tesotasainteres WHERE vigencia=" . $vigusu;
                //echo $sqlr;
                $res = mysqli_query($linkbd, $sqlr);
                $r = ($res ? mysqli_fetch_row($res) : null);
                $tasam = [];
                $tasam[0] = $r[6];
                $tasam[1] = $r[7];
                $tasam[2] = $r[8];
                $tasam[3] = $r[9];
                $tasamoratoria[0] = 0;

                preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);

                if ($fecha[2] <= 3) {
                    $tasamoratoria[0] = $tasam[0];
                } else {
                    if ($fecha[2] <= 6) {
                        $tasamoratoria[0] = $tasam[1];
                    } else {
                        if ($fecha[2] <= 6) {
                            $tasamoratoria[0] = $tasam[2];
                        } else {
                            $tasamoratoria[0] = $tasam[3];
                        }
                    }
                }

                $_POST['tasamora'] = $tasamoratoria[0];
                $_POST['tasa'] = 0;
                $_POST['predial'] = 0;
                $_POST['descuento'] = 0;
                //***** BUSCAR FECHAS DE INCENTIVOS
                preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
                $fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                $sqlr = "select *from tesodescuentoincentivo where vigencia=" . $vigusu . " and ingreso='01' and estado='S'";
                $res = mysqli_query($linkbd, $sqlr);
                //echo $sqlr;
                while ($r = ($res ? mysqli_fetch_row($res) : null)) {
                    if ($r[7] <= $fechaactual && $fechaactual <= $r[8]) {
                        $fdescuento = $r[2];
                        $_POST['descuento'] = $r[2];
                    }
                    if ($fechaactual > $r[9] && $fechaactual <= $r[10]) {
                        $fdescuento = $r[2];
                        $_POST['descuento'] = $r[3];
                    }
                    if ($fechaactual > $r[11] && $fechaactual <= $r[12]) {
                        $fdescuento = $r[2];
                        $_POST['descuento'] = $r[4];
                    }
                }
                //*************cuenta caja
                $sqlr = "select *from cuentacaja where estado='S' and vigencia=" . $vigusu;
                $res = mysqli_query($linkbd, $sqlr);
                while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                    $_POST['cuentacaja'] = $row[1];
                }
                $sqlr = "select max(numerotipo) from comprobante_cab where tipo_comp='8' and EXTRACT(YEAR FROM fecha)=" . $vigusu;
                $res = mysqli_query($linkbd, $sqlr);
                $consec = 0;
                while ($r = ($res ? mysqli_fetch_row($res) : null)) {
                    $consec = $r[0];
                }
                $consec += 1;
                $_POST['idcomp'] = $consec;
                $fec = date("d/m/Y");
                $_POST['fecha'] = $fec;
                $_POST['valor'] = 0;
            }

            ?>
            <form name="form2" method="post" action="">
                <?php

                $sqlr = "SELECT MAX(id) from tesopazysalvo";
                $res = mysqli_query($linkbd, $sqlr);
                $row = ($res ? mysqli_fetch_row($res) : null);
                $_POST['numpredial'] = $row[0] + 1;

                if ($_POST['buscav'] == '1') {
                    $_POST['dcuentas'] = [];
                    $_POST['dncuentas'] = [];
                    $_POST['dtcuentas'] = [];
                    $_POST['dvalores'] = [];

                    $sqlr = "select * from tesopredios where cedulacatastral='" . $_POST['codcat'] . "' ";
                    //echo "s:$sqlr";
                    $res = mysqli_query($linkbd, $sqlr);
                    while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                        //$_POST[vigencia]=$row[0];
                        $_POST['catastral'] = $row[0];
                        $_POST['ntercero'] = $row[6];
                        $_POST['tercero'] = $row[5];
                        $_POST['direccion'] = $row[7];
                        $_POST['ha'] = $row[8];
                        $_POST['mt2'] = $row[9];
                        $_POST['areac'] = $row[10];
                        $_POST['avaluo'] = number_format((float) ($row[11] ?? 0), 2);
                        $_POST['avaluo2'] = number_format((float) ($row[11] ?? 0), 2);
                        $_POST['vavaluo'] = $row[11];
                        $_POST['tipop'] = $row[14];
                        if ($_POST['tipop'] == 'urbano') {
                            $_POST['estrato'] = $row[15];
                            $tipopp = $row[15];
                        } else {
                            $_POST['rangos'] = $row[15];
                            $tipopp = $row[15];
                        }
                        // $_POST[dcuentas][]=$_POST[estrato];
                        $_POST['dtcuentas'][] = $row[1];
                        $_POST['dvalores'][] = $row[5];
                        $_POST['buscav'] = "";
                        $sqlr2 = "select *from tesotarifaspredial where vigencia='" . $vigusu . "' and tipo='$_POST[tipop]' and estratos=$tipopp";
                        //echo $sqlr2;
                        $res2 = mysqli_query($linkbd, $sqlr2);
                        while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
                            $_POST['tasa'] = $row2[5];
                            $_POST['predial'] = ($row2[5] / 1000) * $_POST['vavaluo'];
                            $_POST['predial'] = number_format((float) ($_POST['predial'] ?? 0), 2);
                        }
                    }
                    // echo "dc:".$_POST[dcuentas];
                }
                ?>
                <?php
                if ($_POST['brc'] == '1' and $_POST['recibo'] != '') {
                    $linkbd = conectar_v7();
                    $sqlr = "select tesoreciboscaja.id_recibos,tesorecaudos.concepto from tesoreciboscaja,tesorecaudos where tesoreciboscaja.id_recibos='$_POST[recibo]' and tesoreciboscaja.id_recaudo=tesorecaudos.id_recaudo and tesoreciboscaja.tipo='3' and tesoreciboscaja.estado='S'";
                    //echo $sqlr;
                    $_POST['detallerc'] = '';
                    $_POST['recibo'] = '';
                    $res = mysqli_query($linkbd, $sqlr);
                    while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                        $_POST['recibo'] = $row[0];
                        $_POST['detallerc'] = $row[1];
                    }
                    if ($_POST['detallerc'] == '') {
                ?>
                        <script>
                            alert("Recibo de Caja Incorrecto");
                            document.form2.recibo.focus();
                            document.form2.recibo.select();
                        </script>
                <?php
                    }
                }
                ?>
                <table class="inicio" align="center">
                    <tr>
                        <td class="titulos" colspan="6">Consultar Predio</td>
                        <td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
                    </tr>
                    <tr>
                        <td class="saludo1">No Paz y Salvo:</td>
                        <td>
                            <input name="numpredial" id="numpredial" type="text"
                                value="<?php echo $_POST['numpredial'] ?>"
                                onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                                readonly>
                        </td>
                        <td class="saludo1">Fecha:</td>
                        <td>
                            <input name="fecha" id="fecha" type="text" value="<?php echo $_POST['fecha'] ?>"
                                maxlength="10" style="width:100%;" onKeyPress="javascript:return solonumeros(event)"
                                onKeyUp="return tabular(event,this)" readonly>
                        </td>
                        <td class="saludo1">Vigencia:</td>
                        <td>
                            <input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" maxlength="2"
                                onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                                readonly>
                        </td>
                    </tr>
                    <tr>
                        <td class="saludo1">Recibo Caja:</td>
                        <td>
                            <input id="recibo" type="text" name="recibo" onKeyUp="return tabular(event,this)"
                                onBlur="buscarc(event)" value="<?php echo $_POST['recibo'] ?>">
                            <input type="hidden" value="0" name="brc">
                        </td>
                        <td colspan="2">
                            <input type="text" name="detallerc" value='<?php echo $_POST['detallerc'] ?>'
                                style="width:100%;">
                        </td>
                        <td class="saludo1" style="width:8%;">C&oacute;digo Catastral:</td>
                        <td>
                            <input id="codcat" type="text" name="codcat" onKeyUp="return tabular(event,this)"
                                onBlur="buscar(event)" style="width:25%;" value="<?php echo $_POST['codcat'] ?>">
                            <input type="hidden" value="0" name="bt"> <a href="#"
                                onClick="mypop=window.open('catastral-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img
                                    src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
                            <input id="ord" type="text" name="ord" style="width:10%;" value="<?php echo $_POST['ord'] ?>"
                                readonly>
                            <input id="tot" type="text" name="tot" style="width:10%;" value="<?php echo $_POST['tot'] ?>"
                                readonly>
                            <input type="hidden" name="chacuerdo" value="1">
                            <input type="hidden" value="1" name="oculto">
                            <input type="hidden" value="<?php echo $_POST['buscav'] ?>" name="buscav">
                            <input type="button" name="buscarb" id="buscarb" value="Buscar" onClick="buscar()">
                        </td>
                    </tr>
                    <tr>
                        <td class="saludo1">Destino:</td>
                        <td>
                            <input type="text" name="destino" value="<?php echo $_POST['destino'] ?>">
                        </td>
                    </tr>
                </table>
                <table class="inicio">
                    <tr>
                        <td class="titulos" colspan="9">Informacion Predio</td>
                    </tr>
                    <tr>
                        <td class="saludo1" style="width:10%;">C&oacute;digo Catastral:</td>
                        <td style="width:10%;">
                            <input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
                            <input name="catastral" type="text" id="catastral" onBlur="buscater(event)"
                                style="width:100%;" onKeyUp="return tabular(event,this)"
                                value="<?php echo $_POST['catastral'] ?>" readonly>
                        </td>

                        <td class="saludo1" style="width:8%;">Avaluo:</td>
                        <td colspan="5">
                            <input name="avaluo" type="text" id="avaluo" onKeyUp="return tabular(event,this)"
                                value="<?php echo $_POST['avaluo'] ?>" style="width:24%;" readonly>
                        </td>
                        <td style="width:20%;"></td>
                    </tr>
                    <tr>
                        <td class="saludo1">Documento:</td>
                        <td><input name="tercero" type="text" id="tercero" onKeyUp="return tabular(event,this)"
                                value="<?php echo $_POST['tercero'] ?>" style="width:100%;" readonly>
                        </td>
                        <td class="saludo1">Propietario:</td>
                        <td colspan="5">
                            <input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
                            <input name="ntercero" type="text" id="propietario" onKeyUp="return tabular(event,this)"
                                value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" readonly>
                        </td>

                    </tr>
                    <tr>
                        <td class="saludo1">Direccion:</td>
                        <td><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
                            <input name="direccion" type="text" id="direccion" onKeyUp="return tabular(event,this)"
                                value="<?php echo $_POST['direccion'] ?>" style="width:100%;" readonly>
                        </td>

                        <td class="saludo1" style="width:8%;">Ha:</td>
                        <td style="width:5%;">
                            <input name="ha" type="text" id="ha" onKeyUp="return tabular(event,this)"
                                value="<?php echo $_POST['ha'] ?>" style="width:100%;" readonly>
                        </td>
                        <td class="saludo1" style="width:8%;">Mt2:</td>
                        <td style="width:8%;">
                            <input name="mt2" type="text" id="mt2" onKeyUp="return tabular(event,this)"
                                value="<?php echo $_POST['mt2'] ?>" style="width:100%;" readonly>
                        </td>
                        <td class="saludo1" style="width:8%;">Area Cons:</td>
                        <td style="width:8%;">
                            <input name="areac" type="text" id="areac" onKeyUp="return tabular(event,this)"
                                value="<?php echo $_POST['areac'] ?>" style="width:100%;" readonly>
                        </td>
                    </tr>
                    <tr>
                        <td class="saludo1">Tipo:</td>
                        <td><select name="tipop" onChange="validar();" disabled>
                                <option value="">Seleccione ...</option>
                                <option value="urbano" <?php if ($_POST['tipop'] == 'urbano')
                                                            echo "SELECTED" ?>>Urbano
                                </option>
                                <option value="rural" <?php if ($_POST['tipop'] == 'rural')
                                                            echo "SELECTED" ?>>Rural
                                </option>
                            </select>
                        </td>
                        <?php
                        if ($_POST['tipop'] == 'urbano') {
                        ?>
                            <td class="saludo1">Estratos:</td>
                            <td><select name="estrato" disabled>
                                    <option value="">Seleccione ...</option>
                                    <?php
                                    $linkbd = conectar_v7();
                                    $sqlr = "select *from estratos where estado='S'";
                                    $res = mysqli_query($linkbd, $sqlr);
                                    while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                                        echo "<option value=$row[0] ";
                                        $i = $row[0];

                                        if ($i == $_POST['estrato']) {
                                            echo "SELECTED";
                                            $_POST['nestrato'] = $row[1];
                                        }
                                        echo ">" . $row[1] . "</option>";
                                    }
                                    ?>
                                </select> <input type="hidden" value="<?php echo $_POST['nestrato'] ?>" name="nestrato">
                            </td>
                        <?php
                        } else {
                        ?>
                            <td class="saludo1">Rango Avaluo:</td>
                            <td>
                                <select name="rangos">
                                    <option value="">Seleccione ...</option>
                                    <?php
                                    $linkbd = conectar_v7();
                                    $sqlr = "select *from rangoavaluos where estado='S'";
                                    $res = mysqli_query($linkbd, $sqlr);
                                    while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                                        echo "<option value=$row[0] ";
                                        $i = $row[0];

                                        if ($i == $_POST['rangos']) {
                                            echo "SELECTED";
                                            $_POST['nrango'] = $row[1] . " - " . $row[2] . " SMMLV";
                                        }
                                        echo ">Entre " . $row[1] . " - " . $row[2] . " SMMLV</option>";
                                    }
                                    ?>
                                </select>
                                <input type="hidden" value="<?php echo $_POST['nrango'] ?>" name="nrango"> <input
                                    type="hidden" value="0" name="agregadet">
                            </td>
                        <?php
                        }
                        ?>
                    </tr>
                </table>
                <div class="subpantallac">
                    <table class="inicio">
                        <tr>
                            <td colspan="12" class="titulos">Periodos Sin Pagar </td>
                        </tr>
                        <tr>
                            <td class="titulos2" style="width:6%;">Vigencia</td>
                            <td class="titulos2" style="width:15%;">C&oacute;digo Catastral</td>
                            <td style="width:10%;" class="titulos2">Predial</td>
                            <td style="width:10%;" class="titulos2">Intereses</td>
                            <td style="width:10%;" class="titulos2">Sobretasa Bombe</td>
                            <td style="width:10%;" class="titulos2">Intereses</td>
                            <td style="width:10%;" class="titulos2">Sobretasa Amb</td>
                            <td style="width:10%;" class="titulos2">Intereses</td>
                            <td style="width:10%;" class="titulos2">Descuentos</td>
                            <td style="width:10%;" class="titulos2">Valor Total</td>
                            <td style="width:8%;" class="titulos2">Dias Mora</td>
                            <td style="width:4%;" class="titulos2">Sel
                                <input type='hidden' name='buscarvig' id='buscarvig'>
                            </td>
                        </tr>
                        <?php
                        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
                        $fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                        $tasaintdiaria = ((1 + $_POST['tasamora'] / 100) ** (1 / 365) - 1);
                        $cuentavigencias = 0;
                        $tdescuentos = 0;
                        $sqlr = "Select *from tesoprediosavaluos,tesopredios where tesoprediosavaluos.codigocatastral='" . $_POST['catastral'] . "' and   tesoprediosavaluos.estado='S' and tesoprediosavaluos.pago='N' and tesoprediosavaluos.codigocatastral=tesopredios.cedulacatastral order by tesoprediosavaluos.vigencia ASC";
                        $res = mysqli_query($linkbd, $sqlr);
                        $cuentavigencias = ($res ? mysqli_num_rows($res) : 0);

                        while ($r = ($res ? mysqli_fetch_row($res) : null)) {
                            $sqlr2 = "select *from tesotarifaspredial where vigencia='" . $vigusu . "' and tipo='$r[19]' and estratos=$r[20]";
                            //echo $sqlr2;
                            $res2 = mysqli_query($linkbd, $sqlr2);
                            $row2 = ($res2 ? mysqli_fetch_row($res2) : null);
                            $base = $r[2];
                            $valorperiodo = $base * ($row2[5] / 1000);
                            $tasav = $row2[5];
                            $predial = $base * ($row2[5] / 1000);
                            $valoringresos = 0;
                            $sidescuentos = 0;
                            //****buscar en el concepto del ingreso *******
                            $intereses = [];
                            $valoringreso = [];
                            $in = 0;
                            if ($cuentavigencias > 1) {
                                if ($vigusu == $r[0] && $_POST['descuento'] > 0) {
                                    $diasd = 0;
                                    $totalintereses = 0;
                                    $sidescuentos = 0;
                                } else {
                                    $fechaini = mktime(0, 0, 0, 1, 1, $r[0]);
                                    $fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
                                    $difecha = $fechafin - $fechaini;
                                    $diasd = $difecha / (24 * 60 * 60);
                                    $diasd = floor($diasd);
                                    $totalintereses = 0;
                                }
                            } else { //********* si solo debe la actual vigencia
                                $diasd = 0;
                                $totalintereses = 0;
                                $tdescuentos = 0;
                                $sidescuentos = 1;
                                // echo "Aqui";
                                if ($vigusu == $r[0] && $_POST['descuento'] > 0) {
                                    $pdescuento = $_POST['descuento'] / 100;
                                    $tdescuentos += ceil(($valorperiodo) * $pdescuento);
                                }
                            }

                            $sqlr2 = "select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' order by concepto";
                            //echo $sqlr2;
                            $res3 = mysqli_query($linkbd, $sqlr2);
                            while ($r3 = ($res3 ? mysqli_fetch_row($res3) : null)) {
                                if ($r3[5] > 0 && $r3[5] < 100) {
                                    //	 echo $valoringresos."-";
                                    if ($r3[2] == '03') {
                                        $valoringreso[0] = ceil($valorperiodo * ($r3[5] / 100));
                                        $valoringresos += ceil($valorperiodo * ($r3[5] / 100));
                                        $intereses[0] = ceil($valoringreso[0] * ((1 + $tasaintdiaria) ** $diasd - 1));
                                        $totalintereses += $intereses[0];
                                    }
                                    if ($r3[2] == '02') {
                                        $valoringreso[1] = ceil($valorperiodo * ($r3[5] / 100));
                                        $valoringresos += ceil($valorperiodo * ($r3[5] / 100));
                                        $intereses[1] = ceil($valoringreso[1] * ((1 + $tasaintdiaria) ** $diasd - 1));
                                        $totalintereses += $intereses[1];
                                    }
                                    if ($sidescuentos == 1 && '03' == $r3[2]) {
                                        $tdescuentos += ceil($valoringreso[0] * $pdescuento);
                                    }
                                }
                            }
                            $valorperiodo += $valoringresos;
                            $ipredial = ceil($predial * ((1 + $tasaintdiaria) ** $diasd - 1));
                            $totalpredial = ceil($valorperiodo + $totalintereses + $ipredial);
                            $totalpagar = ceil($totalpredial - ceil($tdescuentos));
                            $ch = esta_en_array($_POST['dselvigencias'], $r[0]);
                            if ($ch == 1) {
                                $chk = "checked";
                            }
                            //*************
                            echo "<tr>
			 <td class='saludo1' style='width:6%;'>
					<input name='dvigencias[]' value='" . $r[0] . "' type='text' style='width:100%;' readonly></td>
			 <td class='saludo1' style='width:12%;'>
					<input name='dcodcatas[]' value='" . $r[1] . "' type='text' style='width:100%;' readonly>
					<input name='dvaloravaluo[]' value='" . $base . "' type='hidden' >
					<input name='dtasavig[]' value='" . $tasav . "' type='hidden' ></td>
			 <td class='saludo1'  style='width:12%;'>
					<input name='dpredial[]' value='" . $predial . "' type='text'  style='width:100%;' readonly></td>
			 <td class='saludo1'  style='width:12%;'>
					<input name='dipredial[]' value='" . $ipredial . "' type='text'  style='width:100%;' readonly></td>
			 <td class='saludo1' style='width:12%;'>
					<input name='dimpuesto1[]' value='" . $valoringreso[0] . "' type='text'   style='width:100%;' readonly></td>
			 <td class='saludo1'  style='width:12%;'>
					<input name='dinteres1[]' value='" . $intereses[0] . "' type='text'  style='width:100%;' readonly></td>
			 <td class='saludo1'  style='width:12%;'>
					<input name='dimpuesto2[]' value='" . $valoringreso[1] . "' type='text'  style='width:100%;'  readonly></td>
			 <td class='saludo1'  style='width:12%;'>
					<input name='dinteres2[]' value='" . $intereses[1] . "' type='text'  style='width:100%;' readonly></td>
			 <td class='saludo1'  style='width:12%;'>
					<input type='text' name='ddescuentos[]' value='$tdescuentos'  style='width:100%;' readonly></td>
			 <td class='saludo1'  style='width:12%;'>
					<input name='davaluos[]' value='" . number_format((float) ($totalpagar ?? 0), 2) . "' type='text'  readonly>
					<input name='dhavaluos[]' value='" . $totalpagar . "' type='hidden' ></td>
			<td class='saludo1'  style='width:15%;'>
					<input type='text' name='dias[]' value='$diasd' readonly></td>
			<td class='saludo1'>
					<input type='checkbox' name='dselvigencias[]' value='$r[0]' onClick='buscavigencias(this)' $chk></td></tr>";
                            $_POST['totalc'] = $_POST['totalc'] + $_POST['davaluos'][$x];
                            $_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2, ".", ",");
                            //$ageliqui=$ageliqui." ".$_POST[dselvigencias][$x];
                        }

                        $resultado = convertir($_POST['totliquida']);
                        $_POST['letras'] = $resultado . " PESOS M/CTE";
                        ?>
                    </table>
                </div>

                <?php

                if ($_POST['oculto'] == '2') {
                    preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
                    $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

                    $sqlr = "insert into tesopazysalvo (codigocatastral,idrecibo,fecha,estado,destino) values ('$_POST[codcat]','$_POST[recibo]','$fechaf','S','$_POST[destino]')";
                    if (!mysqli_query($linkbd, $sqlr)) {
                        echo "<table class='inicio'><tr><td class='saludo1'>No Se ha podido Generar el Paz y Salvo <img src='imagenes\alert.png'>" . mysqli_error($linkbd) . "</td></tr></table>";
                    } else {
                        $npaz = mysqli_insert_id($linkbd);
                        echo "<table class='inicio'><tr><td class='saludo1'>Se ha  Generado el Paz y Salvo N° $npaz <img src='imagenes\confirm.png'></td></tr></table>";
                        $idps = mysqli_insert_id($linkbd);
                        $_POST['numpredial'] = $idps;
                    }
                }
                ?>
            </form>
        </td>
    </tr>
    </table>
    </div>
    </div>
</body>

</html>