<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require 'comun.inc';
	require 'funciones.inc';

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	session_start();
    date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Contabilidad</title>
		<link href="favicon.ico" rel="shortcut icon"/>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/programas.js"></script>
		<script>
			function guardar()
			{
				var validacion01=document.getElementById('codigo').value;
				var validacion02=document.getElementById('nombre').value;

				if((validacion01.trim()!='')&&(validacion02.trim()!=''))
				{
					despliegamodalm('visible','4','Esta Seguro de Guardar','1');
				}
				else 
				{
					despliegamodalm('visible','2','Falta informacion para Crear el Comprobante');
				}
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
							document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;
							break;

						case "2":
							document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;
							break;

						case "3":
							document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;
							break;

						case "4":
							document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;
							break;	
					}
				}
			}

			function funcionmensaje()
			{
				document.location.href = "cont-tipodoc.php";
			}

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

			function valcodigo()
			{
				document.form2.oculto.value="8";document.form2.submit();
			}
		</script>

	</head>

	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>

		<table>
    		<tr>
				<script>barra_imagenes("cont");</script><?php cuadro_titulos();?>
			</tr>	 

    		<tr>
				<?php menu_desplegable("cont");?>
			</tr>

			<tr>
  				<td colspan="3" class="cinta">
					<a href="cont-tipodoc.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo" /></a>
					<a onClick="guardar();" class="mgbt"><img src="imagenes/guarda.png" title="Guardar" /></a>
					<a href="cont-buscatipodoc.php" class="mgbt"> <img src="imagenes/busca.png" title="Buscar" /> </a>
					<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
					<a onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
                    <a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a">
                    <a href="cont-buscatipodoc.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
				</td>
         	</tr>
		</table>

        <div id="bgventanamodalm" class="bgventanamodalm">
            <div id="ventanamodalm" class="ventanamodalm">
                <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"> 
                </IFRAME>
            </div>
        </div>

 		<form name="form2" method="post" action="cont-tipodoc.php">
    		<table class="inicio" align="center" >
                <tr>
                    <td class="titulos" colspan="6" >.: Agregar Tipo Comprobante</td>

                    <td class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
                </tr>

                <tr>
                    <td class="saludo1" style="width:8%;">.: Codigo:</td>

                    <td style="width:10%;">
						<input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo']?>" style="width:99%;" onBlur="valcodigo();">
					</td>

                    <td class="saludo1" style="width:17%;">.: Nombre Comprobante:</td>

                    <td>
						<input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre']?>" style="width:99.5%">
					</td>

                    <td class="saludo1" style="width:8%;">.: Activo:</td>

                    <td style="width:15%;">
                        <select name="estado" id="estado" style="width:100%;">
                            <option value="S" <?php if ($_POST['estado']=='S'){  echo "SELECTED";}?>>SI</option>
                            <option value="N" <?php if ($_POST['estado']=='N'){  echo "SELECTED";}?>>NO</option>
                        </select>   
                    </td>
                </tr> 

				<tr>
                   	<td class="saludo1" colspan="4" style="background-color: white"></td>

                    <td class="saludo1" style="width:8%;" >.: Categoria:</td>

                    <td style="width:15%;">
                        <select name="categoria" id="categoria" style="width:100%;">
							<option value="">.: Seleccione la categoria</option> 
							<?php
							$sql="SELECT * FROM categoria_compro WHERE estado='S' ORDER BY id";
							$result=mysqli_query($linkbd,$sql);
							while($row = mysqli_fetch_array($result))
							{
								echo "<option value='$row[0]' >$row[1]</option>";
							}
							?>
                        </select>   
                    </td>
                </tr> 		
				
				<tr>
                   	<td class="saludo1" colspan="4" style="background-color: white"></td>

                    <td class="saludo1" style="width:8%;" >.: Tipo Movimiento:</td>

                    <td style="width:15%;">
                        <select name="tipomov" id="tipomov" style="width:100%;">
							<option value="1" <?php if($_POST['tipomov']=='1') echo "SELECTED"; ?> >1 - Entrada </option>
							<option value="2" <?php if($_POST['tipomov']=='2') echo "SELECTED"; ?> >2 -	Salida </option>
                        </select>   
                    </td>
                </tr> 		
    		</table>

            <input type="hidden" name="oculto"  value="1"> 
            <input type="hidden" name="valfocus" id="valfocus" value="1"/> 

            <?php
               	if($_POST['oculto']=="8")
				{
					$sqlr="SELECT * FROM tipo_comprobante WHERE codigo='$_POST[codigo]'";
					$res=mysqli_query($linkbd,$sqlr);
					$ntr = mysqli_num_rows($res);
					if($ntr>0)
					{
						echo"
						<script>
							despliegamodalm('visible','2','Este codigo ya existe');
							document.getElementById('valfocus').value='2';
						</script>";
					}
				}

                if($_POST['oculto']=="2")
                {
                    if($_POST['nombre']!="")
                    {
						$mxa=selconsecutivo('tipo_comprobante','id_tipo');

						$codigoReversar = 0;
						$codigoReversar = 2000 + $_POST['codigo'];
						$nombreReversar = "Reversion $_POST[nombre]";
						$mxa2 = $mxa + 1;

						$sqlr="INSERT INTO tipo_comprobante (id_tipo,nombre,estado,codigo,fijo,id_cat,tipo_movimiento) VALUES ('$mxa','$_POST[nombre]','$_POST[estado]', '$_POST[codigo]','S','$_POST[categoria]', '$_POST[tipomov]')";

						mysqli_query($linkbd,$sqlr);

						$sqlReversar="INSERT INTO tipo_comprobante (id_tipo,nombre,estado,codigo,fijo,id_cat,tipo_movimiento) VALUES ('$mxa2','$nombreReversar','$_POST[estado]', '$codigoReversar','S','$_POST[categoria]', '$_POST[tipomov]')";

                        if (!mysqli_query($linkbd,$sqlReversar))
						{
							echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la peticion');</script>";
						}
                        else 
						{
							echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
						}
                    }
                }
            ?> 
		</form>
	</body>
</html>
