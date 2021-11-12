<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	sesion();
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET["codpag"],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>

<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=utf8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Ideal - Presupuesto</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
		<script type="text/javascript" src="JQuery/alphanum/jquery.alphanum.js"></script>
		<script>
			function guardar()
			{
				var validacion01=document.getElementById('codigo').value;
				var validacion02=document.getElementById('nombre').value;
				if((validacion01.trim()!='')&&(validacion02.trim()!='')&&(document.getElementById('tipo').value!=""))
					{despliegamodalm('visible','4','Esta Seguro de Guardar','1');}
				else {despliegamodalm('visible','2','Falta informacion para Crear el Centro Costo');}
			}
			function despliegamodalm(_valor,_tip,mensa,pregunta)
			{
				document.getElementById("bgventanamodalm").style.visibility=_valor;
				if(_valor=="hidden")
				{
					document.getElementById('ventanam').src="";
					if(document.getElementById('valfocus').value=="2")
					{
						document.getElementById('valfocus').value='1';
						document.getElementById('codigo').focus();
						document.getElementById('codigo').select();
					}
				}
				else
				{
					switch(_tip)
					{
						case "1":
							document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;break;
						case "2":
							document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;break;
						case "3":
							document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;break;
						case "4":
							document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;break;	
					}
				}
			}
			function funcionmensaje(){document.location.href = "ccp-uniejecutora.php";}
			function respuestaconsulta(pregunta)
			{
				switch(pregunta)
				{
					case "1":
						document.form2.oculto.value="2";
						document.form2.submit();
						break;
				}
			}
			function valcodigo(){document.form2.oculto.value="8";document.form2.submit();}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("ccpet");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<img src="imagenes/add.png" title="Nuevo" onClick="location.href='ccp-uniejecutora.php'" class="mgbt"/><img src="imagenes/guarda.png" title="Guardar" onClick="guardar();" class="mgbt"/><img src="imagenes/busca.png" title="Buscar" onClick="location.href='ccp-buscauniejecutora.php'" class="mgbt" /><img src="imagenes/agenda1.png" title="Agenda" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"/><img src="imagenes/nv.png" title="Nueva Ventana" onClick="<?php echo paginasnuevas("ccpet");?>" class="mgbt">
				</td>
			</tr>
		</table>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"> 
				</IFRAME>
			</div>
		</div>
		<form name="form2" method="post" action="">
			<table class="inicio" align="center">
				<tr>
					<td class="titulos" colspan="6">.: Crear Unidad Ejecutora</td>
					<td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="tamano01" style="width:8%;">.: C&oacute;digo:</td>
					<td style="width:8%;"><input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo']?>" style="width:98%;height:30px;" onKeyUp="return tabular(event,this)" onBlur="valcodigo();"/></td>
					<td class="tamano01" style="width:15%;">.: Nombre Secci&oacute;n Presupuestal:</td>
					<td><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre']?>" style="width:80%;height:30px;" onKeyUp="return tabular(event,this)"/></td>
				</tr>
				<tr>
					<td class="tamano01" style="width:8%;">.: Entidad:</td>
					<td>
						<select name="tipo" id="tipo" style="width:98%;height:30px;">
							<option value="" >Seleccione...</option>
							<option value="S" <?php if ($_POST['tipo']=="S"){echo "selected";}?>>INTERNO</option>
							<option value="N" <?php if ($_POST['tipo']=="N"){echo "selected";}?>>EXTERNO</option>
						</select> 
					</td>
					<td class="tamano01">.: Activo:</td>
					<td>
						<select name="estado" id="estado" style="width:12%;height:30px;">
							<option value="" >Seleccione...</option>
							<option value="S" <?php if ($_POST['estado'] == "S"){echo "selected";}?>>SI</option>
							<option value="N" <?php if ($_POST['estado'] == "N"){echo "selected";}?>>NO</option>
						</select>
					</td>
				</tr>
			</table>
			<input type="hidden" name="oculto" id="oculto" value="1"/>
			<input type="hidden" name="valfocus" id="valfocus" value="1"/>
			<?php
				if($_POST['oculto']=="8")
				{
					$sqlr = "SELECT * FROM pptouniejecu WHERE id_cc='".$_POST['codigo']."'";
					$res = mysqli_query($linkbd,$sqlr);
					$ntr = mysqli_num_rows($res);
					if($ntr>0)
						echo"
							<script>
								despliegamodalm('visible','2','Este codigo ya existe');
								document.getElementById('valfocus').value='2';
							</script>";
				}
				if($_POST['oculto']=="2")
				{
					$sqlr="INSERT INTO pptouniejecu (id_cc,nombre,estado,entidad)VALUES ('".$_POST['codigo']."','".$_POST['nombre']."', '".$_POST['estado']."','".$_POST['tipo']."')";

					if (mysqli_query($linkbd,$sqlr)){

						if ($_POST['tipo'] == 'S') {
							$idSeccionPresupuestal = selconsecutivo('pptoseccion_presupuestal', 'id_seccion_presupuestal');

							$sqlr = "INSERT INTO pptoseccion_presupuestal (id_seccion_presupuestal, id_unidad_ejecutora, nombre, estado) VALUES ($idSeccionPresupuestal, '$_POST[codigo]', '$_POST[nombre]', '$_POST[estado]')";

							if (mysqli_query($linkbd,$sqlr)) {
								
								echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
							}
							else {
								echo "<script>despliegamodalm('visible','2','No se pudo ejecutar el guardado');</script>";	
							}
						}
						else {
							echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
						}
					}
					else {
						
						echo "<script>despliegamodalm('visible','2','No se pudo ejecutar el guardado');</script>";
					}
				}
			?>
			<script type="text/javascript">$('#nombre').alphanum({allow: ''});</script>
			<script type="text/javascript">$('#codigo').numeric({allowThouSep: false,allowDecSep: false,allowMinus: false,maxDigits: 2});</script>
		</form>
	</body>
</html>