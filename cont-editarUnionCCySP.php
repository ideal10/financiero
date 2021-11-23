<?php
    header("Cache-control: no-cache, no-store, must-revalidate");
    header("Content-Type: text/html;charset=utf8");
    require "comun.inc";
    require "funciones.inc";
    require 'funcionesSP.inc.php';
    session_start();
    $linkbd = conectar_v7();
    $linkbd -> set_charset("utf8");
    cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
    date_default_timezone_set("America/Bogota");
    $scroll = $_GET['scrtop'];
	$totreg = $_GET['totreg'];
	$idcta  = $_GET['idcta'];
	$altura = $_GET['altura'];
	$filtro = "'".$_GET['filtro']."'";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
    <link href="css/css2n.css" rel="stylesheet" type="text/css"/>
    <link href="css/css3n.css" rel="stylesheet" type="text/css"/>
    <link href="css/css4.css" rel="stylesheet" type="text/css"/>
    <link href="css/cssSP.css" rel="stylesheet" type="text/css"/>
    <script type="text/javascript" src="css/programas.js"></script>
    <script type="text/javascript" src="css/calendario.js"></script>
    <?php 
        titlepag();
        $scroll = $_GET['scrtop'];
        $totreg = $_GET['totreg'];
        $idcta  = $_GET['idcta'];
        $altura = $_GET['altura'];
        $filtro = "'".$_GET['filtro']."'";
    ?>

    <script>
        function despliegamodal2(_valor, _table)
			{
                document.getElementById('bgventanamodal2').style.visibility = _valor;
                var cliente = document.getElementById('cliente').value;
                
                if (_table == '')
                {
                    document.getElementById('ventana2').src = '';
                }
                else if(_table == '')
                {
                    document.getElementById('ventana2').src = '';
                }
            }

			function despliegamodalm(_valor,_tip,mensa,pregunta)
			{
				document.getElementById("bgventanamodalm").style.visibility=_valor;

				if(_valor=="hidden")
				{
					document.getElementById('ventanam').src="";
				}
				else
				{
					switch(_tip)
					{
						case "1":	
							document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;
						    break;

						case "2":	
							document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;
						    break;

						case "3":	
							document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;
						    break;

						case "4":	
							document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;
						    break;	
					}
				}
			}

			//ventanas servicios publicos
            function respuestaModalBusqueda2()
			{
				
            }

			function funcionmensaje()
			{
			
			}

			function respuestaconsulta(pregunta)
			{
				switch(pregunta)
				{
					case "1":	
						document.form2.oculto.value='2';
						document.form2.submit();
					break;
				}
			}

			function guardar()
			{
                var codigo = document.getElementById('codigo').value;
                var cc = document.getElementById('centroCosto').value;
                var sp = document.getElementById('seccionPresupuestal').value;

				if (codigo != '' && cc != '-1' && sp != '-1') 
                {
					despliegamodalm('visible','4','Esta seguro de guardar','1');   
                }
				else 
				{

                    despliegamodalm('visible','2','Falta información para realizar el guardado');
                }
			}

			function actualizar()
			{
				document.form2.submit();
			}

            function iratras(scrtop, numpag, limreg, filtro)
			{
				var idcta = document.getElementById('codigo').value;
				location.href="cont-buscarUnionCCySP.php?idcta="+idcta+"&scrtop="+scrtop+"&numpag="+numpag+"&limreg="+limreg+ "&filtro="+filtro;
			}

			function adelante(scrtop, numpag, limreg, filtro)
			{
				var maximo = document.getElementById('maximo').value;
				var actual = document.getElementById('codigo').value;
				actual = parseFloat(actual) + 1;
				if(actual <= parseFloat(maximo))
				{
					if(actual < 10)
					{
						actual = "0" + actual;
					}

					location.href="cont-editarUnionCCySP.php?idban=" +actual+ "&scrtop=" +scrtop+ "&numpag=" +numpag+ "&limreg=" +limreg+ "&filtro=" +filtro;
				}
			}

			function atrasc(scrtop, numpag, limreg, filtro, prev)
			{
				var minimo = document.getElementById('minimo').value;
				var actual = document.getElementById('codigo').value;
				actual = parseFloat(actual)-1;
				if(actual >= parseFloat(minimo))
				{
					if(actual < 10)
					{
						actual = "0" + actual;
					}

					location.href="cont-editarUnionCCySP.php?idban=" +actual+ "&scrtop=" +scrtop+ "&numpag=" +numpag+ "&limreg=" +limreg+ "&filtro=" +filtro;
				}
			}
    </script>
</head>
<body>
    <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
    <span id="todastablas2"></span>

    <?php
        $numpag = @$_GET['numpag'];
        $limreg = @$_GET['limreg'];
        $scrtop = 26 * $totreg;
	?>

    <table>
        <tr><script>barra_imagenes("cont");</script><?php cuadro_titulos();?></tr>

        <tr><?php menu_desplegable("cont");?></tr>

        <tr>
            <td colspan="3" class="cinta">
                <a href="" class="mgbt"><img src="imagenes/add.png"/></a>

                <a onclick="guardar()" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a>

                <a href="" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>

                <a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>

                <a onclick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>

                <a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>

                <a onClick="iratras(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
            </td>
        </tr>
    </table>

    <div id="bgventanamodalm" class="bgventanamodalm">
        <div id="ventanamodalm" class="ventanamodalm">
            <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
        </div>
    </div>

    <form name="form2" method="post" action="">
        <?php 
            if(@$_POST['oculto'] == "")
            {	
                $sqlr = "SELECT MIN(id), MAX(id) FROM centrocostos_seccionpresupuestal";

                $res = mysqli_query($linkbd,$sqlr);

                $r = mysqli_fetch_row($res);

                $_POST['minimo'] = $r[0];
                $_POST['maximo'] = $r[1];

                $length = 2;

                $sqlr = "SELECT id, id_cc, id_sp FROM centrocostos_seccionpresupuestal WHERE id = '$_GET[idban]'";
                $resp = mysqli_query($linkbd, $sqlr);
                $row = mysqli_fetch_row($resp);

                $_POST['codigo'] = substr(str_repeat(0, $length).$row[0], - $length);
                $_POST['centroCosto'] = $row[1];
                $_POST['seccionPresupuestal'] = $row[2];
            }
        ?>
        <div>
            <table class="inicio grande">
                <tr>
                    <td class="titulos" colspan="6">.: Unión Centro de Costos y Sección Presupuestal</td>

                    <td class="cerrar" style="width:7%" onclick="location.href='serv-principal.php'">Cerrar</td>
                </tr>

                <tr>
                    <td class="tamano01" style="width: 3cm; text-align:center;">Codigo:</td>

                    <td style="text-align:center">
                        <a onClick="atrasc(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="icobut" title="Anterior"><img src="imagenes/back.png"/></a>

                        <input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo'] ?>" style="width: 70%; text-align:center;" readonly>

                        <a onClick="adelante(<?php echo "$scrtop, $numpag, $limreg, $filtro" ?>);" class="icobut" title="Sigiente"><img src="imagenes/next.png"/></a>
                    </td>

                    <td class="tamano01" style="width: 3cm; text-align:center;">Centro de Costos:</td>

                    <td>
						<select name="centroCosto" id="centroCosto" class="centrarSelect" style="width:100%;">
                            <option class='aumentarTamaño' value="-1">SELECCIONE CENTRO DE COSTOS</option>
							<?php
                                $query = "SELECT id_cc, nombre FROM centrocosto WHERE estado = 'S'";
                                $resp = mysqli_query($linkbd,$query);
                                while ($row = mysqli_fetch_row($resp)) {

                                    if(@$_POST['centroCosto'] == $row[0]) {
                                        echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
                                    }
                                    else {
                                        echo "<option class='aumentarTamaño' value='$row[0]'>$row[0] - $row[1]</option>";
                                    }
                                }                                
							?>
						</select>
					</td>

                    <td class="tamano01" style="width: 3cm; text-align:center;">Sección Presupuestal:</td>

                    <td>
						<select name="seccionPresupuestal" id="seccionPresupuestal" class="centrarSelect" style="width:100%;">
                            <option class='aumentarTamaño' value="-1">SELECCIONE UNIDAD EJECUTORA</option>
							<?php
                                $query = "SELECT id_seccion_presupuestal, nombre FROM pptoseccion_presupuestal WHERE estado = 'S'";
                                $resp = mysqli_query($linkbd,$query);
                                while ($row = mysqli_fetch_row($resp)) {

                                    if(@$_POST['seccionPresupuestal'] == $row[0]) {
                                        echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
                                    }
                                    else {
                                        echo "<option class='aumentarTamaño' value='$row[0]'>$row[0] - $row[1]</option>";
                                    }
                                }                                
							?>
						</select>
					</td>
                </tr>
            </table>

            <input type="hidden" name="maximo" id="maximo" value="<?php echo @$_POST['maximo']?>"/>
			<input type="hidden" name="minimo" id="minimo" value="<?php echo @$_POST['minimo']?>"/>
            <input type="hidden" name="oculto" id="oculto" value="1"/>
        </div>
        <?php 
            if(@$_POST['oculto'] == "2")
            {
                $query = "UPDATE centrocostos_seccionpresupuestal SET id_cc = '$_POST[centroCosto]' AND id_sp = '$_POST[seccionPresupuestal]' WHERE id = '$_GET[idban]'";
                
                if (mysqli_query($linkbd,$query)) {
                    echo "<script>despliegamodalm('visible','1','Se ha guardado con exito');</script>";
                }
                else {
                    echo"<script>despliegamodalm('visible','2','No se pudo guardar');</script>"; 
                }
            }
        ?>
    </form>
    
    <div id="bgventanamodal2">
        <div id="ventanamodal2">
            <IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
        </div>
    </div>
</body>
</html>