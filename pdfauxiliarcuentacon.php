<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	require('comun.inc');
	require "funciones.inc";
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	require_once("tcpdf/tcpdf_include.php");
	date_default_timezone_set("America/Bogota");

	/**
	 * Valor numerico de un campo del formulario (admite separador de miles).
	 */
	function valorNumericoPdf($valor): float
	{
		return (float) str_replace(',', '', (string) $valor);
	}

	class MYPDF extends TCPDF
	{
		public function Header()
		{
			$linkbd = conectar_v7();
			$linkbd->set_charset("utf8");
			$nit = '';
			$rs = '';
			$res = mysqli_query($linkbd, "SELECT * FROM configbasica WHERE estado='S'");
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$nit = $row[0];
				$rs = $row[1];
			}

			//Marco, escudo y datos de la entidad
			$this->Image(App\Storage\Branding::logoPath(), 12, 12, 25, 25, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);
			$this->SetDrawColor(0, 0, 0);
			$this->RoundedRect(10, 10, 260, 29, 1, '1111');
			$this->Line(40, 10, 40, 39);
			$this->Line(210, 10, 210, 39);
			$this->SetFont('helvetica', 'B', 13);
			$this->SetXY(40, 10);
			$this->Cell(170, 8, strtoupper($rs), 0, 0, 'C');
			$this->SetFont('helvetica', 'B', 10);
			$this->SetXY(40, 17);
			$this->Cell(170, 5, $nit, 0, 0, 'C');

			//Titulo y cuenta
			$this->Line(40, 23, 210, 23);
			$this->SetFont('helvetica', 'B', 13);
			$this->SetXY(40, 23);
			$this->Cell(170, 8, 'AUXILIAR CUENTA CONTABLE', 0, 0, 'C');
			$this->SetFont('helvetica', '', 9);
			$this->SetXY(40, 31);
			$this->Cell(170, 6, 'Cuenta: ' . ($_POST['cuenta'] ?? '') . ' ' . ($_POST['ncuenta'] ?? ''), 0, 0, 'C', false, '', 1);

			//Periodo
			$this->SetFont('helvetica', 'B', 9);
			$this->SetXY(211, 12);
			$this->Cell(58, 5, 'PERIODO', 0, 0, 'C');
			$this->SetFont('helvetica', '', 9);
			$this->SetXY(211, 20);
			$this->Cell(58, 5, 'Desde: ' . ($_POST['fecha'] ?? ''), 0, 0, 'C');
			$this->SetXY(211, 27);
			$this->Cell(58, 5, 'Hasta: ' . ($_POST['fecha2'] ?? ''), 0, 0, 'C');

			//Cabecera de la tabla
			$this->SetFillColor(208,250,229);
			$this->SetFont('helvetica', 'B', 8);
			$this->SetXY(10, 42);
			$this->Cell(20, 10, 'Fecha', 1, 0, 'C', true);
			$this->Cell(38, 10, 'Tipo Comp - No Comp', 1, 0, 'C', true);
			$this->Cell(66, 10, 'Tercero', 1, 0, 'C', true);
			$this->Cell(12, 10, 'CC', 1, 0, 'C', true);
			$this->Cell(31, 10, 'Saldo Anterior', 1, 0, 'C', true);
			$this->Cell(62, 5, 'Movimiento Periodo', 1, 0, 'C', true);
			$this->Cell(31, 10, 'Saldo Final', 1, 0, 'C', true);
			$this->SetXY(177, 47);
			$this->Cell(31, 5, 'Debitos', 1, 0, 'C', true);
			$this->Cell(31, 5, 'Creditos', 1, 0, 'C', true);
		}

		public function Footer()
		{
			$linkbd = conectar_v7();
			$linkbd->set_charset("utf8");
			$direccion = '';
			$telefonos = '';
			$web = '';
			$email = '';
			$res = mysqli_query($linkbd, "SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'");
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$direccion = strtoupper($row[0]);
				$telefonos = $row[1];
				$web = strtoupper($row[2]);
				$email = strtoupper($row[3]);
			}

			$this->SetY(-25);
			$this->SetFont('helvetica', 'I', 8);
			$this->Cell(0, 0, 'Impreso por: ' . ($_SESSION['nickusu'] ?? ''), 0, 1, 'L');

			$this->SetDrawColor(0, 0, 0);
			$this->Line(10, $this->GetY() + 2, 270, $this->GetY() + 2);
			$this->SetY(-19);
			$this->SetFont('helvetica', 'BI', 7);
			$this->Cell(0, 4, "Dirección: $direccion, Teléfonos: $telefonos", 0, 1, 'C');
			$this->Cell(0, 4, "Email: $email, Página web: $web", 0, 1, 'C');
			$this->SetFont('helvetica', 'I', 8);
			$this->Cell(0, 4, 'Página ' . $this->getAliasNumPage() . ' de ' . $this->getAliasNbPages(), 0, 0, 'C');
		}
	}

	$pdf = new MYPDF('L', 'mm', 'LETTER', true, 'UTF-8', false);
	$pdf->SetDocInfoUnicode(true);
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('Ideal10sas');
	$pdf->SetTitle('Auxiliar Cuenta Contable');
	$pdf->SetSubject('Auxiliar Cuenta Contable');
	$pdf->SetKeywords('Auxiliar, Cuenta Contable');
	$pdf->SetMargins(10, 53, 10);
	$pdf->SetHeaderMargin(10);
	$pdf->SetFooterMargin(25);
	$pdf->SetAutoPageBreak(true, 28);
	$pdf->SetCellPadding(1);
	if (@file_exists(__DIR__ . '/lang/spa.php')) {
		require_once(__DIR__ . '/lang/spa.php');
		$pdf->setLanguageArray($l);
	}
	$pdf->AddPage();

	$pdf->SetDrawColor(180, 180, 180);
	$pdf->SetFont('helvetica', '', 8);

	/**
	 * Recorta el texto con "..." para que quepa en el ancho de la celda.
	 */
	$ajustar = function (string $texto, float $ancho) use ($pdf): string {
		if ($pdf->GetStringWidth($texto) <= $ancho) {
			return $texto;
		}
		while ($texto !== '' && $pdf->GetStringWidth($texto . '...') > $ancho) {
			$texto = mb_substr($texto, 0, -1);
		}

		return rtrim($texto) . '...';
	};

	/*
	 * Seven auxiliary screens post here and not all of them send every column
	 * (Auxiliar por Cuenta / Tercero sends no voucher, date or cost center),
	 * so the rows are counted on the longest column that came in.
	 */
	$columnasFila = ['tipocomps', 'ncomps', 'fechas', 'terceros', 'saldanteriores', 'debitos', 'creditos', 'nuevosaldos'];
	$filas = max(array_map(static fn (string $columna): int => count((array) ($_POST[$columna] ?? [])), $columnasFila));
	for ($con = 0; $con < $filas; $con++) {
		if ($con % 2 == 0) {
			$pdf->SetFillColor(255, 255, 255);
		} else {
			$pdf->SetFillColor(240,253,244);
		}
		$comprobante = implode('-', array_filter([(string) ($_POST['tipocomps'][$con] ?? ''), (string) ($_POST['ncomps'][$con] ?? '')], 'strlen'));
		$tercero = implode(' - ', array_filter([(string) ($_POST['terceros'][$con] ?? ''), (string) ($_POST['nterceros'][$con] ?? '')], 'strlen'));
		$pdf->Cell(20, 5, '' . ($_POST['fechas'][$con] ?? ''), 'LR', 0, 'C', true);
		$pdf->Cell(38, 5, $ajustar($comprobante, 36), 'LR', 0, 'L', true);
		$pdf->Cell(66, 5, $ajustar($tercero, 64), 'LR', 0, 'L', true);
		$pdf->Cell(12, 5, '' . ($_POST['ccs'][$con] ?? ''), 'LR', 0, 'C', true);
		$pdf->Cell(31, 5, number_format((float) valorNumericoPdf($_POST['saldanteriores'][$con] ?? 0), 2), 'LR', 0, 'R', true);
		$pdf->Cell(31, 5, number_format((float) valorNumericoPdf($_POST['debitos'][$con] ?? 0), 2), 'LR', 0, 'R', true);
		$pdf->Cell(31, 5, number_format((float) valorNumericoPdf($_POST['creditos'][$con] ?? 0), 2), 'LR', 0, 'R', true);
		$pdf->Cell(31, 5, number_format((float) valorNumericoPdf($_POST['nuevosaldos'][$con] ?? 0), 2), 'LR', 1, 'R', true);
	}

	//Totales
	$pdf->SetDrawColor(0, 0, 0);
	$pdf->SetFillColor(208,250,229);
	$pdf->SetFont('helvetica', 'B', 9);
	$pdf->Cell(136, 6, 'TOTAL', 1, 0, 'R', true);
	$pdf->Cell(31, 6, number_format((float) valorNumericoPdf($_POST['totiniciales'] ?? 0), 2, ".", ","), 1, 0, 'R', true);
	$pdf->Cell(31, 6, number_format((float) valorNumericoPdf($_POST['sumadebitos'] ?? 0), 2, ".", ","), 1, 0, 'R', true);
	$pdf->Cell(31, 6, number_format((float) valorNumericoPdf($_POST['sumacreditos'] ?? 0), 2, ".", ","), 1, 0, 'R', true);
	$pdf->Cell(31, 6, number_format((float) valorNumericoPdf($_POST['totnuevosaldos'] ?? 0), 2, ".", ","), 1, 1, 'R', true);

	$pdf->Output('auxiliar_cuenta_contable.pdf', 'I');
