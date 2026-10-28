<?php
$consecutivo = $data['consecutivo'];
$arrCab = $data['data']['cabecera'];
$arrDet = $data['data']['detalle'];
$con = new Mysql();
/** @var string $strFecha */
/** @var int $intConsecutivo */
/** @var string $strModulo */
/** @var string $strTitulo */
/** @var string $strRazon */

if(!empty($arrCab)){
    class MYPDF extends TCPDF {
        public $intConsecutivo;
        public $strFecha = "";
        public $strTitulo = "";
        public $strModulo = "";
        public $strEstado = "";
        public $strFirma = "";

        public function Header(){
            $request = configBasica();
            $strNit = $request['nit'];
            $strRazon = $request['razonsocial'];

            //Parte Izquierda
            $this->Image(URL.'/imagenes/escudo.jpg',  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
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
            $this->Cell(35,6," CONSECUTIVO: ".$this->intConsecutivo,"L",0,'L');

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
            $modulo = getEntidadModulo(9);
            $strDireccion = $request['direccion'] != "" ? "Dirección: ".strtoupper($request['direccion']) : "";
            $strWeb = $request['web'] != "" ? "Pagina web: ".strtoupper($request['web']) :"";
            $strEmail = $modulo['correo'] !="" ? $modulo['correo'] :  "Email: ".strtoupper($request['email']);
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

            $this->Cell(50, 10, 'Hecho por: '.$this->strFirma, 00, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(30, 10, 'Impreso por: '.$strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(30, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
            //$this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(30, 10, '', 0, false, 'C', 0, '', 0, false, 'T', 'M');//quitar
            $this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
        }
    }

    $colores = getColores();
    $strFileName = $data['nombre_archivo'];
    $strModulo = $data['modulo'];
    $strTitulo = $data['titulo_pagina'];
    $strRazon = configBasica()['razonsocial'];
    $strFecha = $arrCab['fecha'];
    $estado = $arrCab['estado'] == 'S' ? 'Pendiente de pago' : ($arrCab['estado'] == 'P' ? 'Pago realizado' : ($arrCab['estado'] == 'R' ? 'Reversado' : 'Pago anulado'));
    $idFuncion = getIdFuncionAuditoria('teso_funciones', 'Otros Recaudos');
    $hechoPor = getCedulaAuditoria("teso_auditoria", "teso_funciones_id", $idFuncion, "Crear", $consecutivo);

    $sqlBarras = "SELECT codigo, codini FROM codigosbarras WHERE estado='S' AND tipo='04'";
    $rowBarras = $con->select($sqlBarras);
    $fecdi = explode('-', $arrCab['fecha']);
    //$cod02 = date("Y"); //codigo tipo recaudo
    $cod02 = "03";//codigo tipo recaudo
    $cod03 = str_pad($consecutivo, 7, "0", STR_PAD_LEFT);//Numero Liquidacion
    $cod04 = "000000000";
    $cod05 = "";//codigo cuenta bancaria
    $cod06 = str_pad($arrCab['valortotal'], 10, "0", STR_PAD_LEFT);//total a pagar
    $cod07 = "$fecdi[0]$fecdi[1]$fecdi[2]";//fecha limite

    if ($rowBarras != null) {
        $codini = $rowBarras['codini'];
        $cod01 = $rowBarras['codigo'];//codigo GS1 Asignado
        $codtotn = "($codini)$cod01(8020)$cod02$cod03$cod04$cod05(3900)$cod06(96)$cod07";
        $codtot = chr(241) . $codini . $cod01 . "8020" . "$cod02$cod03$cod04$cod05" . chr(241) . "3900" . $cod06 . chr(241) . "96" . $cod07;
    } else {
        $codtotn = "(8020)$cod02$cod03$cod04$cod05(3900)$cod06(96)$cod07";
        $codtot = chr(241) . "8020" . "$cod02$cod03$cod04$cod05" . chr(241) . "3900" . $cod06 . chr(241) . "96" . $cod07;
    }
    
    
    
    
    
    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
    $pdf->strFirma = $hechoPor['usuario'];
    $pdf->strFecha = $strFecha;
    $pdf->strModulo = $strModulo;
    $pdf->strTitulo = $strTitulo;
    $pdf->intConsecutivo = $consecutivo;
    $pdf->strEstado = $arrCab['estado'];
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
    if (@file_exists(dirname(__FILE__).'/lang/spa.php')){
        require_once(dirname(__FILE__).'/lang/spa.php');
        $pdf->setLanguageArray($l);
    }

    $pdf->AddPage();
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',9);


    $pdf->SetFont('Helvetica','B',9);
    $pdf->MultiCell(190,5,"Otro recaudo","",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    
    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30,4,"Consecutivo","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
    $pdf->MultiCell(33,4,$consecutivo,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30,4,"Fecha","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
    $pdf->MultiCell(33,4,$arrCab['fecha'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30,4,"Estado","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
    $pdf->MultiCell(34,4,$estado,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30,4,"Cedula/Nit","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
    $pdf->MultiCell(160,4,$arrCab['documento_tercero'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30,4,"Nombre/Razón social","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
    $pdf->MultiCell(160,4,$arrCab['nombre_tercero'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30,4,"Concepto","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
    $pdf->MultiCell(160,4,$arrCab['concepto'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30,4,"Valor total","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
    $pdf->MultiCell(160,4,"$".number_format($arrCab['valortotal'], 2),"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(190,4,"Listado de ingresos","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    
    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30,4,"Código","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(100,4,"Descripción","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(60,4,"Valor","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    foreach ($arrDet as $item) {
        $total += $item['valor'];
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(30,$pdf->getNumlines($item['descripcion'],95)*4,$item['codigo'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(100,$pdf->getNumlines($item['descripcion'],95)*4,$item['descripcion'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(60,$pdf->getNumlines($item['descripcion'],95)*4,formatNum($item['valor'],2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        if($pdf->GetY() > 230){
            $pdf->addPage();
        }
    }
    
    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(130,4,"Total","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
    $pdf->MultiCell(60,4,formatNum($total,2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    if($pdf->GetY() > 230){
        $pdf->addPage();
    }

    $pdf->ln(2);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('dejavusans', '', 7);
    $pdf->multicell(190, 4, 'Contra la presente liquidación procede el recurso de reconsideración dentro de los dos (2) meses siguientes a su notificación', 0);
    $pdf->ln();
    $pdf->SetY(155);
    $pdf->Cell(190, 4, 'Copia Contribuyente', 0, 1, 'C');

    $pdf->SetFont('dejavusans', '', 6);
    $pdf->SetY(150);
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
    $pdf->Cell(70, 4, $arrCab['documento_tercero'], 0, 0, 'L');
    $pdf->Cell(60, 4, $arrCab['fecha'], 0, 0, 'L');
    $pdf->Cell(60, 4, $consecutivo, 0, 0, 'L');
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
    $pdf->Cell(40, 4, $arrCab['fecha'], 0, 0, 'C');
    $pdf->Cell(40, 4, '$'.$arrCab['valortotal'], 0, 0, 'C');
    $pdf->SetLineStyle(array('width' => 0.5, 'cap' => 'butt', 'join' => 'miter', 'dash' => 4, 'color' => array(0, 0, 0)));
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
    $pdf->SetLineStyle(array('width' => 0.1, 'cap' => 'butt', 'join' => 'miter', 'dash' => 0, 'color' => array(0, 0, 0)));
    $pdf->SetFont('dejavusans', '', 6);
    $pdf->SetY(210);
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
    $pdf->Cell(70, 4, $arrCab['documento_tercero'], 0, 0, 'L');
    $pdf->Cell(60, 4, $arrCab['fecha'], 0, 0, 'L');
    $pdf->Cell(60, 4, $consecutivo, 0, 0, 'L');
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
    $pdf->Cell(40, 4, $arrCab['fecha'], 0, 0, 'C');
    $pdf->Cell(40, 4, '$'.$arrCab['valortotal'], 0, 0, 'C');
    //*****************************************************************************************************************************
    // EAN 13
    $pdf->SetLineStyle(array('width' => 0.5, 'cap' => 'butt', 'join' => 'miter', 'dash' => 4, 'color' => array(0, 0, 0)));
    $pdf->Line(10, 215, 200, 215);
    $pdf->ln(5);
    //$pdf->Cell(0, 0, 'EAN 13', 0, 1);
    $pdf->write1DBarcode($codtot, 'C128', 50, '', 160, 16, 0.25, $style, 'N');
    $pdf->Cell(190, 2, $codtotn, 0, 1, 'C', FALSE);
    $pdf->SetFont('dejavusans', '', 6);
    $pdf->Cell(190, 2, ('Señor Cajero: Por favor no colocar el sello en el código de barras'), 0, 1, 'C');
    $pdf->Cell(190, 2, ('Copia Tesorería'), 0, 1, 'C');

    $pdf->Output($strFileName.'.pdf', 'I');
}

?>


