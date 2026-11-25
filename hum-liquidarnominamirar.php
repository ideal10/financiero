<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
require 'funcionesnomima.inc';
require 'validaciones.inc';
sesion();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>IDEAL 10 SAS - Gestion humana</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <script src="css/calendario.js"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script>
        function excell() {
            document.form2.action = "hum-liquidarnominaexcel.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function pdf() {
            document.form2.action = "rppeticionpdf";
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
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'hum']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'hum']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onClick="location.href='hum-nominacrear.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onClick="location.href='hum-liquidarnominabuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
                <span>Exportar PDF</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                    <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
                </svg>
            </button>
            <button type="button" onClick='excell()' class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar Excel</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                    <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
                </svg>
            </button>
            <button type="button" onClick="location.href='hum-liquidarnominabuscar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atrás</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
        </div>
    <form name="form2" method="post" action="">
        <?php
        $_POST['idcomp'] = $_GET['idnomi'];
        $listaempleados = [];
        $listadocumentos = [];
        $listasalariobasico = [];
        $listadevengados = [];
        $listaauxalimentacion = [];
        $listaauxtrasporte = [];
        $listaotrospagos = [];
        $listatotaldevengados = [];
        $listaibc = [];
        $listabaseparafiscales = [];
        $listabasearp = [];
        $listaarp = [];
        $listasaludempleado = [];
        $listasaludempresa = [];
        $listasaludtotal = [];
        $listapensionempleado = [];
        $listapensionempresa = [];
        $listapensiontotal = [];
        $listafondosolidaridad = [];
        $listaretenciones = [];
        $listaotrasdeducciones = [];
        $listatotaldeducciones = [];
        $listanetoapagar = [];
        $listaccf = [];
        $listasena = [];
        $listaicbf = [];
        $listainstecnicos = [];
        $listaesap = [];
        $listatotalparafiscales = [];
        $listadiasincapacidad = [];
        $listatipofondopension = [];
        $listadiaslaborados = [];
        $stesap = $stinstec = $sticbf = $stsena = $stccf = $stvneto = $sttdescu = $stodescu = $strete = $stfsol = $stpent = $stpemr = $stpfun = $stsalt = $stsemr = $stsfun = $starl = $sttdev = $stotp = $stauxt = $stauxa = $stdeven = 0;
        $sqlrg = "SELECT * FROM humnomina WHERE id_nom = '" . $_POST['idcomp'] . "'";
        $respg = mysqli_query($linkbd, $sqlrg);
        $rowg = $respg instanceof \mysqli_result ? mysqli_fetch_row($respg) : null;
        $_POST['fecha'] = $rowg[1];
        $_POST['vigencia'] = $rowg[7];
        //*****************************************
        $_POST['diast'] = [];
        $sqlrp = "SELECT * FROM humperiodos WHERE id_periodo = '$rowg[2]'";
        $rowp = ($legacyQueryResult = mysqli_query($linkbd, $sqlrp)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
        $_POST['tperiodo'] = $rowg[2];
        $_POST['tperiodov'] = $rowg[2] . " - " . $rowp[1];
        $_POST['tperiodonom'] = $rowp[1];
        $_POST['diasperiodo'] = $rowp[2];
        if ($rowg[6] != '') {
            $sqlrcc = "SELECT * FROM centrocosto WHERE id_cc = '$rowg[6]'";
            $rowcc = ($legacyQueryResult = mysqli_query($linkbd, $sqlrcc)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
            $_POST['ccv'] = $rowcc[0] . " - " . $rowcc[1];
            $_POST['cc'] = $rowcc[0];
        } else {
            $_POST['ccv'] = 'TODOS';
            $_POST['cc'] = '';
        }
        $sqlrm = "SELECT * FROM meses WHERE id = '$rowg[3]'";
        $rowm = ($legacyQueryResult = mysqli_query($linkbd, $sqlrm)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
        $_POST['periodov'] = $rowm[1];
        $_POST['periodo'] = $rowm[0];
        $_POST['periodonom'] = $rowm[1];
        $_POST['periodonom'] = $rowm[2];
        if ($rowg[5] == '1') {
            $_POST['mesnumv'] = "1 Quincena";
        } else {
            $_POST['mesnumv'] = "2 Quincena";
        }
        $_POST['mesnum'] = $rowg[5];
        $_POST['cperiodo'] = "2";
        //*****parametros de nomina
        $_POST['tabgroup1'] = 1;
        //*** fin parametros de nomina
        $pf[] = [];
        $pfcp = [];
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
        }
        ?>
        <table class="inicio">
            <tr>
                <td class="titulos" colspan="8" style='width:93%'>:: Liquidar nomina</td>
                <td class="cerrar" style='width:7%'><a href="hum-principal.php">Cerrar</a></td>
            </tr>
            <tr>
                <td class="saludo1" style='width:10%'>No Liquidacion:</td>
                <td style='width:12%'><input name="idcomp" type="text" value="<?php echo $_POST['idcomp'] ?>"
                        style='width:100%' readonly></td>
                <td class="saludo1" style='width:5%'>Fecha:</td>
                <td style='width:10%'><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>"
                        style='width:100%' readonly></td>
                <td class="saludo1" style='width:5%'>Vigencia:</td>
                <td colspan="3"><input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>"
                        style='width:100%' readonly></td>
            </tr>
            <tr>
                <td class="saludo1">Periodo Liquidar:</td>
                <td>
                    <input name="tperiodov" id="tperiodov" type="text" value="<?php echo $_POST['tperiodov']; ?>"
                        readonly>
                    <input name="tperiodo" id="tperiodo" type="hidden" value="<?php echo $_POST['tperiodo']; ?>">
                    <input id="tperiodonom" name="tperiodonom" type="hidden" value="<?php echo $_POST['tperiodonom'] ?>">
                    <input name="cperiodo" type="hidden" value="">
                </td>
                <td class="saludo1">Dias:</td>
                <td>
                    <input name="diasperiodo" type="text" id="diasperiodo" value="<?php echo $_POST['diasperiodo'] ?>"
                        readonly>
                    <input name="oculto" type="hidden" value="1">
                </td>
                <td class="saludo1">CC:</td>
                <td>
                    <input type="text" name="ccv" id="ccv" value="<?php echo $_POST['ccv']; ?>" readonly>
                    <input type="hidden" name="cc" id="cc" value="<?php echo $_POST['cc']; ?>">
                </td>
                <td class="saludo1" colspan="1">Mes:</td>
                <td>
                    <input type="text" name="periodov" id="periodov" value="<?php echo $_POST['periodov']; ?>"
                        readonly />
                    <input type="hidden" name="periodo" id="periodo" value="<?php echo $_POST['periodo']; ?>" readonly />
                    <input <?php if ($_POST['tperiodo'] != '1') {
                                echo "type='text'";
                            } else {
                                echo "type='hidden'";
                            } ?>
                        name="mesnumv" id="mesnumv" value="<?php echo $_POST['mesnumv']; ?>" style='width:30%' readonly>
                    <input type="hidden" name="mesnum" id="mesnum" value="<?php echo $_POST['mesnum']; ?>" />
                </td>
            </tr>
        </table>
        <div class="tabscontra" style="height:63.5%; width:99.6%;">
            <div class="tab">
                <input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?> />
                <label for="tab-1">Liquidacion Empleados</label>
                <div class="content">
                    <?php
                    $crit1 = " ";
                    $crit2 = " ";
                    echo "
						<table class='inicio' align='center' width='99%'>
							<tr><td colspan='34' class='titulos'>.: Resultados b&uacute;squeda: $ntr Empleados</td></tr>
							<tr>
								<th class='titulos2'>ID</th>
								<th class='titulos2'>TIPO</th>
								<th class='titulos2'>SECTOR</th>
								<th class='titulos2'>VAC</th>
								<th class='titulos2'>EMPLEADO</th>
								<th class='titulos2'>DOC ID</th>
								<th class='titulos2'>SAL BAS</th>
								<th class='titulos2'>DIAS LIQ</th>
								<th class='titulos2'>DIAS NOVEDAD</th>
								<th class='titulos2'>DEVENGADO</th>
								<th class='titulos2'>AUX ALIM</th>
								<th class='titulos2'>AUX TRAN</th>
								<th class='titulos2'>OTROS</th>
								<th class='titulos2'>TOT DEV</th>
								<th class='titulos2'>IBC</th>
								<th class='titulos2'>BASE PARAFISCALES</th>
								<th class='titulos2'>BASE ARP</th>
								<th class='titulos2'>ARP</th>
								<th class='titulos2'>SALUD EMPLEADO</th>
								<th class='titulos2'>SALUD EMPRESA</th>
								<th class='titulos2'>SALUD TOTAL</th>
								<th class='titulos2'>PENSION EMPLEADO</th>
								<th class='titulos2'>PENSION EMPRESA</th>
								<th class='titulos2'>PENSION TOTAL</th>
								<th class='titulos2'>FONDO SOLIDARIDAD</th>
								<th class='titulos2'>RETE FTE</th>
								<th class='titulos2'>OTRAS DEDUC</th>
								<th class='titulos2'>TOT DEDUC</th>
								<th class='titulos2'>NETO PAG</th>
								<th class='titulos2'>CCF</th>
								<th class='titulos2'>SENA</th>
								<th class='titulos2'>ICBF</th>
								<th class='titulos2'>INS. TEC.</th>
								<th class='titulos2'>ESAP</th>
							</tr>";
                    $iter = 'zebra1';
                    $iter2 = 'zebra2';
                    $con = 1;
                    $numtervar = "";
                    //$sqlrt="SELECT * FROM humnomina_det WHERE id_nom='".$_POST['idcomp']."' ORDER BY idfuncionario, tipopago";
                    $sqlrt = "SELECT * FROM humnomina_det WHERE id_nom='" . $_POST['idcomp'] . "' ORDER BY cedulanit, tipopago";
                    $respt = mysqli_query($linkbd, $sqlrt);
                    while ($rowt = $respt instanceof \mysqli_result ? mysqli_fetch_row($respt) : null) {
                        if ($numtervar == "") {
                            $numtervar = $rowt[1];
                        }
                        if ($numtervar != $rowt[1]) {
                            $sqlnet = "SELECT SUM(devendias), SUM(auxalim), SUM(auxtran), SUM(valhorex), SUM(totaldev), SUM(ibc), SUM(basepara), SUM(basearp), SUM(arp), SUM(salud), SUM(saludemp), SUM(totalsalud), SUM(pension), SUM(pensionemp), SUM(totalpension), SUM(fondosolid), SUM(retefte), SUM(otrasdeduc), SUM(totaldeduc), SUM(netopagar), SUM(cajacf), SUM(sena), SUM(icbf), SUM(instecnicos), SUM(esap) FROM humnomina_det WHERE id_nom = '" . $_POST['idcomp'] . "' AND cedulanit = '$numtervar'";
                            $resnet = mysqli_query($linkbd, $sqlnet);
                            $rownet = $resnet instanceof \mysqli_result ? mysqli_fetch_row($resnet) : null;
                            $empleado = buscatercero($numtervar);
                            echo "
									<tr  class='$iter' style='font-weight:bold;'>
										<td style='font-size:10px; text-align:center;'>$con</td>
										<td style='font-size:10px; text-align:center;'>&nbsp;Neto Total</td>
										<td style='font-size:10px; text-align:center;'>&nbsp;--</td>
										<td style='font-size:10px; text-align:center;'>--</td>
										<td style='font-size:10px;'>$empleado</td>
										<td style='font-size:10px;'>&nbsp;$numtervar</td>
										<td style='text-align:center;font-size:10px;' title='Salario Basico'>&nbsp;--</td>
										<td style='font-size:10px; text-align:center;' title='Dias Liquidados'>--</td>
										<td style='font-size:10px; text-align:center;' title='Dias Novedad'>--</td>
										<td style='text-align:right;font-size:10px;' title='Salario Devengado'>&nbsp;$" . number_format((float) ($rownet[0] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Aux Alimentaci&oacute;n'>&nbsp;$" . number_format((float) ($rownet[1] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Aux Transporte'>&nbsp;$" . number_format((float) ($rownet[2] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Otros Pagos'>&nbsp;$" . number_format((float) ($rownet[3] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Total Devengado'>&nbsp;$" . number_format((float) ($rownet[4] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='IBC'>&nbsp;$" . number_format((float) ($rownet[5] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Base Parafiscales'>&nbsp;$" . number_format((float) ($rownet[6] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Base ARL'>&nbsp;$" . number_format((float) ($rownet[7] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='ARL'>&nbsp;$" . number_format((float) ($rownet[8] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Salud Empleado'>&nbsp;$" . number_format((float) ($rownet[9] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Salud Empresa'>&nbsp;$" . number_format((float) ($rownet[10] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Total salud'>&nbsp;$" . number_format((float) ($rownet[11] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Pension Empleado'>&nbsp;$" . number_format((float) ($rownet[12] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Pension Empresa'>&nbsp;$" . number_format((float) ($rownet[13] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Total Pension'>&nbsp;$" . number_format((float) ($rownet[14] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Fondo Soliraridad'>&nbsp;$" . number_format((float) ($rownet[15] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Retefuente'>&nbsp;$" . number_format((float) ($rownet[16] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Otras Deducciones'>&nbsp;$" . number_format((float) ($rownet[17] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Total Deducciones'>&nbsp;$" . number_format((float) ($rownet[18] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Neto A Pagar'>&nbsp;$" . number_format((float) ($rownet[19] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='CCF'>&nbsp;$" . number_format((float) ($rownet[20] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='SENA'>&nbsp;$" . number_format((float) ($rownet[21] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='ICBF'>&nbsp;$" . number_format((float) ($rownet[22] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='Institutos Tecnicos'>&nbsp;$" . number_format((float) ($rownet[23] ?? 0), 0) . "</td>
										<td style='text-align:right;font-size:10px;' title='ESAP'>&nbsp;$" . number_format((float) ($rownet[24] ?? 0), 0) . "</td>
									</tr>";
                            $con += 1;
                            $aux = $iter;
                            $iter = $iter2;
                            $iter2 = $aux;
                            $listaempleados[] = strtoupper($empleado);
                            $listadocumentos[] = $numtervar;
                            $listasalariobasico[] = "--";
                            $listadevengados[] = $rownet[0];
                            $listaauxalimentacion[] = $rownet[1];
                            $listaauxtrasporte[] = $rownet[2];
                            $listaotrospagos[] = $rownet[3];
                            $listatotaldevengados[] = $rownet[4];
                            $listaibc[] = $rownet[5];
                            $listabaseparafiscales[] = $rownet[6];
                            $listabasearp[] = $rownet[7];
                            $listaarp[] = $rownet[8];
                            $listasaludempleado[] = $rownet[9];
                            $listasaludempleadog[] = $rownet[9];
                            $listasaludempresa[] = $rownet[10];
                            $listasaludempresag[] = $rownet[10];
                            $listasaludtotal[] = $rownet[11];
                            $listasaludtotalg[] = $rownet[11];
                            $listapensionempleado[] = $rownet[12];
                            $listapensionempleadog[] = $rownet[12];
                            $listapensionempresa[] = $rownet[13];
                            $listapensionempresag[] = $rownet[13];
                            $listapensiontotal[] = $rownet[14];
                            $listapensiontotalg[] = $rownet[14];
                            $listafondosolidaridad[] = $rownet[15];
                            $listafondosolidaridadg[] = $rownet[15];
                            $listaretenciones[] = $rownet[16];
                            $listaotrasdeducciones[] = $rownet[17];
                            $listatotaldeducciones[] = $rownet[18];
                            $listanetoapagar[] = $rownet[19];
                            $listaccf[] = $rownet[20];
                            $listasena[] = $rownet[21];
                            $listaicbf[] = $rownet[22];
                            $listainstecnicos[] = $rownet[23];
                            $listaesap[] = $rownet[24];
                            $listatipofondopension[] = "--";
                            $listadiasincapacidad[] = "--";
                            $listadiaslaborados[] = "--";
                            $listatipopago[] = "NN";
                            $numtervar = $rowt[1];
                            $stdeven += $rownet[0];
                            $stauxa += $rownet[1];
                            $stauxt += $rownet[2];
                            $stotp += $rownet[3];
                            $sttdev += $rownet[4];
                            $starl += $rownet[8];
                            $stsfun += $rownet[9];
                            $stsemr += $rownet[10];
                            $stsalt += $rownet[11];
                            $stpfun += $rownet[12];
                            $stpemr += $rownet[13];
                            $stpent += $rownet[14];
                            $stfsol += $rownet[15];
                            $strete += $rownet[16];
                            $stodescu += $rownet[17];
                            $sttdescu += $rownet[18];
                            $stvneto += $rownet[19];
                            $stccf += $rownet[20];
                            $stsena += $rownet[21];
                            $sticbf += $rownet[22];
                            $stinstec += $rownet[23];
                            $stesap += $rownet[24];
                        }
                        $empleado = buscatercero($rowt[1]);
                        if ($rowt[20] == 1) {
                            $varvacas = "X";
                        } else {
                            $varvacas = "";
                        }
                        if ($rowt[21] != "") {
                            $diasnove = "$rowt[21]";
                        } else {
                            $diasnove = "0";
                        }
                        if ($rowt[36] == '01') {
                            $tipodepago = "$rowt[37]";
                        } else {
                            $tipodepago = nombrevariblespagonomina($rowt[36]);
                        }
                        echo "
								<tr  class='$iter'>
									<td style='font-size:10px; text-align:center;'>$con</td>
									<td style='font-size:10px; text-align:center;'>&nbsp;$tipodepago</td>
									<td style='font-size:10px; text-align:center;'>&nbsp;$rowt[27]</td>
									<td style='font-size:10px; text-align:center;'>$varvacas</td>
									<td style='font-size:10px;'>$empleado</td>
									<td style='font-size:10px;'>&nbsp;$rowt[1]</td>
									<td style='text-align:right;font-size:10px;' title='Salario Basico'>&nbsp;$" . number_format((float) ($rowt[2] ?? 0), 0) . "</td>
									<td style='font-size:10px; text-align:center;' title='Dias Liquidados'>$rowt[3]</td>
									<td style='font-size:10px; text-align:center;' title='Dias Novedad'>$diasnove</td>
									<td style='text-align:right;font-size:10px;' title='Salario Devengado'>&nbsp;$" . number_format((float) ($rowt[4] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Aux Alimentaci&oacute;n'>&nbsp;$" . number_format((float) ($rowt[6] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Aux Transporte'>&nbsp;$" . number_format((float) ($rowt[7] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Otros Pagos'>&nbsp;$" . number_format((float) ($rowt[8] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Total Devengado'>&nbsp;$" . number_format((float) ($rowt[9] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='IBC'>&nbsp;$" . number_format((float) ($rowt[5] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Base Parafiscales'>&nbsp;$" . number_format((float) ($rowt[28] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Base ARL'>&nbsp;$" . number_format((float) ($rowt[29] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='ARL'>&nbsp;$" . number_format((float) ($rowt[30] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Salud Empleado'>&nbsp;$" . number_format((float) ($rowt[10] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Salud Empresa'>&nbsp;$" . number_format((float) ($rowt[11] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Total salud'>&nbsp;$" . number_format((float) ($rowt[31] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Pension Empleado'>&nbsp;$" . number_format((float) ($rowt[12] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Pension Empresa'>&nbsp;$" . number_format((float) ($rowt[13] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Total Pension'>&nbsp;$" . number_format((float) ($rowt[32] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Fondo Soliraridad'>&nbsp;$" . number_format((float) ($rowt[14] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Retefuente'>&nbsp;$" . number_format((float) ($rowt[15] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Otras Deducciones'>&nbsp;$" . number_format((float) ($rowt[16] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Total Deducciones'>&nbsp;$" . number_format((float) ($rowt[17] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Neto A Pagar'>&nbsp;$" . number_format((float) ($rowt[18] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='CCF'>&nbsp;$" . number_format((float) ($rowt[22] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='SENA'>&nbsp;$" . number_format((float) ($rowt[23] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='ICBF'>&nbsp;$" . number_format((float) ($rowt[24] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='Institutos Tecnicos'>&nbsp;$" . number_format((float) ($rowt[25] ?? 0), 0) . "</td>
									<td style='text-align:right;font-size:10px;' title='ESAP'>&nbsp;$" . number_format((float) ($rowt[26] ?? 0), 0) . "</td>
								</tr>";
                        $con += 1;
                        $listaempleados[] = strtoupper($empleado);
                        $listadocumentos[] = $rowt[1];
                        $listasalariobasico[] = $rowt[2];
                        $listadevengados[] = $rowt[4];
                        $listaauxalimentacion[] = $rowt[6];
                        $listaauxtrasporte[] = $rowt[7];
                        $listaotrospagos[] = $rowt[8];
                        $listatotaldevengados[] = $rowt[9];
                        $listaibc[] = $rowt[5];
                        $listabaseparafiscales[] = $rowt[28];
                        $listabasearp[] = $rowt[29];
                        $listaarp[] = $rowt[30];
                        $listasaludempleado[] = $rowt[10];
                        $listasaludempresa[] = $rowt[11];
                        $listasaludtotal[] = $rowt[31];
                        $listapensionempleado[] = $rowt[12];
                        $listapensionempresa[] = $rowt[13];
                        $listapensiontotal[] = $rowt[32];
                        $listafondosolidaridad[] = $rowt[14];
                        $listaretenciones[] = $rowt[15];
                        $listaotrasdeducciones[] = $rowt[16];
                        $listatotaldeducciones[] = $rowt[17];
                        $listanetoapagar[] = $rowt[18];
                        $listaccf[] = $rowt[22];
                        $listasena[] = $rowt[23];
                        $listaicbf[] = $rowt[24];
                        $listainstecnicos[] = $rowt[25];
                        $listaesap[] = $rowt[26];
                        $listatipofondopension[] = $rowt[27];
                        $listadiasincapacidad[] = $diasnove;
                        $listadiaslaborados[] = $rowt[3];
                        $listatipopago[] = $rowt[36];
                        $ultimocc = $rowt[1];
                        $ultimocodfun = $rowt[38];
                    }
                    $sqlnet = "SELECT SUM(devendias),SUM(auxalim),SUM(auxtran),SUM(valhorex),SUM(totaldev),SUM(ibc),SUM(basepara), SUM(basearp),SUM(arp),SUM(salud),SUM(saludemp),SUM(totalsalud),SUM(pension),SUM(pensionemp),SUM(totalpension),SUM(fondosolid),SUM(retefte), SUM(otrasdeduc), SUM(totaldeduc), SUM(netopagar), SUM(cajacf), SUM(sena), SUM(icbf), SUM(instecnicos), SUM(esap) FROM humnomina_det WHERE id_nom='" . $_POST['idcomp'] . "' AND cedulanit='$ultimocc'";
                    $resnet = mysqli_query($linkbd, $sqlnet);
                    $rownet = $resnet instanceof \mysqli_result ? mysqli_fetch_row($resnet) : null;
                    $empleado = buscatercero($numtervar);
                    echo "
							<tr  class='$iter' style='font-weight:bold;'>
								<td style='font-size:10px; text-align:center;'>$con</td>
								<td style='font-size:10px; text-align:center;'>&nbsp;Neto Total</td>
								<td style='font-size:10px; text-align:center;'>&nbsp;--</td>
								<td style='font-size:10px; text-align:center;'>--</td>
								<td style='font-size:10px;'>$empleado</td>
								<td style='font-size:10px;'>&nbsp;$numtervar</td>
								<td style='text-align:center;font-size:10px;' title='Salario Basico'>&nbsp;--</td>
								<td style='font-size:10px; text-align:center;' title='Dias Liquidados'>--</td>
								<td style='font-size:10px; text-align:center;' title='Dias Novedad'>--</td>
								<td style='text-align:right;font-size:10px;' title='Salario Devengado'>&nbsp;$" . number_format((float) ($rownet[0] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Aux Alimentaci&oacute;n'>&nbsp;$" . number_format((float) ($rownet[1] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Aux Transporte'>&nbsp;$" . number_format((float) ($rownet[2] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Otros Pagos'>&nbsp;$" . number_format((float) ($rownet[3] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Total Devengado'>&nbsp;$" . number_format((float) ($rownet[4] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='IBC'>&nbsp;$" . number_format((float) ($rownet[5] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Base Parafiscales'>&nbsp;$" . number_format((float) ($rownet[6] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Base ARL'>&nbsp;$" . number_format((float) ($rownet[7] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='ARL'>&nbsp;$" . number_format((float) ($rownet[8] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Salud Empleado'>&nbsp;$" . number_format((float) ($rownet[9] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Salud Empresa'>&nbsp;$" . number_format((float) ($rownet[10] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Total salud'>&nbsp;$" . number_format((float) ($rownet[11] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Pension Empleado'>&nbsp;$" . number_format((float) ($rownet[12] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Pension Empresa'>&nbsp;$" . number_format((float) ($rownet[13] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Total Pension'>&nbsp;$" . number_format((float) ($rownet[14] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Fondo Soliraridad'>&nbsp;$" . number_format((float) ($rownet[15] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Retefuente'>&nbsp;$" . number_format((float) ($rownet[16] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Otras Deducciones'>&nbsp;$" . number_format((float) ($rownet[17] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Total Deducciones'>&nbsp;$" . number_format((float) ($rownet[18] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Neto A Pagar'>&nbsp;$" . number_format((float) ($rownet[19] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='CCF'>&nbsp;$" . number_format((float) ($rownet[20] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='SENA'>&nbsp;$" . number_format((float) ($rownet[21] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='ICBF'>&nbsp;$" . number_format((float) ($rownet[22] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='Institutos Tecnicos'>&nbsp;$" . number_format((float) ($rownet[23] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;' title='ESAP'>&nbsp;$" . number_format((float) ($rownet[24] ?? 0), 0) . "</td>
							</tr>";
                    $con += 1;
                    $aux = $iter;
                    $iter = $iter2;
                    $iter2 = $aux;
                    $listaempleados[] = strtoupper($empleado);
                    $listadocumentos[] = $numtervar;
                    $listasalariobasico[] = "--";
                    $listadevengados[] = $rownet[0];
                    $listaauxalimentacion[] = $rownet[1];
                    $listaauxtrasporte[] = $rownet[2];
                    $listaotrospagos[] = $rownet[3];
                    $listatotaldevengados[] = $rownet[4];
                    $listaibc[] = $rownet[5];
                    $listabaseparafiscales[] = $rownet[6];
                    $listabasearp[] = $rownet[7];
                    $listaarp[] = $rownet[8];
                    $listasaludempleado[] = $rownet[9];
                    $listasaludempleadog[] = $rownet[9];
                    $listasaludempresa[] = $rownet[10];
                    $listasaludempresag[] = $rownet[10];
                    $listasaludtotal[] = $rownet[11];
                    $listasaludtotalg[] = $rownet[11];
                    $listapensionempleado[] = $rownet[12];
                    $listapensionempleadog[] = $rownet[12];
                    $listapensionempresa[] = $rownet[13];
                    $listapensionempresag[] = $rownet[13];
                    $listapensiontotal[] = $rownet[14];
                    $listapensiontotalg[] = $rownet[14];
                    $listafondosolidaridad[] = $rownet[15];
                    $listafondosolidaridadg[] = $rownet[15];
                    $listaretenciones[] = $rownet[16];
                    $listaotrasdeducciones[] = $rownet[17];
                    $listatotaldeducciones[] = $rownet[18];
                    $listanetoapagar[] = $rownet[19];
                    $listaccf[] = $rownet[20];
                    $listasena[] = $rownet[21];
                    $listaicbf[] = $rownet[22];
                    $listainstecnicos[] = $rownet[23];
                    $listaesap[] = $rownet[24];
                    $listatipofondopension[] = "--";
                    $listadiasincapacidad[] = "--";
                    $listadiaslaborados[] = "--";
                    $listatipopago[] = "NN";
                    $numtervar = $rowt[1];
                    $stdeven += $rownet[0];
                    $stauxa += $rownet[1];
                    $stauxt += $rownet[2];
                    $stotp += $rownet[3];
                    $sttdev += $rownet[4];
                    $starl += $rownet[8];
                    $stsfun += $rownet[9];
                    $stsemr += $rownet[10];
                    $stsalt += $rownet[11];
                    $stpfun += $rownet[12];
                    $stpemr += $rownet[13];
                    $stpent += $rownet[14];
                    $stfsol += $rownet[15];
                    $strete += $rownet[16];
                    $stodescu += $rownet[17];
                    $sttdescu += $rownet[18];
                    $stvneto += $rownet[19];
                    $stccf += $rownet[20];
                    $stsena += $rownet[21];
                    $sticbf += $rownet[22];
                    $stinstec += $rownet[23];
                    $stesap += $rownet[24];
                    echo "
						<input type='hidden' name='lista_empleados' value='" . serialize($listaempleados) . "'/>
						<input type='hidden' name='lista_documento' value='" . serialize($listadocumentos) . "'/>
						<input type='hidden' name='lista_salariobasico' value='" . serialize($listasalariobasico) . "'/>
						<input type='hidden' name='lista_devengados' value='" . serialize($listadevengados) . "'/>
						<input type='hidden' name='lista_auxalimentacion' value='" . serialize($listaauxalimentacion) . "'/>
						<input type='hidden' name='lista_auxtrasporte' value='" . serialize($listaauxtrasporte) . "'/>
						<input type='hidden' name='lista_otrospagos' value='" . serialize($listaotrospagos) . "'/>
						<input type='hidden' name='lista_totaldevengados' value='" . serialize($listatotaldevengados) . "'/>
						<input type='hidden' name='lista_ibc' value='" . serialize($listaibc) . "'/>
						<input type='hidden' name='lista_baseparafiscales' value='" . serialize($listabaseparafiscales) . "'/>
						<input type='hidden' name='lista_basearp' value='" . serialize($listabasearp) . "'/>
						<input type='hidden' name='lista_arp' value='" . serialize($listaarp) . "'/>
						<input type='hidden' name='lista_saludempleado' value='" . serialize($listasaludempleado) . "'/>
						<input type='hidden' name='lista_saludempleadog' value='" . serialize($listasaludempleadog) . "'/>
						<input type='hidden' name='lista_saludempresa' value='" . serialize($listasaludempresa) . "'/>
						<input type='hidden' name='lista_saludempresag' value='" . serialize($listasaludempresag) . "'/>
						<input type='hidden' name='lista_saludtotal' value='" . serialize($listasaludtotal) . "'/>
						<input type='hidden' name='lista_saludtotalg' value='" . serialize($listasaludtotalg) . "'/>
						<input type='hidden' name='lista_pensionempleado' value='" . serialize($listapensionempleado) . "'/>
						<input type='hidden' name='lista_pensionempleadog' value='" . serialize($listapensionempleadog) . "'/>
						<input type='hidden' name='lista_pensionempresa' value='" . serialize($listapensionempresa) . "'/>
						<input type='hidden' name='lista_pensionempresag' value='" . serialize($listapensionempresag) . "'/>
						<input type='hidden' name='lista_pensiontotal' value='" . serialize($listapensiontotal) . "'/>
						<input type='hidden' name='lista_pensiontotalg' value='" . serialize($listapensiontotalg) . "'/>
						<input type='hidden' name='lista_fondosolidaridad' value='" . serialize($listafondosolidaridad) . "'/>
						<input type='hidden' name='lista_fondosolidaridadg' value='" . serialize($listafondosolidaridadg) . "'/>
						<input type='hidden' name='lista_retenciones' value='" . serialize($listaretenciones) . "'/>
						<input type='hidden' name='lista_otrasdeducciones' value='" . serialize($listaotrasdeducciones) . "'/>
						<input type='hidden' name='lista_totaldeducciones' value='" . serialize($listatotaldeducciones) . "'/>
						<input type='hidden' name='lista_netoapagar' value='" . serialize($listanetoapagar) . "'/>
						<input type='hidden' name='lista_ccf' value='" . serialize($listaccf) . "'/>
						<input type='hidden' name='lista_sena' value='" . serialize($listasena) . "'/>
						<input type='hidden' name='lista_icbf' value='" . serialize($listaicbf) . "'/>
						<input type='hidden' name='lista_instecnicos' value='" . serialize($listainstecnicos) . "'/>
						<input type='hidden' name='lista_esap' value='" . serialize($listaesap) . "'/>
						<input type='hidden' name='lista_diasincapacidad' value='" . serialize($listadiasincapacidad) . "'/>
						<input type='hidden' name='lista_diaslaborados' value='" . serialize($listadiaslaborados) . "'/>
						<input type='hidden' name='lista_tipopago' value='" . serialize($listatipopago) . "'/>
						<tr class='titulos2'>
								<td colspan='9'></td>
								<td style='text-align:right;'>$" . number_format((float) ($stdeven ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stauxa ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stauxt ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stotp ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($sttdev ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:center;'>--</td>
								<td style='text-align:center;'>--</td>
								<td style='text-align:center;'>--</td>
								<td style='text-align:right;'>$" . number_format((float) ($starl ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stsfun ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stsemr ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stsalt ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stpfun ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stpemr ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stpent ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stfsol ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($strete ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stodescu ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($sttdescu ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stvneto ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stccf ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stsena ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($sticbf ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stinstec ?? 0), 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($stesap ?? 0), 0, ',', '.') . "</td>
							</tr>
						</table>";
                    ?>
                </div>
            </div>
            <div class="tab">
                <input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
                <label for="tab-2">Aportes Parafiscales</label>
                <div class="content" style="overflow-x:hidden;">
                    <table class="inicio">
                        <tr>
                            <td class="titulos" style="width:8%">Codigo</td>
                            <td class="titulos" style="width:20%">Aportes Parafiscales</td>
                            <td class="titulos" style="width:8%">Porcentaje</td>
                            <td class="titulos" style="width:10%">Valor</td>
                            <td class="titulos">descripci&oacute;n</td>
                        </tr>
                        <?php
                        $sqlr = "SELECT id_parafiscal, porcentaje, SUM(valor) FROM humnomina_parafiscales WHERE id_nom='" . $_POST['idcomp'] . "' GROUP BY id_parafiscal";
                        $resp2 = mysqli_query($linkbd, $sqlr);
                        $iter = "zebra1";
                        $iter2 = "zebra2";
                        while ($row2 = $resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null) {
                            $sqlrtipo = "SELECT tipo, nombre FROM humparafiscalesccpet WHERE codigo = '$row2[0]'";
                            $resptipo = mysqli_query($linkbd, $sqlrtipo);
                            $rowtipo = $resptipo instanceof \mysqli_result ? mysqli_fetch_row($resptipo) : null;

                            echo "
									<tr class='$iter'>
										<input type='hidden' name='codpara[]' value='$row2[0]'/>
										<input type='hidden' name='codnpara[]' value='$rowtipo[1]'/>
										<input type='hidden' name='porpara[]' value='$row2[1]'/>
										<input type='hidden' name='valpara[]' value='$row2[2]'/>
										<input type='hidden' name='tipopara[]' value='$rowtipo[0]'/>
										<td>$row2[0]</td>
										<td>$rowtipo[1]</td>
										<td style='text-align:right;'>$row2[1] %</td>
										<td style='text-align:right;'>$ $row2[2]&nbsp;</td>";
                            if ($rowtipo[0] == "A") {
                                echo "<td>&nbsp;APORTES EMPRESA</td>";
                            } else {
                                echo "<td>&nbsp;APORTE EMPLEADOS</td>";
                            }
                            echo "	</tr>";
                            $aux = $iter;
                            $iter = $iter2;
                            $iter2 = $aux;
                        }
                        echo "
								<tr>
									<td></td>
									<td colspan='2' style='text-align:right;'>TOTAL SALUD: </td>
									<td class='saludo3' style='text-align:right;'>$ " . number_format(array_sum($listasaludtotalg), 2) . "</td>
									<td></td>
								</tr>
								<tr '>
									<td></td>
									<td colspan='2' style='text-align:right;'>TOTAL PENSION: </td>
									<td class='saludo3' style='text-align:right;'>" . number_format(array_sum($listapensiontotalg), 2) . "</td>
								</tr>";
                        ?>
                    </table>
                </div>
            </div>
            <div class="tab">
                <input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3; ?>>
                <label for="tab-3">Presupuesto</label>
                <div class="content" style="overflow-x:hidden;">
                    <table class="inicio">
                        <tr>
                            <td class="titulos">Cuenta Presupuestal</td>
                            <td class="titulos">Nombre Cuenta Presupuestal</td>
                            <td class="titulos">Fuente</td>
                            <td class="titulos">Programatico</td>
                            <td class="titulos">Bpin</td>
                            <td class="titulos">Valor</td>
                        </tr>
                        <?php
                        $sqlr = "SELECT cuenta, valor, fuente, indicador, bpin FROM humnom_presupuestal WHERE id_nom = '" . $_POST['idcomp'] . "'";
                        $resp2 = mysqli_query($linkbd, $sqlr);
                        $co = 0;
                        $totalrubro = 0;
                        while ($row2 = $resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null) {
                            $valrubros = $row2[1];
                            if ($valrubros > 0) {
                                $ncta = nombrecuentapresu($row2[0]);
                                echo "
										<input type='hidden' name='rubrosp[]' value='$row2[0]'>
										<input type='hidden' name='nrubrosp[]' value='" . strtoupper($ncta) . "'>
										<input type='hidden' name='nprogramatico[]' value='$row2[3]'/>
										<input type='hidden' name='npin[]' value='$row2[4]'/>
										<input type='hidden' name='fuente[]' value='$row2[2]'/>
										<input type='hidden' name='nproyecto[]' value='$datoscuenta[1]'/>
										<input type='hidden' name='vrubrosp[]' value='$valrubros'>
										<tr class='saludo3'>
											<td>$row2[0]</td>
											<td>" . strtoupper($ncta) . "</td>
											<td>$row2[2]</td>
											<td>$row2[3]</td>
											<td>$row2[4]</td>
											<td align='right'>" . number_format((float) ($valrubros ?? 0), 2) . "</td>
										</tr>";
                                $totalrubro += $valrubros;
                            }
                        }
                        ?>
                        <tr class='saludo3'>
                            <td></td>
                            <td>Total:</td>
                            <td align='right'>
                                <?php echo number_format((float) ($totalrubro ?? 0), 2) ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </form>
    </div>
    </div>
</body>

</html>