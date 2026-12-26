<?php

use App\Identity\Identity;

class MYPDF extends TCPDF {
    private int $intConsecutivo;
    private string $strFecha;
    private string $strTitulo;
    private string $strModulo;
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
$dataAcuerdo = $data['data'];

$consecutivo = $dataAcuerdo['consecutivo'];
$fecha = $dataAcuerdo['fecha_acuerdo'];

$strFileName = $data['nombre_archivo'];
$strModulo = $data['modulo'];
$strTitulo = $data['titulo_pagina'];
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


$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Consecutivo Acuerdo","LRT",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,$consecutivo,"RT",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();
$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Fecha:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,$strFecha,"R",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();
$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Codigo Usuario:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,$dataAcuerdo['codigo_usuario'],"R",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();
$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Documento / Nit:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,$dataAcuerdo['documento_tercero'],"R",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();
$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Nombre / Razón social:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,$dataAcuerdo['nombre_tercero'],"R",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();
$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Dirección:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,$dataAcuerdo['direccion'],"R",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();
$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Número Factura","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,$dataAcuerdo['numero_factura'],"R",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();
$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Valor Factura:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,"$ " . number_format((float) ($dataAcuerdo['valor_factura'] ?? 0), 2),"R",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();
$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Valor de Abono:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,"$ " . number_format((float) ($dataAcuerdo['valor_abono'] ?? 0), 2),"R",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();
$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Valor Acuerdo:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,"$ " . number_format($dataAcuerdo['valor_factura'] - $dataAcuerdo['valor_abono'], 2),"R",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();
$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Número de cuotas:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,$dataAcuerdo['numero_cuotas'],"R",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();
$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Valor Cuota:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,"$ " . number_format((float) ($dataAcuerdo['valor_cuota'] ?? 0), 2),"R",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();
$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Medio de Pago:","LRB",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,strtoupper($dataAcuerdo['medio_pago']),"RB",'L',true,0,'','',true,0,false,true,0,'M',true);

$cuentaBanco = "";

if ($dataAcuerdo['medio_pago'] == 'banco') {
    $sqlPago = "SELECT banco.ncuentaban, banco.tipo 
    FROM srvacuerdos_pago AS acuerdo 
    JOIN tesobancosctas AS banco
    ON acuerdo.cuenta = banco.cuenta
    WHERE acuerdo.id = $consecutivo";
    $rowPago = $con->select($sqlPago);

    $cuentaBanco = $rowPago['ncuentaban'] . " - " . $rowPago['tipo'];
}

$cuentaPago = $dataAcuerdo['medio_pago'] == 'caja' ? "PAGO POR VENTANILLA" : $cuentaBanco;

$pdf->ln();
$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Cuenta:","LR",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,$cuentaPago,"R",'L',true,0,'','',true,0,false,true,0,'M',true);   

$pdf->ln();
$pdf->SetFont('Helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->MultiCell(40,6,"Descripción:","LRB",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->SetFont('Helvetica','',9);
$pdf->SetFillColor(255,255,255);
$pdf->MultiCell(150,6,$dataAcuerdo['concepto'],"RB",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln(10);
$getY = $pdf->getY();
$pdf->setX(60);
$pdf->SetFont('helvetica','B',9);
$pdf->SetFillColor(208,250,229);
$pdf->cell(95,6,'Recibido y sello','LRTB',0,'C',1);
$pdf->ln();
$pdf->setX(60);
$pdf->SetFont('helvetica','',7);
$pdf->SetFillColor(255,255,255);
$pdf->cell(95,25,'','LRTB',0,'L',1);
$pdf->ln();

$pdf->Output($strFileName.'.pdf', 'I');
?>