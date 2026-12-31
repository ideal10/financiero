<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	class MYPDF extends TCPDF 
	{
		public function Header() 
		{
			$linkbd=conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="select *from configbasica where estado='S'";
			$res=mysqli_query($linkbd,$sqlr);
			while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
			{
				$nit=$row[0];
				$rs=$row[1];
				$nalca=$row[6];
			}
			//Parte Izquierda
			$this->Image(App\Storage\Branding::logoPath(), 22, 12, 25, 23.9, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
			$this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 199, 31, 2.5,''); 
			$this->Cell(50,31,'','R',0,'L');
			$this->SetY(10);
			$this->SetFont('helvetica','B',12);
			if(strlen($rs)<40)
			{
				$this->SetX(60);
				$this->Cell(149,15,"$rs",0,0,'C');
				$this->SetY(16);
			}
			else
			{
				$this->Cell(71);
				$this->MultiCell(119,15,$rs,0,'C',false,1,'','',true,4,false,true,19,'T',false);
				$this->SetY(18);
			}
			
			$this->SetX(60);
			$this->SetFont('helvetica','B',11);
			$this->Cell(149,10,"$nit",0,0,'C');
			$this->SetY(19);
			$this->SetX(60);
			$this->Cell(149,14,"CONCILIACION BANCARIA",0,0,'C');
			$this->SetFont('helvetica','',8);
			$this->SetY(29);
			$this->Cell(50);
			/* $this->MultiCell(149,15,'Cuenta: '.$_POST['cuenta'].' - '.$_POST['nbanco'].' '.$_POST['cb'],0,'C',false,1,'','',true,4,false,true,19,'T',false); */
			$this->Cell(149,5,'Desde: '.$_POST['fecha'].' Hasta:'.$_POST['fecha2'],0,0,'C');
			$this->SetY(32);
			$this->Cell(50);
			$this->Cell(149,5,'Cuenta: '.$_POST['cuenta'].' - '.strtolower($_POST['nbanco']),0,0,'C');
			$this->SetFillColor(245,245,245);
			$this->SetY(45);
	
			$this->SetFont('helvetica','B',9);
			$this->Cell(0.1);
			$this->Cell(24,5,'Saldo Inicial:',0,0,'L',1);
			$this->SetFont('helvetica','',8);
			$this->Cell(45,6,'$ '.number_format((float) ($_POST['saldoini'] ?? 0),2),0,0,'L',0);
			$this->SetFont('helvetica','B',9);
			$this->Cell(24,5,'(-)Debitos C:',0,0,'L',1);
			$this->SetFont('helvetica','',8);
			$this->Cell(35,6,'$ '.number_format((float) ($_POST['cdebitos'] ?? 0),2,".",","),0,0,'L',0);
			$this->SetFont('helvetica','B',9);
			$this->Cell(24,5,'(+)Creditos C:',0,0,'L',1);
			$this->SetFont('helvetica','',8);	
			$this->Cell(35,6,'$ '.number_format((float) ($_POST['ccreditos'] ?? 0),2,".",","),0,1,'L',0);
	
			$this->SetFont('helvetica','B',9);
			$this->Cell(24,5,'Saldo Final:',0,0,'L',1);
			$this->SetFont('helvetica','',8);
			$this->Cell(0.1);
			$this->Cell(45,6,'$ '.number_format((float) ($_POST['saldofin'] ?? 0),2),0,0,'L',0);
			$this->SetFont('helvetica','B',9);
			$this->Cell(24,5,'(-)Debitos NC:',0,0,'L',1);
			$this->SetFont('helvetica','',8);
			$this->Cell(35,6,'$ '.number_format((float) ($_POST['debnc'] ?? 0),2,".",","),0,0,'L',0);
			$this->SetFont('helvetica','B',9);
			$this->Cell(24,5,'(+)Creditos NC:',0,0,'L',1);
			$this->SetFont('helvetica','',8);	
			$this->Cell(35,6,'$ '.number_format((float) ($_POST['crednc'] ?? 0),2,".",","),0,1,'L',0);

			$this->SetFont('helvetica','B',9);
			$this->Cell(30,5,'Extracto digitado:',0,0,'L',1);
			$this->SetFont('helvetica','',8);
			$this->Cell(0.1);
			$this->Cell(39,6,'$ '.number_format((float) ($_POST['extractofis'] ?? 0),2),0,0,'L',0);
			$this->SetFont('helvetica','B',9);
			$this->Cell(32,5,'Extracto Calculado:',0,0,'L',1);
			$this->SetFont('helvetica','',8);
			$this->Cell(35,6,'$ '.number_format((float) ($_POST['extracto'] ?? 0),2,".",","),0,0,'L',0);

			$this->ln(10);

			$this->line(10.1,69,209,69);
			$this->RoundedRect(10,70, 199, 5, 1.2,'' );
			$this->SetFont('helvetica','B',10);
			$this->SetY(70);
			$this->Cell(0.1);
			$this->Cell(12,5,'Id',0,0,'C'); 
			$this->SetY(70);
			$this->Cell(15.1);
			$this->Cell(10,5,'Fecha',0,0,'C'); 
			$this->SetY(70);
			$this->Cell(28.1);
			$this->Cell(50,5,'Documento',0,0,'C');
			$this->SetY(70);
			$this->Cell(72.1);
			$this->Cell(50,5,'Tercero',0,0,'C');
			$this->SetY(70);
			$this->Cell(125.1);
			$this->Cell(20,5,'Cheque',0,0,'C');
			$this->SetY(70);
			$this->Cell(146.1);
			$this->Cell(31,5,'Debitos',0,1,'C');
			$this->SetY(70);
			$this->Cell(175.1);
			$this->Cell(31,5,'Creditos',0,1,'C');
			$this->line(10.1,76,209,76);
			$this->ln(8);
		}
		public function Footer() 
		{
			$this->SetY(-15);
			$this->SetFont('helvetica','I',10);
			$this->Cell(0,10,'Impreso por: Software SPID - G&C Tecnoinversiones SAS. - Pagina '.$this->PageNo().' de {nb}',0,0,'R');
		}
	}
	$pdf = new MYPDF('P','mm','Letter', true, 'utf8', false);
	$pdf->SetDocInfoUnicode (true); 
	// set document information
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('IDEAL10');
	$pdf->SetTitle('Conciliacion');
	$pdf->SetSubject('conciliacion bancaria');
	$pdf->SetKeywords('conciliacion bancaria');
	$pdf->SetMargins(10, 110, 10);// set margins // Posicion de los valores de cada columna
	$pdf->SetHeaderMargin(101);// set margins
	$pdf->SetFooterMargin(20);// set margins
	$pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
	// set some language-dependent strings (optional)
	if (@file_exists(__DIR__.'/lang/spa.php')) 
	{
		require_once(__DIR__.'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}
	$pdf->AddPage();
	$pdf->SetFont('Times','',8);
	$pdf->SetY(78);
	$con=0;
	for($y=0;$y<count((array) $_POST['detalles']);$y++)
	{
		$ch=esta_en_array($_POST['conciliados'], $_POST['detalles'][$y]);
		if($ch!=1)
		{
			if ($con%2==0){$pdf->SetFillColor(255,255,255);}
			else {$pdf->SetFillColor(245,245,245);}
			$pdf->Cell(12,4,''.$_POST['detalles'][$con],0,0,'L',1);//descrip
			$pdf->Cell(18,4,''.$_POST['dfechas'][$con],0,0,'L',1);//descrip
			$pdf->Cell(55,4,$_POST['compro2'][$con].' '.substr($_POST['ncompro'][$con],0,30),0,0,'L',1);//descrip
			$pdf->Cell(45,4,substr(''.$_POST['dterceros'][$con],0,20),0,0,'L',1);//descrip
			$pdf->Cell(10,4,''.$_POST['dcheques'][$con],0,0,'R',1);//descrip
			$pdf->Cell(30,4,''.number_format((float) ($_POST['debitos'][$con] ?? 0),2),0,0,'R',1);//descrip
			$pdf->Cell(30,4,''.number_format((float) ($_POST['creditos'][$con] ?? 0),2),0,0,'R',1);//descrip
			$pdf->ln(4);
		}
		$con=$con+1;
	}
	$pdf->ln(4);
	$pdf->SetFont('Times','B',10);
	$pdf->Cell(138,5,'Total','T',0,'R');
	$pdf->Cell(32,5,''.number_format((float) ($_POST['debnc'] ?? 0),2,".",","),'T',0,'R');
	$pdf->Cell(30,5,''.number_format((float) ($_POST['crednc'] ?? 0),2,".",","),'T',0,'R');
	$pdf->ln(10);
	$v=$pdf->gety();
	$x=$pdf->getx();
	$pdf->cell(1);
	$pdf->Cell(54,8,''.$_SESSION['usuario'],'B',0,'L');
	$pdf->cell(46.5);
	$pdf->Cell(58,8,'','B',0,'L');
	$pdf->ln(8);
	$pdf->Cell(100,5,'ELABORO ',0,0,'L');
	$pdf->Cell(66,5,'REVISO ',0,0,'L');
	$pdf->SetLineWidth(0.4);

	$pdf->Output();
?>