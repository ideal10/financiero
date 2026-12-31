<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	require "funciones.inc";
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	class MYPDF extends TCPDF 
	{
		public function Header() 
		{
			$linkbd=conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT nit, razonsocial FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd,$sqlr);
			while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
			{
				$nit=$row[0];
				$rs=strtoupper($row[1]);
			}
			$sqlr="SELECT mes,fecha,vigencia FROM humnomina WHERE id_nom='$_POST[numnomp]'";
			$resp=mysqli_query($linkbd,$sqlr);
			$row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
			$mes=$row[0];
			$fechanom=date('d-m-Y',strtotime($row[1]));
			$vigencia=$row[2];
			$varfecha="$vigencia-$mes-01";
			$fechaul = new DateTime($varfecha);
			$fechaul->modify('last day of this month');
			$ultfecha=$fechaul->format('d-m-Y');
			$pirfecha=date('d-m-Y',strtotime($varfecha));

			$this->Image(App\Storage\Branding::logoPath(), 22, 12, 25, 23.9, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
			$this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 190, 31, 2.5,''); //Borde del encabezado
			$this->Cell(48,31,'','R',0,'L'); //Linea que separa el encabazado verticalmente
			$this->SetY(10);
			$this->SetX(58);
			$this->SetFont('helvetica','B',12);
			$this->Cell(142,15,"$rs",0,0,'C'); 
			$this->SetY(16);
			$this->SetX(58);
			$this->SetFont('helvetica','B',11);
			$this->Cell(142,10,"$nit",0,0,'C');
			$this->SetY(27);
			$this->SetX(58);
			$this->Cell(104,10,"REPORTE DE NOMINA ENTIDADES ","TR",0,'C'); 
			$this->SetFont('helvetica','I',10);
			$this->SetY(32);
			$this->SetX(58);
			$this->Cell(104,9,"Periodo: $pirfecha al $ultfecha","R",0,'C'); 
			$this->SetFont('helvetica','B',9);
			$this->SetY(27);
			$this->SetX(162.5);
			$this->Cell(37,5," NOMINA: $_POST[numnomp]","T",0,'L');
			$this->SetY(31);
			$this->SetX(162.5);
			$this->Cell(35,6," FECHA: $fechanom",0,0,'L');
			$this->SetY(36);
			$this->SetX(162.5);
			$this->Cell(35,5," VIGENCIA: $vigencia",0,0,'L');
		}
		public function Footer() 
		{
			$linkbd=conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd,$sqlr);
			while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
			{
				$direcc=strtoupper($row[0]);
				$telefonos=$row[1];
				$dirweb=strtoupper($row[3]);
				$coemail=strtoupper($row[2]);
			}
			if($direcc!=''){$vardirec="Dirección: $direcc, ";}
			else {$vardirec="";}
			if($telefonos!=''){$vartelef="Telefonos: $telefonos";}
			else{$vartelef="";}
			if($dirweb!=''){$varemail="Email: $dirweb, ";}
			else {$varemail="";}
			if($coemail!=''){$varpagiw="Pagina Web: $coemail";}
			else{$varpagiw="";}
			//$this->SetY(-16);
			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
$vardirec $vartelef
$varemail $varpagiw
EOD;
			$this->Write(0, $txt, '', 0, 'C', true, 0, false, false, 0);
			//$this->SetY(-13);
			$this->Cell(0, 3, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');

		}
	}

	$pdf = new MYPDF('P','mm','Letter', true, 'utf8', false);// create new PDF document
	$pdf->SetDocInfoUnicode (true); 
	// set document information
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('G&CSAS');
	$pdf->SetTitle('Certificados');
	$pdf->SetSubject('Certificado de Disponibilidad');
	$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
	$pdf->SetMargins(10, 48, 10);// set margins
	$pdf->SetHeaderMargin(48);// set margins
	$pdf->SetFooterMargin(35);// set margins
	$pdf->SetAutoPageBreak(TRUE, 35);// set auto page breaks
	// set some language-dependent strings (optional)
	if (@file_exists(__DIR__.'/lang/spa.php')) 
	{
		require_once(__DIR__.'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}
	// ---------------------------------------------------------
	$pdf->AddPage();
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");
	//limpiar tabla
	$sqlr="TRUNCATE hum_reportenominatem";
	mysqli_query($linkbd,$sqlr);
	$sqlr="SELECT vigencia FROM humnomina WHERE id_nom='$_POST[numnomp]'";
	$resp=mysqli_query($linkbd,$sqlr);
	$row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
	$vigencia=$row[0];
	//carga parametros admfiscales
	$sqlr="SELECT icbf,sena,iti,cajas,esap FROM admfiscales WHERE vigencia='$vigencia'";
	$resp = mysqli_query($linkbd,$sqlr);
	$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
	$vicbf=$row[0];
	$vsena=$row[1];
	$viti=$row[2];
	$vcajacomp=$row[3];
	$vesap=$row[4];
	if($vcajacomp!=''){$nomcaja=buscatercero($vcajacomp);}
	if($vicbf!=''){$nomicbf=buscatercero($vicbf);}
	if($vsena!=''){$nomsena=buscatercero($vsena);}
	if($viti!=''){$nomiti=buscatercero($viti);}
	if($vesap!=''){$nomesap=buscatercero($vesap);}
	//PARAMETROS INSTITUCION
	$sqlr="SELECT nit, razonsocial FROM configbasica WHERE estado='S'";
	$resp=mysqli_query($linkbd,$sqlr);
	while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
	{
		$nit=$row[0];
		$rs=strtoupper($row[1]);
	}
	//cargar salud
	$sqlr="SELECT empleado,tercero,SUM(valor) FROM humnomina_saludpension WHERE id_nom='$_POST[numnomp]' AND (tipo='SR' OR tipo='SE') GROUP BY empleado";
	$resp=mysqli_query($linkbd,$sqlr);
	while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
	{
		$nomter=buscatercero($row[0]);
		$nomemp=buscatercero($row[1]);
		$cons=selconsecutivo('hum_reportenominatem','id');
		$sqlst="INSERT INTO hum_reportenominatem (id,tipo,documfun,nombrefun,documemp,nombreemp,valor) VALUES ('$cons','SL','$row[0]','$nomter', '$row[1]','$nomemp','$row[2]')";
		mysqli_query($linkbd,$sqlst);
	}
	//cargar pension
	$sqlr="SELECT empleado,tercero,SUM(valor) FROM humnomina_saludpension WHERE id_nom='$_POST[numnomp]' AND (tipo='PR' OR tipo='PE' OR tipo='FS') GROUP BY empleado";
	$resp=mysqli_query($linkbd,$sqlr);
	while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
	{
		$nomter=buscatercero($row[0]);
		$nomemp=buscatercero($row[1]);
		$cons=selconsecutivo('hum_reportenominatem','id');
		$sqlst="INSERT INTO hum_reportenominatem (id,tipo,documfun,nombrefun,documemp,nombreemp,valor) VALUES ('$cons','PS','$row[0]','$nomter', '$row[1]','$nomemp','$row[2]')";
		mysqli_query($linkbd,$sqlst);
	}
	//cargar parafiscales
	$sqlr="SELECT cedulanit,SUM(cajacf),SUM(icbf),SUM(sena),SUM(instecnicos),SUM(esap),SUM(arp) FROM humnomina_det WHERE id_nom='$_POST[numnomp]' GROUP BY cedulanit";
	$resp=mysqli_query($linkbd,$sqlr);
	while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
	{
		//CCF
		if(($vcajacomp!='')&&($row[1]>0))
		{
			$nomter=buscatercero($row[0]);
			$cons=selconsecutivo('hum_reportenominatem','id');
			$sqlst="INSERT INTO hum_reportenominatem (id,tipo,documfun,nombrefun,documemp,nombreemp,valor) VALUES ('$cons','P1','$row[0]', '$nomter','$vcajacomp','$nomcaja','$row[1]')";
			mysqli_query($linkbd,$sqlst);
		}
		//ICBF
		if(($vicbf!='')&&($row[2]>0))
		{
			$nomter=buscatercero($row[0]);
			$cons=selconsecutivo('hum_reportenominatem','id');
			$sqlst="INSERT INTO hum_reportenominatem (id,tipo,documfun,nombrefun,documemp,nombreemp,valor) VALUES ('$cons','P2','$row[0]', '$nomter','$vicbf','$nomicbf','$row[2]')";
			mysqli_query($linkbd,$sqlst);
		}
		//SENA
		if(($vsena!='')&&($row[3]>0))
		{
			$nomter=buscatercero($row[0]);
			$cons=selconsecutivo('hum_reportenominatem','id');
			$sqlst="INSERT INTO hum_reportenominatem (id,tipo,documfun,nombrefun,documemp,nombreemp,valor) VALUES ('$cons','P3','$row[0]', '$nomter','$vsena','$nomsena','$row[3]')";
			mysqli_query($linkbd,$sqlst);
		}
		//ITI
		if(($viti!='')&&($row[4]>0))
		{
			$nomter=buscatercero($row[0]);
			$cons=selconsecutivo('hum_reportenominatem','id');
			$sqlst="INSERT INTO hum_reportenominatem (id,tipo,documfun,nombrefun,documemp,nombreemp,valor) VALUES ('$cons','P4','$row[0]', '$nomter','$viti','$nomiti','$row[4]')";
			mysqli_query($linkbd,$sqlst);
		}
		//ESAP
		if(($vesap!='')&&($row[5]>0))
		{
			$nomter=buscatercero($row[0]);
			$cons=selconsecutivo('hum_reportenominatem','id');
			$sqlst="INSERT INTO hum_reportenominatem (id,tipo,documfun,nombrefun,documemp,nombreemp,valor) VALUES ('$cons','P5','$row[0]', '$nomter','$vesap','$nomesap','$row[5]')";
			mysqli_query($linkbd,$sqlst);
		}
		//ARP
		if($row[6]>0)
		{
			$nomter=buscatercero($row[0]);
			$sqlef="SELECT GROUP_CONCAT(T1.descripcion ORDER BY CONVERT(T1.codrad, SIGNED INTEGER) SEPARATOR '<->') FROM hum_funcionarios T1 WHERE (T1.item = 'NUMARL' OR T1.item = 'NOMARL') AND T1.estado='S' AND (SELECT T2.codfun FROM hum_funcionarios T2 WHERE T2.descripcion='$row[0]' AND T2.estado='S' AND T2.codfun=T1.codfun AND T2.item='DOCTERCERO') GROUP BY T1.codfun ORDER BY CONVERT(T1.codfun, SIGNED INTEGER)";
			$resef=mysqli_query($linkbd,$sqlef);
			$rowef = $resef instanceof \mysqli_result ? mysqli_fetch_row($resef) : null;
			$datosarl = explode('<->', $rowef[0]);
			$cons=selconsecutivo('hum_reportenominatem','id');
			$sqlst="INSERT INTO hum_reportenominatem (id,tipo,documfun,nombrefun,documemp,nombreemp,valor) VALUES ('$cons','P6','$row[0]', '$nomter','$datosarl[0]','$datosarl[1]','$row[6]')";
			mysqli_query($linkbd,$sqlst);
		}
	}
	//Pagos a funcionarios
	$sqlr="SELECT cedulanit,tipopago,SUM(netopagar) FROM humnomina_det WHERE id_nom='$_POST[numnomp]' GROUP BY cedulanit,tipopago";
	$resp=mysqli_query($linkbd,$sqlr);
	while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
	{
		if($row[2]>0)
		{
			$nomter=buscatercero($row[0]);
			$cons=selconsecutivo('hum_reportenominatem','id');
			$sqlst="INSERT INTO hum_reportenominatem (id,tipo,documfun,nombrefun,documemp,nombreemp,valor) VALUES ('$cons','$row[1]','$row[0]', '$nomter','$nit','$rs','$row[2]')";
			mysqli_query($linkbd,$sqlst);
		}
	}
	//descuentos funcionarios
	$sqlr="SELECT cedulanit,id,valor FROM humnominaretenemp WHERE id_nom='$_POST[numnomp]' AND tipo_des='DS'";
	$resp=mysqli_query($linkbd,$sqlr);
	while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
	{
		$nomter=buscatercero($row[0]);
		$cons=selconsecutivo('hum_reportenominatem','id');
		$sqlret1="SELECT id_retencion FROM humretenempleados WHERE id='$row[1]'";
		$resret1=mysqli_query($linkbd,$sqlret1);
		$rowret1=$resret1 instanceof \mysqli_result ? mysqli_fetch_row($resret1) : null;
		$sqlret2="SELECT beneficiario, nombre FROM humvariablesretenciones WHERE codigo='$rowret1[0]'";
		$resret2=mysqli_query($linkbd,$sqlret2);
		$rowret2=$resret2 instanceof \mysqli_result ? mysqli_fetch_row($resret2) : null;
		$nomemp=buscatercero($rowret2[0])." ($rowret2[1])";
		$sqlst="INSERT INTO hum_reportenominatem (id,tipo,documfun,nombrefun,documemp,nombreemp,valor) VALUES ('$cons','DS','$row[0]', '$nomter','$rowret2[0]','$nomemp','$row[2]')";
		mysqli_query($linkbd,$sqlst);
	}
	//visualizar
	$totalgeneral=0;
	$sqlr="SELECT documemp,nombreemp,SUM(valor) FROM hum_reportenominatem WHERE tipo <> 'DS' GROUP BY documemp ORDER BY nombreemp";
	$resp=mysqli_query($linkbd,$sqlr);
	while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
	{
		$pdf->SetFont('helvetica','IB',10);
		$pdf->Cell(30,6,"$row[0]",0,0,'L',false,0,0,false,'T','C');
		$pdf->MultiCell(160,6,$row[1],0,'L',false,1,'','',true,0,false,true,6,'M',false);
		$sqlr2="SELECT documfun,nombrefun,SUM(valor) FROM hum_reportenominatem WHERE documemp='$row[0]' AND tipo <> 'DS' GROUP BY documfun ORDER BY nombrefun";
		$resp2=mysqli_query($linkbd,$sqlr2);
		while($row2=$resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null)
		{
			$pdf->SetFont('helvetica','',9);
			$pdf->Cell(30,6,"$row2[0]",0,0,'L',false,0,0,false,'T','C');
			$pdf->MultiCell(130,6,$row2[1],0,'L',false,0,'','',true,0,false,true,6,'M',false);
			$pdf->Cell(30,6,"$ ".number_format((float) ($row2[2] ?? 0)),0,1,'R',false,0,0,false,'T','C');
		}
		$pdf->SetFont('helvetica','IB',10);
		$pdf->Cell(160,6,"Total:",0,0,'R',false,0,0,false,'T','C');
		$pdf->Cell(30,6,"$ ".number_format((float) ($row[2] ?? 0)),0,1,'R',false,0,0,false,'T','C');
		$pdf->ln(2);
		$totalgeneral=$totalgeneral+$row[2];
	}
	$sqlr="SELECT documemp,nombreemp,SUM(valor) FROM hum_reportenominatem WHERE tipo = 'DS' GROUP BY documemp ORDER BY nombreemp";
	$resp=mysqli_query($linkbd,$sqlr);
	while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
	{
		$pdf->SetFont('helvetica','IB',10);
		$pdf->Cell(30,6,"$row[0]",0,0,'L',false,0,0,false,'T','C');
		$pdf->MultiCell(160,6,$row[1],0,'L',false,1,'','',true,0,false,true,6,'M',false);
		$sqlr2="SELECT documfun,nombrefun,SUM(valor) FROM hum_reportenominatem WHERE documemp='$row[0]' AND tipo = 'DS' GROUP BY documfun ORDER BY nombrefun";
		$resp2=mysqli_query($linkbd,$sqlr2);
		while($row2=$resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null)
		{
			$pdf->SetFont('helvetica','',9);
			$pdf->Cell(30,6,"$row2[0]",0,0,'L',false,0,0,false,'T','C');
			$pdf->MultiCell(130,6,$row2[1],0,'L',false,0,'','',true,0,false,true,6,'M',false);
			$pdf->Cell(30,6,"$ ".number_format((float) ($row2[2] ?? 0)),0,1,'R',false,0,0,false,'T','C');
		}
		$pdf->SetFont('helvetica','IB',10);
		$pdf->Cell(160,6,"Total:",0,0,'R',false,0,0,false,'T','C');
		$pdf->Cell(30,6,"$ ".number_format((float) ($row[2] ?? 0)),0,1,'R',false,0,0,false,'T','C');
		$pdf->ln(2);
		$totalgeneral=$totalgeneral+$row[2];
	}
	$pdf->SetFont('helvetica','IB',10);
	$pdf->Cell(160,6,"Total General:",0,0,'R',false,0,0,false,'T','C');
	$pdf->Cell(30,6,"$ ".number_format((float) ($totalgeneral ?? 0)),0,1,'R',false,0,0,false,'T','C');
	$pdf->ln(16);
	$sqlr="SELECT cedulanit,(SELECT nombrecargo FROM planaccargos WHERE codcargo='1') FROM planestructura_terceros WHERE codcargo='1' AND estado='S'";
	$res=mysqli_query($linkbd,$sqlr);
	$row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
	$ppto=buscar_empleado($row[0]);
	$cargo=$row[1];
	$v=$pdf->gety();
	$pdf->Line(50,$v,160,$v);
	$pdf->Cell(190,4,''.$ppto,0,1,'C',false,0,0,false,'T','C');
	$pdf->Cell(190,4,''.$cargo,0,0,'C',false,0,0,false,'T','C');

	// ---------------------------------------------------------
	$pdf->Output('hum-reportenominaentidad.pdf', 'I');//Close and output PDF document
?>