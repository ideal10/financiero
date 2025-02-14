<?php
	require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	require "funciones.inc";
    require 'funcionesSP.inc.php';
	date_default_timezone_set("America/Bogota");
	session_start();
    class Articulo{
        private $linkbd;
        private $strCodigoGrupo;
        private $strCodigoCentro;
        private $strVigencia;
        private $intIdCodigo;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
            $this->strVigencia = vigencia_usuarios($_SESSION['cedulausu']);
        }
        public function getData($id){
            if(!empty($_SESSION)){
                $request = $this->selectDatosEntrada($id);
                return $request;
            }
            die();
        }
        public function selectDatosEntrada($id){
            $this->intIdCodigo = $id;
            $sql = "SELECT *,DATE_FORMAT(fecha,'%d/%m/%Y') as fecha FROM almginventario WHERE codigo = $this->intIdCodigo";
            $request['cabecera'] = mysqli_query($this->linkbd,$sql)->fetch_assoc();
            $tipoMov = $request['cabecera']['tipomov'].$request['cabecera']['tiporeg'];
            $codMov = $request['cabecera']['codmov'];
            $request['cabecera']['entrega'] = mysqli_query(
                $this->linkbd,
                "SELECT doctercero as documento,nomtercero as nombre
                FROM almactoajusteent WHERE tipo_mov = '$tipoMov' AND consecutivo = $codMov")->fetch_assoc();
            $idConsec = $request['cabecera']['consec'];
            $sqlAr = "SELECT *,unspsc as codunspsc,
                    codart as codigo,valorunit as valor,
                    valortotal as total, codcuentacre as credito,
                    cc as centro, concepto as debito, cantidad_entrada as cantidad
                    FROM almginventario_det WHERE tipomov = 1 AND tiporeg='04' AND codigo = $idConsec ORDER BY id_det DESC";
            $articulos = mysqli_fetch_all(mysqli_query($this->linkbd,$sqlAr),MYSQLI_ASSOC);
            $totalArt = count($articulos);
            for ($j=0; $j < $totalArt ; $j++) {
                $idBodega = $articulos[$j]['bodega'];
                $idCentro = $articulos[$j]['centro'];
                $idArticulo = $articulos[$j]['codart'];
                $articulos[$j]['bodega_nombre'] = mysqli_query($this->linkbd,"SELECT nombre FROM almbodegas WHERE id_cc='$idBodega'")->fetch_assoc()['nombre'];
                $articulos[$j]['cc_nombre'] = mysqli_query($this->linkbd,"SELECT nombre FROM centrocosto WHERE id_cc='$idCentro'")->fetch_assoc()['nombre'];
                $articulos[$j]['nombre'] = mysqli_query($this->linkbd,"SELECT nombre FROM almarticulos WHERE CONCAT(grupoinven,codigo) = '$idArticulo'")->fetch_assoc()['nombre'];
            }
            $request['articulos'] = $articulos;
            return $request;
        }
    }
	class MYPDF extends TCPDF
	{
		public function Header()
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="select *from configbasica where estado='S' ";
			//echo $sqlr;
			$res=mysqli_query($linkbd, $sqlr);
			while($row=mysqli_fetch_row($res))
			{
				$nit=$row[0];
				$rs=$row[1];

			}
			//Parte Izquierda
			$this->Image('imagenes/escudo.jpg',  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
			$this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 277, 25, 1,'');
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
            $this->Cell(251,12,"Entrada por ajuste - Gestión de Inventarios",'T',0,'C');


            $this->SetFont('helvetica','B',6);
			$this->SetY(10);
			$this->SetX(257);
			$this->Cell(30,7," SOLICITUD: ".CABECERA['codmov'],"L",0,'L');
			$this->SetY(17);
			$this->SetX(257);
			$this->Cell(35,6," FECHA: ".CABECERA['fecha'],"L",0,'L');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
		}
        public function ColoredTable($data) {
            // Colors, line width and bold font
            $this->SetFillColor(222, 222, 222);
            $this->SetTextColor(000);
            //$this->SetDrawColor(128, 0, 0);
            $this->SetLineWidth(0.3);
            $this->SetFont('helvetica','B',7);
            // Header
            $w = array(20, 40, 20,20,20,20,20,20,20,20,20,17.5,20);
            $header =array(
                "Código",
                "Nombre",
                "Bodega",
                "Centro",
                "Modelo",
                "Marca",
                "Serie",
                "Crédito",
                "Débito",
                "Unidad",
                "Valor",
                "Cantidad",
                "Valor total"
            );
            $num_headers = count($header);
            for ($i=0; $i < $num_headers; $i++) {
                $this->Cell($w[$i], 7, $header[$i], 0, 0, 'C', 1);
            }
            $this->SetFont('helvetica','',6);
            $this->Ln();
            // Color and font restoration
            $this->SetFillColor(245,245,245);
            $this->SetTextColor(0);
            $this->SetFont('');
            // Data
            $fill = 0;
            $total = 0;
            foreach($data as $row) {
                $bodega = $row['bodega'].'-'.$row['bodega_nombre'];
                $centro = $row['cc'].'-'.$row['cc_nombre'];
                $lnNombre = $this->getNumLines($row['nombre'], $w[1]);
                $lnBodega = $this->getNumLines($bodega, $w[2]);
                $lnCentro = $this->getNumLines($centro, $w[3]);
                $max = max($lnNombre,$lnBodega,$lnCentro);
                $alturas = $this->getNumLines($row['nombre'])*10;
                $this->MultiCell($w[0],$alturas,$row['codigo'],0,'C',true,0,'','',true,0,false,true,0,'M',true);
                $this->MultiCell($w[1],$alturas,$row['nombre'],0,'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->MultiCell($w[2],$alturas,$bodega,0,'C',true,0,'','',true,0,false,true,0,'M',true);
                $this->MultiCell($w[3],$alturas,$centro,0,'C',true,0,'','',true,0,false,true,0,'M',true);
                $this->MultiCell($w[4],$alturas,$row['modelo'],0,'C',true,0,'','',true,0,false,true,0,'M',true);
                $this->MultiCell($w[5],$alturas,$row['marca'],0,'C',true,0,'','',true,0,false,true,0,'M',true);
                $this->MultiCell($w[6],$alturas,$row['serie'],0,'C',true,0,'','',true,0,false,true,0,'M',true);
                $this->MultiCell($w[7],$alturas,$row['credito'],0,'C',true,0,'','',true,0,false,true,0,'M',true);
                $this->MultiCell($w[8],$alturas,$row['debito'],0,'C',true,0,'','',true,0,false,true,0,'M',true);
                $this->MultiCell($w[9],$alturas,$row['unidad'],0,'C',true,0,'','',true,0,false,true,0,'M',true);
                $this->MultiCell($w[10],$alturas,'$'.number_format($row['valor'],0,",","."),0,'C',true,0,'','',true,0,false,true,0,'M',true);
                $this->MultiCell($w[11],$alturas,$row['cantidad'],0,'C',true,0,'','',true,0,false,true,0,'M',true);
                $this->MultiCell($w[12],$alturas,'$'.number_format($row['total'],0,",","."),0,'C',true,0,'','',true,0,false,true,0,'M',true);
                $total+=$row['total'];
                $this->Ln();
                if($this->GetY()>160){
                    $this->AddPage();
                }
                $fill=!$fill;
            }
            $this->Cell(array_sum($w), 0, '', '');
            $this->Ln();
            $this->SetFont('helvetica','B',8);
            $this->SetFillColor(245,245,245);
            $this->Cell(array_sum($w)-($w[8]+$w[9]), 6, '', '', 0, 'R');
            $this->Cell($w[count($w)-2], 6, 'TOTAL:', '', 0, 'R');
            $this->Cell($w[count($w)-1], 6, '$'.number_format($total), '', 0, 'R');
            $this->Ln();
            $this->Ln();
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

            $sqlru="SELECT * FROM almginventario WHERE tipomov = '1' AND tiporeg = '04' AND consec = '".CABECERA['consec']."'";
            $respo=mysqli_query($linkbd, $sqlru);
            $rowu=mysqli_fetch_row($respo);
            //echo $rowu[6];

            $sqlrcc="SELECT * FROM `usuarios` WHERE `cc_usu` = '$rowu[6]'";
            $respcc=mysqli_query($linkbd, $sqlrcc);
            $rowcc=mysqli_fetch_row($respcc);
            //echo $rowcc[1];

			$this->Cell(50, 10, 'Hecho por: '.$rowcc[1], 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(70, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$ip, 0, false, 'C',0, '', 0, false, 'T', 'M');
			$this->Cell(80, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(33, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(25, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}
	if($_GET['id']){
        $obj = new Articulo();
        $request = $obj->getData($_GET['id']);
        //dep($request);exit;

        define("CABECERA", $request['cabecera']);
        define("ARTICULOS", $request['articulos']);

        $pdf = new MYPDF('L','mm','Letter', true, 'iso-8859-1', false);
        $pdf->SetDocInfoUnicode (true);
        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('IDEALSAS');
        $pdf->SetTitle('Gestión de Inventarios');
        $pdf->SetSubject('Gestión de Inventarios');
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


        $pdf->SetFillColor(245,245,245);
        $nombre = CABECERA['nombre'];
        $lineas = $pdf->getNumLines($nombre, 211);
        $alturadt=(3*$lineas);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetFont('helvetica','B',7);
        $pdf->cell(17,$alturadt,'Consecutivo:','LTB',0,'L',0);
        $pdf->SetFont('helvetica','',7);
        $pdf->cell(9,$alturadt,''.CABECERA['consec'],'TB',0,'C',0);

        $pdf->cell(0.2);
        $pdf->SetFont('helvetica','B',7);
        $pdf->MultiCell(25,$alturadt,'Descripción: ', 'LBT', 'J', 0, 0, '', '', true, 0, false, true, $alturadt, 'M');
        $pdf->SetFont('helvetica','',7);
        $pdf->MultiCell(226,$alturadt,$nombre,'RBT','L',false,1,'','',true,0,false,true,$alturadt,'M',true);

        $pdf->ln(2);

        $pdf->ColoredTable(ARTICULOS);
        $pdf->ln(5);
        $linkbd = conectar_v7();
        $linkbd -> set_charset("utf8");
        $sqlr="SELECT funcionario, nomcargo FROM firmaspdf_det WHERE idfirmas='6' AND estado ='S'";
        $res=mysqli_query($linkbd,$sqlr);
        $rowCargo=mysqli_fetch_row($res);
        $pdf->SetX(25);

        $v=$pdf->gety();
		if($v>=155)
		{
			$pdf->AddPage();
			$pdf->ln(15);
			$v=$pdf->gety();
		}
        //entrega
        $X1=60;
        $X2=75;
        $pdf->RoundedRect($X1,$v,'80','37','1','1111');
        $alturadef=8;
        $anchodef=15;
        $anchodef2=60;

        $pdf->SetX($X1);
        $pdf->SetFont('helvetica','B',8);
        $pdf->Cell($anchodef,$alturadef,'ENTREGA: ',0,1,'L');
        $pdf->SetFont('helvetica','B',6.2);
        $pdf->SetX($X1);
        $pdf->Cell($anchodef,$alturadef,'Firma: ','',0,'L');
        $pdf->SetX($X2);
        $pdf->Cell($anchodef2,$alturadef,'','B',1,'L');
        $pdf->SetX($X1);
        $pdf->Cell($anchodef,$alturadef,'Nombre: ','',0,'L');
        $pdf->SetX($X2);
        $pdf->Cell($anchodef2,$alturadef,!empty(CABECERA['entrega']) ? CABECERA['entrega']['nombre'] : "",0,1,'L');
        $pdf->SetX($X1);
        $pdf->Cell($anchodef,$alturadef,'CC: ','',0,'L');
        $pdf->SetX($X2);
        $pdf->Cell($anchodef2,$alturadef,!empty(CABECERA['entrega']) ? CABECERA['entrega']['documento'] : "",0,1,'L');

        /*$pdf->Cell($anchodef,$alturadef,'Nombre: ',0,0,'L');
        $pdf->SetX($X2);
        $pdf->Cell($anchodef2,$alturadef,'','B',1,'L');
        $pdf->SetX($X1);
        $pdf->Cell($anchodef,$alturadef,'C.C: ',0,0,'L');
        $pdf->SetX($X2);
        $pdf->Cell($anchodef2,$alturadef,'','B',1,'L');*/
        //recibe
        $X3=150;
        $X4=165;
        $pdf->SetY($v);
        $pdf->RoundedRect($X3,$v,'80','37','1','1111');
        $pdf->SetX($X3);
        $pdf->SetFont('helvetica','B',8);
        $pdf->Cell($anchodef,$alturadef,'RECIBIO: ',0,1,'L');
        $pdf->SetFont('helvetica','B',7);
        $pdf->SetX($X3);
        $pdf->Cell($anchodef,$alturadef,'Firma: ','',0,'L');
        $pdf->SetX($X4);
        $pdf->Cell($anchodef2,$alturadef,'','B',1,'L');
        $pdf->SetX($X3);
        $pdf->Cell($anchodef,$alturadef,'Nombre: ','',0,'L');
        $pdf->SetX($X4);
        $pdf->Cell($anchodef2,$alturadef,$rowCargo[0],0,1,'L');
        $pdf->SetX($X3);
        $pdf->Cell($anchodef,$alturadef,'Cargo: ','',0,'L');
        $pdf->SetX($X4);
        $pdf->Cell($anchodef2,$alturadef,$rowCargo[1],0,1,'L');
        $pdf->Output();
    }
?>


