<?php
$consecutivo = $data['consecutivo'];
$arrCab = $data['data']['cabecera'];
$arrDet = $data['data']['detalle'];
$con = getConexion();

if (!empty($arrCab)) {
    if (!class_exists('MYPDFFactura')) {
        class MYPDFFactura extends TCPDF {
            public $intConsecutivo;
            public $strFecha = "";
            public $strTitulo = "";
            public $strModulo = "";
            public $strEstado = "";
            public $strFirma = "";

            public function Header() {
                $request = configBasica();
                $strNit = $request['nit'];
                $strRazon = $request['razonsocial'];

                // Logo
                $this->Image(App\Storage\Branding::logoPath(), 13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);
                $this->SetFont('helvetica', 'B', 8);
                $this->SetY(10);
                $this->RoundedRect(10, 10, 190, 25, 1, '');
                $this->Cell(0.1);
                $this->Cell(26, 25, '', 'R', 0, 'L');
                $this->SetY(8);
                $this->SetX(40);
                $this->SetFont('helvetica', 'B', 9);
                $this->Cell(140, 15, strtoupper("$strRazon"), 0, 0, 'C');
                $this->SetFont('helvetica', 'B', 7);
                $this->SetY(12);
                $this->SetX(40);
                $this->Cell(140, 15, 'NIT: ' . $strNit, 0, 0, 'C');

                // Módulo y Título
                $this->SetFont('helvetica', 'B', 9);
                $this->SetY(23);
                $this->SetX(36);
                $this->Cell(164, 12, $this->strModulo . " - " . $this->strTitulo, 'T', 0, 'C');

                // Fecha y Consecutivo
                $this->SetFont('helvetica', 'B', 7);
                $this->SetY(10);
                $this->SetX(160);
                $this->Cell(40, 7, " FECHA: " . $this->strFecha, "L", 0, 'L');
                $this->SetY(17);
                $this->SetX(160);
                $this->Cell(40, 6, " FACTURA No: " . $this->intConsecutivo, "L", 0, 'L');

                $this->SetFont('times', 'B', 10);
                $this->ln(12);

                // Marca de agua estado
                if ($this->strEstado == "R") {
                    $img_file = media() . "/img/reversado.png";
                    $this->SetAlpha(0.35);
                    $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                    $this->SetAlpha(1);
                } else if ($this->strEstado == "N") {
                    $img_file = media() . "/img/anulado.png";
                    $this->SetAlpha(0.35);
                    $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                    $this->SetAlpha(1);
                }
            }

            public function Footer() {
                $request = configBasica();
                $modulo = getEntidadModulo(9);
                $strDireccion = $request['direccion'] != "" ? "Dirección: " . strtoupper($request['direccion']) : "";
                $strWeb = $request['web'] != "" ? "Página web: " . strtoupper($request['web']) : "";
                $strEmail = $modulo['correo'] != "" ? $modulo['correo'] : "Email: " . strtoupper($request['email']);
                $strTelefono = $request['telefono'] != "" ? "Teléfonos: " . $request['telefono'] : "";
                $strNick = $_SESSION['nickusu'] ?? '';
                $strIp = $_SERVER['REMOTE_ADDR'] ?? '';

                $this->SetFont('helvetica', 'I', 8);
                $txt = <<<EOD
                $strDireccion $strTelefono
                $strEmail $strWeb
                EOD;
                $this->SetFont('helvetica', 'I', 6);
                $this->Cell(190, 10, '', 'T', 0, 'T');
                $this->ln(2);
                $this->Write(0, $txt, '', 0, 'C', true, 0, false, false, 0);

                $this->Cell(50, 10, 'Hecho por: ' . $this->strFirma, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(30, 10, 'Impreso por: ' . $strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(30, 10, 'IP: ' . $strIp, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(30, 10, '', 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
                $this->Cell(20, 10, 'Página ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
            }
        }
    }

    $colores = getColores();
    $strFileName = $data['nombre_archivo'] ?? 'factura_venta_' . $consecutivo;
    $strModulo = $data['modulo'] ?? 'TESORERIA';
    $strTitulo = $data['titulo_pagina'] ?? 'FACTURA DE VENTA';
    $cfg = configBasica();
    $strRazon = $cfg['razonsocial'] ?? '';
    $strFecha = $arrCab['fecha'] ?? '';
    $estado = ($arrCab['estado'] == 'S') ? 'Pendiente de pago' : (($arrCab['estado'] == 'P') ? 'Pago realizado' : (($arrCab['estado'] == 'R') ? 'Reversado' : 'Pago anulado'));

    $idFuncion = getIdFuncionAuditoria('teso_funciones', 'Otros Recaudos');
    $hechoPor = getCedulaAuditoria("teso_auditoria", "teso_funciones_id", $idFuncion, "Crear", $consecutivo);

    // Datos del tercero
    $tercero = getTercero($arrCab['documento_tercero']);
    $docTercero = $arrCab['documento_tercero'];
    if (!empty($tercero['codver'])) {
        $docTercero .= '-' . $tercero['codver'];
    } elseif (!empty($arrCab['codver_tercero'])) {
        $docTercero .= '-' . $arrCab['codver_tercero'];
    }

    $dirTercero = !empty($tercero['direccion']) ? $tercero['direccion'] : ($arrCab['direccion_tercero'] ?? 'No registrada');
    $telTercero = !empty($tercero['telefono']) ? $tercero['telefono'] : '';
    if (!empty($tercero['celular'])) {
        $telTercero .= ($telTercero != '' ? ' - ' : '') . $tercero['celular'];
    }
    if (empty($telTercero)) {
        $telTercero = $arrCab['telefono_tercero'] ?? ($arrCab['celular_tercero'] ?? 'No registrado');
    }
    $emailTercero = !empty($tercero['email']) ? $tercero['email'] : ($arrCab['email_tercero'] ?? 'No registrado');

    $ciudadTercero = "";
    $mnpioCod = !empty($tercero['mnpio']) ? $tercero['mnpio'] : ($arrCab['mnpio_tercero'] ?? '');
    $deptoCod = !empty($tercero['depto']) ? $tercero['depto'] : ($arrCab['depto_tercero'] ?? '');
    if (!empty($mnpioCod) && !empty($deptoCod)) {
        $sqlMnpio = "SELECT nom_mnpio FROM danemnpio WHERE danemnpio = '$mnpioCod' AND danedpto = '$deptoCod'";
        $rowMnpio = $con->select($sqlMnpio);
        if (!empty($rowMnpio['nom_mnpio'])) {
            $ciudadTercero = $rowMnpio['nom_mnpio'];
        }
    }
    if (empty($ciudadTercero)) {
        $ciudadTercero = $cfg['nombre_municipio'] ?? 'CUBARRAL';
    }

    $pdf = new MYPDFFactura('P', 'mm', 'Letter', true, 'UTF-8', false);
    $pdf->strFirma = $hechoPor['usuario'] ?? '';
    $pdf->strFecha = $strFecha;
    $pdf->strModulo = $strModulo;
    $pdf->strTitulo = $strTitulo;
    $pdf->intConsecutivo = $consecutivo;
    $pdf->strEstado = $arrCab['estado'];
    $pdf->SetDocInfoUnicode(true);
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('IDEALSAS');
    $pdf->SetTitle($strTitulo);
    $pdf->SetSubject($strTitulo);
    $pdf->SetKeywords('TCPDF, Factura, Venta, Tesorería');
    $pdf->SetMargins(10, 38, 10);
    $pdf->SetHeaderMargin(38);
    $pdf->SetFooterMargin(17);
    $pdf->SetAutoPageBreak(TRUE, 20);

    if (@file_exists(dirname(__FILE__) . '/lang/spa.php')) {
        require_once(dirname(__FILE__) . '/lang/spa.php');
        $pdf->setLanguageArray($l);
    }

    $pdf->AddPage();
    $pdf->SetFillColor(255, 255, 255);
    $pdf->SetTextColor(0, 0, 0);

    $pdf->SetFont('Helvetica', 'B', 9);
    $pdf->MultiCell(190, 5, "FACTURA DE VENTA", "", 'C', false, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->ln();

    // Bloque de información general
    $pdf->SetFont('Helvetica', '', 8);
    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30, 4, "Factura No.", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(33, 4, $consecutivo, "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30, 4, "Fecha", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(33, 4, $arrCab['fecha'], "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30, 4, "Estado", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(34, 4, $estado, "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30, 4, "Cédula / NIT", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(65, 4, $docTercero, "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30, 4, "Forma de pago", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(65, 4, "Transferencia bancaria", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30, 4, "Señor(es)", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(160, 4, $arrCab['nombre_tercero'], "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30, 4, "Dirección", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(65, 4, $dirTercero, "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30, 4, "Teléfono", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(65, 4, $telTercero, "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30, 4, "Ciudad / Dpto", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(65, 4, $ciudadTercero, "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30, 4, "Correo", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(65, 4, $emailTercero, "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->ln();

    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(30, 4, "Concepto", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(160, 4, $arrCab['concepto'], "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->ln();
    $pdf->ln(2);

    // Listado de conceptos facturados
    $pdf->SetFont('Helvetica', 'B', 8);
    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(190, 4, "DETALLE DE CONCEPTOS FACTURADOS", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->ln();

    $pdf->MultiCell(20, 4, "Código", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->MultiCell(95, 4, "Descripción", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->MultiCell(15, 4, "Cant.", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->MultiCell(30, 4, "V/Unitario", "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->MultiCell(30, 4, "V/Total", "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->ln();

    $pdf->SetFont('Helvetica', '', 7.5);
    $totalSinIva = 0;
    $totalIva = 0;

    foreach ($arrDet as $item) {
        if ($item['codigo'] == 'P08' || stripos($item['descripcion'], 'iva') !== false) {
            $totalIva += floatval($item['valor']);
        } else {
            $totalSinIva += floatval($item['valor']);
            $numLines = max($pdf->getNumLines($item['descripcion'], 95), 1);
            $rowHeight = $numLines * 4;

            $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
            $pdf->MultiCell(20, $rowHeight, $item['codigo'], "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(95, $rowHeight, $item['descripcion'], "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(15, $rowHeight, "1", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(30, $rowHeight, formatNum($item['valor'], 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(30, $rowHeight, formatNum($item['valor'], 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->ln();

            if ($pdf->GetY() > 215) {
                $pdf->AddPage();
            }
        }
    }

    $granTotal = $totalSinIva + $totalIva;

    // Totales
    $pdf->SetFont('Helvetica', 'B', 8);
    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(130, 4, "Subtotal", "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFont('Helvetica', '', 8);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(60, 4, formatNum($totalSinIva, 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->ln();

    $pdf->SetFont('Helvetica', 'B', 8);
    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(130, 4, "IVA", "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFont('Helvetica', '', 8);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(60, 4, formatNum($totalIva, 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->ln();

    $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(130, 4, "TOTAL FACTURA", "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(60, 4, formatNum($granTotal, 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->ln();

    // Valor en letras
    $strLetras = valorEnLetrasDecimal($granTotal, ".");
    $pdf->SetFont('Helvetica', 'B', 8);
    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->MultiCell(20, 5, "Son:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->SetFont('Helvetica', '', 7);
    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->MultiCell(170, 5, strtoupper($strLetras), "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->ln();
    $pdf->ln(1);

    // Info DIAN y Recaudo Asociado
    $infoDian = "Autorización de Facturación según normatividad vigente.";
    if (!empty($cfg['resolucion'])) {
        $infoDian = "Autoriza DIAN: " . $cfg['resolucion'];
        if (!empty($cfg['fecharesol'])) {
            $infoDian .= ", Fecha: " . $cfg['fecharesol'];
        }
        if (!empty($cfg['tipofact'])) {
            $infoDian .= ", Prefijo: " . $cfg['tipofact'];
        }
        if (!empty($cfg['rangofact'])) {
            $infoDian .= ", Factura: " . $cfg['rangofact'];
        }
    } else {
        $infoDian = "Autoriza DIAN 18764015033052, Fecha: 2021-07-12, Prefijo MC, Factura 501 al 3000.";
    }

    $pdf->SetFont('helvetica', 'I', 6.5);
    $pdf->MultiCell(190, 3.5, $infoDian, 0, 'L', false);
    $pdf->MultiCell(190, 3.5, "Liquidación de recaudo asociado No. " . $consecutivo, 0, 'L', false);
    $pdf->MultiCell(190, 3.5, "Esta factura de venta se asimila en todos sus efectos a una letra de cambio según los artículos 772, 773 y 774 del Código de Comercio.", 0, 'L', false);
    $pdf->ln(2);

    // Firma Elaboró
    if ($pdf->GetY() > 215) {
        $pdf->AddPage();
    } else {
        $pdf->ln(4);
    }

    /* $pdf->SetFont('Helvetica', 'B', 8);
    $pdf->SetFillColor($colores['blue_light']['rgb']['r'], $colores['blue_light']['rgb']['g'], $colores['blue_light']['rgb']['b']);
    $pdf->SetX(60);
    $pdf->Cell(90, 4, 'Elaboró', 'LRTB', 0, 'C', 1);
    $pdf->ln();

    $pdf->SetFillColor($colores['white']['rgb']['r'], $colores['white']['rgb']['g'], $colores['white']['rgb']['b']);
    $pdf->SetX(60);
    $pdf->Cell(90, 18, '', 'LRB', 0, 'L', 1);
    $pdf->ln();

    $pdf->SetFont('Helvetica', '', 7);
    $pdf->SetX(60);
    $strNombreElaboro = !empty($hechoPor['usuario']) ? $hechoPor['usuario'] : ($_SESSION['nickusu'] ?? '');
    $pdf->Cell(90, 4, 'Nombre: ' . strtoupper($strNombreElaboro), 'LRB', 0, 'L', 1);
    $pdf->ln(); */

    $pdf->Output($strFileName . '.pdf', 'I');
}
?>
