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
                $modulo = getEntidadModulo(9);
                $strDireccion = $request['direccion'] != "" ? "Dirección: ".strtoupper($request['direccion']) : "";
                $strWeb = $request['web'] != "" ? "Pagina web: ".strtoupper($request['web']) :"";
                $strEmail = $modulo['correo'] !="" ? $modulo['correo'] :  "Email: ".strtoupper($request['email']);
                $strTelefono = $request['telefono'] != "" ? "Telefonos: ".$request['telefono'] : "";
                $strUsuario = searchUser($_SESSION['cedulausu'])['nom_usu'];
                $strNick = $_SESSION['nickusu'];
                $strFecha = date("d/m/Y H:i:s");
                $strIp = $_SERVER['REMOTE_ADDR'];

                /* $this->setY(230);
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
                $this->cell(85,20,'','LRTB',0,'L',1); */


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

        $arrSolicitud = $arrData['solicitud'];
        $arrDetalle = $arrSolicitud['detalle'];
        $arrProyecto = $arrSolicitud['proyecto'];

        $colores = getColores();
        $strFileName = $data['nombre_archivo'];
        $strModulo = $data['modulo'];
        $strTitulo = $data['titulo_pagina'];
        $strFecha = $arrData['fecha_formato'];
        $strRazon = configBasica()['razonsocial'];
        $intConsecutivo = $arrData['consecutivo'];

        setFirmaPdf(["firma"=>1,"consecutivo"=>$intConsecutivo,"fecha"=>$arrData['fecha']]);
        
        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
        $pdf->setHeaderData("",0,"","$intConsecutivo,$strFecha,'',$strTitulo,$strModulo");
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
        $pdf->MultiCell(190,5,"Certificado de proyecto","",'C',true,0,'','',true,0,false,true,0,'M',true);

        
        
        $strObjeto = $arrSolicitud['objeto'];
        $strNombrePlan = $arrSolicitud['nombre_plan']." ".$arrSolicitud['periodo'];
        $strBpin = $arrProyecto['bpin'];
        $strSeccion = $arrProyecto['seccion']."-".$arrProyecto['nombre_seccion'];
        $strDependencia = $arrProyecto['dependencia']."-".$arrProyecto['nombre_dependencia'];
        $strValor = formatNum($arrProyecto['total_programado']);
        $strValorCertificado = formatNum($arrSolicitud['total']);
        $strNombreProyecto = $arrProyecto['objeto'];
        $strSolicita = $arrSolicitud['solicita'];
        $strResponsable = ucfirst(strtolower($arrProyecto['responsable']));
        $strSector = $arrSolicitud['sector']."-".$arrSolicitud['nombre_sector'];
        $strPrograma = formatCodigo($arrSolicitud['programa'],[2,2])."-".$arrSolicitud['nombre_programa'];
        $strLineas = $arrSolicitud['lineas'];
        $intVigencia = $arrProyecto['vigencia'];
        $arrEncargado = firmasPdf(13,$strFecha);
        $encargado = !empty($arrEncargado) ? ucwords(strtolower($arrEncargado[0]['nombre'])) : "____________________________________________________";
        $cargo = !empty($arrEncargado) ? ucfirst(strtolower($arrEncargado[0]['cargo'])) : "profesional del banco de programa de proyectos";
 
        $responsable = "El (La) suscrito(a) $encargado, en calidad de $cargo del $strRazon certifica que:";
        $solicita = "Se expide esta certificación a solicitud de $strSolicita con el objeto contractual '$strObjeto' ";
        $solicita.="en fundamento de los siguientes componentes que integran el proyecto:";
        $proyecto = "El proyecto denominado: $strNombreProyecto, con código BPIN No. $strBpin, ";
        $proyecto.= "se encuentra debidamente registrado en el banco de programas y proyectos";
        $proyecto.=" contemplado en el POAI aprobado para la vigencia $intVigencia, según el siguiente detalle: ";

        $pdf->ln();
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(190,10,$responsable,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(190,20,$proyecto,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFont('Helvetica','',9);
        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(190,4,"Estructura plan de desarrollo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(30,4,"Plan de desarrollo","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(160,4,$strNombrePlan,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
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
        $pdf->ln();
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(190,$pdf->getNumlines($solicita,190)*3,$solicita,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(190,4,"Componentes del proyecto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"BPIN","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(160,4,$strBpin,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,8,"Nombre","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(160,8,$strNombreProyecto,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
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

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Valor programado","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(160,4,$strValor,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Total certificado","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(160,4,$strValorCertificado,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(190,4,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        
        foreach ($arrDetalle as $producto) {
            $strCodigoProducto = formatCodigo($producto['codigo_producto'],[2,2,3]);
            $strNombreProducto = $producto['nombre_producto'];
            $strValorProducto = formatNum($producto['valor']);
            $indicadores = $producto['indicadores_seleccionados'];
            $actividades = $producto['actividades'];


            $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
            $pdf->MultiCell(30,4,"Producto","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
            $pdf->MultiCell(160,4,$strCodigoProducto."-".$strNombreProducto,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
            $pdf->MultiCell(30,4,"Valor certificado","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
            $pdf->MultiCell(160,4,$strValorProducto,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            $pdf->SetFillColor($colores['blue_water']['rgb']['r'],$colores['blue_water']['rgb']['g'],$colores['blue_water']['rgb']['b']);
            $pdf->MultiCell(190,4,"Actividades solicitadas","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();

            foreach ($actividades as $actividad) {
                $intAltura = 6;
                $pdf->SetFont('Helvetica','',9);
                $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
                $pdf->MultiCell(190,$intAltura,$actividad['descripcion'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                if($pdf->GetY() > 230){
                    $pdf->addPage();
                }
            }

            foreach ($indicadores as $indicador) {
                $strCodigoIndicador = formatCodigo($indicador['codigo'],[2,2,3,2]);
                $strNombreIndicador = $indicador['nombre'];
                $strUnidadMedida = $indicador['unidad'];
                $metas = $indicador['metas_seleccionadas'];
                $actividades = $indicador['actividades'];

                $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
                $pdf->MultiCell(30,4,"Indicador","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
                $pdf->MultiCell(160,4,$strCodigoIndicador."-".$strNombreIndicador,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();

                $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
                $pdf->MultiCell(30,4,"Unidad de medida","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
                $pdf->MultiCell(160,4,$strUnidadMedida,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                
                $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
                $pdf->MultiCell(190,4,"Metas","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->MultiCell(38,4,"Código","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(38,4,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(38,4,"Observaciones","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(38,4,"Cantidad programada","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(38,4,"Cantidad certificada","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();

                foreach ($metas as $meta) {
                    $fuentes = $meta['fuentes_seleccionadas'];
                    
                    $strCodigoMeta = $meta['codigo'];
                    $strNombreMeta = $pdf->getNumLines($meta['nombre'],38);
                    $strObservaciones = $pdf->getNumLines($meta['observaciones'],38);
                    $intAltura = max($strNombreMeta,$strObservaciones)*5;

                    $pdf->SetFont('Helvetica','',9);
                    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
                    $pdf->MultiCell(38,$intAltura,$strCodigoMeta,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(38,$intAltura,$meta['nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(38,$intAltura,$meta['observaciones'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(38,$intAltura,$meta['cantidad_programada'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(38,$intAltura,$meta['cantidad'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    if($pdf->GetY() > 230){
                        $pdf->addPage();
                    }

                    $pdf->SetFillColor($colores['blue_water']['rgb']['r'],$colores['blue_water']['rgb']['g'],$colores['blue_water']['rgb']['b']);
                    $pdf->MultiCell(190,4,"Fuentes","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->MultiCell(30,4,"Código","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(100,4,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(30,4,"Valor programado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(30,4,"Valor certificado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();

                    foreach ($fuentes as $fuente) {
                        $intAltura = 6;
                        $pdf->SetFont('Helvetica','',9);
                        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
                        $pdf->MultiCell(30,$intAltura,$fuente['codigo'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(100,$intAltura,$fuente['nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(30,$intAltura,formatNum($fuente['valor_programado']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(30,$intAltura,formatNum($fuente['valor']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        if($pdf->GetY() > 230){
                            $pdf->addPage();
                        }
                    }
                    
                    $pdf->SetFillColor($colores['blue_water']['rgb']['r'],$colores['blue_water']['rgb']['g'],$colores['blue_water']['rgb']['b']);
                    $pdf->MultiCell(160,4,"Total","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
                    $pdf->MultiCell(30,4,formatNum($meta['total_fuentes']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    if($pdf->GetY() > 230){
                        $pdf->addPage();
                    }
                }

                $pdf->SetFillColor($colores['blue_water']['rgb']['r'],$colores['blue_water']['rgb']['g'],$colores['blue_water']['rgb']['b']);
                $pdf->MultiCell(190,4,"Actividades programadas","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                
                foreach ($actividades as $actividad) {
                    $intAltura = 6;
                    $pdf->SetFont('Helvetica','',9);
                    $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
                    $pdf->MultiCell(190,$intAltura,$actividad['descripcion'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    if($pdf->GetY() > 230){
                        $pdf->addPage();
                    }
                }

            }

            if($pdf->GetY() > 230){
                $pdf->addPage();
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
        $arrFirma = getFirmaPdf(["firma"=>1,"consecutivo"=>$intConsecutivo,"fecha"=>$arrData['fecha']]);
        dep($arrFirma);exit;

        $firma = firmasPdf(12,$strFecha);
        $nombreFirma = !empty($firma) ? ucwords(strtolower($firma[0]['nombre'])) : "";
        $cargoFirma = !empty($firma) ? ucfirst(strtolower($firma[0]['cargo'])) : "";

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


