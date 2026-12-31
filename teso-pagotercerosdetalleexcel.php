<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
 header("Content-Type: application/vnd.ms-excel");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("content-disposition: attachment;filename=pagotercerosdetallado.xls");
require('comun.inc');

//session_start();
   date_default_timezone_set("America/Bogota");
//*****las variables con los contenidos***********
//**********pdf*******
//$pdf=new FPDF('P','mm','Letter');
 $_POST['tsaldoant']=0;
	 $_POST['tdebito']=0;
	 $_POST['tcredito']=0;
	 $_POST['tsaldofinal']=0;
	 $co='saludo1';
	 $co2='saludo2';

	  echo "
      <table bordercolor=#333333 border=1 >
        <tr>
            <td colspan='7' style='color:#000000; font-weight:bold;' align='center' >
                RETENCIONES E INGRESOS PARA TERCEROS
            </td>
        </tr>";
	if(!str_starts_with($_POST['ddescuentos'][0], 'I'))
	{
		echo "<tr>
                <td style='color:#000000; font-weight:bold;'>NOMBRE</td>
                <td style='color:#000000; font-weight:bold;'>TERCERO</td>
                <td style='color:#000000; font-weight:bold;'>NOMBRE TERCERO</td>
                <td style='color:#000000; font-weight:bold;'>DOCUMENTO</td>
                <td style='color:#000000; font-weight:bold;'>TIPO DOCUMENTO</td>
                <td style='color:#000000; font-weight:bold;'>BASE</td>
                <td style='color:#000000; font-weight:bold;'>VALOR</td>
            </tr>";
	}
	else
	{
		echo "<tr>
                <td style='color:#000000; font-weight:bold;' >NOMBRE</td>
                <td style='color:#000000; font-weight:bold;'>TERCERO</td>
                <td style='color:#000000; font-weight:bold;'>NOMBRE TERCERO</td>
                <td style='color:#000000; font-weight:bold;'>Recibo Caja</td>
                <td style='color:#000000; font-weight:bold;'>Liquidacion</td>
                <td style='color:#000000; font-weight:bold;'>BASE</td>
                <td style='color:#000000; font-weight:bold;'>VALOR</td>
            </tr>";
	}
  	$ft="<tr>
            <td >%s</td>
            <td>%s</td>
            <td>%s</td>
            <td>%s</td>
            <td >%s</td>
            <td >%s</td>
            <td>%s</td>
            </tr>";
	$ft2="<tr>
            <td  style='color:#000000; font-weight:bold;'>%s</td>
            <td style='color:#000000; font-weight:bold;'>%s</td>
            <td style='color:#000000; font-weight:bold;'>%s</td>
            <td style='color:#000000; font-weight:bold;'>%s</td>
            <td  style='color:#000000; font-weight:bold;'>%s</td>
            <td  style='color:#000000; font-weight:bold;'>%s</td>
            <td style='color:#000000; font-weight:bold;'>%s</td>
        </tr>";
 	$retencion = $_POST['mdndescuentos'][0];
	$acumulador = 0;
    $baseTotalRete = 0;
	for ($x=0;$x<count((array) $_POST['mddescuentos']);$x++)
	{
		/*$row[3]=str_replace(".",",",round($row[3],2));
		$row[4]=str_replace(".",",",round($row[4],2));
		$row[5]=str_replace(".",",",round($row[5],2));
		$row[6]=str_replace(".",",",round($row[6],2));*/
		if($retencion != $_POST['mdndescuentos'][$x]){
			printf($ft2,'Total de retencion '.$retencion,'','','','',$baseTotalRete,$acumulador);
			$acumulador = 0;
            $baseTotalRete = 0;
		}

		if(!str_starts_with($_POST['ddescuentos'][$x], 'I'))
		{
			printf($ft,$_POST['mdndescuentos'][$x],$_POST['mdtercero'][$x],$_POST['mdnomtercero'][$x],$_POST['mnbancos'][$x],'No. '.$_POST['mctanbancos'][$x],$_POST['mdctas'][$x],$_POST['mddesvalores'][$x]);
		}
		else
		{
			printf($ft,$_POST['mdndescuentos'][$x],$_POST['mdtercero'][$x],$_POST['mdnomtercero'][$x],$_POST['mnbancos'][$x],$_POST['mctanbancos'][$x],$_POST['mdctas'][$x],$_POST['mddesvalores'][$x]);
		}
		$acumulador += round($_POST['mddesvalores'][$x],0);
        $baseTotalRete += round($_POST['mdctas'][$x],0);
		if($x == count((array) $_POST['mdndescuentos']) - 1){
			printf($ft2,'Total de retencion '.$retencion,'','',$baseTotalRete,$acumulador);
			$acumulador = 0;
            $baseTotalRete = 0;
		}
		$retencion = $_POST['mdndescuentos'][$x];
		$_POST['tsaldoant']+=$row[3];
		$_POST['tdebito']+=$row[4];
		$_POST['tcredito']+=$row[5];
	  	$aux=$co;
		$co=$co2;
		$co2=$aux;
		$i=1+$i;
  	}
  $_POST['tsaldofinal']= $_POST['tdebito']-$_POST['tcredito'];
 // echo "<tr class='$co'><td colspan='2'></td><td class='$co'>".number_format($_POST[tsaldoant],2,".",",")."<input type='hidden' name='tsaldoant' value= '$_POST[tsaldoant]'></td><td class='$co'>".number_format($_POST[tdebito],2,".",",")."<input type='hidden' name='tdebito' value= '$_POST[tdebito]'></td><td class='$co'>".number_format($_POST[tcredito],2,".",",")."<input type='hidden' name='tcredito' value= '$_POST[tcredito]'></td><td class='$co'>".number_format($_POST[tsaldofinal],2,".",",")."<input type='hidden' name='tsaldofinal' value= '$_POST[tsaldofinal]'></td></tr>";
