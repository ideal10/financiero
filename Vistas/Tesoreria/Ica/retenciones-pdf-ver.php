<?php 
    $arrData = $data['data'];
    if(!empty($arrData)){
        class MYPDF extends TCPDF {
            private $intConsecutivo;
            private $strFecha;
            private $strTitulo;
            private $strModulo;
            private $strEstado;

            public function __construct($consecutivo) {
                parent::__construct('P','mm','Letter', true, 'iso-8859-1', false);
                $this->intConsecutivo = $consecutivo;
            }
    
            public function Header(){
                $arrData = explode(",",$this->getHeaderData()['string']);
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
                $this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
            }
        }
        $id = $arrData['id'];
        $strFileName = $data['nombre_archivo'];
        $strModulo = $data['modulo'];
        $strTitulo = $data['titulo_pagina'];
        $arrFecha = explode("-",$arrData['fecha']);
        $strFecha = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];
        $arrDet = $arrData['detalle'];
        $strConcepto = $arrData['concepto'];
        $valorLetras = valorEnLetrasDecimal($arrData['valor'],'.');

        $pdf = new MYPDF($id);
        $pdf->setHeaderData("",0,"","$arrData[id_egreso],$strFecha,$arrData[estado],$strTitulo,$strModulo");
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

        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',12);
        $pdf->MultiCell(100,8,"","",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',12);
        $pdf->MultiCell(40,8,"VALOR:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',12);
        $pdf->MultiCell(50,8,formatNum($arrData['valor']),"RBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln(10);

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(35,6,"PERIODO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(40,6,$arrData['periodo'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(30,6,"MES:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(30,6,$arrData['mes'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(25,6,"VIGENCIA:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(30,6,$arrData['vigencia'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(35,6,"RECIBIMOS DE:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(100,6,$arrData['nombreTercero'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(25,6,"CC O NIT:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(30,6,$arrData['tercero'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(35,6,"LA SUMA DE:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(155,6,$valorLetras,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(35,6,"BANCO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(100,6,$arrData['nombreBanco'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(25,6,"CUENTA:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(30,6,$arrData['banco'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(35,6,"DETALLE:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(155,6,$strConcepto,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln(10);

        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('Helvetica','b',9);
        $pdf->MultiCell(190,6,"CONTRIBUYENTES","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetFillColor(200, 220, 240);
        $pdf->SetTextColor(0,0,0);
        $pdf->Cell(40, 6, 'Documento', 1, 0, 'C', true);
        $pdf->Cell(95, 6, 'Nombre', 1, 0, 'C', true);
        $pdf->Cell(55, 6, 'Valor', 1, 1, 'C', true);

        if(!empty($arrDet)){
            $fill = true;
            foreach($arrData['detalle'] as $index => $item) {
                if($index % 2 == 0) {
                        $pdf->SetFillColor(248, 248, 248);
                } else {
                    $pdf->SetFillColor(255, 255, 255);
                }
                
                $pdf->Cell(40, 6, $item['documento'] ?? 'N/A', 1, 0, 'L', true);
                $pdf->Cell(95, 6, substr($item['nombre'] ?? 'N/A', 0, 40), 1, 0, 'L', true);
                $pdf->Cell(55, 6, '$ ' . number_format($item['valor'] ?? 0, 0, ',', '.'), 1, 1, 'R', true);
                    
                $totalDetalle += $item['valor'] ?? 0;
                if($pdf->GetY()>230){
                    $pdf->AddPage();
                }
            }
            $pdf->ln();
            $pdf->SetFillColor(153,221,255);
            $pdf->SetFont('helvetica','B',9);
            $pdf->SetTextColor(0,0,0);
            $pdf->MultiCell(150,4,"Total","",'R',true,0,'','',true,0,false,true,0,'M',true);

            $pdf->SetFillColor(255,255,255);
            $pdf->SetTextColor(0,0,0);
            $pdf->MultiCell(40,4,formatNum($totalDetalle ?? 0),"",'R',0,0,'','',true,0,false,true,0,'M',true);

            if($pdf->GetY()>250){
                $pdf->AddPage();
            }
        }

        function dibujarFirmasDeclaracion($pdf, $arrData) {
            
            // Obtener firmas
            setFirmaPdf([
                "firma" => 23,
                "consecutivo" => $arrData['id'],
                "fecha" => $arrData['fecha']
            ]);
            
            $firmas = getFirmaPdf([
                "firma" => 23,
                "consecutivo" => $arrData['id'],
                "fecha" => $arrData['fecha']
            ]);
            
            $totalFirmas = !empty($firmas) ? count($firmas) : 0;
            
            // Si no hay firmas, mostrar campo vacío
            if($totalFirmas == 0) {
                $pdf->setY(200);
                $pdf->setX(60);
                $pdf->SetFont('helvetica', 'B', 9);
                $pdf->SetFillColor(51, 153, 204);
                $pdf->SetTextColor(255, 255, 255);
                $pdf->cell(85, 4, 'FIRMA', 'LRTB', 0, 'C', 1);
                $pdf->ln();
                $pdf->setX(60);
                $pdf->SetFont('helvetica', '', 7);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->SetFillColor(255, 255, 255);
                $pdf->cell(85, 15, '', 'LRTB', 0, 'L', 1);
                $pdf->ln();
                $pdf->setX(60);
                $pdf->cell(85, 4, " Nombre: " . ($arrData['nombreTercero'] ?? '_______________'), 'LRTB', 0, 'L', 1);
                $pdf->ln();
                $pdf->setX(60);
                $pdf->cell(85, 4, " CC/NIT: " . ($arrData['tercero'] ?? '_______________'), 'LRTB', 0, 'L', 1);
                return;
            }
            
            // Configurar posiciones según cantidad
            $configuraciones = [
                1 => [['x' => 60, 'y' => 200, 'ancho' => 85]],
                2 => [
                    ['x' => 10, 'y' => 200, 'ancho' => 85],
                    ['x' => 115, 'y' => 200, 'ancho' => 85]
                ],
                3 => [
                    ['x' => 60, 'y' => 160, 'ancho' => 85],
                    ['x' => 10, 'y' => 215, 'ancho' => 85],
                    ['x' => 115, 'y' => 215, 'ancho' => 85]
                ],
                4 => [
                    ['x' => 10, 'y' => 160, 'ancho' => 85],
                    ['x' => 115, 'y' => 160, 'ancho' => 85],
                    ['x' => 10, 'y' => 215, 'ancho' => 85],
                    ['x' => 115, 'y' => 215, 'ancho' => 85]
                ]
            ];
            
            // Si hay más de 4, distribución automática
            if($totalFirmas > 4) {
                $posiciones = [];
                $columnas = 2;
                $filas = ceil($totalFirmas / $columnas);
                $espacioY = 35;
                $yInicial = 200 - (($filas - 1) * $espacioY / 2);
                
                for($fila = 0; $fila < $filas; $fila++) {
                    for($col = 0; $col < $columnas; $col++) {
                        $indice = ($fila * $columnas) + $col;
                        if($indice < $totalFirmas) {
                            $posiciones[] = [
                                'x' => ($col == 0) ? 10 : 115,
                                'y' => $yInicial + ($fila * $espacioY),
                                'ancho' => 85
                            ];
                        }
                    }
                }
            } else {
                $posiciones = $configuraciones[$totalFirmas];
            }
            
            // Dibujar cada firma
            foreach($posiciones as $index => $pos) {
                $firma = isset($firmas[$index]) ? $firmas[$index] : null;
                
                $nombre = !empty($firma) ? ucwords(strtolower($firma['nombre'] ?? '')) : "_______________";
                $cargo = !empty($firma) ? ucfirst(strtolower($firma['cargo'] ?? '')) : "_______________";
                $esBeneficiario = ($index == 0);
                
                $pdf->setY($pos['y']);
                $pdf->setX($pos['x']);
                
                // Título
                $pdf->SetFont('helvetica', 'B', 9);
                $pdf->SetFillColor(51, 153, 204);
                $pdf->SetTextColor(255, 255, 255);
                $pdf->cell($pos['ancho'], 4, 'FIRMA', 'LRTB', 0, 'C', 1);
                $pdf->ln();
                
                // Espacio
                $pdf->setX($pos['x']);
                $pdf->SetFont('helvetica', '', 7);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->SetFillColor(255, 255, 255);
                $pdf->cell($pos['ancho'], 15, '', 'LRTB', 0, 'L', 1);
                $pdf->ln();
                
                // Nombre
                $pdf->setX($pos['x']);
                $pdf->cell($pos['ancho'], 4, " Nombre: " . $nombre, 'LRTB', 0, 'L', 1);
                $pdf->ln();
                
                // Cargo o NIT
                $pdf->setX($pos['x']);
                if($esBeneficiario) {
                    $pdf->cell($pos['ancho'], 4, " CC/NIT: " . ($arrData['tercero'] ?? '_______________'), 'LRTB', 0, 'L', 1);
                } else {
                    $pdf->cell($pos['ancho'], 4, " Cargo: " . $cargo, 'LRTB', 0, 'L', 1);
                }
                $pdf->ln();
            }
        }

        if(!empty($data['data'])){
            $arrData = $data['data'];
            
            // ... (creación y contenido del PDF) ...
            
            // Dibujar firmas
            dibujarFirmasDeclaracion($pdf, $arrData);
            
        }

        $pdf->Output($strFileName.'.pdf', 'I');
    }

?>


