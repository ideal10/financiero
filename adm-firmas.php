<?php
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$_SESSION["usuario"] ;
	$_SESSION["perfil"] ;
	$_SESSION["linkset"] ;
	$linkbd=conectar_v7();	
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	header("Cache-control: private"); // Arregla IE 6
	date_default_timezone_set("America/Bogota");
	titlepag();
	if(!checkPermisoLegacy("r","adm-firmas")){
		header("location: index2");
		die();
	}
?>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL - Administracion</title>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
		<link href="css/tabs.css" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/programas.js"></script>
        <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js"></script>
        <script type="text/javascript" src="JQuery/autoNumeric-master/autoNumeric-min.js"></script>
		<script>
			jQuery(function($){ $('#vltmindustria').autoNumeric('init');});
			function guardar()
			{
	
				if (confirm("Esta Seguro de Guardar"))
				{
					document.form2.oculto.value=2;
					document.form2.submit();
				}
			}
		</script>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("adm");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("adm");?></tr>
   			
    	</table>	
		
			<tr>
  				<?php
					$data['botones'] = [
						"nuevo" => ["mostrar"=>checkPermisoLegacy("w"),"evento"=>"onclick","funcion"=>"document.form2.submit();"],
						"guardar" => ["mostrar"=>checkPermisoLegacy("w","adm-firmas"),"evento"=>"onclick","funcion"=>"guardar()"],
						"ventana" => ["mostrar"=>true],
						"duplicar_ventana" => ["mostrar"=>true,"url"=>URL_LEGACY."/adm-firmas"],
					];
					getTemplateLegacy('navButtons',$data);
				?>
    		</tr>

		<form name="form2" method="post" >
			<?php
 				$vigusu=vigencia_usuarios($_SESSION['cedulausu']);
			
  					$_POST['diacorte']=1;
					$angu=array();
					$selregis="SELECT id_comprobante,id_cargo FROM pptofirmas WHERE vigencia='$vigusu'";
					$resul=mysqli_query($linkbd,$selregis);
					while($filas=mysqli_fetch_row($resul))
					{
						$angu[]="$filas[0]-$filas[1]";
					}
  					
			?>
       				<div style="height:68%; width:99.6%; overflow-x: scroll;"> 
         				<table class="inicio" >
							<head>
								<td class='titulos2' align="center">Cargos</td>
							<?php 
								//selecciona el nombre del cargo registrado, para el titulo de la tabla
								$sqlr="select nombrecargo from planaccargos where estado='S' order by codcargo";
								$res = mysqli_query($linkbd,$sqlr);
								$cont=count($angu);
								$k=0;
								echo "<td class='titulos2' align='center'>BENEFICIARIO</td>";
								while($row=mysqli_fetch_row($res))
								{
									echo "<td class='titulos2' align='center'>$row[0]</td>";
								}
								//seleccionael nombre y el id de cada comprobante de contabilidad
								$sqlr="select nombre,id_tipo from pptotipo_comprobante where estado='S' order by id_tipo";
								$res = mysqli_query($linkbd,$sqlr);
								?>
								</head>
								<?php								
								while($row=mysqli_fetch_row($res))
								{
									echo "<tr>";
									echo "<td class='saludo1'>$row[0]</td>";
									//selecciona el codigo del cargo para crear los checkboxs
									$sqlr1="select codcargo from planaccargos where estado='S' order by codcargo";
									$res1 = mysqli_query($linkbd,$sqlr1);
									while($row1=mysqli_fetch_row($res1))
									{
										$posCargo=$row1[0]-1;
										$pos="$row[1]-$posCargo";
										$check="";
										for($f=0;$f<$cont;$f++)
										{
											if($angu[$f]==$pos){
												$check="checked";
											}
										}
										
										$k=$f+$cont;
										$_POST['select1']="$row[1]-$posCargo";
										
										echo "<td class='saludo1' align='center'><input name='selec[]' value='$_POST[select1]' type='checkbox' $check/></td>";	
									}
									echo "</tr>";
								} 
							?>
							
							</tr>
							<input type="hidden" value="0" name="oculto">
						</table>
			</div>
      		<?php
				$oculto=$_POST['oculto'];
				if($oculto=="2")
				{echo "hola";
					//recorrer el array donde se guardan los check seleccionados
					//elimina registro si existen en tabla firmas
					$delregis="DELETE FROM pptofirmas";
					mysqli_query($linkbd,$delregis);
					foreach($_POST['selec'] as $key=>$value)
					{
						//varios strings de un solo string, separados por un guion
						$ang = explode("-", $value);
						//actualizar o guardar en 
						$inregis="INSERT INTO pptofirmas (id_comprobante,id_cargo,vigencia) VALUES ('$ang[0]','$ang[1]','$vigusu')";
						mysqli_query($linkbd,$inregis);
					}
					?>
					<script>
						document.form2.oculto.value='';
						document.form2.submit();
					</script>
					<?php
				}
			?>
		</form>
	</body>
</html>