<?php
$datosCab = $data['data']['data_cab'];
$datosDet = $data['data']['data_det'];

$con = new Mysql();
/** @var string $strFecha */
/** @var int $intConsecutivo */
/** @var string $strModulo */
/** @var string $strTitulo */
/** @var string $strRazon */

if(!empty($datosCab)){
    class MYPDF extends TCPDF {
        public $intConsecutivo = "";
        public $strFecha = "";
        public $strTitulo = "";
        public $strModulo = "";
        public $strEstado = "";

        public function Header(){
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
            //**********************************************************
            if($this->strEstado=="R"){
                $img_file = media()."/img/reversado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
            }else if($this->strEstado == "N"){
                $img_file = media()."/img/anulado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
            }
        }

        public function Footer(){
            $request = configBasica();
            $strDireccion = $request['direccion'] != "" ? "Dirección: ".strtoupper($request['direccion']) : "";
            $strWeb = $request['web'] != "" ? "Pagina web: ".strtoupper($request['web']) :"";
            $strEmail = $request['email'] !="" ? "Email: ".strtoupper($request['email']) :"";
            $strTelefono = $request['telefono'] != "" ? "Telefonos: ".$request['telefono'] : "";
            $strUsuario = searchUser($_SESSION['cedulausu'])['nom_usu'];
            $strNick = $_SESSION['nickusu'];
            $strFecha = date("d/m/Y H:i:s");
            $strIp = $_SERVER['REMOTE_ADDR'];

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
            $this->Cell(30, 10, 'Impreso por: '.$strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(30, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
            //$this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
        }
    }
    
    $colores = getColores();
    $strFileName = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $strFecha = HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$datosCab["fecha"]]);
    $intConsecutivo = $datosCab['consecutivo']; 
    $strEstado = $datosCab['estado'];
    
    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
    $pdf->strFecha = $strFecha;
    $pdf->strModulo = $strModulo;
    $pdf->strTitulo = $strTitulo;
    $pdf->intConsecutivo = $intConsecutivo;
    $pdf->strEstado = $strEstado;
    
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
    if (@file_exists(__DIR__.'/lang/spa.php')){
        require_once(__DIR__.'/lang/spa.php');
        $pdf->setLanguageArray($l);
    }

    $pdf->AddPage();
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',9);

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','b',11);
    $pdf->MultiCell(40,4,"Proveedor","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','',11);
    $pdf->MultiCell(150,4,strtoupper($datosCab['nombre_tercero']),"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','b',11);
    $pdf->MultiCell(40,4,"C.C o Nit","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','',11);
    $pdf->MultiCell(150,4,strtoupper($datosCab['tercero']),"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','b',11);
    $pdf->MultiCell(40,4,"Registro presupuestal","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','',11);
    $pdf->MultiCell(150,4,"$datosCab[vig_rp] - $datosCab[rp]","RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','b',11);
    $pdf->MultiCell(40,4,"Valor total","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','',11);
    $pdf->MultiCell(150,4,formatNum($datosCab["valor_total"], 2),"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','b',11);
    $pdf->MultiCell(40,10,"Objeto","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','',11);
    $pdf->MultiCell(150,10,strtoupper($datosCab['objeto']),"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','b',11);
    $pdf->MultiCell(40,10,"Observaciones","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','',11);
    $pdf->MultiCell(150,10,strtoupper($datosCab['observaciones']),"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->SetTextColor($colores['black']['rgb']['r'], $colores['black']['rgb']['g'], $colores['black']['rgb']['b']);
    $pdf->SetFont('Helvetica','b',11);
    $pdf->MultiCell(190,4,"DISCRIMINACION DE ITEMS","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    setFirmaPdf(["firma"=>6,"consecutivo"=>$datosCab['consecutivo'],"fecha"=>$datosCab['fecha']]);
    $firmas = getFirmaPdf(["firma"=>6,"consecutivo"=>$datosCab['consecutivo'],"fecha"=>$datosCab['fecha']]);
    $filasFirma = (int) ceil(count(is_countable($firmas) ? $firmas : (array) $firmas) / 2);
    $altoReservaFirmas = max(42, $filasFirma > 0 ? 42 + (($filasFirma - 1) * 50) : 0);

    if(!empty($datosDet)) {
        $pdf->SetFont('helvetica','B',10);
        $pdf->MultiCell(20,4,"Cod Interno","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(65,4,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,4,"Referencia","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,4,"V.U","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,4,"Cantidad","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,4,"Total","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $fill = false;
        $indiceFila = 0;
        $totalFilas = count(is_countable($datosDet) ? $datosDet : (array) $datosDet);

        foreach ($datosDet as $data) {
            $height = 5;
            $ultimaFila = $indiceFila === $totalFilas - 1;
            $espacioRequerido = $height + ($ultimaFila ? 4 : 0);
            if ($pdf->GetY() + $espacioRequerido > $pdf->getPageHeight() - 20) {
                $pdf->AddPage();
                $pdf->SetFont('helvetica','B',10);
                $pdf->MultiCell(20,4,"Cod Interno","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(65,4,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,4,"Referencia","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(25,4,"V.U","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(20,4,"Cantidad","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,4,"Total","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
            }

            $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
            $pdf->SetFont('helvetica','',9);

            $pdf->MultiCell(20,$height,$data['cod_articulo'],"LRBT",'C',$fill,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(65,$height,ucfirst(strtolower($data['nombre_articulo'])),"LRBT",'L',$fill,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,$height,$data['modelo'],"LRBT",'L',$fill,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,$height,formatNum($data['valor_unitario'], 2),"LRBT",'R',$fill,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,$height,$data['cantidad_entrada'],"LRBT",'C',$fill,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,$height,formatNum($data['valor_total'], 2),"LRBT",'R',$fill,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $fill = !$fill;
            $indiceFila++;
        }
        

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
        $pdf->SetFont('helvetica','B',9);
        $pdf->MultiCell(160,4,"Total","",'R',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
        $pdf->MultiCell(30,4,formatNum($datosCab['valor_total']),"",'R',0,0,'','',true,0,false,true,0,'M',true);
    }

    if ($pdf->GetY() + 10 + $altoReservaFirmas > $pdf->getPageHeight() - 20) {
        $pdf->AddPage();
    }

    $yFirmaProveedor = $pdf->GetY() + 10;

    HelperVarios::setFirmasPdf([
        "pdf"=>$pdf,
        "firmas"=>$firmas,
        "ancho"=>80,
        "alto"=>25,
        "separacion"=>5,
        "ancho_hoja"=>190
    ]);

    $pdf->SetXY(110, $yFirmaProveedor);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->Cell(80, 4, 'Firma proveedor', 1, 0, 'C', 1);

    $pdf->SetXY(110, $yFirmaProveedor + 4);
    $pdf->SetFont('helvetica', '', 7);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->Cell(80, 20, '', 1, 0, 'L', 1);

    $pdf->SetXY(110, $yFirmaProveedor + 24);
    $pdf->MultiCell(80,4, 'Nombre: ' . $datosCab['nombre_tercero'],"LRBT",'L',0,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetXY(110, $yFirmaProveedor + 28);
    $pdf->Cell(80, 4, 'C.C. o Nit: ' . $datosCab['tercero'], 1, 0, 'L', 1);
 
    $pdf->Output($strFileName.'.pdf', 'I');
}

?>


