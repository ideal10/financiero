<?php 
	require "comun.inc";
    require "funciones.inc";
    
    $linkbd = conectar_v7();
?>

<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Spid - Presupuesto</title>
        <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/programas.js"></script>
		<script>
			function ponprefijo(pref,opc)
			{ 
				parent.document.form2.indicadorProducto.value =pref  ;
				parent.document.form2.indicadorProductoNombre.value =opc ;
				parent.document.form2.indicadorProducto.focus();
				parent.despliegamodal2("hidden");
			} 
		</script> 
		<?php titlepag();?>
	</head>
    <body>
        <form action="" method="post" name="form2">
			<?php 
				if($_POST['oculto']=="")
				{
					$_POST['numpos']=0;
					$_POST['numres']=10;
					$_POST['nummul']=0;
				}
			?>
			<table class="inicio" style="width:99.4%;">
    			<tr>
      				<td height="25" colspan="3" class="titulos" >Buscar Indicador Producto</td>
                    <td class="cerrar"><a onClick="parent.despliegamodal2('hidden');">&nbsp;Cerrar</a></td>
    			</tr>
			</table>
			<input type="hidden" name="oculto" id="oculto" value="1"/>
            <input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres'];?>"/>
    		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos'];?>"/>
       		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul'];?>"/>

            <div  class="subpantalla" style="height:80.5%; width:99.2%; overflow-x:hidden;">
                <?php
                    $cuenta = $_GET['cuentaCcpet'];
					$fuente = $_GET['fuente'];
					$producto = $_GET['producto'];
					$servicio = $_GET['servicio'];
					$medioPago = $_GET['medioPago'];
                    $cond = '';
                    if($producto != '')
                    {
                        $cond = ' AND subproducto = '.$producto;
                    }
                    else if($servicio != '')
                    {
                        $cond = ' AND subclase = '.$servicio;
                    }
					
					$sqlr = "SELECT codproyecto FROM ccpproyectospresupuesto_presupuesto WHERE  rubro = '$cuenta' AND  id_fuente = '$fuente' AND medio_pago = '$medioPago'  $cond ";
					
                    
                    $resp = mysqli_query($linkbd, $sqlr);
					$_POST['numtop']=mysqli_num_rows($resp);
                    
					$co = 'saludo1a';
                    $co2 = 'saludo2';
                    $i = 1;
					
					echo"
					<table class='inicio'>
    					<tr>
      						<td colspan='3' class='titulos'>Resultados Busqueda</td>
							<td class='submenu'>
								<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
									<option value='10'"; if ($_POST['renumres']=='10'){echo 'selected';} echo ">10</option>
									<option value='20'"; if ($_POST['renumres']=='20'){echo 'selected';} echo ">20</option>
									<option value='30'"; if ($_POST['renumres']=='30'){echo 'selected';} echo ">30</option>
									<option value='50'"; if ($_POST['renumres']=='50'){echo 'selected';} echo ">50</option>
									<option value='100'"; if ($_POST['renumres']=='100'){echo 'selected';} echo ">100</option>
									<option value='-1'"; if ($_POST['renumres']=='-1'){echo 'selected';} echo ">Todos</option>
								</select>
							</td>
      						</tr>
							<tr><td colspan='4'></td></tr>
    						<tr>
      							<td class='titulos2' style='width:8%;'>Item</td>
      							<td class='titulos2' style='width:20%;'>Subclase</td>
      							<td class='titulos2'>Descripcion</td>
      							<td class='titulos2' style='width:8%;'>Estado</td>	  	  
    						</tr>";
					while ($r = mysqli_fetch_row($resp)) 
					{
						$sqlrI = "SELECT indicador FROM ccpproyectospresupuesto_productos WHERE codproyecto = '$r[0]'";
						$resI = mysqli_query($linkbd, $sqlrI);//echo $sqlrI;
                        while($rowI = mysqli_fetch_row($resI))
						{
							$sqlrN = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$rowI[0]'";
							$resN = mysqli_query($linkbd, $sqlrN);
							$rowN = mysqli_fetch_row($resN); 
							
							echo "
								<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\" "; echo" onClick=\"javascript:ponprefijo('$rowI[0]','$rowN[0]')\""; 
							echo">
									<td>$i</td>
									<td >$rowI[0]</td>
									<td>".ucwords(strtolower($rowN[0]))."</td>
									<td> S </td></tr>";
							$aux=$co;
							$co=$co2;
							$co2=$aux;
							$i=1+$i;
						}
                        
                        
						
   					}
					if ($_POST['numtop']==0)
					{
						echo "
						<table class='inicio'>
							<tr>
								<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda $tibusqueda<img src='imagenes\alert.png' style='width:25px'></td>
							</tr>
						</table>";
					}
					 echo"
					</table>
					<table class='inicio'>
						<tr>
							<td style='text-align:center;'>
								<a href='#'>$imagensback</a>&nbsp;
								<a href='#'>$imagenback</a>&nbsp;&nbsp;";
					if($nuncilumnas<=9){$numfin=$nuncilumnas;}
					else{$numfin=9;}
					for($xx = 1; $xx <= $numfin; $xx++)
					{
						if($numcontrol<=9){$numx=$xx;}
						else{$numx=$xx+($numcontrol-9);}
						if($numcontrol==$numx){echo"<a href='#' onClick='saltocol(\"$numx\")'; style='color:#24D915'> $numx </a>";}
						else {echo"<a href='#' onClick='saltocol(\"$numx\")'; style='color:#000000'> $numx </a>";}
					}
					echo"			&nbsp;&nbsp;<a href='#'>$imagenforward</a>
									&nbsp;<a href='#'>$imagensforward</a>
								</td>
							</tr>
						</table>";
				?>

            </div>
        </form>
    </body>
</html>