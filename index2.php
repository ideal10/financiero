<?php 
	require "comun.inc";
	require"funciones.inc";
	session_start();
	session_destroy();
	$linkbd=conectar_bd();
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: FINANCIERO</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/cssimagenes.css" rel="stylesheet" type="text/css" />
		<style>
			body
			{
				background:url(imagenes/aguacolor03.jpg);
				background-size:cover !important;
				margin: 0 !important;
			}
			.example1
			{
				font-size:12;
				color:black;
				position: absolute;
				width: 80%;
				height: 100%;
				margin: 0;
				text-align: center;
				transform:translateX(100%);/* Starting position */
				animation: example1 15s linear infinite;/* Apply animation to this element */
			}
			@keyframes example1 /* Move it (define the animation) */
			{
				0% {transform: translateX(100%);}
				100% {transform: translateX(-100%);}
			}
		</style>
		<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
		<script type="text/javascript" src="JQuery/jquery.ripples.js"></script>
		<script>$(document).ready(function(){$('body').ripples({resolution: 512,dropRadius: 10,perturbance: 0.04});});</script>
		<script>
			function despliegamodalm(_valor,mensa)
			{
				document.getElementById("bgventanamodalm").style.visibility=_valor;
				if(_valor=="hidden") {document.getElementById('ventanam').src="";}
				else {document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;}
			}
			var ctrlPressed = false;
			var tecla01 = 16, tecla02 = 66;
			
			$(document).keydown(function(e){
			if (e.keyCode == tecla01){ctrlPressed = true;}
			if (ctrlPressed && (e.keyCode == tecla02))
			{
				if(document.form1.vistab.value=="hidden")
				{
					document.form1.vistab.value="visible";
					document.form1.oculto.value="2";
					document.form1.submit();
				}
				else 
				{
					document.form1.vistab.value="hidden";
					document.form1.oculto.value="2"
					document.form1.submit();
				}
			}
			if (e.keyCode == '13'){document.form1.submit();}
			});
			$(document).keyup(function(e){
			if (e.keyCode ==tecla01){ctrlPressed = false;}
			});
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<form name="form1" method="post" action="index2.php"> 
			<?php 
				if($_POST[oculto]=="")
				{
					$_POST[vistab]='hidden';
					$contenido = file_get_contents('comun.inc');
					$contenido = explode("\n",$contenido);
					$nombase = explode('//', $contenido[2]); 
					$_POST[basesfun]=$nombase[1];
				}
			?>
			<div  style="margin: 40px auto; padding: 10px; width:33%; list-style: outside none none; border-color: white;border-radius: 7px 7px 9px 9px; border-style: none none solid; box-shadow: 0 0px 5px 5px white inset;background-color: hsla(120,25%,65%,0.86)" >
				<div><br><br><img src="imagenes/FONDO-2.png" align="absmiddle" style="width:100%"><br><br></div>
				<table class="inicio"  style=" padding: 0; position: relative; width: 100%;height: 15.5em; list-style: none; border: 3px solid #eee; border-radius: 5px; box-shadow: 0 0 10px #000; overflow: hidden;">
					<tr>
						<td style="border-bottom:#222 thin dotted; background-color:rgba(44,231,47,1.00); color:#FFFFFF; width:100%" colspan="3"><image src='imagenes/llaves.png' style=" height:40%; width:12%; "> Inicio de Sesion :.</td>	
					</tr>
					<tr>
						<td style="border-bottom:#222 thin dotted; background-color: rgba(80,179,0,1.00); text-align:center; width:10%; height:20%" colspan="1"><image src='imagenes/usuario_on.png' style=" height:20%; width:60%;"></td>
						<td style="border-bottom:#222 thin dotted; background-color: #eeeeee;"> Usuario :.</td> 
						<td style="border-bottom:#222 thin dotted; text-align:center"><input type="text" name="user" id="user" value="<?php echo $_POST[user];?>" style="width:65%; height:90%"/></td>
											</tr>
					<tr>
						<td style="border-bottom:#222 thin dotted; background-color: rgba(80,179,0,1.00); text-align:center; width:10%; height:20%" colspan="1"><image src='imagenes/candado.png' style=" height:16%; width:50%;"></td> <td style="border-bottom:#222 thin dotted; background-color: #CCCCCC " colspan="1" >Contrase&ntilde;a :.</td>
						<td style=" text-align:center;border-bottom:#222 thin dotted;"><input type="password" name="pass" id="pass" value="<?php echo $_POST[pass];?>"  style="width:65%; height:90%" /></td>
					</tr>
					<tr>
						<td colspan="3" style="padding-bottom:5px; text-align: center;" ><em class="botonflecha" onClick="document.form1.submit();">Aceptar</em></td>
					</tr>
				</table>
				<br><br>
			</div>
			<div class="inicio" style="position: fixed;bottom: 0;left: 0px;margin: 0px; width:100%; height: 3%; text-align: right"><h3 class='example1'>Este Software es de Propiedad de IDEAL 10 SAS, su uso debe ser autorizado</h3></div>
			<div style="margin-top:7%;">
				
			
        <div id="bgventanamodalm" class="bgventanamodalm">
            <div id="ventanamodalm" class="ventanamodalm">
                <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;" > 
                </IFRAME>
            </div>
        </div>
        <input type="hidden" name="oculto" id="oculto" value="1"/>
        <input type="hidden" name="vistab" id="vistab" value="<?php echo $_POST[vistab];?>"/>
        	<?php 
				if ($_POST[user]!="" && $_POST[pass]!="" && $_POST[oculto]=="1")
				{
					$valap=validasusuarioypass($_POST[user],$_POST[pass]);
					if ($valap == ""){echo"<script>despliegamodalm('visible','Error el Usuario o la Contraseña no son correctos');</script>";}
					else {echo"<script>document.form1.action='principal.php';document.form1.submit();</script>";}
				}
				else if($_POST[user]=="" && $_POST[oculto]=="1"){echo"<script>despliegamodalm('visible','Debe Ingresar Nombre del Usuario');</script>";}
				else if( $_POST[oculto]=="1"){echo"<script>despliegamodalm('visible','Debe Ingresar La Clave Asignada');</script>";}
			?>
            </div>
            <div style="visibility:<?php echo $_POST[vistab];?>;">
            	<table>
                	<tr>
                    	<td>
                            <select name="basesfun" id="basesfun">
                                <?php
                                    $sqlr="show databases";
                                    $resp = mysql_query($sqlr,$linkbd);
                                    while ($row =mysql_fetch_row($resp)) 
                                    {
                                        if("$row[0]"==$_POST[basesfun]){echo "<option value='$row[0]' SELECTED>$row[0]</option>";}
                                        else {echo "<option value='$row[0]'>$row[0]</option>";}
                                    }
                                ?>
                            </select>
         				</td>
					</tr>
                    <tr>
                    	<td>
               				<input type="button" name="bcambio" id="bcambio" value="Cambio de Base" onClick="document.form1.oculto.value='4'; document.form1.submit();"/>
                     	</td>
                  	</tr>
             	</table>
                <?php
					if($_POST[oculto]=="4")
					{
						$archivo = 'comun.inc';
						$contenido = file_get_contents($archivo);
						$contenido = explode("\n",$contenido);
						$contenido[2] = "//$_POST[basesfun]//";
						$contenido[5] = '	$datin[0] = \''.$_POST[basesfun].'\';';
						$contenido = implode("\n",$contenido);
						$abrir = fopen($archivo,'w');
						fwrite($abrir,$contenido);
						fclose($abrir);
						echo"<script>location.href='index2.php'</script>";
					}
				?>
            </div>
      	</form>
	</body>
</html>
