<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require_once './Librerias/vendor/autoload.php';
require './vendor/autoload.php';

use Laravel\Route;
use Laravel\DB;

require "comun.inc";
require "funciones.inc";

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
	<title>:: IDEAL 10 - Informes</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function excell() {
			if (document.getElementById('vigencias').value != '') {
				document.form2.action = "teso-exogena1476excel.php";
				document.form2.target = "_BLANK";
				document.form2.submit();
				document.form2.action = "";
				document.form2.target = "";
			}
		}
	</script>
</head>

<body>
	<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
		<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
	</div>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("info");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("info"); ?></tr>
		<tr>
			<td colspan="3" class="cinta">
				<a class="mgbt"><img src="imagenes/add2.png" /></a>
				<a class="mgbt"><img src="imagenes/guardad.png" /></a>
				<a onClick="location.href='teso-exogena1476.php'" class="mgbt"><img src="imagenes/busca.png" title="Buscar" /></a>
				<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
				<a class="mgbt" onClick="<?php echo paginasnuevas("info"); ?>"><img src="imagenes/nv.png" title="Nueva Ventana"></a>
				<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
				<a class="mgbt" onClick="excell();"><img src="imagenes/excel.png" title="Excel - Exogena 1476"></a>
				<a href='teso-formatoexogena.php' class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
			</td>
		</tr>
	</table>
	<tr>
		<td colspan="3" class="tablaprin">
			<div id="bgventanamodalm" class="bgventanamodalm">
				<div id="ventanamodalm" class="ventanamodalm">
					<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
					</IFRAME>
				</div>
			</div>
			<form name="form2" method="post" action="teso-exogena1476.php">
				<?php
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				$vigencia = $vigusu;
				$vact = $vigusu;
				?>
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="3">:. Formato Exogena Predial 1476</td>
						<td class="cerrar" style="width:7%"><a onClick="location.href='info-principal.php'">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1" style="width:3cm;">Vigencia Exogena:</td>
						<td style="width:10%;">
							<select name="vigencias" id="vigencias" onChange="" style="width:100%;">
								<option value="">Sel..</option>
								<?php
								$sqlr = "SELECT anio FROM admbloqueoanio WHERE bloqueado='N'";
								$res = mysqli_query($linkbd, $sqlr);
								while ($row = mysqli_fetch_row($res)) {
									if ($row[0] == $_POST['vigencias']) {
										echo "<option value='$row[0]' SELECTED>$row[0]</option>";
									} else {
										echo "<option value='$row[0]'>$row[0]</option>";
									}
								}

								?>
							</select>
						</td>
						<td>
							<input type="button" name="generar" value="Generar" onClick="document.form2.submit()">
							<input type="hidden" name="oculto" id="oculto" value="1" />
						</td>
					</tr>
				</table>
				<div class="subpantallap" style="height:65%; width:99.7%;">
					<?php
					if ($_POST['oculto']) {
						//$sqlr="SELECT TB1.documento,TB1.direccion,TB2.avaluo,TB1.tipopredio,TB1.estratos,TB1.cedulacatastral FROM tesopredios TB1, tesoprediosavaluos TB2 WHERE TB1.cedulacatastral=TB2.codigocatastral AND TB2.vigencia='$_POST[vigencias]' AND TB1.vigencia = TB2.vigencia ";

						$sql = "
                        SELECT
                            pro.documento,
                            i.direccion,
                            a.valor_avaluo,
                            i.predio_tipo_id,
                            i.predio_estrato_id,
                            p.codigo_catastro,
                            a.tasa_por_mil,
                            p.total,
                            i.matricula_inmobiliaria,
                            cde.codigo AS destino_economico
                        FROM predios AS p
                        INNER JOIN predio_avaluos a ON a.predio_id = p.id
                        INNER JOIN predio_informacions i ON i.predio_id = p.id
                        INNER JOIN predio_propietarios pro ON p.id = pro.predio_id
                        INNER JOIN codigo_destino_economicos cde ON cde.id = i.codigo_destino_economico_id
                        WHERE YEAR(a.vigencia) = ?
                        AND pro.created_at LIKE ?
                        AND i.direccion != ''
                        GROUP BY p.codigo_catastro,pro.documento
                        ORDER BY p.id
                        ";

						$tenant_db = DB::connectWithDomain(Route::currentDomain());

						$stmt = $tenant_db->prepare($sql);

						// Crear los rangos de fecha para la vigencia

						$vigencia = $_POST['vigencias'];
                        $likeDate = '%' . $_POST['vigencias'] . '%';

                        $stmt->bind_param('ss', $vigencia, $likeDate);
						$stmt->execute();
						$result = $stmt->get_result();
						$request = $result->fetch_all(MYSQLI_ASSOC);

						$total = count($request);


						/* $res=mysqli_query($linkbd, $sqlr); */
						$talbus = $total;
						echo "
						<table class='inicio'>
            				<tr><td class='titulos' colspan='23'>:: Lista de Tareas Asignadas</td></tr>
							<tr><td colspan='25'>Tareas Encontrados: $_POST[numtop]</td></tr>
							<tr>
								<td class='titulos2'>Tipo de Responsable</td>
								<td class='titulos2'>Tipo de Documento</td>
								<td class='titulos2'>N&uacute;mero de Identificaci&oacute;n</td>
								<td class='titulos2'>Primer Apellido</td>
								<td class='titulos2'>Segundo Apellido </td>
								<td class='titulos2'>Primer Nombre</td>
								<td class='titulos2'>Otros nombres</td>
								<td class='titulos2'>Raz&oacute;n Social</td>
								<td class='titulos2'>Direcci&oacute;n de Notificaci&oacute;n</td>
								<td class='titulos2'>Departamento de Notificaci&oacute;n</td>
								<td class='titulos2'>Municipio de Notificaci&oacute;n</td>
								<td class='titulos2'>Direcci&oacute;n del Predio</td>
								<td class='titulos2'>Departamento del Predio</td>
								<td class='titulos2'>Municipio del Predio</td>
								<td class='titulos2'>Valor del Aval&uacute;o Catastral</td>
								<td class='titulos2'>Valor Autoeval&uacute;o Predio</td>
								<td class='titulos2'>Valor Impuesto a Cargo</td>
								<td class='titulos2'>N&uacute;mero Predial Nacional</td>
								<td class='titulos2'>N&uacute;mero de C&eacute;dula Catastral</td>
								<td class='titulos2'>N&uacute;mero de Matr&iacute;cula Inmobiliaria</td>
								<td class='titulos2'>N&uacute;mero del Chip</td>
								<td class='titulos2'>Ubicaci&oacute;n del Predio</td>
								<td class='titulos2'>Destino economico</td>
								<td class='titulos2'>N&uacute;mero de Propietarios</td>
                                <td class='titulos2'>Participaci&oacute;n</td>
							</tr>";
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						for ($i = 0; $i < $total; $i++) {

							$sqlrt = "SELECT tipodoc,apellido1,apellido2,nombre1,nombre2,razonsocial,direccion,depto,mnpio FROM terceros WHERE cedulanit='" . $request[$i]['documento'] . "'";
							$rest = mysqli_query($linkbd, $sqlrt);
							$rowt = mysqli_fetch_row($rest);
							$sqlrf = "SELECT depto,mnpio FROM configbasica ";
							$resf = mysqli_query($linkbd, $sqlrf);
							$rowf = mysqli_fetch_row($resf);
							/* $sqlrtp="SELECT tasapredial FROM tesoliquidapredial WHERE vigencia='$_POST[vigencias]' AND codigocatastral='$request[$i][codigo_catastro]'";
							$restp=mysqli_query($linkbd, $sqlrtp);
							$rowtp = mysqli_fetch_row($restp);
							if($rowtp[0] == '')
							{
								$sqlrtp12="SELECT tasa FROM tesoprediosavaluos WHERE vigencia='$_POST[vigencias]' AND codigocatastral='$row[5]' ";
								$restp12=mysqli_query($linkbd, $sqlrtp12);
								$rowtp = mysqli_fetch_row($restp12);
							} */
							$valimp = $request[$i]['valor_avaluo'] * ($request[$i]['tasa_por_mil'] / 1000);
							$tipre = $request[$i]['predio_tipo_id'];
							/* if ("$row[3]"=="urbano"){$tipre=2;}
							if ("$row[3]"=="rural"){$tipre=1;} */

							/* $sqlrPredialAnt = "SELECT cod_viejo FROM tesopredioscodcatastralnuevo WHERE cod_nuevo = '" . $request[$i]['codigo_catastro'] . "'";
							$resPredialAnt = mysqli_query($linkbd, $sqlrPredialAnt);
							$rowPredialAnt = mysqli_fetch_row($resPredialAnt); */

							$npm = $rowf[0] . "" . $rowf[1] . "" . $request[$i]['codigo_catastro'];
							//$matriculoInmo = $rowf[0] . "" . $rowf[1] . "" . $rowPredialAnt[0];

                            $destinos_admitidos = ['A','B','C','D','E','F','G','H','I','J','K'];

                            //buscar destino dentro de los admitidos, si no se encuentra asignar el valor 'K'
                            $destino = in_array($request[$i]['destino_economico'], $destinos_admitidos) ? $request[$i]['destino_economico'] : 'K';

                            $porcentaje_participacion = round(100 / $request[$i]['total'], 2);

							echo "
							<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
			onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase;'>
								<td>1</td>
								<td>$rowt[0]</td>
								<td>" . $request[$i]['documento'] . "</td>
								<td>$rowt[1]</td>
								<td>$rowt[2]</td>
								<td>$rowt[3]</td>
								<td>$rowt[4]</td>
								<td>$rowt[5]</td>
								<td>" . $request[$i]['direccion'] . "</td>
								<td>$rowf[0]</td>
								<td>$rowf[1]</td>
								<td>$row[1]</td>
								<td>$rowf[0]</td>
								<td>$rowf[1]</td>
								<td>" . $request[$i]['valor_avaluo'] . "</td>
								<td>0</td>
								<td>$valimp</td>
								<td>$npm</td>
								<td>" . $request[$i]['codigo_catastro'] . "</td>
								<td>" . $request[$i]['matriculo_inmobiliaria'] . "</td>
								<td>0</td>
								<td>$tipre</td>
								<td>" . $destino . "</td>
								<td>" . $request[$i]['total'] . "</td>
                                <td>" . $porcentaje_participacion . "</td>
							</tr>
							";
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
					}

					?>
				</div>
			</form>
</body>

</html>