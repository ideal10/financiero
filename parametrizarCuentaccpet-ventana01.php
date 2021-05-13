<?php //V 1000 12/12/16 ?> 
<!--V 1.0 29/02/2015 Creada por HAFR-->
<?php
	require "comun.inc";
	require"funciones.inc";
	require "validaciones.inc";
	$linkbd=conectar_bd();
	$linkbd_V7 = conectar_v7();
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
        <title>:: Ideal</title>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js"></script>
		<script type="text/javascript" src="css/calendario.js"></script>
		<script> 
			function ponprefijo(cuentaDeb, cuentaCredito, pos)
			{
                var cuentasDeb = parent.document.form2.elements['cuentaDebito[]'];
                var cuentasCred = parent.document.form2.elements['cuentaCredito[]'];
                //console.log(cuentasDeb);
                if(cuentasDeb.length > 1)
                {
                    cuentasDeb[pos].value = cuentaDeb;
                    cuentasCred[pos].value = cuentaCredito;
                }
                else
                {
                    cuentasDeb.value = cuentaDeb;
                    cuentasCred.value = cuentaCredito;
                }
				parent.despliegamodal2("hidden");
			} 
		</script> 
		<?php titlepag();?>
	</head>
	<body >
  		<form name="form2" action="" method="post">
        	<?php 
				if ($_POST['oculto']=='')
				{
					$_POST['cuenta']=$_GET['cuenta'];
					$_POST['posicion']=$_GET['posicion'];
					$_POST['sector']=$_GET['sector'];
					$_POST['numpos']=0;$_POST['numres']=10;$_POST['nummul']=0;
				}
			?>
			<table  class="inicio" style="width:99.4%;">
            
      			<tr>
        			<td class="titulos" colspan="4">:: Buscar Cuenta contable</td>
                 	<td class="cerrar"><a onClick="parent.despliegamodal2('hidden');">&nbsp;Cerrar</a></td>
      			</tr>           
    		</table> 
     		<input type="hidden" name="cuenta" value="<?php echo $_POST['cuenta']?>"/>
     		<input type="hidden" name="posicion" value="<?php echo $_POST['posicion']?>"/>
     		<input type="hidden" name="sector" value="<?php echo $_POST['sector']?>"/>
          	<input type="hidden" name="oculto" id="oculto"  value="1">
            <input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres'];?>"/>
    		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos'];?>"/>
       		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul'];?>"/>
    		<div class="subpantalla" style="height:84.5%; width:99%; overflow-x:hidden;">
				<?php
                    $crit1="";
                    $crit2="";
					$sqrlCuentaSector = "SELECT id_cuenta FROM ccpet_cuentasectores WHERE id_sector='".$_POST['sector']."'";
					$resCuentaSector = mysqli_query($linkbd_V7, $sqrlCuentaSector);
					$rowCuentaSector = mysqli_fetch_row($resCuentaSector);

                    $sqrlconceptoContable = "SELECT concepto_cont, tipo FROM ccpetcuentas_concepto_contable WHERE cuenta_p='".$_POST['cuenta']."' AND estado='S'";
					$resconceptoContable = mysqli_query($linkbd_V7, $sqrlconceptoContable);
					$rowconceptoContable = mysqli_fetch_row($resconceptoContable);

					if(substr($_POST['cuenta'], 0, 5) == '2.1.1')
					{
						$sqlrCuentaContable = "SELECT cuenta, debito, credito, cc FROM conceptoscontables_det WHERE codigo = '$rowconceptoContable[0]' AND tipo = '$rowconceptoContable[1]'";
						$resCuentaContable = mysqli_query($linkbd_V7, $sqlrCuentaContable);

						$con=1;
						echo "
						<table class='inicio' align='center' width='99%'>
							
							<tr>
								<td class='titulos2' style='width:3%'>Item</td>
								<td class='titulos2' style='width:20%'>Cuenta contable</td>
								<td class='titulos2' style='width:60'>Nombre cuenta</td>
								<td class='titulos2' style='width:10/'>Centro costo</td>
							</tr>";	
						$iter='saludo1a';
						$iter2='saludo2'; 
						$cuentasDebito = array();
						$cuentasCredito = array();
						$cc = array();
						while ($rowCuentaContable = mysqli_fetch_row($resCuentaContable)) 
						{
							if($rowCuentaContable[1] == 'S')
							{
								$cuentasDebito[] = $rowCuentaContable[0];
							}
							else
							{
								$cuentasCredito[] = $rowCuentaContable[0];
							}
							$cc[] = $rowCuentaContable[3];
						}
						for($x = 0; $x < count($cuentasDebito); $x++)
						{
							$nombreCuentaContable = buscacuenta($cuentasDebito[0]);
							
							$con2=$con+ $_POST['numpos'];
							echo"
							<tr class='$iter' onClick=\"javascript:ponprefijo('$cuentasDebito[$x]','$cuentasCredito[$x]', '".$_POST['posicion']."')\" onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'>
								<td>$con2</td>
								<td>$cuentasDebito[$x]</td>
								<td>$nombreCuentaContable</td>
								<td>$cc[$x]</td>
							</tr>";
							$con+=1;
							$aux=$iter;
							$iter=$iter2;
							$iter2=$aux;
						} 
						echo"</table>";
					}
					else if(substr($_POST['cuenta'], 0, 5) == '2.3.1')
					{
						$sqlrCuentaContable = "SELECT cuenta, debito, credito, cc FROM conceptoscontables_det WHERE codigo = '$rowconceptoContable[0]' AND tipo = '$rowconceptoContable[1]'";
						$resCuentaContable = mysqli_query($linkbd_V7, $sqlrCuentaContable);

						$con=1;
						echo "
						<table class='inicio' align='center' width='99%'>
							
							<tr>
								<td class='titulos2' style='width:3%'>Item</td>
								<td class='titulos2' style='width:20%'>Cuenta contable</td>
								<td class='titulos2' style='width:60'>Nombre cuenta</td>
								<td class='titulos2' style='width:10%'>Centro costo</td>
							</tr>";	
						$iter='saludo1a';
						$iter2='saludo2'; 
						$cuentasDebito = array();
						$cuentasCredito = array();
						$cc = array();
						while ($rowCuentaContable = mysqli_fetch_row($resCuentaContable)) 
						{
							if($rowCuentaContable[1] == 'S')
							{
								$cuentasDebito[] = $rowCuentaContable[0];
							}
							else
							{
								$cuentasCredito[] = $rowCuentaContable[0];
							}
							$cc[] = $rowCuentaContable[3];
						}
						for($x = 0; $x < count($cuentasDebito); $x++)
						{
							if(substr($cuentasDebito[$x], 0, 4) == $rowCuentaSector[0])
							{
								$nombreCuentaContable = buscacuenta($cuentasDebito[0]);
								
								$con2=$con+ $_POST['numpos'];
								echo"
								<tr class='$iter' onClick=\"javascript:ponprefijo('$cuentasDebito[0]','$cuentasCredito[0]', '".$_POST['posicion']."')\" onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'>
									<td>$con2</td>
									<td>$cuentasDebito[0]</td>
									<td>$nombreCuentaContable</td>
									<td>$cc[$x]</td>
								</tr>";
								$con+=1;
								$aux=$iter;
								$iter=$iter2;
								$iter2=$aux;
							}
						}
						echo"</table>";
					}
					else
					{
						$sqlrCuentaContable = "SELECT cuenta, asociado_a, cc FROM conceptoscontables_det WHERE codigo = '$rowconceptoContable[0]' AND tipo = '$rowconceptoContable[1]' AND debito = 'S'";
						$resCuentaContable = mysqli_query($linkbd_V7, $sqlrCuentaContable);

						$con=1;
						echo "
						<table class='inicio' align='center' width='99%'>
							
							<tr>
								<td class='titulos2' style='width:3%'>Item</td>
								<td class='titulos2' style='width:20%'>Cuenta contable</td>
								<td class='titulos2' style='width:60'>Nombre cuenta</td>
								<td class='titulos2' style='width:10%'>Centro costo</td>
							</tr>";	
						$iter='saludo1a';
						$iter2='saludo2'; 
						while ($rowCuentaContable = mysqli_fetch_row($resCuentaContable)) 
						{
							if(substr($rowCuentaContable[0], 0, 4) == $rowCuentaSector[0] || substr($_POST['cuenta'], 0, 3) != '2.3')
							{
								$nombreCuentaContable = buscacuenta($rowCuentaContable[0]);
								
								$con2=$con+ $_POST['numpos'];
								echo"
								<tr class='$iter' onClick=\"javascript:ponprefijo('$rowCuentaContable[0]','$rowCuentaContable[1]', '".$_POST['posicion']."')\" onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'>
									<td>$con2</td>
									<td>$rowCuentaContable[0]</td>
									<td>$nombreCuentaContable</td>
									<td>$rowCuentaContable[2]</td>
								</tr>";
								$con+=1;
								$aux=$iter;
								$iter=$iter2;
								$iter2=$aux;
							}
						} 
						echo"</table>";
					}
					
                ?>
			</div>
		</form>
	</body>
</html>
