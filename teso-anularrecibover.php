<?php
/**
 * RETIRED: a receipt of Anular recibo de caja now opens at
 * tesoreria/recaudos/anular-recibos-caja/ver/{number}
 * (app/Http/Controllers/Tesoreria/Recaudos/AnularReciboCajaController.php,
 * Modules\Tesoreria\ReciboCaja\Anulacion), which shows the same. This page only
 * forwards old links and bookmarks there, keeping ?idrecibo=; without a
 * number it opens the search. The code below is kept only as a record.
 */
$receipt = (int) ($_GET['idrecibo'] ?? 0);
header('Location: tesoreria/recaudos/anular-recibos-caja/'.($receipt > 0 ? "ver/{$receipt}" : 'buscar'));
exit;
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idrecibo'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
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
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function validar() {
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "teso-pdfrecaja01.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function adelante() {
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				if (document.getElementById('codrec').value != "") {
					document.getElementById('codrec').value = ""
				}
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				document.form2.action = "teso-anularrecibover.php";
				document.form2.submit();
			}
		}

		function atrasc() {
			if (document.form2.ncomp.value > 1) {
				document.form2.oculto.value = 1;
				if (document.getElementById('codrec').value != "") {
					document.getElementById('codrec').value = ""
				}
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				document.form2.action = "teso-anularrecibover.php";
				document.form2.submit();
			}
		}

		function validar2() {
			//alert("Balance Descuadrado");
			//document.form2.oculto.value=1;
			//document.form2.idcomp.value=document.form2.idcomp.value;
			//document.form2.ncomp.value=document.form2.idcomp.value;
			//document.form2.agregadet.value='';
			//document.form2.elimina.value='';
			//document.form2.action="teso-recibocajaver.php";
			//document.form2.submit();
			location.href = "teso-anularrecibover.php?idrecibo=" + document.form2.idcomp.value;
		}

		function iratras() {
			var idcta = document.getElementById('ncomp').value;
			location.href = "teso-anularecibocaja.php?idcta=" + idcta;
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 34 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='teso-recibocaja.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-anularecibocaja.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("teso"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="iratras()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<?php
	$vigencia = date('Y');
	$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
	$vigencia = $vigusu;
	$sqlr = "select *from cuentacaja where estado='S' and vigencia=" . $_SESSION["vigencia"];
	$res = mysqli_query($linkbd, $sqlr);
	while ($row = ($res ? mysqli_fetch_row($res) : null)) {
		$_POST['cuentacaja'] = $row[1];
	}
	//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
	if (!$_POST['oculto']) {
		$sqlr = "select max(id_recibos) from  tesoreciboscaja ORDER BY id_recibos DESC";
		$res = mysqli_query($linkbd, $sqlr);
		//echo $sqlr;
		$r = ($res ? mysqli_fetch_row($res) : null);
		$_POST['maximo'] = $r[0];
		$_POST['ncomp'] = $_GET['idrecibo'];
		$_POST['idcomp'] = $_GET['idrecibo'];
	}
	if (!$_POST['oculto']) {
		$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='COBRO_RECIBOS' AND descripcion_valor='$vigusu' and  tipo='S'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$_POST['cobrorecibo'] = $row[0];
			$_POST['vcobrorecibo'] = $row[1];
			$_POST['tcobrorecibo'] = $row[2];
		}
	}
	$sqlr = "select * from tesoreciboscaja where id_recibos='" . $_POST['idcomp'] . "'";
	$res = mysqli_query($linkbd, $sqlr); //echo $sqlr;
	while ($r = ($res ? mysqli_fetch_row($res) : null)) {
		$_POST['tiporec'] = $r[10];
	}
	switch ($_POST['tiporec']) {
		case 1:
			$sqlr = "select *from tesoliquidapredial, tesoreciboscaja where tesoliquidapredial.idpredial=tesoreciboscaja.id_recaudo and tesoreciboscaja.estado !=''  and tesoreciboscaja.id_recibos=" . $_POST['idcomp'];
			$_POST['encontro'] = "";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['codcatastral'] = $row[1];
				//$_POST[idcomp]=$row[19];	
				$_POST['idrecaudo'] = $row[23];
				$_POST['fecha'] = $row[21];
				$_POST['vigencia'] = $row[3];
				$_POST['concepto'] = $row[17] . ' Cod Catastral No ' . $row[1];
				$_POST['valorecaudo'] = $row[8];
				$_POST['totalc'] = $row[8];
				$_POST['tercero'] = $row[4];
				$_POST['modorec'] = $row[24];
				$_POST['banco'] = $row[25];
				if ($row[28] == 'S') {
					$_POST['estadoc'] = 'ACTIVO';
				}
				if ($row[28] == 'N') {
					$_POST['estadoc'] = 'ANULADO';
				}
				$_POST['ntercero'] = buscatercero($row[4]);
				if ($_POST['ntercero'] == '') {
					$sqlr2 = "select *from tesopredios where cedulacatastral='" . $row[1] . "' ";
					$resc = mysqli_query($linkbd, $sqlr2);
					$rowc = ($resc ? mysqli_fetch_row($resc) : null);
					$_POST['ntercero'] = $rowc[6];
				}
				$_POST['encontro'] = 1;
			}
			$sqlr = "select *from tesoreciboscaja where tipo='1' and id_recaudo=$_POST[idrecaudo] ";
			$res = mysqli_query($linkbd, $sqlr);
			$row = ($res ? mysqli_fetch_row($res) : null);
			//$_POST[idcomp]=$row[0];
			$_POST['fecha'] = $row[2];
			$_POST['estadoc'] = $row[9];
			if ($_POST['estadoc'] == 'N') {
				$_POST['estado'] = "ANULADO";
			} else {
				$_POST['estado'] = "ACTIVO";
			}
			$_POST['modorec'] = $row[5];
			$_POST['banco'] = $row[7];
			preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
			$_POST['fecha'] = "$fecha[3]/$fecha[2]/$fecha[1]";
			break;
		case 2:
			$sqlr = "select *from tesoindustria,tesoreciboscaja where tesoreciboscaja.id_recibos=$_POST[idcomp] and tesoreciboscaja.id_recaudo=tesoindustria.id_industria";
			$_POST['encontro'] = "";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['fecha'] = $row[12];
				preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
				$_POST['fecha'] = "$fecha[3]/$fecha[2]/$fecha[1]";
				$_POST['idrecaudo'] = $row[0];
				$_POST['vigencia'] = $row[2];
				$_POST['tiporec'] = $row[20];
				$_POST['concepto'] = "Liquidacion Industria y Comercio avisos y tableros - " . $row[3];
				$_POST['valorecaudo'] = $row[18];
				$_POST['totalc'] = $row[18];
				$_POST['tercero'] = $row[5];
				$_POST['ntercero'] = buscatercero($row[5]);
				$_POST['modorec'] = $row[15];
				$_POST['banco'] = $row[16];
				$_POST['encontro'] = 1;
				$_POST['estadoc'] = $row[19];
				if ($_POST['estadoc'] == 'N') {
					$_POST['estado'] = "ANULADO";
				} else {
					$_POST['estado'] = "ACTIVO";
				}
			}
			break;
		case 3:
			$sqlr = "select *from tesoreciboscaja,tesorecaudos where tesorecaudos.id_recaudo=tesoreciboscaja.id_recaudo and tesoreciboscaja.id_recibos=" . $_POST['idcomp'];
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['idrecaudo'] = $row[11];
				$_POST['fecha'] = $row[2];
				$_POST['vigencia'] = $row[3];
				$_POST['concepto'] = $row[17];
				$_POST['tiporec'] = $row[10];
				$_POST['modorec'] = $row[5];
				$_POST['banco'] = $row[7];
				$_POST['cb'] = $row[6];
				$_POST['estadoc'] = $row[9];
				if ($_POST['estadoc'] == 'N') {
					$_POST['estado'] = "ANULADO";
				} else {
					$_POST['estado'] = "ACTIVO";
				}
				$_POST['valorecaudo'] = $row[8];
				$_POST['tercero'] = $row[15];
				$_POST['ntercero'] = buscatercero($_POST['tercero']);
			}
			break;
	}
	?>
	<form name="form2" method="post" action="">
		<input type="hidden" name="cobrorecibo" value="<?php echo $_POST['cobrorecibo'] ?>">
		<input type="hidden" name="vcobrorecibo" value="<?php echo $_POST['vcobrorecibo'] ?>">
		<input type="hidden" name="tcobrorecibo" value="<?php echo $_POST['tcobrorecibo'] ?>">
		<input type="hidden" name="encontro" value="<?php echo $_POST['encontro'] ?>">
		<input type="hidden" name="codcatastral" value="<?php echo $_POST['codcatastral'] ?>">
		<input type="hidden" name="codrec" id="codrec" value="<?php echo $_POST['codrec']; ?>" />
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$vigencia = $vigusu;
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_CAJA'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$_POST['cuentacaja'] = $row[0];
		}
		if (!$_POST['oculto']) {
			$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='COBRO_RECIBOS' AND descripcion_valor='$vigusu' and  tipo='S'";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['cobrorecibo'] = $row[0];
				$_POST['vcobrorecibo'] = $row[1];
				$_POST['tcobrorecibo'] = $row[2];
			}
		}
		//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
		if ($_GET['idrecibo'] != "") {
			echo "<script>document.getElementById('codrec').value=" . $_GET['idrecibo'] . ";</script>";
		}
		//if ($_POST[codrec]!="")
		//{$sqlr="select id_recibos,id_recaudo from tesoreciboscaja where id_recibos='$_POST[codrec]'";}
		//else
		{
			$sqlr = "select id_recibos,id_recaudo from tesoreciboscaja ORDER BY id_recibos DESC";
		}
		$res = mysqli_query($linkbd, $sqlr);
		$r = ($res ? mysqli_fetch_row($res) : null);
		$_POST['maximo'] = $r[0];
		if (!$_POST['oculto']) {
			$fec = date("d/m/Y");
			$_POST['vigencia'] = $vigencia;
			if ($_POST['codrec'] != "" || $_GET['idrecibo'] != "")
				if ($_POST['codrec'] != "") {
					$sqlr = "select id_recibos,id_recaudo from  tesoreciboscaja where id_recibos='" . $_POST['codrec'] . "'";
				} else {
					$sqlr = "select id_recibos,id_recaudo from  tesoreciboscaja where id_recibos='" . $_GET['idrecibo'] . "'";
				}
			else {
				$sqlr = "select id_recibos,id_recaudo from  tesoreciboscaja ORDER BY id_recibos DESC";
			}
			$res = mysqli_query($linkbd, $sqlr);
			$r = ($res ? mysqli_fetch_row($res) : null);
			//$_POST[maximo]=$r[0];
			$_POST['ncomp'] = $r[0];
			$_POST['idcomp'] = $r[0];
			$_POST['idrecaudo'] = $r[1];
			$_POST['oculto'] = 0;
		}
		if ($_POST['codrec'] != "") {
			$sqlr = "select * from tesoreciboscaja where id_recibos='" . $_POST['codrec'] . "'";
		} else {
			$sqlr = "select * from tesoreciboscaja where id_recibos='$_POST[idcomp]'";
		}
		$res = mysqli_query($linkbd, $sqlr);
		while ($r = ($res ? mysqli_fetch_row($res) : null)) {
			$_POST['tiporec'] = $r[10];
			$_POST['idrecaudo'] = $r[4];
			$_POST['ncomp'] = $r[0];
			$_POST['modorec'] = $r[5];
			$_POST['vigencia'] = $r[3];
		}
		?>
		<input type="hidden" name="cobrorecibo" value="<?php echo $_POST['cobrorecibo'] ?>">
		<input type="hidden" name="vcobrorecibo" value="<?php echo $_POST['vcobrorecibo'] ?>">
		<input type="hidden" name="tcobrorecibo" value="<?php echo $_POST['tcobrorecibo'] ?>">
		<input type="hidden" name="encontro" value="<?php echo $_POST['encontro'] ?>">
		<input type="hidden" name="codcatastral" value="<?php echo $_POST['codcatastral'] ?>">
		<?php
		switch ($_POST['tiporec']) {
			case 1:
				$sqlr = "SELECT * FROM tesoliquidapredial WHERE idpredial=" . $_POST['idrecaudo'] . " AND  1=" . $_POST['tiporec'];
				$_POST['encontro'] = "";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					$_POST['codcatastral'] = $row[1];
					$_POST['concepto'] = $row[17] . ' Cod Catastral No ' . $row[1];
					$_POST['valorecaudo'] = $row[8];
					$_POST['totalc'] = $row[8];
					$_POST['tercero'] = $row[4];
					$_POST['ntercero'] = buscatercero($row[4]);
					if ($_POST['ntercero'] == '') {
						$sqlr2 = "SELECT * FROM tesopredios WHERE cedulacatastral='" . $row[1] . "' ";
						$resc = mysqli_query($linkbd, $sqlr2);
						$rowc = ($resc ? mysqli_fetch_row($resc) : null);
						$_POST['ntercero'] = $rowc[6];
					}
					$_POST['encontro'] = 1;
				}
				$sqlr = "SELECT * FROM tesoreciboscaja WHERE id_recibos=" . $_POST['idcomp'];
				$res = mysqli_query($linkbd, $sqlr);
				$row = ($res ? mysqli_fetch_row($res) : null);
				$_POST['fecha'] = $row[2];
				$_POST['estadoc'] = $row[9];
				if ($row[9] == 'N') {
					$_POST['estado'] = "ANULADO";
					$_POST['estadoc'] = '0';
				} else {
					$_POST['estadoc'] = '1';
					$_POST['estado'] = "ACTIVO";
				}
				$_POST['modorec'] = $row[5];
				$_POST['banco'] = $row[7];
				preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
				$_POST['fecha'] = "$fecha[3]/$fecha[2]/$fecha[1]";
				break;

			case 2:
				$sqlr = "SELECT * FROM tesoindustria WHERE id_industria=" . $_POST['idrecaudo'] . " AND 2=" . $_POST['tiporec'];
				$_POST['encontro'] = "";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					$_POST['concepto'] = "Liquidacion Industria y Comercio avisos y tableros - " . $row[3];
					$_POST['valorecaudo'] = $row[6];
					$_POST['totalc'] = $row[6];
					$_POST['tercero'] = $row[5];
					$_POST['ntercero'] = buscatercero($row[5]);
					$_POST['encontro'] = 1;
				}
				$sqlr = "select *from tesoreciboscaja where  id_recibos=" . $_POST['idcomp'];
				$res = mysqli_query($linkbd, $sqlr);
				$row = ($res ? mysqli_fetch_row($res) : null);
				$_POST['fecha'] = $row[2];
				$_POST['estadoc'] = $row[9];
				if ($row[9] == 'N') {
					$_POST['estado'] = "ANULADO";
					$_POST['estadoc'] = '0';
				} else {
					$_POST['estadoc'] = '1';
					$_POST['estado'] = "ACTIVO";
				}
				preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
				$_POST['fecha'] = "$fecha[3]/$fecha[2]/$fecha[1]";
				$_POST['modorec'] = $row[5];
				$_POST['banco'] = $row[7];
				break;
			case 3:
				$sqlr = "SELECT * FROM tesorecaudos where tesorecaudos.id_recaudo=" . $_POST['idrecaudo'] . " and 3=" . $_POST['tiporec'];
				$_POST['encontro'] = "";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					$_POST['concepto'] = $row[6];
					$_POST['valorecaudo'] = $row[5];
					$_POST['totalc'] = $row[5];
					$_POST['tercero'] = $row[4];
					$_POST['ntercero'] = buscatercero($row[4]);
					$_POST['encontro'] = 1;
				}
				$sqlr = "select *from tesoreciboscaja where  id_recibos=" . $_POST['idcomp'];
				$res = mysqli_query($linkbd, $sqlr);
				$row = ($res ? mysqli_fetch_row($res) : null);
				$_POST['fecha'] = $row[2];
				$_POST['estadoc'] = $row[9];
				if ($row[9] == 'N') {
					$_POST['estado'] = "ANULADO";
					$_POST['estadoc'] = '0';
				} else {
					$_POST['estadoc'] = '1';
					$_POST['estado'] = "ACTIVO";
				}
				$_POST['modorec'] = $row[5];
				$_POST['banco'] = $row[7];
				preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
				$_POST['fecha'] = "$fecha[3]/$fecha[2]/$fecha[1]";
				break;
		}
		?>
		<table class="inicio" style="width:99.7%;">
			<tr>
				<td class="titulos" colspan="7">Reflejar Recibo de Caja</td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='teso-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2cm;">No Recibo:</td>
				<td style="width:20%;">
					<a href="#" onClick="atrasc()"><img src="imagenes/back.png" title="anterior" align="absmiddle" /></a>
					<input type="hidden" name="cuentacaja" value="<?php echo $_POST['cuentacaja'] ?>" />
					<input type="text" name="idcomp" id="idcomp" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " onChange="validar2()" style="width:50%;" />
					<input type="hidden" name="ncomp" id="ncomp" value="<?php echo $_POST['ncomp'] ?>" />
					<a href="#" onClick="adelante()"><img src="imagenes/next.png" title="siguiente" align="absmiddle" /></a>
					<input type="hidden" value="a" name="atras" />
					<input type="hidden" value="s" name="siguiente" />
					<input type="hidden" name="maximo" value="<?php echo $_POST['maximo'] ?>" />
				</td>
				<td class="saludo1" style="width:2.3cm;">Fecha:</td>
				<td style="width:18%;"><input type="text" name="fecha" value="<?php echo $_POST['fecha'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" readonly /></td>
				<td class="saludo1" style="width:2.5cm;">Vigencia:</td>
				<td style="width:12%;">
					<input type="text" id="vigencia" name="vigencia" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" readonly>

				</td>
				<td rowspan="6" colspan="1" style="background:url(imagenes/siglasideal.png); background-repeat:no-repeat; background-position:right; background-size: 70% 100%;"></td>
			</tr>
			<tr>
				<td class="saludo1"> Recaudo:</td>
				<td>
					<select name="tiporec" id="tiporec" onKeyUp="return tabular(event,this)" style="width:100%;">
						<?php
						switch ($_POST['tiporec']) {
							case "1":
								echo "<option value='1' SELECTED>Predial</option>";
								break;
							case "2":
								echo "<option value='2' SELECTED>Industria y Comercio</option>";
								break;
							case "3":
								echo "<option value='3' SELECTED>Otros Recaudos</option>";
								break;
						}
						?>
					</select>
				</td>
				<td class="saludo1">No Liquid:</td>
				<td><input type="text" id="idrecaudo" name="idrecaudo" value="<?php echo $_POST['idrecaudo'] ?>" onKeyUp="return tabular(event,this)" onChange="validar()" readonly></td>
				<td class="saludo1">Recaudado en:</td>
				<td>
					<select name="modorec" id="modorec" onKeyUp="return tabular(event,this)" style="width:100%;">
						<?php
						if ($_POST['modorec'] == 'banco') {
							echo "<option value='banco' SELECTED>Banco</option>";
						} else {
							echo "<option value='caja' SELECTED>Caja</option>";
						}
						?>
					</select>
				</td>
			</tr>
			<?php
			if ($_POST['modorec'] == 'banco') {
				echo "
						<tr>
							<td class='saludo1'>Cuenta:</td>
							<td>
								<select id='banco' name='banco' onChange='validar()' onKeyUp='return tabular(event,this)' style='width:100%'>
									<option value=''>Seleccione....</option>";
				$sqlr = "select TB1.estado,TB1.cuenta,TB1.ncuentaban,TB1.tipo,TB2.razonsocial,TB1.tercero from tesobancosctas TB1,terceros TB2 where TB1.tercero=TB2.cedulanit and TB1.estado='S' ";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					if ("$row[1]" == $_POST['banco']) {
						echo "<option value='$row[1]' SELECTED>$row[2] - Cuenta $row[3]</option>";
						$_POST['nbanco'] = $row[4];
						$_POST['ter'] = $row[5];
						$_POST['cb'] = $row[2];
					} else {
						echo "<option value='$row[1]'>$row[2] - Cuenta $row[3]</option>";
					}
				}
				echo "
								</select>
							</td>
							<input type='hidden' name='cb' value='" . $_POST['cb'] . "'/>
							<input type='hidden' id='ter' name='ter' value='$_POST[ter]'/></td>
							<td class='saludo1'>Banco:</td>
							<td colspan='3'><input type='text' id='nbanco' name='nbanco' value='$_POST[nbanco]' style='width:100%;' readonly></td>
						</tr>";
			}
			?>
			<tr>
				<td class="saludo1">Concepto:</td>
				<td colspan="<?php if (\App\LegacyNumber::of($_POST['tiporec']) == 2) {
									echo '3';
								} else {
									echo '5';
								} ?>"><input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">Documento: </td>
				<td><input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" readonly></td>
				<td class="saludo1">Contribuyente:</td>
				<td colspan="3">
					<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" onKeyUp="return tabular(event,this) " style="width:100%;" readonly>
					<input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>">
					<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
				</td>
			</tr>
			<tr>
				<td class="saludo1">Valor:</td>
				<td><input type="text" id="valorecaudo" name="valorecaudo" value="<?php echo $_POST['valorecaudo'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" readonly /></td>
				<td class="saludo1">Estado:</td>
				<td style="width:15%;">
					<?php
					if ($_POST['estado'] == 'ACTIVO') {
						echo "<input name='estado' type='text' value='ACTIVO' size='5' style='width:40%; background-color:#0CD02A; color:white; text-align:center;' readonly >";
					} else {
						echo "<input name='estado' type='text' value='ANULADO' size='5' style='width:40%; background-color:#FF0000; color:white; text-align:center;' readonly >";
					}
					?>
				</td>
				<input type="hidden" name="estadoc" value="<?php echo $_POST['estadoc'] ?>">
			</tr>

			<?php if ($_POST['modorec'] != 'banco') {
				echo "<tr style='height:20;'><tr>";
			} ?>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" value="<?php echo $_POST['trec'] ?>" name="trec">
		<input type="hidden" value="0" name="agregadet">
		<div class="subpantalla" s style="height:49.3%; width:99.6%; overflow-x:hidden;">
			<?php
			//echo $_POST[oculto]."dddhdhdhd".$_POST[encontro];

			if (\App\LegacyNumber::of($_POST['oculto']) >= 0 && $_POST['encontro'] == '1') {

				switch ($_POST['tiporec']) {
					case 1: //********PREDIAL
						$sqlr = "select *from tesoliquidapredial_det where tesoliquidapredial_det.idpredial=" . $_POST['idrecaudo'] . " and estado ='S'  and 1=" . $_POST['tiporec'];
						unset($_POST['dcoding']);
						unset($_POST['dncoding']);
						unset($_POST['dvalores']);
						$_POST['dcoding'] = [];
						$_POST['dncoding'] = [];
						$_POST['dvalores'] = [];
						if ($_POST['tcobrorecibo'] == 'S') {
							$_POST['dcoding'][] = $_POST['cobrorecibo'];
							$_POST['dncoding'][] = buscaingreso($_POST['cobrorecibo']) . " " . $vigusu;
							$_POST['dvalores'][] = $_POST['vcobrorecibo'];
						}
						$_POST['trec'] = 'PREDIAL';
						$res = mysqli_query($linkbd, $sqlr);
						//*******************CREANDO EL RECIBO DE CAJA DE PREDIAL ***********************
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
							$vig = $row[1];
							if ($vig == $vigusu) {
								$sqlr2 = "select * from tesoingresos where codigo='01'";
								$res2 = mysqli_query($linkbd, $sqlr2);
								$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
								$_POST['dcoding'][] = $row2[0];
								$_POST['dncoding'][] = $row2[1] . " " . $vig;
								$_POST['dvalores'][] = $row[11];
							} else {
								$sqlr2 = "select * from tesoingresos where codigo='03'";
								$res2 = mysqli_query($linkbd, $sqlr2);
								$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
								$_POST['dcoding'][] = $row2[0];
								$_POST['dncoding'][] = $row2[1] . " " . $vig;
								$_POST['dvalores'][] = $row[11];
							}
						}
						break;
					case 2:	//***********INDUSTRIA Y COMERCIO
						unset($_POST['dcoding']);
						unset($_POST['dncoding']);
						unset($_POST['dvalores']);
						$_POST['dcoding'] = [];
						$_POST['dncoding'] = [];
						$_POST['dvalores'] = [];
						$_POST['trec'] = 'INDUSTRIA Y COMERCIO';
						if ($_POST['tcobrorecibo'] == 'S') {
							$_POST['dcoding'][] = $_POST['cobrorecibo'];
							$_POST['dncoding'][] = buscaingreso($_POST['cobrorecibo']) . " " . $vigusu;
							$_POST['dvalores'][] = $_POST['vcobrorecibo'];
						}
						$sqlr = "select *from tesoindustria where id_industria=" . $_POST['idrecaudo'] . " and  2=" . $_POST['tiporec'];
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
							$sqlr2 = "select * from tesoingresos where codigo='02'";
							$res2 = mysqli_query($linkbd, $sqlr2);
							$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
							$_POST['dcoding'][] = $row2[0];
							$_POST['dncoding'][] = $row2[1];
							$_POST['dvalores'][] = $row[6];
						}
						break;
					case 3:	//*****************otros recaudos *******************
						$_POST['trec'] = 'OTROS RECAUDOS';
						unset($_POST['dcoding']);
						unset($_POST['dncoding']);
						unset($_POST['dvalores']);
						$sqlr = "select *from tesorecaudos_det where id_recaudo=" . $_POST['idrecaudo'] . " and 3=" . $_POST['tiporec'];
						$_POST['dcoding'] = [];
						$_POST['dncoding'] = [];
						$_POST['dvalores'] = [];
						if ($_POST['tcobrorecibo'] == 'S') {
							$_POST['dcoding'][] = $_POST['cobrorecibo'];
							$_POST['dncoding'][] = buscaingreso($_POST['cobrorecibo']) . " " . $vigusu;
							$_POST['dvalores'][] = $_POST['vcobrorecibo'];
						}
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
							$_POST['dcoding'][] = $row[2];
							$sqlr2 = "select nombre from tesoingresos where codigo='" . $row[2] . "'";
							$res2 = mysqli_query($linkbd, $sqlr2);
							$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
							$_POST['dncoding'][] = $row2[0];
							$_POST['dvalores'][] = $row[3];
						}
						break;
				}
			}
			?>
			<table class="inicio">
				<tr>
					<td colspan="4" class="titulos">Detalle Recibo de Caja</td>
				</tr>
				<tr>
					<td class="titulos2">Codigo</td>
					<td class="titulos2">Ingreso</td>
					<td class="titulos2">Valor</td>
				</tr>
				<?php
				if (\App\LegacyNumber::of($_POST['oculto']) >= 0 && $_POST['encontro'] == '1') {
					$_POST['totalc'] = 0;
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$sqlrg = "SELECT ingreso,valor FROM tesoreciboscaja_det WHERE id_recibos='" . $_POST['idcomp'] . "'";
					$resg = mysqli_query($linkbd, $sqlrg);
					while ($rowg = ($resg ? mysqli_fetch_row($resg) : null)) {
						$sqlr2 = "SELECT nombre FROM tesoingresos WHERE codigo='$rowg[0]'";
						$res2 = mysqli_query($linkbd, $sqlr2);
						$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
						if ($rowg[0] == "01" || $rowg[0] == "03") {
							$sqlrv = "SELECT vigliquidada FROM tesoliquidapredial_det WHERE idpredial='$_POST[idrecaudo]' AND totaliquidavig='$rowg[1]'";
							$resv = mysqli_query($linkbd, $sqlrv);
							$rowv = ($resv ? mysqli_fetch_row($resv) : null);
							$descrip = $row2[0] . " " . $rowv[0];
						} else {
							$descrip = $row2[0];
						}
						echo "
									<tr class='$iter'>
								<td style='width:10%;'>$rowg[0]</td>
								<td>$descrip</td>
								<td style='width:20%;text-align:right;'>$ " . number_format((float) ($rowg[1] ?? 0), 2, ',', '.') . "</td></tr>";
						$_POST['totalc'] = \App\LegacyNumber::of($_POST['totalc']) + $rowg[1];
						$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2);
						$totalg = number_format((float) ($_POST['totalc'] ?? 0), 2, '.', '');
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
					}
				}
				if ($_POST['totalc'] != '' && \App\LegacyNumber::of($_POST['totalc']) != 0) {
					$_POST['letras'] = convertirdecimal($totalg, '.');
				} else {
					$_POST['letras'] = '';
					$_POST['totalcf'] = 0;
				}
				echo "
						<input type='hidden' name='totalcf' value='" . $_POST['totalcf'] . "'>
						<input name='totalc' type='hidden' value='" . $_POST['totalc'] . "'>
						<input type='hidden' name='letras' value='" . $_POST['letras'] . "'>
						<tr class='$iter' >
							<td style='text-align:right;' colspan='2'>Total:</td>
							<td style='text-align:right;'>$ " . number_format((float) ($_POST['totalc'] ?? 0), 2, ',', '.') . "</td>
						</tr>
						<tr class='titulos2'>
							<td>Son:</td>
							<td colspan='5'>" . $_POST['letras'] . "</td>
						</tr>";
				?>
			</table>
		</div>
	</form>
	</div>
	</div>
</body>

</html>