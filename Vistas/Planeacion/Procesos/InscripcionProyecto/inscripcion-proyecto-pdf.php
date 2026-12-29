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
        $colores = getColores();
        $strFileName = $data['nombre_archivo'];
        $strModulo = $data['modulo'];
        $strTitulo = $data['titulo_pagina'];
        $strFecha = $arrData['fecha'];
        $strEstadoInscripcion = $arrData['estado_inscripcion'] ?? '';
        $strRazon = configBasica()['razonsocial'];
        $intConsecutivo = $arrData['id_certificado'];
        
        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
        $pdf->setHeaderData("",0,"","$intConsecutivo,$strFecha,$strEstadoInscripcion,$strTitulo,$strModulo");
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
        $strResponsable = $arrData['responsable'];
        $strBpin = $arrData['bpin'];
        $strSeccion = $arrData['seccion']."-".$arrData['nombre_seccion'];
        $strDependencia = $arrData['dependencia']."-".$arrData['nombre_dependencia'];
        $strValor = formatNum($arrData['valor_proyecto']);
        $strNombreProyecto = $arrData['objeto'];
        $strInscrito = $arrData['inscrito'] ? "Inscrito (x)" : "Inscrito ()";
        $strEstadoProyecto = $arrData['estado_proyecto'];
        $arrIndicadores = $arrData['indicadores'];
        $arrRubros = $arrData['rubros'];
        
        $arrEstadosProyecto = [
            "viabilizado"=>"$strInscrito Viabilizado (x) Priorizado () Desactualizado () Actualizado () No viabilizado ()",
            "priorizado"=>"$strInscrito Viabilizado () Priorizado (x) Desactualizado () Actualizado () No viabilizado ()",
            "desactualizado"=>"$strInscrito Viabilizado () Priorizado () Desactualizado (x) Actualizado () No viabilizado ()",
            "actualizado"=>"$strInscrito Viabilizado () Priorizado () Desactualizado () Actualizado (x) No viabilizado ()",
            "no viabilizado"=>"$strInscrito Viabilizado () Priorizado () Desactualizado () Actualizado () No viabilizado (x)",
        ];
        
        
        $strPresentadoPor = !empty($arrData['nombre_dependencia']) ? $arrData['nombre_dependencia'] : $strResponsable;
        $strEstadoTexto = isset($arrEstadosProyecto[$strEstadoProyecto]) ? $arrEstadosProyecto[$strEstadoProyecto] : "$strInscrito $strEstadoProyecto";

        $responsable = "El (La) suscrito(a) ____________________________________________________, en calidad de secretario de despacho y/o profesional del banco de programa de proyectos de $strResponsable del Municipio $strRazon";
        $proyecto = "El proyecto denominado: $strNombreProyecto, con código BPIN No. $strBpin, ";
        $proyecto.= "presentado por $strPresentadoPor, el cual se encuentra debidamente registrado en el banco de programas y proyectos del municipio, ";
        $proyecto.="cumpliendo los requisitos de identificación, diagnóstico, formulación y estructura exigidos por la normativa vigente.";
        $estadoProyecto = "Estado actual del proyecto: ".$strEstadoTexto;
        $fechaProyecto = "Fecha de registro del BPIN: $strFechaRegistro Fecha de última actualización: $strFechaActualizacion";
        $valor="Por un valor de $strValor";


        $pdf->SetFont('Helvetica','B',9);
        $pdf->MultiCell(190,5,"Inscripción de proyecto","",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(190,10,$responsable,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();
        $pdf->MultiCell(190,20,$proyecto,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(190,5,$estadoProyecto,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(190,5,$fechaProyecto,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();
        $pdf->MultiCell(190,5,$valor,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();

        $pdf->SetFont('Helvetica','',9);
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Plan de desarrollo","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(160,4,$strNombrePdt,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Línea estratégica","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(160,4,$strLineas,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Sector","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(160,4,$strSector,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Programa","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(160,4,$strPrograma,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Sección","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(65,4,$strSeccion,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Dependencia","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(65,4,$strDependencia,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->ln();
        $pdf->SetFillColor($colores['blue_water']['rgb']['r'],$colores['blue_water']['rgb']['g'],$colores['blue_water']['rgb']['b']);
        $pdf->MultiCell(190,4,"Indicadores","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->SetTextColor(0,0,0);

        $pdf->SetFont('Helvetica','',8);
        $pdf->MultiCell(20,4,"Cod. producto","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,4,"Producto","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,4,"Cod. indicador","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,4,"Indicador","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(10,4,"Cod. meta","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,4,"Meta","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,4,"Cod. fuente","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,4,"Fuente","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(10,4,"Medio pago","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,4,"Actividades","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,4,"Valor","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);

        foreach ($arrRubros as $rubro) {
            $nombreProducto = $rubro['nombre_producto'];
            $nombreIndicador = $rubro['nombre_indicador'];
            $nombreMeta = $rubro['nombre_meta'];
            $nombreFuente = $rubro['nombre'];
            $actividades = $rubro['actividades'] ?? '';

            $lineasProducto = $pdf->getNumLines($nombreProducto,20);
            $lineasIndicador = $pdf->getNumLines($nombreIndicador,20);
            $lineasMeta = $pdf->getNumLines($nombreMeta,20);
            $lineasFuente = $pdf->getNumLines($nombreFuente,15);
            $lineasActividades = $pdf->getNumLines($actividades,20);

            $height = max(1, $lineasProducto, $lineasIndicador, $lineasMeta, $lineasFuente, $lineasActividades) * 4;
            $pdf->SetFont('Helvetica','',7);
            $pdf->MultiCell(20,$height,formatCodigo($rubro['codigo_producto'],[2,2,3]),"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,$height,$nombreProducto,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,$height,formatCodigo($rubro['codigo_indicador'],[2,2,3,2]),"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,$height,$nombreIndicador,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(10,$height,$rubro['codigo_meta'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,$height,$nombreMeta,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,$height,$rubro['codigo'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,$height,$nombreFuente,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(10,$height,$rubro['medio_pago'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,$height,$actividades,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,$height,formatNum($rubro['valor']),"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            if($pdf->GetY() > 230){
                $pdf->addPage();
            }
            $pdf->ln(); 
        }

        $arrMeses = getMeses();
        $arrFecha = explode("-",date_format(date_create("now"),"Y-m-d"));
        $dia = $arrFecha[2];
        $mes = $arrMeses[$arrFecha[1]];
        $vigencia = $arrFecha[0];
        $strFirma = "Se firma a los $dia días del mes de $mes del $vigencia,";
        
        if($pdf->GetY() > 215){
            $pdf->AddPage();
        } else {
            $pdf->ln(8);
        }

        $pdf->MultiCell(190,4,$strFirma,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln(); 
        $pdf->ln();
        
        $pdf->setX(60);
        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->cell(85,4,'Firma','LRTB',0,'C',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->SetFont('helvetica','',7);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->cell(85,20,'','LRTB',0,'L',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->cell(85,4,'Nombre:','LRTB',0,'L',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->cell(85,4,'Cargo:','LRTB',0,'L',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->cell(85,4,"Responsable: $strResponsable",'LRTB',0,'L',1);

        $pdf->ln();
        $pdf->ln();
        $pdf->ln();
        $pdf->Output($strFileName.'.pdf', 'I');
    }

?>


