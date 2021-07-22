<?php
    ini_set('max_execution_time',3600);
	require "comun.inc";
    require "funciones.inc"; 
    $linkbd = conectar_v7();
	session_start();
	cargarcodigopag(@$_GET['codpag'], @$_SESSION['nivel']);
	header("Cache-control: private"); // Arregla IE 6 
    date_default_timezone_set("America/Bogota");

    $maxVersion = ultimaVersionGastosCCPET();
?>

<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es"> 
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Ideal - Presupuesto</title>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
        <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/programas.js"></script>
        <script type="text/javascript" src="css/funciones.js"></script>
        <script type="text/javascript" src="jquery-1.11.0.min.js"></script> 
        <script type="text/javascript" src="JQuery/jquery-1.12.0.min.js"></script> 
        <script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<link rel="stylesheet" href="bootstrap/css/bootstrap.css">
        <link rel="stylesheet" href="bootstrap/css/estilos.css">
		<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">

        <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
        <script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>
        <?php titlepag();?> 

        <script>

            $(window).load(function () { $('#cargando').hide();});

            function excell()
            {
                document.form2.action="ccp-ejecuciongastosexcel.php";
                document.form2.target="_BLANK";
                document.form2.submit(); 
                document.form2.action="";
                document.form2.target="";
            }
            function excell1()
            {
                document.form2.action="ccp-ejecuciongastosexcel1.php";
                document.form2.target="_BLANK";
                document.form2.submit(); 
                document.form2.action="";
                document.form2.target="";
            }
            function validar()
            {
                document.form2.submit();
            }

            function generarEjecucion()
            {
                document.form2.oculto.value = '3';
                document.form2.submit();
            }
        </script>
    </head>
    <body>
        <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>
        <table>
            <tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>	 
            <tr><?php menu_desplegable("ccpet");?></tr>
        	<tr>
          		<td colspan="3" class="cinta">
					<a><img src="imagenes/add.png" title="Nuevo" onClick="location.href='#'" class="mgbt"/></a>
					<a class="mgbt"><img src="imagenes/guardad.png"/></a>
					<a><img src="imagenes/busca.png" title="Buscar"  onClick="location.href='#'" class="mgbt"/></a>
					<a href="#" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva Ventana"></a>
                    <img src="imagenes/excel.png" title="Excel" onClick='excell()' class="mgbt"/>
                    <img src="imagenes/excel.png" title="Excel Acumulado" onClick='excell1()' class="mgbt"/>
					<img src="imagenes/iratras.png" title="Atr&aacute;s" onClick="location.href='ccp-ejecucionpresupuestal.php'" class="mgbt"/>
				</td>
        	</tr>
		</table>
        <div class="row" style="margin: 5px 4px 0px">
            <div class="col-12">
                <form name="form2" method="post">
                    <div class="loading" id="divcarga"><span>Cargando...</span></div>
                    <input type="hidden" name="oculto" value="<?php echo $_POST['oculto'] ?>">

                <div class="row" style="border-radius:2px; background-color: #E1E2E2; ">

                    <div class="col-md-1" style="display: grid; align-content:center;">
                        <label for="" style="margin-bottom: 0; font-weight: bold">Fecha ini: </label>
                    </div>
                    <div class="col-2 container--crear__datos container row">
                        <div class="col-9">
                            <input type="text" name="fecha" value="<?php echo @$_POST['fecha']; ?>" class="form-control imput--fecha" aria-describedby="basic-addon1" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"  id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" style = "margin-top:5px;">
                        </div>
                        <div class="col-2">
                            <a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario">
                            <img src="imagenes/calendario04.png" style="width:30px; padding-top:5px;padding-left: -5px;"/></a>
                        </div>
                    </div>
                    
                    <div class="col-md-1" style="display: grid; align-content:center;">
                        <label for="" style="margin-bottom: 0; font-weight: bold">Fecha fin: </label>
                    </div>
                    <div class="col-2 container--crear__datos container row">
                        <div class="col-9">
                            <input type="text" name="fechafin" value="<?php echo @$_POST['fechafin']; ?>" class="form-control imput--fecha" aria-describedby="basic-addon1" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"  id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" style = "margin-top:5px;">
                        </div>
                        <div class="col-2">
                            <a href="#" onClick="displayCalendarFor('fc_1198971546');" title="Calendario">
                            <img src="imagenes/calendario04.png" style="width:30px; padding-top:5px;padding-left: -5px;"/></a>
                        </div>
                    </div>


                    <div class="col-md-1" style="display: grid; align-content:center;">
                        <label for="" style="margin-bottom: 0; font-weight: bold">Unidad: </label>
                    </div>
                    <div class="col-md-1" style="padding: 4px">
                        <select name="unidadEjecutora" id="unidadEjecutora" style="width:85%;" class="form-control select" onChange="validar()" onKeyUp="return tabular(event,this)">
                            <option value=''>Todos</option>
				            <?php
                                $sqlr = "select *from pptouniejecu where estado='S'";
                                $res = mysqli_query($linkbd, $sqlr);
                                while ($row = mysqli_fetch_row($res))
                                {
                                    echo "<option value=$row[0] ";
                                    $i=$row[0];
                                    if($i==$_POST['unidadEjecutora'])
                                    {
                                        echo "SELECTED";
                                    }
                                    echo ">".$row[0]." - ".$row[1]."</option>";	 	 
                                }
				            ?>
			            </select>
                    </div>
                    <div class="col-md-2" style="display: grid; align-content:center;">
                        <label for="" style="margin-bottom: 0; font-weight: bold">Medio de pago: </label>
                    </div>
                    <div class="col-md-1" style="padding: 4px">
                        <select name="medioDePago" id="medioDePago" style="width:85%;" class="form-control select" onChange="validar()" onKeyUp="return tabular(event,this)">
                            <option value=''>Todos</option>
                            <option value='CSF' <?php if($_POST['medioDePago']=='CSF') echo "SELECTED"; ?>>CSF</option>
                            <option value='SSF' <?php if($_POST['medioDePago']=='SSF') echo "SELECTED"; ?>>SSF</option>
			            </select>
                    </div>

                    <div class="col-md-1" style="display: grid; align-content:center;">
                        <button type="button" class="btn btn-primary" name="Generar" id="Generar" onClick="generarEjecucion()">
                        Generar
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="subpantalla" style="height:450px; width:99.6%; padding:10px !important; background-color: white;">
            <table v-if="show_table_search" class="table table-hover">
                <thead >
                    <tr style="font-size: 90%; background-color: #2ECCFA; ">
                        <th style="border-radius: 5px 0px 0px 0px !important;">Detalle</th>
                        <th>C&oacute;digo</th>
                        <th>Nombre</th>
                        <th>Inicial</th>
                        <th>Adici&oacute;n</th>
                        <th>Reducci&oacute;n</th>
                        <th>Credito</th>
                        <th>Contracredito</th>
                        <th>Definitivo</th>
                        <th>Disponibilidad</th>
                        <th>Compromiso</th>
                        <th>Obligacion</th>
                        <th>Pago</th>
                        <th style="border-radius: 0px 5px 0px 0px !important;">Saldo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php

                        if($_POST['oculto']==""){echo"<script>document.getElementById('divcarga').style.display='none';</script>";}

                        if($_POST['oculto'] == '3')
                        {
                            $crit2 = '';
                            $vigencia = '';
                            $critinv2 = '';

                            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
					        $fechaIni=''.$fecha[3].'-'.$fecha[2].'-'.$fecha[1].'';

                            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'],$fechaf);
					        $fechaFin=''.$fechaf[3].'-'.$fechaf[2].'-'.$fechaf[1].'';

                            $vigencia = $fecha[3];

                            $sql = "SELECT codigo, nombre, tipo FROM cuentasccpet WHERE municipio=1 AND version='$maxVersion' ORDER BY id ASC";
                            $res = mysqli_query($linkbd, $sql);
                            $i = 0;
                
                            while($row = mysqli_fetch_row($res))
                            {
                                $valorTotal = 0;
                                $valorCxp = 0;
                                $valorEgreso = 0;
                                $rubro = '';
                                $negrilla = 'font-weight: normal;';
                                $rubro = $row[0];

                                if($row[2] == 'A')
                                {
                                    $rubro = $row[0].'%';
                                    $negrilla = 'font-weight: bold;';
                                }

                                if($_POST['unidadEjecutora'] == '')
                                {
                                    $_POST['unidadEjecutora'] = '%';
                                }

                                $arregloGastos = reporteGastosCcpet($rubro, $_POST['unidadEjecutora'], $_POST['medioDePago'], $vigencia, $fechaIni, $fechaFin);

                                if($arregloGastos[0] > 0 || $arregloGastos[1] > 0 || $arregloGastos[3] > 0)
                                {
                                    $nombreCuenta = buscaNombreCuentaCCPET($row[0]);
                                    $cuentas[$row[0]]["numCuenta"]=$row[0];
                                    $cuentas[$row[0]]["nomCuenta"]="$nombreCuenta";
                                    $cuentas[$row[0]]["tipo"]=$row[2];
                                    $cuentas[$row[0]]["presuInicial"]=$arregloGastos[0];
                                    $cuentas[$row[0]]["adicion"]=$arregloGastos[1];
                                    $cuentas[$row[0]]["reduccion"]=$arregloGastos[2];
                                    $cuentas[$row[0]]["credito"]=$arregloGastos[3];
                                    $cuentas[$row[0]]["conCredito"]=$arregloGastos[4];
                                    $cuentas[$row[0]]["presuDefinitivo"]=$arregloGastos[5];
                                    $cuentas[$row[0]]["cdp"]=$arregloGastos[6];
                                    $cuentas[$row[0]]["rp"]=$arregloGastos[7];
                                    $cuentas[$row[0]]["cxp"]=$arregloGastos[8];
                                    $cuentas[$row[0]]["egreso"]=$arregloGastos[9];
                                    $cuentas[$row[0]]["saldo"]=$arregloGastos[10];
                                }
                                
                            }

                            $i = 0;

                            foreach ($cuentas as $key => $value) 
					        {
                                $numeroCuenta=$cuentas[$key]['numCuenta'];
                                $nombreCuenta=$cuentas[$key]['nomCuenta'];
                                $tipo=$cuentas[$key]['tipo'];
                                $presupuestoInicial=$cuentas[$key]['presuInicial'];
                                $adicion=$cuentas[$key]['adicion'];
                                $reduccion=$cuentas[$key]['reduccion'];
                                $credito=$cuentas[$key]['credito'];
                                $contracredito=$cuentas[$key]['conCredito'];
                                $presupuestoDefinitivo=$cuentas[$key]['presuDefinitivo'];
                                $cdp=$cuentas[$key]['cdp'];
                                $rp=$cuentas[$key]['rp'];
                                $cxp=$cuentas[$key]['cxp'];
                                $egreso=$cuentas[$key]['egreso'];
                                $saldo=$cuentas[$key]['saldo']; 
                                 $style='';
                                if(round($saldo,0)<0 || round($rp,0)>round($cdp,0) || round($egreso,0)>round($cxp,0) || round($cxp,0)>round($rp,0))
                                {$style='background: yellow';} 
                                $negrilla = 'font-weight: normal;';
                                if($tipo == 'A')
                                {
                                    $negrilla = 'font-weight: bold;';
                                }
                                if($_POST['unidadEjecutora'] == '%')
                                {
                                    $_POST['unidadEjecutora'] = '';
                                }

                                $compromisoEnEjecucion = $rp - $cxp;
                                $cuentasPorPagar = $cxp - $egreso;


                                echo "
                                <tr style='$negrilla font-size: 90%; $style'>
                                    <td style='padding-left: 40px; padding-top: 15px'>";
                                        if($tipo == 'C'){
                                            echo "<a onClick='verDetalleGastos($i, \"$numeroCuenta\",\"$_POST[unidadEjecutora]\",\"$_POST[medioDePago]\",\"$vigencia\",\"\",\"$fechaIni\",\"$fechaFin\")' style='cursor:pointer;'>
                                            <img id='img".$i."' style='width: 15px;' src='imagenes/plus.gif'>
                                            </a> 
                                            ";
                                        }
                                    echo "
                                    </td>
                                    <td>$numeroCuenta</td>
                                    <td>$nombreCuenta</td>
                                    <td style='width:300px% !important;'>".number_format($presupuestoInicial, 2, ',', '.')."</td>
                                    <td style='width:300px% !important;'>".number_format($adicion, 2, ',', '.')."</td>
                                    <td style='width:300px% !important;'>".number_format($reduccion, 2, ',', '.')."</td>
                                    <td style='width:300px% !important;'>".number_format($credito, 2, ',', '.')."</td>
                                    <td style='width:300px% !important;'>".number_format($contracredito, 2, ',', '.')."</td>
                                    <td style='width:300px% !important;'>".number_format($presupuestoDefinitivo, 2, ',', '.')."</td>
                                    <td style='width:300px% !important;'>".number_format($cdp, 2, ',', '.')."</td>
                                    <td style='width:300px% !important;'>".number_format($rp, 2, ',', '.')."</td>
                                    <td style='width:300px% !important;'>".number_format($cxp, 2, ',', '.')."</td>
                                    <td style='width:300px% !important;'>".number_format($egreso, 2, ',', '.')."</td>
                                    <td style='width:300px% !important;'>".number_format($saldo, 2, ',', '.')."</td>
                                    
                                </tr>
                                <input type='hidden' name='codigo[]' value='$numeroCuenta'>
                                <input type='hidden' name='nombre[]' value='$nombreCuenta'>
                                <input type='hidden' name='tipo[]' value='$tipo'>
                                <input type='hidden' name='presupuestoInicial[]' value='$presupuestoInicial'>
                                <input type='hidden' name='adicion[]' value='$adicion'>
                                <input type='hidden' name='reduccion[]' value='$reduccion'>
                                <input type='hidden' name='credito[]' value='$credito'>
                                <input type='hidden' name='contracredito[]' value='$contracredito'>
                                <input type='hidden' name='presupuestoDefinitivo[]' value='$presupuestoDefinitivo'>
                                <input type='hidden' name='cdp[]' value='$cdp'>
                                <input type='hidden' name='rp[]' value='$rp'>
                                <input type='hidden' name='cxp[]' value='$cxp'>
                                <input type='hidden' name='egreso[]' value='$egreso'>
                                <input type='hidden' name='saldo[]' value='$saldo'>
                                <input type='hidden' name='compromisoEnEjecucion[]' value='$compromisoEnEjecucion'>
                                <input type='hidden' name='cuentasPorPagar[]' value='$cuentasPorPagar'>
                                
                                <tr cellspacing='0' cellpadding='0' style = ''>
                                    <td align='center' style='padding: 0px !important; border: 0px'></td>
                                    <td colspan='13' align='right' style='padding: 0px !important; border: 0px'>
                                        <div id='detalle".$i."' style='display:none;'></div>
                                    </td>
                                </tr>";

                                $i++;
                            }

                            echo"<script>document.getElementById('divcarga').style.display='none';</script>";
                            /* $crit2 = "AND vigencia = '$vigencia'";

                            $critinv2 = "AND CPY.vigencia = '$vigencia'";

                            $crit = '';
                            if($_POST['unidadEjecutora'] != ''){
                                $crit = "AND unidad = '$_POST[unidadEjecutora]'";
                            }
                            //echo $_POST['unidadEjecutora']."hola";
                            $crit1 = '';
                            if($_POST['medioDePago'] != ''){
                                $crit1 = "AND medioPago = '$_POST[medioDePago]'";
                            }

                            $critinv = '';
                            if($_POST['unidadEjecutora'] != ''){
                                $critinv = "AND CPY.idunidadej = '$_POST[unidadEjecutora]'";
                            }
                            //echo $_POST['unidadEjecutora']."hola";
                            $critinv1 = '';
                            $critinv_CDP = '';
                            $critinv_CXP = '';
                            if($_POST['medioDePago'] != ''){
                                $critinv1 = "AND CPP.medio_pago = '$_POST[medioDePago]'";
                                $critinv_CDP = "AND D.medio_pago = '$_POST[medioDePago]'";
                                $critinv_CXP = "AND TD.medio_pago = '$_POST[medioDePago]'";
                            }
                            
                            $sql = "SELECT codigo, nombre, tipo FROM cuentasccpet WHERE municipio=1 AND version='$maxVersion'";
                            $res = mysqli_query($linkbd, $sql);
                            $i = 0;
                            
                            
                            while($row = mysqli_fetch_row($res))
                            {
                                $valorTotal = 0;
                                $valorCxp = 0;
                                $valorEgreso = 0;
                                $negrilla = 'font-weight: normal;';
                                if($row[2] == 'A')
                                {
                                    $negrilla = 'font-weight: bold;';
                                }

                                $sqlrCdp = "SELECT sum(D.valor) FROM ccpetcdp AS C, ccpetcdp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta LIKE '$row[0]%' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201'  $critinv_CDP";
                                $res_cdp = mysqli_query($linkbd, $sqlrCdp);
                                $row_cdp = mysqli_fetch_row($res_cdp);

                                $sqlr_rp = "SELECT sum(D.valor) FROM ccpetrp AS C, ccpetrp_detalle AS D WHERE C.consvigencia = D.consvigencia AND C.vigencia = D.vigencia AND D.cuenta LIKE '$row[0]%' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.tipo_mov = '201' $critinv_CDP";
                                $res_rp = mysqli_query($linkbd, $sqlr_rp);
                                $row_rp = mysqli_fetch_row($res_rp);

                                $sqlr_cxp = "SELECT sum(D.valor) FROM tesoordenpago AS C, tesoordenpago_det AS D WHERE C.id_orden =  D.id_orden AND D.cuentap LIKE '$row[0]%' AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(C.estado='N' OR C.estado='R') AND  C.tipo_mov = '201' $critinv_CDP";
                                $res_cxp = mysqli_query($linkbd, $sqlr_cxp);
                                $row_cxp = mysqli_fetch_row($res_cxp);

                                $sqlr_cxp_nom = "SELECT sum(D.valor) FROM humnomina AS C, humnom_presupuestal AS D WHERE C.id_nom = D.id_nom AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND D.cuenta LIKE '$row[0]%' AND C.estado!='N'";//echo $sqlr_cxp_nom."<br>";
                                $res_cxp_nom = mysqli_query($linkbd, $sqlr_cxp_nom);
                                $row_cxp_nom = mysqli_fetch_row($res_cxp_nom);

                                $valorCxp = $row_cxp[0] + $row_cxp_nom[0];

                                $sqlr_egreso = "SELECT sum(TD.valor) FROM tesoordenpago T, tesoordenpago_det TD, tesoegresos TE WHERE TE.id_orden=T.id_orden AND T.id_orden=TD.id_orden AND TD.cuentap like '$row[0]%' AND T.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND  NOT(TE.estado='N' OR TE.estado='R') AND TD.valor >0 AND TE.tipo_mov='201' $critinv_CXP";
                                $res_egreso = mysqli_query($linkbd, $sqlr_egreso);
                                $row_egreso = mysqli_fetch_row($res_egreso);

                                $sqlr_egreso_nom = "SELECT sum(D.valordevengado) FROM tesoegresosnomina AS C, tesoegresosnomina_det AS D WHERE C.id_egreso = D.id_egreso AND C.fecha BETWEEN '$fechaIni' AND '$fechaFin' AND NOT(D.tipo='SE' OR D.tipo='PE' OR D.tipo='DS' OR D.tipo='RE') AND D.cuentap LIKE '$row[0]%'";
                                $res_egreso_nom = mysqli_query($linkbd, $sqlr_egreso_nom);
                                $row_egreso_nom = mysqli_fetch_row($res_egreso_nom);

                                $valorEgreso = $row_egreso[0] + $row_egreso_nom[0];

                                $sql_cuenta = "SELECT sum(valor_total) FROM ccpetinicialgastos WHERE cuenta LIKE '$row[0]%' $crit $crit1 $crit2";//echo $sql_cuenta."<br>";
                                $res_cuenta = mysqli_query($linkbd, $sql_cuenta);
                                $row_cuneta = mysqli_fetch_row($res_cuenta);
                                $definitivo = 0;
                                $adicion = 0;
                                $reduccion = 0;
                                $credito = 0;
                                $contracredito = 0;
                                $saldo = 0;
                                $definitivo = $row_cuneta[0] + $adicion - $reduccion + $credito - $contracredito;
                                $saldo = $definitivo - $row_cdp[0];


                                if($row_cuneta[0] > 0 && strlen($row[0])>3){
                                
                                    echo "
                                        <tr style='$negrilla font-size: 90%'>
                                            <td style='padding-left: 40px; padding-top: 15px'>";
                                                if($row[2] == 'C'){
                                                    echo "<a onClick='verDetalleGastos($i, \"$row[0]\",\"$_POST[unidadEjecutora]\",\"$_POST[medioDePago]\",\"$vigencia\",\"\",\"$fechaIni\",\"$fechaFin\")' style='cursor:pointer;'>
                                                    <img id='img".$i."' style='width: 15px;' src='imagenes/plus.gif'>
                                                    </a> 
                                                    ";
                                                }
                                            echo "
                                            </td>
                                            <td>$row[0]</td>
                                            <td>$row[1]</td>
                                            <td style='width:300px% !important;'>".number_format($row_cuneta[0], 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format($definitivo, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $row_cdp[0], 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $row_rp[0], 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $valorCxp, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $valorEgreso, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $saldo, 2, ',', '.')."</td>
                                        </tr>
                                        <input type='hidden' name='codigo[]' value='$row[0]'>
                                        <input type='hidden' name='idproyecto[]' value=''>
                                        <input type='hidden' name='unidad[]' value=''>
                                        <input type='hidden' name='nombre[]' value='$row[1]'>
                                        <input type='hidden' name='valor[]' value='$row_cuneta[0]'>
                                        <input type='hidden' name='valorCdp[]' value='$row_cdp[0]'>
                                        <input type='hidden' name='valorRp[]' value='$row_rp[0]'>
                                        <input type='hidden' name='valorCxp[]' value='$valorCxp'>
                                        <input type='hidden' name='row_egreso[]' value='$valorEgreso'>
                                        <input type='hidden' name='tipo[]' value='$row[2]'>
                                        <tr cellspacing='0' cellpadding='0' style = ''>
                                            <td align='center' style='padding: 0px !important; border: 0px'></td>
                                            <td colspan='13' align='right' style='padding: 0px !important; border: 0px'>
                                                <div id='detalle".$i."' style='display:none;'></div>
                                            </td>
                                        </tr>";

                                        $i++;
                                }else if($row_cuneta[0] > 0){
                                    $valorTotal = $row_cuneta[0];
                                    $definitivo = $row_cuneta[0];
                                    $saldo = $definitivo - $row_cdp[0];
                                }
                                $valorCuenta = 0;
                                if($_POST['medioDePago'] == 'SSF'){
                                    $sql_cuenta = "SELECT sum(CPP.valorssf), CPY.id, CPY.idunidadej FROM ccpproyectospresupuesto CPY, ccpproyectospresupuesto_presupuesto CPP WHERE CPP.rubro like '$row[0]%' AND CPY.id = CPP.codproyecto $critinv $critinv1 $critinv2";
                                    $res_cuenta = mysqli_query($linkbd, $sql_cuenta);//echo "$sql_cuenta <br>";
                                    $row_cuneta = mysqli_fetch_row($res_cuenta);
                                    $valor_cuenta = $row_cuneta[0];
                                }else if($_POST['medioDePago'] == 'CSF'){
                                    $sql_cuenta = "SELECT sum(CPP.valorcsf), CPY.id, CPY.idunidadej FROM ccpproyectospresupuesto CPY, ccpproyectospresupuesto_presupuesto CPP WHERE CPP.rubro like '$row[0]%' AND CPY.id = CPP.codproyecto $critinv $critinv1 $critinv2";
                                    $res_cuenta = mysqli_query($linkbd, $sql_cuenta);//echo "$sql_cuenta <br>";
                                    $row_cuneta = mysqli_fetch_row($res_cuenta);
                                    $valor_cuenta = $row_cuneta[0];
                                }else{
                                    $sql_cuenta = "SELECT sum(CPP.valorcsf), CPY.id, CPY.idunidadej, sum(CPP.valorssf) FROM ccpproyectospresupuesto CPY, ccpproyectospresupuesto_presupuesto CPP WHERE CPP.rubro like '$row[0]%' AND CPY.id = CPP.codproyecto $critinv $critinv1 $critinv2";
                                    $res_cuenta = mysqli_query($linkbd, $sql_cuenta);//echo "$sql_cuenta <br>";
                                    $row_cuneta = mysqli_fetch_row($res_cuenta);
                                    $valor_cuenta = $row_cuneta[0] + $row_cuneta[3];
                                    
                                }

                                

                                if($valor_cuenta > 0  && strlen($row[0])>3){
                                    $definitivo = $valor_cuenta;
                                    
                                    $saldo = $definitivo - $row_cdp[0];
                                    echo "
                                        <tr style='$negrilla font-size: 90%'>
                                            <td style='padding-left: 40px; padding-top: 15px'>";
                                                if($row[2] == 'C'){
                                                    echo "<a onClick='verDetalleGastos($i, \"$row[0]\",\"$row_cuneta[2]\",\"$_POST[medioDePago]\",\"$vigencia\",\"$row_cuneta[1]\",'\"$fechaIni\"','\"$fechaFin\"')' style='cursor:pointer;'>
                                                    <img id='img".$i."' style='width: 15px;' src='imagenes/plus.gif'>
                                                    </a> 
                                                    ";
                                                }
                                            echo "
                                            </td>
                                            <td>$row[0]</td>
                                            <td style='width:500% !important;'>$row[1]</td>
                                            <td style='width:300px% !important;'>".number_format($valor_cuenta, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format($definitivo, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $row_cdp[0], 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $row_rp[0], 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $valorCxp, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $valorEgreso, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $saldo, 2, ',', '.')."</td>
                                        </tr>
                                        <input type='hidden' name='codigo[]' value='$row[0]'>
                                        <input type='hidden' name='idproyecto[]' value='$row_cuneta[1]'>
                                        <input type='hidden' name='unidad[]' value='$row_cuneta[2]'>
                                        <input type='hidden' name='nombre[]' value='$row[1]'>
                                        <input type='hidden' name='valor[]' value='$valor_cuenta'>
                                        <input type='hidden' name='tipo[]' value='$row[2]'>
                                        <input type='hidden' name='valorCdp[]' value='$row_cdp[0]'>
                                        <input type='hidden' name='valorRp[]' value='$row_rp[0]'>
                                        <input type='hidden' name='valorCxp[]' value='$valorCxp'>
                                        <input type='hidden' name='row_egreso[]' value='$valorEgreso'>
                                        <tr cellspacing='0' cellpadding='0' style = ''>
                                            <td align='center' style='padding: 0px !important; border: 0px'></td>
                                            <td colspan='13' align='right' style='padding: 0px !important; border: 0px'>
                                                <div id='detalle".$i."' style='display:none;'></div>
                                            </td>
                                        </tr>";

                                        $i++;
                                }else if($valor_cuenta > 0){
                                    //echo $row[0]." - ".$valorTotal."<br>"; 
                                    $valorTotal += $valor_cuenta;
                                    $definitivo += $valor_cuenta;
                                    $saldo = $definitivo - $row_cdp[0];
                                    echo "
                                        <tr style='$negrilla font-size: 90%'>
                                            <td style='padding-left: 40px; padding-top: 15px'>";
                                                if($row[2] == 'C'){
                                                    echo "<a onClick='verDetalleGastos($i, \"$row[0]\",\"$row_cuneta[2]\",\"$_POST[medioDePago]\",\"$vigencia\",\"$row_cuneta[1]\",\"$fechaIni\",\"$fechaFin\")' style='cursor:pointer;'>
                                                    <img id='img".$i."' style='width: 15px;' src='imagenes/plus.gif'>
                                                    </a> 
                                                    ";
                                                }
                                    echo "
                                            <td>$row[0]</td>
                                            <td>$row[1]</td>
                                            <td style='width:300px% !important;'>".number_format($valorTotal, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format($definitivo, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $row_cdp[0], 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $row_rp[0], 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $valorCxp, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $valorEgreso, 2, ',', '.')."</td>
                                            <td style='width:300px% !important;'>".number_format( $saldo, 2, ',', '.')."</td>
                                            <input type='hidden' name='codigo[]' value='$row[0]'>
                                            <input type='hidden' name='idproyecto[]' value='$row_cuneta[1]'>
                                            <input type='hidden' name='unidad[]' value='$row_cuneta[2]'>
                                            <input type='hidden' name='nombre[]' value='$row[1]'>
                                            <input type='hidden' name='valor[]' value='$valorTotal'>
                                            <input type='hidden' name='valorCdp[]' value='$row_cdp[0]'>
                                            <input type='hidden' name='valorRp[]' value='$row_rp[0]'>
                                            <input type='hidden' name='valorCxp[]' value='$valorCxp'>
                                            <input type='hidden' name='row_egreso[]' value='$valorEgreso'>
                                            <input type='hidden' name='tipo[]' value='$row[2]'>";
                                    
                                }else if($valorTotal > 0){
                                    //echo $row[0]." - ".$valorTotal."<br>";
                                    echo "
                                        <tr style='$negrilla font-size: 90%'>
                                            <td style='padding-left: 40px; padding-top: 15px'>";
                                                if($row[2] == 'C'){
                                                    echo "<a onClick='verDetalleGastos($i, \"$row[0]\",\"$row_cuneta[2]\",\"$_POST[medioDePago]\",\"$vigencia\",\"$row_cuneta[1]\",'\"$fechaIni\"','\"$fechaFin\"')' style='cursor:pointer;'>
                                                    <img id='img".$i."' style='width: 15px;' src='imagenes/plus.gif'>
                                                    </a> 
                                                    ";
                                                }
                                    echo "
                                        <td>$row[0]</td>
                                        <td>$row[1]</td>
                                        <td style='width:300px% !important;'>".number_format($valorTotal, 2, ',', '.')."</td>
                                        <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                        <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                        <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                        <td style='width:300px% !important;'>".number_format(0, 2, ',', '.')."</td>
                                        <td style='width:300px% !important;'>".number_format($definitivo, 2, ',', '.')."</td>
                                        <td style='width:300px% !important;'>".number_format( $row_cdp[0], 2, ',', '.')."</td>
                                        <td style='width:300px% !important;'>".number_format( $row_rp[0], 2, ',', '.')."</td>
                                        <td style='width:300px% !important;'>".number_format( $valorCxp, 2, ',', '.')."</td>
                                        <td style='width:300px% !important;'>".number_format( $valorEgreso, 2, ',', '.')."</td>
                                        <td style='width:300px% !important;'>".number_format( $saldo, 2, ',', '.')."</td>
                                        <input type='hidden' name='codigo[]' value='$row[0]'>
                                        <input type='hidden' name='idproyecto[]' value='$row_cuneta[1]'>
                                        <input type='hidden' name='unidad[]' value='$row_cuneta[2]'>
                                        <input type='hidden' name='nombre[]' value='$row[1]'>
                                        <input type='hidden' name='valor[]' value='$valorTotal'>
                                        <input type='hidden' name='valorCdp[]' value='$row_cdp[0]'>
                                        <input type='hidden' name='valorRp[]' value='$row_rp[0]'>
                                        <input type='hidden' name='valorCxp[]' value='$valorCxp'>
                                        <input type='hidden' name='row_egreso[]' value='$valorEgreso'>
                                        <input type='hidden' name='tipo[]' value='$row[2]'>";
                                        $valorTotal = 0;
                                        $definitivo = 0;
                                }

                            } */
                        }
                    ?>
                    </form>
                </tbody>
            </table>
        </div>
    </body>
</html>