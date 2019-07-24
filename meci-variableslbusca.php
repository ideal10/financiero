<?php //V 1000 12/12/16 ?> 
<?php
	require"comun.inc";
	require"funciones.inc";
	session_start();
	$linkbd=conectar_bd();	
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	header("Cache-control: private"); // Arregla IE 6
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
        <title>:: Spid - Meci Calidad</title>
        <script type="text/javascript" src="css/programas.js"></script>
       <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <script>
			function cambioswitch(id,valor)
			{
				if(valor==1)
				{
					if (confirm("Desea activar esta Normativa")){document.form2.cambioestado.value="1";}
					else{document.form2.nocambioestado.value="1"}
				}
				else
				{
					if (confirm("Desea Desactivar esta Normativa")){document.form2.cambioestado.value="0";}
					else{document.form2.nocambioestado.value="0"}
				}
				document.getElementById('idestado').value=id;
				document.form2.submit();
			}
		</script>
         <style>
			input[type='range'] {
			-webkit-appearance: none;
			border-radius: 5px;
			box-shadow: inset 0 0 5px #333;
			background-color: #999;
			height: 10px;
			vertical-align: middle;
			}
		</style>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>
        <table>
			<tr><script>barra_imagenes("meci");</script><?php cuadro_titulos();?></tr>	 
            <tr><?php menu_desplegable("meci");?></tr>
          	<tr>
          		<td colspan="3" class="cinta"><a href="meci-variables.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo" /></a><a href="#"  onClick="guardar()" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a><a href="#" class="mgbt" onClick="document.form2.submit();"><img src="imagenes/busca.png" title="Buscar"/></a><a href="#" class="mgbt" onClick="mypop=window.open('meci-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" title="Nueva Ventana"></a></td>
        	</tr>
		</table>
		<form name="form2" method="post" action="meci-variableslbusca.php" enctype="multipart/form-data">
        <?php
			if($_POST[oculto]=="")
			{
				$_POST[oculto]="0";
				$_POST[cambioestado]="";
				$_POST[nocambioestado]="";
			}
			//*****************************************************************
				if($_POST[cambioestado]!="")
				{
					$linkbd=conectar_bd();
					if($_POST[cambioestado]=="1")
					{
                        $sqlr="UPDATE mecivariables SET estado='S' WHERE id='".$_POST[idestado]."'";
                     	mysql_fetch_row(mysql_query($sqlr,$linkbd)); 
					}
					else 
					{
                        $sqlr="UPDATE mecivariables SET estado='N' WHERE id='".$_POST[idestado]."'";
                     	mysql_fetch_row(mysql_query($sqlr,$linkbd)); 
					}
				}
				//*****************************************************************
				if($_POST[nocambioestado]!="")
				{
					if($_POST[nocambioestado]=="1"){$_POST[lswitch1][$_POST[idestado]]=1;}
					else {$_POST[lswitch1][$_POST[idestado]]=0;}
					$_POST[nocambioestado]="";
				}
		?>
        	<table class="inicio" >
				<tr>
                	<td class="titulos" colspan="4" style="width:95%">:: Buscar Estrucctura Organizacional </td>
                	<td class="cerrar" style="width:5%"><a href="meci-principal.php">Cerrar</a></td>
              	</tr>
              	<tr>
                	<td style="width:9%" class="saludo1">Clase Proceso:</td>
                	<td style="width:11%">
                    	<select name="proceso" id="proceso" onKeyUp="return tabular(event,this)" style="width:95%;" onChange="document.form2.submit();" >
                        	<option value="" <?php if($_POST[proceso]=='') {echo "SELECTED";}?>>....</option>
							  <option value="NML" <?php if($_POST[proceso]=='NML') {echo "SELECTED";}?>>Normativas Marco Legal</option>
							  <option value="CML" <?php if($_POST[proceso]=='CML') {echo "SELECTED";}?>>Categor&iacute;as Marco Legal</option>
          					<option value="CCC" <?php if($_POST[proceso]=='CCC') {echo "SELECTED";}?>>Cargos Comit&eacute; Coordinador CI</option>
                            <option value="CAD" <?php if($_POST[proceso]=='CAD') {echo "SELECTED";}?>>Cargos Alta Direcci&oacute;n</option>
                            <option value="CEM" <?php if($_POST[proceso]=='CEM') {echo "SELECTED";}?>>Cargos Equipo Meci</option>
                            <option value="CPE" <?php if($_POST[proceso]=='CPE') {echo "SELECTED";}?>>Clases Protocolos Eticos</option>
        				</select>
                    </td>
                    <td style="width:10%;"></td>
                    <td style="width:43%;"></td>
               </tr>                       
   			</table>
            <input name="idclase" id="idclase" type="hidden" value="<?php echo $_POST[idclase]?>">
            <input name="contador" id="contador" type="hidden" value="<?php echo $_POST[contador]?>">
            <input name="archdel" id="archdel" type="hidden" value="<?php echo $_POST[archdel]?>">
            <input name="ocudelplan" id="ocudelplan" type="hidden" value="<?php echo $_POST[ocudelplan]?>">
            <div class="subpantallac5" style="height:68%; width:99.5%; overflow-x:hidden">
            	<?php
					$linkbd=conectar_bd();
					if($_POST[proceso]!="")
					{
						switch($_POST[proceso])
						{
							case 'NML':
								$clase="Normativa Marco Legal";
								break;
							case 'CML':
								$clase="Categor&iacute;a Marco Legal";
								break;
							case 'CCC':
								$clase="Cargo Comit&eacute; Coordinador CI";
								break;
							case 'CAD':
								$clase="Cargo Alta Direcci&oacute;n";
								break;
							case 'CEM':
								$clase="Cargo Equipo Meci";
								break;
							case 'CPE':
								$clase="Clase Protocolo Etico";
								break;
						}
						$sqlr="SELECT * FROM mecivariables WHERE clase='".$_POST[proceso]."'  ORDER BY id ASC";
						$resp = mysql_query($sqlr,$linkbd);
						$ntr = mysql_num_rows($resp);
						$con=1;
						$iter='saludo1';
						$iter2='saludo2';
						echo "
							<table class='inicio' align='center' width='80%'>
								<tr>
									<td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
								</tr>
								<tr class='saludo3'>
									<td colspan='8'>Encontrados: $ntr</td>
								</tr>
								<tr>
									<td class='titulos' style='width:4%;'>N&deg;</td>
									<td class='titulos' style='width:15%;'>Clase</td>
									<td class='titulos' style='width:20%;'>Nombre</td>
									<td class='titulos' style='width:40%;'>Descripci&oacute;n</td>
									<td class='titulos' style='width:5%;' colspan='2'>Estado</td>
									<td class='titulos' style='width:10%;'>Editar</td>
								</tr>";
						while ($row =mysql_fetch_row($resp)) 
						  {
							if($row[3]=='S')
							{$imgsem="src='imagenes/sema_verdeON.jpg' title='Activo'";$coloracti="#0F0";$_POST[lswitch1][$row[0]]=0;}
							else
							{$imgsem="src='imagenes/sema_rojoON.jpg' title='Inactivo'";$coloracti="#C00";;$_POST[lswitch1][$row[0]]=1;}
							$imgedi="<a href='meci-variableseditar.php?id=".$row[0]."&clase=".$_POST[proceso]."'><img src='imagenes/b_edit.png' style='width:18px' title='Editar'></a>";
							echo "
								<tr class='$iter'>	
									<td>$con</td>
									<td>$clase</td>
									<td>$row[1]</td>
									<td>".substr(ucwords(strtolower(str_replace("&lt;br/&gt;","\n",$row[2]))), 0, 80)."</td>
									<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
									<td><input type='range' name='lswitch1[]' value='".$_POST[lswitch1][$row[0]]."' min ='0' max='1' step ='1' style='background:$coloracti; width:60%' onChange='cambioswitch(\"".$row[0]."\",\"".$_POST[lswitch1][$row[0]]."\")' /></td>
									<td style='text-align:center;'>$imgedi</td>
								</tr>";
							 $con+=1;
							 $aux=$iter;
							 $iter=$iter2;
							 $iter2=$aux;
						}
						echo"</table>";
					}
				?>
            
            </div>
            <input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo $_POST[cambioestado];?>">
            <input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo $_POST[nocambioestado];?>">
            <input type="hidden" name="idestado" id="idestado" value="<?php echo $_POST[idestado];?>">
            <input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST[oculto];?>">
        </form>
	</body>
</html>