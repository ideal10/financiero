<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-autorizapredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscaautorizapredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="">
		<?php
		$_POST['numpredial'] = $_GET['idauto'];
		$sqlrg = "SELECT * FROM tesoautorizapredial WHERE id_auto='$_POST[numpredial]'";
		$rowg = (($__q = mysqli_query($linkbd, $sqlrg)) ? mysqli_fetch_row($__q) : null);
		$_POST['fecha'] = date('d/m/Y', strtotime($rowg[2]));
		$_POST['vigencia'] = "";
		$_POST['fechav'] = date('d/m/Y', strtotime($rowg[3]));
		$_POST['detallerc'] = "";
		$_POST['codcat'] = $rowg[1];
		$_POST['ordt'] = $rowg[11];
		$_POST['tot'] = $rowg[12];
		$_POST['descripcion'] = $rowg[5];
		$_POST['autoriza'] = $rowg[6];
		$_POST['valor'] = "$" . number_format((float) ($rowg[4] ?? 0), 2);
		$anos = "";
		$sqlra = "SELECT vigencia FROM tesoautorizapredial_det WHERE id_auto='$_POST[numpredial]' ORDER BY vigencia";
		$respa = mysqli_query($linkbd, $sqlra);
		while ($rowa = ($respa ? mysqli_fetch_row($respa) : null)) {
			$anos = $anos . $rowa[0] . ", ";
		}
		$_POST['periodos'] = $anos;
		$_POST['dcuentas'] = [];
		$_POST['dncuentas'] = [];
		$_POST['dtcuentas'] = [];
		$_POST['dvalores'] = [];
		$sqlrq = "SELECT * FROM tesopredios WHERE cedulacatastral='$_POST[codcat]' AND ord='$_POST[ordt]' AND tot='$_POST[tot]'";
		$resq = mysqli_query($linkbd, $sqlrq);
		while ($rowq = ($resq ? mysqli_fetch_row($resq) : null)) {
			$_POST['catastral'] = $rowq[0];
			$_POST['ntercero'] = $rowq[6];
			$_POST['tercero'] = $rowq[5];
			$_POST['direccion'] = $rowq[7];
			$_POST['ha'] = $rowq[8];
			$_POST['mt2'] = $rowq[9];
			$_POST['areac'] = $rowq[10];
			$_POST['avaluo'] = number_format((float) ($rowq[11] ?? 0), 2);
			$_POST['avaluo2'] = number_format((float) ($rowq[11] ?? 0), 2);
			$_POST['vavaluo'] = $rowq[11];
			$_POST['tipop'] = $rowq[14];
			if ($_POST['tipop'] == 'urbano') {
				$_POST['estrato'] = $rowq[15];
				$tipopp = $rowq[15];
			} else {
				$_POST['rangos'] = $rowq[15];
				$tipopp = $rowq[15];
			}
		}

		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="6" style='width:93%'>Autorizacion Liquidacion Predial</td>
				<td class="cerrar" style='width:7%'><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">No Autorizacion:</td>
				<td width="52"><input name="numpredial" type="text" value="<?php echo $_POST['numpredial'] ?>" size="8" readonly></td>
				<td class="saludo1">Fecha:</td>
				<td><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" size="10" readonly></td>
				<td class="saludo1">Vigencia:</td>
				<td><input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" size="10" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">Proyeccion Liquidacion:</td>
				<td><input name="fechav" type="text" value="<?php echo $_POST['fechav'] ?>" size="10" readonly></td>
				<td class="saludo1">Periodos:</td>
				<td><input type="text" name="periodos" value='<?php echo $_POST['periodos'] ?>' style="width:90%" readonly></td>
				<td class="saludo1">Codigo Catastral:</td>
				<td>
					<input id="codcat" type="text" name="codcat" size="20" value="<?php echo $_POST['codcat'] ?>" readonly>
					<input id="ordt" type="text" name="ordt" size="3" value="<?php echo $_POST['ordt'] ?>" readonly>
					<input id="tot" type="text" name="tot" size="3" value="<?php echo $_POST['tot'] ?>" readonly>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Descripcion Pago:</td>
				<td><input type="text" name="descripcion" value="<?php echo $_POST['descripcion'] ?>" size="40" readonly></td>
				<td class="saludo1">Autoriza Pago:</td>
				<td><input type="text" name="autoriza" value="<?php echo $_POST['autoriza'] ?>" size="40" readonly></td>
				<td class="saludo1">Valor Pago:</td>
				<td><input type="text" name="valor" value="<?php echo $_POST['valor'] ?>" size="10" readonly></td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="8">Informacion Predio</td>
			</tr>
			<tr>
				<td width="119" class="saludo1">Codigo Catastral:</td>
				<td width="202"><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="catastral" type="text" id="catastral" onBlur="buscater(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['catastral'] ?>" size="20" readonly></td>
				<td width="82" class="saludo1">Avaluo:</td>
				<td colspan="5"><input name="avaluo" type="text" id="avaluo" value="<?php echo $_POST['avaluo'] ?>" size="20" readonly></td>
			</tr>
			<tr>
				<td width="82" class="saludo1">Documento:</td>
				<td><input name="tercero" type="text" id="tercero" value="<?php echo $_POST['tercero'] ?>" size="20" readonly></td>
				<td width="119" class="saludo1">Propietario:</td>
				<td width="202" colspan="5">
					<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
					<input name="ntercero" type="text" id="propietario" value="<?php echo $_POST['ntercero'] ?>" size="76" readonly>
				</td>
			</tr>
			<tr>
				<td width="119" class="saludo1">Direccion:</td>
				<td width="202">
					<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
					<input name="direccion" type="text" id="direccion" value="<?php echo $_POST['direccion'] ?>" size="40" readonly>
				</td>
				<td width="82" class="saludo1">Ha:</td>
				<td width="124"><input name="ha" type="text" id="ha" value="<?php echo $_POST['ha'] ?>" size="6" readonly></td>
				<td width="72" class="saludo1">Mt2:</td>
				<td width="144"><input name="mt2" type="text" id="mt2" value="<?php echo $_POST['mt2'] ?>" size="6" readonly></td>
				<td width="76" class="saludo1">Area Cons:</td>
				<td width="206"><input name="areac" type="text" id="areac" value="<?php echo $_POST['areac'] ?>" size="6" readonly></td>
			</tr>
			<tr>
				<td width="119" class="saludo1">Tipo:</td>
				<td width="202">
					<select name="tipop" onChange="validar();" disabled>
						<option value="">Seleccione ...</option>
						<option value="urbano" <?php if ($_POST['tipop'] == 'urbano') echo "SELECTED" ?>>Urbano</option>
						<option value="rural" <?php if ($_POST['tipop'] == 'rural') echo "SELECTED" ?>>Rural</option>
					</select>
				</td>
				<?php
				if ($_POST['tipop'] == 'urbano') {
				?>
					<td class="saludo1">Estratos:</td>
					<td>
						<select name="estrato" disabled>
							<option value="">Seleccione ...</option>
							<?php
							$sqlr = "select * from estratos where estado='S'";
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
						</select>
						<input type="hidden" value="<?php echo $_POST['nestrato'] ?>" name="nestrato">
					</td>
				<?php
				} else {
				?>
					<td class="saludo1">Rango Avaluo:</td>
					<td>
						<select name="rangos" disabled>
							<option value="">Seleccione ...</option>
							<?php
							$sqlr = "select * from rangoavaluos where estado='S'";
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
						<input type="hidden" value="<?php echo $_POST['nrango'] ?>" name="nrango">
						<input type="hidden" value="0" name="agregadet">
					</td>
				<?php
				}
				?>
			</tr>
		</table>

	</form>
	</div>
	</div>
</body>

</html>