<?php

use App\Identity\Identity;

/**
 * RETIRED: the PDF of the voucher search screen is now
 * Modules\Contabilidad\Comprobante\ComprobantePdf, built from the stored voucher instead of
 * the lines the browser posted; Comprobante::pdfBuscar() no longer renders
 * this view.
 */
class MYPDF extends TCPDF {
    private $intConsecutivo;
    private $strFecha;
    private $strTitulo;
    private $strModulo;
    protected $last_page_flag = false;

    public function Close() {
        $this->last_page_flag = true;
        parent::Close();
    }

    public function Header()
    {
        $arrData = explode(",",$this->getHeaderData()['string']);
        $this->intConsecutivo = $arrData[0];
        $this->strFecha = $arrData[1];
        $this->strTitulo = $arrData[2];
        $this->strModulo = $arrData[3];
        $request = configBasica();
        $strNit = $request['nit'];
        $strRazon = $request['razonsocial'];
        //Parte Izquierda
        $this->Image(App\Storage\Branding::logoPath(),  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
        $this->SetFont('helvetica','B',8);
        $this->SetY(10);
        $this->RoundedRect(10, 10, 190, 25, 1,'');
        $this->Cell(0.1);
        $this->Cell(26,25,'','R',0,'L');
        $this->SetY(8);
        $this->SetX(40);
        $this->SetFont('helvetica','B',9);
        $this->Cell(140,15,strtoupper("$strRazon"),0,0,'C');
        $this->SetFont('helvetica','B',7);
        $this->SetY(12);
        $this->SetX(40);
        $this->Cell(140,15,'NIT: '.$strNit,0,0,'C');
        //*****************************************************************************************************************************
        $this->SetFont('helvetica','B',9);
        $this->SetY(23);
        $this->SetX(36);
        $this->Cell(164,12,$this->strModulo." - " .$this->strTitulo,'T',0,'C');


        $this->SetFont('helvetica','B',7);
        $this->SetY(10);
        $this->SetX(167);
        $this->Cell(30,7," FECHA: ".$this->strFecha,"L",0,'L');
        $this->SetY(17);
        $this->SetX(167);
        $this->Cell(35,6," NUMERO: ". $this->intConsecutivo,"L",0,'L');

        //**********************************************************
        $this->SetFont('times','B',10);
        $this->ln(12);
    }
    public function Footer(){
        $request = configBasica();
        $strDireccion = $request['direccion'] != "" ? "Dirección: ".strtoupper($request['direccion']) : "";
        $strWeb = $request['web'] != "" ? "Pagina web: ".strtoupper($request['web']) :"";
        $strEmail = $request['email'] !="" ? "Email: ".strtoupper($request['email']) :"";
        $strTelefono = $request['telefono'] != "" ? "Telefonos: ".$request['telefono'] : "";
        $strUsuario = Identity::users()->byDocument((string) ($_SESSION['cedulausu'] ?? ''))?->displayName ?? '';
        $strNick = $_SESSION['nickusu'];
        $strFecha = date("d/m/Y H:i:s");
        $strIp = $_SERVER['REMOTE_ADDR'];

        $this->ln();
        $this->ln();

        $this->SetFont('helvetica', 'I', 8);
        $txt = <<<EOD
        $strDireccion $strTelefono
        $strEmail $strWeb
        EOD;
        $this->SetFont('helvetica', 'I', 6);
        $this->Cell(195,10,'','T',0,'T');
        $this->ln(2);
        $this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);

        $this->Cell(50, 10, 'Hecho por: '.$strUsuario, 00, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(30, 10, 'Impreso por: '.$strUsuario, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(30, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
        $this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}
$con = new Mysql();       
$categoria = $data['data']['categoria'];
$tipoComprobante = $data['data']['tipo_comprobante'];
$consecutivo = $data['data']['consecutivo'];
$fecha = $data['data']['fecha'];
$concepto = $data['data']['concepto'];
$estado = $data['data']['estado'];
$items = json_decode($data['data']['items'], true);

$rowTipoComprobante = $con->select("SELECT nombre FROM tipo_comprobante WHERE codigo = ?", [$tipoComprobante]) ?: ['nombre' => ''];

$strFileName = $data['nombre_archivo'];
$strModulo = $data['modulo'];
$strTitulo = $data['titulo_pagina'] . " - " . $rowTipoComprobante['nombre'];
$arrFecha = explode("-",$fecha);
$strFecha = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];

$pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
$pdf->setHeaderData("",0,"","$consecutivo,$strFecha,$strTitulo,$strModulo");
$pdf->SetDocInfoUnicode (true);
// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('IDEALSAS');
$pdf->SetTitle($strTitulo);
$pdf->SetSubject($strTitulo);
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
$pdf->SetMargins(10, 38, 10);// set margins
$pdf->SetHeaderMargin(38);// set margins
$pdf->SetFooterMargin(17);// set margins
$pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
// set some language-dependent strings (optional)
if (@file_exists(__DIR__.'/lang/spa.php'))
{
    require_once(__DIR__.'/lang/spa.php');
    $pdf->setLanguageArray($l);
}
$pdf->AddPage();

$pdf->SetFillColor(164,244,207);
$pdf->SetTextColor(0,96,69);
$pdf->SetFont('Helvetica','b',9);
$pdf->MultiCell(30,5,"Consecutivo:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
$pdf->SetFillColor(255,255,255);
$pdf->SetTextColor(0,0,0);
$pdf->SetFont('Helvetica','',9);
$pdf->MultiCell(30,5,$consecutivo,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFillColor(164,244,207);
$pdf->SetTextColor(0,96,69);
$pdf->SetFont('Helvetica','b',9);
$pdf->MultiCell(30,5,"Fecha:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
$pdf->SetFillColor(255,255,255);
$pdf->SetTextColor(0,0,0);
$pdf->SetFont('Helvetica','',9);
$pdf->MultiCell(35,5,$strFecha,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFillColor(164,244,207);
$pdf->SetTextColor(0,96,69);
$pdf->SetFont('Helvetica','b',9);
$pdf->MultiCell(30,5,"Estado:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
$pdf->SetFillColor(255,255,255);
$pdf->SetTextColor(0,0,0);
$pdf->SetFont('Helvetica','',9);
$pdf->MultiCell(35,5,$estado == '1' ? "Activo" : "Anulado","RBT",'C',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();

$pdf->SetFillColor(164,244,207);
$pdf->SetTextColor(0,96,69);
$pdf->SetFont('Helvetica','b',9);
$pdf->MultiCell(30,12,"Concepto:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
$pdf->SetFillColor(255,255,255);
$pdf->SetTextColor(0,0,0);
$pdf->SetFont('Helvetica','',9);
$pdf->MultiCell(160,12,$concepto,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();

if(!empty($items)) {
    $pdf->SetFillColor(208,250,229);
    $pdf->SetFont('helvetica','B',9);
    $pdf->SetTextColor(0,0,0);
    $pdf->MultiCell(41,4,"Cuenta contable","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(41,4,"Tercero","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(15,4,"CC","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(41,4,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(26,4,"Valor debito","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(26,4,"Valor credito","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $fill = true;  
    // dep($items);
    foreach ($items as $item) {
        if($pdf->GetY()>220){
            $pdf->AddPage();
        }

        $pdf->SetFillColor(245,245,245);
        $pdf->SetFont('helvetica','',8);
        $height = 5;
        $height = $pdf->getNumLines($item['detalle']) * 10;
        $pdf->MultiCell(41,$height,$item['cuenta'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(41,$height,$item['tercero'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,$height,$item['centro_costo'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(41,$height,$item['detalle'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(26,$height,$item['valor_debito_format'],"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(26,$height,$item['valor_credito_format'],"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
        
        $pdf->ln();
        $fill = !$fill;
    }
}



$pdf->Output($strFileName.'.pdf', 'I');
?>