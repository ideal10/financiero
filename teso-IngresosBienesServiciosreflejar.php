<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function formatonumero(valor){
				//return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
				return new Intl.NumberFormat("es-CO", {style: "currency", currency: "COP"}).format(valor);
			}
			
			function pdf() {
				document.form2.action = "teso-pdfIngresoBienesServicios.php";
				document.form2.target = "_BLANK";
				document.form2.submit(); 
				document.form2.action = "";
				document.form2.target = "";
			}
            function next() {
				let codig = parseFloat(document.form2.idcomp.value);
				let maxim = parseFloat(document.form2.maximo.value)
				codig = parseFloat(codig)+1;
				if (codig <= maxim) {
					location.href = "teso-IngresosBienesServiciosreflejar.php?pos=" + codig;
				}
			}
			function prev() {
				let codig = parseFloat(document.form2.idcomp.value);
				let minim = parseFloat(document.form2.minimo.value);
				codig = parseFloat(codig)-1;
				if (codig => minim) {
					location.href =  "teso-IngresosBienesServiciosreflejar.php?pos="+codig;
				}
			}
			function nuevoid(){
				let codig = parseFloat(document.form2.idcomp.value);
				location.href =  "teso-IngresosBienesServiciosreflejar.php?pos="+codig;
			}
            function guardar() {
				if (document.form2.fecha.value != '') {
					Swal.fire({
						icon: 'question',
						title: '¿Esta seguro guardar?',
						showDenyButton: true,
						confirmButtonText: 'Guardar',
						confirmButtonColor: '#01CC42',
						denyButtonText: 'Cancelar',
						denyButtonColor: '#FF121A',
					}).then(
						(result) => {
							if (result.isConfirmed){
								document.form2.oculto.value = 2;
								document.form2.submit();
							}else if (result.isDenied){
								Swal.fire({
									icon: 'info',
									title: 'No se guardo',
									confirmButtonText: 'Continuar',
									confirmButtonColor: '#FF121A',
									timer: 2500
								});
							}
						}
					)
				}else {
					Swal.fire({
						icon: 'error',
						title: 'Error!',
						text: 'Faltan datos para completar el registro',
						confirmButtonText: 'Continuar',
						confirmButtonColor: '#FF121A',
						timer: 2500
					});
					document.form2.fecha.focus();
					document.form2.fecha.select();
				}
			}
		</script>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("cont");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("cont");?></tr>
		</table>
        <div class="bg-white group-btn p-1">
			<button type="button" onclick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Reflejar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-reflejardocsccpet.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atras</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"> 
				</IFRAME>
			</div>
		</div>
		<form name="form2" method="post" action=""> 
			<?php
				if($_POST['oculto'] == ""){ 
					$check1 = "checked";

                    $sql= "SELECT MIN(id_recibos), MAX(id_recibos) FROM teso_ingreso_bienes_servicios";
                    $res = mysqli_query($linkbd, $sql);
                    $row = mysqli_fetch_row($res);
                    $_POST['minimo'] = $row[0];
                    $_POST['maximo'] = $row[1];
                    $posicion = "";

                    if($_GET['pos']!=''){
                        $posicion = $_GET['pos'];
                    }else {
                        $posicion = $_POST['maximo'];
                    }

                    $sqlCab = "SELECT id_recibos, fecha, vigencia, cuentabanco, concepto, id_recaudo, valor, tercero, retencion, iva, neto_pagar FROM teso_ingreso_bienes_servicios WHERE id_recibos = $posicion";
                    $resCab = mysqli_query($linkbd, $sqlCab);
                    $rowCab = mysqli_fetch_row($resCab);

                    $_POST['idcomp'] = $rowCab[0];
                    $fechaComoEntero = strtotime($rowCab[1]);
                    $_POST['fecha'] = date("d/m/Y", $fechaComoEntero);
                    $_POST['vigencia'] = $rowCab[2];
                    $_POST['idrecaudo'] = $rowCab[5];
                    $_POST['concepto'] = $rowCab[4];
                    $_POST['valorecaudo'] = $rowCab[6];
                    $_POST['tercero'] = $rowCab[7];
                    $_POST['ntercero'] = buscatercero($rowCab[7]);
                    $_POST['total_retencion'] = number_format($rowCab[8],2,".",",");
                    $_POST['total_iva'] = number_format($rowCab[9],2,".",",");
                    $_POST['total_ingreso'] = number_format($rowCab[10],2,".",",");
					$resultado = convertir($rowCab[10]);
					$_POST['letras']=$resultado." PESOS M/CTE";

                    if ($rowCab[3] != "") {
                        $_POST['modorec'] = "banco";
                        $_POST['cb'] = $rowCab[3];
                        $sqlBanco = "SELECT ncuentaban, tercero, tipo FROM tesobancosctas WHERE cuenta = '$rowCab[3]'";
                        $rowBanco = mysqli_fetch_row(mysqli_query($linkbd, $sqlBanco));
                        $_POST['nbanco'] = $rowBanco[0];

						$nombreCuenta = buscatercero($rowBanco[1]);
						$_POST['nombreCuenta'] = $nombreCuenta . " " . $rowBanco[2] . " " . $rowBanco[0];
                    }
                    else {
                        $_POST['modorec'] = "caja";
                    }

                    $sqlDet = "SELECT codigo, nombre, tipo, porcentaje, valor, cc, fuente FROM teso_ingreso_bienes_servicios_det WHERE id_recibos = $posicion AND tipo = 'D'";
                    $resDet = mysqli_query($linkbd, $sqlDet);
                    while ($rowDet = mysqli_fetch_row($resDet)) {
                        
                        $_POST['codigos'][] = $rowDet[0];
                        $_POST['nombres'][] = $rowDet[1];
                        $_POST['valores'][] = $rowDet[4];
                        $_POST['ccs'][] = $rowDet[5];
                        $_POST['fuentes'][] = $rowDet[6];
                    }

					$_POST['retencionesAB'] = 0;
					$sqlDet = "SELECT codigo, nombre, tipo, porcentaje, valor, cc, fuente FROM teso_ingreso_bienes_servicios_det WHERE id_recibos = $posicion AND tipo LIKE 'RN'";
                    $resDet = mysqli_query($linkbd, $sqlDet);
                    while ($rowDet = mysqli_fetch_row($resDet)) {
						$sqlDetAB = "SELECT valor FROM teso_ingreso_bienes_servicios_det WHERE id_orden = '".$_POST['idrecaudo']."' AND id_retencion = '$rowDet[0]'";
						$resDetAB = mysqli_query($linkbd, $sqlDetAB);
						$rowDetAB = mysqli_fetch_row($resDetAB);
						if($rowDetAB[0] != ''){
							$_POST['retencionesAB'] = $_POST['retencionesAB'] + $rowDetAB[0];
						}
                        
                        $_POST['ddescuentos'][] = $rowDet[0];
                        $_POST['dndescuentos'][] = $rowDet[1];
                        $_POST['ddesvalores'][] = $rowDet[4];
                        $_POST['ccs2'][] = $rowDet[5];
                        $_POST['fuentes2'][] = $rowDet[6];
                    }

					$sqlDet = "SELECT codigo, nombre, tipo, porcentaje, valor, cc, fuente FROM teso_ingreso_bienes_servicios_det WHERE id_recibos = $posicion AND tipo LIKE 'RN'";
                    $resDet = mysqli_query($linkbd, $sqlDet);
                    while ($rowDet = mysqli_fetch_row($resDet)) {
                        
                        $_POST['ddescuentos'][] = $rowDet[0];
                        $_POST['dndescuentos'][] = $rowDet[1];
                        $_POST['ddesvalores'][] = $rowDet[4];
                        $_POST['ccs2'][] = $rowDet[5];
                        $_POST['fuentes2'][] = $rowDet[6];
                    }

					$sqld = "SELECT ingreso, valor, cc, fuente, iva FROM tesobienesservicios_det WHERE id_recaudo = '".$_POST['idrecaudo']."'";
					$resd = mysqli_query($linkbd,$sqld);
					while ($rowd = mysqli_fetch_row($resd)){
						$_POST['dcoding'][] = $rowd[0];
						$_POST['dncc'][] = $rowd[2];
						$_POST['dfuente'][] = $rowd[3];
						$_POST['dvalores'][] = $rowd[1];
						$_POST['dvalorestt'][] = $rowd[1] + $rowd[4];
						$_POST['dvaliva'][] = $rowd[4];
						$sqling = "SELECT * FROM tesoingresos_ventas WHERE codigo = '$rowd[0]' AND estado='S' ORDER BY codigo";
						$rowing = mysqli_fetch_row(mysqli_query($linkbd,$sqling));
						$_POST['dncoding'][] = $rowing[1];
					}
				}
				switch($_POST['tabgroup1']){
					case 1:	$check1 = 'checked';break;
					case 2:	$check2 = 'checked';break;
					case 3:	$check3 = 'checked';
				}
			?>
			<input type="hidden" name="retencionesAB" id="retencionesAB" value="<?php echo $_POST['retencionesAB']?>"/>
			<input type="hidden" name="vcambios" id="vcambios" value="<?php echo $_POST['vcambios']?>"/>
			<input type="hidden" name="encontro" value="<?php echo $_POST['encontro']?>"/>
			<input type="hidden" name="cobrorecibo" value="<?php echo $_POST['cobrorecibo']?>"/>
			<input type="hidden" name="vcobrorecibo" value="<?php echo $_POST['vcobrorecibo']?>"/>
			<input type="hidden" name="tcobrorecibo" value="<?php echo $_POST['tcobrorecibo']?>"/> 
			<input type="hidden" name="codcatastral" value="<?php echo $_POST['codcatastral']?>"/>
			<input type="hidden" name="nombreCuenta" value="<?php echo $_POST['nombreCuenta']?>"/>
			<input type="hidden" name="letras" value="<?php echo $_POST['letras']?>"/>

			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="2">Ingresos Bienes y Servicios</td>
					<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td style="width:80%;">
						<table>
							<tr>
								<td style="width:2.5cm" class="saludo1" >No Recibo:</td>
								<td style="width:15%">
									<input type="hidden" name="cuentacaja" value="<?php echo $_POST['cuentacaja']?>"/>
                                    <button type="button" class="btn btn-primary" onClick="prev()"><</button>
									<input type="text" name="idcomp" id="idcomp" value="<?php echo $_POST['idcomp']?>" style="text-align:center;width:35%;" onBlur="nuevoid()"/>
                                    <button type="button" class="btn btn-primary" onClick="next()">></button>
								</td>
                                <input type="hidden" name="minimo" value="<?php echo $_POST['minimo'] ?>">
								<input type="hidden" name="maximo" value="<?php echo $_POST['maximo'] ?>">
								<td style="width:2.5cm" class="saludo1">Fecha:</td>
								<td style="width:15%"><input name="fecha" type="text" value="<?php echo $_POST['fecha']?>" style="text-align:center;" readonly/></td>
								<td style="width:2.5cm" class="saludo1">Vigencia:</td>
								<td style="width:10%">
									<input type="text" id="vigencia" name="vigencia" style="width:30%; text-align:center;" value="<?php echo $_POST['vigencia']?>" readonly>     
								</td> 
							</tr>
							<tr>
								<td class="saludo1"> Recaudo:</td>
								<td>
                                    <input type="text" id="tiporec" name="tiporec" value="Bienes y Servicios" style="width:100%" onKeyUp="return tabular(event,this)" readonly>
                                </td>

								<td class="saludo1">Recaudado en:</td>
								
								<td>
									<select name="modorec" id="modorec" onKeyUp="return tabular(event,this)" style="width:100%;" onChange="validar()" >
										<option value="" >Seleccione...</option>
										<option value="caja" <?php if($_POST['modorec']=='caja') echo "SELECTED"; ?>>Caja</option>
										<option value="banco" <?php if($_POST['modorec']=='banco') echo "SELECTED"; ?>>Banco</option>
									</select>
								</td>
								<td class="saludo1">No Liquid:</td>
								<td style="width:22%;">
									<select name="idrecaudo" id="idrecaudo" onKeyUp="return tabular(event,this)" style="width:100%;" onChange="cambioliquidacion()">
										<option value="" >Seleccione...</option>
										<?php
											$sqlr = "SELECT id_recaudo, concepto FROM tesobienesservicios WHERE id_recaudo = '$_POST[idrecaudo]'";
											$resp = mysqli_query($linkbd,$sqlr);
											while ($row = mysqli_fetch_row($resp)){
												if($row[0]==$_POST['idrecaudo']){
													echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
												}else{
													echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
												}
											}
										?>
									</select>
								</td>
							</tr>
							<?php
								if ($_POST['modorec']=='banco'){
									echo "<tr>
										<td class='saludo1'>Cuenta :</td>
										<td>
											<input type='text' name='cb' id='cb' value='".$_POST['cb']."' style='width:80%;' readonly/>&nbsp;
										</td>
										<td colspan='4'>
												<input type='text' id='nbanco' name='nbanco' style='width:100%;' value='".$_POST['nbanco']."'  readonly>
										</td>
										<input type='hidden' name='banco' id='banco' value='".$_POST['banco']."'/>
										<input type='hidden' id='ter' name='ter' value='".$_POST['ter']."'/></td>
									</tr>";
								}
							?> 
							<tr>
								<td class="saludo1">Concepto:</td>
								<td colspan="5"><input name="concepto" style="width:100%" type="text" value="<?php echo $_POST['concepto'] ?>" readonly></td>
							</tr>
							<tr>
								<td class="saludo1">Valor:</td>
								<td><input type="text" id="valorecaudo" name="valorecaudo" value="<?php echo $_POST['valorecaudo']?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly ></td>
								<td  class="saludo1">Documento: </td>
								<td ><input name="tercero" type="text" value="<?php echo $_POST['tercero']?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly></td>
								<td class="saludo1">Contribuyente:</td>
								<td><input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero']?>" style="width:100%" onKeyUp="return tabular(event,this) "  readonly></td>
							</tr>
							<tr>
								<td class="saludo1">Retenciones:</td>
								<td><input type="text" id="total_retencion" name="total_retencion" value="<?php echo $_POST['total_retencion']?>" style="width:100%" readonly ></td>
								<td  class="saludo1">IVA: </td>
								<td ><input type="text" id="total_iva" name="total_iva" value="<?php echo $_POST['total_iva']?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly></td>
								<td class="saludo1">Total:</td>
								<td><input type="text" id="total_ingreso" name="total_ingreso" value="<?php echo $_POST['total_ingreso']?>" style="width:100%" onKeyUp="return tabular(event,this) "  readonly></td>
							</tr>
						</table>
						<input type="hidden" id="valorecaudo1" name="valorecaudo1" value="<?php echo $_POST['valorecaudo1']?>">
						<input type="hidden" id="total_retencion1" name="total_retencion1" value="<?php echo $_POST['total_retencion1']?>">
						<input type="hidden" id="total_iva1" name="total_iva1" value="<?php echo $_POST['total_iva1']?>">
						<input type="hidden" id="total_ingreso1" name="total_ingreso1" value="<?php echo $_POST['total_ingreso1']?>">
						<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct']?>" >
						<input type="hidden" name="oculto" id="oculto" value="1">
						<input type="hidden" value="<?php echo $_POST['trec']?>"  name="trec">
						<input type="hidden" value="0" name="agregadet">
					</td>
					<td colspan="2" style="width:20%; background:url(imagenes/siglasideal.png); background-repeat:no-repeat; background-position:left; background-size: 70% 100%;" >
					</td>  
				</tr>
			</table>
				<div class="tabs" style="height:38%; width:99.7%;" id="myDiv">
					<div class="tab" >
						<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1;?> >
						<label id="clabel" for="tab-1">Orden de pago</label>
						<div class="content" style="overflow:hidden;height:93%;">
							<table class='tablamv3' style="height:99%;">
								<thead>
									<tr>
										<th class="titulos" style="text-align:left;">Detalle Recaudo</th>
									</tr>
									<tr >
										<th class="titulosnew02" style="width: 5%;">Código</th>
										<th class="titulosnew02">Nombre</th>
										<th class="titulosnew02" style="width: 15%;">Valor</th>
										<th class="titulosnew02" style="width: 10%;">CC</th>
										<th class="titulosnew02" style="width: 15%;">Fuente</th>
									</tr>
								</thead>
								<tbody>
									<?php
										$_POST['totalc'] = 0;
										$iter='saludo1a';
										$iter2='saludo2';
										for ($x=0;$x<count($_POST['dcoding']);$x++){	
											echo "
											<input type='hidden' name='dcoding[]' value='".$_POST['dcoding'][$x]."'>
											<input type='hidden' name='dncoding[]' value='".$_POST['dncoding'][$x]."'>
											<input type='hidden' name='dncc[]' value='".$_POST['dncc'][$x]."'>
											<input type='hidden' name='dfuente[]' value='".$_POST['dfuente'][$x]."'>
											<input type='hidden' name='dvalores[]' value='".$_POST['dvalores'][$x]."'>
											<input type='hidden' name='dvalorestt[]' value='".$_POST['dvalorestt'][$x]."'>
											<input type='hidden' name='dvaliva[]' value='".$_POST['dvaliva'][$x]."'>
											<tr class='$iter'>
												<td style='width: 5%;text-align:center;''>".$_POST['dcoding'][$x]."</td>
												<td>".$_POST['dncoding'][$x]."</td>
												<td style='width: 10%;text-align:center;''>".$_POST['dncc'][$x]."</td>
												<td style='width: 15%;text-align:center;''>".$_POST['dfuente'][$x]."</td>
												<td style='width: 15%;text-align:right;'>".number_format($_POST['dvalorestt'][$x],2,".",",")."</td>
											</tr>";
											$_POST['totalc'] = $_POST['totalc'] + $_POST['dvalorestt'][$x];
											$_POST['totalcf'] = number_format($_POST['totalc'],2);
										}
										$resultado = convertir($_POST['totalc'],"PESOS");
										$_POST['letras'] = $resultado." PESOS M/CTE";
										echo "
										<input type='hidden' name='letras' value='".$_POST['letras']."'>
										<input type='hidden' name='totalcf' value='$_POST[totalcf]'>
										<input type='hidden' name='totalc' value='$_POST[totalc]'>
										<tr>
											<td></td>
											<td style='width: 15%;text-align:right;'>Total</td>
											<td style='width: 15%;text-align:right;'>".$_POST['totalcf']."</td>
										</tr>
										<tr class='$iter'>
											<td class='titulosnew02' style='width:10%'>Son:</td>
											<td class='titulosnew04' colspan='4' >".$_POST['letras']."</td>
										</tr>";
									?>
								</tbody>
							</table>
						</div>
					</div>
					<div class="tab" >
						<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2;?> >
						<label id="clabel" for="tab-2">Retenciones</label>
						<div class="content" style="overflow:hidden;height:93%;">
							<table class='tablamv3' style="height:99%;">
								<thead>
									<tr>
										<th class="titulos" style="text-align:left;">Detalle Recaudo</th>
									</tr>
									<tr >
										<th class="titulosnew02" style="width: 5%;">Código</th>
										<th class="titulosnew02">Nombre</th>
										<th class="titulosnew02" style="width: 15%;">Valor</th>
										<th class="titulosnew02" style="width: 10%;">CC</th>
										<th class="titulosnew02" style="width: 15%;">Fuente</th>
									</tr>
								</thead>
								<tbody>
									<?php
										$iter='saludo1a';
										$iter2='saludo2';
										
										for ($x=0;$x<count($_POST['ddescuentos']);$x++){	

											$total2 += $_POST['ddesvalores'][$x];
											echo "		
											<input type='hidden' name='ddescuentos[]' value='".$_POST['ddescuentos'][$x]."'>
											<input type='hidden' name='dndescuentos[]' value='".$_POST['dndescuentos'][$x]."'>
											<input type='hidden' name='ddesvalores[]' value='".$_POST['ddesvalores'][$x]."'>
											<input type='hidden' name='ccs2[]' value='".$_POST['ccs2'][$x]."'>
											<input type='hidden' name='fuentes2[]' value='".$_POST['fuentes2'][$x]."'>
											<tr class='$iter'>
												<td style='width: 5%;text-align:center;''>".$_POST['ddescuentos'][$x]."</td>
												<td>".$_POST['dndescuentos'][$x]."</td>
												<td style='width: 15%;text-align:center;'>".number_format($_POST['ddesvalores'][$x],2,".",",")."</td>
												<td style='width: 10%;text-align:center;''>".$_POST['ccs2'][$x]."</td>
												<td style='width: 15%;text-align:center;''>".$_POST['fuentes2'][$x]."</td>
											</tr>";
										}

										echo "
											<tr>
												<td style='width: 8%;text-align:right;'>Total</td>
												<td style='width: 15%;text-align:center;'>".number_format($total2,2,".",",")."</td>
											</tr>";
									?>
								</tbody>
							</table>
						</div>
					</div>
					<div class="tab" >
						<input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3;?> >
						<label id="clabel" for="tab-3">IVA</label>
						<div class="content" style="overflow:hidden;">
						<table class='tablamv'>
							<thead>
								<tr><th class="titulos" style="text-align:left;">IVA</th></tr>
								<tr>
									<th class="titulosnew02" >CONCEPTO</th>
									<th class="titulosnew02" style="width:20%" >VALOR</th>
								</tr>
							</thead>
							<tbody style="resize: vertical;">
								<?php
									$iter='saludo1a';
									$iter2='saludo2';
									$granvalortotal = 0;
									for ($x=0;$x<count($_POST['dcoding']);$x++){
										//IVA
										$sqlr = "SELECT concepto_iva FROM tesoingresos_ventas WHERE codigo = '".$_POST['dcoding'][$x]."'";
										$resp = mysqli_query($linkbd,$sqlr);
										$row = mysqli_fetch_row($resp);
										$codiva = $row[0];
										if($codiva != ''){
											$sqliva = "SELECT porcentaje, nombre FROM conceptoscontables WHERE modulo = '4' AND tipo = 'IG' AND codigo = '$codiva'";
											$resiva = mysqli_query($linkbd,$sqliva);
											$rowiva = mysqli_fetch_row($resiva);
											$porceniva = $rowiva[0];
											$valtotaliva = $_POST['dvaliva'][$x];
											$granvalortotal += $valtotaliva;
											if($valtotaliva > 0){
												echo "
												<input type='hidden' name='dcodiva[]' value='$codiva'>
												<input type='hidden' name='ddesiva[]' value='$rowiva[1]' >
												<input type='hidden' name='dporiva[]' value='$porceniva'>
												
												<tr class='$iter'>
													<td>$rowiva[1]</td>
													<td style='text-align:right;width:20%'>$".number_format($valtotaliva,2,".",",")."</td>
												</tr>";
												$aux = $iter;
												$iter = $iter2;
												$iter2 = $aux;
											}
										}
									}
									echo "
									<script>
										document.form2.total_iva1.value ='$granvalortotal';
										document.form2.total_iva.value ='$".number_format($granvalortotal,2,".",",")."';
										document.form2.total_ingreso1.value = Number(document.form2.valorecaudo1.value) - Number(document.form2.total_retencion1.value) + Number(document.form2.total_iva1.value);
										document.form2.total_ingreso.value = formatonumero(document.form2.total_ingreso1.value);
									</script>
									<tr class='$iter'>
										<td style='text-align:right;font-weight:bold;'>TOTAL:</td>
										<td style='text-align:right;font-weight:bold;width:20%'>$".number_format($granvalortotal,2,".",",")."</td>
									</tr>";
								?>
							</tbody>
						</table>
					</div>
					</div>
				</div>
                <?php
					if($_POST['oculto']=='2'){
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
						$fechaf = $fecha[3]."-".$fecha[2]."-".$fecha[1];
						$vigencia = $fecha[3];
						$numrecaudo = $_POST['idrecaudo'];

						if($_POST['modorec'] == 'banco'){
							/* $sqlban = "SELECT cuenta FROM tesobancosctas WHERE ncuentaban = '".$_POST['cb']."'";
							$resban = mysqli_query($linkbd,$sqlban);
							$rowban = mysqli_fetch_row($resban);
							$cuentabanco = $rowban[0]; */
							$cuentabanco = $_POST['cb'];
							$cuentacaja = '';
						}else{
							$cuentabanco = '';
							$cuentacaja = $_POST['cuentacaja'];
						}
						$numtercero = $_POST['tercero'];
						$nomconcepto = $_POST['concepto'];
						$valordet = $_POST['valorecaudo1'];
						$valrete = $_POST['total_retencion1'];
						$valiva = $_POST['total_iva1'];
						$neto_pagar = $_POST['total_ingreso1'];
						if($cuentabanco != ''){
							$cuentadeb = $cuentabanco;
						}else{
							$cuentadeb = $cuentacaja;
						}

						$codingreso = $_POST['idcomp'];

                        $sqlr = "DELETE FROM comprobante_cab WHERE numerotipo = '$codingreso' AND tipo_comp = '42'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "DELETE FROM comprobante_det WHERE id_comp='42 $codingreso'";
						mysqli_query($linkbd, $sqlr);

						$valorconta = 0;
						$sqlr="INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ($codingreso, 42, '$fechaf', '".strtoupper($nomconcepto)."', 0, 0, 0, 0, '1')";
						mysqli_query($linkbd,$sqlr);
						
						for ($x=0;$x<count($_POST['dcoding']);$x++){
							
							//$valdescuento = $_POST['total_retencion1'] - $_POST['tdescuentosn'];
							$valdescuento = isset($_POST['ddesvalores']) ? array_reduce($_POST['ddesvalores'], function($carry, $item) {
								return $carry + (is_numeric($item) ? (float)$item : 0);
							}, 0) : 0;
							$valorconta = $_POST['dvalores'][$x] - abs($valdescuento) + $_POST['retencionesAB'] - $_POST['retegeneral'];
							
							$sqlr="INSERT INTO comprobante_det (id_comp,cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('42 $codingreso', '$cuentadeb', '$numtercero', '".$_POST['dncc'][$x]."', 'Causación ".strtoupper($_POST['dncoding'][$x])."', '', '$valorconta', '0', '1', '$vigencia')";
							mysqli_query($linkbd,$sqlr);

							$sqlDetalle = "SELECT cuentapres, concepto FROM tesoingresos_ventas_det WHERE codigo = '".$_POST['dcoding'][$x]."'";
							$resDetalle = mysqli_query($linkbd, $sqlDetalle);
							$rowDetalle = mysqli_fetch_row($resDetalle);
							$vrconcepto = $rowDetalle[1];

							$sql1 = "SELECT cuenta FROM conceptoscontables_det WHERE modulo = '4' AND tipo = 'C' AND fechainicial < '$fechaf' AND cc='".$_POST['dncc'][$x]."' AND codigo = '$vrconcepto' AND cuenta != '' AND debito = 'S' ORDER BY fechainicial asc";
							$res1 = mysqli_query($linkbd,$sql1);
							$row1 = mysqli_fetch_row($res1);
							$cuentaiva = $row1[0];
									
							$sqlr="INSERT INTO comprobante_det (id_comp,cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('42 $codingreso', '$cuentaiva', '$numtercero', '".$_POST['dncc'][$x]."', 'Causación ".strtoupper($_POST['dncoding'][$x])."', '', '0', '$valorconta', '1', '$vigencia')";
							mysqli_query($linkbd,$sqlr);
						}

						for ($x=0;$x<count($_POST['dcodiva']);$x++){
							$valorcesiva = $_POST['dvaliva'][$x] - $_POST['reteiva'];
							$sqlr="INSERT INTO comprobante_det (id_comp,cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('42 $codingreso', '$cuentadeb', '$numtercero', '".$_POST['dncc'][0]."', 'Iva ".strtoupper($_POST['ddesiva'][$x])."', '', '$valorcesiva', '0', '1', '$vigencia')";
							mysqli_query($linkbd,$sqlr);

							$sqlr="INSERT INTO comprobante_det (id_comp,cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('42 $codingreso', '$cuentaiva', '$numtercero', '".$_POST['dncc'][0]."', 'IG ".strtoupper($_POST['dncoding'][$x])."', '', '0', '$valorcesiva', '1', '$vigencia')";
							mysqli_query($linkbd,$sqlr);
						}
						for ($x = 0; $x<count($_POST['ddescuentos']); $x++){
							//$sqlrt = "SELECT id_retencion FROM tesobienesservicios_retenciones WHERE id_orden = '".$_POST['idrecaudo']."' AND id_retencion = '".$_POST['ddestipo'][$x]."'";
							//$resrt = mysqli_query($linkbd,$sqlrt);
							//$rowrt = mysqli_fetch_row($resrt);
							//$verificareten = $rowrt [0];
							$verificareten = '';
							if($verificareten == ''){
								$sql1 = "SELECT cuenta FROM conceptoscontables_det WHERE modulo = '4' AND tipo = 'RI' AND fechainicial < '$fechaf' AND cc='".$_POST['dncc'][0]."' AND codigo = '".$_POST['ddescuentos'][$x]."' AND cuenta != '' AND debito = 'S' ORDER BY fechainicial asc";
								$res1 = mysqli_query($linkbd,$sql1);
								$row1 = mysqli_fetch_row($res1);
								$cuentaretencion = $row1[0];

								$sqlr="INSERT INTO comprobante_det (id_comp,cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('42 $codingreso', '$cuentaiva', '$numtercero', '".$_POST['dncc'][0]."', 'Retención ".strtoupper($_POST['dndescuentos'][$x])."', '', '0', '".$_POST['ddesvalores'][$x]."', '1', '$vigencia')";
								mysqli_query($linkbd,$sqlr);

								$sqlr="INSERT INTO comprobante_det (id_comp,cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('42 $codingreso', '$cuentaretencion', '$numtercero', '".$_POST['dncc'][0]."', 'Retención ".strtoupper($_POST['dncoding'][$x])."', '', '".$_POST['ddesvalores'][$x]."', '0', '1', '$vigencia')";
								mysqli_query($linkbd,$sqlr);
							}
						}
						echo"
						<script>
							Swal.fire({
								icon: 'success',
								title: 'Se ha guardo con Exito',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 3000
							}).then((response) => {
								
							});
						</script>";
					} 
				?>	
				<div id="bgventanamodal2">
					<div id="ventanamodal2">
						<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"> 
						</IFRAME>
					</div>
				</div>
			</div>
		</form>
	</body>
</html>