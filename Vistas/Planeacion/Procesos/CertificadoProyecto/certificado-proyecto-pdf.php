<?php
    $arrData = $data['data'];
    if(!empty($arrData)){
        class MYPDF extends TCPDF {
            private $intConsecutivo;
            private $strFecha;
            private $strTitulo;
            private $strModulo;
            private $strEstado;

            public function Header(){
                $arrData = explode(",",$this->getHeaderData()['string']);
                $this->intConsecutivo = "";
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
                $this->Cell(35,6,"","L",0,'L');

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
                $this->cell(85,20,'','LRTB',0,'L',1);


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
                $this->Cell(30, 10, 'Impreso por: '.$strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(30, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
                $this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
            }
        }
        $colores = getColores();
        $strFileName = $data['nombre_archivo'];
        $strModulo = $data['modulo'];
        $strTitulo = $data['titulo_pagina'];
        $strFecha = date_format(date_create("now"),"d/m/Y");
        $strRazon = configBasica()['razonsocial'];
        
        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
        $pdf->setHeaderData("",0,"","'',$strFecha,'',$strTitulo,$strModulo");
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

        $strFechaRegistro = $arrData['fecha_registro'];
        $strFechaActualizacion = $arrData['fecha_actualizacion'];
        $strLineas = $arrData['lineas_nombre'];
        $strNombrePdt = $arrData['nombre_plan'];
        $strSector = $arrData['sector']."-".$arrData['nombre_sector'];
        $strPrograma = $arrData['programa']."-".$arrData['nombre_programa'];
        $strBpin = $arrData['bpin'];
        $strValor = formatNum($arrData['valor']);
        $strNombreProyecto = $arrData['objeto'];
        $strInscrito = $arrData['inscrito'] ? "Inscrito (x)" : "Inscrito ()";
        $strEstadoProyecto = $arrData['estado_proyecto'];
        $arrIndicadores = $arrData['indicadores'];
        
        $arrEstadosProyecto = [
            "viabilizado"=>"$strInscrito Viabilizado (x) Priorizado () Desactualizado () No viabilizado ()",
            "priorizado"=>"$strInscrito Viabilizado () Priorizado (x) Desactualizado () No viabilizado ()",
            "desactualizado"=>"$strInscrito Viabilizado () Priorizado () Desactualizado (x) No viabilizado ()",
            "no viabilizado"=>"$strInscrito Viabilizado () Priorizado () Desactualizado () No viabilizado (x)",
        ];
        
        
        $responsable = "El (La) suscrito(a) ____________________________________________________, en calidad de secretario de despacho y/o profesional del banco de programa de proyectos de la Secretaría/Oficina de Planeación del Municipio $strRazon";
        $proyecto = "El proyecto denominado: $strNombreProyecto, con código BPIN No. $strBpin, ";
        $proyecto.= "presentado por la dependencia – Secretaria de gobierno se encuentra debidamente registrado y activo en el Banco de Programas y Proyectos del municipio, ";
        $proyecto.="cumpliendo los requisitos de identificación, diagnóstico, formulación y estructura exigidos por la normativa vigente.";
        $estadoProyecto = "El proyecto se encuentra en el estado: ".$arrEstadosProyecto[$strEstadoProyecto];
        $fechaProyecto = "Fecha de registro del BPIN: $strFechaRegistro Fecha de última actualización: $strFechaActualizacion";
        $valor="Por un valor de $strValor";


        $pdf->SetFont('Helvetica','B',9);
        $pdf->MultiCell(180,5,"Certificado","",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(180,10,$responsable,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();
        $pdf->MultiCell(180,20,$proyecto,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(180,5,$estadoProyecto,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(180,5,$fechaProyecto,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();
        $pdf->MultiCell(180,5,$valor,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();

        $pdf->SetFont('Helvetica','B',9);
        $pdf->SetFillColor(51, 153, 204);
        $pdf->SetTextColor(255,255,255);
        $pdf->MultiCell(180,4,"Estructura del proyecto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(30,4,"Plan de desarrollo","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(150,4,$strNombrePdt,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(30,4,"Línea estratégica","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(150,4,$strLineas,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(30,4,"Sector","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(150,4,$strSector,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(30,4,"Programa","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(150,4,$strPrograma,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->ln();
        $pdf->SetFont('Helvetica','B',9);
        $pdf->MultiCell(180,4,"Indicadores","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        foreach ($arrIndicadores as $indicador) {
            $strCodigoIndicador = $indicador['codigo'];
            $strNombreIndicador = $indicador['nombre'];
            $strUnidad = $indicador['unidad'];
            $arrMetas = $indicador['metas'];
            $pdf->SetFont('Helvetica','',9);
            $pdf->MultiCell(20,4,"Indicador","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(160,4,$strCodigoIndicador ."-". $strNombreIndicador,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            
            if(!empty($arrMetas)){
                $pdf->SetFont('Helvetica','B',9);
                $pdf->MultiCell(180,4,"Metas","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->SetFont('Helvetica','',9);
                foreach ($arrMetas as $meta) {
                    $arrCuatrenios = $meta['cuatrenio'];
                    $pdf->MultiCell(20,4,"Código","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(85,4,"Nombre","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(15,4,"Unidad","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(20,4,"Tipo de meta","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(20,4,"Linea base","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(20,4,"Cantidad","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->SetFont('Helvetica','',9);
                    $pdf->MultiCell(20,4,$meta['codigo'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(85,4,$meta['nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(15,4,$meta['unidad'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(20,4,$meta['tipo_linea'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(20,4,$meta['linea_base'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(20,4,$meta['cantidad'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->SetFont('Helvetica','',9);
                    $pdf->MultiCell(20,4,"Periodo","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(20,4,"Cantidad","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(140,4,"Observaciones","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    foreach ($arrCuatrenios as $periodo) {
                        $pdf->MultiCell(20,4,$periodo['periodo'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(20,4,$periodo['cantidad'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(140,4,$periodo['observaciones'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                    }
                }
            }
        }

        $pdf->ln();
        $pdf->ln();
        $pdf->ln();
        $pdf->Output($strFileName.'.pdf', 'I');
    }

?>


