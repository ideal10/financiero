<?php //V 1000 12/12/16 
?>
<?php
ini_set('max_execution_time', 3600);
require "comun.inc";
require "funciones.inc";
session_start();
//$linkbd=conectar_bd();	

$linkbd_v7 = conectar_v7();
$linkbd_v7->set_charset("utf8");

//$linkbd_concejo = conectar_concejo_V7();

cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private");
date_default_timezone_set("America/Bogota");
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3) - otro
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
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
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

		function excell() {
			document.form2.action = "cont-balanceGeneral-excel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function despliegamodal2(_valor, _nomcu) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "cuentasgral-ventana01.php?vigencia=<?php echo $_SESSION['vigencia'] ?>&objeto=" + _nomcu + "&nobjeto=000";
			}
		}

		function direccionaCuentaGastos(row) {
			var cell = row.getElementsByTagName("td")[0];
			var id = cell.innerHTML;
			var fech = document.getElementById("fecha").value;
			var fech1 = document.getElementById("fecha2").value;
			window.open("cont-auxiliarcuenta.php?cod=" + id + "&fec=" + fech + "&fec1=" + fech1);
		}

		function validar() {
			/* var fech=document.getElementById("fecha").value; */
			var fech1 = document.getElementById("fecha2").value;
			/* var separador1=fech.split("/"); */
			var separador2 = fech1.split("/");
			if (separador2[2] < '2018') {
				alert('Las fechas deben ser mayores del 2017');
			} else {
				document.form2.submit();
			}
		}

		function validaExterno(e) {
			//console.log(e);
			document.form2.oculto.value = '';
			document.form2.externo.value = '1';
			document.form2.consolidado.checked = false;
			document.form2.submit();
		}

		function validaCierre(e) {
			//console.log(e);
			document.form2.oculto.value = '';
			document.form2.cierre.value = '1';
			document.form2.submit();
		}

		function validaConsolidado(e) {
			document.form2.oculto.value = '';
			document.form2.consolidado.value = '1';
			document.form2.cc.value = '';
			document.form2.externo.checked = false;
			document.form2.submit();
		}
		var expanded = false;

		function showCheckboxes() {
			var checkboxes = document.getElementById("checkboxes");
			if (!expanded) {
				checkboxes.style.display = "block";
				expanded = true;
			} else {
				checkboxes.style.display = "none";
				expanded = false;
			}
		}

		/* document.addEventListener("click", function(e)
		{
			var div = document.getElementById("checkboxes");
			console.log(div);
			//obtiendo informacion del DOM para  
			var clic = e.target;
			
			if(div.style.display == "block" && clic != div)
			{
				div.style.display = "none";
			}
		}, true); */
	</script>
	<style type="text/css">
		.multiselect {
			width: 200px;
			float: left;
			padding-left: 10px;
			padding-top: 5px;
		}

		.generar-report {
			float: right;
			padding-right: 30px;
		}

		.selectBox {
			position: relative;
		}

		.selectBox select {
			width: 100%;
			font-weight: bold;
		}

		.overSelect {
			position: absolute;
			left: 0;
			right: 0;
			top: 0;
			bottom: 0;
		}

		#checkboxes {
			display: none;
			border: 1px #dadada solid;
			position: absolute;
			width: 18%;
			overflow-y: scroll;
			z-index: 999999999;
		}

		#checkboxes1 {
			display: none;
			border: 1px #dadada solid;
			position: absolute;
			width: 20%;
			overflow-y: scroll;
			z-index: 9999;
		}

		#checkboxes label,
		#checkboxes1 label {
			display: block;
			background: #ECEFF1;
			border-bottom: 1px solid #CFD8DC;
			font-size: 10px;
		}

		#checkboxes label:last-child,
		#checkboxes1 label:last-child {
			display: block;
			background: #ECEFF1;
			border-bottom: none;
		}

		#checkboxes label:hover,
		#checkboxes1 label:hover {
			background-color: #02aa71;
			cursor: pointer;
		}
	</style>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>
	<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
		<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
	</div>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-balanceGeneral.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('<?php echo htmlspecialchars(App\Storage::uploads()->url("archivos/" . $_SESSION['usuario'] . "balanceprueba-nivel$_POST[nivel].csv", download: true)); ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-estadosfinancieros.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="cont-balanceGeneral.php">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if ($_POST['consolidado'] == '') {
			$chkcomp = ' ';
		} else {
			$chkcomp = ' checked ';
		}
		if ($_POST['cierre'] == '') {
			$chkcierre = ' ';
		} else {
			$chkcierre = ' checked ';
		}
		$_POST['tipocc'] = "";

		if ($_POST['externo'] == '') {
			$chkexterno = ' ';
		} else {
			$chkexterno = ' checked ';
		}
		?>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="8">.: Balance general</td>
				<td class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%;">Nivel:</td>
				<td style="width:12%;">
					<select name="nivel" id="nivel" style="width:80%;" tabindex="1" disabled>
						<?php
						$_POST['nivel'] = 2;
						$niveles = [];
						$sqlr = "Select * from nivelesctas  where estado='S' order by id_nivel";
						$resp = mysqli_query($linkbd_v7, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$niveles[] = $row[4];
							if ($row[0] == $_POST['nivel']) {
								echo "<option value=$row[0] SELECTED>$row[0]</option>";
							} else {
								echo "<option value=$row[0]>$row[0]</option>";
							}
						}
						?>
					</select>
				</td>
				<!-- <td class="saludo1" style="width:10%;">Mes Inicial:</td>
        		<td style="width:10%;">
					<input name="fecha" type="text" id="fecha" title="DD/MM/YYYY" style="width:80%;" value="<?php /*echo $_POST['fecha'];*/ ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" onChange = "" maxlength="10" tabindex="2"/>&nbsp;<a href="#" onClick="displayCalendarFor('fecha');" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
				</td> -->
				<td class="saludo1" style="width:10%;">Fecha:</td>
				<td style="width:10%;">
					<input type="text" name="fecha2" id="fecha2" title="DD/MM/YYYY" style="width:80%;" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" onChange="" maxlength="10" tabindex="4" />&nbsp;<a href="#" onClick="displayCalendarFor('fecha2');" tabindex="5" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
				</td>
				<td>
					<input type="button" name="generar" value="Generar" onClick="validar()" tabindex="13">
				</td>
			</tr>
		</table>
		<input type="hidden" name="tipocc1" value='<?php echo $_POST['tipocc1'] ?>'>
		<input type="hidden" name="oculto" value="1"></td>
		<div class="subpantallap" style="height:62%; width:99.6%; overflow-x:hidden;">
			<?php
			function generarCentroCosto($conector, $tabla, $arreglo)
			{
				$tamArreglo = count($arreglo);
				if ($tamArreglo > 0) {
					$resultado = " and (";
				} else {
					$resultado = " ";
				}

				$tiene = false;
				$unidades = "";
				for ($i = 0; $i < $tamArreglo; $i++) {
					$unidades .= ($arreglo[$i]) . ",";
					if ($i == 0) {
						$resultado .= " $tabla.centrocosto like '$arreglo[$i]'";
					} else {
						$resultado .= " or $tabla.centrocosto like '$arreglo[$i]'";
					}
				}
				$unidades = substr($unidades, 0, -1);
				if ($tamArreglo > 0) {
					$resultado .= " )";
				} else {
					$resultado = " ";
				}
				//$resultado.="$tabla.centrocosto IN ($unidades)";
				return $resultado;
			}
			//echo "tipo :  ".$_POST[tipocc];
			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
			$oculto = $_POST['oculto'];
			if ($_POST['oculto']) {
				$critcons = " and comprobante_det.tipo_comp <> 19 ";

				$sqlrcc = "select id_cc from centrocosto where entidad='N'";
				$rescc = mysqli_query($linkbd_v7, $sqlrcc);
				while ($rowcc = $rescc instanceof \mysqli_result ? mysqli_fetch_row($rescc) : null) {
					$critcons2 .= " and comprobante_det.centrocosto <> '$rowcc[0]' ";
				}

				$vectorBusqueda = explode("-", $_POST['filtros']);
				if ($vectorBusqueda[0] == '') {
					unset($vectorBusqueda);
				}
				$busqueda .= generarCentroCosto("LIKE", "comprobante_det", $vectorBusqueda);

				$ccExterno = '';
				if ($_POST['tipocc'] == 'N') {
					$ccExterno = $_POST['cc'];
					$_POST['cc'] = "";
				}

				if ($_POST['cierre'] == '1') {
					$critconscierre = " ";
				} else {
					$critconscierre = " and comprobante_det.tipo_comp <> 13 ";
				}
				//echo $critcons;
				$horaini = date('h:i:s');

				/* preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/",$_POST['fecha'],$fecha);
				$fechaf1=$fecha[3]."-".$fecha[2]."-".$fecha[1]; */

				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
				$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$vigAc = $fecha[3];
				$vigA = $fecha[3] - 1;
				$fechaf3 = $vigA . "-" . $fecha[2] . "-" . $fecha[1];

				/* preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/",$_POST['fecha'],$fecha);
				$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];

				$fechafa2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
				$f1=$fechafa2;	
				$f2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
				$fechafa=$vigusu."-01-01";
				$fechafa2=date('Y-m-d',$fechafa2-((24*60*60))); */

				//Borrar el balance de prueba anterior
				$sqlr2 = "select distinct digitos, posiciones from nivelesctas where estado='S' ORDER BY id_nivel DESC ";
				$resn = mysqli_query($linkbd_v7, $sqlr2);
				$rown = $resn instanceof \mysqli_result ? mysqli_fetch_row($resn) : null;
				$nivmax = $rown[0];
				$dignivmax = $rown[1];
				//continuar**** creacion balance de prueba
				//fputs($Descriptor1,"CODIGO;CUENTA;SALDO ANTERIOR;DEBITO;CREDITO;SALDO FINAL\r\n");

				echo "<table class='inicio' ><tr><td colspan='6' class='titulos'>Balance de Prueba</td></tr>";
				echo "<tr>
						<td class='titulos2'>Codigo</td>
						<td class='titulos2'>Cuenta</td>
						<td class='titulos2'>$vigAc</td>
						<td class='titulos2'>$vigA</td>
					</tr>";
				$tam = $niveles[$_POST['nivel'] - 1];
				if (empty($_POST['cuenta1']) || empty($_POST['cuenta2'])) {
					$_POST['cuenta1'] = "1";
					$_POST['cuenta2'] = "99999999999";
				}

				$crit1 = " and left(cuenta,$tam)>='$_POST[cuenta1]' and left(cuenta,$tam)<='$_POST[cuenta2]' ";
				$sqlr2 = "select distinct cuenta,tipo from cuentasnicsp where estado ='S'  and length(cuenta)=$tam " . $crit1 . " group by cuenta,tipo order by cuenta ";
				$rescta = mysqli_query($linkbd_v7, $sqlr2);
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
				$tam = $niveles[$_POST['nivel'] - 1];
				//echo "tc:".count($pctas);
				//******MOVIMIENTOS PERIODO
				/* $sqlr3="SELECT DISTINCT
        		SUBSTR(comprobante_det.cuenta,1,$tam),
        		sum(comprobante_det.valdebito),
        		sum(comprobante_det.valcredito)
     			FROM comprobante_det, comprobante_cab
				WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
				AND comprobante_det.numerotipo = comprobante_cab.numerotipo
				AND comprobante_cab.estado = 1
				AND (comprobante_det.valdebito > 0
				OR comprobante_det.valcredito > 0)
				AND comprobante_cab.fecha BETWEEN '$fechaf1' AND '$fechaf2'
				AND comprobante_det.tipo_comp <> 7 AND comprobante_det.tipo_comp <> 102 AND comprobante_det.tipo_comp <> 100 AND comprobante_det.tipo_comp <> 101 AND comprobante_det.tipo_comp <> 103 AND comprobante_det.tipo_comp<>104 ".$critcons." ".$critconscierre."
				AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
				$busqueda
				GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
				ORDER BY comprobante_det.cuenta";
				//compara si no es una entidad externa
			
				$res = mysqli_query($linkbd_v7, $sqlr3);
				// echo $sqlr3;
			
				while ($row = mysqli_fetch_row($res))
				{
					$pctasb["$row[0]"][0]=$row[0];
					$pctasb["$row[0]"][2]=$row[1];
					$pctasb["$row[0]"][3]=$row[2];
				} */

				$sqlrTipoComp = "SELECT codigo FROM tipo_comprobante WHERE codigo=102";
				$resTipoComp = mysqli_query($linkbd_v7, $sqlrTipoComp);
				$rowTipoComp = $resTipoComp instanceof \mysqli_result ? mysqli_fetch_row($resTipoComp) : null;
				if ($rowTipoComp[0] != '') {
					$tipo_comp = 102;
				} else {
					$tipo_comp = 7;
				}
				//**** SALDO INICIAL ***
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
				AND comprobante_det.tipo_comp = $tipo_comp 
				AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'   
				$busqueda " . $critcons . " " . $critcons2 . "
				GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
				ORDER BY comprobante_det.cuenta";
				$res = mysqli_query($linkbd_v7, $sqlr3);
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					$pctasb["$row[0]"][0] = $row[0];
					$pctasb["$row[0]"][1] = $row[1];
					$pctasb["$row[0]"][2] = $row[1];
				}

				//*******MOVIMIENTOS PREVIOS PERIODO
				if ($fechaf2 >= '2018-01-01') {
					$fecini = '2018-01-01';
					$sqlr3 = "SELECT DISTINCT
					SUBSTR(comprobante_det.cuenta,1,$tam),
					sum(comprobante_det.valdebito)-
					sum(comprobante_det.valcredito)
					FROM comprobante_det, comprobante_cab
					WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
					AND comprobante_det.numerotipo = comprobante_cab.numerotipo
					AND comprobante_cab.estado = 1
					AND comprobante_det.tipo_comp <> 100
					AND comprobante_det.tipo_comp <> 101
					AND comprobante_det.tipo_comp <> 103
					AND comprobante_det.tipo_comp <> 102
					AND comprobante_det.tipo_comp <> 104
					AND comprobante_det.cuenta!=''
					AND (comprobante_det.valdebito > 0
					OR comprobante_det.valcredito > 0) 
					AND comprobante_det.tipo_comp <> 7 $critcons $critcons2
					AND comprobante_cab.fecha BETWEEN '$fecini' AND '$fechaf2'
					AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
					$busqueda
					GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
					ORDER BY comprobante_det.cuenta";

					$res = mysqli_query($linkbd_v7, $sqlr3);
					while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
						$pctasb["$row[0]"][0] = $row[0];
						$pctasb["$row[0]"][1] += $row[1];
					}

					$sqlr3 = "SELECT DISTINCT
					SUBSTR(comprobante_det.cuenta,1,$tam),
					sum(comprobante_det.valdebito)-
					sum(comprobante_det.valcredito)
					FROM comprobante_det, comprobante_cab
					WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
					AND comprobante_det.numerotipo = comprobante_cab.numerotipo
					AND comprobante_cab.estado = 1
					AND comprobante_det.tipo_comp <> 100
					AND comprobante_det.tipo_comp <> 101
					AND comprobante_det.tipo_comp <> 103
					AND comprobante_det.tipo_comp <> 102
					AND comprobante_det.tipo_comp <> 104
					AND comprobante_det.cuenta!=''
					AND (comprobante_det.valdebito > 0
					OR comprobante_det.valcredito > 0) 
					AND comprobante_det.tipo_comp <> 7 $critcons $critcons2
					AND comprobante_cab.fecha BETWEEN '$fecini' AND '$fechaf3'
					AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
					$busqueda
					GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
					ORDER BY comprobante_det.cuenta";

					$res = mysqli_query($linkbd_v7, $sqlr3);
					while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
						$pctasb["$row[0]"][0] = $row[0];
						$pctasb["$row[0]"][2] += $row[1];
					}
				}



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
								//echo "<br>N:".$niveles[$y-1]." : cuenta:".$k." NC:".$ncuenta."  ".$pctasb["$ncuenta"][1]."  ".$pctasb["$ncuenta"][2]."  ".$pctasb["$ncuenta"][3];	
							}
						}
						$k++;
					}
				}
				$sqlr = "create  temporary table usr_session (id int(11),cuenta varchar(20),nombrecuenta varchar(100),saldofinal double, saldofinalant double)";
				mysqli_query($linkbd_v7, $sqlr);
				$i = 1;
				foreach ($pctasb as $k => $valores) {
					if (($pctasb[$k][1] < 0 || $pctasb[$k][1] > 0)) {
						$saldofinal = $pctasb[$k][1];
						$nomc = existecuentanicsp($pctasb[$k][0]);
						/*if($nomc=='')
						{
							$nomc=existecuentanicsp($pctasb[$k][0]);
						}*/
						$sqlr = "insert into usr_session (id,cuenta,nombrecuenta,saldofinal, saldofinalant) values($i,'" . $pctasb[$k][0] . "','" . $nomc . "'," . $saldofinal . ", " . $pctasb[$k][2] . ")";
						mysqli_query($linkbd_v7, $sqlr);
						//echo "<br>".$sqlr;
						$i += 1;
					}
					//echo "<br>cuenta:".$k."  ".$pctasb[$k][1]."  ".$pctasb[$k][2]."  ".$pctasb[$k][3];	
				}
				$sqlr = "select *from usr_session order by cuenta";
				$res = mysqli_query($linkbd_v7, $sqlr);
				$_POST['tsaldofinal'] = 0;
				$_POST['tsaldofinalant'] = 0;
				$namearch = "archivos/" . $_SESSION['usuario'] . "balanceprueba-nivel$_POST[nivel].csv"; // @storage-path
				$Descriptor1 = fopen('php://temp', 'w+');
				fputs($Descriptor1, "CODIGO;CUENTA;SALDO ANTERIOR;DEBITO;CREDITO;SALDO FINAL\r\n");
				$co = 'zebra1';
				$co2 = 'zebra2';
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					$negrilla = "style='font-weight:bold'";
					$puntero = "";
					$dobleclick = "";

					if ($niveles[$_POST['nivel'] - 1] == strlen($row[1])) {
						$negrilla = " ";
						$puntero = "style=\"cursor: hand\" ";
						$dobleclick = "ondblclick='direccionaCuentaGastos(this)'";
						$_POST['tsaldofinal'] += $row[3];
						$_POST['tsaldofinalant'] += $row[4];
					}
					//echo $cursor."<br>";
					echo "<tr class='$co' $puntero text-rendering: optimizeLegibility; $dobleclick>
							<td $negrilla >$row[1]</td>
							<td $negrilla>$row[2]</td>
							<td $negrilla align='right'>" . number_format((float) ($row[3] ?? 0), 2, ".", ",") . "</td>
							<td $negrilla align='right'>" . number_format((float) ($row[4] ?? 0), 2, ".", ",") . "";
					echo "<input type='hidden' name='dcuentas[]' value= '" . $row[1] . "'> 
							<input type='hidden' name='dncuentas[]' value= '" . $row[2] . "'>
							<input type='hidden' name='dsaldo[]' value= '" . number_format((float) ($row[3] ?? 0), 2, ",", ".") . "'><input type='hidden' name='dsaldoant[]' value= '" . number_format((float) ($row[4] ?? 0), 2, ",", ".") . "'></td>
						</tr>";
					fputs($Descriptor1, $row[1] . ";" . $row[2] . ";" . number_format((float) ($row[3] ?? 0), 3, ",", "") . ";" . number_format((float) ($row[4] ?? 0), 3, ",", "") . "\r\n");
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
					$i = 1 + $i;
				}
				App\Storage::uploads()->writeStream($namearch, $Descriptor1);
				fclose($Descriptor1);
				echo "<tr class='$co'>
						<td colspan='2'></td>
						<td class='$co' align='right'>" . number_format((float) ($_POST['tsaldofinal'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tsaldofinal' value= '$_POST[tsaldofinal]'></td>
						<td class='$co' align='right'>" . number_format((float) ($_POST['tsaldofinalant'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tsaldofinalant' value= '$_POST[tsaldofinalant]'></td>
						</tr>";
				$horafin = date('h:i:s');
				echo "<DIV class='ejemplo'>INICIO:$horaini FINALIZO: $horafin</DIV>";
			}
			?>
		</div>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>
	<script type="text/javascript">
		let ftr = document.getElementById('filtros').value;

		jQuery(function($) {
			if (jQuery) {
				var countChecked = function() {
					var texto = "";
					$("input[name=tipocc]:checked").each(
						function() {
							texto += ($(this).attr('class')) + "-";
						}
					);
					if (texto == '') {
						$("#texto").text("Selecciona...");
					} else {
						$("#texto").text(texto.substring(0, texto.length - 1));
						$('input[name=filtros]').val(texto.substring(0, texto.length - 1));
					}
				};
				countChecked();
				$("input[name=tipocc][type=checkbox]").on("click", countChecked);

				if (ftr) {
					let texto = ftr;
					$("#texto").text(texto.substring(0, texto.length));
				}
				console.log('filtros: ' + ftr);

			}
		});

		$(document).on("click", function(e) {

			var container = $("#multiselct");

			if (!container.is(e.target) && container.has(e.target).length === 0) {
				//Se ha pulsado en cualquier lado fuera de los elementos contenidos en la variable container
				$('#checkboxes', this).css('visibility', 'hidden');

				//Fuente: https://www.iteramos.com/pregunta/18306/haga-clic-fuera-de-menu-para-cerrar-en-jquery  

			} else {
				$('#checkboxes', this).css('visibility', 'visible');
			}
		});
	</script>
	</div>
	</div>
</body>

</html>