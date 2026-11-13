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

        

        $arrSolicitud = $arrData['solicitud'];
        $arrDetalle = $arrSolicitud['detalle'];

        $colores = getColores();
        $strFileName = $data['nombre_archivo'];
        $strModulo = $data['modulo'];
        $strTitulo = $data['titulo_pagina'];
        $strFecha = $arrData['fecha_formato'];
        $strRazon = configBasica()['razonsocial'];
        $intConsecutivo = $arrData['consecutivo'];

        setFirmaPdf(["firma"=>1,"consecutivo"=>$intConsecutivo,"fecha"=>$arrData['fecha']]);
        $firma = getFirmaPdf(["firma"=>1,"consecutivo"=>$intConsecutivo,"fecha"=>$arrData['fecha']]);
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
        if (@file_exists(__DIR__.'/lang/spa.php')){
            require_once(__DIR__.'/lang/spa.php');
            $pdf->setLanguageArray($l);
        }

        $pdf->AddPage();
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);

        $pdf->SetFont('Helvetica','B',8);
        $pdf->MultiCell(190,5,"Certificado de proyecto","",'C',true,0,'','',true,0,false,true,0,'M',true);

        
        
        $strObjeto = $arrSolicitud['objeto'];
        $strBpin = $arrProyecto['bpin'];
        
        $strValorCertificado = formatNum($arrSolicitud['total'],2);
        $strNombreProyecto = $arrProyecto['objeto'];
        $strSolicita = $arrSolicitud['nombre_solicita'];
        $strResponsable = ucfirst(strtolower($arrProyecto['responsable']));
        $strSector = $arrSolicitud['sector']."-".$arrSolicitud['nombre_sector'];
        $strPrograma = formatCodigo($arrSolicitud['programa'],[2,2])."-".$arrSolicitud['nombre_programa'];
        $strLineas = $arrSolicitud['lineas'];
        $intVigencia = $arrProyecto['vigencia'];

        $encargado = !empty($firma) ? ucwords(strtolower($firma[0]['nombre'])) : "____________________________________________________";
        $cargo = !empty($firma) ? ucfirst(strtolower($firma[0]['cargo'])) : "profesional del banco de programa de proyectos";
 
        $responsable = "El (La) suscrito(a) $encargado, en calidad de $cargo del $strRazon certifica a solicitud de $strSolicita con el objeto contractual '$strObjeto'";
        $responsable .= " en fundamento de los siguientes componentes:";

        $pdf->ln();
        $pdf->SetFont('Helvetica','',8);
        $pdf->MultiCell(190,$pdf->getNumlines($responsable,190)*4,$responsable,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Fecha de certificado","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(30,4,$strFecha,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Fecha de solicitud","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(30,4,$arrSolicitud['fecha_solicitud_formato'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Total certificado","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(40,4,$strValorCertificado,"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(190,4,"Componentes","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        
        foreach ($arrDetalle as $proyecto) {
            $intTotalProyecto = formatNum($proyecto['total_proyecto'],2);
            $strBpin = $proyecto['bpin'];
            $strObjeto = $proyecto['objeto'];
            $arrSector = $proyecto['sector'];
            $arrPrograma = $proyecto['programa'];

            $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
            $pdf->MultiCell(30,4,"Código bpin","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
            $pdf->MultiCell(160,4,$strBpin,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
            $pdf->MultiCell(30,$pdf->getNumlines($strObjeto,160)*4,"Objeto","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
            $pdf->MultiCell(160,$pdf->getNumlines($strObjeto,160)*4,$strObjeto,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
            $pdf->MultiCell(30,4,"Sector","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
            $pdf->MultiCell(160,4,$arrSector['codigo']." - ".$arrSector['nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
            $pdf->MultiCell(30,4,"Programa","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
            $pdf->MultiCell(160,4,formatCodigo($arrPrograma['codigo'],[2,2])." - ".$arrPrograma['nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $pdf->SetFillColor($colores['blue_water']['rgb']['r'],$colores['blue_water']['rgb']['g'],$colores['blue_water']['rgb']['b']);
            $pdf->MultiCell(190,4,"Características del componente","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $arrIndicadores = $proyecto['indicadores_seleccionados'];
            foreach ($arrIndicadores as $indicador) {
                $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
                $pdf->MultiCell(30,4,"Indicador","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
                $pdf->MultiCell(160,4,formatCodigo($indicador['codigo'],[2,2,3,2])." - ".$indicador['nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();

                $arrActividades = $indicador['actividades'];
                $index =1;
                foreach ($arrActividades as $actividad) {
                    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
                    $pdf->MultiCell(30,$pdf->getNumlines($actividad['descripcion'],160)*4,"Actividad $index","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
                    $pdf->MultiCell(160,$pdf->getNumlines($actividad['descripcion'],160)*4,$actividad['descripcion'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $index++;
                    if($pdf->GetY() > 230){
                        $pdf->addPage();
                    }
                }

                $arrMetas = $indicador['metas_seleccionadas'];
                foreach ($arrMetas as $meta) {
                    $strMeta = $meta['codigo']." - ".$meta['nombre'];
                    $alturaMeta = $pdf->getNumLines($strMeta,80)*4;
                    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
                    $pdf->MultiCell(30,$alturaMeta,"Meta","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
                    $pdf->MultiCell(80,$alturaMeta,$strMeta,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
                    $pdf->MultiCell(20,$alturaMeta,"Cantidad programada","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
                    $pdf->MultiCell(20,$alturaMeta,$meta['cantidad_programada'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
                    $pdf->MultiCell(20,$alturaMeta,"Cantidad certificada","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
                    $pdf->MultiCell(20,$alturaMeta,$meta['cantidad'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();

                    $arrFuentes = $meta['fuentes_seleccionadas'];
                    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
                    $pdf->MultiCell(95,4,"Fuente","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(15,4,"Medio pago","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(80,4,"Valor","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $totalFuente = 0;
                    foreach ($arrFuentes as $fuente) {
                        $totalFuente += $fuente['valor'];
                        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
                        $pdf->MultiCell(95,$pdf->getNumlines($fuente['nombre'],95)*4,$fuente['codigo']." - ".$fuente['nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(15,$pdf->getNumlines($fuente['nombre'],95)*4,$fuente['medio_pago'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(80,$pdf->getNumlines($fuente['nombre'],95)*4,formatNum($fuente['valor'],2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        if($pdf->GetY() > 230){
                            $pdf->addPage();
                        }
                    }
                    $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
                    $pdf->MultiCell(110,4,"Total solicitado","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
                    $pdf->MultiCell(80,4,formatNum($totalFuente,2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    if($pdf->GetY() > 230){
                        $pdf->addPage();
                    }
                }
            }
            $pdf->ln();

            if($pdf->GetY() > 230){
                $pdf->addPage();
            }
        }
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(110,4,"Total general","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(80,4,$strValorCertificado,"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        if($arrSolicitud["total_vigencia_futura"] > 0){
            $vigenciasFuturas = $arrSolicitud["vigencias_futuras"];
            $pdf->ln();
            $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
            $pdf->MultiCell(190,5,"Vigencias futuras","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $pdf->MultiCell(30,5,"Numero de acuerdo","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->SetFont('helvetica','',9);
            $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
            $pdf->MultiCell(160,5,$arrSolicitud["numero_vigencia_futura"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
            $pdf->MultiCell(30,5,"Objeto","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->SetFont('helvetica','',9);
            $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
            $pdf->MultiCell(160,5,$arrSolicitud["objeto_vigencia_futura"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

            $pdf->ln();

            $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
            $pdf->MultiCell(30,5,"Total","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->SetFont('helvetica','',9);
            $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
            $pdf->MultiCell(160,5,"$".number_format((float) ($arrSolicitud["total_vigencia_futura"] ?? 0),2),"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

            $pdf->ln();

            $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
            $pdf->MultiCell(38,5,"Vigencia","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(38,5,"Sector","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(38,5,"Fuente","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(38,5,"Proyecto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(38,5,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $pdf->SetFillColor(255,255,255);

            foreach($vigenciasFuturas as $det){
                $sectorLines = $pdf->getNumLines($det["sector"],38);
                $fuenteLines = $pdf->getNumLines($det["fuente"],38);
                $proyectoLines = $pdf->getNumLines($det["proyecto"],38);

                $h = max($sectorLines,$fuenteLines,$proyectoLines) * 4;

                $pdf->MultiCell(38,$h,$det["vigencia"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(38,$h,$det["sector"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(38,$h,$det["fuente"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(38,$h,$det["proyecto"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(38,$h,"$".number_format((float) ($det["valor"] ?? 0),2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $getY = $pdf->getY();
                if ($getY > 230) {
                    $pdf->AddPage();
                }
            }
        }

        $arrMeses = getMeses();
        $arrFecha = explode("/", $strFecha);
        $dia = $arrFecha[0];
        $mes = $arrMeses[$arrFecha[1]];
        $vigencia = $arrFecha[2];
        $strFirma = "Se firma a los $dia días del mes de $mes del $vigencia,";
        
        if($pdf->GetY() > 230){
            $pdf->addPage();
        }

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
        $pdf->setX(60);
        $pdf->cell(90,4,"Responsable: Profesional Universitario",'LRTB',0,'L',1);

        $pdf->ln();
        $pdf->ln();
        $pdf->ln();

        $pdf->Output($strFileName.'.pdf', 'I');
    }

?>


