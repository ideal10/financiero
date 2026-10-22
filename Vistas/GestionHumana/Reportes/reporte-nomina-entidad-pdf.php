<?php
    $arrData = $data['data'];
    //dep($arrData);exit;
    if(!empty($arrData)){
        class MYPDF extends TCPDF {
            private $intConsecutivo;
            private $strFecha;
            private $strTitulo;
            private $strModulo;
            private $strEstado;

            public function Header()
            {
                $arrData = explode(",",$this->getHeaderData()['string']);
                $this->intConsecutivo = $arrData[0];
                $this->strFecha = $arrData[1];
                $this->strEstado = $arrData[2];
                $this->strTitulo = $arrData[3];
                $this->strModulo = $arrData[4];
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
                $this->Cell(35,6," LIQUIDACIÓN: ".$this->intConsecutivo,"L",0,'L');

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
                /*
                $this->setY(230);
                $this->setX(60);
                $this->SetFont('helvetica','B',9);
                $this->SetFillColor(51, 153, 204);
                $this->SetTextColor(255,255,255);
                $this->cell(85,4,'Recibido y sello','LRTB',0,'C',1);
                $this->ln();
                $this->setX(60);
                $this->SetFont('helvetica','',7);
                $this->SetTextColor(0,0,0);
                $this->SetFillColor(255,255,255);
                $this->cell(85,20,'','LRTB',0,'L',1);*/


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
                $this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
            }
        }

        $strFileName = $data['nombre_archivo'];
        $strModulo = $data['modulo'];
        $strTitulo = $data['titulo_pagina'];
        $consecutivo = $data['consecutivo'];
        $strFecha = date_format(date_create("now"),"d/m/Y");

        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
        $pdf->setHeaderData("",0,"","$consecutivo,$strFecha,'',$strTitulo,$strModulo");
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
        if (@file_exists(dirname(__FILE__).'/lang/spa.php'))
        {
            require_once(dirname(__FILE__).'/lang/spa.php');
            $pdf->setLanguageArray($l);
        }
        $pdf->AddPage();
        $pdf->ln();
        $pdf->ln();
        $limiteSalto = 250;
        if(!empty($arrData)){
            //Salarios
            $arrSalarios = $arrData['salarios'];
            $arrSalarioNeto = $arrSalarios[count(is_array($arrSalarios ?? null) ? $arrSalarios : [])-1];
            if(!empty($arrSalarios)){
                $arrConfig = configBasica();
                $pdf->SetFillColor(51, 153, 204);
                $pdf->SetTextColor(255,255,255);
                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(190,4,"Salarios","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();

                // Agrupar los datos por tipo_dato
                $datosPorTipo = [];
                $tipoDatoActual = '';
                $totalGeneral = 0;

                foreach ($arrSalarios as $data) {
                    if ($data['tipo'] == 'cab') {
                        $tipoDatoActual = $data['tipo_dato'];
                        
                        // Inicializar el grupo si no existe
                        if (!isset($datosPorTipo[$tipoDatoActual])) {
                            $datosPorTipo[$tipoDatoActual] = [
                                'nit' => $arrConfig['nit'],
                                'razonsocial' => $arrConfig['razonsocial'],
                                'tipo_dato' => $tipoDatoActual,
                                'detalles' => [],
                                'total_tipo' => 0
                            ];
                        }
                    }
                    
                    if ($data['tipo'] == 'det' && !empty($tipoDatoActual)) {
                        // Agregar detalle al grupo actual
                        $datosPorTipo[$tipoDatoActual]['detalles'][] = $data;
                        $datosPorTipo[$tipoDatoActual]['total_tipo'] += $data['valor_neto'];
                        $totalGeneral += $data['valor_neto'];
                    }
                }

                //Recorrer cada grupo (cada tipo_dato)
                $fill = false;
                $limiteSalto = 250;

                foreach ($datosPorTipo as $tipo => $grupo) {
                    //ENCABEZADO DEL GRUPO (tipo_dato)
                    $pdf->SetFillColor(153, 221, 255);
                    $pdf->SetTextColor(0, 0, 0);
                    $pdf->SetFont('helvetica', 'B', 9);
                    $pdf->MultiCell(190, 4, 
                        $grupo['nit'] . " - " . $grupo['razonsocial'] . " - " . $grupo['tipo_dato'], 
                        "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true
                    );
                    $pdf->ln();

                    // Encabezados de columnas
                    $pdf->MultiCell(45, 4, "CC/NIT", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->MultiCell(100, 4, "Nombre", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->MultiCell(45, 4, "Valor", "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->ln();

                    // Verificar salto de página
                    if ($pdf->GetY() > $limiteSalto) {
                        $pdf->AddPage();
                    }

                    //DETALLES DEL GRUPO
                    foreach ($grupo['detalles'] as $data) {
                        $pdf->SetFillColor(245, 245, 245);
                        $pdf->SetFont('helvetica', '', 9);
                        $fill = !$fill;

                        $pdf->MultiCell(45, 4, $data['documento'], "L", 'L', $fill, 0, '', '', true, 0, false, true, 0, 'M', true);
                        $pdf->MultiCell(100, 4, $data['nombre'], "", 'L', $fill, 0, '', '', true, 0, false, true, 0, 'M', true);
                        $pdf->MultiCell(45, 4, formatNum($data['valor_neto']), "R", 'R', $fill, 0, '', '', true, 0, false, true, 0, 'M', true);
                        $pdf->ln();

                        // Verificar salto de página
                        if ($pdf->GetY() > $limiteSalto) {
                            $pdf->AddPage();
                            // Opcional: reimprimir encabezados de columna
                            $pdf->SetFillColor(153, 221, 255);
                            $pdf->SetTextColor(0, 0, 0);
                            $pdf->SetFont('helvetica', 'B', 9);
                            $pdf->MultiCell(45, 4, "CC/NIT", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                            $pdf->MultiCell(100, 4, "Nombre", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                            $pdf->MultiCell(45, 4, "Valor", "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                            $pdf->ln();
                        }
                    }

                    // --- TOTAL DEL GRUPO (por tipo_dato) ---
                    $pdf->SetFillColor(153, 221, 255);
                    $pdf->SetTextColor(0, 0, 0);
                    $pdf->SetFont('helvetica', 'B', 9);
                    $pdf->MultiCell(145, 4, "Total " . $grupo['tipo_dato'], "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->MultiCell(45, 4, formatNum($grupo['total_tipo']), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->ln();
                    $pdf->ln(); // Espacio entre grupos
                }

                // --- TOTAL GENERAL (opcional) ---
                $pdf->SetFillColor(153, 221, 255);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->SetFont('helvetica', 'B', 9);
                $pdf->MultiCell(145, 4, "TOTAL GENERAL", "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(45, 4, formatNum($totalGeneral), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->ln();
                $pdf->ln();
            }

            //Seguridad social
            $arrSeguridad = $arrData['seguridad'];
            $arrSeguridadNeto = $arrSeguridad[count(is_array($arrSeguridad ?? null) ? $arrSeguridad : [])-1];
            if(!empty($arrSeguridad)){
                $pdf->SetFillColor(51, 153, 204);
                $pdf->SetTextColor(255,255,255);
                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(190,4,"Seguridad social","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $fill = false;
                foreach ($arrSeguridad as $data) {
                    if($data['tipo']=="cab"){
                        $pdf->SetFillColor(153,221,255);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('helvetica','B',9);
                        $pdf->MultiCell(190,4,$data['tercero']." - ".$data['nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();

                        $pdf->MultiCell(45,4,"CC/NIT","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(100,4,"Nombre","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(45,4,"Valor","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        if($pdf->GetY()>$limiteSalto){
                            $pdf->AddPage();
                        }
                    }
                    if($data['tipo']=="det"){
                        $pdf->SetFillColor(245,245,245);
                        $pdf->SetFont('helvetica','',9);
                        $fill = !$fill;
                        $pdf->MultiCell(45,4,$data['documento'],"L",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(100,4,$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(45,4,formatNum($data['valor_neto']),"R",'R',$fill,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        if($pdf->GetY()>$limiteSalto){
                            $pdf->AddPage();
                        }
                    }
                    if($data['tipo']=="total"){
                        $pdf->SetFillColor(153,221,255);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('helvetica','B',9);
                        $pdf->MultiCell(145,4,"Total","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(45,4,formatNum($data['total_neto']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        $pdf->ln();
                        if($pdf->GetY()>$limiteSalto){
                            $pdf->AddPage();
                        }
                    }
                }
                $pdf->SetFillColor(153,221,255);
                $pdf->SetTextColor(0,0,0);
                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(145,4,"Total seguridad social","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(45,4,formatNum($arrSeguridadNeto['total_neto']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->ln();
            }

            //Parafiscales
            $arrParafiscales = $arrData['parafiscales'];
            $arrParafiscalesNeto = $arrParafiscales[count(is_array($arrParafiscales ?? null) ? $arrParafiscales : [])-1];
            if(!empty($arrParafiscales)){
                $pdf->SetFillColor(51, 153, 204);
                $pdf->SetTextColor(255,255,255);
                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(190,4,"Parafiscales","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $fill = false;
                foreach ($arrParafiscales as $data) {
                    if($data['tipo']=="cab"){
                        $pdf->SetFillColor(153,221,255);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('helvetica','B',9);
                        $pdf->MultiCell(190,4,$data['tercero']." - ".$data['nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();

                        $pdf->MultiCell(45,4,"CC/NIT","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(100,4,"Nombre","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(45,4,"Valor","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        if($pdf->GetY()>$limiteSalto){
                            $pdf->AddPage();
                        }
                    }
                    if($data['tipo']=="det"){
                        $pdf->SetFillColor(245,245,245);
                        $pdf->SetFont('helvetica','',9);
                        $fill = !$fill;
                        $pdf->MultiCell(45,4,$data['documento'],"L",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(100,4,$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(45,4,formatNum($data['valor_neto']),"R",'R',$fill,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        if($pdf->GetY()>$limiteSalto){
                            $pdf->AddPage();
                        }
                    }
                    if($data['tipo']=="total"){
                        $pdf->SetFillColor(153,221,255);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('helvetica','B',9);
                        $pdf->MultiCell(145,4,"Total","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(45,4,formatNum($data['total_neto']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        $pdf->ln();
                        if($pdf->GetY()>$limiteSalto){
                            $pdf->AddPage();
                        }
                    }
                }
                $pdf->SetFillColor(153,221,255);
                $pdf->SetTextColor(0,0,0);
                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(145,4,"Total parafiscales","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(45,4,formatNum($arrParafiscalesNeto['total_neto']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->ln();
            }

            //Descuentos
            $arrDescuentos = $arrData['descuentos'];
            $arrDescuentosNeto = $arrDescuentos[count(is_array($arrDescuentos ?? null) ? $arrDescuentos : [])-1];
            if(!empty($arrDescuentos)){
                $pdf->SetFillColor(51, 153, 204);
                $pdf->SetTextColor(255,255,255);
                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(190,4,"Descuentos","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $fill = false;
                foreach ($arrDescuentos as $data) {
                    if($data['tipo']=="cab"){
                        $pdf->SetFillColor(153,221,255);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('helvetica','B',9);
                        $pdf->MultiCell(190,4,$data['tercero']." - ".$data['nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();

                        $pdf->MultiCell(45,4,"CC/NIT","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(100,4,"Nombre","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(45,4,"Valor","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        if($pdf->GetY()>$limiteSalto){
                            $pdf->AddPage();
                        }
                    }
                    if($data['tipo']=="det"){
                        $pdf->SetFillColor(245,245,245);
                        $pdf->SetFont('helvetica','',9);
                        $fill = !$fill;
                        $pdf->MultiCell(45,4,$data['documento'],"L",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(100,4,$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(45,4,formatNum($data['valor_neto']),"R",'R',$fill,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        if($pdf->GetY()>$limiteSalto){
                            $pdf->AddPage();
                        }
                    }
                    if($data['tipo']=="total"){
                        $pdf->SetFillColor(153,221,255);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('helvetica','B',9);
                        $pdf->MultiCell(145,4,"Total","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(45,4,formatNum($data['total_neto']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        $pdf->ln();
                        if($pdf->GetY()>$limiteSalto){
                            $pdf->AddPage();
                        }
                    }
                }
                $pdf->SetFillColor(153,221,255);
                $pdf->SetTextColor(0,0,0);
                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(145,4,"Total descuentos","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(45,4,formatNum($arrDescuentosNeto['total_neto']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->ln();
            }

            //Retenciones
            $arrRetenciones = $arrData['retenciones'];
            $arrRetencionesNeto = $arrRetenciones[count(is_array($arrRetenciones ?? null) ? $arrRetenciones : [])-1];
            if(!empty($arrRetenciones)){
                $pdf->SetFillColor(51, 153, 204);
                $pdf->SetTextColor(255,255,255);
                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(190,4,"Retenciones","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $fill = false;
                foreach ($arrRetenciones as $data) {
                    if($data['tipo']=="cab"){
                        $pdf->SetFillColor(153,221,255);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('helvetica','B',9);
                        $pdf->MultiCell(190,4,$data['tercero']." - ".$data['nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();

                        $pdf->MultiCell(45,4,"CC/NIT","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(100,4,"Nombre","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(45,4,"Valor","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        if($pdf->GetY()>$limiteSalto){
                            $pdf->AddPage();
                        }
                    }
                    if($data['tipo']=="det"){
                        $pdf->SetFillColor(245,245,245);
                        $pdf->SetFont('helvetica','',9);
                        $fill = !$fill;
                        $pdf->MultiCell(45,4,$data['documento'],"L",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(100,4,$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(45,4,formatNum($data['valor_neto']),"R",'R',$fill,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        if($pdf->GetY()>$limiteSalto){
                            $pdf->AddPage();
                        }
                    }
                    if($data['tipo']=="total"){
                        $pdf->SetFillColor(153,221,255);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('helvetica','B',9);
                        $pdf->MultiCell(145,4,"Total","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(45,4,formatNum($data['total_neto']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        $pdf->ln();
                        if($pdf->GetY()>$limiteSalto){
                            $pdf->AddPage();
                        }
                    }
                }
                $pdf->SetFillColor(153,221,255);
                $pdf->SetTextColor(0,0,0);
                $pdf->SetFont('helvetica','B',9);
                $pdf->MultiCell(145,4,"Total descuentos","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(45,4,formatNum($arrRetencionesNeto['total_neto']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->ln();
            }

            $pdf->ln();
            $pdf->ln();

            $pdf->SetFillColor(51, 153, 204);
            $pdf->SetTextColor(255,255,255);
            $pdf->SetFont('helvetica','B',9);
            $pdf->MultiCell(190,4,"Total general","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $pdf->SetFillColor(153,221,255);
            $pdf->SetTextColor(0,0,0);
            $pdf->SetFont('helvetica','B',9);
            $pdf->MultiCell(145,4,"Descripción","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(45,4,"Total","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $pdf->SetFillColor(245,245,245);

            $pdf->MultiCell(145,4,"Salarios","L",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(45,4,formatNum($arrSalarioNeto['total_neto']),"R",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $pdf->MultiCell(145,4,"Seguridad social","L",'L',false,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(45,4,formatNum($arrSeguridadNeto['total_neto']),"R",'R',false,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $pdf->MultiCell(145,4,"Parafiscales","L",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(45,4,formatNum($arrParafiscalesNeto['total_neto']),"R",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $pdf->MultiCell(145,4,"Descuentos","L",'L',false,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(45,4,formatNum($arrDescuentosNeto['total_neto']),"R",'R',false,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $pdf->MultiCell(145,4,"Retenciones","L",'L',false,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(45,4,formatNum($arrRetencionesNeto['total_neto']),"R",'R',false,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();


            $sumaTotal = $arrSalarioNeto['total_neto']+
            $arrSeguridadNeto['total_neto']+
            $arrParafiscalesNeto['total_neto']+
            $arrDescuentosNeto['total_neto']+
            +$arrRetencionesNeto['total_neto'];

            $pdf->SetFillColor(153,221,255);
            $pdf->SetTextColor(0,0,0);
            $pdf->MultiCell(145,4,"Total","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(45,4,formatNum($sumaTotal),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

            if($pdf->getY() > 200){
                $pdf->AddPage();
            }
            $arrFirmas = firmasPdf('16', '');

            $pdf->setY(240);
            $pdf->setX(60);
            $pdf->SetFont('helvetica','B',9);
            $pdf->SetFillColor(51, 153, 204);
            $pdf->SetTextColor(255,255,255);
            $pdf->cell(85,4,'Firma','LRTB',0,'C',1);
            $pdf->ln();
            $pdf->setX(60);
            $pdf->SetFont('helvetica','',7);
            $pdf->SetTextColor(0,0,0);
            $pdf->SetFillColor(255,255,255);
            $pdf->cell(85,15,'','LRTB',0,'L',1);
            $pdf->ln();
            $pdf->setX(60);
            $pdf->cell(85,4," Nombre: ".strtoupper( $arrFirmas[0]['nombre']),'LRTB',0,'L',1);
            $pdf->ln();
            $pdf->setX(60);
            $pdf->cell(85,4," Cargo: ".strtoupper( $arrFirmas[0]['cargo']),'LRTB',0,'L',1);
        }
        $pdf->ln();
        $pdf->Output($strFileName.'.pdf', 'I');
    }

?>


