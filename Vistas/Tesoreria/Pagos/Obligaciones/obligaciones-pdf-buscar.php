<?php
$arrFullData = $data['datos'] ?? [];
$strTitulo = $data['titulo_pagina'] ?? 'OBLIGACIONES';
$strModulo = $data['modulo'] ?? 'TESORERIA';
$strFileName = $data['nombre_archivo'] ?? 'listado_obligaciones.pdf';

class ObligacionesBuscarPDF extends TCPDF
{
    public $strModulo = 'TESORERIA';
    public $strTitulo = 'OBLIGACIONES';

    public function Header()
    {
        $request = configBasica();
        $strNit = $request['nit'] ?? '';
        $strRazon = $request['razonsocial'] ?? '';

        $logoPath = file_exists('imagenes/escudo.jpg')
            ? 'imagenes/escudo.jpg'
            : (file_exists('assets/img/logo_ideal.jpeg') ? 'assets/img/logo_ideal.jpeg' : '');

        if ($logoPath !== '') {
            $this->Image($logoPath, 13, 13, 20, 20, '', '', 'T', true, 300, '', false, false, 0, false, false, false);
        }

        $this->SetFont('helvetica', 'B', 8);
        $this->SetY(10);
        $this->RoundedRect(10, 10, 259, 25, 1, '');
        $this->Cell(0.1);
        $this->Cell(26, 25, '', 'R', 0, 'L');

        $this->SetY(8);
        $this->SetX(40);
        $this->SetFont('helvetica', 'B', 9);
        $this->Cell(195, 15, strtoupper($strRazon), 0, 0, 'C');

        $this->SetFont('helvetica', 'B', 7);
        $this->SetY(12);
        $this->SetX(40);
        $this->Cell(195, 15, 'NIT: ' . $strNit, 0, 0, 'C');

        $this->SetFont('helvetica', 'B', 9);
        $this->SetY(23);
        $this->SetX(36);
        $this->Cell(233, 12, strtoupper($this->strModulo . ' - ' . $this->strTitulo), 'T', 0, 'C');

        $this->SetFont('helvetica', 'B', 7);
        $this->SetY(10);
        $this->SetX(239);
        $this->Cell(30, 13, ' FECHA: ' . date('d/m/Y'), 'L', 0, 'L');
    }

    public function Footer()
    {
        $request = configBasica();
        $strDireccion = !empty($request['direccion']) ? 'Dirección: ' . strtoupper($request['direccion']) : '';
        $strWeb = !empty($request['web']) ? 'Página web: ' . strtoupper($request['web']) : '';
        $strEmail = !empty($request['email']) ? 'Email: ' . strtoupper($request['email']) : '';
        $strTelefono = !empty($request['telefono']) ? 'Teléfonos: ' . $request['telefono'] : '';
        $strUsuario = searchUser($_SESSION['cedulausu'])['nom_usu'] ?? '';
        $strNick = $_SESSION['nickusu'] ?? '';
        $strFecha = date('d/m/Y H:i:s');
        $strIp = $_SERVER['REMOTE_ADDR'] ?? '';

        $this->SetY(-17);
        $this->SetFont('helvetica', 'I', 6);
        $this->Cell(259, 1, '', 'T', 1, 'C');
        $txt = trim($strDireccion . ' ' . $strTelefono) . "\n" . trim($strEmail . ' ' . $strWeb);
        $this->Write(0, $txt, '', 0, 'C', true, 0, false, false, 0);

        $this->Cell(45, 5, 'Hecho por: ' . $strUsuario, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(35, 5, 'Impreso por: ' . $strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(45, 5, 'IP: ' . $strIp, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(40, 5, 'Fecha: ' . $strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(54, 5, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(40, 5, 'Página ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}

$pdf = new ObligacionesBuscarPDF('L', 'mm', 'Letter', true, 'UTF-8', false);
$pdf->strModulo = $strModulo;
$pdf->strTitulo = $strTitulo;
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('IDEALSAS');
$pdf->SetTitle($strTitulo);
$pdf->SetSubject($strTitulo);
$pdf->SetMargins(10, 38, 10);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(17);
$pdf->SetAutoPageBreak(true, 20);

$widths = [18, 16, 18, 52, 93, 26, 18, 18];

$renderHeaderTabla = function () use ($pdf, $widths) {
    $pdf->SetFillColor(153, 221, 255);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', 'B', 8);

    $headers = ['Obligación', 'Vigencia', 'Numero RP', 'Tercero', 'Detalle', 'Valor', 'Fecha', 'Estado'];
    $aligns  = ['C', 'C', 'C', 'L', 'L', 'R', 'C', 'C'];

    foreach ($headers as $i => $label) {
        $pdf->MultiCell($widths[$i], 6, $label, 1, $aligns[$i], true, 0, '', '', true, 0, false, true, 6, 'M', true);
    }
    $pdf->Ln();
    $pdf->SetFillColor(255, 255, 255);
    $pdf->SetFont('helvetica', '', 7.5);
};

$pdf->AddPage();
$renderHeaderTabla();

$estadosMap = [
    'S' => 'Activo',
    'N' => 'Anulado',
    'P' => 'Pagado',
    'R' => 'Reversado',
];

foreach ($arrFullData as $row) {
    $terceroTexto = trim(($row['tercero'] ?? '') . ' - ' . ($row['nombre'] ?? ''));
    $detalleTexto = (string) ($row['conceptorden'] ?? '');
    $estadoTexto  = $estadosMap[$row['estado'] ?? ''] ?? 'Desconocido';
    $valorTexto   = formatNum(floatval($row['valorpagar'] ?? 0), 2);

    $lineasTercero = $pdf->getNumLines($terceroTexto, $widths[3]);
    $lineasDetalle = $pdf->getNumLines($detalleTexto, $widths[4]);
    $maxLineas = max(1, $lineasTercero, $lineasDetalle);
    $rowHeight = max(6, $maxLineas * 4.2);

    if ($pdf->GetY() + $rowHeight > 192) {
        $pdf->AddPage();
        $renderHeaderTabla();
    }

    $pdf->MultiCell($widths[0], $rowHeight, (string) ($row['id_orden'] ?? ''), 1, 'C', false, 0, '', '', true, 0, false, true, $rowHeight, 'M', true);
    $pdf->MultiCell($widths[1], $rowHeight, (string) ($row['vigencia'] ?? ''), 1, 'C', false, 0, '', '', true, 0, false, true, $rowHeight, 'M', true);
    $pdf->MultiCell($widths[2], $rowHeight, (string) ($row['id_rp'] ?? ''), 1, 'C', false, 0, '', '', true, 0, false, true, $rowHeight, 'M', true);
    $pdf->MultiCell($widths[3], $rowHeight, $terceroTexto, 1, 'L', false, 0, '', '', true, 0, false, true, $rowHeight, 'M', true);
    $pdf->MultiCell($widths[4], $rowHeight, $detalleTexto, 1, 'L', false, 0, '', '', true, 0, false, true, $rowHeight, 'M', true);
    $pdf->MultiCell($widths[5], $rowHeight, $valorTexto, 1, 'R', false, 0, '', '', true, 0, false, true, $rowHeight, 'M', true);
    $pdf->MultiCell($widths[6], $rowHeight, (string) ($row['fecha'] ?? ''), 1, 'C', false, 0, '', '', true, 0, false, true, $rowHeight, 'M', true);
    $pdf->MultiCell($widths[7], $rowHeight, $estadoTexto, 1, 'C', false, 0, '', '', true, 0, false, true, $rowHeight, 'M', true);
    $pdf->Ln();
}

$pdf->Output($strFileName, 'I');
die();
