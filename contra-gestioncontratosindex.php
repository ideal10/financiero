<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Contratación</title>
	<script>
		function despliegamodal(_valor, _tip) {
			document.getElementById("bgventanamodal1").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana1').src = "";
			} else {
				switch (_tip) {
					case "1":
						document.getElementById('ventana1').src = "contra-soladquisicionesventana.php";
						break;
					case "2":
						document.getElementById('ventana1').src = "contra-soladquisicionesterceros.php";
						break;
					case "3":
						document.getElementById('ventana1').src = "contra-productos-ventana2.php";
						break;
					case "4":
						var tipo = parent.venguardar.document.getElementById('tipocuenta').value;
						document.getElementById('ventana1').src = "contra-soladquisicionescuentasppto.php?ti=2&ti2=" + tipo;
						break;
					case "5":
						document.getElementById('ventana1').src = "contra-soladquisicionesproyectos.php";
						break;
				}
			}
		}

		function despliegamodalm(_valor, _tip, mensa) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
			} else {
				switch (_tip) {
					case "1":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=Se Guardo la solicitud de Adqusici\xf3n con Exito";
						break;
					case "2":
						document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
						break;
					case "3":
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
						break;
				}
			}
		}

		function cambiobotones1() {
			document.getElementById('bguardar').innerHTML = '<img src="imagenes/guarda.png"  onClick=" parent.venguardar.guardar(\'hidden\');"/>';
			document.getElementById('impre').innerHTML = '<img src="imagenes/print_off.png" alt="Imprimir" style="width:30px;" >';
		}

		function cambiobotones2() {
			document.getElementById('bguardar').innerHTML = '<img src="imagenes/guardad.png" />';
			document.getElementById('impre').innerHTML = '<img src="imagenes/print.png" alt="Imprimir" onClick="parent.venvercdp.pdf()" >';


		}

		function funcionmensaje() {
			parent.venguardar.funcionmensaje();
		}

		function cerrarventanas() {
			document.form2.action = "contra-principal.php";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";

		}
	</script>
	<script type="text/javascript" src="botones.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'contra']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'contra']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" id="bnuevo" onclick="location.href='contra-soladquisicionesindex.php?ind=1'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="parent.venguardar.guardar('hidden')" id="bguardar" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='contra-soladquisicionesbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('contra-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" id="impre" disabled class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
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
	<form name="form2" method="post">
		<?php
		if ($_POST['indindex'] == "") {
			$_POST['indindex'] = $_GET['ind'];
			$_POST['codid'] = $_GET['codid'];
			$cmoff = 'imagenes/sema_rojoOFF.jpg';
			$cmrojo = 'imagenes/sema_rojoON.jpg';
			$cmamarillo = 'imagenes/sema_amarilloON.jpg';
			$cmverde = 'imagenes/sema_verdeON.jpg';

			if ($_POST['indindex'] == 1) {
				$_POST['conven1'] = "contra-soladquisiciones1.php";
				$_POST['conven3'] = "contra-soladquisiciones2.php";
				$_POST['conven4'] = "contra-soladquisiciones3.php";
				$_POST['conven2'] = "contra-soladquisicionescdpver.php?codcdp=0";
				$check1 = "checked";
				$p1luzcem1 = $cmrojo;
				$p1luzcem2 = $cmoff;
				$p1luzcem3 = $cmoff;
				$p2luzcem1 = $cmrojo;
				$p2luzcem2 = $cmoff;
				$p2luzcem3 = $cmoff;
			}
			if ($_POST['indindex'] == 2) {

				$linkbd = conectar_bd();
				$sqlr = "SELECT codcdp,vigencia FROM contrasoladquisiciones WHERE codsolicitud='" . $_POST['codid'] . "'";
				$res = mysql_query($sqlr, $linkbd);
				$row = mysql_fetch_row($res);
				if ($row[0] == "") {
					$p1luzcem1 = $cmoff;
					$p1luzcem2 = $cmamarillo;
					$p1luzcem3 = $cmoff;
					$p2luzcem1 = $cmrojo;
					$p2luzcem2 = $cmoff;
					$p2luzcem3 = $cmoff;
					$_POST['conven2'] = "contra-soladquisicionescdpver.php?codcdp=0";
					$actiblo = "";
				} elseif ($row[0] == "S") {
					$p1luzcem1 = $cmoff;
					$p1luzcem2 = $cmoff;
					$p1luzcem3 = $cmverde;
					$p2luzcem1 = $cmoff;
					$p2luzcem2 = $cmamarillo;
					$p2luzcem3 = $cmoff;
					$_POST['conven2'] = "contra-soladquisicionescdpver.php?codcdp=0";
					$actiblo = "";
				} else {
					$p1luzcem1 = $cmoff;
					$p1luzcem2 = $cmoff;
					$p1luzcem3 = $cmverde;
					$p2luzcem1 = $cmoff;
					$p2luzcem2 = $cmoff;
					$p2luzcem3 = $cmverde;
					$_POST['conven2'] = "contra-soladquisicionescdpver.php?is=" . $row[0] . "&vig=" . $row[1];
					$actiblo = "readonly";
				}
				$_POST['conven1'] = "contra-soladquisicioneseditar.php?codid=" . $_POST['codid'] . "&bloqueo=" . $actiblo;
				$check1 = "checked";
			}
		}
		?>
		<div class="tabscontra" style="height:76.5%; width:99.6%">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?> onClick="cambiobotones1()">
				<label for="tab-1"><img src="<?php echo $p1luzcem1; ?>" width="16" height="16"><img src="<?php echo $p1luzcem2; ?>" width="16" height="16"><img src="<?php echo $p1luzcem3; ?>" width="16" height="16">Datos Prescontractuales</label>
				<div class="content" style="overflow:hidden">
					<IFRAME src="<?php echo $_POST['conven1']; ?>" name="venguardar" marginWidth=0 marginHeight=0 frameBorder=0 id="venguardar" frameSpacing=0 style=" width:100%; height:100%;">
					</IFRAME>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check1; ?> onClick="cambiobotones1()">
				<label for="tab-2"><img src="<?php echo $p1luzcem1; ?>" width="16" height="16"><img src="<?php echo $p1luzcem2; ?>" width="16" height="16"><img src="<?php echo $p1luzcem3; ?>" width="16" height="16">Datos Prescontractuales</label>
				<div class="content" style="overflow:hidden">
					<IFRAME src="<?php echo $_POST['conven3']; ?>" name="venguardar" marginWidth=0 marginHeight=0 frameBorder=0 id="venguardar" frameSpacing=0 style=" width:100%; height:100%;">
					</IFRAME>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check2; ?> onClick="cambiobotones2()">
				<label for="tab-3"><img src="<?php echo $p2luzcem1; ?>" width="16" height="16"><img src="<?php echo $p2luzcem2; ?>" width="16" height="16"><img src="<?php echo $p2luzcem3; ?>" width="16" height="16"> Anexos Precontractuales</label>
				<div class="content">
					<IFRAME src="<?php echo $_POST['conven2']; ?>" name="venvercdp" marginWidth=0 marginHeight=0 frameBorder=0 id="venvercdp" frameSpacing=0 style=" width:100%; height:100%;">
					</IFRAME>

				</div>
			</div>
		</div>
		<div id="bgventanamodal1" class="bgventanamodal">
			<div id="ventanamodal1" class="ventanamodal">
				<a href="javascript:despliegamodal('hidden','0');" style="position: absolute; left: 810px; top: 5px; z-index: 100;"> <img src="imagenes/exit.png" alt="cerrar" width=22 height=22>Cerrar</a>
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana1" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>

		<input type="hidden" name="indindex" id="indindex" value="<?php echo $_POST['indindex']; ?>">
		<input type="hidden" name="codid" id="codid" value="<?php echo $_POST['codid']; ?>">
		<input type="hidden" name="conven1" id="conven1" value="<?php echo $_POST['conven1']; ?>">
		<input type="hidden" name="conven2" id="conven2" value="<?php echo $_POST['conven2']; ?>">
		<input type="hidden" name="conven3" id="conven3" value="<?php echo $_POST['conven3']; ?>">
		<input type="hidden" name="conven4" id="conven4" value="<?php echo $_POST['conven4']; ?>">
	</form>
	</div>
	</div>
</body>

</html>