<?php
    $arrData = $data['data'];

    if(!empty($arrData)){
        class MYPDF extends TCPDF {
            public $intConsecutivo;
            public $strFecha;
            public $strTitulo;
            public $strModulo;
            public $strEstado;
            public $strFirma;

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

        $arrDetalle = $arrData['detalle'];

        $colores = getColores();
        $strFileName = $data['nombre_archivo'];
        $strModulo = $data['modulo'];
        $strTitulo = $data['titulo_pagina'];
        $strFecha = $arrData['fecha_formato'];
        $strRazon = configBasica()['razonsocial'];
        $intConsecutivo = $arrData['consecutivo'];
        $intId = $arrData['id'];
        $strTipo ="";
        $valor = 0;
        
        if($arrData['traslado'] > 0){
            $strTipo = "Traslado";
            $valor = $arrData['traslado'];
        }else if($arrData['adicion'] > 0){
            $strTipo = "Adición";
            $valor = $arrData['adicion'];
        }else{
            $strTipo = "Reducción";
            $valor = $arrData['reduccion'];
        }


        setFirmaPdf(["firma"=>4,"consecutivo"=>$intId,"fecha"=>$arrData['fecha']]);
        $firma = getFirmaPdf(["firma"=>4,"consecutivo"=>$intId,"fecha"=>$arrData['fecha']]);
        $nombreFirma = !empty($firma) ? ucwords(strtolower($firma[0]['nombre'])) : "";
        $cargoFirma = !empty($firma) ? ucfirst(strtolower($firma[0]['cargo'])) : "";
        
        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
        $pdf->strFirma = $nombreFirma;
        $pdf->strFecha = $strFecha;
        $pdf->strModulo = $strModulo;
        $pdf->strTitulo = $strTitulo;
        $pdf->intConsecutivo = $intConsecutivo;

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
        $pdf->ln();

        $pdf->SetFont('Helvetica','B',8);
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(40,4,"Modificación","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->SetFont('Helvetica','',8);
        $pdf->MultiCell(150,4,$strTipo,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $alturaDescripcion = $pdf->getNumLines($arrData['descripcion'],160)*4;
        $pdf->SetFont('Helvetica','B',8);
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(40,$alturaDescripcion,"Descripción","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->SetFont('Helvetica','',8);
        $pdf->MultiCell(150,$alturaDescripcion,$arrData['descripcion'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFont('Helvetica','B',8);
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(40,4,"Valor","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->SetFont('Helvetica','',8);
        $pdf->MultiCell(150,4,formatNum($valor),"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFont('Helvetica','B',8);
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(40,4,"Rubro","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(100,4,"Descripción","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        if($arrData['traslado'] > 0){
            $pdf->MultiCell(25,4,"Crédito","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,4,"Contracrédito","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        }else{
            $pdf->MultiCell(25,4,"Ingreso","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,4,"Gasto","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        }

        $pdf->ln();
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->SetFont('Helvetica','',8);
        $totalGasto = 0;
        $totalIngreso = 0;
        $totalFuenteGasto = 0;
        $totalFuenteIngreso = 0;
        $fuentes = [];
        foreach ($arrDetalle as $det) {
            $ingreso = $det['ingreso']['valor'];
            $gasto = $det['gasto']['valor'];

            $index = array_search($det['fuente']['codigo'], array_column($fuentes, 'codigo'));
            if ($index !== false) {
                $fuente = $fuentes[$index];
                $ingresoFuente = $ingreso +$fuente['ingreso'];
                $gastoFuente   = $gasto + $fuente['gasto'];

                $fuente['ingreso'] = $ingresoFuente;
                $fuente['gasto']  = $gastoFuente;
                $fuentes[$index] = $fuente;
            } else {
                $diferencia = floatval($e->ingreso->valor) - floatval($e->gasto->valor);
                $fuentes[] = [
                    'codigo'     => $det['fuente']['codigo'],
                    'nombre'     => $det['fuente']['nombre'],
                    'ingreso'    => $ingreso,
                    'gasto'      => $gasto,
                ];
            }
        

            $totalGasto+=$ingreso;
            $totalIngreso+=$gasto;

            $altura = $pdf->getNumLines($det['nombre_rubro'],100)*4;
            $pdf->MultiCell(40,$altura,$det['rubro'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(100,$altura,$det['nombre_rubro'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,$altura,formatNum($ingreso),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,$altura,formatNum($gasto),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            if($pdf->GetY() > 230){
                $pdf->addPage();
            }
        }

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(140,4,"Totales","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(25,4,formatNum($totalIngreso),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,4,formatNum($totalGasto),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();
        
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(190,4,"Control de fuentes","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(140,4,"Fuente","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        if($arrData['traslado'] > 0){
            $pdf->MultiCell(25,4,"Crédito","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,4,"Contracrédito","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        }else{
            $pdf->MultiCell(25,4,"Ingreso","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,4,"Gasto","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        }

        $pdf->ln();
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);

        foreach ($fuentes as $fuente) {
            $nombre = $fuente['codigo']."-".$fuente['nombre'];
            $altura = $pdf->getNumLines($nombre,140)*4;
            $pdf->MultiCell(140,$altura,$nombre,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,$altura,formatNum($fuente['ingreso']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,$altura,formatNum($fuente['gasto']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $totalFuenteGasto+=$fuente['gasto'];
            $totalFuenteIngreso+=$fuente['ingreso'];

            if($pdf->GetY() > 230){
                $pdf->addPage();
            }
        }

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(140,4,"Totales","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(25,4,formatNum($totalFuenteIngreso),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,4,formatNum($totalFuenteGasto),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();

        /* $pdf->MultiCell(25,4,formatNum($totalIngreso),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,4,formatNum($totalGasto),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true); */

        $pdf->setY(230);
        $pdf->MultiCell(190,4,$strFirma,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln(); 
        $pdf->ln();
        
        $pdf->setX(60);
        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->cell(90,4,"Firma",'LRTB',0,'C',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->SetFont('helvetica','',7);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->cell(90,20,'','LRTB',0,'L',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->cell(90,4,"Nombre: $nombreFirma",'LRTB',0,'L',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->cell(90,4,"Cargo: $cargoFirma",'LRTB',0,'L',1);

        $pdf->ln();
        $pdf->ln();

        $pdf->Output($strFileName.'.pdf', 'I');
    }

?>


