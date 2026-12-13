<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
ini_set('max_execution_time', 3600);

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

session_start();
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Informes</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function pdf() {
			document.form2.action = "pdfbalance.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function validar() {
			document.form2.submit();
		}

		function validarchip() {
			document.form2.vchip.value = 1;
			document.form2.submit();
		}

		function next() {
			document.form2.pasos.value = parseFloat(document.form2.pasos.value) + 1;
			document.form2.submit();
		}

		function generar() {
			document.form2.genbal.value = 1;
			document.form2.gbalance.value = 0;
			document.form2.submit();
		}

		function guardarbalance() {
			document.form2.gbalance.value = 1;
			document.form2.submit();
		}

		function guardarchip() {
			document.form2.gchip.value = 1;
			document.form2.submit();
		}

		function cargarotro() {
			document.form2.cargabal.value = 1;
			document.form2.submit();
		}

		function checktodos() {
			cali = document.getElementsByName('ctes[]');
			for (var i = 0; i < cali.length; i++) {
				if (document.getElementById("todoscte").checked == true) {
					cali.item(i).checked = true;
					document.getElementById("todoscte").value = 1;
				} else {
					cali.item(i).checked = false;
					document.getElementById("todoscte").value = 0;
				}
			}
		}

		function checktodosn() {
			cali = document.getElementsByName('nctes[]');
			for (var i = 0; i < cali.length; i++) {
				if (document.getElementById("todoscten").checked == true) {
					cali.item(i).checked = true;
					document.getElementById("todoscten").value = 1;
				} else {
					cali.item(i).checked = false;
					document.getElementById("todoscten").value = 0;
				}
			}
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'info']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'info']); ?>
	<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
		<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
	</div>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-formatof01-agr-reg.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('info-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<?php if ($_POST['gchip'] == '1') { ?>
			<button type="button" onclick="var a=document.createElement('a');a.href='<?php echo "archivos/FORMATO_" . $_POST['vigencias'] . $_POS['mesReporte'] . "_F01_AGR.csv"; ?>';a.download='<?php echo "archivos/FORMATO_" . $_POST['vigencias'] . $_POS['mesReporte'] . "_F01_AGR.csv"; ?>';document.body.appendChild(a);a.click();a.remove()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Exportar txt</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M288 248v28c0 6.6-5.4 12-12 12H108c-6.6 0-12-5.4-12-12v-28c0-6.6 5.4-12 12-12h168c6.6 0 12 5.4 12 12zm-12 72H108c-6.6 0-12 5.4-12 12v28c0 6.6 5.4 12 12 12h168c6.6 0 12-5.4 12-12v-28c0-6.6-5.4-12-12-12zm108-188.1V464c0 26.5-21.5 48-48 48H48c-26.5 0-48-21.5-48-48V48C0 21.5 21.5 0 48 0h204.1C264.8 0 277 5.1 286 14.1L369.9 98c9 8.9 14.1 21.2 14.1 33.9zm-128-80V128h76.1L256 51.9zM336 464V176H232c-13.3 0-24-10.7-24-24V48H48v416h288z"></path>
				</svg>
			</button>
			<?php } ?>
			<button type="button" onclick="location.href='cont-contraloriadpto.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" action="cont-formatof01-agr-reg.php" method="post" enctype="multipart/form-data">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);

		if (!$_POST['oculto']) {
			$_POST['pasos'] = 1;
			$_POST['oculto'] = 1;
			$_POST['reglas'] = 1;
		}
		if (\App\LegacyNumber::of($_POST['reglas']) == 1) {
			$chkchip = " checked";
		} else {
			$chkchip = " ";
		}
		$vact = $vigusu;
		//*** PASO 2
		$sqlr = "select *from configbasica where estado='S'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['nitentidad'] = $row[0];
			$_POST['entidad'] = $row[1];
			$_POST['codent'] = $row[8];
		}
		?>
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto'] ?>">
		<input type="hidden" name="pasos" id="pasos" value="<?php echo $_POST['pasos'] ?>">
		<input type="hidden" name="periodo" id="periodo" value="<?php echo $_POST['periodo'] ?>">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="10">FROMATOFO1_AGR - ADMINISTRACION CENTRAL Y REGALIAS</td>
				<td class="cerrar" style="width:7%;"><a href="info-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%;">Mes Inicial:</td>
				<td style="width:10%;">
					<input type="text" name="fecha" value="<?php echo $_POST['fecha'] ?>" onKeyUp="return tabular(event,this)" id="fecha" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fecha');" class="colordobleclik" autocomplete="off" onChange="" readonly>
				</td>
				<td class="saludo1" style="width:10%;">Mes Final:</td>
				<td style="width:10%;">
					<input type="text" name="fecha2" value="<?php echo $_POST['fecha2'] ?>" onKeyUp="return tabular(event,this)" id="fecha2" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fecha2');" class="colordobleclik" autocomplete="off" onChange="" readonly>
				</td>



				<td class="saludo1" style="width:15%;">
					<span style=" vertical-align:middle; width:10px"> Reglas Chip (Signos)&nbsp;
						<input type="checkbox" name="reglas" id="reglas" class="defaultcheckbox" value="1" <?php echo $chkchip ?>>
					</span>
				</td>
				<td></td>
				<td class="saludo3" style="width:11%;">Codigo Entidad</td>
				<td><input name="codent" type="text" value="<?php echo $_POST['codent'] ?>"></td>
			</tr>
			<tr>
				<td class="saludo3">Nit:</td>
				<td>
					<input type="hidden" name="nivel" value="4">
					<input type="hidden" name="genbal" value=" <?php echo $_POST['genbal'] ?>">
					<input type="text" name="nitentidad" value="<?php echo $_POST['nitentidad'] ?>" style="width:98%;" readonly>
				</td>
				<td class="saludo3">Entidad:</td>
				<td colspan="3">
					<input type="text" name="entidad" value="<?php echo $_POST['entidad'] ?>" style="width:100%;" readonly>
				</td>
				<td colspan="2">
					<input type="button" name="genera" value=" Generar " onClick="generar()">
					<input type="hidden" name="vchip" value="<?php echo $_POST['vchip'] ?>" readonly>
					<input type="hidden" name="gbalance" value="<?php echo $_POST['gbalance'] ?>" readonly>
					<input type="button" name="guardabal" value="Clasificar Cuentas" onClick="guardarbalance()">
					<input name="finalizar" type="button" value="Generar Archivo CSV" onClick="guardarchip()">
				</td>
			</tr>
		</table>
		<div class="subpantallap" style="height:62.2%; width:99.6%; overflow-x:hidden;">
			<?php
			//echo "$_POST[genbal]";
			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final

			$bases = [];
			$usuariosBase = [];
			foreach (array_filter(\App\TenantNetwork::members(), fn ($member) => in_array(mb_strtoupper(trim($member['nombre'])), ['ADMINISTRACIÓN CENTRAL', 'ADMINISTRACION CENTRAL', 'REGALIAS'], true)) as $rowBases) {
				array_push($bases, $rowBases['base']);
				array_push($usuariosBase, $rowBases['usuario']);
			}

			if (\App\LegacyNumber::of($_POST['genbal']) == 1 && \App\LegacyNumber::of($_POST['gbalance']) == 0) {
				//**** para sacar la consulta del balance se necesitan estos datos ********
				//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final
				$oculto = $_POST['oculto'];
				if ($_POST['oculto']) {
					$critcons = " and comprobante_det.tipo_comp <> 19 ";

					$sqlrcc = "select id_cc from centrocosto where entidad='N'";
					$rescc = mysqli_query($linkbd, $sqlrcc);
					while ($rowcc = $rescc instanceof \mysqli_result ? mysqli_fetch_row($rescc) : null) {
						$critcons2 .= " and comprobante_det.centrocosto <> '$rowcc[0]' ";
					}

					$_POST['cuenta1'] = '1';
					$_POST['cuenta2'] = '9999999999999';
					$horaini = date('h:i:s');
					$niveles = [];
					$sqlr = "Select * from nivelesctas  where estado='S' order by id_nivel";
					$resp = mysqli_query($linkbd, $sqlr);
					while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
						$niveles[] = $row[4];
					}
					/*
						ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
						$fechaf1=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha2],$fecha);
						$fechaf2=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
						$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						$fechafa2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
						$f1=$fechafa2;
						$f2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
						$fechafa=$vigusu."-01-01";
						$fechafa2=date('Y-m-d',$fechafa2-((24*60*60)));*/
					/* $mes1=substr($_POST['periodo'],1,2);
						$mes2=substr($_POST['periodo'],3,2);
                        $_POST['mesReporte']= $mes2;
						$_POST['fecha']='01'.'/01/'.$_POST['vigencias'];
						$_POST['fecha2']=intval(date("t",$mes2)).'/'.$mes2.'/'.$_POST['vigencias'];
						//echo "Fechas:".$_POST[fecha].'  '.$_POST[fecha2];
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
						$fechaf1=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'],$fecha);
						$fechaf2=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						//echo "Fechas2:".$fechaf1.'  '.$fechaf2;
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
						$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						$fechafa2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
						$f1=$fechafa2;
						$f2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
						$fechafa=$_POST['vigencias']."-01-01";
						$fechafa2=date('Y-m-d',$fechafa2-((24*60*60))); */

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf1 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$per1 = $fecha[2];

					$_POST['vigencias'] = $fecha[3];

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
					$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

					$_POST['periodo'] = '1' . $per1 . '' . $fecha[2];

					$fechafa2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
					$f1 = $fechafa2;
					$f2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
					$fechafa = $vigusu . "-01-01";
					$fechafa2 = date('Y-m-d', $fechafa2 - ((24 * 60 * 60)));

					//Borrar el balance de prueba anterior
					$sqlr2 = "select distinct digitos, posiciones from nivelesctas where estado='S' ORDER BY id_nivel DESC ";
					$resn = mysqli_query($linkbd, $sqlr2);
					$rown = $resn instanceof \mysqli_result ? mysqli_fetch_row($resn) : null;
					$nivmax = $rown[0];
					$dignivmax = $rown[1];

					echo "<input type='hidden' name='vigencias' value=" . $_POST['vigencias'] . " id='vigencias' style='width:98%;' readonly>";
					echo "<input type='hidden' name='periodo' value=" . $_POST['periodo'] . " id='periodo' style='width:98%;' readonly>";
					//continuar**** creacion balance de prueba
					//$namearch="archivos/".$_SESSION[usuario]."balanceprueba.csv";
					//$Descriptor1 = fopen($namearch,"w+");
					//fputs($Descriptor1,"CODIGO;CUENTA;SALDO ANTERIOR;DEBITO;CREDITO;SALDO FINAL\r\n");
					echo "<table class='inicio' >
								<tr>
									<td colspan='6' class='titulos'>Balance de Prueba</td>
								</tr>";
					echo "<tr>
									<td class='titulos2'>Codigo</td>
									<td class='titulos2'>Cuenta</td>
									<td class='titulos2'>Saldo Anterior</td>
									<td class='titulos2'>Debito</td>
									<td class='titulos2'>Credito</td>
									<td class='titulos2'>Saldo Final</td>
							</tr>";
					$tam = $niveles[\App\LegacyNumber::of($_POST['nivel']) - 1];
					$crit1 = " and left(cuenta,$tam)>='$_POST[cuenta1]' and left(cuenta,$tam)<='$_POST[cuenta2]' ";
					$sqlr2 = "select distinct cuenta,tipo from cuentas where estado ='S' and length(cuenta)=$tam " . $crit1 . " group by cuenta,tipo order by cuenta ";
					$rescta = mysqli_query($linkbd, $sqlr2);
					$i = 0;
					//echo $sqlr2;
					$pctas = [];
					$pctasb[] = [];
					while ($row = $rescta instanceof \mysqli_result ? mysqli_fetch_row($rescta) : null) {
						$pctas[] = $row[0];
						$pctasb["$row[0]"][0] = $row[0];
						$pctasb["$row[0]"][1] = 0;
						$pctasb["$row[0]"][2] = 0;
						$pctasb["$row[0]"][3] = 0;
					}
					$rescta instanceof \mysqli_result ? mysqli_free_result($rescta) : null;
					$tam = $niveles[\App\LegacyNumber::of($_POST['nivel']) - 1];
					//echo "tc:".count($pctas);
					//******MOVIMIENTOS PERIODO
					$sqlr3 = "SELECT DISTINCT
						SUBSTR(comprobante_det.cuenta,1,$tam),
						sum(comprobante_det.valdebito),
						sum(comprobante_det.valcredito)
						FROM comprobante_det, comprobante_cab
						WHERE     comprobante_cab.tipo_comp = comprobante_det.tipo_comp
						AND comprobante_det.numerotipo = comprobante_cab.numerotipo
						AND comprobante_cab.estado = 1
						AND (   comprobante_det.valdebito > 0
						OR comprobante_det.valcredito > 0)
						AND comprobante_cab.fecha BETWEEN '$fechaf1' AND '$fechaf2'
						AND comprobante_det.tipo_comp <> 7 AND comprobante_det.tipo_comp <> 100 AND comprobante_det.tipo_comp <> 102 AND comprobante_det.tipo_comp <> 101 AND comprobante_det.tipo_comp <> 103 AND comprobante_det.tipo_comp<>104 " . $critcons . " " . $critconscierre . "
						AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
						AND comprobante_det.centrocosto like '%$_POST[cc]%'
						GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
						ORDER BY comprobante_det.cuenta";
					/* $res=mysqli_query($linkbd, $sqlr3); */
					// echo $sqlr3;
					foreach ($bases as $key => $base) {
						$linkmulti = conectar_Multi($base, $usuariosBase[$key]);
						$linkmulti->set_charset("utf8");
						$res = mysqli_query($linkmulti, $sqlr3);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$pctasb["$row[0]"][0] = $row[0];
							$pctasb["$row[0]"][2] += $row[1];
							$pctasb["$row[0]"][3] += $row[2];
						}
					}

					//**** SALDO INICIAL ***
					$sqlr3 = "SELECT DISTINCT
						SUBSTR(comprobante_det.cuenta,1,$tam),
						sum(comprobante_det.valdebito)-
						sum(comprobante_det.valcredito)
						FROM comprobante_det, comprobante_cab
						WHERE     comprobante_cab.tipo_comp = comprobante_det.tipo_comp
						AND comprobante_det.numerotipo = comprobante_cab.numerotipo
						AND comprobante_cab.estado = 1
						AND (   comprobante_det.valdebito > 0
						OR comprobante_det.valcredito > 0)
						AND comprobante_det.tipo_comp = 102
						AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
						AND comprobante_det.centrocosto like '%$_POST[cc]%' " . $critcons . " " . $critcons2 . "
						GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
						ORDER BY comprobante_det.cuenta";

					// echo $sqlr3;
					foreach ($bases as $key => $base) {
						$linkmulti = conectar_Multi($base, $usuariosBase[$key]);
						$linkmulti->set_charset("utf8");
						$res = mysqli_query($linkmulti, $sqlr3);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$pctasb["$row[0]"][0] = $row[0];
							$pctasb["$row[0]"][1] += $row[1];
						}
					}
					//*******MOVIMIENTOS PREVIOS PERIODO
					//*******MOVIMIENTOS PREVIOS PERIODO
					if ($fechafa2 >= '2018-01-01') {
						$fecini = '2018-01-01';
						$sqlr3 = "SELECT DISTINCT
							SUBSTR(comprobante_det.cuenta,1,$tam),
							sum(comprobante_det.valdebito)-
							sum(comprobante_det.valcredito)
							FROM comprobante_det, comprobante_cab
							WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
							AND comprobante_det.numerotipo = comprobante_cab.numerotipo
							AND comprobante_cab.estado = 1
							AND (comprobante_det.valdebito > 0
							OR comprobante_det.valcredito > 0)
							AND comprobante_det.tipo_comp <> 100
							AND comprobante_det.tipo_comp <> 101
							AND comprobante_det.tipo_comp <> 103
							AND comprobante_det.tipo_comp <> 104
							AND comprobante_det.tipo_comp <> 102
							AND comprobante_det.tipo_comp <> 7  $critcons $critcons2
							AND comprobante_cab.fecha BETWEEN '$fecini' AND '$fechafa2'
							AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
							AND comprobante_det.centrocosto like '%$_POST[cc]%'
							GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
							ORDER BY comprobante_det.cuenta";
						//echo $sqlr3;
						//  sort($pctasb[]);
						foreach ($bases as $key => $base) {
							$linkmulti = conectar_Multi($base, $usuariosBase[$key]);
							$linkmulti->set_charset("utf8");
							$res = mysqli_query($linkmulti, $sqlr3);
							while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
								$pctasb["$row[0]"][0] = $row[0];
								$pctasb["$row[0]"][1] += $row[1];
							}
						}
					}
					/*$sqlr3="SELECT DISTINCT
						SUBSTR(comprobante_det.cuenta,1,$tam),
						sum(comprobante_det.valdebito)-
						sum(comprobante_det.valcredito)
						FROM comprobante_det, comprobante_cab
						WHERE     comprobante_cab.tipo_comp = comprobante_det.tipo_comp
						AND comprobante_det.numerotipo = comprobante_cab.numerotipo
						AND comprobante_cab.estado = 1
						AND (   comprobante_det.valdebito > 0
						OR comprobante_det.valcredito > 0)
						AND comprobante_det.tipo_comp <> 7
						AND comprobante_cab.fecha BETWEEN '' AND '$fechafa2'
						AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
						AND comprobante_det.centrocosto like '%$_POST[cc]%'
						GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
						ORDER BY comprobante_det.cuenta";
						$res=mysql_query($sqlr3,$linkbd);
						//  echo $sqlr3;
						//  sort($pctasb[]);
						while ($row =mysql_fetch_row($res))
						{
						$pctasb["$row[0]"][0]=$row[0];
						$pctasb["$row[0]"][1]+=$row[1];
						} */
					for ($y = 0; $y < $_POST['nivel']; $y++) {
						if (!isset($niveles[$y - 1])) {
							continue;
						}
						$lonc = count($pctasb);
						//foreach($pctasb as $k => $valores )
						$k = 0;
						// echo "lonc:".$lonc;
						//   while($k<$lonc)
						foreach ($pctasb as $k => $valores) {
							if (strlen($pctasb[$k][0]) >= $niveles[$y - 1]) {
								$ncuenta = substr($pctasb[$k][0], 0, $niveles[$y - 1]);
								if ($ncuenta != '') {
									$pctasb["$ncuenta"][0] = $ncuenta;
									$pctasb["$ncuenta"][1] += $pctasb[$k][1];
									$pctasb["$ncuenta"][2] += $pctasb[$k][2];
									$pctasb["$ncuenta"][3] += $pctasb[$k][3];
									//echo "<br>N:".$niveles[$y-1]." : cuenta:".$k." NC:".$ncuenta."  ".$pctasb["$ncuenta"][1]."  ".$pctasb["$ncuenta"][2]."  ".$pctasb["$ncuenta"][3];
								}
							}
							$k++;
						}
					}
					$sqlr = "create  temporary table usr_session (id int(11),cuenta varchar(20),nombrecuenta varchar(100),saldoinicial double,debito double,credito double,saldofinal double)";
					mysqli_query($linkbd, $sqlr);
					$i = 1;
					foreach ($pctasb as $k => $valores) {
						if (($pctasb[$k][1] < 0 || $pctasb[$k][1] > 0) || ($pctasb[$k][2] < 0 || $pctasb[$k][2] > 0) || ($pctasb[$k][3] < 0 || $pctasb[$k][3] > 0)) {
							$saldofinal = $pctasb[$k][1] + $pctasb[$k][2] - $pctasb[$k][3];
							$nomc = existecuentanicsp($pctasb[$k][0]);
							$nomCuenta = str_replace(",", "", $nomc);
							$sqlr = "insert into usr_session (id,cuenta,nombrecuenta,saldoinicial,debito,credito,saldofinal) values($i,'" . $pctasb[$k][0] . "','" . $nomCuenta . "','" . $pctasb[$k][1] . "','" . $pctasb[$k][2] . "','" . $pctasb[$k][3] . "','" . $saldofinal . "')";
							// $sqlr="insert into usr_session (id,cuenta,nombrecuenta,saldoinicial,debito,credito,saldofinal) values($i,'".$pctasb[$k][0]."','".$nomc."',".$viva.",".$pctasb[$k][2].",".$pctasb[$k][3].",".$saldofinal.")";
							mysqli_query($linkbd, $sqlr);
							//echo "<br>".$sqlr;
							$i += 1;
						}
						//echo "<br>cuenta:".$k."  ".$pctasb[$k][1]."  ".$pctasb[$k][2]."  ".$pctasb[$k][3];
					}
					$sqlr = "select *from usr_session order by cuenta";
					$res = mysqli_query($linkbd, $sqlr);
					$_POST['tsaldoant'] = 0;
					$_POST['tdebito'] = 0;
					$_POST['tcredito'] = 0;
					$_POST['tsaldofinal'] = 0;
					$cuentachipno = [];
					$namearch = "archivos/" . $_SESSION['usuario'] . "balanceprueba-nivel$_POST[nivel].csv";
					$Descriptor1 = fopen($namearch, "w+");
					/* fputs($Descriptor1,"CODIGO;CUENTA;SALDO ANTERIOR;DEBITO;CREDITO;SALDO FINAL\r\n"); */
					$co = 'saludo1a';
					$co2 = 'saludo2';
					while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
						if (strlen($row[1]) == 6) {
							$sqlrchip = "select count(*) from chipcuentas where cuenta=$row[1]";
							$reschip = mysqli_query($linkbd, $sqlrchip);
							$rowchip = $reschip instanceof \mysqli_result ? mysqli_fetch_row($reschip) : null;
							if ($rowchip[0] == 0) {
								$cuentachipno[] = $row[1];
								// $ncuentachipno[]=buscacuenta($row[1]);
							}
						}
						$negrilla = "style='font-weight:bold'";
						if (strlen($row[1]) == ($dignivmax)) {
							// $negrilla=" ";
							//$_POST[tsaldoant]+=$row[3];
							//$_POST[tdebito]+=$row[4];
							//$_POST[tcredito]+=$row[5];
						}
						if ($niveles[\App\LegacyNumber::of($_POST['nivel']) - 1] == strlen($row[1])) {
							$negrilla = " ";
							$_POST['tsaldoant'] = \App\LegacyNumber::of($_POST['tsaldoant']) + ($row[3]);
							$_POST['tdebito'] = \App\LegacyNumber::of($_POST['tdebito']) + ($row[4]);
							$_POST['tcredito'] = \App\LegacyNumber::of($_POST['tcredito']) + ($row[5]);
							$_POST['tsaldofinal'] = \App\LegacyNumber::of($_POST['tsaldofinal']) + ($row[6]);
						}
						echo "<tr class='$co' style='text-transform:uppercase' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
                    onMouseOut=\"this.style.backgroundColor=anterior\" >
                        <td $negrilla>$row[1]</td>
                        <td $negrilla>$row[2]</td>
                        <td $negrilla align='right'>" . number_format((float) ($row[3] ?? 0), 2, ".", ",") . "</td>
                        <td $negrilla align='right'>" . number_format((float) ($row[4] ?? 0), 2, ".", ",") . "</td>
                        <td $negrilla align='right'>" . number_format((float) ($row[5] ?? 0), 2, ".", ",") . "</td>
                        <td $negrilla align='right'>" . number_format((float) ($row[6] ?? 0), 2, ".", ",") . "";
						echo "<input type='hidden' name='dcuentas[]' value= '" . $row[1] . "'>
                            <input type='hidden' name='dncuentas[]' value= '" . $row[2] . "'>
                            <input type='hidden' name='dsaldoant[]' value= '" . round($row[3], 2) . "'>
                            <input type='hidden' name='ddebitos[]' value= '" . round($row[4], 2) . "'>
                            <input type='hidden' name='dcreditos[]' value= '" . round($row[5], 2) . "'>
                            <input type='hidden' name='dsaldo[]' value= '" . round($row[6], 2) . "'>
                        </td>
                    </tr>";
						fputs($Descriptor1, $row[1] . ";" . $row[2] . ";" . number_format((float) ($row[3] ?? 0), 3, ",", "") . ";" . number_format((float) ($row[4] ?? 0), 3, ",", "") . ";" . number_format((float) ($row[5] ?? 0), 3, ",", "") . ";" . number_format((float) ($row[6] ?? 0), 3, ",", "") . "\r\n");
						$aux = $co;
						$co = $co2;
						$co2 = $aux;
						$i = 1 + $i;
					}
					fclose($Descriptor1);
					echo "<tr class='$co'>
			<td colspan='2'>
			</td>
			<td class='$co' align='right'>" . number_format((float) ($_POST['tsaldoant'] ?? 0), 2, ".", ",") . "
				<input type='hidden' name='tsaldoant' value= '$_POST[tsaldoant]'>
			</td>
			<td class='$co' align='right'>" . number_format((float) ($_POST['tdebito'] ?? 0), 2, ".", ",") . "
				<input type='hidden' name='tdebito' value= '$_POST[tdebito]'>
			</td>
			<td class='$co' align='right'>" . number_format((float) ($_POST['tcredito'] ?? 0), 2, ".", ",") . "
				<input type='hidden' name='tcredito' value= '$_POST[tcredito]'>
			</td>
			<td class='$co' align='right'>" . number_format((float) ($_POST['tsaldofinal'] ?? 0), 2, ".", ",") . "
				<input type='hidden' name='tsaldofinal' value= '$_POST[tsaldofinal]'>
			</td>
			</tr>";
					$horafin = date('h:i:s');
					echo "<DIV class='ejemplo'>INICIO:$horaini FINALIZO: $horafin</DIV>";
				}
			?>
				<input type="hidden" name="mesReporte" value="<?php echo $_POS['mesReporte']; ?>">
				<?php
				if (\App\LegacyNumber::of($_POST['vchip']) == 1) {
				?>
					<div class="inicio">
						<div class="titulos">ERROR CUENTAS INEXISTENTES VALIDACION CHIP: <input type="text" name="erroresent" size="5" value="<?php echo count($cuentachipno) ?>" readonly></div>
					<?php
				}
					?>
					</div>
				<?php
			}
			if (\App\LegacyNumber::of($_POST['gbalance']) == 1 && $_POST['gchip'] != '1') {
				$fechab = date('Y-m-d');
				$sqlr = "Delete from chipcarga_cab where vigencia=$_POST[vigencias] and periodo=$_POST[periodo]";
				mysqli_query($linkbd, $sqlr);
				$sqlr = "Delete from chipcarga_det where vigencia=$_POST[vigencias] and periodo=$_POST[periodo]";
				mysqli_query($linkbd, $sqlr);
				$sqlr = "insert into chipcarga_cab (entidad, nombre_entidad, vigencia, fecha, periodo, estado) values ('$_POST[nitentidad]','$_POST[entidad]','$_POST[vigencias]','$fechab','$_POST[periodo]','S') ";
				mysqli_query($linkbd, $sqlr);
				//echo "Error".mysql_error($linkbd);
				$cerror = 0;
				$cexit = 0;
				for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
					$sqlr = "insert into chipcarga_det (entidad, vigencia, periodo, cuenta, saldoinicial, debitos, creditos, saldofinal, saldofincte, saldofincteno) values ('$_POST[nitentidad]','$_POST[vigencias]','$_POST[periodo]'," . $_POST['dcuentas'][$x] . "," . $_POST['dsaldoant'][$x] . "," . $_POST['ddebitos'][$x] . "," . $_POST['dcreditos'][$x] . "," . $_POST['dsaldo'][$x] . ",'','') ";
					if (mysqli_query($linkbd, $sqlr)) {
						$cexit += 1;
					} else {
						$cerror += 1;
						//echo "$sqlr<br>Error".mysql_error($linkbd);
					}
				}
			}
			//**FIN PASO 2
			//***** PASO 3 ****
			//**** FIN PASO 3 ****
			//***** PASO 3 ****
			if (\App\LegacyNumber::of($_POST['gbalance']) == 1) {
				?>
					<div class="subpantalla" style="height:100%;">
						<table class="inicio">
							<tr>
								<td class="titulos" colspan="8">CLASIFICAR CUENTAS</td>
							</tr>
							<tr>
								<td class="titulos2">CUENTA</td>
								<td class="titulos2">NOMBRE</td>
								<td class="titulos2">SALDO INICIAL</td>
								<td class="titulos2">DEBITOS</td>
								<td class="titulos2">CREDITOS</td>
								<td class="titulos2">SALDO FINAL</td>



								<td class="titulos2">CTE

									<input id="todoscte" name="todoscte" type="checkbox" value="1" onClick="checktodos()">

								</td>



								<td class="titulos2">NOCTE <input id="todoscten" name="todoscten" type="checkbox" value="1" onClick="checktodosn()"></td>
							</tr>
							<?php
							$totalsalini = 0;
							$totaldeb = 0;
							$totalcred = 0;
							$totalsalfin = 0;
							$sqlrc = "select distinct cuenta, sum(saldoinicial),sum(debitos), sum(creditos), sum(saldofinal) from chipcarga_det where vigencia=$_POST[vigencias] and periodo=$_POST[periodo] group by cuenta";
							$resc = mysqli_query($linkbd, $sqlrc);

							while ($rowc = $resc instanceof \mysqli_result ? mysqli_fetch_row($resc) : null) {
								$ncta = existecuentanicsp($rowc[0]);
								$nomCuenta = str_replace(",", "", $ncta);
								echo "<tr class='saludo3'><td ><input type='hidden' name='cuentac[]' value='$rowc[0]'>$rowc[0]</td><td >$nomCuenta</td><td><input type='hidden' name='saldoinic[]' value='$rowc[1]'>$rowc[1]</td><td ><input type='hidden' name='debitosc[]' value='$rowc[2]'>$rowc[2]</td><td ><input type='hidden' name='creditosc[]' value='$rowc[3]'>$rowc[3]</td><td ><input type='hidden' name='saldofinc[]' value='$rowc[4]'>$rowc[4]</td>";
								$chk = '';
								$chk2 = '';
								if (strlen($rowc[0]) == 6) {
									$noCorrienteDosDigitos = [16, 17, 18, 27];
									$noCorrienteUnDigito = [3, 4, 5, 6, 7, 8, 9];
									$estaEnArrayNocorrienteDosDigitos = esta_en_array($noCorrienteDosDigitos, substr($rowc[0], 0, 2));
									$estaEnArrayNocorrienteUnDigito = esta_en_array($noCorrienteUnDigito, substr($rowc[0], 0, 1));
									if ($estaEnArrayNocorrienteDosDigitos == 1 || $estaEnArrayNocorrienteUnDigito == 1) {
										$chk2 = "checked";
									} else {
										$chk = "checked";
									}

									/* $ch=esta_en_array($_POST[ctes], $rowc[0]);
			if($ch==1)
			 {
			 $chk="checked";
			 }
		  $ch2=esta_en_array($_POST[nctes], $rowc[0]);
			if($ch2==1)
			 {
			 $chk2="checked";
			 }	*/
									$totalsalini += $rowc[1];
									$totaldeb += $rowc[2];
									$totalcred += $rowc[3];
									$totalsalfin += $rowc[4];
									echo "<td ><center><input type='checkbox' name='ctes[]' value='$rowc[0]' onClick='actdes($rowc[0],1)' $chk></center></td><td><center><input type='checkbox' name='nctes[]' value='$rowc[0]' onClick='actdes($rowc[0],2)' $chk2></center></td></tr>";
								} else {
									echo "<td ></td><td></td></tr>";
								}
							}
							?>
							<tr class="saludo3">
								<td></td>
								<td></td>
								<td><?php echo $totalsalini ?></td>
								<td><?php echo $totaldeb ?></td>
								<td><?php echo $totalcred ?></td>
								<td><?php echo $totalsalfin ?> <input type="hidden" name="gchip" value="<?php //echo $_POST[gchip] 
																										?>"></td>
							</tr>
						</table>
					</div>
					<!-- <div class='inicio'>Guardar y Finalizar Consolidado <input name="finalizar" type="button" value="Finalizar" onClick="guardarchip()" ></div>      -->

					<?php
					if ($_POST['gchip'] == '1') {
						$namearch = "archivos/FORMATO_$_POST[vigencias]$_POS[mesReporte]_F01_AGR.csv";
						$Descriptor1 = fopen($namearch, "w+");
						/* fputs($Descriptor1,"(S) Codigo Contable;(C) Nombre De La Cuenta;(D) Saldo Anterior;(D) Debito;(D) Credito;(D) Saldo Corriente;(D) Saldo No Corriente\r\n"); */
						for ($x = 0; $x < count((array) $_POST['cuentac']); $x++) {
							$signo = cuenta_colocar_signo($_POST['cuentac'][$x]);
							if (strlen($_POST['cuentac'][$x]) == 6) {
								$chk = "";
								$chk2 = "";
								$salfinal = 0;
								$noCorrienteDosDigitos = [16, 17, 18, 27];
								$noCorrienteUnDigito = [3, 4, 5, 6, 7, 8, 9];
								$estaEnArrayNocorrienteDosDigitos = esta_en_array($noCorrienteDosDigitos, substr($_POST['cuentac'][$x], 0, 2));
								$estaEnArrayNocorrienteUnDigito = esta_en_array($noCorrienteUnDigito, substr($_POST['cuentac'][$x], 0, 1));
								$ch = esta_en_array($_POST['ctes'], $_POST['cuentac'][$x]);
								$sq = "SELECT nombre FROM cuentasnicsp WHERE cuenta='" . $_POST['cuentac'][$x] . "'";
								$resc = mysqli_query($linkbd, $sq);
								$rowc = $resc instanceof \mysqli_result ? mysqli_fetch_row($resc) : null;
								$saldoinicial = $_POST['saldoinic'][$x];
								$debitos = $_POST['debitosc'][$x];
								$creditos = $_POST['creditosc'][$x];
								$salfinal = (\App\LegacyNumber::of($saldoinicial) + \App\LegacyNumber::of($debitos) - \App\LegacyNumber::of($creditos));
								if ($_POST['reglas'] == '1') {
									if (substr($_POST['cuentac'][$x], 0, 1) > 1 && substr($_POST['cuentac'][$x], 0, 1) < 5) {
										$saldoinicial = \App\LegacyNumber::of($saldoinicial) * (-1);
										$salfinal = $salfinal * (-1);
									} else {
										/* $saldoinicial=$saldoinicial;
						$salfinal=$salfinal; */
									}
								}
								if ($estaEnArrayNocorrienteDosDigitos == 1 || $estaEnArrayNocorrienteUnDigito == 1) {
									//$ncuentas=substr($_POST['cuentac'][$x],0,1).".".substr($_POST['cuentac'][$x],1,1).".".substr($_POST['cuentac'][$x],2,2).".".substr($_POST['cuentac'][$x],4,2);
									fputs($Descriptor1, "" . $_POST['cuentac'][$x] . ";" . $rowc[0] . ";" . round(\App\LegacyNumber::of($saldoinicial)) . ";" . round(\App\LegacyNumber::of($debitos)) . ";" . round(\App\LegacyNumber::of($creditos)) . ";0;" . round($salfinal) . ";\r\n");
									$chk2 = "checked";
									//echo "<br>D;".$ncuentas.";".abs($saldoinicial).";".round($_POST[debitosc][$x]/1000,0).";".round($_POST[creditosc][$x]/1000,0).";".$salfinal.";".$salfinal.";0";
								}
								// $ch2=esta_en_array($_POST[nctes], $_POST[cuentac][$x]);
								//if($ch2==1)
								else {
									//$salfinal=($_POST[saldoinic][$x]+$_POST[debitosc][$x]-$_POST[creditosc][$x])/1000;

									/* $ncuentas=substr($_POST['cuentac'][$x],0,1).".".substr($_POST['cuentac'][$x],1,1).".".substr($_POST['cuentac'][$x],2,2).".".substr($_POST['cuentac'][$x],4,2);  */
									fputs($Descriptor1, "" . $_POST['cuentac'][$x] . ";" . $rowc[0] . ";" . round(\App\LegacyNumber::of($saldoinicial)) . ";" . round(\App\LegacyNumber::of($debitos)) . ";" . round(\App\LegacyNumber::of($creditos)) . ";" . round($salfinal) . ";0\r\n");
									$chk = "checked";
									//  echo "<br>D;".$ncuentas.";".abs($saldoinicial).";".($_POST[debitosc][$x]/1000).";".($_POST[creditosc][$x]/1000).";".$salfinal.";".$salfinal.";0";
								}
							}
							//fclose($namearch);
						}
					?>
				<?php
					}
				}
				?>

	</form>
	</td>
	</tr>
	<tr>
		<td></td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>