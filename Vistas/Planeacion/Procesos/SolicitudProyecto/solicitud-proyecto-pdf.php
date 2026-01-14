<?php
    require_once('../../../comun.inc');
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
                $this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
            }
        }

        $colores = getColores();
        $strFileName = $data['nombre_archivo'];
        $strModulo = $data['modulo'];
        $strTitulo = $data['titulo_pagina'];
        $strFecha = $arrData['fecha_solicitud_formato'];
        $strRazon = configBasica()['razonsocial'];
        $intConsecutivo = $arrData['id'];

        setFirmaPdf(["firma"=>2,"consecutivo"=>$intConsecutivo,"fecha"=>$arrData['fecha_solicitud']]);
        $firma = getFirmaPdf(["firma"=>2,"consecutivo"=>$intConsecutivo,"fecha"=>$arrData['fecha_solicitud']]);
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
        $pdf->SetFont('Helvetica','',9);
    

        $pdf->SetFont('Helvetica','B',9);
        $pdf->MultiCell(190,5,"Solicitud de proyecto","",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        
        
        $strObjeto = $arrData['objeto'];
        $strSector = $arrData['sector']."-".$arrData['nombre_sector'];
        $strPrograma = formatCodigo($arrData['programa'],[2,2])."-".$arrData['nombre_programa'];
        $strSolicita = ucfirst(strtolower($arrData['nombre_solicita']));
        $arrDetalle = $arrData['detalle'];
        
        $solicita = "Se expide esta solicitud de proyecto a petición de $strSolicita con el objeto contractual '$strObjeto' ";
        $solicita.="fundamento de los siguientes componentes:";

        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(190,$pdf->getNumlines($solicita,180)*3.5,$solicita,"",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Fecha de solicitud","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(160,4,$arrData['fecha_solicitud_formato'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(30,4,"Fecha de vencimiento","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(160,4,$arrData['fecha_solicitud_formato'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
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
        $pdf->MultiCell(30,4,"Total","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->SetFillColor($colores['white']['rgb']['r'],$colores['white']['rgb']['g'],$colores['white']['rgb']['b']);
        $pdf->MultiCell(160,4,formatNum($arrData['total']),"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();

        $pdf->SetFillColor($colores['blue_light']['rgb']['r'],$colores['blue_light']['rgb']['g'],$colores['blue_light']['rgb']['b']);
        $pdf->MultiCell(190,4,"Componentes","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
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
            $pdf->MultiCell(190,4,"Actividades","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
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

            if($pdf->GetY() > 230){
                $pdf->addPage();
            }
        }

        $arrMeses = getMeses();
        $arrFecha = explode("/", $arrData['fecha_solicitud_formato']);
        $dia = $arrFecha[0];
        $mes = $arrMeses[$arrFecha[1]];
        $vigencia = $arrFecha[2];
        $strFirma = "Se firma a los $dia días del mes de $mes del $vigencia,";

        //dep($arrData);
        if($nombreFirma == ''){
            $linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");

            $codArea = $arrData["solicita"];
            $sql_cargo = "SELECT codcargo, nombrecargo FROM planaccargos WHERE codpadre = 1 AND dependencia = $codArea AND estado = 'S'";
            $row_cargo = mysqli_fetch_assoc(mysqli_query($linkbd, $sql_cargo));
            $cargoFirma = $row_cargo["nombrecargo"] != "" ? $row_cargo["nombrecargo"] : "";
            $cargoFirma = strtoupper($cargoFirma);
            $codCargo = $row_cargo["codcargo"] != "" ? $row_cargo["codcargo"] : "";

            $sql_documento = "SELECT cedulanit FROM planestructura_terceros WHERE codcargo = '$codCargo' AND estado = 'S'";
            $row_documento = mysqli_fetch_assoc(mysqli_query($linkbd, $sql_documento));
            $documento = $row_documento["cedulanit"] != "" ? $row_documento["cedulanit"] : "";

            $sql_nombre = "SELECT CONCAT(nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2) AS nombre FROM terceros WHERE cedulanit = '$documento'";
            $row_nombre = mysqli_fetch_assoc(mysqli_query($linkbd, $sql_nombre));
            $nombreFirma = preg_replace("/\s+/", " ", trim($row_nombre["nombre"]));
            $nombreFirma = strtoupper($nombreFirma);
        }
        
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
        //$pdf->cell(90,4,"Responsable: Profesional Universitario",'LRTB',0,'L',1);
        $pdf->cell(90,4,"",'LRTB',0,'L',1);

        $pdf->ln();
        $pdf->ln();
        $pdf->ln();

        $pdf->Output($strFileName.'.pdf', 'I');
    }

?>


