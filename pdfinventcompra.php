<?php
	require('fpdf.php');
	require('comun.inc');
	require('funciones.inc');
	session_start();
	$nomuser = $_SESSION['usuario'];
	date_default_timezone_set("America/Bogota");
	$linkbd = conectar_bd();
	$linkbd_v7 = conectar_v7();
	$linkbd_v7 -> set_charset("utf8");
	class PDF extends FPDF
	{
		function Header()//Cabecera de página
		{
			$linkbd_v7 = conectar_v7();
			$linkbd_v7 -> set_charset("utf8");
			$sqlr="select *from configbasica where estado='S'";
			$res = mysqli_query($linkbd_v7, $sqlr);
			while($row = mysqli_fetch_row($res))
			{
				$nit=$row[0];
				$rs=$row[1];
			}
			//Parte Izquierda
			$this->Image('imagenes/eng.jpg',23,10,25,25);
			$this->SetFont('Arial','B',10);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 260, 38, 5,'' );
			$this->Cell(0.1);
			$this->Cell(50,38,'','R',0,'C'); 
			$this->SetY(31);
			$this->Cell(0.1);
			$this->Cell(50,15,''.$rs,0,0,'C'); 
			$this->SetFont('Arial','B',8);
			$this->SetY(35);
			$this->Cell(0.1);
			$this->Cell(50,15,''.$nit,0,0,'C'); //Cuadro Izquierda
			$this->SetFont('Arial','B',14);
			$this->SetY(7);
			$this->Cell(50.1);
			if($_POST['tipomov']==1)
			{
				$this->Cell(149,20,'Entrada de almacen',0,1,'C');
			}
			else
			{
				if($_POST['tipomov']==2)
				{
					$this->Cell(149,31,'Salida',0,1,'C');
				}
				else
				{
					if($_POST['tipomov']==3)
					{
						$this->Cell(149,31,'Reversion de Entrada',0,1,'C');
					}
					else
					{
						if($_POST['tipomov']==4)
						{
							$this->Cell(149,31,'Reversion de Salida'.$_POST['tipomov'],0,1,'C');
						}
					}
				}
			}
			$this->SetY(8);
			$this->Cell(50.1);
			$this->Cell(149,20,''.$_POST['ntipoentra'],0,0,'C'); 
			$this->SetFont('Arial','B',10);
			$this->SetY(27);
			$this->Cell(50.2);
			$this->multiCell(209.5,4,''.$_POST['nombre'],'T','L');
			$this->SetY(10);
			$this->Cell(222.1);
			$this->Cell(37.8,17,'','L',0,'L');
			$this->SetFont('Arial','B',8);
			$this->SetY(12);
			$this->Cell(223);
			$this->Cell(35,5,'NUMERO : '.$_POST['numero'],0,0,'L');
			$this->SetY(16);
			$this->Cell(223);
			$this->Cell(35,5,'SOLICITUD : '.$_POST['docum'],0,0,'L');
			$this->SetY(20);
			$this->Cell(223);
			$this->Cell(35,5,'FECHA: '.date('d-m-Y',strtotime($_POST['fecha'])),0,0,'L');
			$this->SetY(27);
			$this->Cell(50.2);
			$this->MultiCell(110.7,4,'',0,'L');
			if($_POST['tipomov']==1)
			{
				$this->ln(4);
				$fec = explode("/", $_POST['fecha']);
				$sqlr = "SELECT tercero FROM ccpetrp WHERE consvigencia = '".$_POST['docum']."' AND vigencia = $fec[2] ";
				$res = mysqli_query($linkbd_v7, $sqlr);
				$row = mysqli_fetch_row($res);
				$nresul = buscatercero($row[0]);
				$sqlrTer = "SELECT direccion, depto, mnpio FROM terceros  WHERE cedulanit = '$row[0]'";
				$resTer = mysqli_query($linkbd_v7, $sqlrTer);
				$rowTer = mysqli_fetch_row($resTer);
				$this->SetFont('Arial','B',10);
				$this->Cell(30,34,'Proveedor: ',0,0,'L');
				$this->SetFont('Arial','',10);
				$this->Cell(125,34,$nresul,0,0,'L');
				$this->ln(2);
				$this->SetFont('Arial','B',10);
				$this->Cell(30,40,'Nit/Cedula: ',0,0,'L');
				$this->SetFont('Arial','',10);
				$this->Cell(125,40,$row[0],0,0,'L');
				$this->ln(2);
				$this->SetFont('Arial','B',10);
				$this->Cell(30,46,'Direccion: ',0,0,'L');
				$this->SetFont('Arial','',10);
				$this->Cell(125,46,$rowTer[0],0,0,'L');
				$sqlrCiudad = "SELECT nom_mnpio FROM danemnpio WHERE danedpto = '$rowTer[1]' AND danemnpio = '$rowTer[2]'";
				$resCiudad = mysqli_query($linkbd_v7, $sqlrCiudad);
				$rowCiudad = mysqli_fetch_row($resCiudad);
				$this->ln(2);
				$this->SetFont('Arial','B',10);
				$this->Cell(30,52,'Ciudad: ',0,0,'L');
				$this->SetFont('Arial','',10);
				$this->Cell(125,52,$rowCiudad[0],0,0,'L');
			}
			$this->ln(14);
			$this->line(10.1,72,269,72);
			$this->RoundedRect(10,73, 260, 9, 1.2,'' );	
			$this->SetFont('Arial','B',9);
			$this->SetY(55);
			$this->Cell(15,45,'Item ',0,0,'C'); 
			$this->SetY(55);
			$this->Cell(7);
			$this->Cell(30,45,'UNSPSC ',0,0,'C'); 
			$this->SetY(55);
			$this->Cell(26);
			$this->Cell(55,45,'Codigo Articulo',0,0,'C');
			$this->SetY(55);
			$this->Cell(80.1);
			$this->Cell(41,45,'Nombre del Articulo',0,0,'C');
			$this->SetY(55);
			$this->Cell(110.1);
			$this->Cell(75,45,'Cantidad',0,0,'C');
			$this->SetY(55);
			$this->Cell(155.1);
			$this->Cell(31,45,'U. Medida',0,0,'C');
			$this->SetY(55);
			$this->Cell(182.1);
			$this->Cell(31,45,'Vr.Unitario',0,0,'C');
			$this->SetY(55);
			$this->Cell(198);
			$this->Cell(62,45,'Vr.Total',0,0,'C');
			$this->line(10.1,83,269,83);
			$this->ln(4);
		}
		function Footer()//Pie de página
		{
			$this->SetY(-15);
			$this->SetFont('Arial','I',10);
			$this->Cell(0,10,'Pagina '.$this->PageNo().' de {nb}',0,0,'R'); // el parametro {nb} 
		}
	}
	$pdf=new PDF('L','mm','Letter'); 
	$pdf->AliasNbPages();
	$pdf->AddPage();
	$pdf->SetFont('Times','',8);
	$pdf->SetAutoPageBreak(true,20);
	$pdf->SetY(65);
	$con=0;
	$total=0;
	$sql=  "SELECT almginventario_det.unspsc, almginventario_det.codart, almarticulos.nombre, almginventario_det.cantidad_entrada,almginventario_det.cantidad_salida, almginventario_det.valorunit, almginventario_det.valortotal,almginventario_det.unidad FROM almginventario_det INNER JOIN almarticulos ON almginventario_det.codart=CONCAT(almarticulos.grupoinven, almarticulos.codigo) WHERE almginventario_det.codigo='".$_POST['numero']."' AND almginventario_det.tipomov='".$_POST['tipomov']."' AND almginventario_det.tiporeg='".$_POST['entr']."' ORDER BY almginventario_det.codart";
	$res = mysqli_query($linkbd_v7, $sql);
	$cant = 0;
	$cont = 1;
	$pdf->ln(15);
	while($row = mysqli_fetch_array($res))
	{
		$pdf->ln(5);
		$v = $pdf->gety();
		if($v >= 160)
		{
			$pdf->AddPage();
			$pdf->ln(10);
			$v = $pdf->gety();
		}
		if ($con%2==0)
		{
			$pdf->SetFillColor(255,255,255);
		}
		else
		{
			$pdf->SetFillColor(245,245,245);
		}
		$cant=$row[3];
		if($cant==0)
		{
			$cant = $row[4];
		}
		$pdf->SetY($v);
		$pdf->Cell(2);
		$pdf->Cell(15,4,$cont,0,0,'L',1);//descrip
		$pdf->Cell(30,4,$row[0],0,0,'L',1);//descrip
		$pdf->Cell(30,4,$row[1],0,0,'L',1);//descrip
		$pdf->MultiCell(63,4,$row[2],0,'L',true);//descrip
		$pdf->SetY($v);
		$pdf->SetX(155);
		$pdf->Cell(24,4,$cant,0,0,'L',1);//descrip
		$pdf->Cell(8,4,$row[7],0,0,'R',1);//descrip
		$pdf->Cell(30,4,number_format($row[5]),0,0,'R',1);//descrip
		$pdf->Cell(30,4,number_format($row[6]),0,1,'R',1);//descrip
		$total=$total+$row[6];
		$con=$con+1;
		$cont+=1;
		$w=$pdf->gety();
		$pdf->SetY($w);
	}
	$pdf->ln(4);
	$v=$pdf->gety();
	$x=$pdf->getx();
	$pdf->line(10.1,$v-2,269,$v-2);
	$pdf->Cell(185);
	$pdf->SetFont('Arial','B',9);
	$pdf->Cell(30,4,'Total',0,0,'C');
	$pdf->Cell(26,4,''.number_format($total),0,1,'C');
	$pdf->ln(3);
	if($_POST['tipomov']==1)
	{
		$v=$pdf->gety();
		if($v>=160)
		{
			$pdf->AddPage();
			$pdf->ln(10);
			$v=$pdf->gety();
		}
		$fec = explode("-", $_POST['fecha']);
		$sqlr="select id_cargo,id_comprobante from pptofirmas where id_comprobante='26' and vigencia='".$fec[0]."'";
		$res=mysqli_query($linkbd_v7, $sqlr);
		while($row=mysqli_fetch_assoc($res))
		{
			$sqlr1="select cedulanit,(select nombrecargo from planaccargos where codcargo='".$row["id_cargo"]."') from planestructura_terceros where codcargo='".$row["id_cargo"]."' and estado='S'";
			$res1=mysqli_query($linkbd_v7, $sqlr1);
			$row1=mysqli_fetch_row($res1);
			$nombreAlmacenista = buscatercero($row1[0]);
			$cedulaAlmacenista = $row1[0];
			$nomcargo = $row1[1];
		}
		$x=$pdf->getx();
		$pdf->RoundedRect($x+7, $v, 120 , 32, 1.2,'' );
		$pdf->Cell(8);
		$pdf->Cell(125,6,'RESPONSABLE: ',0,0,'L');
		$pdf->ln(8.5);
		$pdf->Cell(8);
		$pdf->Cell(125,6,'Firma: ',0,0,'L');
		$w=$pdf->gety();
		$pdf->line(45,$w+4,120,$w+4);
		$pdf->ln(5.5);
		$pdf->Cell(8);
		$pdf->Cell(30,6,'Nombre: ',0,0,'L');
		$w=$pdf->gety();
		$pdf->SetFont('Arial','',8);
		$pdf->Cell(125,6,$nombreAlmacenista,0,0,'L');
		$pdf->ln(5.5);
		$pdf->Cell(8);
		$pdf->SetFont('Arial','B',9);
		$pdf->Cell(30,6,'C.C: ',0,0,'L');
		$w=$pdf->gety();
		$pdf->SetFont('Arial','',8);
		$pdf->Cell(125,6,$cedulaAlmacenista,0,0,'L');
		$pdf->ln(5.5);
		$pdf->Cell(8);
		$pdf->SetFont('Arial','B',9);
		$pdf->Cell(30,6,'Cargo: ',0,0,'L');
		$w=$pdf->gety();
		$pdf->SetFont('Arial','',8);
		$pdf->Cell(125,6,$nomcargo,0,0,'L');
		$pdf->ln(5.5);
		for($x=0; $x<$_GET['beneficiario'];$x++)
		{
			if($x == 0){$nombretercero = $_POST['nombre2'];$numcc = $_POST['doctercero'];}
			else{$nombretercero = '';$numcc = '';}
			$v=$pdf->gety();
			if($v>=160)
			{
				$pdf->AddPage();
				$pdf->ln(10);
				$v=$pdf->gety();
			}
			$x=$pdf->getx();
			$pdf->RoundedRect($x+7, $v, 120 , 32, 1.2,'' );
			$pdf->RoundedRect($x+130, $v, 120 , 32, 1.2,'' );
			$pdf->Cell(8);
			$pdf->Cell(125,6,'ENTREGA: ',0,0,'L');
			$pdf->Cell(200,6,'RECIBIO: ',0,0,'L');
			$pdf->ln(5.5);
			$pdf->Cell(8);
			$pdf->Cell(125,6,'Firma: ',0,0,'L');
			$pdf->Cell(125,6,'Firma: ',0,0,'L');
			$w=$pdf->gety();
			$pdf->line(35,$w+4,100,$w+4);
			$pdf->line(160,$w+4,225,$w+4);
			$pdf->ln(5.5);
			$pdf->Cell(8);
			$pdf->Cell(125,6,"Nombre: ",0,0,'L');
			$pdf->Cell(16,"Nombre:",0,0,'L');
			$pdf->Cell(100,6,$nombretercero,0,0,'L');
			$w=$pdf->gety();
			$pdf->line(35,$w+4,100,$w+4);
			$pdf->line(160,$w+4,225,$w+4);
			$pdf->ln(5.5);
			$pdf->Cell(8);
			$pdf->Cell(125,6,'C.C: ',0,0,'L');
			$pdf->Cell(16,6,"C.C:",0,0,'L');
			$pdf->Cell(100,6,$numcc,0,0,'L');
			$w=$pdf->gety();
			$pdf->line(35,$w+4,100,$w+4);
			$pdf->line(160,$w+4,225,$w+4);
			$pdf->ln(5.5);
			$pdf->Cell(8);
			$pdf->Cell(125,6,'Cargo: ',0,0,'L');
			$pdf->Cell(200,6,'Cargo: ',0,0,'L');
			$w=$pdf->gety();
			$pdf->line(35,$w+4,100,$w+4);
			$pdf->line(160,$w+4,225,$w+4);
			$pdf->ln(5.5);
		}
	}
	else
	{
		$v=$pdf->gety();
		if($v>=160)
		{
			$pdf->AddPage();
			$pdf->ln(10);
			$v=$pdf->gety();
		}
		$nombretercero = $_POST['nombre2'];
		$numcc = $_POST['doctercero'];
		$x=$pdf->getx();
		$pdf->RoundedRect($x+7, $v, 120 , 32, 1.2,'' );
		$pdf->RoundedRect($x+130, $v, 120 , 32, 1.2,'' );
		$pdf->Cell(8);
		$pdf->Cell(125,6,'ENTREGA: ',0,0,'L');
		$pdf->Cell(200,6,'RECIBIO: ',0,0,'L');
		$pdf->ln(5.5);
		$pdf->Cell(8);
		$pdf->Cell(125,6,'Firma: ',0,0,'L');
		$pdf->Cell(125,6,'Firma: ',0,0,'L');
		$w=$pdf->gety();
		$pdf->line(35,$w+4,100,$w+4);
		$pdf->line(160,$w+4,225,$w+4);
		$pdf->ln(5.5);
		$pdf->Cell(8);
		$pdf->Cell(125,6,'Nombre:',0,0,'L');
		$pdf->Cell(16,6,"Nombre:",0,0,'L');
		$pdf->Cell(100,6,$nombretercero,0,0,'L');
		$w=$pdf->gety();
		$pdf->line(35,$w+4,100,$w+4);
		$pdf->line(160,$w+4,225,$w+4);
		$pdf->ln(5.5);
		$pdf->Cell(8);
		$pdf->Cell(125,6,'C.C: ',0,0,'L');
		$pdf->Cell(16,6,"C.C:",0,0,'L');
		$pdf->Cell(100,6,$numcc,0,0,'L');
		$w=$pdf->gety();
		$pdf->line(35,$w+4,100,$w+4);
		$pdf->line(160,$w+4,225,$w+4);
		$pdf->ln(5.5);
		$pdf->Cell(8);
		$pdf->Cell(125,6,'Cargo: ',0,0,'L');
		$pdf->Cell(200,6,'Cargo: ',0,0,'L');
		$w=$pdf->gety();
		$pdf->line(35,$w+4,100,$w+4);
		$pdf->line(160,$w+4,225,$w+4);
		$pdf->ln(5.5);
		$contabene = $_GET['beneficiario']-1;
		for($z=0; $z<$contabene;$z++)
		{
			$v=$pdf->gety();
			if($v>=160)
			{
				$pdf->AddPage();
				$pdf->ln(10);
				$v=$pdf->gety();
			}
			$x=$pdf->getx();
			if($contabene%2=='0')
			{
				$pdf->RoundedRect($x+7, $v, 120 , 32, 1.2,'' );
				$pdf->RoundedRect($x+130, $v, 120 , 32, 1.2,'' );
				$pdf->Cell(8);
				$pdf->Cell(125,6,'ENTREGA: ',0,0,'L');
				$pdf->Cell(200,6,'RECIBIO: ',0,0,'L');
				$pdf->ln(5.5);
				$pdf->Cell(8);
				$pdf->Cell(125,6,'Firma: ',0,0,'L');
				$pdf->Cell(125,6,'Firma: ',0,0,'L');
				$w=$pdf->gety();
				$pdf->line(35,$w+4,100,$w+4);
				$pdf->line(160,$w+4,225,$w+4);
				$pdf->ln(5.5);
				$pdf->Cell(8);
				$pdf->Cell(125,6,"Nombre:",0,0,'L');
				$pdf->Cell(16,6,"Nombre: ",0,0,'L');
				$pdf->Cell(100,6,$nombretercero,0,0,'L');
				$w=$pdf->gety();
				$pdf->line(35,$w+4,100,$w+4);
				$pdf->line(160,$w+4,225,$w+4);
				$pdf->ln(5.5);
				$pdf->Cell(8);
				$pdf->Cell(125,6,'C.C: ',0,0,'L');
				$pdf->Cell(200,6,"C.C:",0,0,'L');
				$pdf->Cell(100,6,$numcc,0,0,'L');
				$w=$pdf->gety();
				$pdf->line(35,$w+4,100,$w+4);
				$pdf->line(160,$w+4,225,$w+4);
				$pdf->ln(5.5);
				$pdf->Cell(8);
				$pdf->Cell(125,6,'Cargo: ',0,0,'L');
				$pdf->Cell(200,6,'Cargo: ',0,0,'L');
				$w=$pdf->gety();
				$pdf->line(35,$w+4,100,$w+4);
				$pdf->line(160,$w+4,225,$w+4);
				$pdf->ln(5.5);
				$z=$z+1;
			}
			else
			{
				if($contabene-$z < '2')
				{
					$pdf->RoundedRect($x+7, $v, 120 , 22, 1.2,'' );
					$pdf->Cell(8);
					$pdf->Cell(125,6,'RECIBIO: ',0,0,'L');
					$pdf->ln(5.5);
					$pdf->Cell(8);
					$pdf->Cell(125,6,'Firma: ',0,0,'L');
					$w=$pdf->gety();
					$pdf->line(30,$w+4,80,$w+4);
					$pdf->ln(5.5);
					$pdf->Cell(8);
					$pdf->Cell(16,6,"Nombre:",0,0,'L');
					$pdf->Cell(100,6,$nombretercero,0,0,'L');
					$w=$pdf->gety();
					$pdf->line(35,$w+4,130,$w+4);
					$pdf->ln(5.5);
					$pdf->Cell(8);
					$pdf->Cell(16,6,"C.C:",0,0,'L');
					$pdf->Cell(100,6,$numcc,0,0,'L');
					$pdf->line(50,$w+4,130,$w+4);
					$pdf->ln(10);
				}
				else
				{
					$pdf->RoundedRect($x+7, $v, 120 , 22, 1.2,'' );
					$pdf->RoundedRect($x+130, $v, 120 , 22, 1.2,'' );
					$pdf->Cell(8);
					$pdf->Cell(125,6,'RECIBIO: ',0,0,'L');
					$pdf->Cell(200,6,'RECIBIO: ',0,0,'L');
					$pdf->ln(5.5);
					$pdf->Cell(8);
					$pdf->Cell(125,6,'Firma: ',0,0,'L');
					$pdf->Cell(125,6,'Firma: ',0,0,'L');
					$w=$pdf->gety();
					$pdf->line(30,$w+4,80,$w+4);
					$pdf->line(155,$w+4,210,$w+4);
					$pdf->ln(5.5);
					$pdf->Cell(8);
					$pdf->Cell(125,6,"Nombre:",0,0,'L');
					$pdf->Cell(16,6,"Nombre:",0,0,'L');
					$pdf->Cell(100,6,$nombretercero,0,0,'L');
					$w=$pdf->gety();
					$pdf->line(35,$w+4,130,$w+4);
					$pdf->line(250,$w+4,160,$w+4);
					$pdf->ln(5.5);
					$pdf->Cell(8);
					$pdf->Cell(125,6,'C.C: ',0,0,'L');
					$pdf->Cell(16,6,"C.C:",0,0,'L');
					$pdf->Cell(100,6,$numcc,0,0,'L');
					$pdf->line(50,$w+4,130,$w+4);
					$pdf->ln(10);
					$z=$z+1;
				}
			}
		}
	}

$pdf->Output();
?> 