<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
//V 1000 12/12/16

require_once "tcpdf/tcpdf.php";
require('comun.inc');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
//*****las variables con los contenidos***********
class MYPDF extends TCPDF{
    //Cabecera de página
    public function Header() {
        $linkbd=conectar_v7();
        $sqlr="select *from configbasica where estado='S'";
        //echo $sqlr;
        $res=mysqli_query($linkbd,$sqlr);
        while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
        $nit=$row[0];
        $rs=$row[1];
        }
            if ($_POST['estadoc']=='ANULADO'){
                $this->Image('imagenes/anulado.jpg',50,15,100,40);
            }
        //Parte Izquierda
            $this->Image(App\Storage\Branding::path('imagenes/eng.jpg'),18,12,30,30);
            $this->SetFont('Helvetica','B',12);
            $this->SetY(10);
            $this->RoundedRect(10, 10, 195, 31, 2,'' );
            $this->Cell(0.1); //Cuadro Izquierdawsx
            $this->Cell(50,31,'','R',0,'L');
            $this->SetY(5);
            $this->Cell(0.1);
            $this->Cell(200,16,''.$rs,0,0,'C');

            $this->SetFont('Helvetica','B',8);
            $this->SetY(15);
            $this->Cell(0.1);
            $this->Cell(200,4,''.$nit,0,0,'C');

            //*****************************************************************************************************************************
            $this->SetFont('Helvetica','B',12);
            $this->SetY(10);
            $this->Cell(50.1);
            $this->Cell(145,31,'',0,1,'C');


            $this->SetY(10);
            $this->Cell(50.1);
            $this->Cell(107,26,'RECIBO LIQUIDACION RECAUDOS',0,0,'C');
            //************************************
            $this->SetFont('Helvetica','B',10);

            $this->SetY(26);
            $this->Cell(157.1);
            $this->Cell(38,15,'','LT',0,'L');

            $this->SetFont('Helvetica','B',10);

            $this->SetY(26);
            $this->Cell(50.2);
            $this->multiCell(107,7,'','T','L');

            $this->SetY(27);
            $this->Cell(158);
            $this->Cell(35,5,'NUMERO : '.$_POST['idcomp'],0,0,'L');
            $this->SetY(35);
            $this->Cell(158);
            $this->Cell(35,5,'FECHA: '.$_POST['fecha'],0,0,'L');


    }
    //Pie de página
    public function Footer(){
        $linkbd = conectar_v7();
        $linkbd->set_charset("utf8");
        $sqlr = "SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
        $resp = mysqli_query($linkbd, $sqlr);
        $user = $_SESSION['nickusu'];
        $fecha = date("Y-m-d H:i:s");
        $ip = $_SERVER['REMOTE_ADDR'];
        while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
            $direcc = strtoupper($row[0]);
            $telefonos = $row[1];
            $dirweb = strtoupper($row[3]);
            $coemail = strtoupper($row[2]);
        }
        if ($direcc != '') {
            $vardirec = "Dirección: $direcc, ";
        } else {
            $vardirec = "";
        }
        if ($telefonos != '') {
            $vartelef = "Telefonos: $telefonos";
        } else {
            $vartelef = "";
        }
        if ($dirweb != '') {
            $varemail = "Email: $dirweb, ";
        } else {
            $varemail = "";
        }
        if ($coemail != '') {
            $varpagiw = "Pagina Web: $coemail";
        } else {
            $varpagiw = "";
        }

        $txt = <<<EOD
			$vardirec $vartelef
			$varemail $varpagiw
			EOD;
        $this->SetFont('helvetica', 'I', 5);
        $this->Cell(190, 7, '', 'T', 0, 'T');
        $this->ln(1);
        $this->Write(0, $txt, '', 0, 'C', true, 0, false, false, 0);
        //$this->Cell(12, 7, 'Hecho por: '.$useri, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(15, 7, 'Impreso por: ' . $user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(57, 7, 'IP: ' . $ip, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(50, 7, 'Fecha: ' . $fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(54, 7, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(25, 7, 'Pagina ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
// set a barcode on the page footer
$pdf->setBarcode(date('Y-m-d H:i:s'));
// define barcode style
$pdf->SetFooterMargin(15);
$pdf->AddPage();

$pdf->SetAutoPageBreak(true,20);

$pdf->SetFont('Helvetica','B',10);

//cuadro

//$pdf->cell(195,22,'',1,0);
$pdf->SetFillColor(255,255,255);
$pdf->SetY(50);
$pdf->cell(0.2);
$pdf->cell(35,5,'CONTRIBUYENTE: ',0,0,'L',1);
$pdf->SetFont('Helvetica','',10);
$pdf->cell(165,5,''.substr(ucwords(strtolower($_POST['ntercero'])),0,100),0,0,'L',1);


$pdf->SetY(55);
$pdf->cell(0.2);
$pdf->SetFillColor(245,245,245);
$pdf->SetFont('Helvetica','B',10);
$pdf->cell(35,5,'C.C. o NIT: ',0,0,'L',1);
$pdf->SetFont('Helvetica','',10);
$pdf->cell(165.5,5,''.$_POST['tercero'],0,0,'L',1);

$pdf->SetFillColor(255,255,255);
$pdf->SetY(60);
$pdf->cell(0.2);
$pdf->SetFont('Helvetica','B',10);
$pdf->cell(35,5,'CONCEPTO: ',0,0,'L',1);
$pdf->SetFont('Helvetica','',10);
$pdf->cell(165,5,''.substr(ucwords(strtolower($_POST['concepto'])),0,100),0,0,'L',1);

$pdf->SetY(65);
$pdf->cell(0.2);
$pdf->SetFillColor(245,245,245);
$pdf->SetFont('Helvetica','B',10);
$pdf->cell(35,5,'LA SUMA DE: ',0,0,'L',1);
$pdf->SetFont('Helvetica','',8);
$pdf->cell(165,5,''.$_POST['letras'],0,0,'L',1);

$pdf->SetY(75);
$pdf->cell(0.2);
$pdf->SetFillColor(245,245,245);
$pdf->cell(0.01);
$pdf->SetFont('Helvetica','B',10);

$pdf->RoundedRect(10, 49 ,195 , 22, 2,'' );

$pdf->ln(4);
$pdf->cell(156,5,'DESCRIPCION ','B',0,'C',0);
$pdf->cell(39,5,'VALOR ','LB',1,'C',0);
$pdf->ln(1);
$pdf->cell(0.1);
$pdf->SetFont('Helvetica','I',10);
$con=0;
//while ($con<<count($_POST[balan]))
while ($con<10){
    if ($con%2==0) {$pdf->SetFillColor(245,245,245); }
    else {$pdf->SetFillColor(255,255,255); }
	if ($_POST['dcoding'][$con]!='') {
        $pdf->Cell(156,4,''.$_POST['dcoding'][$con]." - ".substr(ucwords(strtolower($_POST['dncoding'][$con])),0,70),0,0,'L',1);//descrip
        $pdf->Cell(39,4,''.number_format((float) ($_POST['dvalores'][$con] ?? 0),2),0,0,'R',1);
	}else {
		$pdf->Cell(156,4,'',0,0,'L',1);//descrip
	    $pdf->Cell(39,4,'',0,0,'L',1);
	}
	$pdf->ln(4);
    $con=$con+1;
}

$niy=$pdf->Gety();
$pdf->RoundedRect(10, 73 ,195 ,$niy-73 , 2,'' );
$pdf->ln();

$pdf->SetFont('Helvetica','I',8);
$pdf->cell(156,8,"PAGUE","LRT",0,"R");
$pdf->cell(20,8,"FECHA","LRT",0,'C');
$pdf->cell(19,8,"VALOR","LRT",0,'C');
$pdf->ln();
$pdf->cell(156,8,"HASTA","LRB",0,"R");
$pdf->cell(20,8,$_POST['fecha'],"LRB",0,'R');
$pdf->cell(19,8,'$'.$_POST['totalcf'],"LRB",0,'R');

$sqlr = "SELECT codigo, codini FROM codigosbarras WHERE estado='S' AND tipo='04'";
$res = ($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
$fecdi = explode('-', $_POST['fecha']);
$codini = $res['codini'];
$cod01 = $res['codigo'];//codigo GS1 Asignado
$cod02 = date("Y"); //codigo tipo recaudo
$cod03 = str_pad($_POST['idcomp'], 4, "0", STR_PAD_LEFT);//Numero Liquidacion
//$cod04="$fecdi[0]$fecdi[1]".substr($fecdi[2],-2);//fecha de Liquidacion
$cod04 = "";
$cod05 = "";//codigo cuenta bancaria
$cod06 = str_pad($_POST['totalc'], 10, "0", STR_PAD_LEFT);//total a pagar
$cod07 = "$fecdi[0]$fecdi[1]$fecdi[2]";//fecha limite
$codtotn = "($codini)$cod01(8020)$cod02$cod03$cod04$cod05(3900)$cod06(96)$cod07";
$codtot = chr(241) . $codini . $cod01 . "8020" . "$cod02$cod03$cod04$cod05" . chr(241) . "3900" . $cod06 . chr(241) . "96" . $cod07;

$pdf->ln(8);
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('dejavusans', '', 7);
$pdf->multicell(190, 4, 'Contra la presente liquidación procede el recurso de reconsideración dentro de los dos (2) meses siguientes a su notificación', 0);
$pdf->ln(3);
$pdf->Cell(190, 4, 'Copia Contribuyente', 0, 1, 'C');

//*****************************************************************************************************************************
$pdf->SetFont('dejavusans', '', 6);
$pdf->SetY(162);
$pdf->Cell(190, 5, $rs, 0, 0, 'C');
$pdf->SetY(165);
$pdf->Cell(190, 5, ('DIRECCIÓN DE IMPUESTOS MUNICIPALES'), 0, 0, 'C');
$pdf->SetY(168);
$pdf->Cell(190, 5, ('TESORERÍA MUNICIPAL'), 0, 0, 'C');
$pdf->RoundedRect(10, 172, 190, 8, 1.2, '1111', '');
$pdf->SetFont('dejavusans', '', 6);
$pdf->SetY(173);
$pdf->Cell(70, 4, ('CÉDULA / NIT'), 0, 0, 'L');
$pdf->Line(78, 172, 78, 180);
$pdf->Cell(60, 4, ('FECHA LIQUIDACIÓN'), 0, 0, 'L');
$pdf->Line(138, 172, 138, 180);
$pdf->Cell(60, 4, ('LIQUIDACION No.'), 0, 0, 'L');
$pdf->SetY(176);
$pdf->Cell(70, 4, $_POST['tercero'], 0, 0, 'L');
$pdf->Cell(60, 4, $_POST['fecha'], 0, 0, 'L');
$pdf->Cell(60, 4, $_POST['idcomp'], 0, 0, 'L');
$pdf->RoundedRect(80, 181, 120, 8, 1.2, '1111', '');
$pdf->SetFont('dejavusans', '', 6);
$pdf->SetY(182);
$pdf->SetX(81);
$pdf->Cell(40, 4, ('PÁGUESE'), 0, 0, 'C');
$pdf->Line(118, 181, 118, 189);
$pdf->Cell(40, 4, ('FECHA'), 0, 0, 'C');
$pdf->Line(158, 181, 158, 189);
$pdf->Cell(40, 4, ('VALOR'), 0, 0, 'C');
$pdf->SetY(185);
$pdf->SetX(81);
$pdf->Cell(40, 4, 'HASTA', 0, 0, 'C');
$pdf->Cell(40, 4, $_POST['fecha'], 0, 0, 'C');
$pdf->Cell(40, 4, '$'.$_POST['totalcf'], 0, 0, 'C');
$pdf->SetLineStyle(['width' => 0.5, 'cap' => 'butt', 'join' => 'miter', 'dash' => 4, 'color' => [0, 0, 0]]);
// EAN 13
$pdf->ln(4);
//$pdf->Cell(0, 0, 'EAN 13', 0, 1);
$pdf->write1DBarcode($codtot, 'C128', 50, '', 160, 17, 0.25, $style, 'N');
$pdf->Cell(190, 2, $codtotn, 0, 1, 'C', FALSE);
$pdf->SetFont('dejavusans', '', 6);
$pdf->Cell(190, 2, ('Señor Cajero: Por favor no colocar el sello en el código de barras'), 0, 1, 'C');
$pdf->Cell(190, 2, ('Copia Banco'), 0, 1, 'C');

$pdf->Line(10, 160, 200, 160);
//*****************************************************************************************************************************
$pdf->SetLineStyle(['width' => 0.1, 'cap' => 'butt', 'join' => 'miter', 'dash' => 0, 'color' => [0, 0, 0]]);
$pdf->SetFont('dejavusans', '', 6);
$pdf->SetY(218);
$pdf->Cell(190, 5, $rs, 0, 0, 'C');
$pdf->SetY(221);
$pdf->Cell(190, 5, ('DIRECCIÓN DE IMPUESTOS MUNICIPALES'), 0, 0, 'C');
$pdf->SetY(223);
$pdf->Cell(190, 5, ('TESORERÍA MUNICIPAL'), 0, 0, 'C');
$pdf->RoundedRect(10, 228, 190, 8, 1.2, '', '');
$pdf->SetFont('dejavusans', '', 6);
$pdf->SetY(229);
$pdf->Cell(70, 4, ('CÉDULA / NIT'), 0, 0, 'L');
$pdf->Line(78, 228, 78, 236);
$pdf->Cell(60, 4, ('FECHA LIQUIDACIÓN'), 0, 0, 'L');
$pdf->Line(138, 228, 138, 236);
$pdf->Cell(60, 4, ('LIQUIDACION No.'), 0, 0, 'L');
$pdf->SetY(232);
$pdf->Cell(70, 4, $_POST['tercero'], 0, 0, 'L');
$pdf->Cell(60, 4, $_POST['fecha'], 0, 0, 'L');
$pdf->Cell(60, 4, $_POST['idcomp'], 0, 0, 'L');
$pdf->RoundedRect(80, 238, 120, 8, 1.2, '', '');
$pdf->SetFont('dejavusans', '', 6);
$pdf->SetY(239);
$pdf->SetX(81);
$pdf->Cell(40, 4, ('PÁGUESE'), 0, 0, 'C');
$pdf->Line(118, 238, 118, 246);
$pdf->Cell(40, 4, ('FECHA'), 0, 0, 'C');
$pdf->Line(158, 238, 158, 246);
$pdf->Cell(40, 4, ('VALOR'), 0, 0, 'C');
$pdf->SetY(242);
$pdf->SetX(81);
$pdf->Cell(40, 4, 'HASTA', 0, 0, 'C');
$pdf->Cell(40, 4, $_POST['fecha'], 0, 0, 'C');
$pdf->Cell(40, 4, '$'.$_POST['totalcf'], 0, 0, 'C');
//*****************************************************************************************************************************
// EAN 13
$pdf->SetLineStyle(['width' => 0.5, 'cap' => 'butt', 'join' => 'miter', 'dash' => 4, 'color' => [0, 0, 0]]);
$pdf->Line(10, 215, 200, 215);
$pdf->ln(5);
//$pdf->Cell(0, 0, 'EAN 13', 0, 1);
$pdf->write1DBarcode($codtot, 'C128', 50, '', 160, 16, 0.25, $style, 'N');
$pdf->Cell(190, 2, $codtotn, 0, 1, 'C', FALSE);
$pdf->SetFont('dejavusans', '', 6);
$pdf->Cell(190, 2, ('Señor Cajero: Por favor no colocar el sello en el código de barras'), 0, 1, 'C');
$pdf->Cell(190, 2, ('Copia Tesorería'), 0, 1, 'C');



//********************************************************************************************************************************
	//$pdf->SetY(77); //**********CUADRO
    //$pdf->Cell(5);
   // $pdf->Cell(185,44,'',1,0,'R');

//***********************************************************************************************************************************************
//************************************************************************************************************************************************

//**********************************************************************************************************
$pdf->Output();
?>
