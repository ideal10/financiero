<?php //V 1000 12/12/16 ?> 
<?php
	require"comun.inc";
	require"funciones.inc";
	session_start();
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	$linkbd=conectar_bd();
	$scroll=$_GET['scrtop'];
	$totreg=$_GET['totreg'];
	$idcta=$_GET['idcta'];
	$altura=$_GET['altura'];
	$filtro="'".$_GET['filtro']."'";
?>
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html" />
		<meta http-equiv="X-UA-Compatible" content="IE=9" />
		<title>:: SPID - Gestion Humana</title>
        <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/calendario.js"></script>
        <script type="text/javascript" src="css/programas.js"></script>
		<script>
			function validar(){document.form2.submit();}
			function guardar()
			{
				if (document.form2.codigo.value!='' && document.form2.nombre.value!='')
  				{
					if (confirm("Esta Seguro de Guardar"))
					{
						document.form2.oculto.value=2;
						document.form2.submit();
					}
 				}
				else
				{
 					alert('Faltan datos para completar el registro');
  					document.form2.codigo.focus();
  					document.form2.codigo.select();
  				}
 			}
			function buscater(e)
 			{
				if (document.form2.tercero.value!="")
				{
 					document.form2.bt.value='1';
 					document.form2.submit();
 				}
 			}
			function iratras(scrtop, numpag, limreg, filtro)
			{
				var iddescuento=document.getElementById('codigo').value;
				location.href="teso-buscadescuentosnom.php?idcta="+iddescuento;
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<?php
			$numpag=$_GET[numpag];
			$limreg=$_GET[limreg];
			$scrtop=20*$totreg;
		?>
		<table>
    		<tr><script>barra_imagenes("hum");</script><?php cuadro_titulos();?></tr>	 
    		<tr><?php menu_desplegable("hum");?></tr>
			<tr>
  				<td colspan="3" class="cinta"><img src="imagenes/add.png" title="Nuevo" onClick="location.href='hum-descuentosnom.php'" class="mgbt"/><img src="imagenes/guarda.png" title"Guardar" onClick="guardar();" class="mgbt"/><img src="imagenes/busca.png" title="Buscar" onClick="location.href='hum-buscadescuentosnom.php'" class="mgbt"/><img src="imagenes/nv.png" title="Nueva Ventana" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();"class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)" class="mgbt"></td>
			</tr>		  
		</table>
        <form name="form2" method="post" action="">
			<?php
				$vigusu=vigencia_usuarios($_SESSION[cedulausu]);
				if(!$_POST[oculto])
				{
					$sqlr="select *from humretenempleados where id=$_GET[idr]";
					$res=mysql_query($sqlr,$linkbd);
					while($row=mysql_fetch_row($res))
					{
						$_POST[codigo]=$row[0];
						$_POST[nombre]=$row[1];
						$_POST[fecha]=$row[3];	
						preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST[fecha],$fecha);
						$fechaf="$fecha[3]/$fecha[2]/$fecha[1]";
						$_POST[fecha]=$fechaf;
						$_POST[tercero]=$row[4];	
						$_POST[retencion]=$row[2];	
						$_POST[ntercero]=buscatercero($_POST[tercero]);	  
						$_POST[deuda]=$row[5];	
						$_POST[cuotas]=$row[6];
						$_POST[scuotas]=$row[7];
						$_POST[vcuotas]=$row[8];
						$_POST[habilita]=$row[10];	
						$_POST[variablepago]=$row[11];
					}
				}
				if($_POST[bt]=='1')//***** busca tercero
				{
					$nresul=buscatercero($_POST[tercero]);
					if($nresul!=''){$_POST[ntercero]=$nresul;}
					else {$_POST[ntercero]=""; }
				}
			?>
			<table class="inicio" align="center" >
				<tr>
					<td class="titulos" colspan="8">.: Agregar Descuentos de Nomina</td>
					<td class="cerrar" style="width:7%"><a href="hum-principal.php">&nbsp;Cerrar</a></td>
				</tr>
				<tr>
					<td  class="saludo1">Codigo:</td>
					<td ><input name="codigo" id="codigo" type="text" value="<?php echo $_POST[codigo]?>" maxlength="2" size="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>
					<td class="saludo1">Fecha:</td>
                    <td ><input type="text"  name="fecha" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST[fecha]; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)"  maxlength="10" style="width:80%;"/>&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut"/></td>
					<td  class="saludo1">Descripcion:</td>
					<td ><input type="text" name="nombre" value="<?php echo $_POST[nombre]?>" size="80" onKeyUp="return tabular(event,this)"></td>
					<td class="saludo1">Habilitar</td>
					<td>
						<select name="habilita">
							<option value="H" <?php if($_POST[habilita]=='H') echo "SELECTED"; ?>>Habilitado</option>
							<option value="D" <?php if($_POST[habilita]=='D') echo "SELECTED"; ?>>Deshabilitado</option>
						</select>
					</td>
				</tr> 
			</table>
			<input name="oculto" id="oculto" type="hidden" value="1">
			<table class="inicio">
				<tr><td colspan="8" class="titulos">Detalle Descuento de Nomina</td></tr>                  
	  		  	<tr>
                	<td class="saludo1" style="width:3cm;">Tercero:</td>
					<td style="width:10%;"><input type="text" id="tercero" name="tercero" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();" value="<?php echo $_POST[tercero]?>" style="width:75%;"/>&nbsp;<img class="icobut" src="imagenes/find02.png"  title="Listado Terceros"  onClick="mypop=window.open('tercerosnom-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"/></td>
					<td colspan="4" ><input type="text" name="ntercero" value="<?php echo $_POST[ntercero]?>"  style="width:100%;" readonly/></td>
                    <td style="width:40%;"></td>
				</tr>
				<input type="hidden" value="0" name="bt">
				<tr>	       
					<td class="saludo1">Retencion:</td>
					<td colspan="5">
						<select name="retencion" id="retencion" style="width:100%;">
							<option value="-1">Seleccione ....</option>
							<?php
								$sqlr="Select * from humvariablesretenciones  where estado='S' order by codigo";
								$resp = mysql_query($sqlr,$linkbd);
								while ($row =mysql_fetch_row($resp)) 
								{
									if($row[0]==$_POST[retencion])
									{
										echo "<option value='$row[0]' SELECTED>$row[0] - $row[3] - $row[1]</option>";
										$_POST[retencionom]="$row[0] - $row[3] - $row[1]";
				 					}
									else{echo "<option value='$row[0]'>$row[0] - $row[3] - $row[1]</option>";}
								}   
							?>
						</select>
					</td>
					
				</tr>
                <input type="hidden" id="retencionom" name="retencionom" value="<?php echo $_POST[retencionom]?>"/>
				<tr>
					<td class="saludo1" >Tipo de Pago:</td>
					<td colspan="5">
						<select name="variablepago" id="variablepago" style="width:100%;">
							<option value="-1">Seleccione ....</option>
							<?php
								$sqlr="SELECT codigo,nombre FROM humvariables WHERE estado='S'";
								$resp = mysql_query($sqlr,$linkbd);
								while ($row =mysql_fetch_row($resp)) 
								{
									if(in_array($row[0], $vtiponum)){$vartip="S";}
									else{$vartip="N";}
									if($row[0]==$_POST[variablepago])
									{
										if($vartip=="N"){echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";}
									}
									else 
									{
										if($vartip=="N"){echo "<option value='$row[0]' >$row[0] - $row[1]</option>";}
									}
								}
							?>
						</select>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Deuda:</td>
					<td  ><input type="text" name="deuda" value="<?php echo $_POST[deuda]?>" size="12" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"></td>
					<td class="saludo1">Cuotas:</td>
					<td ><input type="text" name="cuotas" value="<?php echo $_POST[cuotas]?>" size="3" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"></td>
					<td class="saludo1">Valor Cuota:</td><td width="335"><input type="text" name="vcuotas" value="<?php echo $_POST[vcuotas]?>" size="12" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"></td>
				</tr>
			</table>
			<?php
				if($_POST[bc]!='')//**** busca cuenta
				{
					$nresul=buscacuenta($_POST[cuenta]);
					if($nresul!='')
					{
						$_POST[ncuenta]=$nresul;
						echo"
						<script>
							document.getElementById('cuentap').focus();
							document.getElementById('cuentap').select();
							document.getElementById('bc').value='';
						</script>";
					}
					else
					{
						$_POST[ncuenta]="";
						echo" <script>alert('Cuenta Incorrecta');document.form2.cuenta.focus();</script>";
			  		}
			 	}
				if($_POST[bt]=='1')//***** busca tercero
				{
					$nresul=buscatercero($_POST[tercero]);
					if($nresul!='')
					{
						$_POST[ntercero]=$nresul;
						echo"<script> document.getElementById('retencion').focus();document.getElementById('retencion').select();</script>";
					}
					else
					{
						$_POST[ntercero]="";
						echo"<script>alert('Tercero Incorrecto o no Existe');document.form2.tercero.focus();</script>";
			  		}
			 	}
			?>
		</form>
		<?php
			if($_POST[oculto]=='2')
			{
				if ($_POST[nombre]!="")	
				{
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST[fecha],$fecha);
					$fechaf="$fecha[3]-$fecha[2]-$fecha[1]";
					$nr="1";
					$sqlr="UPDATE humretenempleados SET descripcion='$_POST[nombre]',id_retencion='$_POST[retencion]',fecha='$fechaf', empleado='$_POST[tercero]',deuda=$_POST[deuda],ncuotas=$_POST[cuotas],valorcuota=$_POST[vcuotas], habilitado='$_POST[habilita]', tipopago='$_POST[variablepago]' WHERE id='$_POST[codigo]'";
 echo "sqlr:".$sqlr;
					if (!mysql_query($sqlr,$linkbd))
					{
	 echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes/alert.png' > Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
//	 $e =mysql_error($respquery);
	 echo "Ocurrió el siguiente problema:<br>";
  	 //echo htmlentities($e['message']);
  	 echo "<pre>";
     ///echo htmlentities($e['sqltext']);
    // printf("\n%".($e['offset']+1)."s", "^");
     echo "</pre></center></td></tr></table>";
	}
  else
  {
  echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Actualizado el Descuento con Exito <img src='imagenes/confirm.png' ></center></td></tr></table>";
  }	
 }
else
 {
  echo "<table class='inicio'><tr><td class='saludo1'><center>Falta informacion para Modificar el Descuento <img src='imagenes/confirm.png' ></center></td></tr></table>";
 }
}
?> </td></tr>
     
</table>
</body>
</html>