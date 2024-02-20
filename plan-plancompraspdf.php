<?php
	require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	require "funciones.inc";
	date_default_timezone_set("America/Bogota");
	session_start();
	$val = 0;
	class MYPDF extends TCPDF 
	{
		public function Header() 
		{
			if ($_POST['estado']=='R'){$this->Image('imagenes/reversado02.png',75,41.5,50,15);}
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="select *from configbasica where estado='S' ";
			//echo $sqlr;
			$res=mysqli_query($linkbd, $sqlr);
			while($row=mysqli_fetch_row($res))
			{
				$nit=$row[0];
				$rs=$row[1];
				$nalca=$row[6];
			}
			$detallegreso = $_POST['detallegreso'];
			//Parte Izquierda
			$this->Image('imagenes/escudo.jpg',  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
			$this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 277, 25, 1,'1111');
			$this->Cell(0.1);
			$this->Cell(26,25,'','R',0,'L'); 
			$this->SetY(8);
			$this->SetX(80);
			$this->SetFont('helvetica','B',9);
			$this->Cell(160,15,strtoupper("$rs"),0,0,'C'); 
			$this->SetFont('helvetica','B',7);
			$this->SetY(12);
			$this->SetX(80);
			$this->Cell(160,15,'NIT: '.$nit,0,0,'C');
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',9);			 
			$this->SetY(23);
			$this->SetX(36);
			$this->Cell(251,12,"REPORTE PLAN ANUAL DE ADQUISICIONES",'T',0,'C'); 
			$mov='';
			if(isset($_POST['movimiento']))
			{
				if(!empty($_POST['movimiento']))
				{
					if($_POST['movimiento']=='401'){$mov="DOCUMENTO DE REVERSION";}
				}
			}

			$this->SetFont('helvetica','B',6);
			
			$this->SetY(10);
			$this->SetX(257);
			$this->Cell(35,6.8," FECHA: ".date("d/m/Y"),"L",0,'L');
			$this->SetY(17);
			$this->SetX(257);
			$this->Cell(35,6," VIGENCIA: ".vigencia_usuarios($_SESSION['cedulausu']),"L",0,'L');

			

			/*
			$this->SetFont('helvetica','B',10);
			$this->SetY(15);
			$this->Cell(50.1);
			$this->Cell(149,20,$mov,0,0,'C'); 
			//************************************
			$this->SetFont('helvetica','I',7);
			$this->SetY(27);
			$this->Cell(35);
			//$this->multiCell(110.7,3,''.strtoupper($detallegreso),'T','L');
			$this->multiCell(242,3,'','T','L');
			$this->SetFont('helvetica','B',10);
			$this->SetY(27);
			$this->Cell(237);
			$this->Cell(37.8,14,'','TL',0,'L');
			$this->SetY(27);
			$this->Cell(238);
			$this->Cell(35,5,'NUMERO : '.$_POST['idcomp'],0,0,'L');
			$this->SetY(31);
			$this->Cell(238);
			$this->Cell(35,5,'FECHA: '.$_POST['fecha'],0,0,'L');
			$this->SetY(35);
			$this->Cell(238);
			$this->Cell(35,5,'VIGENCIA: '.$_POST['vigencia'],0,0,'L');
			$this->SetY(27);
			$this->Cell(50.2);
			$this->MultiCell(105.7,4,'',0,'L');		
			*/
			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
		}
		public function Footer() 
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd, $sqlr);
			$user = $_SESSION['nickusu'];	
			$fecha = date("Y-m-d H:i:s");
			$ip = $_SERVER['REMOTE_ADDR'];
			$useri = $_POST['user'];
			while($row=mysqli_fetch_row($resp))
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
			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
			$vardirec $vartelef
			$varemail $varpagiw
			EOD;
			$this->SetFont('helvetica', 'I', 6);
			$this->Cell(277,10,'','T',0,'T');
			$this->ln(2);
			$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);
			//$this->Cell(25, 10, 'Hecho por: '.$useri, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(25, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->SetX(25);
			$this->Cell(107, 10, 'IP: '.$ip, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(35, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(107, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T','M');

			
		}
	}
	ob_start();
	set_time_limit(0);
	ini_set("memory_limit", "256M");
	$pdf = new MYPDF('L','mm','Letter', true, 'UTF-8', false);
	$pdf->SetDocInfoUnicode (true); 
	// set document information
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('IDEALSAS');
	$pdf->SetTitle('REPORTE PLAN ANUAL DE ADQUISICIONES');
	$pdf->SetSubject('REPORTE PLAN ANUAL DE ADQUISICIONES');
	$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
	$pdf->SetMargins(10, 38, 10);// set margins
	$pdf->SetHeaderMargin(38);// set margins
	$pdf->SetFooterMargin(17);// set margins
	$pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
	// set some language-dependent strings (optional)
	if (@file_exists(dirname(__FILE__).'/lang/spa.php')) 
	{
		require_once(dirname(__FILE__).'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}	
	$pdf->AddPage();
		
	$y=$pdf->GetY();	
	$pdf->SetY($y);

	$y=$pdf->GetY();	
	$pdf->SetFillColor(222,222,222);
	$pdf->SetFont('helvetica','B',7);
	//$pdf->SetY($y);
    $pdf->Cell(0.1);
    $pdf->Cell(12,5,'Codigo',0,0,'C',1); 
	$pdf->SetY($y);
	$pdf->Cell(13);
	$pdf->Cell(23,5,'Codigos UNSPSC',0,0,'C',1);
	$pdf->SetY($y);
	$pdf->Cell(37);
	$pdf->Cell(23,5,'Clasificadores ',0,0,'C',1);
	$pdf->SetY($y);
	$pdf->SetFont('helvetica','B',7);
	$pdf->Cell(61);
	$pdf->Cell(50,5,'Descripción',0,0,'C',1);
	$pdf->SetY($y);
	$pdf->Cell(112);
	$pdf->MultiCell(18,5,'Fecha Estimada',0,'C',1,1,'','',true,'',false,true,0,'M',true);
	$pdf->SetY($y);
	$pdf->Cell(131);
    $pdf->MultiCell(22,5,'Duración Estimada',0,'C',1,1,'','',true,'',false,true,0,'M',true);
	$pdf->SetY($y);
	$pdf->Cell(154);
    $pdf->MultiCell(25,5,'Modalidad Selección',0,'C',1,1,'','',true,'',false,true,0,'M',true);
	$pdf->SetY($y);
	$pdf->Cell(180);
	$pdf->MultiCell(25,5,'Fuente',0,'C',1,1,'','',true,'',false,true,0,'M',true);
	$pdf->SetY($y);
	$pdf->Cell(206);
    $pdf->MultiCell(25,5,'Valor Estimado',0,'C',1,1,'','',true,'',false,true,0,'M',true);
    $pdf->SetY($y);
	$pdf->Cell(232);
    $pdf->MultiCell(27,5,'Valor Estimado Vigente Actual',0,'C',1,1,'','',true,'',false,true,0,'M',true);
    $pdf->SetY($y);
	$pdf->Cell(260);
    $pdf->MultiCell(17,5,'Estado',0,'C',1,1,'','',true,'',false,true,0,'M',true);
	$pdf->SetFont('helvetica','',6);
	$cont=0;
	$pdf->ln(1);
	
	$linkbd=conectar_v7();
	$sqlr="SELECT * FROM contraplancompras WHERE vigencia='".vigencia_usuarios($_SESSION['cedulausu'])."' $crit1 $crit2  ORDER BY id ASC";
	$resp = mysqli_query($linkbd,$sqlr);
    while ($row =mysqli_fetch_row($resp)) 
	{
		$fuentes=str_replace("-","\n",$row[9]);
        $comcodigo=str_replace("-","\n",$row[4]);
		$clasificadores=str_replace("-","\n",$row[16]);
		$modalidad = mysqli_fetch_row(mysqli_query($linkbd,"SELECT modalidad FROM contramodalidad WHERE id='$row[8]'"))[0];
		$arrDuracion = explode("/",$row[7]);
        $arrDuracion[0] = intval($arrDuracion[0]);
        $arrDuracion[1] = intval($arrDuracion[1]);
        
        if($arrDuracion[0]>0)$duracion = $arrDuracion[0]." dias";
        if($arrDuracion[1]>0)$duracion = $arrDuracion[1]." meses";
        if($arrDuracion[1]>0 && $arrDuracion[0]>0)$duracion = $arrDuracion[0]." dias ".$arrDuracion[1]." meses";
		
		$sqlr3="SELECT nombre FROM ccpet_fuentes_cuipo WHERE version=(SELECT MAX(version) FROM ccpet_fuentes_cuipo) AND codigo_fuente = '$row[9]'";
		$row3 =mysqli_fetch_row(mysqli_query($linkbd,$sqlr3));
		switch($row[14])
		{
			case 'S':	$estados='Activo';break;
			case 'A':	$estados='Ligado';break;
			case 'N':	$estados='Inactivo';
		}
        if($vv>=170)
        { 
            $pdf->AddPage();
            $vv=$pdf->gety();
        }
        if ($con%2==0){$pdf->SetFillColor(255,255,255);}
        else {$pdf->SetFillColor(245,245,245);}
        $primul=$comcodigo;
        $quinto=$clasificadores;
        $segmul=strtoupper($row[5]);
        $termul=strtoupper($modalidad);
        $cuamul=strtoupper($fuentes);
        $lineaspro = $pdf-> getNumLines($primul, 23);
        $lineasprog = $pdf->getNumLines($segmul, 51);
        $lineascc = $pdf->getNumLines($termul, 30);
        $lineasfuente = $pdf ->getNumLines($cuamul, 30);
		
        /* echo $lineaspro."<br>";
        echo $lineasprog."<br>";
        echo $lineascc."<br>";
        echo $lineasfuente."<br>";
        echo "Cambia <br>"; */
        $valorMax = max($lineaspro,$lineasprog,$lineascc,$lineasfuente);
		
        //echo $valorMax." valor max <br>";
        $altura = $valorMax * 3;
        /* if($tamArray === 1){
            $altura = $valorMax * 5;
        } */
        //var_dump($segmul);exit;
        //echo $altura."<br>";

        $pdf->cell(0.2);
        $pdf->MultiCell(12,$altura,$row[0],0,'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(24,$altura,$primul,0,'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(24,$altura,$quinto,0,'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(51,$altura,$segmul,0,'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(19,$altura,date('d/m/Y',strtotime($row[6])),0,'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(23,$altura,$duracion,0,'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(26,$altura,$termul,0,'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(26,$altura,$cuamul,0,'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(26,$altura,'$'.number_format($row[10],2),0,'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(29,$altura,'$'.number_format($row[11],2),0,'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(17,$altura,$estados,0,'C',true,1,'','',true,0,false,true,0,'M',true);
        $con++;
		//if($con == 87)break;
	}
	//$pdf->ln(4);
	//echo $pdf->GetY();
	/*
	$pdf->ln(15);
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlr="select id_cargo,id_comprobante from pptofirmas where id_comprobante='8' and vigencia='".$_POST['vigencia']."'";
	$res=mysqli_query($linkbd, $sqlr);
	while($row=mysqli_fetch_assoc($res))
	{
		if($row["id_cargo"]=='0')
		{
			$_POST['ppto'][]=buscatercero($_POST['tercero']);
			$_POST['nomcargo'][]='BENEFICIARIO';
		}
		else
		{
			$sqlr1="select cedulanit,(select nombrecargo from planaccargos where codcargo='".$row["id_cargo"]."') from planestructura_terceros where codcargo='".$row["id_cargo"]."' and estado='S'";
			$res1=mysqli_query($linkbd, $sqlr1);
			$row1=mysqli_fetch_row($res1);
			$_POST['ppto'][]=buscar_empleado($row1[0]);
			$_POST['nomcargo'][]=$row1[1];
		}
	}
	for($x=0;$_POST['ppto'] != null && $x<count($_POST['ppto']);$x++)
	{
		$pdf->ln(6);
		$v=$pdf->gety();
		if($v>=180)
		{ 
			$pdf->AddPage();
			$pdf->ln(15);
			$v=$pdf->gety();
		}
		$pdf->setFont('times','B',7);
		
		if (($x%2)==0) 
		{
			if(isset($_POST['ppto'][$x+1]))
			{
				$pdf->Line(40,$v,130,$v);
				$pdf->Line(170,$v,260,$v);
				$v2=$pdf->gety();
				$pdf->Cell(150,4,''.$_POST['ppto'][$x],0,1,'C',false,0,0,false,'T','C');
				$pdf->Cell(150,4,''.$_POST['nomcargo'][$x],0,1,'C',false,0,0,false,'T','C');
				$pdf->SetY($v2);
				$pdf->Cell(410,4,''.$_POST['ppto'][$x+1],0,1,'C',false,0,0,false,'T','C');
				$pdf->Cell(410,4,''.$_POST['nomcargo'][$x+1],0,1,'C',false,0,0,false,'T','C');
				
			}
			else
			{
				$v = $v + 5;
				$pdf->ln(5);
				
				$pdf->Line(105,$v,195,$v);
				$pdf->Cell(280,4,''.$_POST['ppto'][$x],0,1,'C',false,0,0,false,'T','C');
				$pdf->Cell(280,4,''.$_POST['nomcargo'][$x],0,0,'C',false,0,0,false,'T','C');
			}
			$v3=$pdf->gety();
		}
		$pdf->SetY($v3);
		$pdf->SetFont('helvetica','',7);
	}
	*/
	ob_end_clean();
	$pdf->Output();
?> 


