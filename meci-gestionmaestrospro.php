<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Meci Calidad</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
		<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function funbuscar(){document.form2.submit();}

			$(document).ready(function() {
				$('#procesos').change(function(event) {
					funbuscar();
				});
			});
		</script>
	</head>
	<body>	
		<form name="form2" method="post" action="meci-gestionmaestrospro.php" enctype="multipart/form-data">
			<table  class="inicio">
				<tr>
					<td class="titulos" colspan="4">:: Listado Maestro por Procesos </td>
				</tr>
				<tr>
					<td style="width:5%" class="saludo1">Proceso:</td>
					<td style="width:30%">
						<select id="procesos" name="procesos" class="elementosmensaje" style="width:95%"  onKeyUp="return tabular(event,this)"   >
							<option onChange="" value=""  >0 - TODOS</option>
							<script>parent.document.form1.listado.value='0';</script>
							<?php	
								$sqlr="SELECT * FROM calprocesos ORDER BY id ASC  ";
								$res=mysqli_query($linkbd,$sqlr);
								while ($rowEmp = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null) 
								{
									if($rowEmp['id']==$_POST['procesos'])
									{
										echo "<option value= '$rowEmp[id]' SELECTED> $rowEmp[id] - $rowEmp[nombre] </option>";
										$_POST['octradicacion']=$rowEmp['nombre'];
										echo"<script>parent.document.form1.listado.value='$rowEmp[id]';</script>";
									}
									else{
										echo "<option value='$rowEmp[id]'>$rowEmp[id] - $rowEmp[nombre]</option>";
									}
								}		
							?> 
						</select> 
					</td>
					<td style="width:13%" class="saludo1">C&oacute;digo SPID:</td>
					<td style="width:43%"><input name="documento" type="text" id="documento" value=""  maxlength="16"></td>
				</tr>                       
			</table>
			<input name="oculto" type="hidden" value="1">
			<div class="subpantallac5" style="height:85%">
			<?php
				$oculto=$_POST['oculto'];
				if($_POST['oculto'])
				{
					$contad=0;
					$crit1=" ";
					$crit2=" ";
					if ($_POST['procesos']!=""){$crit1=" AND proceso='".$_POST['procesos']."' ";}
					if ($_POST['documento']!=""){$crit2=" AND codigospid LIKE '%$_POST[documento]%' ";}
					$sqlr="SELECT distinct proceso FROM calgestiondoc WHERE estado='S' ".$crit1.$crit2." ORDER BY proceso, id";
					$resp = mysqli_query($linkbd,$sqlr);
					$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
					$con=1;
					echo "
						<table class='inicio' align='center' width='80%'>
							<tr>
								<td colspan='11' class='titulos'>.: Resultados Busqueda:</td>
							</tr>
							<tr>
								<td colspan='7'>Encontrados: $ntr</td>
							</tr>
							<tr>
								<td class='titulos2' style=\"width:3%\">Item</td>
								<td class='titulos2' style=\"width:25%\">Procesos</td>
								<td class='titulos2' style=\"width:10%\">Codigo</td>
								<td class='titulos2' style=\"width:20%\">Titulo</td>
								<td class='titulos2' style=\"width:35%\">Documentos</td>
							</tr>";	
					$iter='saludo1';
					$iter2='saludo2';
					while ($row =$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) 
					{	
						$sqlr2="SELECT cgd.*, cld.* FROM calgestiondoc cgd, callistadoc cld WHERE cgd.idarchivo=cld.id AND cgd.estado='S' AND cgd.proceso='".$row[0]."' ".$crit1.$crit2." ORDER BY cgd.proceso, cgd.id";
						$resp2 = mysqli_query($linkbd,$sqlr2);
						$row2 =$resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null;
						$ntr2 = $resp2 instanceof \mysqli_result ? mysqli_num_rows($resp2) : null;
						$sqlr3="SELECT nombre FROM calprocesos WHERE id='".$row[0]."'";
						$res3=mysqli_query($linkbd,$sqlr3);
						$row3 = $res3 instanceof \mysqli_result ? mysqli_fetch_row($res3) : null;
						$procesos=$row3[0];
						$sqlr3="SELECT nombre FROM caldocumentos WHERE id='".$row2[2]."'";
						$res3=mysqli_query($linkbd,$sqlr3);
						$row3 = $res3 instanceof \mysqli_result ? mysqli_fetch_row($res3) : null;
						$documentos=$row3[0];
						$sqlr3="SELECT descripcion_valor FROM dominios WHERE nombre_dominio='TIPOS_DE_POLITICAS' AND valor_inicial='".$row2[3]."'";
						$res3=mysqli_query($linkbd,$sqlr3);
						$row3 = $res3 instanceof \mysqli_result ? mysqli_fetch_row($res3) : null;
						$politicas=$row3[0];
						if($politicas==""){$nombredel=strtoupper($documentos);}
						else{$nombredel=strtoupper($politicas);}
						$bdescargar='<a href="' . htmlspecialchars(App\Storage::uploads()->url("informacion/calidad_documental/documentos/" . basename($row2[15]))) . '" target="_blank" ><img src="imagenes/descargar.png" title=\'(Descargar)\' title="(Descargar)" ></a>';
						$nresul=buscaresponsable($row2[14]);
						echo "
							<tr class='$iter'>
								<td rowspan='".$ntr2."'>".$con."</td>
								<td rowspan='".$ntr2."'>".strtoupper($procesos)."</td>
								<td align=\"middle\">".$row2[4]."</td>
								<td>".$row2[6]."</td>
								<td>
									<div style=\"margin-top:10px\" align=\"middle\">".$bdescargar."&nbsp;&nbsp;&nbsp;".$nombredel."</div>
									<div style=\"font-size:11;margin-bottom:10px; margin-left:10px; margin-right:10px;\" align=\"middle\">Versi&oacute;n:".$row2[11]." ".$row2[13]."; Responsable:".$nresul."</div>
								</td>
							</tr>";
							
							if($ntr2!=1)
							{
								while ($row2 = $resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null)
								{	
									$sqlr3="SELECT nombre FROM caldocumentos WHERE id='".$row2[2]."'";
									$res3=mysqli_query($linkbd,$sqlr3);
									$row3 = $res3 instanceof \mysqli_result ? mysqli_fetch_row($res3) : null;
									$documentos=$row3[0];
									$sqlr3="SELECT descripcion_valor FROM dominios WHERE nombre_dominio='TIPOS_DE_POLITICAS' AND valor_inicial='".$row2[3]."'";
									$res3 = mysqli_query($linkbd,$sqlr3);
									$row3 = $res3 instanceof \mysqli_result ? mysqli_fetch_row($res3) : null;
									$politicas=$row3[0];
									if($politicas==""){$nombredel=strtoupper($documentos);}
									else{$nombredel=strtoupper($politicas);}
									$bdescargar='<a href="' . htmlspecialchars(App\Storage::uploads()->url("informacion/calidad_documental/documentos/" . basename($row2[15]))) . '" target="_blank" ><img src="imagenes/descargar.png" title=\'(Descargar)\' title="(Descargar)" ></a>';
									$nresul=buscaresponsable($row2[14]);
									echo"
										<tr class='$iter'>
											<td align=\"middle\">".$row2[4]."</td>
											<td>".$row2[6]."</td>
											<td>
												<div style=\"margin-top:10px\" align=\"middle\">".$bdescargar."&nbsp;&nbsp;&nbsp;".$nombredel."</div>
												<div style=\"font-size:11;margin-bottom:10px; margin-left:10px; margin-right:10px;\" align=\"middle\">Versi&oacute;n:".$row2[11]." ".$row2[13]."; Responsable:".$nresul."</div>
											</td>
										</tr>";	
								}
							}
						$con+=1;
						$aux=$iter;
						$iter=$iter2;
						$iter2=$aux;
					}
					echo"</table>";
				}
			?>
			</div>
		</form>
	</body>
</html>