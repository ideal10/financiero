<?php
ini_set('max_execution_time', 3600);
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");

?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>IDEAL 10 SAS - Activos fijos</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="jquery-1.11.0.min.js"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script>
        $(window).load(function() {
            $('#cargando').hide();
        });

        function guardar() {
            if (document.form2.periodo.value != '') {
                if (confirm("Esta Seguro de Guardar")) {
                    document.form2.oculto.value = 2;
                    document.form2.listar.value = 2;
                    document.form2.submit();
                }
            } else {
                alert('Seleccione un MES para realizar la Depreciaci�n');
            }
        }

        function clasifica(formulario) {
            //document.form2.action="presu-recursos.php";
            document.form2.submit();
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

        function validar() {
            document.form2.submit();
        }

        function buscaract() {
            //alert("Balance Descuadrado");
            document.form2.listar.value = 2;
            document.form2.submit();
        }

        function excell() {
            document.form2.action = "acti-reporteactivosdependenciaexcel.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }
    </script>

    <?php titlepag(); ?>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'acti']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'acti']); ?>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onclick="location.href='acti-reporteactivosdependencia.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='acti-reporteactivosdependencia.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onClick="mypop=window.open('acti-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onClick='excell()' class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar Excel</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                    <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
                </svg>
            </button>
        </div>
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
        </div>
    <form name="form2" method="post" action="">
        <div class="loading" id="divcarga"><span>Cargando...</span></div>
        <?php //**** busca cuenta
        if ($_POST['bc'] == '1') {
            $nresul = buscacuenta($_POST['cuenta']);
            if ($nresul != '') {
                $_POST['ncuenta'] = $nresul;
            } else {
                $_POST['ncuenta'] = "";
            }
        }
        //**** busca centro costo
        if ($_POST['bcc'] == '1') {
            $nresul = buscacentro($_POST['cc']);
            if ($nresul != '') {
                $_POST['ncc'] = $nresul;
            } else {
                $_POST['ncc'] = "";
            }
        }
        ?>
        <table class="inicio" align="center">
            <tr>
                <td class="titulos" colspan="9">.: Reporte de Activos</td>
                <td class="cerrar" style="width:5%;"><a href="acti-principal.php">Cerrar</a></td>
            </tr>
            <tr>
                <td class="saludo1" style="width:10%;">Fecha Inicial:</td>
                <td style="width:10%;">
                    <input type="text" name="fecha1" value="<?php echo $_POST['fecha1'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;" title="DD/MM/YYYY" />&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;" /></a>
                </td>
                <td class="saludo1" style="width:10%;">Fecha Final:</td>
                <td style="width:10%;">
                    <input name="fecha2" type="text" value="<?php echo $_POST['fecha2'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;" title="DD/MM/YYYY" />&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971546');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;" /></a>
                </td>
                <td class="saludo1" style="width:6%;">.: Ubicacion:</td>
                <td style="width:30%">
                    <select name="ubicacion" style="width:90%">
                        <option value="">...</option>
                        <?php
                        $link = conectar_bd();
                        $sqlr = "Select * from actiubicacion where estado='S'";
                        $resp = mysql_query($sqlr, $link);
                        while ($row = mysql_fetch_row($resp)) {
                            echo "<option value=$row[0] ";
                            $i = $row[0];
                            if ($i == $_POST['ubicacion']) {
                                echo "SELECTED";
                            }
                            echo ">" . $row[0] . ' - ' . $row[1] . "</option>";
                        }
                        ?>
                    </select>
                </td>
                <td class="saludo1" style="width:8%;">.: Dependencia:</td>
                <td style="width:30%">
                    <select name="dependencia" style="width:90%">
                        <option value="">...</option>
                        <?php
                        $link = conectar_bd();
                        $sqlr = "Select * from planacareas where estado='S'";
                        $resp = mysql_query($sqlr, $link);
                        while ($row = mysql_fetch_row($resp)) {
                            echo "<option value=$row[0] ";
                            $i = $row[0];
                            if ($i == $_POST['ubicacion']) {
                                echo "SELECTED";
                            }
                            echo ">" . $row[0] . ' - ' . $row[1] . "</option>";
                        }
                        ?>
                    </select>
                </td>
                <input name="oculto" type="hidden" value="1">
                </td>
                <td style=" padding-bottom: 0em"><input type="hidden" name="listar" id="listar" value="<?php echo $_POST['listar'] ?>" /><em class="botonflecha" onClick="buscaract()">Buscar</em></td>
            </tr>
            <tr>

            </tr>
        </table>
        <div class="subpantalla" style="height:66.5%; width:99.6%;">
            <table class="inicio">
                <tr>
                    <td class="titulos" colspan="7">Listado de Activos</td>
                </tr>
                <tr>
                    <td class="titulos2">Placa</td>
                    <td class="titulos2">Nombre</td>
                    <td class="titulos2">Ubicacion</td>
                    <td class="titulos2">Dependencia</td>
                    <td class="titulos2">Fecha Activacion</td>
                    <td class="titulos2">Valor</td>
                    <td class="titulos2">Estado</td>
                </tr>
                <?php
                if ($_POST['listar'] == '2') {
                    $vigenciaRp = 0;
                    if ($_POST['fecha1'] != '') {
                        $fech1 = preg_split("#\\/#m", $_POST['fecha1']);
                        $f1 = $fech1[2] . "-" . $fech1[1] . "-" . $fech1[0];
                        if ($_POST['fecha2'] != '') {
                            $fech2 = preg_split("#\\/#m", $_POST['fecha2']);
                            $f2 = $fech2[2] . "-" . $fech2[1] . "-" . $fech2[0];
                            $criterio = " AND fechact between '$f1' AND '$f2'";
                        } else {
                            $criterio = " AND fechact >= '$f1'";
                        }
                    } else if ($_POST['fecha2'] != '') {
                        $fech2 = preg_split("#\\/#m", $_POST['fecha2']);
                        $f2 = $fech2[2] . "-" . $fech2[1] . "-" . $fech2[0];
                        $criterio = " AND fechact <= '$f2'";
                    } else {
                        $criterio = "";
                    }

                    if ($_POST['ubicacion'] != '') {
                        $criterio2 = " and ubicacion='$_POST[ubicacion]'";
                    }

                    if ($_POST['dependencia'] != '') {
                        $criterio2 = " and area='$_POST[dependencia]'";
                    }

                    $linkbd = conectar_bd();
                    $sqlr = "SELECT * FROM acticrearact_det WHERE estado!='N' $criterio $criterio2 ORDER BY fechact DESC";
                    //echo $sqlr."<br>";
                    $row = view($sqlr);
                    var_dump($row);
                    $tama = count($row);
                    $con = 0;
                    $co = "zebra1";
                    $co2 = 'zebra2';
                    while ($con < $tama) {
                        $sqlrUbicacion = "Select * from actiubicacion where estado='S' and id_cc='" . $row[$con]['ubicacion'] . "'";
                        $rowUbicacion = view($sqlrUbicacion);

                        $sqlrDependencia = "Select * from planacareas where estado='S' and codarea='" . $row[$con]['area'] . "'";
                        //echo $sqlrDependencia."<br>";
                        $rowDependencia = view($sqlrDependencia);

                        echo "<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\" >
                    <td style='width:6%'>" . $row[$con]['placa'] . "</td>
                    <td style='width:30%'>" . $row[$con]['nombre'] . "</td>
                    <td>" . $rowUbicacion[0]['nombre'] . "</td>
                    <td>" . $rowDependencia[0]['nombrearea'] . "</td>
                    <td style='width:8%'>" . $row[$con]['fechact'] . "</td>
                    <td style='width:10%'>" . $row[$con]['valor'] . "</td>
                    <td>" . $row[$con]['estadoactivo'] . "</td></tr>";
                        echo "
                        <input type='hidden' name='contrato[]' id='contrato[]' value='" . $row[$con]['contrato'] . "'>
                        <input type='hidden' name='consvigencia[]' id='consvigencia[]' value='" . $row[$con]['consvigencia'] . "'>
                        <input type='hidden' name='detalle[]' id='detalle[]' value='" . $row[$con]['detalle'] . "'>
                        <input type='hidden' name='cuenta[]' id='cuenta[]' value='" . $rowDet[$xx]['cuenta'] . "'>
                        <input type='hidden' name='vigencia[]' id='vigencia[]' value='" . $rowDet[$xx]['vigencia'] . "'>
                        <input type='hidden' name='fecha[]' id='fecha[]' value='" . $row[$con]['fecha'] . "'>
                        <input type='hidden' name='valor[]' id='valor[]' value='" . $row[$con]['valor'] . "'>
                        <input type='hidden' name='estado[]' id='estado[]' value='" . $row[$con]['estado'] . "'>
                        ";
                        $aux = $co;
                        $co = $co2;
                        $co2 = $aux;

                        $con += 1;
                    }
                }
                ?><script>
                    document.getElementById('divcarga').style.display = 'none';
                </script>
            </table>
        </div>

    </form>
    </div>
    </div>
</body>

</html>