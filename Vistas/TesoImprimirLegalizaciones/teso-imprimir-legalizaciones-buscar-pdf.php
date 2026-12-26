<?php

use App\Identity\Identity;

    class MYPDF extends TCPDF {
        private $intConsecutivo;
        private $strFecha;
        private $strTitulo;
        private $strModulo;
        public $hechoPor = '';
        public $estadoDocumento = '';
        protected $last_page_flag = false;

        public function Close() {
            $this->last_page_flag = true;
            parent::Close();
        }

        public function Header()
        {
            $arrData = explode(",",$this->getHeaderData()['string']);
            $this->intConsecutivo = $arrData[0];
            $this->strFecha = $arrData[1];
            $this->strTitulo = $arrData[2];
            $this->strModulo = $arrData[3];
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

            if($this->estadoDocumento=="N"){
                $img_file = "assets/img/reversado.png";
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

            $this->Cell(50, 10, 'Hecho por: '. $this->hechoPor, 00, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(30, 10, 'Impreso por: '.$strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(30, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
            $this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Página ' . $this->getPageNumGroupAlias() . ' de ' . $this->getPageGroupAlias(), 0, false, 'C');
        }
    }

    function get_name_concepto_contable($codigo) {
        $con = new Mysql();
        $sql = "SELECT nombre FROM conceptoscontables WHERE modulo = 4 AND tipo = 'LE' AND codigo = '$codigo'";
        $data = $con->select($sql);
        return $data["nombre"];
    }

    $arrData = json_decode($_POST["data"], true);
    $strTitulo = $data['titulo_pagina'];
    $con = new Mysql();
    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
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
    if (@file_exists(__DIR__.'/lang/spa.php'))
    {
        require_once(__DIR__.'/lang/spa.php');
        $pdf->setLanguageArray($l);
    }
    $cantidadObligaciones = count((array) $arrData);
    $currentIndex = 0;
    $i = 1;
    $intSaltoPagina = 220;

    foreach ($arrData as $d) {
        $currentIndex++;
        $strFileName = $data['nombre_archivo'];
        $strModulo = $data['modulo'];
        $strTitulo = $data['titulo_pagina'];
        $arrFecha = explode("-",$d['fecha']);
        $strFecha = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];
        $vigencia = $arrFecha[0];

        $sql_funcion = "SELECT id FROM teso_funciones WHERE nombre = 'Legalizacion Comision'";
        $row_funcion = $con->select($sql_funcion);
        $sql_auditoria = "SELECT usuario FROM teso_auditoria WHERE teso_funciones_id = $row_funcion[id] AND consecutivo = '$d[consecutivo]'";
        $row_auditoria = $con->select($sql_auditoria);
        if ($row_auditoria["usuario"] != "") {
            $strUsuario = $row_auditoria["usuario"];
        } else {
            $strUsuario = Identity::users()->byDocument((string) ($_SESSION['cedulausu'] ?? ''))?->displayName ?? '';
        }

        $pdf->hechoPor = $strUsuario;
        $pdf->estadoDocumento = $d["estado"];
        
        $sql = "SELECT tercero AS documento, concepto AS codigo, cuenta_contable AS cuenta, valor FROM teso_legalizacion_det WHERE consec_legalizacion = $d[consecutivo]";
        $arr_detalle = $con->select_all($sql);
        foreach ($arr_detalle as $key => $value) {
            $arr_detalle[$key]["nombre"] = getNombreTercero($value["documento"]);
            $arr_detalle[$key]["concepto"] = get_name_concepto_contable($value["codigo"]);
        }

        $sql_comprobantes = "SELECT cuenta, detalle, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = 48 AND numerotipo = $d[consecutivo] ORDER BY id_det ASC";
        $row_comprobantes = $con->select_all($sql_comprobantes);

        foreach ($row_comprobantes as $key => $comprobante) {
            $sql_cuenta = "SELECT nombre FROM cuentasnicsp WHERE cuenta = '$comprobante[cuenta]'";
            $row_cuenta = $con->select($sql_cuenta);
            $row_comprobantes[$key]["nombre_cuenta"] = $row_cuenta["nombre"] != "" ? $row_cuenta["nombre"] : "Cuenta no creada";
        }

        $pdf->setHeaderData("",0,"","$d[consecutivo],$strFecha,$strTitulo,$strModulo");
       
        $pdf->AddPage();

        $pdf->SetFillColor(255,255,255);
        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(208,250,229);
        $pdf->MultiCell(190,5,"INFORMACIÓN GENERAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',8);
        $pdf->MultiCell(20,5,"CONSECUTIVO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,5,$d['consecutivo'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,5,"FECHA:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,5,$strFecha,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,5,"COD OBLIGACIÓN:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,5,$d['cod_obligacion'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,5,"VALOR:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,5,"$" . number_format((float) ($d['valor_legalizacion'] ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(35,5,"BENEFICIARIO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(155,5,"$d[tercero] - $d[nomTercero]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(35,10,"OBJETO DE OBLIGACIÓN:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(155,10,$d['objeto_obligacion'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(35,10,"DETALLE LEGALIZACIÓN:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(155,10,$d["detalle"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

        if (!empty($arr_detalle)) {
            $pdf->ln();
            $pdf->SetFont('helvetica','B',9);
            $pdf->SetFillColor(208,250,229);
            $pdf->MultiCell(190,5,"DESAGREACIÓN","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $pdf->MultiCell(70,8,"Tercero","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(70,8,"Concepto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,8,"Cuenta contable","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(25,8,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $pdf->SetFont('helvetica','',8);
            $pdf->SetFillColor(255,255,255);

            foreach ($arr_detalle as $item) {
                $getY = $pdf->getY();
                if ($getY > 200) {
                    $pdf->AddPage();
                }

                $height = $pdf->getNumLines($item['nombre'])*5;
                $pdf->MultiCell(70,$height,"$item[documento] - $item[nombre]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(70,$height,"$item[codigo] - $item[concepto]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(25,$height,"$item[cuenta]","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(25,$height,"$".number_format((float) ($item["valor"] ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
            }
        }

        if (!empty($row_comprobantes)) {
            $pdf->SetFont('helvetica','B',8);
            $pdf->SetFillColor(208,250,229);
            $pdf->MultiCell(190,5,"DISCRIMINACIÓN CONTABLE","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $pdf->MultiCell(30,10,"Cuenta","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(40,10,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(60,10,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,10,"Debito","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,10,"Credito","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $pdf->SetFont('helvetica','',8);
            $pdf->SetFillColor(255,255,255);
            $totalDebito = $totalCredito = 0;
            foreach ($row_comprobantes as $comprobante) {
                $saldoCuenta = round($comprobante["valdebito"],2) - round($comprobante["valcredito"], 2);
                if($saldoCuenta < 0){
                    $ValDebito = 0;
                    $ValCredito = $comprobante["valcredito"];
                }else{
                    $ValDebito = $comprobante["valdebito"];
                    $ValCredito = 0;
                }
                $height = $pdf->getNumLines($comprobante['detalle'])*7;
                $pdf->MultiCell(30,$height,"$comprobante[cuenta]","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(40,$height,"$comprobante[nombre_cuenta]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(60,$height,"$comprobante[detalle]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,$height,"$".number_format((float) ($ValDebito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);      
                $pdf->MultiCell(30,$height,"$".number_format((float) ($ValCredito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);      
    
                $totalDebito += $ValDebito;
                $totalCredito += $ValCredito;
                $pdf->ln();
                $getY = $pdf->getY();
                if ($getY > 200) {
                    $pdf->AddPage();
                }
            }
    
            $pdf->SetFont('helvetica','B',8);
            $pdf->MultiCell(130,5,"TOTALES:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,5,"$".number_format((float) ($totalDebito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,5,"$".number_format((float) ($totalCredito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        }

        /* Firmas de documento */
        $firmas = [];
        $sql_firmas = "SELECT id_cargo, id_comprobante FROM pptofirmas WHERE id_comprobante = '28' AND vigencia = '$vigencia'";
        $row_firmas = $con->select_all($sql_firmas);

        foreach ($row_firmas as $firma) {
            if ($firma["id_cargo"] == 0) {
                $dataCargos = [
                    "nombre" => buscatercero($_POST['tercero']),
                    "cargo" => "Beneficiario"
                ];

                array_push($firmas, $dataCargos);
            } else {
                $sql_funcionario ="SELECT cedulanit,(SELECT nombrecargo FROM planaccargos WHERE codcargo = '$firma[id_cargo]') AS cargo FROM planestructura_terceros where codcargo = '$firma[id_cargo]' AND estado = 'S'";
                $row_funcionario = $con->select($sql_funcionario);

                $sql_empleado = "SELECT concat(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2) AS nombre FROM terceros t, planestructura_terceros pt, planaccargos pl WHERE pt.estado='S' AND pt.cedulanit = t.cedulanit AND pl.codcargo = pt.codcargo AND t.cedulanit LIKE '%$row_funcionario[cedulanit]%' ORDER BY t.apellido1, t.apellido2, t.nombre1, t.nombre2";
                $row_empleado = $con->select($sql_empleado);

                $dataCargos = [
                    "nombre" => $row_empleado["nombre"],
                    "cargo" => $row_funcionario["cargo"]
                ];
                array_push($firmas, $dataCargos);
            }
        }

        $cantidadFirmas = count($firmas);
        $anchoMaximo = 190;

        $pdf->setY(240);

        if ($cantidadFirmas == 1) {
            $anchoFirma = min($anchoMaximo, 80); // Ancho máximo de 95 si hay una firma
        } elseif ($cantidadFirmas == 2) {
            $anchoFirma = min($anchoMaximo / 2, 80); // Ancho máximo de 95 para cada firma si hay dos firmas
        } else {
            $anchoFirma = $anchoMaximo / $cantidadFirmas; // Distribuir el ancho equitativamente si hay más de dos firmas
        }

        $pdf->SetFont('helvetica','B',6);
        $pdf->SetFillColor(208,250,229);

        if ($cantidadFirmas == 1) {
            $pdf->setX(60);
        } else if ($cantidadFirmas == 2) {
            $pdf->setX(20);
        }

        foreach ($firmas as $firma) {
            $pdf->Cell($anchoFirma, 5, "Datos personales", 1, 0, 'C', true);
        }

        $pdf->Ln();
        $pdf->SetFont('helvetica','B',6);
        $pdf->SetFillColor(255,255,255);

        if ($cantidadFirmas == 1) {
            $pdf->setX(60);
        } else if ($cantidadFirmas == 2) {
            $pdf->setX(20);
        }

        foreach ($firmas as $firma) {
            $pdf->Cell($anchoFirma, 5, " Nombre: $firma[nombre]", 1, 0, 'L', true);
        }

        $pdf->Ln();

        if ($cantidadFirmas == 1) {
            $pdf->setX(60);
        } else if ($cantidadFirmas == 2) {
            $pdf->setX(20);
        }

        foreach ($firmas as $firma) {
            $pdf->Cell($anchoFirma, 5, " Cargo: $firma[cargo]", 1, 0, 'L', true);
        }

        $pdf->Ln();

        if ($cantidadFirmas == 1) {
            $pdf->setX(60);
        } else if ($cantidadFirmas == 2) {
            $pdf->setX(20);
        }

        foreach ($firmas as $firma) {
            $pdf->cell($anchoFirma,15,'Firma','LRTB',0,'C',1);
        }

        if ($currentIndex != $cantidadObligaciones) {
            $pdf->startPageGroup();
        }
    }

    $pdf->Output('legalizaciones'.'.pdf', 'I');
?>