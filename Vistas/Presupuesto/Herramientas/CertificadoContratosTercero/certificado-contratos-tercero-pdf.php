<?php

$entidad = $data['entidad'] ?? [];
$tercero = $data['tercero'] ?? [];
$contratos = $data['contratos'] ?? [];

if (empty($tercero) || empty($contratos)) {
    return;
}

class CertificadoContratosPdf extends TCPDF
{
    public $entidad = [];
    public $fechaExpedicion = '';
    public $documentoTercero = '';
    public $elaboradoPor = '';

    public function Header()
    {
        $strNit = trim((string) ($this->entidad['nit'] ?? ''));
        $strRazon = mb_strtoupper(trim((string) ($this->entidad['razonsocial'] ?? '')), 'UTF-8');

        // Escudo institucional (parte izquierda)
        $escudoPath = BASE_URL . '/imagenes/escudo.jpg';
        if (file_exists($escudoPath)) {
            $this->Image($escudoPath, 13, 13, 20, 20, '', '', 'T', true, 300, '', false, false, 0, false, false, false);
        }

        // Recuadro principal del encabezado (misma estética que registroExport_controller.php)
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.2);
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('helvetica', 'B', 8);
        $this->SetY(10);
        $this->RoundedRect(10, 10, 190, 25, 1, '1111');
        $this->Cell(0.1);
        $this->Cell(26, 25, '', 'R', 0, 'L');

        // Nombre de la entidad y NIT
        $this->SetY(8);
        $this->SetX(36);
        $this->SetFont('helvetica', 'B', 9);
        $this->Cell(129, 15, $strRazon, 0, 0, 'C');

        $this->SetFont('helvetica', 'B', 7);
        $this->SetY(12);
        $this->SetX(36);
        $this->Cell(129, 15, 'NIT: ' . $strNit, 0, 0, 'C');

        // Título del formato en barra inferior del encabezado
        $this->SetFont('helvetica', 'B', 9);
        $this->SetY(23);
        $this->SetX(36);
        $this->Cell(164, 12, 'CERTIFICADO DE CONTRATOS POR TERCERO', 'T', 0, 'C');

        // Bloque derecho con fecha de expedición y documento
        $this->SetFont('helvetica', 'B', 7.5);
        $this->SetY(10);
        $this->SetX(165);
        $this->Cell(35, 6.5, ' FECHA: ' . $this->fechaExpedicion, 'L', 0, 'L');
        $this->SetY(16.5);
        $this->SetX(165);
        $this->Cell(35, 6.5, ' DOC: ' . $this->documentoTercero, 'L', 0, 'L');

        $this->SetFont('helvetica', '', 8);
        $this->Ln(12);
    }

    public function Footer()
    {
        $strDireccion = !empty($this->entidad['direccion'])
            ? 'Dirección: ' . mb_strtoupper(trim((string) $this->entidad['direccion']), 'UTF-8')
            : '';
        $strTelefono = !empty($this->entidad['telefono'])
            ? 'Teléfonos: ' . trim((string) $this->entidad['telefono'])
            : '';
        $strEmail = !empty($this->entidad['email'])
            ? 'Email: ' . mb_strtoupper(trim((string) $this->entidad['email']), 'UTF-8')
            : '';
        $strWeb = !empty($this->entidad['web'])
            ? 'Página web: ' . mb_strtoupper(trim((string) $this->entidad['web']), 'UTF-8')
            : '';

        $strNick = trim((string) ($_SESSION['nickusu'] ?? ''));
        $strIp = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));

        $linea1 = trim($strDireccion . ' ' . $strTelefono);
        $linea2 = trim($strEmail . ' ' . $strWeb);
        $txt = trim($linea1 . ($linea2 !== '' ? "\n" . $linea2 : ''));

        $this->SetY(-17);
        $this->SetTextColor(0, 0, 0);
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.2);
        $this->SetFont('helvetica', 'I', 6);
        $this->Cell(190, 2, '', 'T', 1, 'C');

        if ($txt !== '') {
            $this->MultiCell(190, 3, $txt, 0, 'C', false, 1);
        }

        $this->Cell(50, 5, 'Hecho por: ' . $this->elaboradoPor, 0, 0, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(30, 5, 'Impreso por: ' . $strNick, 0, 0, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(30, 5, 'IP: ' . $strIp, 0, 0, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(30, 5, '', 0, 0, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(30, 5, 'IDEAL.10 S.A.S', 0, 0, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(20, 5, 'Página ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, 0, 'C', 0, '', 0, false, 'T', 'M');
    }
}

$pdf = new CertificadoContratosPdf('P', 'mm', 'Letter', true, 'UTF-8', false);
$pdf->entidad = $entidad;
$pdf->fechaExpedicion = trim((string) ($data['fecha_expedicion_formato'] ?? date('d/m/Y')));
$pdf->documentoTercero = trim((string) ($tercero['cedulanit'] ?? ''));
$pdf->elaboradoPor = trim((string) ($data['elaborado_por'] ?? ''));

$pdf->SetDocInfoUnicode(true);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('IDEALSAS');
$pdf->SetTitle($data['titulo_pagina'] ?? 'CERTIFICADO DE CONTRATOS POR TERCERO');
$pdf->SetSubject('CERTIFICADO DE CONTRATOS POR TERCERO');
$pdf->SetKeywords('TCPDF, PDF, certificado, contratos');
$pdf->SetMargins(10, 38, 10);
$pdf->SetHeaderMargin(38);
$pdf->SetFooterMargin(17);
$pdf->SetAutoPageBreak(true, 22);

$pdf->AddPage();
$pdf->SetDrawColor(0, 0, 0);
$pdf->SetLineWidth(0.2);
$pdf->SetTextColor(0, 0, 0);

// Encabezado de certificación
$razonSocialUpper = mb_strtoupper(trim((string) ($entidad['razonsocial'] ?? '')), 'UTF-8');
$deptoUpper = mb_strtoupper(trim((string) ($entidad['departamento'] ?? '')), 'UTF-8');
$nombreEntidadCompleto = $razonSocialUpper;
if ($deptoUpper !== '' && mb_stripos($razonSocialUpper, $deptoUpper, 0, 'UTF-8') === false) {
    $nombreEntidadCompleto .= ' - ' . $deptoUpper;
}

$firmaCargo = trim((string) ($data['firma_cargo'] ?? ''));
$firmaNombre = trim((string) ($data['firma_nombre'] ?? ''));

$encabezadoSuscrito = $firmaCargo !== ''
    ? 'EL SUSCRITO ' . mb_strtoupper($firmaCargo, 'UTF-8') . ' DEL ' . $nombreEntidadCompleto
    : 'EL SUSCRITO REPRESENTANTE DEL ' . $nombreEntidadCompleto;

$nombreTerceroUpper = mb_strtoupper(trim((string) ($tercero['nombre'] ?? '')), 'UTF-8');
$siglaDoc = trim((string) ($tercero['tipo_documento_sigla'] ?? 'cc'));
$docFormateado = trim((string) ($tercero['documento_formateado'] ?? ($tercero['cedulanit'] ?? '')));
$tipoDocId = (int) ($tercero['tipodoc'] ?? 0);
$articuloDoc = in_array($tipoDocId, [11, 31, 41], true) ? 'el' : 'la';

$fechaIniFormato = $data['fecha_inicial_formato'] ?? '';
$fechaFinFormato = $data['fecha_final_formato'] ?? '';
$fechaExpFormato = $data['fecha_expedicion_formato'] ?? date('d/m/Y');

// Banda azul de certificación (estética registroExport_controller.php)
$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetFillColor(153, 221, 255);
$pdf->MultiCell(190, 5.5, 'CERTIFICACIÓN DE CONTRATOS', 'LRBT', 'C', true, 1, '', '', true, 0, false, true, 5.5, 'M', true);

// Cuerpo introductorio en recuadro blanco
$pdf->SetFillColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 8.5);
$textoSuscrito = $encabezadoSuscrito . "\nCERTIFICA:";
$hSuscrito = max(9, $pdf->getStringHeight(190, $textoSuscrito) + 3);
$pdf->MultiCell(190, $hSuscrito, $textoSuscrito, 'LR', 'C', true, 1, '', '', true, 0, false, true, $hSuscrito, 'M', false);

$introTexto = "Que {$nombreTerceroUpper}, identificado con {$articuloDoc} {$siglaDoc} número {$docFormateado}, "
    . "ha celebrado con la entidad desde {$fechaIniFormato} hasta {$fechaFinFormato} los siguientes contratos:";
$pdf->SetFont('helvetica', '', 8.5);
$hIntro = max(8, $pdf->getStringHeight(190, $introTexto) + 3);
$pdf->MultiCell(190, $hIntro, $introTexto, 'LRB', 'L', true, 1, '', '', true, 0, false, true, $hIntro, 'M', false);
$pdf->Ln(2);

// Bloque DATOS BENEFICIARIO (misma paleta y grilla que registroExport_controller.php)
$pdf->SetFont('helvetica', 'B', 8.5);
$pdf->SetFillColor(153, 221, 255);
$pdf->MultiCell(190, 5, 'DATOS BENEFICIARIO', 'LRBT', 'C', true, 1, '', '', true, 0, false, true, 5, 'M', true);

$pdf->SetFont('helvetica', 'B', 8);
$pdf->SetFillColor(245, 245, 245);
$pdf->MultiCell(28, 5.5, 'DOCUMENTO:', 'LRBT', 'L', true, 0, '', '', true, 0, false, true, 5.5, 'M', true);
$pdf->SetFont('helvetica', '', 8);
$pdf->SetFillColor(255, 255, 255);
$pdf->MultiCell(32, 5.5, $docFormateado, 'LRBT', 'C', true, 0, '', '', true, 0, false, true, 5.5, 'M', true);
$pdf->SetFont('helvetica', 'B', 8);
$pdf->SetFillColor(245, 245, 245);
$pdf->MultiCell(28, 5.5, 'BENEFICIARIO:', 'LRBT', 'L', true, 0, '', '', true, 0, false, true, 5.5, 'M', true);
$pdf->SetFont('helvetica', '', 8);
$pdf->SetFillColor(255, 255, 255);
$pdf->MultiCell(102, 5.5, $nombreTerceroUpper, 'LRBT', 'L', true, 1, '', '', true, 0, false, true, 5.5, 'M', true);

$pdf->SetFont('helvetica', 'B', 8);
$pdf->SetFillColor(245, 245, 245);
$pdf->MultiCell(28, 5.5, 'PERIODO:', 'LRBT', 'L', true, 0, '', '', true, 0, false, true, 5.5, 'M', true);
$pdf->SetFont('helvetica', '', 8);
$pdf->SetFillColor(255, 255, 255);
$pdf->MultiCell(72, 5.5, "{$fechaIniFormato} al {$fechaFinFormato}", 'LRBT', 'C', true, 0, '', '', true, 0, false, true, 5.5, 'M', true);
$pdf->SetFont('helvetica', 'B', 8);
$pdf->SetFillColor(245, 245, 245);
$pdf->MultiCell(45, 5.5, 'TOTAL CONTRATOS:', 'LRBT', 'L', true, 0, '', '', true, 0, false, true, 5.5, 'M', true);
$pdf->SetFont('helvetica', 'B', 8);
$pdf->SetFillColor(255, 255, 255);
$pdf->MultiCell(45, 5.5, (string) count($contratos), 'LRBT', 'C', true, 1, '', '', true, 0, false, true, 5.5, 'M', true);
$pdf->Ln(3);

// Relación de contratos
$valorTotal = (float) ($data['valor_total'] ?? 0);

foreach ($contratos as $contrato) {
    $etiquetaContrato = trim((string) ($contrato['contrato_etiqueta'] ?? ''));
    $objetoTexto = trim((string) ($contrato['objeto'] ?? ''));
    $valorLetrasTexto = trim((string) ($contrato['valor_letras'] ?? ''));
    $tipoNombre = trim((string) ($contrato['tipo_contrato_nombre'] ?? ''));

    $pdf->SetFont('helvetica', '', 8);
    $hObjeto = max(8, $pdf->getStringHeight(160, $objetoTexto) + 2);
    $hValorLetras = max(6, $pdf->getStringHeight(160, $valorLetrasTexto) + 2);
    $hTipo = max(6, $pdf->getStringHeight(56, $tipoNombre) + 2);
    $alturaBloque = 5.5 + $hObjeto + $hValorLetras + 6 + $hTipo + 4;

    if ($pdf->GetY() + $alturaBloque > ($pdf->getPageHeight() - 25)) {
        $pdf->AddPage();
    }

    // Cabecera azul del contrato
    $pdf->SetFont('helvetica', 'B', 8.5);
    $pdf->SetFillColor(153, 221, 255);
    $pdf->MultiCell(190, 5.5, 'CONTRATO: ' . $etiquetaContrato, 'LRBT', 'L', true, 1, '', '', true, 0, false, true, 5.5, 'M', true);

    // Objeto
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->SetFillColor(245, 245, 245);
    $pdf->MultiCell(30, $hObjeto, 'OBJETO:', 'LRBT', 'L', true, 0, '', '', true, 0, false, true, $hObjeto, 'M', true);
    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetFillColor(255, 255, 255);
    $pdf->MultiCell(160, $hObjeto, $objetoTexto, 'LRBT', 'L', true, 1, '', '', true, 0, false, true, $hObjeto, 'M', true);

    // Valor en letras y números
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->SetFillColor(245, 245, 245);
    $pdf->MultiCell(30, $hValorLetras, 'VALOR:', 'LRBT', 'L', true, 0, '', '', true, 0, false, true, $hValorLetras, 'M', true);
    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetFillColor(255, 255, 255);
    $pdf->MultiCell(160, $hValorLetras, $valorLetrasTexto, 'LRBT', 'L', true, 1, '', '', true, 0, false, true, $hValorLetras, 'M', true);

    // Subtabla de detalle (190mm exactos)
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->SetFillColor(245, 245, 245);
    $pdf->MultiCell(56, 6, 'Tipo', 'LRBT', 'C', true, 0, '', '', true, 0, false, true, 6, 'M', true);
    $pdf->MultiCell(32, 6, 'Valor', 'LRBT', 'R', true, 0, '', '', true, 0, false, true, 6, 'M', true);
    $pdf->MultiCell(24, 6, 'Fecha inicio', 'LRBT', 'C', true, 0, '', '', true, 0, false, true, 6, 'M', true);
    $pdf->MultiCell(26, 6, 'Fecha Termin', 'LRBT', 'C', true, 0, '', '', true, 0, false, true, 6, 'M', true);
    $pdf->MultiCell(24, 6, 'Porc Ejec (%)', 'LRBT', 'R', true, 0, '', '', true, 0, false, true, 6, 'M', true);
    $pdf->MultiCell(28, 6, 'Estado', 'LRBT', 'C', true, 1, '', '', true, 0, false, true, 6, 'M', true);

    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetFillColor(255, 255, 255);
    $pdf->MultiCell(56, $hTipo, $tipoNombre, 'LRBT', 'L', true, 0, '', '', true, 0, false, true, $hTipo, 'M', true);
    $pdf->MultiCell(32, $hTipo, '$ ' . ($contrato['valor_tabla'] ?? '0,00'), 'LRBT', 'R', true, 0, '', '', true, 0, false, true, $hTipo, 'M', true);
    $pdf->MultiCell(24, $hTipo, $contrato['fecha_inicio_formato'] ?? '--', 'LRBT', 'C', true, 0, '', '', true, 0, false, true, $hTipo, 'M', true);
    $pdf->MultiCell(26, $hTipo, $contrato['fecha_terminacion_formato'] ?? '--', 'LRBT', 'C', true, 0, '', '', true, 0, false, true, $hTipo, 'M', true);
    $pdf->MultiCell(24, $hTipo, ($contrato['porcentaje_ejecucion_formato'] ?? '0,00') . '%', 'LRBT', 'R', true, 0, '', '', true, 0, false, true, $hTipo, 'M', true);
    $pdf->MultiCell(28, $hTipo, $contrato['estado_ejecucion'] ?? '', 'LRBT', 'C', true, 1, '', '', true, 0, false, true, $hTipo, 'M', true);

    $pdf->Ln(3);
}

// Fila de valor total certificado (estilo registroExport_controller.php)
if ($pdf->GetY() + 48 > ($pdf->getPageHeight() - 22)) {
    $pdf->AddPage();
}

$pdf->SetFont('helvetica', 'B', 8.5);
$pdf->SetFillColor(245, 245, 245);
$pdf->MultiCell(158, 6, 'VALOR TOTAL CERTIFICADO:', 'LRBT', 'R', true, 0, '', '', true, 0, false, true, 6, 'M', true);
$pdf->SetFillColor(255, 255, 255);
$pdf->MultiCell(32, 6, '$ ' . number_format($valorTotal, 2, ',', '.'), 'LRBT', 'R', true, 1, '', '', true, 0, false, true, 6, 'M', true);

$pdf->Ln(3);

// Constancia de expedición
$pdf->SetFont('helvetica', '', 8.5);
$pdf->SetFillColor(245, 245, 245);
$pdf->MultiCell(
    190,
    6,
    "En constancia de lo antes mencionado, se expide a petición del interesado a los {$fechaExpFormato}.",
    'LRBT',
    'L',
    true,
    1,
    '',
    '',
    true,
    0,
    false,
    true,
    6,
    'M',
    true
);

$pdf->Ln(6);

// Recuadro de firma (misma estética DATOS QUIEN CERTIFICA de registroExport_controller.php)
$xFirma = 60;
$wFirma = 90;

$pdf->SetX($xFirma);
$pdf->SetFont('helvetica', 'B', 7);
$pdf->SetFillColor(153, 221, 255);
$pdf->Cell($wFirma, 4.5, 'DATOS QUIEN CERTIFICA', 'LRTB', 1, 'C', true);

$pdf->SetX($xFirma);
$pdf->SetFont('helvetica', 'B', 7);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($wFirma, 4.5, ' NOMBRE: ' . mb_strtoupper($firmaNombre, 'UTF-8'), 'LRTB', 1, 'L', true);

$pdf->SetX($xFirma);
$pdf->SetFont('helvetica', 'B', 7);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($wFirma, 4.5, ' CARGO: ' . mb_strtoupper($firmaCargo, 'UTF-8'), 'LRTB', 1, 'L', true);

$pdf->SetX($xFirma);
$pdf->SetFont('helvetica', '', 7);
$pdf->SetFillColor(255, 255, 255);
$pdf->Cell($wFirma, 16, 'Firma', 'LRTB', 1, 'C', true);

$nombreArchivo = ($data['nombre_archivo'] ?? 'certificado_contratos') . '.pdf';
$pdf->Output($nombreArchivo, 'I');
