<?php
	require_once('tcpdf/tcpdf_include.php');
	require('comun.inc');
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	date_default_timezone_set("America/Bogota");

	class PDF extends TCPDF
	{
		public function Header()
		{
			$linkbd = conectar_v7();
			$linkbd->set_charset("utf8");
			$sqlr = "SELECT * FROM configbasica WHERE estado='S'";
			$res = mysqli_query($linkbd, $sqlr);
			$nit = '';
			$rs = '';
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$nit = $row[0];
				$rs = $row[1];
			}

			//Marco, escudo y datos de la entidad
			$this->Image(App\Storage\Branding::logoPath(), 12, 12, 25, 25, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);
			$this->SetDrawColor(0, 0, 0);
			$this->RoundedRect(10, 10, 196, 29, 1, '1111');
			$this->Line(40, 10, 40, 39);
			$this->SetFont('helvetica', 'B', 12);
			$this->SetXY(40, 10);
			$this->Cell(114, 9, strtoupper($rs), 0, 0, 'C');
			$this->SetFont('helvetica', 'B', 11);
			$this->SetXY(40, 18);
			$this->Cell(114, 6, $nit, 0, 0, 'C');

			//Titulo
			$this->Line(40, 26, 154, 26);
			$this->SetFont('helvetica', 'B', 13);
			$this->SetXY(40, 26);
			$this->Cell(114, 13, 'BALANCE DE PRUEBA', 0, 0, 'C');

			//Rango del reporte
			$this->Line(154, 10, 154, 39);
			$this->SetFont('helvetica', 'B', 8);
			$this->SetXY(155, 11);
			$this->Cell(50, 5, 'Cuenta: ' . ($_POST['cuenta1'] ?? '') . ' - ' . ($_POST['cuenta2'] ?? ''), 0, 0, 'L');
			$this->SetXY(155, 18);
			$this->Cell(50, 5, 'Desde: ' . ($_POST['fecha'] ?? ''), 0, 0, 'L');
			$this->SetXY(155, 25);
			$this->Cell(50, 5, 'Hasta: ' . ($_POST['fecha2'] ?? ''), 0, 0, 'L');
			if (!empty($_POST['cc'])) {
				$ccId = mysqli_real_escape_string($linkbd, (string) $_POST['cc']);
				$sqlr = "SELECT nombre FROM centrocosto WHERE estado='S' AND id_cc='$ccId'";
				$res = mysqli_query($linkbd, $sqlr);
				$row = $res ? mysqli_fetch_row($res) : null;
				if ($row) {
					$this->SetXY(155, 32);
					$this->Cell(50, 5, 'C. Costo: ' . $row[0], 0, 0, 'L');
				}
			}

			//Cabecera de la tabla
			$this->SetFillColor(208,250,229);
			$this->SetFont('helvetica', 'B', 9);
			$this->SetXY(10, 42);
			$this->Cell(24, 10, 'Cod. Cuenta', 1, 0, 'C', true);
			$this->Cell(52, 10, 'Nombre de la Cuenta', 1, 0, 'C', true);
			$this->Cell(30, 10, 'Saldo Anterior', 1, 0, 'C', true);
			$this->Cell(60, 5, 'Movimiento Mes', 1, 0, 'C', true);
			$this->Cell(30, 10, 'Saldo Final', 1, 0, 'C', true);
			$this->SetXY(116, 47);
			$this->Cell(30, 5, 'Debitos', 1, 0, 'C', true);
			$this->Cell(30, 5, 'Creditos', 1, 0, 'C', true);
		}

		public function Footer()
		{
			$this->SetY(-15);
			$this->SetFont('helvetica', 'I', 8);
			$this->Cell(196, 0, '', 'T', 1);
			$this->Cell(98, 8, 'Impreso por: ' . ($_SESSION['nickusu'] ?? '') . '   IP: ' . ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 0, 'L');
			$this->Cell(98, 8, 'Pagina ' . $this->getAliasNumPage() . ' de ' . $this->getAliasNbPages(), 0, 0, 'R');
		}
	}

	$pdf = new PDF('P', 'mm', 'LETTER', true, 'UTF-8', false);
	$pdf->SetCreator('IDEAL10');
	$pdf->SetAuthor('IDEAL10');
	$pdf->SetTitle('Balance de Prueba');
	$pdf->SetMargins(10, 53, 10);
	$pdf->SetHeaderMargin(10);
	$pdf->SetFooterMargin(15);
	$pdf->SetAutoPageBreak(true, 20);
	$pdf->SetCellPadding(1);
	$pdf->AddPage();

	$pdf->SetDrawColor(180, 180, 180);
	$pdf->SetFont('helvetica', '', 8);

	$cuentas = $_POST['dcuentas'] ?? [];
	foreach ($cuentas as $con => $cuenta) {
		$pdf->SetFillColor($con % 2 == 0 ? 255 : 240, $con % 2 == 0 ? 255 : 253, $con % 2 == 0 ? 255 : 244);
		$pdf->Cell(24, 5, '' . $cuenta, 'LR', 0, 'L', true);
		$nombre = '' . ($_POST['dncuentas'][$con] ?? '');
		while ($pdf->GetStringWidth($nombre) > 49 && $nombre !== '') {
			$nombre = rtrim(mb_substr($nombre, 0, mb_strlen($nombre) - 2)) . '...';
			if ($pdf->GetStringWidth($nombre) <= 49) {
				break;
			}
			$nombre = rtrim(mb_substr($nombre, 0, -3));
		}
		$pdf->Cell(52, 5, $nombre, 'LR', 0, 'L', true);
		$pdf->Cell(30, 5, '' . ($_POST['dsaldoant'][$con] ?? ''), 'LR', 0, 'R', true);
		$pdf->Cell(30, 5, '' . ($_POST['ddebitos'][$con] ?? ''), 'LR', 0, 'R', true);
		$pdf->Cell(30, 5, '' . ($_POST['dcreditos'][$con] ?? ''), 'LR', 0, 'R', true);
		$pdf->Cell(30, 5, '' . ($_POST['dsaldo'][$con] ?? ''), 'LR', 1, 'R', true);
	}

	$pdf->SetDrawColor(0, 0, 0);
	$pdf->SetFillColor(208,250,229);
	$pdf->SetFont('helvetica', 'B', 9);
	$pdf->Cell(76, 6, 'TOTAL', 1, 0, 'R', true);
	$pdf->Cell(30, 6, number_format((float) ($_POST['tsaldoant'] ?? 0), 2, ".", ","), 1, 0, 'R', true);
	$pdf->Cell(30, 6, number_format((float) ($_POST['tdebito'] ?? 0), 2, ".", ","), 1, 0, 'R', true);
	$pdf->Cell(30, 6, number_format((float) ($_POST['tcredito'] ?? 0), 2, ".", ","), 1, 0, 'R', true);
	$pdf->Cell(30, 6, number_format((float) ($_POST['tsaldofinal'] ?? 0), 2, ".", ","), 1, 1, 'R', true);

	$pdf->Output('balance_de_prueba.pdf', 'I');
