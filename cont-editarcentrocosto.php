<?php
    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require 'comun.inc';
	require 'funciones.inc';

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	session_start();
    date_default_timezone_set("America/Bogota");

	$scroll=$_GET['scrtop'];
	$totreg=$_GET['totreg'];
	$idcta=$_GET['idcta'];
	$altura=$_GET['altura'];
	$filtro="'".$_GET['filtro']."'";

?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Contabilidad</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
		<script type="text/javascript" src="JQuery/alphanum/jquery.alphanum.js"></script>
		<script>
			function guardar()
			{
				var validacion01 = document.getElementById('nombre').value;
				if(validacion01.trim() != ''){despliegamodalm('visible','4','Esta Seguro de Modificar','1');}
				else {despliegamodalm('visible','2','Falta informacion para modificar el Centro Costo');}
	 		}
			function despliegamodalm(_valor,_tip,mensa,pregunta)
			{
				document.getElementById("bgventanamodalm").style.visibility = _valor;
				if(_valor == "hidden"){document.getElementById('ventanam').src = "";}
				else
				{
					switch(_tip)
					{
						case "1":
							document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos="+mensa;break;
						case "2":
							document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos="+mensa;break;
						case "3":
							document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos="+mensa;break;
						case "4":
							document.getElementById('ventanam').src = "ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;break;
					}
				}
			}
			function funcionmensaje(){}
			function respuestaconsulta(pregunta)
			{
				switch(pregunta)
				{
					case "1":
						document.getElementById('oculto').value = '2';
						document.form2.submit();
						break;
				}
			}
			function adelante(scrtop, numpag, limreg, filtro, next)
			{
				location.href = "cont-editarcentrocosto.php?idtipocom="+next+"&scrtop="+scrtop+"&numpag="+numpag+"&limreg="+limreg+"&filtro="+filtro;
			}
			function atrasc(scrtop, numpag, limreg, filtro, prev)
			{
				location.href = "cont-editarcentrocosto.php?idtipocom="+prev+"&scrtop="+scrtop+"&numpag="+numpag+"&limreg="+limreg+"&filtro="+filtro;
			}
			function iratras(scrtop, numpag, limreg, filtro)
			{
				var idcta = document.getElementById('codigo').value;
				location.href = "cont-buscacentrocosto.php?idcta="+idcta+"&scrtop="+scrtop+"&numpag="+numpag+"&limreg="+limreg+"&filtro="+filtro;
			}
			function despliegamodal2(_valor)
			{
				document.getElementById("bgventanamodal2").style.visibility = _valor;
				if(_valor == "hidden")
				{
					document.getElementById('ventana2').src = "";
					document.form2.submit();
				}
				else 
				{
					document.getElementById('ventana2').src = "ventana-cuentaspatrimonio.php";
				}
			}
		</script>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<?php
			$numpag = $_GET['numpag'];
			$limreg = $_GET['limreg'];
			$scrtop = 26*$totreg;
		?>
		<table>
			<tr><script>barra_imagenes("cont");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("cont");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<img src="imagenes/add.png" title="Nuevo" onClick="location.href='cont-centrocostos.php'" class="mgbt">
					<img src="imagenes/guarda.png" title="Guardar" onClick="guardar();" class="mgbt">
					<img src="imagenes/busca.png" title="Buscar" onClick="location.href='cont-buscacentrocosto.php'" class="mgbt">
					<img src="imagenes/agenda1.png" title="Agenda" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt">
					<img src="imagenes/nv.png" title="Nueva ventana" onClick="<?php echo paginasnuevas("cont");?>" class="mgbt">
					<img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt">
					<img src="imagenes/iratras.png" title="Atr&aacute;s" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)" class="mgbt">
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
			<?php
				unset($numcc);
				$concc = 0;
				$indicc = '';
				$sqlx = "SELECT id_cc FROM centrocosto ORDER BY id_cc ASC";
				$resx = mysqli_query($linkbd,$sqlx);
				while($rowx = mysqli_fetch_row($resx))
				{
					$numcc[] = $rowx[0];
					if($rowx[0] == $_GET['idtipocom'])
					{
						$indicc = $concc;
					}
					$concc++;
				}
				$concc--;
				if(($indicc - 1) >= 0){$mincc = $indicc - 1;}
				else{$mincc = $indicc;}
				if(($indicc +1)<= $concc){$maxcc = $indicc +1;}
				else{$maxcc = $indicc;}
				if(!$_POST['oculto'])
				{
					$sqlr = "Select * from centrocosto where id_cc='".$_GET['idtipocom']."'";
					$res = mysqli_query($linkbd,$sqlr);
					while($row = mysqli_fetch_row($res))
					{
						$_POST['idcomp'] = $row[0];
						$_POST['nombre'] = $row[1];
						$_POST['estado'] = $row[2];
						$_POST['tipo'] = $row[3];
						$_POST['codigo'] = $row[0];
						if($row[4]!= '')
						{
							$_POST['cuenta'] = $row[4];
							$_POST['ncuenta'] = buscacuenta($row[4]);
						}
						else
						{
							$_POST['cuenta'] = $_POST['ncuenta'] = '';
						}
					}
				}
				//NEXT
				$sqln = "select * from centrocosto where id_cc > '".$_POST['idcomp']."' ORDER BY id_cc ASC LIMIT 1";
				$resn = mysqli_query($linkbd,$sqln);
				$row = mysqli_fetch_row($resn);
				$next = $row[0];
				//PREV
				$sqlp = "select *from centrocosto where id_cc < '".$_POST['idcomp']."' ORDER BY id_cc DESC LIMIT 1";
				$resp = mysqli_query($linkbd,$sqlp);
				$row = mysqli_fetch_row($resp);
				$prev = $row[0];
			?>
			<table class="inicio ancho" align="center">
				<tr>
					<td class="titulos" colspan="7">.: Editar Centro Costo</td>
					<td class="cerrar" style="width:7%" onClick="location.href='cont-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="saludo1" style="width:8%;">.: C&oacute;digo:</td>
					<td style="width:13%;">
						<a onClick="atrasc(<?php echo "'$scrtop', '$numpag', '$limreg', '$filtro', '".$numcc[$mincc]."'"?>)"  style="cursor:pointer;"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a> 
						<input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo']?>" style="width:50%;" maxlength="2" readonly/>
						<a onClick="adelante(<?php echo "'$scrtop', '$numpag', '$limreg', '$filtro', '".$numcc[$maxcc]."'"?>)"  style="cursor:pointer;"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a> 
						<input type="hidden" value="<?php echo $_POST['maximo']?>" name="maximo">
						<input type="hidden" value="<?php echo $_POST[$linkbd]?>" name="codrec" id="codrec">
					</td>
					<td class="saludo1" style="width:15%;">.: Nombre Centro Costo:</td>
					<td colspan="4"><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre']?>" style="width:100%;" onKeyUp="return tabular(event,this)"/></td>
				</tr>
				<tr>
					<td class="saludo1">.: Tipo:</td>
					<td>
						<select name="tipo" id="tipo" style="width:98%;">
							<option value="S" <?php if($_POST['tipo']=='S') echo "selected" ?>>Entidad</option>
							<option value="N" <?php if($_POST['tipo']=='N') echo "selected" ?>>Externo</option>
						</select>
					</td>
					<td class="saludo1">.: Cuenta Patrimonio:</td>
					<td style="width:15%"><input class="colordobleclik" name="cuenta" id="cuenta" type="text"  value="<?php echo $_POST['cuenta']?>" onKeyUp="return tabular(event,this) " style="width:100%;" onChange="buscacta(event)" ondblClick="despliegamodal2('visible');" autocomplete="off"></td>
					<td style="width:30%"><input name="ncuenta" type="text" value="<?php echo $_POST['ncuenta']?>" style="width:100%" readonly></td>
					<td class="saludo1" style="width:8%;">Activo:</td>
					<td>
						<select name="estado" id="estado" style="width:100%;">
							<option value="S" <?php if($_POST['estado']=='S') echo "selected" ?>>SI</option>
							<option value="N" <?php if($_POST['estado']=='N') echo "selected" ?>>NO</option>
						</select>
					</td>
				</tr>
			</table>
			<input type="hidden" name="oculto" id="oculto" value="1">
			<input type="hidden" name="idcomp" id="idcomp" value="<?php echo $_POST['idcomp']?>">
			<?php
				if($_POST['oculto'] == "2")
				{
					$sqlr = "UPDATE centrocosto SET nombre = '".$_POST['nombre']."', estado = '".$_POST['estado']."', entidad = '".$_POST['tipo']."', cuenta_patrimonio = '".$_POST['cuenta']."' WHERE id_cc = '".$_POST['idcomp']."'";
					if (!mysqli_query($linkbd,$sqlr)){echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la petición');</script>";}
					else {echo "<script>despliegamodalm('visible','3','Se ha modificado con Exito el centro de costo');</script>";}
				}
			?>
			<script type="text/javascript">$('#nombre').alphanum({allow: ''});</script>
			<script type="text/javascript">$('#codigo').numeric({allowThouSep: false,allowDecSep: false,allowMinus: false,maxDigits: 2});</script> 
		</form>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"> 
				</IFRAME>
			</div>
		</div>
	</body>
</html>
