<?php //V 1000 12/12/16 ?> 
<?php 
	require"comun.inc";
	require"funciones.inc";
	session_start();
	$linkbd=conectar_bd();	
	header("Cache-control: private"); // Arregla IE 6
	header("Content-Type: text/html;charset=iso-8859-1");
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
        <title>:: SieS</title>
        <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function fseltodos()
			{
				selgeneral=document.getElementsByName('totalsel');
				if(selgeneral.item(0).checked)
				{
					selfuncionario=document.getElementsByName('selfuncionario[]');
					for(var x=0;x<selfuncionario.length;x++){selfuncionario.item(x).checked=true;}
				}
				else
				{
					selfuncionario=document.getElementsByName('selfuncionario[]');
					for(var x=0;x<selfuncionario.length;x++){selfuncionario.item(x).checked=false;}
				}
			}
			function fagregar()
			{	
				selfuncionario=document.getElementsByName('selfuncionario[]');
				var conteofun=0;
				var listafun="";
				for(var x=0;x<selfuncionario.length;x++)
				{
					if(selfuncionario.item(x).checked)
					{
						conteofun=1;
						if(listafun==""){listafun=":"+selfuncionario.item(x).value+":"}
						else {listafun=listafun+"<->:"+selfuncionario.item(x).value+":";}
					}
				}
				if (conteofun!=0)
				{
					tobjeto=document.getElementById('tobjeto').value;
					parent.document.getElementById(''+tobjeto).value =listafun;
					parent.document.form2.submit();
					parent.despliegamodal2("hidden");
				}
				else {parent.despliegamodalm('visible','2','Para agregar se debe seleccionar al menos un funcionario');}
			}
        </script> 
		<?php titlepag();?>
	</head>
	<body>
		<form name="form2" method="post">
			<?php
				if($_POST[oculto]==""){$_POST[tobjeto]=$_GET[objeto];}
         	 ?>
			<table  class="inicio" align="center" >
      			<tr>
                	<td class="titulos" colspan="3">:: Buscar Funcionario</td>
                	<td class="cerrar" style="width:7%;"><a onClick="parent.despliegamodal2('hidden');">&nbsp;Cerrar</a></td>
                </tr>
      			<tr>
                	<td class="saludo1" style='width:4cm;'>:: Documento o Nombre:</td>
        			<td colspan="2"><input type="search" name="nombre" id="nombre" value="<?php echo $_POST[nombre];?>" style='width:100%;'/></td>
       			</tr>
                <tr>
                	<td class="saludo1">Centro de Costo:</td>
          			<td style="width:30%;">
          				<select name="cc"  onChange="document.form2.submit();" style="width:100%;">
          					<option value='' <?php if(''==$_POST[cc]) echo "SELECTED"?>>Todos</option>
							<?php
								$sqlr="SELECT * FROM centrocosto WHERE estado='S' ORDER BY ID_CC	";
								$res=mysql_query($sqlr,$linkbd);
								while ($row =mysql_fetch_row($res)) 
				    			{
					 				if($row[0]==$_POST[cc]){echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";}
									else {echo "<option value='$row[0]'>$row[0] - $row[1]</option>";}
								}	 	
							?>
   						</select>
          			</td>
                	<td>
                    	<input type="button" name="bboton" onClick="document.form2.submit();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
                        <input type="button" name="bagregar" onClick="fagregar();" value="&nbsp;&nbsp;Agregar&nbsp;&nbsp;" />
                    </td>
                </tr>                   
    		</table> 
            <input type="hidden" name="oculto" id="oculto" value="1"/>
            <input type="hidden" name="tobjeto" id="tobjeto" value="<?php echo $_POST[tobjeto]?>"/>
            <div class="subpantalla" style="height:83.5%; width:99.6%; overflow-x:hidden;">
				<?php
					$crit1=" ";
					//if ($_POST[nombre]!="")
					//{$crit1="AND (SELECT descripcion LIKE  '%$_POST[nombre]%' "; }
				
					$sqlr="SELECT codfun, 
					GROUP_CONCAT(descripcion ORDER BY CONVERT(valor, SIGNED INTEGER) SEPARATOR '<->')
					FROM hum_funcionarios
					WHERE (item = 'NOMCARGO' OR item = 'DOCTERCERO' OR item = 'NOMTERCERO' OR item = 'ESTGEN' OR item = 'NUMCC' OR item = 'NOMCC') AND estado='S'  
					GROUP BY codfun
					ORDER BY CONVERT(codfun, SIGNED INTEGER)"; 
					$resp = mysql_query($sqlr,$linkbd);
					$con=mysql_num_rows($resp);
					echo "
					<table class='inicio' align='center' width='99%'>
						<tr>
							<td colspan='6' class='titulos'>.: Resultados Busqueda:</td>
						</tr>
						<tr><td colspan='7'>funcionarios Encontrados: $con</td></tr>
						<tr>
							<td class='titulos2' width='2%'>ID</td>
							<td class='titulos2' width='10%'>DOCUMENTO</td>
							<td class='titulos2' width='20%'>NOMBRE</td>
							<td class='titulos2' >CARGO</td>
							<td class='titulos2' width='15%'>CENTRO COSTO</td>
							<td class='titulos2' width='5%'><input type='checkbox' name='totalsel' value='0' onClick='fseltodos()'/></td>
						</tr>";	
					$iter='saludo1a';
					$iter2='saludo2';
					while ($row =mysql_fetch_row($resp)) 
					{
						$datos = explode('<->', $row[1]);
						if($datos[5]=="S")
						{
							if($datos[3]==$_POST[cc] || $_POST[cc]=="")
							{
								echo "
								<tr class='$iter'>
									<td>$row[0]</td>
									<td>$datos[1]</td>
									<td>$datos[2]</td>
									<td>$datos[0]</td>
									<td>$datos[4]</td>
									<td><input type='checkbox' name='selfuncionario[]' value='$row[0]' /></td>
								</tr>
								";
								$aux=$iter;
								$iter=$iter2;
								$iter2=$aux;
							}
						}
					}
					echo"</table>";
                ?>
			</div>
		</form>
	</body>
</html>
