<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";
session_start();
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
    <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
    <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
    <link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
    <script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
    <script type="text/javascript" src="css/programas.js"></script>

    <style>
    </style>

    <script>
        function despliegamodal2(_valor, _table)
        {
            document.getElementById('bgventanamodal2').style.visibility = _valor;

            if(_table == 'srvmedidores')
            {
                document.getElementById('ventana2').src = 'medidores-ventana.php?table=' + _table;
            }
            else if(_table == 'srvclientes')
            {
                document.getElementById('ventana2').src = 'ventana-clienteservicio.php?table=' + _table;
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
                    case "1":	document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;break;
                    case "2":	document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;break;
                    case "3":	document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;break;
                    case "4":	document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;break;	
                }
            }
        }

        function funcionmensaje()
        {
            // var idban=document.getElementById('codban').value;

            // document.location.href = "serv-asignacion.php";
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
            var consecutivo = document.getElementById('consecutivo').value;
            var numeroFactura = document.getElementById('numeroFactura').value;
            var fecha = document.getElementById('fecha').value;
            var concepto = document.getElementById('concepto').value;

            if(consecutivo.trim() != '' && numeroFactura.trim() != '' && fecha.trim() != '' && concepto.trim() != '') 
            {
                despliegamodalm('visible','4','Esta seguro de reversar la factura?','1');
            }
            else 
            {
                despliegamodalm('visible','2','Falta información para realizar la reversion');
            }
        }
        
        function despliega_modales(mostrar, modal)
        {
            document.getElementById('bgventanamodal2').style.visibility = mostrar;

            if(modal == 'factura_reversadas')
            {
                document.getElementById('ventana2').src = "serv-ventanaFacturasReversadas.php";
            }
        }

        function estadocheck(e)
        {
            document.form2.reversado.value = '2';
            document.form2.submit();
        }
    </script>
</head>

    <?php titlepag();?>
    
<body>
    <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
    <span id="todastablas2"></span>
    <table>
        <tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>
        <tr><?php menu_desplegable("serv");?></tr>
        <tr>
            <td colspan="3" class="cinta">
                <a href="" class="mgbt"><img src="imagenes/add.png"/></a>

                <a onclick="guardar()" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a>

                <a href="" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>

                <a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>

                <a onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>

                <a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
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
            if(@$_POST['oculto'] == '')
            {
            }  
        ?>
        
        <div>
            <table class="inicio">
                <tr>
					<td class="titulos" colspan="6">.: Generar Factura Reversada</td>

					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>

                <tr>
                    <td class="tamano01" style="width:3cm;">Factura Reversada</td>

                    <td>
                        <input type="text" name="facturaReversada" id="facturaReversada" value="<?php echo $_POST['facturaReversada'] ?>" style="width: 18%; height: 30px; text-align:center;" class="colordobleclik" onclick="despliega_modales('visible','factura_reversadas')">
                    </td>
                </tr>
            </table>
        </div>

        <?php
            if(@$_POST['reversado'] == '2')
            {
                $sqlFacturacion = "SELECT * FROM srvdetalles_facturacion WHERE numero_facturacion = '$_POST[facturaReversada]' AND tipo_movimiento = '101'";
                $resFacturacion = mysqli_query($linkbd,$sqlFacturacion);
                while($rowFacturacion = mysqli_fetch_assoc($resFacturacion))
                { 
                    $_POST['servicio'][] = $rowFacturacion['id_servicio'];
                    $_POST['tipo_cobro'][] = $rowFacturacion['id_tipo_cobro'];
                    $_POST['valor'][] = $rowFacturacion['credito'] + $rowFacturacion['debito'];

                    $sqlServicio = "SELECT nombre FROM srvservicios WHERE id = '$rowFacturacion[id_servicio]'";
                    $resServicio = mysqli_query($linkbd,$sqlServicio);
                    $rowServicio = mysqli_fetch_assoc($resServicio);
                    
                    $_POST['nombre_servicio'][] = $rowServicio['nombre'];

                    $sqlTipoCobro = "SELECT nombre FROM srvtipo_cobro WHERE id = '$rowFacturacion[id_tipo_cobro]'";
                    $resTipoCobro = mysqli_query($linkbd,$sqlTipoCobro);
                    $rowTipoCobro = mysqli_fetch_assoc($resTipoCobro);

                    $_POST['nombre_tipo_cobro'][] = $rowTipoCobro['nombre'];
                    $_POST['check'][] = false;
                }
            }
        ?>

        <div>
            <table class="inicio">
                <tr>
                    <td class="titulos" colspan="6">Informacion de Cobros</td>
                </tr>

                <tr class="titulos2">
                    <td style="text-align:center;">Servicio</td>
                    <td style="text-align:center;">Tipo de Cobro</td>
                    <td style="text-align:center;">Valor</td>
                    <td style="text-align:center;">Agregar</td>
                </tr>

                <?php

                for ($x=0; $x < count($_POST['servicio']); $x++) 
                { 
                    echo "
                    <tr class='saludo1a'>
                        <td style='text-align:center;'>".$_POST['servicio'][$x]." - ".$_POST['nombre_servicio'][$x]."</td>
                        <td style='text-align:center;'>".$_POST['tipo_cobro'][$x]." - ".$_POST['nombre_tipo_cobro'][$x]."</td>
                        <td style='text-align:center;'>".number_format($_POST['valor'][$x],2,',','.')."</td>
                        <td style='width:7%;'>
                            <div class='rcheck'>
                                <input type='checkbox' id='valcheck$x' name='valcheck$x' value='".$_POST["valcheck$x"]."' ".$_POST["valcheck$x"]." onclick='estadocheck($x)'/>
                                <label for='valcheck$x'>Facturar</label>
                            <div>
                        </td>
                    </tr>
                    ";
                }
                ?>
            </table>
        </div>

        <input type="hidden" name="oculto" id="oculto" value="1">
        <input type="hidden" name="reversado" id="reversado" value="<?php echo $_POST['reversado'] = '1' ?>">
        <input type="hidden" name="comprueba_agregrar" id="comprueba_agregar" value="<?php echo $_POST['comprueba_agregar'] = '1'?>"/>
    </form>

    <div id="bgventanamodal2">
        <div id="ventanamodal2">
            <IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
        </div>
    </div>

    <?php
        if(@$_POST['oculto'] == '2')
        {
            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$f);
			$fecha="$f[3]-$f[2]-$f[1]";
            $vigencia = $f[3];
        }
    ?>
</body>
</html>