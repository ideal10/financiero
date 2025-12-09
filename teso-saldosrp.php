<?php //V 1000 12/12/16 ?> 
<?php
ini_set('max_execution_time', 3600);
require "comun.inc";
require "funciones.inc";
session_start();
cargarcodigopag($_GET['codpag'], $_SESSION["nivel"]);

$linkbd = conectar_v7();
$linkbd -> set_charset("utf8");

?>
<html lang="es">
	<head>
		<meta charset="UTF-8">
		<meta http-equiv="X-UA-Compatible" content="IE=edge">
    	<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>


        <script src="css/programas.js"></script>
        <script src="css/calendario.js"></script>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
        <?php titlepag();?>
    </head>
    <body>
        <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>
        <table>
            <tr>
                <script>barra_imagenes("teso");</script>
                <?php cuadro_titulos();?>
            </tr>	 
            <tr>
                <?php menu_desplegable("teso");?>
            </tr>
            <tr>
                <td colspan="3" class="cinta">
                    <a href="teso-saldosrp.php" class="mgbt"><img src="imagenes/add.png" alt="Nuevo" title="Nuevo"/></a>
                    <a href="#" class="mgbt"><img src="imagenes/guardad.png" alt="Guardar" title="Guardar"/> 
                    <a onClick="document.form2.submit();" href="#" class="mgbt"><img src="imagenes/busca.png" alt="Buscar" title="Buscar" /></a> 
                    <a href="teso-saldosrpexcel.php?tercero=<?php echo $_POST['tercero']?>&fecha1=<?php echo $_POST['fecha']?>&fecha2=<?php echo $_POST['fecha2']?>&conanulados=<?php echo $_POST['conanul']?>" target="_blank"><img src="imagenes/excel.png"  class="mgbt" alt="csv"></a>
                    <a href="#" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" alt="nueva ventana" title="Nueva Ventana"></a>
                    <a href="teso-informestesoreria.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
                </td>
            </tr>	
        </table>
        <tr>
            <td colspan="3" class="tablaprin"> 
                <form name="form2" method="post" action="teso-saldosrp.php">
                    <?php
                        if($_POST['conanul']=='S')
                        {
                            $chkant=' checked ';
                        }
                    ?>
                    <table  class="inicio" align="center" >
                        <tr>
                            <td class="titulos" colspan="7">:. Buscar saldos rp</td>
                            <td width="70" class="cerrar" ><a href="teso-principal.php">Cerrar</a></td>
                        </tr>
                        <tr>
                            <td  class="saludo1">Fecha Inicial:</td>
                            <td>
                                <input type="hidden" value="<?php echo $ $vigusu ?>" name="vigencias"><input id="fc_1198971545" title="DD/MM/YYYY" name="fecha" type="text" value="<?php echo $_POST['fecha']?>" maxlength="10" onchange="" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)"><a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
                            </td>
                            <td class="saludo1">Fecha Final: </td>
                            <td>
                                <input id="fc_1198971546" title="DD/MM/YYYY" name="fecha2" type="text" value="<?php echo $_POST['fecha2']?>" maxlength="10" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onchange="" onKeyDown="mascara(this,'/',patron,true)">   
                                <a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a> 
                            </td>
                            <td>
                                <input type="button" name="generar" value="Generar" onClick="document.form2.submit()">
                                <input name="oculto" type="hidden" value="1"><input name="var1" type="hidden" value=<?php echo $_POST['var1'];?>></td>
                            </td>
                        </tr>                       
                    </table>    
                </form> 
                <div class="subpantallap">
                    <?php
                    $oculto=$_POST['oculto'];
                    if($_POST['oculto'])
                    {
                        $crit1=" ";
                        $crit2=" ";
                        $fechaf=$_POST['fecha'];
                        $fechaf2=$_POST['fecha2'];

                        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
						$fechaf = $fecha[3]."-".$fecha[2]."-".$fecha[1];

                        $_POST['vigencia'] = $fecha[3];

                        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha2);
						$fechaf2 = $fecha2[3]."-".$fecha2[2]."-".$fecha2[1];

                        $sqlr = "select distinct(p1.vigencia) vigencia ,p1.consvigencia,p1.fecha, p1.detalle ,p1.estado,p1.idcdp,p1.valor,p1.saldo, p1.tercero 
                        from ccpetrp p1, ccpetrp_detalle pd1 
                        where pd1.vigencia = p1.vigencia 
                        and pd1.consvigencia = p1.consvigencia 
                        and p1.tipo_mov='201'
                        and p1.vigencia=$_POST[vigencia] 
                        and fx_ccpet_saldoregistro (p1.consvigencia ,p1.vigencia,pd1.cuenta ,'$fechaf2')>0
                        ";
                        //$sqlr = "SELECT SUM(ppto.valor), teso.id_recibos, teso.fecha, teso.estado FROM pptorecibocajappto AS ppto, tesoreciboscaja AS teso WHERE teso.id_recibos = ppto.idrecibo AND teso.fecha BETWEEN '$fechaf' AND '$fechaf2' AND ppto.cuenta LIKE '1.1.01.01.014%' GROUP BY ppto.idrecibo";
	                    //echo $sqlr;
                        $resp = mysqli_query($linkbd, $sqlr);
                        $ntr = mysqli_num_rows($resp);
                        $con=1;
                        $namearch="archivos/".$_SESSION['usuario']."-reporteingresos.csv";
                        $Descriptor1 = fopen($namearch,"w+"); 
                        fputs($Descriptor1,"No RP;FECHA;Detalle;VALOR\r\n");
                        echo "<table class='inicio' align='center' >
                            <tr>
                                <td colspan='17' class='titulos'>.: Resultados Busqueda:</td>
                            </tr>
                            <tr>
                                <td colspan='4'>Recibos de Liquidacion Encontrados: $ntr</td>
                            </tr>
                            <tr>
                                <td class='titulos2'>No rp</td>
                                <td class='titulos2'>fecha</td>
                                <td class='titulos2'>Tercero</td>
                                <td class='titulos2'>Detalle</td>
                                <td class='titulos2'>Saldo</td>
                            </tr>";	
                            //echo "nr:".$nr;
                            $iter='saludo1';
                            $iter2='saludo2';
                            while ($row =mysqli_fetch_row($resp)) 
                            {
                                if($row[7] > 0){
                                    echo "<tr>
                                    <td class='$iter'>".$row[1]."</td>
                                    <td class='$iter'>".$row[2]."</td>
                                    <td class='$iter'>".$row[8]." - ".buscatercero($row[8])."</td></td>
                                    <td class='$iter'>".$row[3]."</td>
                                    <td class='$iter'>$ ".number_format($row[7],2)."</td>
                                    </tr>";	
                                    $con+=1;
                                    $aux=$iter;
                                    $iter=$iter2;
                                    $iter2=$aux;
                                    fputs($Descriptor1,$row[1].";".$row[2].";".$row[3].";".round($row[7],2)."\r\n");
                                }
                                    
                                
                                
                            }
                            echo"</table>";
                    }
                    ?>
                </div>
            </td>
        </tr>     
    </table>
</body>
</html>