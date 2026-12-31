<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;

header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "validaciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function guardar() {
			if (document.form2.vigencia.value != '' && document.form2.fecha.value != '' && document.form2.objeto.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}

		function validar(formulario) {
			document.form2.action = "presu-cdp.php";
			document.form2.submit();
		}

		function validar2(formulario) {
			document.form2.chacuerdo.value = 2;
			document.form2.action = "presu-cdp.php";
			document.form2.submit();
		}

		function validaimport(formulario) {
			document.form2.import.value = 1;
			document.form2.action = "teso-superavit.php";
			document.form2.submit();
		}

		function protocoloimport() {
			document.form2.action = "teso-superavit-import.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function validarcdp() {
			valorp = document.getElementById("valor").value;
			nums = quitarpuntos(valorp);
			if (nums < 0 || nums > parseFloat(document.form2.saldo.value)) {
				alert('Valor Superior al Disponible ' + document.form2.saldo.value);
				document.form2.cuenta.select();
				document.form2.cuenta.focus();
			}
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = 2;
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.cuenta.value != "" && parseFloat(document.form2.valor.value) >= 0) {
				document.form2.agregadet.value = 1;
				//document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.chacuerdo.value = 2;
				document.form2.elimina.value = variable;
				//eli=document.getElementById(elimina);
				document.getElementById('elimina').value = variable;
				//eli.value=elimina;
				//vvend.value=variable;
				document.form2.submit();
			}
		}

		function pdf() {
			document.form2.action = "pdfcdispre.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function finaliza() {
			if (confirm("Confirme Guardando el Documento, al completar el Proceso")) {
				document.form2.fin.value = 1;
				document.form2.fin.checked = true;
			} else {
				document.form2.fin.value = 0;
				document.form2.fin.checked = false;
			}

		}

		function capturaTecla(e) {
			var tcl = (document.all) ? e.keyCode : e.which;
			if (tcl == 115) {
				alert(tcl);
				return tabular(e, elemento);
			}
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-superavit.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscasuperavit.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" <?php if ($_POST['oculto'] == 2) { ?> onClick="pdf()" <?php } ?> class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="teso-superavit.php" enctype="multipart/form-data">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$_POST['vigencia'] = vigencia_usuarios($_SESSION['cedulausu']);
		$vigencia = $vigusu;
		if (!$_POST['oculto']) {
			//$_POST[vigencia]=$_SESSION[vigencia]; 	
			$fec = date("d/m/Y");
			$_POST['fecha'] = $fec;
			$_POST['cuentaing'] = 0;
			$_POST['cuentagas'] = 0;
			$_POST['cuentaing2'] = 0;
			$_POST['cuentagas2'] = 0;
			$sqlr = "select max(consvigencia) from pptosuperavit where vigencia=$_POST[vigencia] ";
			$res = mysqli_query($linkbd, $sqlr);
			//echo $sqlr;
			$r = ($res ? mysqli_fetch_row($res) : null);
			$maximo = $r[0];
			if (!$maximo) {
				$_POST['numero'] = 1;
			} else {
				$_POST['numero'] = $maximo + 1;
			}
		}
		//**** busca cuenta
		if ($_POST['bc'] != '') {
			$tipo = substr($_POST['cuenta'], 0, 1);
			$nresul = buscacuentapres($_POST['cuenta'], $tipo);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
				//$sqlr="select *from pptocuentaspptoinicial where cuenta='$_POST[cuenta]' and vigencia=".$_POST[vigencia];
				$sqlr = "select *from pptocuentas where cuenta='$_POST[cuenta]' and (vigencia=" . $vigusu . " or   vigenciaf=$vigusu)";
				// echo $sqlr;
				$res = mysqli_query($linkbd, $sqlr);
				$row = ($res ? mysqli_fetch_row($res) : null);
				//$_POST[saldo]=$row[6];	
				$vigenciai = $row[25];
				$clasifica = $row[29];
				$vsal = consultasaldo($_POST['cuenta'], $vigenciai, $vigusu);
				$_POST['saldo'] = $vsal;
				$ind = substr($_POST['cuenta'], 0, 1);
				//$reg=	substr($_POST[cuenta],0,1);		
				if ($ind == 'R' || $ind == 'r') {
					$ind = substr($_POST['cuenta'], 1, 1);
					$criterio = "and (pptocuentas.vigencia=" . $vigusu . " or  pptocuentas.vigenciaf=$vigusu) ";
					$reg = 'R';
				} else {
					$reg = '';
					$criterio = " and pptocuentas.vigencia=" . $vigusu . " ";
				}
				if ($clasifica == 'funcionamiento') {
					$sqlr = "select pptocuentas.futfuentefunc,pptocuentas.pptoinicial,pptofutfuentefunc.nombre from pptocuentas,pptofutfuentefunc where pptocuentas.cuenta='$_POST[cuenta]'  and pptocuentas.futfuentefunc=pptofutfuentefunc.codigo " . $criterio;
					$_POST['tipocuenta'] = 2;
				}
				if ($clasifica == 'deuda') {
					$sqlr = "select pptocuentas.futfuenteinv,pptocuentas.pptoinicial,pptofutfuenteinv.nombre from pptocuentas,pptofutfuenteinv where pptocuentas.cuenta='$_POST[cuenta]' and pptofutfuenteinv.codigo=pptocuentas.futfuenteinv " . $criterio;
					$_POST['tipocuenta'] = 3;
				}
				if ($clasifica == 'inversion') {
					$sqlr = "select pptocuentas.futfuenteinv,pptocuentas.pptoinicial,pptofutfuenteinv.nombre from pptocuentas,pptofutfuenteinv where pptocuentas.cuenta='$_POST[cuenta]' and pptofutfuenteinv.codigo=pptocuentas.futfuenteinv " . $criterio;
					$_POST['tipocuenta'] = 4;
				}
				// echo $sqlr." ".$clasifica;
				$res = mysqli_query($linkbd, $sqlr);
				$row = ($res ? mysqli_fetch_row($res) : null);
				if ($row[1] != '' || $row[1] != 0) {
					// $_POST[cfuente]=$row[0];
					// $_POST[fuente]=buscafuenteppto($_POST[cuenta],$vigusu);;
					$_POST['valor'] = 0;
					//$_POST[saldo]=$row[1];			  
				} else {
					// $_POST[cfuente]="";
					// $_POST[fuente]=""; 
					/* $_POST[cfuente]="";
							$_POST[fuente]="";
							$_POST[valor]="";			  
							$_POST[saldo]="";
							$_POST[cuenta]="";			  
							$_POST[ncuenta]="";*/
				}
			} else {
				$_POST['ncuenta'] = "";
				$_POST['fuente'] = "";
				$_POST['cfuente'] = "";
				$_POST['valor'] = "";
				$_POST['saldo'] = "";
			}
			echo "<script>document.form2.bc.value='';</script>";
		}
		?>
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto'] ?>" />
		<table class="inicio" width="80%">
			<tr>
				<td style="width:95%;" class="titulos" colspan="6">.: Superavit </td>
				<td style="width:5%;" class="cerrar"><a href="presu-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:5%;">Vigencia:</td>
				<td style="width:5%;">
					<input style="width:100%;" type="text" name="vigencia" value="<?php echo $_POST['vigencia'] ?>" readonly>
				</td>
				<td class="saludo1" style="width:5%;">Numero:</td>
				<td style="width:8%;">
					<input style="width:100%;" name="numero" type="text" id="numero" value="<?php echo $_POST['numero'] ?>" readonly>
				</td>
				<td class="saludo1" style="width:5%;">Fecha: </td>
				<td>
					<input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" onchange="" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10">
					<a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png"></a>
					<input type="hidden" name="chacuerdo" value="1">
				</td>
			</tr>
			<tr>
				<td class="saludo1">Objeto:</td>
				<td style="width:100%;" colspan="6">
					<input name="objeto" type="text" id="objeto" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['objeto'] ?>" style="width:60%">
				</td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="7">.: Importar Cuentas Superavit</td>
			</tr>
			<tr>
				<td width="15%" class="saludo1">Seleccione Archivo: </td>
				<td width="15%">
					<input type="file" name="archivotexto" id="archivotexto">
				</td>
				<td colspan="7">
					<input type="button" name="generar" value="Subir Archivo" onClick="validaimport()">
					<input type="hidden" name="import" id="import" value="<?php echo $_POST['import'] ?>">
					<input type="button" name="protocolo" value="Descargar Formato de Importacion" onClick="protocoloimport()">
				</td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td colspan="8" class="titulos">Cuentas
				</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:5%;">Cuenta:</td>
				<td valign="middle" style="width:10%;">
					<input type="text" id="cuenta" name="cuenta" style="width:80%;" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();">
					<input type="hidden" value="" name="bc" id="bc"><a href="#" onClick="mypop=window.open('cuentasppto-ventana.php?ti=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png"></a>
				</td>
				<td style="width:20%;" colspan="3">
					<input name="ncuenta" id="ncuenta" type="text" style="width:100%;" value="<?php echo $_POST['ncuenta'] ?>" readonly>
				</td>
				<td style="width:60%;"></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:5%;">Valor:
				</td>
				<td style="width:10%;">
					<input id="valor" name="valor" type="text" value="<?php echo $_POST['valor'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="" onKeyDown="return tabular(event,this)" onBlur="">
				</td>
				<td class="saludo1" style="width:5%;">Saldo:
				</td>
				<td style="width:10%;">
					<input name="saldo" type="text" id="saldo" onKeyPress="javascript:return solonumeros(event)" style="width:100%;" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['saldo'] ?>" readonly>
				</td>
				<td style="width:5%;">
					<input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle()">
					<input type="hidden" value="0" name="agregadet">
				</td>
			</tr>
		</table>
		<table class="inicio" width="99%">
			<tr>
				<td class="titulos" colspan="5">Detalle CDP</td>
			</tr>
			<tr>
				<td class="titulos2">Cuenta</td>
				<td class="titulos2">Nombre Cuenta</td>
				<td class="titulos2">Fuente</td>
				<td class="titulos2">Valor</td>
				<td class="titulos2"><img src="imagenes/del.png"></td>
			</tr>
			<?php
			if ($_POST['import'] == 1) {
				unset($_POST['dcuentas'][$posi]);
				unset($_POST['dncuentas'][$posi]);
				unset($_POST['dcfuentes'][$posi]);
				unset($_POST['dgastos'][$posi]);
				$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
				$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
				$_POST['dcfuentes'] = is_array($_POST['dcfuentes']) ? array_values($_POST['dcfuentes']) : null;
				$_POST['dgastos'] = is_array($_POST['dgastos']) ? array_values($_POST['dgastos']) : null;
				if (is_uploaded_file($_FILES['archivotexto']['tmp_name'])) {
					$archivo = App\Storage::temporaryCopy(fopen($_FILES['archivotexto']['tmp_name'], 'rb'), $_FILES['archivotexto']['name']);
					$archivoF = $archivo;
					if (is_file($archivoF)) {
						$subio = 1;
					} else {
						echo "El archivo NO se subio correctamente ";
					}
				}
				$objPHPExcel = IOFactory::load("$archivo");
				foreach ($objPHPExcel->getWorksheetIterator() as $worksheet) {
					$worksheetTitle     = $worksheet->getTitle();
					$highestRow         = $worksheet->getHighestRow(); // e.g. 10
					$highestColumn      = $worksheet->getHighestColumn(); // e.g 'F'
					$highestColumnIndex = Coordinate::columnIndexFromString($highestColumn);
					$nrColumns = ord($highestColumn[0]) - 64;
					for ($row = 3; $row <= $highestRow; ++$row) {
						echo "<tr class='$co'>";
						$cell = $worksheet->getCell([1, $row]);
						$val1 = trim($cell->getValue());
						//$val1 = str_replace(".", "",$val1);
						$cell = $worksheet->getCell([2, $row]);
						$val2 = mb_convert_encoding($cell->getValue(), 'ISO-8859-1');
						$cell = $worksheet->getCell([3, $row]);
						$val3 = $cell->getValue();
						$cell = $worksheet->getCell([4, $row]);
						$val4 = $cell->getValue();
						$_POST['dcuentas'][] = $val1;
						$_POST['dncuentas'][] = $val2;
						$_POST['dcfuentes'][] = $val3;
						if ($val4 == '' || $val4 == '0') {
							$_POST['dgastos'][] = 0;
						} else {
							$_POST['dgastos'][] = $val4;
						}
					}
					echo count((array) $_POST['dcuentas']);
				}
				echo "
						<script>
							document.form2.import.value=2;
						</script>";
			}
			if ($_POST['elimina'] != '') {
				$posi = $_POST['elimina'];
				//echo "<TR><TD>ENTROS :".$_POST[elimina]." $posi</TD></TR>";
				$cuentagas = 0;
				$cuentaing = 0;
				$diferencia = 0;
				// array_splice($_POST[dcuentas],$posi, 1);
				unset($_POST['dcuentas'][$posi]);
				unset($_POST['dncuentas'][$posi]);
				unset($_POST['dgastos'][$posi]);
				unset($_POST['dcfuentes'][$posi]);
				unset($_POST['dfuentes'][$posi]);
				$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
				$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
				$_POST['dgastos'] = is_array($_POST['dgastos']) ? array_values($_POST['dgastos']) : null;
				$_POST['dfuentes'] = is_array($_POST['dfuentes']) ? array_values($_POST['dfuentes']) : null;
				$_POST['dcfuentes'] = is_array($_POST['dcfuentes']) ? array_values($_POST['dcfuentes']) : null;
				$_POST['elimina'] = '';
			}
			if ($_POST['agregadet'] == '1') {
				$ch = esta_en_array($_POST['dcuentas'], $_POST['cuenta']);
				if ($ch != '1') {
					$cuentagas = 0;
					$cuentaing = 0;
					$diferencia = 0;
					$_POST['dcuentas'][] = $_POST['cuenta'];
					$_POST['dncuentas'][] = $_POST['ncuenta'];
					$_POST['dfuentes'][] = $_POST['fuente'];
					$_POST['dcfuentes'][] = $_POST['cfuente'];
					$_POST['dgastos'][] = $_POST['valor'];
					$_POST['agregadet'] = 0;
					echo "
							<script>
								//document.form2.cuenta.focus();	
								document.form2.cuenta.value='';
								document.form2.ncuenta.value='';
								document.form2.fuente.value='';
								document.form2.cfuente.value='';				
								//document.form2.cuenta.select();
								document.form2.cuenta.focus();	
							</script>";
				} else {
					echo "
							<script>
								alert('Ya existe este Rubro en los detalles');
							</script>";
				}
			}
			?>
			<input type='hidden' name='elimina' id='elimina'>
			<?php
			//echo "<TR><TD>t :".$_POST[dcuentas][0]."</TD></TR>";
			for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
				echo "
						<tr>
							<td class='saludo2'>
								<input name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "' type='text' size='20' readonly>
							</td>
							<td class='saludo2'>
								<input name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "' type='text' size='80' readonly>
							</td>
							<td class='saludo2'>
								<input name='dcfuentes[]' value='" . $_POST['dcfuentes'][$x] . "' type='hidden'>
								<input name='dfuentes[]' value='" . $_POST['dfuentes'][$x] . "' type='text' size='45' readonly>
							</td>
							<td class='saludo2'>
								<input name='dgastos[]' value='" . $_POST['dgastos'][$x] . "' type='text' size='15' onDblClick='llamarventana(this,$x)' readonly>
							</td>
							<td class='saludo2'>
								<a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a>
							</td>
						</tr>";
				//$cred= $vc[$x]*1;
				$gas = $_POST['dgastos'][$x];
				//$cred=number_format($cred,2,".","");
				//$deb=number_format($deb,2,".","");
				$gas = $gas;
				$cuentagas = $cuentagas + $gas;
				$_POST['cuentagas2'] = $cuentagas;
				$total = number_format((float) ($total ?? 0), 2, ",", "");
				$_POST['cuentagas'] = number_format((float) ($cuentagas ?? 0), 2, ".", ",");
				$resultado = convertir($_POST['cuentagas2']);
				$_POST['letras'] = $resultado . " Pesos";
			}
			echo "<tr><td ></td><td colspan='1'></td><td class='saludo1'></td><td class='saludo1'><input id='cuentagas' name='cuentagas' value='$_POST[cuentagas]' readonly><input id='cuentagas2' name='cuentagas2' value='$_POST[cuentagas2]' type='hidden'><input id='letras' name='letras' value='$_POST[letras]' type='hidden'></td></tr>";
			echo "<tr><td class='saludo1'>Son:</td><td class='saludo1' colspan= '4'>$resultado</td></tr>";
			?>
		</table>
		<?php
		//***************PARTE PARA INSERTAR Y ACTUALIZAR LA INFORMACION
		$oculto = $_POST['oculto'];
		if ($_POST['oculto'] == '2') {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
			$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
			if ($bloq >= 1) {
				$sqlr = "select count(*) from pptosuperavit where vigencia='$_POST[vigencia]' and consvigencia=$_POST[numero]";
				$res = mysqli_query($linkbd, $sqlr);
				//echo $sqlr;
				while ($r = ($res ? mysqli_fetch_row($res) : null)) {
					$numerorecaudos = $r[0];
				}
				if ($numerorecaudos == 0) {
					$nr = "1";
					//************** modificacion del presupuesto **************
					$sqlr = "insert into pptocomprobante_cab(numerotipo,tipo_comp,fecha,concepto,vigencia,total_debito,total_credito,diferencia,estado) values($_POST[numero],24,'$fechaf','$_POST[objeto]',$_POST[vigencia],'$_POST[cuentagas2]',0,0,'1')";
					mysqli_query($linkbd, $sqlr);
					$sqlr = "insert into pptosuperavit (vigencia,consvigencia,fecha,valor,estado,objeto) values($_POST[vigencia],$_POST[numero],'$fechaf','$_POST[cuentagas2]','S','$_POST[objeto]')";
					// echo $sqlr."<br>";
					if (!mysqli_query($linkbd, $sqlr)) {
						echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b> <img src='imagenes\alert.png'> </b></font></p>";
						//$e =mysqli_error($respquery);
						echo "Ocurri� el siguiente problema:<br>";
						//echo htmlentities($e['message']);
						echo "<pre>";
						///echo htmlentities($e['sqltext']);
						// printf("\n%".($e['offset']+1)."s", "^");
						echo "</pre></center></td></tr></table>";
					} else {
						echo "<table class='inicio'><tr><td class='saludo1'>Se ha almacenado el Superavit con Exito <img src='imagenes\confirm.png'></center></td></tr></table>";
					}
					//echo count(is_array($_POST[dcuentas] ?? null) ? $_POST[dcuentas] : []);
					for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
						$sqlr = "insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo,tipomovimiento,uniejecutora,doc_receptor,fecha) values('" . $_POST['dcuentas'][$x] . "','','Superavit','" . $_POST['dgastos'][$x] . "',0,'1','$_POST[vigencia]',24,$_POST[numero],1,'','','$fechaf')";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "insert into pptosuperavit_detalle (vigencia,consvigencia,cuenta,valor,estado) values('$_POST[vigencia]','$_POST[numero]','" . $_POST['dcuentas'][$x] . "'," . $_POST['dgastos'][$x] . ",'S')";
						$res = mysqli_query($linkbd, $sqlr);
						//echo $sqlr."<br>";
					}
				} else {
					echo "<table class='inicio'><tr><td class='saludo1'><center>Ya Existe un Superavit con este Numero <img src='imagenes/alert.png'></center></td></tr></table>";
				}
			} else {
				echo "<div class='inicio'><img src='imagenes\alert.png'> No Tiene los Permisos para Modificar este Documento</div>";
			}
		} //*** if de control de guardado
		?>
	</form>
	</div>
	</div>
</body>

</html>