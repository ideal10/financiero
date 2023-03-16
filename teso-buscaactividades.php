<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function verUltimaPos(idcta, filas, filtro){
				var scrtop=$('#divdet').scrollTop();
				var altura=$('#divdet').height();
				var numpag=$('#nummul').val();
				var limreg=$('#numres').val();
				if((numpag<=0)||(numpag==""))
					numpag=0;
				if((limreg==0)||(limreg==""))
					limreg=10;
				numpag++;
				location.href="teso-editaactividades.php?idtipocom="+idcta+"&scrtop="+scrtop+"&totreg="+filas+"&altura="+altura+"&numpag="+numpag+"&limreg="+limreg+"&filtro="+filtro;
			}
			function guardar(){
				Swal.fire({
					icon: 'question',
					title: '¿Esta seguro de modificar los porcentajes?',
					showDenyButton: true,
					confirmButtonText: 'Guardar',
					confirmButtonColor: '#01CC42',
					denyButtonText: 'Cancelar',
					denyButtonColor: '#FF121A',
				}).then(
					(result) => {
						if (result.isConfirmed){
							document.getElementById('oculto').value = '2';
							document.form2.submit();
						}
						else if (result.isDenied){
							Swal.fire({
								icon: 'info',
								title: 'No se modificaron los porcentajes',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						}
					}
				)
			}
			function validar(formulario){
				document.form2.action="cont-terceros.php";
				document.form2.submit();
			}
			function cleanForm(){
				document.form2.nombre1.value="";
				document.form2.nombre2.value="";
				document.form2.apellido1.value="";
				document.form2.apellido2.value="";
				document.form2.documento.value="";
				document.form2.codver.value="";
				document.form2.telefono.value="";
				document.form2.direccion.value="";
				document.form2.email.value="";
				document.form2.web.value="";
				document.form2.celular.value="";
				document.form2.razonsocial.value="";
			}
			function crearexcel(){
				document.form2.action="teso-buscaactividadesexcel.php";
				document.form2.target="_BLANK";
				document.form2.submit();
				document.form2.action="";
				document.form2.target="";
			}
			function allowDrop(ev) {
				ev.preventDefault();
			}
			function drag(ev,id) {
				ev.dataTransfer.setData("text", ev.target.value);
				ev.dataTransfer.setData("idcod", id);
			}
			function drop(ev) {
				ev.preventDefault();
				var data = ev.dataTransfer.getData("text");
				ev.target.value = data;
				let vidmod = document.getElementById('idmod');
				if(vidmod.value !=''){
					vidmod.value = vidmod.value + ','+ ev.dataTransfer.getData("idcod");
				}else{
					vidmod.value = ev.dataTransfer.getData("idcod");
				}
			}
			function fcambio(id){
				let vidmod = document.getElementById('idmod');
				if(vidmod.value !=''){
					vidmod.value = vidmod.value + ','+ id;
				}else{
					vidmod.value = id;
				}
			}
			function verificazero(id){
				let numid = document.getElementsByName('vporcentaje1[]').item(id);
				if(numid.value == '0'){
					numid.value = '';
				}
			}
			function verificavacio(id){
				let numid = document.getElementsByName('vporcentaje1[]').item(id);
				if(numid.value == ''){
					numid.value = '0';
				}
			}
		</script>
		<?php
			$scrtop=$_GET['scrtop'];
			if($scrtop=="") $scrtop=0;
			echo"<script>
				window.onload=function(){
					$('#divdet').scrollTop(".$scrtop.")
				}
			</script>";
			$gidcta=$_GET['idcta'];
			if(isset($_GET['filtro']))
				$_POST['nombre']=$_GET['filtro'];
		?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("teso");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<a href="teso-actividades.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a> 
					<img src="imagenes/guarda.png" title="Guardar" onClick="guardar();" class="mgbt">
					<a class="mgbt"><img src="imagenes/buscad.png"/></a> 
					<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda"/></a>
					<a onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a> 
					<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
					<a onclick="crearexcel()" class="mgbt"><img src="imagenes/excel.png" title="Excel"></a>
				</td>
			</tr>	
		</table>
		<form name="form2" method="post" action="teso-buscaactividades.php">
			<?php
				if($_POST['oculto']==''){
					$_POST['idmod']='';
				}
				if($_GET['numpag']!=""){
					$oculto=$_POST['oculto'];
					if($oculto!=2){
						$_POST['numres']=$_GET['limreg'];
						$_POST['numpos']=$_GET['limreg']*($_GET['numpag']-1);
						$_POST['nummul']=$_GET['numpag']-1;
					}
				}else{
					if($_POST['nummul'] == ""){
						$_POST['numres'] = 10;
						$_POST['numpos'] = 0;
						$_POST['nummul'] = 0;
					}
				}
			?>
			<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres'];?>"/>
			<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos'];?>"/>
			<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul'];?>"/>
			<table  class="inicio ancho">
				<tr >
					<td class="titulos" colspan="3">:: Buscar Actividades </td>
					<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td style="width:3.5cm" class="saludo1">:. C&oacute;digo o Nombre:</td>
					<td style="width:60%"><input type="text" name="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:100%"></td>
					<td style="padding-bottom:0px"><em class="botonflechaverde" onClick="document.form2.submit();">Buscar</em></td>
				</tr>
			</table>
			<input type="hidden" name="oculto" id="oculto" value="1" >
			<input type="hidden" name="idmod" id="idmod" value="<?php echo $_POST['idmod']; ?>"> 
			<div class="subpantalla" style='height:66vh; width:99.5%; margin-top:0px; overflow:hidden' id="divdet">
				<?php
					$sql = "SELECT MAX(version) FROM codigosciiu";
					$res = mysqli_query($linkbd,$sql);
					$row = mysqli_fetch_row($res);
					$version = $row[0];
					$sql = "SELECT MAX(version) FROM codigosciiu WHERE version <> $version";
					$res = mysqli_query($linkbd,$sql);
					$row = mysqli_fetch_row($res);
					$version2 = $row[0];
					$crit1 = "";
					if ($_POST['nombre'] != ""){
						$crit1 = "and concat_ws(' ', codigo, nombre) LIKE '%".$_POST['nombre']."%'";
					}
					//sacar el consecutivo 
					$sqlr="SELECT * FROM codigosciiu WHERE  version = '$version' $crit1 ORDER BY id";
					$resp = mysqli_query($linkbd,$sqlr);
					$ntr = mysqli_num_rows($resp);
					$_POST['numtop'] = $ntr;
					echo "
					<table class='tablamv'>
						<thead>
							<tr>
								<th class='titulosnew02' style='width:60.2%;'>.: versión N°: $version</th>
								<th class='titulosnew03'>.: versión N°: $version2</th>
							</tr>
							<tr>
								<th class='titulosnew00' style='width:5%;'>División</th>
								<th class='titulosnew00' style='width:5%;'>Grupo</th>
								<th class='titulosnew00' style='width:5%;'>Clase</th>
								<th class='titulosnew00' style='width:40%;'>Nombre</th>
								<th class='titulosnew00' style='width:5%;'>Porcentaje</th>
								<th class='titulosnew01' >Nombre</th>
								<th class='titulosnew01' style='width:5%;'>Porcentaje</th>
							</tr>
						</thead>
						<tbody>";	
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$filas = 1;
					$x = 0;
					while ($row = mysqli_fetch_row($resp)) {
						if($gidcta != ""){
							if($gidcta == $row[0]){
								$estilo = 'background-color:yellow';
							}else{
								$estilo = "";
							}
						}else{
							$estilo="";
						}
						$idcta = "'".$row[0]."'";
						$numfil = "'".$filas."'";
						$filtro = "'".$_POST['nombre']."'";
						if($row[3] == '' && $row[4] == '' && $row[0] == ''){
							$division1 = $row[6];
						}else{
							$division1 = $row[3];
						}
						$grupo1 = $row[4];
						$clase1 = $row[0];
						if($row[0] != ''){
							$negrita = '';
							$sololectura = "tabindex='$x' onfocusout='verificavacio($x)'";
							$sql2 = "SELECT nombre, porcentaje FROM codigosciiu WHERE codigo = '$row[0]' AND version = '$version2'";
							$res2 = mysqli_query($linkbd,$sql2);
							$row2 = mysqli_fetch_row($res2);
							$nombre2 = $row2[0];
							if($_POST['oculto'] == ''){
								$_POST['vporcentaje1'][$x] = $row[2];
								$_POST['vporcentaje2'][$x] = $row2[1];
							}
						}else{
							$negrita = 'font-weight:bold;';
							$sololectura = 'readonly';
							if($_POST['oculto'] == ''){
								$_POST['vporcentaje1'][$x] = '';
								$_POST['vporcentaje2'][$x]  = '';
							}
							$nombre2 = '';
						}
						$_POST['codpor'][$x] = $clase1;
						echo"
						<input type='hidden' name='codpor[]' value='".$_POST['codpor'][$x]."'>
						<tr class='$iter' style='text-transform:uppercase;$negrita $estilo' >
							<td style='text-align:center; width:5%;'>$division1</td>
							<td style='text-align:center; width:5%;'>$grupo1</td>
							<td style='text-align:center; width:5%;'>$clase1</td>
							<td style='width:40%;'>".(strtoupper($row[1]))."</td>
							<td style='text-align:center; width:5%;' ><input type='text' name='vporcentaje1[]' value='".$_POST['vporcentaje1'][$x]."' style='text-align:right;width:100%;' class='inpnovisibles' autocomplete='off' onkeypress=\"return validanumeros(event);\" ondrop=\"drop(event)\" ondragover=\"allowDrop(event)\" onchange='fcambio($x);' onclick='verificazero($x)' $sololectura></td>
							<td>$nombre2</td>
							<td style='text-align:center; width:5%;'><input type='text' name='vporcentaje2[]' value='".$_POST['vporcentaje2'][$x]."' style='text-align:right;width:100%;' class='inpnovisibles' autocomplete='off' draggable='true' ondragstart=\"drag(event,$x)\" readonly></td>";
						$idcta = "'".$row[0]."'";
						$numfil = "'".$filas."'";
						echo"
						</tr>";
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$filas++;
						$x++;
					}
					echo"
						</tbody>
					</table>";
				?>
			</div>
			<?php
				if($_POST['oculto'] == '2'){
					$idcambio = explode(",", $_POST['idmod']);
					$numid = count($idcambio); 
					for ($x = 0; $x < $numid; $x++){
						if($_POST['codpor'][$idcambio[$x]] != ''){
							$sql = "UPDATE codigosciiu SET porcentaje ='".$_POST['vporcentaje1'][$idcambio[$x]]."' WHERE codigo = '".$_POST['codpor'][$idcambio[$x]]."' AND version = '$version'";
							$res = mysqli_query($linkbd,$sql);
							$row = mysqli_fetch_row($res);
						}
					}
				}
			?>
		</form>
	</body>
</html>