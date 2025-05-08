<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require "comun.inc";
	require "funciones.inc";

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	session_start();
    date_default_timezone_set("America/Bogota");
    $_POST['fechaini'] = isset($_POST['fechaini']) && $_POST['fechaini'] != "" ? $_POST['fechaini'] : date("Y")."/01/01";
    $_POST['fechafin'] = isset($_POST['fechafin']) && $_POST['fechafin'] != "" ? $_POST['fechafin'] : date("Y/m/d");
	$_POST['oculto2']=$_GET['oculto2'];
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
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="jquery-1.11.0.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <script>
			$(window).load(function () {
				$('#cargando').hide();
			});
			function crearexcel(){

			}
			function validar()
			{
				document.getElementById('oculto').value='3';
				document.form2.submit();
			}
            function direccionaComprobante(idCat,tipo_compro,num_compro)
			{
				window.open("cont-buscacomprobantes.php?idCat="+idCat+"&tipo_compro="+tipo_compro+"&num_compro="+num_compro);
			}
        </script>

	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>
		<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
			<img src="imagenes/loading.gif" style=" width: 80px; height: 80px"/>
		</div>
		<table>
			<tr><script>barra_imagenes("cont");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("cont");?></tr>
			<tr>
				<td colspan="3" class="cinta">
				<a class="mgbt"><img src="imagenes/add2.png"/></a>
				<a class="mgbt"><img src="imagenes/guardad.png"/></a>
				<a class="mgbt"><img src="imagenes/buscad.png"/></a>
				<a href="#" class="mgbt" onClick="mypop=window.open('cont-principal.php','',''); mypop.focus();"><img src="imagenes/nv.png" title="Nueva ventana"></a>
				<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a">
				<a href="cont-estadoComprobantesComparacion.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a></td>
			</tr>
		</table>
		<form name="form2" method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>">
			<input type="hidden" name="nn[]" id="nn[]" value="<?php echo $_POST['nn'] ?>" >
			<table width="100%" align="center"  class="inicio" >
                <tr>
                    <td class="titulos" colspan="9">:: Buscar .: CXP Contabilidad - CXP Tesoreria </td>
                    <td class="cerrar" style='width:7%' onClick="location.href='presu-principal.php'">Cerrar</td>
                    <input type="hidden" name="oculto" id="oculto" value="1">
                    <input type="hidden" name="iddeshff" id="iddeshff" value="<?php echo $_POST['iddeshff'];?>">
                </tr>
                <tr>
                    <td  class="saludo1" style="width:10%;">Fecha Inicial: </td>
					<td style="width:10%;">
						<input type="text" name="fechaini" value="<?php echo $_POST['fechaini']?>" onchange="" maxlength="10" onKeyUp="return tabular(event,this)"  id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="YYYY/MM/DD" style="height:30px;text-align:center;width:100%;" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" readonly/>
					</td>
                    <td  class="saludo1" style="width:10%;">Fecha Final: </td>
					<td style="width:10%;">
						<input type="text" name="fechafin" value="<?php echo $_POST['fechafin']?>" onchange=""  maxlength="10" onKeyUp="return tabular(event,this)"  id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" title="YYYY/MM/DD" style="height:30px;text-align:center;width:100%;" onDblClick="displayCalendarFor('fc_1198971546');" class="colordobleclik" readonly/>
					</td>
                    <td>
						<em class='botonflechaverde' onClick="validar()" style='float:rigth;'>Buscar</em>
					</td>
                </tr>
			</table>
			<?php
				$iter = 'saludo1b';
				$iter2 = 'saludo2b';
				$filas = 1;
				if($_POST['oculto']==3){
					echo "
					<div class='subpanta' style='width:100%; margin-top:0px; overflow-x:hidden;overflow-y:scroll' id='divdet'>
						<table class='inicio' align='center'>
							<tr>
							<td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
									</tr>
							<tr class='titulos ' style='text-align:center;'>
								<td></td>
								<td></td>
								<td></td>
								<td>Tesoreria</td>
								<td>Contabilidad</td>
								<td>Tesoreria</td>
								<td>Contabilidad</td>
							</tr>
							<tr class='titulos' style='text-align:center;'>
								<td id='col1' style='width:7%;'>Id Recaudo</td>
								<td id='col1' style='width:10%;'>Fecha</td>
								<td id='col2'>Concepto</td>
								<td id='col3' style='width:10%;'>Valor Total</td>
								<td id='col6' style='width:10%;'>Valor Total</td>
								<td id='col3' style='width:10%;'>Retenciones</td>
								<td id='col6' style='width:10%;'>Retenciones</td>
							</tr>
						</table>
					</div>";
					echo "<div class='subpantallac5' style='height:52%; width:99.6%; margin-top:0px; overflow-x:hidden' id='divdet'>
				<table class='inicio' align='center' id='valores' >
				<tbody>";
						$queryDate="";
						if(isset($_POST['fechafin']) and isset($_POST['fechaini'])){

							if(!empty($_POST['fechaini']) and !empty($_POST['fechafin'])){
								$fechaInicial = date('Y-m-d',strtotime($_POST['fechaini']));
								$fechaFinal = date('Y-m-d',strtotime($_POST['fechafin']));
								$queryDate = "AND fecha>='".$fechaInicial."' AND fecha<='".$fechaFinal."'";
							}
						}
                        $sqlr = "SELECT id_orden, estado, conceptorden, fecha, vigencia, valorretenciones FROM tesoordenpago WHERE tipo_mov = '201' $queryDate ";
						$resp = mysqli_query($linkbd, $sqlr);
                        $arreglo = Array();
                        $co = "zebra1";
						$co2 = "zebra2";
                        while ($row = mysqli_fetch_row($resp)){
                            $estilo = "";
                            $stado = "";
							$totdet = 0;
							$totdec = 0;
							$totcontabilidad = 0;
							$sqldet = "SELECT SUM(valor) FROM tesoordenpago_det WHERE id_orden = '$row[0]' AND tipo_mov = '201' and valor > '0'";
							$respdet = mysqli_query($linkbd, $sqldet);
							$rowdet = mysqli_fetch_row($respdet);
							$totdet = $rowdet[0];
							$sqlcuenta = "SELECT DISTINCT cuenta_cred, cuenta_deb FROM tesoordenpago_cuenta WHERE id_orden = '$row[0]'";
							$rescuenta = mysqli_query($linkbd, $sqlcuenta);
							while ($rowcuenta = mysqli_fetch_row($rescuenta)){
								$sqlcomp = "SELECT SUM(valdebito) FROM comprobante_det WHERE tipo_comp = '11' AND numerotipo = '$row[0]' AND cuenta = '$rowcuenta[1]'";
								$rescomp = mysqli_query($linkbd, $sqlcomp);
								$rowcomp = mysqli_fetch_row($rescomp);
								$totdec = $totdec + $rowcomp[0];
							}

							$sqlcomp = "SELECT SUM(valcredito) FROM comprobante_det WHERE tipo_comp = '11' AND numerotipo = '$row[0]' AND (cuenta LIKE '2%' OR cuenta LIKE '4%')";
							$rescomp = mysqli_query($linkbd, $sqlcomp);
							$rowcomp = mysqli_fetch_row($rescomp);
							$totcontabilidad = $totcontabilidad + $rowcomp[0];
							if($totcontabilidad > 0){
								$totcontabilidad = $totcontabilidad - $totdec ;
							}
							echo"<tr class='$co' ondblclick='direccionaComprobante($row2[5],$row2[3],$numerotipo)' style='text-transform:uppercase;cursor: hand; $estilo; $stado' >
										<td style='width:7%;' id='1'>$row[0]</td>
										<td style='width:10%;' id='2'>$row[3]</td>
										<td id='2'>$row[2]</td>
										<td style='text-align:right;width:10%;' id='3'>$".number_format(round($totdet),2,',','.')."</td>
										<td style='text-align:right;width:10%;' id='3'>$".number_format(round($totdec),2,',','.')."</td>
										<td  style='text-align:right;width:10%;' id='6'>$".number_format(round($row[5]),2,',','.')."</td>
										<td  style='text-align:right;width:10%;' id='6'>$".number_format(round($totcontabilidad),2,',','.')."</td>
									</tr>";
								$aux=$co;
								$co=$co2;
								$co2=$aux;



							/* if ($cont > '1'){
								
								
								$estadoconta = '';
								$codigoconta = 0;
								$numerotipo = 0;
								$cuent=array();
								while ($rowdet = mysqli_fetch_row($respdet))
								{
									$sqlrreg = "select regalias from pptocuentas where cuenta='$rowdet[0]' GROUP BY cuenta";
									$resprega = mysqli_query($linkbd, $sqlrreg);
									$rowrega = mysqli_fetch_row($resprega);
									if($rowrega[0] == 'S')
										$numvigencia="(vigencia='$row[4]' OR vigencia='".($row[4] - 1)."')";
									else
										$numvigencia="vigencia='$row[4]'";
									$sqlrcon="select codconcepago from pptocuentas where cuenta='$rowdet[0]' and $numvigencia";
									//echo "hola".$sqlrcon."<br>";
									$respcon = mysqli_query($linkbd, $sqlrcon);
									while($rowcon = mysqli_fetch_row($respcon))
									{
										$cuentas=concepto_cuentas($rowcon[0],'P',3,'01',$row[3]);
										$tam=count($cuentas);
										for($cta=0;$cta<$tam;$cta++)
										{
											if($cuentas[$cta][0]!='' && $rowdet[1]>'0')
											{
												$sql="select C.numerotipo,sum(C.valcredito),C.cuenta,C.tipo_comp,CB.estado from comprobante_det C, comprobante_cab CB where C.numerotipo='$row[0]' and C.tipo_comp='11' and C.numerotipo=CB.numerotipo and C.tipo_comp=CB.tipo_comp and C.cuenta='".$cuentas[$cta][0]."'";
												$rs=mysqli_query($linkbd, $sql);
												$rw=mysqli_fetch_row($rs);

												$cuent[]=$cuentas[$cta][0];
												if($cta=='0')
													$posi = $cta;
												else
													$posi = $cta-1;
												if ($cuentas[$cta][0]==$cuent[$posi])
												{
													$totcontabilidad = $rw[1];
												}

												else
												{
													$totcontabilidad += $rw[1];
												}

												$totdet += round($rowdet[1]);

												$estadoconta = $rw[4];
												$codigoconta = $rw[3];
												$numerotipo = $rw[0];

											}
										}
									}
								}

								$dif=round($totcontabilidad)-round($totdet);
								if($row[1]=='R'){
									$stado="color:red";
								}
								if ($dif!=0 && $row[1]!='R')
								{
									$estilo='background-color:yellow';
								}
								if ($estadoconta==1 && $row[1]=='R')
								{
									$estilo='background-color:red';
									$stado="color:black";
								}
								if($estadoconta=='1')
								{
									$estadoCont = 'S';
								}
								else
								{
									$estadoCont = 'N';
								}
								if ($row[1]!= $estadoCont)
								{
									$estilo='background-color:#9F33FF';
								}
								$sqlr1="SELECT * FROM tipo_comprobante WHERE codigo='$codigoconta'";
								$res2=mysqli_query($linkbd, $sqlr1);
								$row2=mysqli_fetch_row($res2);
								echo"<tr class='$co' ondblclick='direccionaComprobante($row2[5],$row2[3],$numerotipo)' style='text-transform:uppercase;cursor: hand; $estilo; $stado' >
										<td style='width:7%;' id='1'>$row[0]</td>
										<td style='width:10%;' id='2'>$row[3]</td>
										<td id='2'>$row[2]</td>
										<td style='text-align:right;width:10%;' id='3'>$".number_format(round($totdet),2,',','.')."</td>
										<td  style='text-align:right;width:10%;' id='6'>$".number_format(round($totcontabilidad),2,',','.')."</td>
										<td  style='text-align:right;width:10%;' id='7'>$".number_format($dif,2,',','.')."</td>
									</tr>";
								$aux=$co;
								$co=$co2;
								$co2=$aux;
								$filas++;
								$resultadoSuma=0.0;
							}
                            while($rowdet = mysqli_fetch_row($respdet))
                            {
								$sqlrreg = "select regalias from pptocuentas where cuenta='$rowdet[0]' GROUP BY cuenta";
								$resprega = mysqli_query($linkbd, $sqlrreg);
								$rowrega = mysqli_fetch_row($resprega);
								if($rowrega[0] == 'S')
									$numvigencia="(vigencia='$row[4]' OR vigencia='".($row[4] - 1)."')";
								else
									$numvigencia="vigencia='$row[4]'";
                                $sqlrcon="select codconcepago from pptocuentas where cuenta='$rowdet[0]' and $numvigencia";
                                //echo "hola".$sqlrcon."<br>";
                                $respcon = mysqli_query($linkbd, $sqlrcon);
                                while($rowcon = mysqli_fetch_row($respcon))
                                {
                                    $cuentas=concepto_cuentas($rowcon[0],'P',3,'01',$row[3]);
                                    $tam=count($cuentas);
                                    for($cta=0;$cta<$tam;$cta++)
                                    {
                                        if($cuentas[$cta][0]!='')
                                        {
                                            $sql="select C.numerotipo,C.valcredito,C.cuenta,C.tipo_comp,CB.estado from comprobante_det C, comprobante_cab CB where C.numerotipo='$row[0]' and C.tipo_comp='11' and C.numerotipo=CB.numerotipo and C.tipo_comp=CB.tipo_comp and C.cuenta='".$cuentas[$cta][0]."'";

                                            $rs=mysqli_query($linkbd, $sql);
                                            $rw=mysqli_fetch_row($rs);

                                            $dif=round($rowdet[1])-round($rw[1]);
                                            if($row[1]=='R'){
                                                $stado="color:red";
                                            }
                                            if ($dif!=0 && $row[1]!='R')
                                            {
                                                $estilo='background-color:yellow';
                                            }
                                            if ($rw[4]==1 && $row[1]=='R')
                                            {
                                                $estilo='background-color:red';
                                                $stado="color:black";
											}

											$sqlr1="SELECT * FROM tipo_comprobante WHERE codigo=$rw[3]";
                                            $res2=mysqli_query($linkbd, $sqlr1);
											$row2=mysqli_fetch_row($res2);
                                            echo"<tr class='$co' ondblclick='direccionaComprobante($row2[5],$row2[3],$rw[0])' style='text-transform:uppercase;cursor: hand; $estilo; $stado' >
                                                    <td style='width:7%;' id='1'>$row[0]</td>
                                                    <td style='width:7%;' id='2'>$row[3]</td>
                                                    <td style='width:32%;' id='2'>$row[2]</td>
                                                    <td style='text-align:right;width:3%;' id='3'>$".number_format(round($rowdet[1]),2,',','.')."</td>
                                                    <td  style='text-align:right;width:4.5%;' id='6'>$".number_format(round($rw[1]),2,',','.')."</td>
                                                    <td  style='text-align:right;width:4.5%;' id='7'>$".number_format($dif,2,',','.')."</td>

                                                </tr>";

                                            $aux=$co;
                                            $co=$co2;
                                            $co2=$aux;
                                            $filas++;
                                            $resultadoSuma=0.0;
                                        }
                                    }
                                }
                            } */
                        }
						echo "
							</table>
						</tbody>
					</div>";
}

					//FIN CODIGO PARA COMPARAR EL VALOR DEL EGRESO DE TESORERIA Y PRESUPUESTO

                ?>

        </form>
        <script type="text/javascript">
        	jQuery(function($){
        		if(jQuery){
        				$('#valores tbody tr:first-child td').each(function(index, el) {
        					if($(this).attr('id')=='1'){

        						$('#col1').css('width',$(this).css('width'));
        					}
        					if($(this).attr('id')=='2'){

        						$('#col2').css('width',$(this).css('width'));
        					}
        					if($(this).attr('id')=='3'){

        						$('#col3').css('width',$(this).css('width'));
        					}

        					if($(this).attr('id')=='6'){

        						$('#col6').css('width',$(this).css('width'));
        					}
        					if($(this).attr('id')=='7'){

        						$('#col7').css('width',$(this).css('width'));
        					}


        				});
        				$(window).resize(function() {
						   location.reload();
						});
        			}

        	});
        </script>
</body>
</html>
