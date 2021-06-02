<?php 
	require 'comun.inc';
	require 'funciones.inc';
	$linkbd = conectar_v7();	
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	header("Cache-control: private"); // Arregla IE 6
	date_default_timezone_set("America/Bogota");
	
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
    	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
    	<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Clientes Servicios P&uacute;blicos</title>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js"></script>
        <script type="text/javascript" src="css/calendario.js"></script>
		<?php titlepag();?>
	</head>
	<body>
  		<form action="" method="post" enctype="multipart/form-data" name="form2">
        	<?php if($_POST['oculto']==""){$_POST['numpos']=0;$_POST['numres']=10;$_POST['nummul']=0;}?>
			<table class="inicio" align="center">
      			<tr>
                    
                    <td class="titulos" colspan="6">:: Buscar Clientes</td>
                     
        			<td class="cerrar"><a onClick="parent.despliegamodal2('hidden');" href="#" >&nbsp;Cerrar</a></td>
      			</tr>
      			<tr>
        			<td class="saludo1">:: Apellido:</td>
        			<td>
                        <input name="apellido" type="text" size="20">
                    </td>
                    <td class="saludo1">:: Direcci&oacute;n:</td>
        			<td>
                        <input name="direccion" type="text" size="20">
                    </td>
        			<td class="saludo1">:: Matricula:</td>
        			<td>
                    	<input name="codigo" type="text" id="codigo">			      
                    	<input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
                	</td>
       			</tr>                       
    		</table> 
            <input type="hidden" name="oculto" id="oculto" value="1">
            <input type="hidden" name="oculto2" id="oculto2" value="<?php echo $_POST['oculto2'];?>">
            <input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres'];?>"/>
            <input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos'];?>"/>
            <input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul'];?>"/>

      		<?php

                // Codigo para busqueda
				$searchId = '';
				$searchApellido = '';
				 
				if (isset($_POST['apellido'])) { // Buscar por Apellido
                    $searchApellido = 'AND apellido1 LIKE \'%'.$_POST['apellido'].'%\'';
                }

                if (isset($_POST['direccion'])) { // Buscar por direccion
                    $searchDireccion = 'AND id LIKE \'%'.$_POST['oculto2'].'%\'';
                }

				if (isset($_POST['codigo'])) { // Buscar por id
                    $searchId = 'AND id LIKE \'%'.$_POST['codigo'].'%\'';
                }

                // Codigo para paginación

                $queryString = 'SELECT * FROM '.$_GET['table'].' WHERE estado=\'S\' '.$searchId.' '.$searchDireccion;
                
                $resp = mysqli_query($linkbd, $queryString);
                
                $_POST['numtop'] = mysqli_num_rows($resp); // $_POST['numtop'] es el numero de filas que regresan de la base de datos.
                
                $nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
                
				$queryString = 'SELECT * FROM '.$_GET['table'].' WHERE estado=\'S\' '.$searchId.' ORDER BY id LIMIT '.$_POST['numpos'].', '.$_POST['numres'];
                
                $resp = mysqli_query($linkbd, $queryString);
                
                $con = 1;
                
                $numcontrol = $_POST['nummul'] + 1;
                
                if($nuncilumnas == $numcontrol)
				{
					$imagenforward = '<img src="imagenes/forward02.png" style="width: 17px;">';
					$imagensforward = '<img src="imagenes/skip_forward02.png" style="width: 16px;">';
				}
				else 
				{
					$imagenforward="<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
					$imagensforward="<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
				}
				if($_POST['numpos'] == 0)
				{
					$imagenback="<img src='imagenes/back02.png' style='width:17px'>";
					$imagensback="<img src='imagenes/skip_back02.png' style='width:16px'>";
				}
				else
				{
					$imagenback="<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
					$imagensback="<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
				}
				echo "
				<table class='inicio' style=\"width: 99%;\">
                    <tr>
                        <td colspan='2' class='titulos'>.: Resultados Busqueda:</td>
                        <td class='submenu' style=\"width: 10%;\">
                            <select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
                                <option value='10'"; if ($_POST['renumres'] == '10') echo 'selected'; echo ">10</option>
                                <option value='20'"; if ($_POST['renumres'] == '20') echo 'selected'; echo ">20</option>
                                <option value='30'"; if ($_POST['renumres'] == '30') echo 'selected'; echo ">30</option>
                                <option value='50'"; if ($_POST['renumres'] == '50') echo 'selected'; echo ">50</option>
                                <option value='100'"; if ($_POST['renumres'] == '100') echo 'selected'; echo ">100</option>
                            </select>
                        </td>
                    </tr>
                </table>
                <table class='inicio' style=\"width: 99%;\">
				    <tr>
					    <td class='titulos2' width='11%'>Matr&iacute;cula</td>
                        <td class='titulos2' width='10%'>Codigo Usuario</td>
						<td class='titulos2' width='11%'>Cedula / Nit</td>
                        <td class='titulos2' width='20%'>Nombre</td>
                        <td class='titulos2' width='24%'>Direcci&oacute;n</td>
					    <td class='titulos2' width='12%'>Codigo Catastral</td>	
                        <td class='titulos2' width='10%'>Estrato</td>	

				    </tr>";	
				$iter = 'saludo1a';
                $iter2 = 'saludo2';
                
 				while ($row = mysqli_fetch_assoc($resp)) 
 				{
                    $query = 'SELECT * FROM terceros WHERE id_tercero='.$row['id_tercero'].' '.$searchApellido;
                    $resp1 = mysqli_query($linkbd, $query);
                    while ($row1 = mysqli_fetch_assoc($resp1)) 
 				    {
                        $query = 'SELECT * FROM srvdireccion_cliente WHERE id_cliente='.$row['id'].'';
                        $resp2 = mysqli_query($linkbd, $query);
                        while ($row2 = mysqli_fetch_assoc($resp2)) 
                        {
                            $nombreCompleto = $row1['nombre1'].' '.$row1['nombre2'].' '.$row1['apellido1'].' '.$row1['apellido2'];
                            if ($row1['razonsocial']!='') {
                                $nombreCompleto = $row1['razonsocial'];
                            }
                            echo'
                            <tr class="'.$iter.'" ondblclick="parent.respuestaModalBusqueda2(\''.$_GET['table'].'\', \''.str_pad($row['id'], 10, "0", STR_PAD_LEFT).'\', \''.$nombreCompleto.'\' );">
                                <td>'.str_pad($row['id'], 10, "0", STR_PAD_LEFT).'</td>
                                <td>'.$row['cod_usuario'].'</td>
                                <td>'.$row1['cedulanit'].'</td>';
                            
                            $direccionCompleta = "".$row2['direccion']."";
                            
                            $pos = strstr("".$direccionCompleta."", "".$_POST['direccion']."");

                            $sqlEstrato = "SELECT descripcion,uso FROM srvestratos WHERE id = '".$row['id_estrato']."' AND estado = 'S' ";
                            $resEstrato = mysqli_query($linkbd,$sqlEstrato);
                            $rowEstrato = mysqli_fetch_row($resEstrato);

                            $sqlUsoDeSuelo = "SELECT nombre FROM srvusosdesuelo WHERE id = '$rowEstrato[1]' AND estado = 'S' ";
                            $resUsoDeSuelo = mysqli_query($linkbd,$sqlUsoDeSuelo);
                            $rowUsoDeSuelo = mysqli_fetch_row($resUsoDeSuelo);
                            
                            if ($pos) {
                                $_POST['oculto2']= $row['id'];
                            }
                            echo    '<td>'.strtoupper($nombreCompleto).'</td>
                                    <td>'.strtoupper($direccionCompleta).'</td>
                                    <td>'.$row['cod_catastral'].'</td>
                                    <td>'.$rowEstrato[0].' - '.$rowUsoDeSuelo[0].'</td>
                                </tr>';
                        }
                    }
	 				$aux = $iter;
	 				$iter = $iter2;
	 				$iter2 = $aux;
                }
                
				if ($_POST['numtop'] == 0)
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
                                
                if($nuncilumnas <= 9) {
                    $numfin = $nuncilumnas;
                }
                else {
                    $numfin = 9;
                }

				for($xx = 1; $xx <= $numfin; $xx++) {
                    if($numcontrol <= 9) {
                        $numx = $xx;
                    }
					else {
                        $numx = $xx + ($numcontrol - 9);
                    }

                    if($numcontrol == $numx) { 
                        echo"<a href='#' onClick='saltocol(\"$numx\")'; style='color:#24D915'> $numx </a>";
                    }
					else {
                        echo"<a href='#' onClick='saltocol(\"$numx\")'; style='color:#000000'> $numx </a>";
                    }
				}
				echo"			&nbsp;&nbsp;<a href='#'>$imagenforward</a>
								&nbsp;<a href='#'>$imagensforward</a>
							</td>
						</tr>
					</table>";
			?>
            <input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop'];?>" />
		</form>
	</body>
</html>
