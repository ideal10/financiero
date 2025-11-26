<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	if(!checkPermiso("r","cont-nivelcuentas.php")){
		header("location: index2");
		die();
	}

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	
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
        <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/programas.js"></script>
		<script>
			function recalcularctas(tipo)
			{
				if(tipo==1)
				{
					var diging=document.getElementsByName('digitosi[]');
					var posing=document.getElementsByName('posicionesi[]');
					acumulapos=0;
					//alert('tipo'+diging.length);
					for(x=0;x<diging.length;x++)
					{
						acumulapos+=parseFloat(diging.item(x).value);			 
						posing.item(x).value=acumulapos;
					}
				}
				if(tipo==2)
				{
					var diging=document.getElementsByName('digitosg[]');
					var posing=document.getElementsByName('posicionesg[]');
					acumulapos=0;
					//alert('tipo'+diging.length);
					for(x=0;x<diging.length;x++)
					{
						acumulapos+=parseFloat(diging.item(x).value);			 
						posing.item(x).value=acumulapos;
					}
				}
 			}
			//************* genera reporte ************
			//***************************************
			function guardar()
			{

				if (confirm("Esta Seguro de Guardar"))
				{
				document.form2.oculto.value=2;
				document.form2.submit();
				}
			}
			function eliminari(variable)
			{
				if (confirm("Esta Seguro de Eliminar"))
 				{
					document.form2.eliminai.value=variable;
					//eli=document.getElementById(elimina);
					vvend=document.getElementById('eliminai');
					//eli.value=elimina;
					vvend.value=variable;
					document.form2.submit();
				}
			}
			function eliminarg(variable)
			{
				if(confirm("Esta Seguro de Eliminar"))
  				{
					document.form2.eliminag.value=variable;
					//eli=document.getElementById(elimina);
					vvend=document.getElementById('eliminag');
					//eli.value=elimina;
					vvend.value=variable;
					document.form2.submit();
				}
			}

			function agregardetallei()
			{
				document.form2.agregadeti.value=1;
				//document.form2.chacuerdo.value=2;
				document.form2.submit();
			}
			function agregardetalleg()
			{

				document.form2.agregadetg.value=1;
				//document.form2.chacuerdo.value=2;
				document.form2.submit();
			
			}
		</script>
    </head>
    <body>
        <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>
        <table>
            <tr><script>barra_imagenes("cont");</script><?php cuadro_titulos();?></tr>	 
            <tr> <?php menu_desplegable("cont");?> </tr>
        </table>
		<div class="bg-white group-btn p-1">
			<?php if(checkPermiso("w","cont-nivelcuentas.php")){?> 
			<button type="button" onclick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path></svg>
			</button>
			<?php }?> 

			<?php if(checkPermiso("w","cont-nivelcuentas.php")){?> 
			<button type="button" onclick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path></svg>
			</button>
			<?php }?> 
			
			<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span class="group-hover:text-white">Agenda</span>
				<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path></svg>
			</button>
			<button type="button" onclick="mypop=window.open('<?=$_SESSION['modulo']['full_ruta']?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path></svg>
			</button>
			<button type="button" onclick="mypop=window.open('<?=URL_LEGACY?>/cont-nivelcuentas.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span class="group-hover:text-white">Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path></svg>
			</button>
		</div>
   		<form action="" method="post" enctype="multipart/form-data" name="form2">
			<?php

			if($_POST['oculto']=='2')
			{
				$cuentaexi=0;
				$cuentaexig=0;
				$sqlr="delete from nivelesctasgas";
				mysqli_query($linkbd, $sqlr);
				for($x=0;$x<count($_POST['nivelesg']);$x++)
 				{
					$sqlr="insert  nivelesctasgas (id_nivel,digitos,estado,posiciones) values (".$_POST['nivelesg'][$x].",".$_POST['digitosg'][$x].",'S',".$_POST['posicionesg'][$x].")";
					if (!mysqli_query($linkbd, $sqlr))
					{
			 			echo "<table class='inicio'><tr><td class='saludo1'><img src='imagenes\alert.png'> Error no se pudo actualizar $sqlr</td></tr></table>";	
					}
					else
					{
						$cuentaexig+=1;
					}	
 				}
 				$sqlr="delete from nivelesctasing";
				mysqli_query($linkbd, $sqlr);
				for($x=0;$x<count($_POST['nivelesi']);$x++)
				{
 					$sqlr="insert  nivelesctasing (id_nivel,digitos,estado,posiciones) values (".$_POST['nivelesi'][$x].",".$_POST['digitosi'][$x].",'S',".$_POST['posicionesi'][$x].")";
  					if(!mysqli_query($linkbd, $sqlr))
					{
			 			echo "<table class='inicio'><tr><td class='saludo1'><img src='imagenes\alert.png'> Error no se pudo actualizar $sqlr</td></tr></table>";	
					}
					else
					{
						$cuentaexi+=1;
					}
				}
				echo "<table class='inicio'><tr><td class='saludo1'> Se han actualizado las Niveles de Cuentas <img src='imagenes\confirm.png'></td></tr></table>";	
				?>
				<script >
					function recarga() 
					{
						var pagina="cont-nivelcuentas.php";
						location.href=pagina;
					} 
					setTimeout ("recarga()", 2000);
				</script>
				<?php
				$check1="checked";
			}

			if(!$_POST['oculto'])
			{
				$check1="checked";
				switch($_POST['tabgroup1'])
				{
					case 1:
					$check1='checked';
					break;
					case 2:
					$check2='checked';
					break;
					case 3:
					$check3='checked';
				}
			}
			if($_POST['oculto'])
			{
				switch($_POST['tabgroup1'])
				{
					case 1:
					$check1='checked';
					break;
					case 2:
					$check2='checked';
					break;
					case 3:
					$check3='checked';
				}
			}
			?>
   			<input type="hidden" value="1" name="oculto">
			<div class="tabsctas" style="height:76.5%; width:99.6%;">
   			<div class="tab" >
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1;?> >
				<label for="tab-1">Cuentas NICSP</label>
				<div class="content" style="overflow-x:hidden;">
    			<table class="inicio" style="width:30%" >
					<tr>
						<td height="25" colspan="3" class="titulos"  >Niveles Cuentas NICSP 
						<?php if(checkPermiso("w","cont-nivelcuentas.php")){?> 
						<input name="Agregari" type="button" value=" + " onClick="agregardetallei()" >
						<?php }?> 
						<input type="hidden" value="0" name="agregadeti" ></td><td class="cerrar" ><a href="cont-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td width="76" class="titulos2" >Nivel </td>
						<td width="140" class="titulos2" >Digitos</td>
						<td width="5" class="titulos2" >Posicion</td>
						<td width="5" class="titulos2" ><center><img src="imagenes/del.png" ></center><input type='hidden' name='eliminai' id='eliminai'  ></td>  	
    				</tr>
      				<?php 		
					if ($_POST['eliminai']!='')
		 			{ 
						//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
						$posi=$_POST['eliminai'];
						unset($_POST['nivelesi'][$posi]);
						unset($_POST['digitosi'][$posi]);
						unset($_POST['posicionesi'][$posi]);		 
						$_POST['nivelesi']= array_values($_POST['nivelesi']); 
						$_POST['digitosg']= array_values($_POST['digitosi']); 
						$_POST['posicionesi']= array_values($_POST['posicionesi']); 		 		 
		 			}	
					//agregar 
					if ($_POST['agregadeti']=='1')
					{
						$indice=count($_POST['nivelesi'])+1;
						$_POST['nivelesi'][]= $indice;
						$_POST['digitosi'][]=0 ;
						$_POST['posicionesi'][]=$_POST['posicionesi'][$indice] ;
						$_POST['agregadetg']='0';
		 			}

					//echo $oculto;
					if(!$_POST['oculto'])
					{
 						$sqlr="Select  * from nivelesctasing   order by id_nivel";
						//echo $sqlr;
						$resp = mysqli_query($linkbd, $sqlr);			
						$co='saludo1';
						$co2='saludo2';	
						$i=1;
						while ($r = mysqli_fetch_row($resp)) 
						{
							$negrilla="style='font-weight:bold'";
							$tipo=$r[2];
							?><tr class="<?php echo $co ?>"><td> <input name="<?php echo 'nivelesi[]';?>" type='text' value="<?php echo $r[0];?>" readonly></td>
							<?php 
							echo "<td $negrilla><input name='digitosi[]' type='text' size='3' value='".ucwords(strtolower($r[1]))."' onBlur='recalcularctas(1)' onKeyUp='return tabular(event,this) ' onKeyPress='javascript:return solonumeros(event)' ></td>";
  		 					echo "<td class='$iter'><input type='text' name='posicionesi[]' size='3' value='".ucwords(strtolower($r[3]))."'  onKeyUp='return tabular(event,this) ' onKeyPress='javascript:return solonumeros(event)' readonly></td>";
		  					echo "<td class='$iter'><center><a href='#' onclick='eliminari($x)'><img src='imagenes/del.png'></a></center></td></tr>";
							$aux=$co;
							$co=$co2;
							$co2=$aux;

		 					$i=1+$i;
   						}
					}
					if($_POST['oculto'])
					{
						$co='saludo1';
						$co2='saludo2';	
						$i=1;
						for ($x=0;$x<count($_POST['nivelesi']);$x++) 
						{		
							?>
							<tr class="<?php echo $co ?>"><td><input name="<?php echo 'nivelesi[]';?>" type='text' value="<?php echo $_POST['nivelesi'][$x];?>" readonly></td>
    						<?php 
     						echo "<td $negrilla><input name='digitosi[]' type='text' size='3' value='".ucwords(strtolower($_POST['digitosi'][$x]))."' onBlur='recalcularctas(1)' onKeyUp='return tabular(event,this) ' onKeyPress='javascript:return solonumeros(event)' ></td>";
  							echo "<td class='$iter'><input type='text' name='posicionesi[]' size='3' value='".ucwords(strtolower($_POST['posicionesi'][$x]))."' readonly></td>";
							if ($x==count($_POST['nivelesi'])-1)
								echo "<td class='$iter'><center><a href='#' onclick='eliminari($x)'><img src='imagenes/del.png'></a></center></td></tr>";
							else
								echo "<td class='$iter'></td></tr>";
							$aux=$co;
							$co=$co2;
							$co2=$aux;
							$i=1+$i;
   						}
					}
					?>
				</table>
			</div>
		</form>
		</td></tr>
		<tr><td></td></tr>      
	</table>
	</body>
</html>
