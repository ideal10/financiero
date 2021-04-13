<?php
require"comun.inc";
require"funciones.inc";
session_start();
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html" />
<title>:: Spid - Servicios P&uacute;blicos</title>
<script>
//************* ver reporte ************
//***************************************
function verep(idfac)
{
  document.form1.oculto.value=idfac;
  document.form1.submit();
  }
//************* genera reporte ************
//***************************************
function genrep(idfac)
{
  document.form2.oculto.value=idfac;
  document.form2.submit();
  }
//************* genera reporte ************
//***************************************
function guardar()
{
if (document.form2.tercero.value!='' && document.form2.estado.value!='' && document.form2.fechan.value!='')
  {
	if (confirm("Esta Seguro de Guardar"))
  	{
  	document.form2.oculto.value=2;
  	document.form2.submit();
  	}
  }
  else{
  alert('Faltan datos para completar el registro');
  	document.form2.estado.focus();
  	document.form2.estado.select();
  }
 }
 function buscater(e){if (document.form2.tercero.value!=""){document.form2.bt.value='1';document.form2.submit();}}
 function despliegamodal(_valor){document.getElementById("bgventanamodal").style.visibility=_valor;}
 function mostrarg(_valor){document.getElementById("ventanasalvar").style.visibility=_valor; }
</script>
<script >
function clasifica(formulario)
{
//document.form2.action="presu-recursos.php";
document.form2.submit();
}
</script>
<script type="text/javascript" src="css/programas.js"></script>
<link href="css/css2.css" rel="stylesheet" type="text/css" />
<link href="css/css3.css" rel="stylesheet" type="text/css" />
<?php titlepag();?>
</head>
<body>
<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
<span id="todastablas2"></span>
<table>
	<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>	 
	<tr><?php menu_desplegable("serv");?></tr>
        <tr>
  <td colspan="3" class="cinta"><a href="serv-novedadfactura.php" ><img src="imagenes/add.png"  alt="Nuevo" border="0" /></a> <a href="#"  onClick="guardar()"><img src="imagenes/guarda.png"  alt="Guardar" /></a> <a href="serv-novedadfacturabusca.php"><img src="imagenes/busca.png"  alt="Buscar" border="0" /></a> <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a></td>
</tr></table>
 <tr> 
 <td colspan="3"> 
 <form name="form2" method="post"> 
 <?php
 	if($_POST[bt]=='1')
	{
		$nresul=buscaclienteserv3($_POST[tercero]);
		if($nresul[0]!=''){$_POST[ntercero]=$nresul[0];$_POST[medidor]=$nresul[1];}
		else{$_POST[ntercero]="";$_POST[medidor]=""; ?><script>alert('EL CLIENTE NO SE HA CREADO');</script><?php }
		$_POST[bt]=='2';
	}
    $vigusu=vigencia_usuarios($_SESSION[cedulausu]); 
   	$linkbd=conectar_bd(); 
 	if($_POST[oculto]=="")
	{
		$sqlr="Select sn.*,t.razonsocial,t.apellido1,t.apellido2,t.nombre1,t.nombre2 from servnovedadfactura sn, servclientes sc, terceros t where idnovedad=$_GET[idproceso] and sn.cliente=sc.codigo and  sc.terceroactual=t.cedulanit ";
		$resp = mysql_query($sqlr,$linkbd);
		
	    while ($row =mysql_fetch_row($resp))
		{
			$_POST[codigo]=$_GET[idproceso];
			$_POST[tercero]=$row[1];				
			$_POST[descrip]=$row[2];
			$_POST[fechan]=$row[3];
			$_POST[estado]=$row[4];	
			if($row[5]==""){$_POST[ntercero]=strtoupper($row[6])." ".strtoupper($row[7])." ".strtoupper($row[8])." ".strtoupper($row[9]);}
			else{$_POST[ntercero]=$row[5];}
			$sqlr2="select codigo from servmedidores where cliente=".$_POST[tercero];
			$resp2=mysql_query($sqlr2,$linkbd);
			$row2=mysql_fetch_row($resp2);			
			if($row2[0]==""){
				$_POST[medidor]="MEDIDOR NO ASIGNADO";}
			else{$_POST[medidor]=$row2[0];}
		}
	}
 
 ?>
   <table class="inicio" >
        <tr>
            <td class="titulos" colspan="6">Editar Novedades de Lectura</td>
            <td class="cerrar" ><a href="serv-principal.php">Cerrar</a></td>
        </tr>
   		<tr>
			<td class="saludo1" style="width:6%">Cliente:</td>
       		<td style="width:13%">
       			<input id="tercero" name="tercero" type="text" maxlength="9" value="<?php echo $_POST[tercero]?>" style="width:70%"  onKeyUp="return tabular(event,this)" onKeyDown="mostrarg('hidden');" onBlur="buscater(event);mostrarg('hidden');"  onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();">
                <input type="hidden" value="0" name="bt">
                <a href="#" onClick="despliegamodal('visible');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
            </td>
			<td colspan="2" style="width:30%">
          		<input id="ntercero" name="ntercero" type="text" value="<?php echo $_POST[ntercero]?>" style="width:90%" readonly>
            </td>
        	<td class="saludo1" style="width:7%">Descripci&oacute;n:</td>
       		<td><input type="text" name="descrip" value="<?php echo $_POST[descrip]?>" style="width:75%"></td>
     	</tr>
        <tr>
        <td class="saludo1" style="width:5%">Fecha:</td>
        <td><input type="date" name="fechan" id="fechan" value="<?php echo $_POST[fechan]?>" ></td>
       	<td class="saludo1" style="width:7%">Estado:</td><td> 
       		<select name="estado" id="estado" onKeyUp="return tabular(event,this)" >
            	<option  value="" class="elementosmensaje">Seleccione....</option>
				<?php
								$sqlr="SELECT * FROM servanomalias ";
								$res=mysql_query($sqlr,$linkbd);
								while ($rowEmp = mysql_fetch_assoc($res)) 
				    			{
									echo "<option value= ".$rowEmp['id'];
									$i=$rowEmp['id'];
					 				if($i==$_POST[estado])
			 						{
						 				echo "  SELECTED";
						 				$_POST[estadooculto]=$rowEmp['nombre'];
						 			}
					  				echo ">".$rowEmp['id']." - ".$rowEmp['nombre']."</option>";	 	 
								}	
              			?> 
        	</select>
        </td>
        <td class="saludo1" style="width:7%">Medidor:</td>
        <td><input type="text" name="medidor" id="medidor" value="<?php echo $_POST[medidor]?>" style="width:40%"></td>
        <input id="estadooculto" name="estadooculto" type="hidden" value="<?php echo $_POST[estadooculto]?>">
       <input name="codigo" type="hidden" value="<?php echo $_POST[codigo]?>">
        <input type="hidden" name="oculto" value="1">
        
   		
   </table>
 <?php  
 //********guardar
 if($_POST[oculto]=="2")
	{
	$sqlr="update servnovedadfactura set cliente='$_POST[tercero]',descriccion='$_POST[descrip]',fechanovedad='$_POST[fechan]',estado='$_POST[estado]' where idnovedad=$_POST[codigo] ";	
	if (!mysql_query($sqlr,$linkbd))
		{
		 echo "<script>alert('ERROR EN LA CREACION DEL ANEXO');</script>";
		 echo $sqlr;
		 echo "error ".mysql_error($linkbd);
		}
		  else
		  {
			$sqlr2="update servclientes set estadomedidor='$_POST[estado]' where codigo='$_POST[tercero]' ";
			mysql_query($sqlr2,$linkbd);
			?><script>document.form2.tercero.focus();</script><?php
		   	echo "<table id='ventanasalvar' style='visibility:visible' class='inicio'><tr><td class='saludo1'><center>Se ha Actualizado la Novedad de Lectura con Exito <img src='imagenes\confirm.png'></center></td></tr></table>";
		  }
	}
 ?>
 </form>       
 </td>       
 </tr>       
	</table>
    <div id="bgventanamodal">
        	<div id="ventanamodal">
            	<a href="javascript:mypop=window.open('serv-predios.php','','');mypop.focus();" style="position: absolute; left: 680px; top: 5px; z-index: 100;">Agregar Cliente</a>
            	<a href="javascript:despliegamodal('hidden'); " style="position: absolute; left: 810px; top: 5px; z-index: 100;"><img src="imagenes/exit.png" alt="cerrar" width=22 height=22>Cerrar</a>
                <IFRAME src="serv-novedadfacturaclientes.php?objeto=tercero&nobjeto=ntercero&servicio=" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana1" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"> 
                </IFRAME>
            </div>
        </div>
</body>
</html>