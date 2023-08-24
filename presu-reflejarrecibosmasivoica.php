<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd_v7 = conectar_v7();
	$linkbd_v7 -> set_charset("utf8");
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Administraci&oacute;n</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" /> 
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function buscar(){
				var fechaini = document.getElementById("fc_1198971545").value;
				var fechafin = document.getElementById("fc_1198971546").value;
				if(fechaini != '' && fechafin != ''){
					document.form2.oculto.value = '3';
					startProgressAndSubmit();
				}else{
					Swal.fire({
						icon: 'error',
						title: 'Error!',
						text: 'Debe existir una fecha inicial y una fecha final',
						confirmButtonText: 'Continuar',
						confirmButtonColor: '#FF121A',
						timer: 2500
					});
				}
			}
			
			function reflejar(){
				var numrecaudos = document.getElementsByName("recaudocc[]");
				if(numrecaudos.length >0){
					document.form2.oculto.value='2';
					document.form2.submit(); 
				}else{
					Swal.fire({
						icon: 'error',
						title: 'Error!',
						text: 'No existen recibos para reflejar',
						confirmButtonText: 'Continuar',
						confirmButtonColor: '#FF121A',
						timer: 2500
					});
				}
			}
			function startProgressAndSubmit() {
				let progressBar = document.getElementById("progress-bar");
				progressBar.style.width = "0%";
				fetch("process.php")
					.then(response => response.text())
					.then(data => {
						progressBar.style.display = "none";
						console.log("Proceso completado.");
						document.form2.submit();
					})
					.catch(error => {
						console.error("Error:", error);
					});
			}
			function updateProgress(progress) {
				let progressBar = document.getElementById("progress-bar");
				let progressValue = document.getElementById("progress-value");
				let roundedProgress = Math.round(progress);
				progressBar.style.width = progress + "%";
				progressValue.textContent = roundedProgress + "%";
			}
			function startProgressAndSubmit1() {
				let progressBar = document.getElementById("progress-bar1");
				progressBar.style.width = "0%";
				fetch("process.php")
					.then(response => response.text())
					.then(data => {
						progressBar.style.display = "none";
						console.log("Proceso completado.");
						document.form2.submit();
					})
					.catch(error => {
						console.error("Error:", error);
					});
			}
			function updateProgress1(progress1) {
				let progressBar = document.getElementById("progress-bar1");
				let progressValue = document.getElementById("progress-value1");
				let roundedProgress = Math.round(progress1);
				progressBar.style.width = progress1 + "%";
				progressValue.textContent = roundedProgress + "%";
			}
			function direcReciboCaja(idCat){
				window.open("teso-recibocajaver.php?idrecibo="+idCat);
			}
		</script>
		<style>
			.progress-container {
				width: 80%;
				background-color: #f0f0f0;
				border-radius: 5px;
				overflow: hidden;
				box-shadow: 0px 1px 3px rgba(0, 0, 255, 0.5);
			}
			.progress-bar1{
				width: 0;
				height: 30px;
				background-image: url('imagenes/damascus-pattern4.png'); 
				background-repeat: repeat-x;
				background-size: auto 100%;
				transition: width 0.5s ease-in-out, transform 0.5s ease-in-out;
				transform-origin: left;
				border-top-right-radius: 5px;
				border-bottom-right-radius: 5px;
				position: relative;
			}
			.progress-bar {
				width: 0;
				height: 30px;
				background-image: url('imagenes/damascus-pattern3.png'); 
				background-repeat: repeat-x;
				background-size: auto 100%;
				transition: width 0.5s ease-in-out, transform 0.5s ease-in-out;
				transform-origin: left;
				border-top-right-radius: 5px;
				border-bottom-right-radius: 5px;
				position: relative;
			}
			.progress-bar::before,
			.progress-bar::after {
				content: '';
				position: absolute;
				top: 0;
				bottom: 0;
				width: 10px;
				background-color: transparent; 
				transform-origin: left;
				transition: transform 0.5s ease-in-out;
			}
			.progress-bar::before {
				left: -5px;
			}
			.progress-bar::after {
				right: -5px;
				transform-origin: right;
			}
			.progress-value {
				position: absolute;
				top: 50%;
				left: 50%;
				transform: translate(-50%, -50%);
				color: #f0f0f0;
				user-select: none;
				pointer-events: none;
			}
		</style>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("adm");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("adm");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<img src="imagenes/add.png" title="Nuevo" onClick="location.href='presu-reflejarrecibosmasivoica.php'" class="mgbt"/>
					<img src="imagenes/guarda.png" title="Guardar" onClick="" class="mgbt"/>
					<img src="imagenes/busca.png" title="Buscar" onClick="document.form2.submit();" class="mgbt"/>
					<img src="imagenes/nv.png" title="Nueva Ventana" class="mgbt" onClick="mypop=window.open('adm-principal.php','',''); mypop.focus();">
					<img src="imagenes/excel.png" title="Excell" onclick="crearexcel()" class="mgbt">
					<img src="imagenes/iratras.png" title="Atr&aacute;s" onClick="location.href='adm-comparacomprobantes-presu.php'" class="mgbt"/>
				</td>
			</tr>	
		</table>
		<form name="form2" method="post" action="">  
			<table class="inicio ancho" >
				<tr>
					<td class="titulos" colspan="7">:: Buscar .: Recibos de Caja ICA</td>
					<td class="cerrar" style='width:7%' onClick="location.href='cont-principal.php'">Cerrar</td>
					<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto']; ?>">
					<input type="hidden" name="iddeshff" id="iddeshff" value="<?php echo $_POST['iddeshff'];?>">	 
				</tr>                       
				<tr>
					<td class="saludo1" style='width:3.5cm'>Fecha Inicial: </td>
					<td style='width:15%'><input type="text" name="fechaini" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fechaini'];?>" class="colordobleclik" onClick="displayCalendarFor('fc_1198971545');" autocomplete="off" onChange="" readonly></td>
					<td class="saludo1" style='width:3.5cm'>Fecha Final: </td>
					<td style='width:15%'><input type="text" name="fechafin" id="fc_1198971546" title="DD/MM/YYYY" value="<?php echo $_POST['fechafin']; ?>" class="colordobleclik" onClick="displayCalendarFor('fc_1198971546');" autocomplete="off" onChange="" readonly></td>
					<td style='width:15%'><em class="botonflecha" onClick="buscar()">Buscar</em></td>
					<td style='width:15%'>
						<div class="progress-container">
							<div class="progress-bar" id="progress-bar">
								<div class="progress-value" id="progress-value">0%</div>
							</div>
						</div>
					</td>
					<td style='width:15%'>
						<div class="progress-container">
							<div class="progress-bar1" id="progress-bar1">
								<div class="progress-value" id="progress-value1">0%</div>
							</div>
						</div>
					</td>
				</tr>
			</table>
			<div class='subpantalla' style='height:66vh; width:99.2%; margin-top:0px; overflow:hidden'>
				<table class='tablamv'>
					<thead>
						<tr style="text-align:Center;">
							<th class="titulosnew02"  style="width:76%;">Tesoreria</th>
							<th class="titulosnew03"  style="width:14%;">Presupuesto</th>
							<th class="titulosnew05"  ></th>
						</tr>
						<tr style="text-align:Center;">
							<th class="titulosnew00" style="width:4%;">Estado</th>
							<th class="titulosnew00" style="width:6%;">Código</th>
							<th class="titulosnew00" style="width:6%;">Fecha</th>
							<th class="titulosnew00" style="width:50%;">Descripción</th>
							<th class="titulosnew00" style="width:10%;">Valor</th>
							<th class="titulosnew01" style="width:4%;">Estado</th>
							<th class="titulosnew01" style="width:10%;">Valor</th>
							<th class="titulosnew04" >Diferencia</th>
						</tr>
					</thead>
					<tbody>
						<?php
							if($_POST['oculto']==3){
								unset($_POST['estado1cc']);
								unset($_POST['estado2cc']);
								unset($_POST['fechacc']);
								unset($_POST['vigenciacc']);
								unset($_POST['recaudocc']);
								unset($_POST['conceptocc']);
								unset($_POST['valtotaltescc']);
								unset($_POST['valtotalcontcc']);
								unset($_POST['diferenciacc']);
								$xy = 0;
								preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'],$fecha);
								$fechaInicial = "$fecha[3]-$fecha[2]-$fecha[1]";
								preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'],$fecha);
								$fechaFinal = "$fecha[3]-$fecha[2]-$fecha[1]";
								$sqlr = "SELECT id_recibos, valor, estado, id_comp, descripcion, tipo, vigencia, fecha FROM tesoreciboscaja WHERE estado != 'N' AND tipo = '2' AND fecha >= '$fechaInicial' AND fecha <= '$fechaFinal' GROUP BY id_recibos";
								$resp = mysqli_query($linkbd_v7, $sqlr);
								$ntr = mysqli_num_rows($resp);
								while ($row = mysqli_fetch_row($resp)){
									$xy++;
									$progress = ($xy / $ntr) * 100;
									echo "<script>updateProgress($progress);</script>";
									flush();
									usleep(10000);
									$sql = "SELECT SUM(valor) FROM pptorecibocajappto WHERE idrecibo = '$row[0]'";
									$rs = mysqli_query($linkbd_v7, $sql);
									$rw = mysqli_fetch_row($rs);
									if($rw[0] != null){
										$dif = $row[1] - round($rw[0]);
										$difround = round($dif,-1);
										if ($difround != 0){
											$_POST['estado1cc'][] = $row[2];
											$_POST['estado2cc'][] = 'S';
											$_POST['fechacc'][] = $row[7];
											$_POST['vigenciacc'][] = $row[6];
											$_POST['recaudocc'][] = $row[0];
											$_POST['conceptocc'][] = $row[4];
											$_POST['valtotaltescc'][] = $row[1];
											$_POST['valtotalcontcc'][] = $rw[0];
											$_POST['diferenciacc'][] = $difround;
										}
									}else{
										$_POST['estado1cc'][] = $row[2];
										$_POST['estado2cc'][] = 'N';
										$_POST['fechacc'][] = $row[7];
										$_POST['vigenciacc'][] = $row[6];
										$_POST['recaudocc'][] = $row[0];
										$_POST['conceptocc'][] = $row[4];
										$_POST['valtotaltescc'][] = $row[1];
										$_POST['valtotalcontcc'][] = 0;
										$_POST['diferenciacc'][] = $row[1];
									}
								} 				
							}
							$iter = 'saludo1b';
							$iter2 = 'saludo2b';
							$ntr2 = count($_POST['recaudocc']);
							for($k = 0; $k < $ntr2; $k++){
								echo "
										<input type='hidden' name='estado1cc[]' value='".$_POST['estado1cc'][$k]."'/>
										<input type='hidden' name='estado2cc[]' value='".$_POST['estado2cc'][$k]."'/>
										<input type='hidden' name='fechacc[]' value='".$_POST['fechacc'][$k]."'/>
										<input type='hidden' name='vigenciacc[]' value='".$_POST['vigenciacc'][$k]."'/>
										<input type='hidden' name='recaudocc[]' value='".$_POST['recaudocc'][$k]."'/>
										<input type='hidden' name='conceptocc[]' value='".$_POST['conceptocc'][$k]."'/>
										<input type='hidden' name='valtotaltescc[]' value='".$_POST['valtotaltescc'][$k]."'/>
										<input type='hidden' name='valtotalcontcc[]' value='".$_POST['valtotalcontcc'][$k]."'/>
										<input type='hidden' name='diferenciacc[]' value='".$_POST['diferenciacc'][$k]."'/>
										<tr class='$iter' style='text-transform:uppercase;' ondblclick='direcReciboCaja(".$_POST['recaudocc'][$k].")'>
											<td style='width:4%;text-align:center;'>".$_POST['estado1cc'][$k]."</td>
											<td style='width:6%;text-align:center;'>".$_POST['recaudocc'][$k]."</td>
											<td style='width:6%;text-align:center;'>".$_POST['fechacc'][$k]."</td>
											<td style='width:51%;'>".$_POST['conceptocc'][$k]."</td>
											<td style='text-align:right;width:10%;'>$".number_format($_POST['valtotaltescc'][$k],2,',','.')."</td>
											<td style='width:4%;text-align:center;'>".$_POST['estado2cc'][$k]."</td>
											<td style='text-align:right;width:10%;'>$".number_format($_POST['valtotalcontcc'][$k],2,',','.')."</td>
											<td  style='text-align:right;' >$".number_format($_POST['diferenciacc'][$k],2,',','.')."</td>
										</tr>";
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
								$resultadoSuma = 0.0;
								$progress1 = (($k + 1) / $ntr2) * 100;
								echo "<script>updateProgress1($progress1);</script>";
								flush();
								usleep(10000);
							}
						?>
					</tbody>
				</table>
			</div>
			<?php				
				preg_match("/([0-9]{4})\/([0-9]{2})\/([0-9]{2})/", $_POST['fechafin'],$fecha);
				$vigusu = $fecha[1];echo $vigusu;
				$vigencia = $vigusu;

			$sqlrSec = "SELECT id_sp FROM centrocostos_seccionpresupuestal LIMIT 1";
			$respSec = mysqli_query($linkbd_v7, $sqlrSec);
			$rowSec = mysqli_fetch_row($respSec);
			$seccion_presupuestal = $rowSec[0];
			if($_POST['oculto'] == 2){
				$recibos = "";
				$recibosfallidos = "";
				for($n=0; $n<count($_POST['recaudocc']); $n++){
						$codrecibo = $_POST['recaudocc'][$n];
						$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_CAJA'";
						$res = mysqli_query($linkbd_v7, $sqlr);
						while ($row = mysqli_fetch_row($res)){$_POST['cuentacaja'] = $row[0];}
						
						$sqlr="select valor_inicial,valor_final, tipo from dominios where nombre_dominio='COBRO_RECIBOS' AND descripcion_valor='$vigusu' and  tipo='S'";
						$res = mysqli_query($linkbd_v7, $sqlr);
						while ($row = mysqli_fetch_row($res)) 
						{
							$_POST['cobrorecibo'] = $row[0];
							$_POST['vcobrorecibo'] = $row[1];
							$_POST['tcobrorecibo'] = $row[2];	 
						}
						
						$fec=date("d/m/Y");
						$_POST['vigencia'] = $vigencia;
						
						$sqlr="select id_recibos,id_recaudo from  tesoreciboscaja where id_recibos='$codrecibo'";
						$res = mysqli_query($linkbd_v7, $sqlr);
						$r = mysqli_fetch_row($res);
						$_POST['ncomp'] = $r[0];
						$_POST['idcomp'] = $r[0];
						$_POST['idrecaudo'] = $r[1];
						
						$sqlr="select * from tesoreciboscaja where id_recibos='$_POST[idcomp]'";
						
						$res = mysqli_query($linkbd_v7, $sqlr);
						while($r = mysqli_fetch_row($res))
						{
							preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/",$r[2],$fecha);
							$_POST['fecha'] = "$fecha[3]/$fecha[2]/$fecha[1]";							
							$_POST['tiporec'] = $r[10];
							$_POST['idrecaudo'] = $r[4];
							$_POST['ncomp'] = $r[0];
							$_POST['modorec'] = $r[5];	
							$_POST['vigencia'] = $r[3]; 
						}
						if(strpos($_POST['fecha'],"-")===false)
						{
							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
							$fechaf1="$fecha[3]-$fecha[2]-$fecha[1]";
						}
						else{$fechaf1=$_POST['fecha'];}
			
						$bloq=bloqueos($_SESSION['cedulausu'],$fechaf1);
						if($bloq>=1){
							
							switch($_POST['tiporec']) 
							{
								
								case 2:	// Industria y Comercio
								{
									$sqlr="SELECT * FROM tesoindustria WHERE id_industria=$_POST[idrecaudo] AND 2=$_POST[tiporec]";
									$_POST['encontro']="";
									$res = mysqli_query($linkbd_v7, $sqlr);
									while ($row = mysqli_fetch_row($res)) 
									{
										$_POST['concepto']="Liquidacion Industria y Comercio avisos y tableros - $row[3]";	
										$_POST['valorecaudo']=$row[6];		
										$_POST['totalc']=$row[6];	
										$_POST['tercero']=$row[5];	
										$_POST['encontro']=1;
									}
									$sqlr="select *from tesoreciboscaja where  id_recibos='$_POST[idcomp]' ";
									$res = mysqli_query($linkbd_v7, $sqlr);
									$row = mysqli_fetch_row($res); 
									$_POST['estadoc']=$row[9];
									if ($row[9]=='N')
									{
										$_POST['estadoc']='0';
									}
									else
									{
									   $_POST['estadoc']='1';
									}
									preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/",$row[2],$fecha);
									$_POST['fecha']="$fecha[3]/$fecha[2]/$fecha[1]";
									$_POST['modorec']=$row[5];
									$_POST['banco']=$row[7];
								}break;
							}
						
						if($_POST['encontro']=='1')
						{
							switch($_POST['tiporec']) 
							{
								case 2:	//***********INDUSTRIA Y COMERCIO
								{
									$_POST['dcoding']= array(); 		 
									$_POST['dncoding']= array(); 		 
									$_POST['dvalores']= array(); 	
									$_POST['trec']='INDUSTRIA Y COMERCIO';	 
									if($_POST['tcobrorecibo']=='S')
									{	 
										$_POST['dcoding'][]=$_POST['cobrorecibo'];
										$_POST['dncoding'][]=buscaingreso($_POST['cobrorecibo'])." ".$vigusu;			 		
										$_POST['dvalores'][]=$_POST['vcobrorecibo'];
									}
									$sqlr="SELECT * FROM tesoindustria WHERE id_industria='$_POST[idrecaudo]' AND  2='$_POST[tiporec]'";
									$res = mysqli_query($linkbd_v7, $sqlr);
									while ($row = mysqli_fetch_row($res)) 
									{
										$sqlr2="SELECT * FROM tesoingresos WHERE codigo='02'";
										$res2=mysqli_query($linkbd_v7, $sqlr2);
										$row2 =mysqli_fetch_row($res2);
										$_POST['dcoding'][]=$row2[0];
										$_POST['dncoding'][]=$row2[1];
										if($row[8]>1){$_POST['dvalores'][]=$row[6]/$row[8];}	
										else{$_POST['dvalores'][]=$row[6];}	
									}
								}break;
								
							}
						}
						
						for ($x=0;$x<count($_POST['dcoding']);$x++)
						{		 
							echo "
							<input type='hidden' name='dcoding[]' value='".$_POST['dcoding'][$x]."'>
							<input type='hidden' name='dncoding[]' value='".$_POST['dncoding'][$x]."'>
							<input type='hidden' name='dvalores[]' value='".$_POST['dvalores'][$x]."'>";
							$_POST['totalc']=$_POST['totalc']+$_POST['dvalores'][$x];
							$_POST['totalcf']=number_format($_POST['totalc'],2);
						
						}
						
						//************VALIDAR SI YA FUE GUARDADO ************************
						
						switch($_POST['tiporec']) 
						{
							
							case 2:  //********** INDUSTRIA Y COMERCIO
							{
								preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
								$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
								$sqlr="select count(*) from tesoreciboscaja where id_recaudo=$_POST[idrecaudo] and tipo='2'";
								$res = mysqli_query($linkbd_v7, $sqlr);
								while($r = mysqli_fetch_row($res)){$numerorecaudos=$r[0];}
								if($numerorecaudos>=0)
								{   	 
									$sqlr="delete from pptorecibocajappto where idrecibo='$_POST[idcomp]'";
									if (mysqli_query($linkbd_v7, $sqlr))
									{ 
										$concecc=$_POST['idcomp']; 
										//*************COMPROBANTE CONTABLE INDUSTRIA
										if($_POST['modorec']=='caja')
										{				 
											$cuentacb=$_POST['cuentacaja'];
											$cajas=$_POST['cuentacaja'];
											$cbancos="";
										}
										if($_POST['modorec']=='banco')
										{
											$cuentacb=$_POST['banco'];				
											$cajas="";
											$cbancos=$_POST['banco'];
										}
										//**********************CREANDO COMPROBANTE CONTABLE ********************************	 		 
										for($x=0;$x<count($_POST['dcoding']);$x++)
										{
											if($_POST['dcoding'][$x]==$_POST['cobrorecibo'])
											{
												//***** BUSQUEDA INGRESO ********
												$sqlri="Select * from tesoingresos_det where codigo='".$_POST['dcoding'][$x]."' and vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo='".$_POST['dcoding'][$x]."' AND cuentapres != '')";
												$resi = mysqli_query($linkbd_v7, $sqlri);
												while($rowi = mysqli_fetch_row($resi))
												{
													//**** busqueda cuenta presupuestal*****
													//busqueda concepto contable
													$sq="select fechainicial from conceptoscontables_det where codigo='$rowi[2]' and modulo='4' and tipo='C' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
													$re=mysqli_query($linkbd_v7, $sq);
													while($ro=mysqli_fetch_assoc($re)){$_POST['fechacausa']=$ro["fechainicial"];}
													$sqlrc="Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='$rowi[2]' and tipo='C' and fechainicial='$_POST[fechacausa]'";
													$resc=mysqli_query($linkbd_v7, $sqlrc);	  
													while($rowc=mysqli_fetch_row($resc))
													{
														$porce=$rowi[5];
														if($rowc[7]=='S')
														{				 
															$vi=$_POST['dvalores'][$x];
															$valordeb=0;
															if($rowc[3]=='N')
															{
																//***********MODIFICAR CUENTA PPTAL DE INGRESO AGREGARLE EL RECAUDO *********
																//$sqlr="insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado, vigencia,tipo_comp,numerotipo,tipomovimiento,uniejecutora,doc_receptor,fecha) values('$rowi[6]','$_POST[tercero]','RECIBO DE CAJA PREDIAL','$vi',0, '$_POST[estadoc]','$_POST[vigencia]',16,'$concecc',1,'','','$fechaf')";
																//mysql_query($sqlr,$linkbd); 				
															}
														}
													}
												}
											}
										}			 	 
										//*************** fin de cobro de recibo
										for($x=0;$x<count($_POST['dcoding']);$x++)
										{
											$industria=0;
											$avisos=0;
											$bomberil=0;
											$retenciones=0;
											$sanciones=0;	
											$saldoafavor=0;
											$intereses=0;
											$interesesind=0;
											$interesesavi=0;
											$interesesbom=0;	
											$antivigact=0;		
											$antivigant=0;
											$saldopagar=0;
											$descuenindus = 0;
											//***** BUSQUEDA INGRESO ********
											$sqlr="Select * from tesoindustria_det where id_industria='$_POST[idrecaudo]'";
											$res = mysqli_query($linkbd_v7, $sqlr);
											$row = mysqli_fetch_row($res);
											$industria=$row[1];
											$avisos=$row[2];
											$bomberil=$row[3];
											$retenciones=$row[4]+$row[18];
											$sanciones=$row[5];	
											$saldoafavor=$row[20];
											$intereses=$row[25];
											$interesesind=$row[26];
											$interesesavi=$row[27];
											$interesesbom=$row[28];	
											$antivigact=$row[11];		
											$antivigant=$row[10];
											$saldopagar=$row[8];
											if((float)$intereses>0)
											{
												$intetodos=(float)$interesesind+(float)$interesesavi+(float)$interesesbom;
												if($intetodos>0)
												{
													$indinteres=(float)$interesesind;
													$aviinteres=(float)$interesesavi;
													$bominteres=(float)$interesesbom;
												}
												else
												{
													$indinteres=(float)$intereses;
													$aviinteres=0;
													$bominteres=0;
												}
											}
											if(((float)$row[21]+(float)$row[22]+(float)$row[23])>0)
											{
												$descuenindus=$row[21];//descuento industria
												$descuenaviso=$row[22];//descuento avisos
												$descuenbombe=$row[23];//descuento bomberil
											}
											elseif($row[13]>0)
											{
												if(substr($_POST['descunidos'], -3, 1)=='S')//descuento industria
												{$descuenindus=$row[1]*($row[13]/100);}
												else{$descuenindus=0;}
												if(substr($_POST['descunidos'], -2, 1)=='S')//descuento avisos
												{$descuenaviso=$row[2]*($row[13]/100);}
												else {$descuenaviso=0;}
												if(substr($_POST['descunidos'], -1, 1)=='S')//descuento bomberil
												{$descuenbombe=$row[3]*($row[13]/100);}
												else{$descuenbombe=0;}
											}

											/* if(substr($_POST['descunidos'], -3, 1)=='S')
											{
												if($row[21]>0){$_POST['descuenindus']=$row[21];}
												else {$_POST['descuenindus']=$row[1]*($row[13]/100);}
											}
											else{$_POST['descuenindus']=0;}
											if(substr($_POST['descunidos'], -2, 1)=='S')
											{
												if($row[22]>0){$_POST['descuenaviso']=$row[22];}
												else{$_POST['descuenaviso']=$row[2]*($row[13]/100);}
											}
											else {$_POST['descuenaviso']=0;}
											if(substr($_POST['descunidos'], -1, 1)=='S')
											{
												if($row[23]>0){$_POST['descuenbombe']=$row[23];}
												else {$_POST['descuenbombe']=$row[3]*($row[13]/100);}
											}
											else{$_POST['descuenbombe']=0;} */

											$totalica01=round($industria, -3)+round($indinteres, -3)-round($descuenindus, -3);
											$totalica=round($industria, -3)-round($descuenindus, -3)-round($retenciones, -3)-round($antivigant, -3);

											$totalbombe=round($bomberil, -3)-round($descuenbombe, -3)+round($interesesbom, -3);
											$totalavisos=round($avisos, -3)-round($descuenaviso, -3)+round($interesesavi, -3);
											
											/* $industria=round($row[1]-$_POST['descuenindus'],-3);
											$avisos=round($row[2]-$_POST['descuenaviso'],-3);
											$bomberil=round($row[3]-$_POST['descuenbombe'],-3);
											$retenciones=$row[4];
											$sanciones=$row[5];	
											$intereses=$row[25];
											$interesesind=$row[26];
											$interesesavi=$row[27];
											$interesesbom=$row[28];
											$antivigact=$row[11];		
											$antivigant=$row[10]; */
											
											$sqlri="Select * from tesoingresos_det where codigo='".$_POST['dcoding'][$x]."' and vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo='".$_POST['dcoding'][$x]."' AND cuentapres != '')";
											$res = mysqli_query($linkbd_v7, $sqlri);
											while($row = mysqli_fetch_row($res))
											{
												switch($row[2])
												{
													case '00': //*****SANCIONES
													{					
														$valordeb=$industria+$sanciones-$retenciones;
														
														$valorcred=0;
														$sqlr="UPDATE pptocuentaspptoinicial set ingresos=ingresos+$industria WHERE cuenta='$row[6]' and vigencia= '$vigusu'";
														mysqli_query($linkbd_v7, $sqlr);
														$fuenteIngreso = consularFuenteIngresos($row[6], $vigusu);
														$sqlr="insert into pptorecibocajappto (cuenta,idrecibo,valor,vigencia, fuente) values('$row[6]',$concecc,$sanciones,'$vigusu', '$fuenteIngreso')";
														mysqli_query($linkbd_v7, $sqlr);	
														if($row[6]!="")
														{
															//$sqlr="insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia, tipo_comp,numerotipo,tipomovimiento,uniejecutora,doc_receptor,fecha) values('$row[6]','$_POST[tercero]','RECIBO DE CAJA','$sanciones',0, '$_POST[estadoc]','$_POST[vigencia]',16,'$concecc',1,'','','$fechaf')";
															//mysql_query($sqlr,$linkbd); 		
														}						
													}break;
													case '04': //*****INDUSTRIA
													{					
														//$valordeb=$industria+$sanciones+$intereses-$retenciones-$antivigant;
														$saldoindustria=$industria+$recargosgeneral-$descuentogeneral-$antivigant;
														$valorcred=0;
														//$totalindustria=$industria;
														$sqlr="UPDATE pptocuentaspptoinicial set ingresos=ingresos+$industria WHERE cuenta='$row[6]' and vigencia='$vigusu'";
														mysqli_query($linkbd_v7, $sqlr);
														$fuenteIngreso = consularFuenteIngresos($row[6], $vigusu);
														$sqlr="insert into pptorecibocajappto (cuenta,idrecibo,valor,vigencia, fuente) values('$row[6]',$concecc, $totalica,'$vigusu', '$fuenteIngreso')";
														mysqli_query($linkbd_v7, $sqlr);	
														if($row[6]!="")
														{
															$industria+=$intereses;
															//$sqlr="insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia, tipo_comp,numerotipo) values('$row[6]','$_POST[tercero]','RECIBO DE CAJA','$industria',0,'$_POST[estadoc]','$_POST[vigencia]',16,'$concecc')";
															//mysql_query($sqlr,$linkbd); 	
														}	
													}break;
													case '05'://************AVISOS
													{
														$valordeb=$avisos;
														$valorcred=0;
														$sqlr="UPDATE pptocuentaspptoinicial set ingresos=ingresos+$avisos WHERE cuenta='$row[6]' and vigencia='$vigusu'";
														mysqli_query($linkbd_v7, $sqlr);
														$fuenteIngreso = consularFuenteIngresos($row[6], $vigusu);
														$sqlr="insert into pptorecibocajappto (cuenta,idrecibo,valor,vigencia, fuente) values('$row[6]',$concecc,$totalavisos,'".$vigusu."', '$fuenteIngreso')";
														mysqli_query($linkbd_v7, $sqlr);	
																		
													}break;
													case '06': //*********BOMBERIL ********
													{			 
														$valordeb=0;
														$valorcred=$bomberil;					
														//********** CAJA O BANCO
														$valordeb=$bomberil;
														$valorcred=0;
														//***MODIFICAR PRESUPUESTO
														$sqlr="UPDATE pptocuentaspptoinicial set ingresos=ingresos+$bomberil WHERE cuenta='$row[6]' and vigencia='$vigusu'";
														mysqli_query($linkbd_v7, $sqlr);
														$fuenteIngreso = consularFuenteIngresos($row[6], $vigusu);
														$sqlr="insert into pptorecibocajappto (cuenta,idrecibo,valor,vigencia, fuente) values('$row[6]','$concecc', '$totalbombe','$vigusu', '$fuenteIngreso')";
														mysqli_query($linkbd_v7, $sqlr);	
																
														
													}break;
													case 'P04': //*********INTERESES BOMBERIL********
													{
														if($bominteres>0)
														{
															$sq="select fechainicial from conceptoscontables_det where codigo='P04' and modulo='4' and tipo='C' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
															$re=mysqli_query($linkbd_v7, $sq);
															while($ro=mysqli_fetch_assoc($re)){$_POST['fechacausa']=$ro["fechainicial"];}
															$sqlr2="Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='P04' and tipo='C' and fechainicial='$_POST[fechacausa]'";
															$res2=mysqli_query($linkbd_v7, $sqlr2);
															while($row2=mysqli_fetch_row($res2))
															{
																if($row2[3]=='N')
																{				 					  		
																	if($row2[6]=='S')
																	{				 
																		$valordeb=0;
																		$valorcred=$bominteres;					
																		//********** CAJA O BANCO
																		$valordeb=$bominteres;
																		$valorcred=0;
																		//***MODIFICAR PRESUPUESTO
																		$sqlr="UPDATE pptocuentaspptoinicial set ingresos=ingresos+$bominteres WHERE cuenta='$row[6]' and vigencia='$vigusu'";
																		mysqli_query($linkbd_v7, $sqlr);
																		$fuenteIngreso = consularFuenteIngresos($row[6], $vigusu);
																		$sqlr="insert into pptorecibocajappto (cuenta,idrecibo,valor,vigencia, fuente) values('$row[6]', '$concecc','$bominteres','$vigusu', '$fuenteIngreso')";
																		mysqli_query($linkbd_v7, $sqlr);
																		if($row[6]!="")
																		{
																			//$sqlr="insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo,tipomovimiento,uniejecutora,doc_receptor,fecha) values('$row[6]', '$_POST[tercero]','RECIBO DE CAJA',$bominteres,0,'$_POST[estadoc]','$_POST[vigencia]',16,'$concecc',1,'','','$fechaf')";
																			//mysql_query($sqlr,$linkbd); 		
																		}
																	}
																}
															}
														}
													}break;
													case 'P12'://************ANTICIPOS VIG ACTUAL ****************** 
													{
														if($antivigact>0)
														{
															$sq="select fechainicial from conceptoscontables_det where codigo='P11' and modulo='4' and tipo='C' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
															$re = mysqli_query($linkbd_v7, $sq);
															while($ro = mysqli_fetch_assoc($re)){$_POST['fechacausa']=$ro["fechainicial"];}
															$sqlr2="Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='P11' and tipo='C' and fechainicial='$_POST[fechacausa]'";
															$res2=mysqli_query($linkbd_v7, $sqlr2);
															while($row2=mysqli_fetch_row($res2))
															{
																if($row2[3]=='N')
																{				 					  		
																	if($row2[7]=='S')
																	{				 
																		$valordeb=0;
																		$valorcred=$antivigact;					
																		$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque, valdebito,valcredito,estado,vigencia) values ('5 $concecc','$row2[4]','$_POST[tercero]','$row2[5]','ANTICIPO VIGENCIA ACTUAL $_POST[ageliquida]', '',0,$valorcred,'1','$_POST[vigencia]')";
																		mysqli_query($linkbd_v7, $sqlr);	 
																		//********** CAJA O BANCO
																		$valordeb=$antivigact;
																		$valorcred=0;
																		$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque, valdebito,valcredito,estado,vigencia) values ('5 $concecc','$cuentacb','$_POST[tercero]','$row2[5]','ANTICIPO VIGENCIA ACTUAL $_POST[modorec]','', '$valordeb',0,'1','$_POST[vigencia]')";
																		mysqli_query($linkbd_v7, $sqlr);											
																	}
																}						
															}
														}
													}break;
													case 'P13'://************ANTICIPOS VIG ANTERIOR ****************** 
													{
														if($antivigant>0)
														{
															$sq="select fechainicial from conceptoscontables_det where codigo='P11' and modulo='4' and tipo='C' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
															$re=mysqli_query($linkbd_v7, $sq);
															while($ro=mysqli_fetch_assoc($re)){$_POST['fechacausa']=$ro["fechainicial"];}
															$sqlr2="Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='P11' and tipo='C' and fechainicial='$_POST[fechacausa]'";
															$res2=mysqli_query($linkbd_v7, $sqlr2);
															while($row2=mysqli_fetch_row($res2))
															{
																if($row2[3]=='N')
																{				 					  		
																	if($row2[7]=='S')
																	{				 
																		$valorcred=0;
																		$valordeb=$antivigant;					
																		$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque, valdebito,valcredito,estado,vigencia) values ('5 $concecc','$row2[4]','$_POST[tercero]','$row2[5]','ANTICIPO VIGENCIA ANTERIOR $_POST[ageliquida]', '',$valordeb,$valorcred,'1','$_POST[vigencia]')";
																		mysqli_query($linkbd_v7, $sqlr);	 
																		//********** CAJA O BANCO									
																	}
																}						
															}
														}
													}break;
													case 'P16'://*****INTERESES INDUSTRIA
													{
														if($indinteres>0)
														{
															$sq="select fechainicial from conceptoscontables_det where codigo='P16' and modulo='4' and tipo='C' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
															$re=mysqli_query($linkbd_v7, $sq);
															while($ro=mysqli_fetch_assoc($re)){$_POST['fechacausa']=$ro["fechainicial"];}
															$sqlr2="Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='P16' and tipo='C' and fechainicial='$_POST[fechacausa]'";
															$res2=mysqli_query($linkbd_v7, $sqlr2);
															while($row2=mysqli_fetch_row($res2))
															{
																if($row2[3]=='N')
																{				 					  		
																	if($row2[6]=='S')
																	{				 
																		$valordeb=0;
																		$valorcred=$indinteres;					
																		//********** CAJA O BANCO
																		$valordeb=$indinteres;
																		$valorcred=0;
																		//***MODIFICAR PRESUPUESTO
																		$sqlr="UPDATE pptocuentaspptoinicial set ingresos=ingresos+$indinteres WHERE cuenta='$row[6]' and vigencia='$vigusu'";
																		mysqli_query($linkbd_v7, $sqlr);
																		$fuenteIngreso = consularFuenteIngresos($row[6], $vigusu);
																		$sqlr="insert into pptorecibocajappto (cuenta,idrecibo,valor,vigencia, fuente) values('$row[6]', '$concecc','$indinteres','$vigusu', '$fuenteIngreso')";
																		mysqli_query($linkbd_v7, $sqlr);
																		if($row[6]!="")
																		{
																			//$sqlr="insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo,tipomovimiento,uniejecutora,doc_receptor,fecha) values('$row[6]', '$_POST[tercero]','RECIBO DE CAJA',$indinteres,0,'$_POST[estadoc]','$_POST[vigencia]',16,'$concecc',1,'','','$fechaf')";
																			//mysql_query($sqlr,$linkbd); 		
																		}
																	}
																}
															}
														}
													}break;
													case 'P17'://*****INTERESES AVISOS Y TABLEROS
													{
														if($aviinteres>0)
														{
															$sq="select fechainicial from conceptoscontables_det where codigo='P17' and modulo='4' and tipo='C' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
															$re=mysqli_query($linkbd_v7, $sq);
															while($ro=mysqli_fetch_assoc($re)){$_POST[fechacausa]=$ro["fechainicial"];}
															$sqlr2="Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='P17' and tipo='C' and fechainicial='$_POST[fechacausa]'";
															$res2=mysqli_query($linkbd_v7, $sqlr2);
															while($row2=mysqli_fetch_row($res2))
															{
																if($row2[3]=='N')
																{				 					  		
																	if($row2[6]=='S')
																	{				 
																		$valordeb=0;
																		$valorcred=$aviinteres;					
																		//********** CAJA O BANCO
																		$valordeb=$aviinteres;
																		$valorcred=0;
																		//***MODIFICAR PRESUPUESTO
																		$sqlr="UPDATE pptocuentaspptoinicial set ingresos=ingresos+$aviinteres WHERE cuenta='$row[6]' and vigencia='$vigusu'";
																		mysqli_query($linkbd_v7, $sqlr);
																		$fuenteIngreso = consularFuenteIngresos($row[6], $vigusu);
																		$sqlr="insert into pptorecibocajappto (cuenta,idrecibo,valor,vigencia, fuente) values('$row[6]', '$concecc','$aviinteres','$vigusu', '$fuenteIngreso')";
																		mysqli_query($linkbd_v7, $sqlr);
																		if($row[6]!="")
																		{
																			//$sqlr="insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo,tipomovimiento,uniejecutora,doc_receptor,fecha) values('$row[6]', '$_POST[tercero]','RECIBO DE CAJA',$aviinteres,0,'$_POST[estadoc]','$_POST[vigencia]',16,'$concecc',1,'','','$fechaf')";
																			//mysql_query($sqlr,$linkbd); 		
																		}
																	}
																}
															}
														}
													}break;
												}
											}
										}
									}
								}
								
							}break; 
							
						} //*****fin del switch
						$recibos.=($_POST['recaudocc'][$n])." ";
						}else{
							$recibosfallidos.=($_POST['recaudocc'][$n])." ";	
						}

					
		}
		echo "<table class='inicio'><tr><td class='saludo1'><center>Se han reflejado los Recibos de Caja $recibos con Exito <img src='imagenes/confirm.png'><script></script></center></td></tr></table>"; 
		echo "<table class='inicio'><tr><td class='saludo1'><center>No se pudieron reflejar los Recibos de Caja $recibosfallidos <img src='imagenes/del.png'><script></script></center></td></tr></table>"; 
							
	}
			
?>
			
		
		</form> 

</body>
</html>