<?php
	require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	require"funciones.inc";
	require_once 'Librerias/core/Helpers.php';
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$vigusu=vigencia_usuarios($_SESSION['cedulausu']);


	/**
	 * Siglas que se conservan en mayusculas al normalizar un texto.
	 */
	const SIGLAS_PDF = ['NIT', 'IVA', 'ICA', 'CC', 'SGP', 'DIAN', 'PAC', 'UVT', 'SSF', 'CSF', 'SAS', 'ESE', 'EPS', 'IPS', 'ARL', 'RUT', 'CDP', 'RP', 'CXP', 'SENA', 'SISBEN', 'PSE'];
	const PALABRAS_MENORES_PDF = ['de', 'del', 'la', 'las', 'el', 'los', 'y', 'e', 'o', 'u', 'en', 'a', 'por', 'para', 'con', 'al'];

	/**
	 * Convierte un texto en mayusculas a "Tipo Titulo" (nombres, descripciones).
	 */
	function textoTituloPdf(string $texto): string
	{
		$partes = preg_split('/(\s+)/u', mb_strtolower(trim($texto)), -1, PREG_SPLIT_DELIM_CAPTURE);
		$primera = true;
		foreach ($partes as $i => $parte) {
			if ($parte === '' || trim($parte) === '') {
				continue;
			}
			$mayus = mb_strtoupper($parte);
			if (in_array($mayus, SIGLAS_PDF, true) || preg_match('/^([a-z]\.){1,}[a-z]?\.?$/iu', $parte)) {
				$partes[$i] = $mayus;
			} elseif (!$primera && in_array($parte, PALABRAS_MENORES_PDF, true)) {
				$partes[$i] = $parte;
			} else {
				$partes[$i] = mb_strtoupper(mb_substr($parte, 0, 1)) . mb_substr($parte, 1);
			}
			$primera = false;
		}

		return implode('', $partes);
	}

	/**
	 * Convierte un texto en mayusculas a "Tipo oracion" (concepto, valor en letras).
	 * Con $soloSiGrita, si el texto no viene en mayusculas solo se pone mayuscula a la primera letra.
	 */
	function textoOracionPdf(string $texto, bool $soloSiGrita = false): string
	{
		$texto = trim($texto);
		if ($soloSiGrita) {
			$letras = preg_replace('/[^\p{L}]/u', '', $texto);
			if ($letras === '' || mb_strlen(preg_replace('/[^\p{Lu}]/u', '', $letras)) / mb_strlen($letras) < 0.6) {
				return mb_strtoupper(mb_substr($texto, 0, 1)) . mb_substr($texto, 1);
			}
		}
		$resultado = mb_strtolower($texto);
		$resultado = preg_replace_callback('/(^|[.!?]\s+)(\p{L})/u', fn ($m) => $m[1] . mb_strtoupper($m[2]), $resultado);
		$resultado = preg_replace_callback('/\b(' . implode('|', array_map('strtolower', SIGLAS_PDF)) . ')\b/iu', fn ($m) => mb_strtoupper($m[1]), $resultado);
		$resultado = preg_replace('/\bm\/cte\b/iu', 'M/Cte', $resultado);

		return $resultado;
	}

	class MYPDF extends TCPDF {
		public function Header() {
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$nit = '';
			$rs = '';
			$sqlr="SELECT nit, razonsocial FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd,$sqlr);
			while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null){
				$nit=$row[0];
				$rs=strtoupper($row[1]);
			}

			$this->SetTextColor(0,0,0);

			//Marco, escudo y datos de la entidad
			$this->Image(App\Storage\Branding::logoPath(), 12, 12, 25, 25, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);
			$this->SetDrawColor(0,0,0);
			$this->RoundedRect(10, 10, 196, 29, 1, '1111');
			$this->Line(40, 10, 40, 39);
			$this->Line(160, 10, 160, 39);
			$this->SetFont('helvetica','B',12);
			$this->SetXY(40, 10);
			$this->Cell(120, 9, $rs, 0, 0, 'C');
			$this->SetFont('helvetica','B',11);
			$this->SetXY(40, 18);
			$this->Cell(120, 6, $nit, 0, 0, 'C');

			//Titulo
			$this->Line(40, 26, 160, 26);
			$this->SetFont('helvetica','B',14);
			$this->SetXY(40, 26);
			$this->Cell(120, 13, 'RECIBO OFICIAL DE CAJA', 0, 0, 'C');

			//Numero y fecha
			$this->SetFont('helvetica','B',10);
			$this->SetXY(161, 12);
			$this->Cell(44, 5, 'NÚMERO', 0, 0, 'C');
			$this->SetFont('helvetica','B',13);
			$this->SetXY(161, 17);
			$this->Cell(44, 7, $_POST['idcomp'] ?? '', 0, 0, 'C');
			$this->Line(160, 26, 206, 26);
			$this->SetFont('helvetica','B',10);
			$this->SetXY(161, 28);
			$this->Cell(44, 5, 'FECHA', 0, 0, 'C');
			$this->SetFont('helvetica','',10);
			$this->SetXY(161, 33);
			$this->Cell(44, 5, $_POST['fecha'] ?? '', 0, 0, 'C');
		}

		public function Footer()
		{
			//Marca de agua segun el estado del recibo
			$estado = $_POST['estado'] ?? 'ACTIVO';
			if ($estado != 'ACTIVO') {
				$this->StartTransform();
				$this->SetY(90);
				$this->SetX(40);
				$this->SetFont('helvetica','B',66);
				$this->SetTextColor(255,120,140);
				$this->SetAlpha(0.35);
				$this->Rotate(20);
				$this->Cell(10,0,$estado == 'REVERSADO' ? 'REVERSADO' : 'ANULADO',0,0,'L',false,0,0,false,'T','C');
				$this->SetAlpha(1);
				$this->StopTransform();
				$this->SetTextColor(0,0,0);
			}

			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$direcc = '';
			$telefonos = '';
			$dirweb = '';
			$coemail = '';
			$sqlr="SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd,$sqlr);
			while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
			{
				$direcc=strtoupper($row[0]);
				$telefonos=$row[1];
				$dirweb=strtoupper($row[3]);
				$coemail=strtoupper($row[2]);
			}

			$usuarioElaboro = mysqli_real_escape_string($linkbd, (string) ($_POST['usuario_elaboro'] ?? ''));
			$resUsuario = mysqli_query($linkbd, "SELECT nom_usu FROM usuarios WHERE usu_usu = '$usuarioElaboro'");
			$rowUsuario = $resUsuario ? mysqli_fetch_row($resUsuario) : null;

			$this->SetY(-25);
			$this->SetFont('helvetica','I',8);
			$this->Cell(0, 0, 'Elaboró: '. textoTituloPdf((string) ($rowUsuario[0] ?? '')), 0, 1, 'L');

			$this->SetDrawColor(0,0,0);
			$this->Line(10, $this->GetY() + 2, 206, $this->GetY() + 2);
			$this->SetY(-19);
			$this->SetFont('helvetica', 'BI', 7);
			$this->Cell(0, 4, "Dirección: $direcc, Teléfonos: $telefonos", 0, 1, 'C');
			$this->Cell(0, 4, "Email: $dirweb, Página web: $coemail", 0, 1, 'C');
			$this->SetFont('helvetica', 'I', 8);
			$this->Cell(0, 4, 'Página '.$this->getAliasNumPage().' de '.$this->getAliasNbPages(), 0, 0, 'C');
		}
	}

	$pdf = new MYPDF('P','mm','LETTER', true, 'UTF-8', false);
	$pdf->SetDocInfoUnicode(true);
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('G&CSAS');
	$pdf->SetTitle('Modulo Tesoreria');
	$pdf->SetSubject('Recibo de Caja');
	$pdf->SetKeywords('Recibo de Caja');
	$pdf->SetMargins(10, 44, 10);
	$pdf->SetHeaderMargin(10);
	$pdf->SetFooterMargin(25);
	$pdf->SetAutoPageBreak(TRUE, 28);
	if (@file_exists(__DIR__.'/lang/spa.php'))
	{
		require_once(__DIR__.'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}
	$pdf->AddPage();

	$colorEtiqueta = [214,238,255];
	$colorTitulo = [153,221,255];
	$pdf->SetDrawColor(180,180,180);

	//Valor destacado
	$pdf->SetFont('helvetica','B',13);
	$pdf->SetFillColor($colorTitulo[0],$colorTitulo[1],$colorTitulo[2]);
	$pdf->Cell(98,9,'VALOR RECIBIDO',1,0,'C',true);
	$pdf->Cell(98,9,'$'.($_POST['totalcf'] ?? ''),1,1,'C',false);
	$pdf->Ln(3);

	//Datos del recibo
	$fila = function (string $etiqueta, string $valor, bool $zebra, int $tamano = 10) use ($pdf, $colorEtiqueta) {
		$pdf->SetFont('helvetica','',$tamano);
		$lineas = max(1, $pdf->getNumLines($valor, 146));
		$alto = max(7, $lineas * 4.6 + 2.4);
		$pdf->SetFont('helvetica','B',9);
		$pdf->SetFillColor($colorEtiqueta[0],$colorEtiqueta[1],$colorEtiqueta[2]);
		$pdf->MultiCell(50, $alto, $etiqueta, 1, 'L', true, 0, '', '', true, 0, false, true, $alto, 'M');
		$pdf->SetFont('helvetica','',$tamano);
		$zebra ? $pdf->SetFillColor(245,245,245) : $pdf->SetFillColor(255,255,255);
		$pdf->MultiCell(146, $alto, $valor, 1, 'L', true, 1, '', '', true, 0, false, true, $alto, 'M');
	};

	$cuotas = '';
	if (($_POST['tipo'] ?? '') == "1") {
		$idacuerdo = (int) ($_POST['idrecaudo'] ?? 0);
		$resCuota = mysqli_query($linkbd, "SELECT cuotas,cuota_pagada FROM tesoacuerdopredial WHERE idacuerdo=$idacuerdo");
		$filaCuota = $resCuota ? mysqli_fetch_row($resCuota) : null;
		if ($filaCuota) {
			$cuotas = ' - Cuota No. '.$filaCuota[1].' de '.$filaCuota[0];
		}
	}

	$fila('RECIBIMOS DE', textoTituloPdf(mb_convert_encoding($_POST['ntercero'] ?? '', 'UTF-8', 'ISO-8859-1')), false);
	$fila('C.C. o NIT', (string) ($_POST['tercero'] ?? ''), true);
	$fila('LA SUMA DE', textoOracionPdf((string) ($_POST['letras'] ?? '')), false, 9);
	$fila('CONCEPTO', textoOracionPdf((string) ($_POST['concepto'] ?? ''), true), true, 9);
	$fila('LIQUIDACIÓN No', substr((string) ($_POST['idrecaudo'] ?? ''), 0, 60).$cuotas, false);

	//Forma de pago
	$esCaja = ($_POST['modorec'] ?? '') == 'caja';
	$esBanco = ($_POST['modorec'] ?? '') == 'banco';
	$pdf->SetFont('helvetica','B',9);
	$pdf->SetFillColor($colorEtiqueta[0],$colorEtiqueta[1],$colorEtiqueta[2]);
	$pdf->Cell(50,7,'FORMA DE PAGO',1,0,'L',true);
	$pdf->SetFont('helvetica','',10);
	$pdf->SetFillColor(245,245,245);
	$pdf->Cell(30,7,'EFECTIVO  '.($esCaja ? '[X]' : '[  ]'),'TB',0,'L',true);
	$pdf->Cell(30,7,'BANCO  '.($esBanco ? '[X]' : '[  ]'),'TB',0,'L',true);
	$pdf->Cell(86,7,$esBanco ? 'Cuenta: '.($_POST['cb'] ?? '').' '.textoTituloPdf((string) ($_POST['nbanco'] ?? '')) : '','TBR',1,'L',true,'',1);
	$pdf->Ln(5);

	//Detalle
	$pdf->SetFont('helvetica','B',10);
	$pdf->SetFillColor($colorTitulo[0],$colorTitulo[1],$colorTitulo[2]);
	$pdf->Cell(196,6,'DETALLE DEL RECAUDO',1,1,'C',true);
	$pdf->SetFillColor($colorEtiqueta[0],$colorEtiqueta[1],$colorEtiqueta[2]);
	$pdf->Cell(150,6,'DESCRIPCIÓN',1,0,'C',true);
	$pdf->Cell(46,6,'VALOR',1,1,'C',true);
	$pdf->SetFont('helvetica','',9);

	$codigos = (array) ($_POST['dcoding'] ?? []);
	$con = 0;
	foreach ($codigos as $con => $codigo) {
		$pdf->SetFillColor($con % 2 == 0 ? 245 : 255, $con % 2 == 0 ? 245 : 255, $con % 2 == 0 ? 245 : 255);
		if ($codigo != '') {
			$pdf->Cell(150,6,$codigo.' - '.textoOracionPdf((string) ($_POST['dncoding'][$con] ?? ''), true),'LR',0,'L',true,'',1);
			$pdf->Cell(46,6,number_format((float) ($_POST['dvalores'][$con] ?? 0),2),'LR',1,'R',true);
		} else {
			$pdf->Cell(150,6,'','LR',0,'L',true);
			$pdf->Cell(46,6,'','LR',1,'R',true);
		}
	}
	$filas = count($codigos);
	for ($i = $filas; $i < 6; $i++) {
		$pdf->SetFillColor($i % 2 == 0 ? 245 : 255, $i % 2 == 0 ? 245 : 255, $i % 2 == 0 ? 245 : 255);
		$pdf->Cell(150,6,'','LR',0,'L',true);
		$pdf->Cell(46,6,'','LR',1,'R',true);
	}
	$pdf->SetFont('helvetica','B',10);
	$pdf->SetFillColor($colorTitulo[0],$colorTitulo[1],$colorTitulo[2]);
	$pdf->Cell(150,7,'TOTAL',1,0,'R',true);
	$pdf->Cell(46,7,'$'.($_POST['totalcf'] ?? ''),1,1,'R',true);

	//Firmas
	$firmas = array_map(
		static fn (App\Pdf\Signatory $firmante): array => ['nombre' => $firmante->name, 'cargo' => $firmante->position],
		(new App\Pdf\DocumentSigners(App\Database::connection()))->of(Modules\Tesoreria\DocumentoFirmado::ReciboCaja, (int) ($_POST['idcomp'] ?? 0), (string) ($_POST['fecha'] ?? ''))
	);
	if ($firmas === []) {
		$firmas[] = ['nombre' => '', 'cargo' => 'FIRMA'];
	}
	$pdf->SetDrawColor(0,0,0);
	$pdf->Ln(6);
	for ($x = 0; $x < count($firmas); $x += 2) {
		if ($pdf->GetY() > 236) {
			$pdf->AddPage();
		}
		$pdf->Ln(16);
		$y = $pdf->GetY();
		$par = array_slice($firmas, $x, 2);
		$ancho = count($par) == 2 ? 98 : 196;
		foreach ($par as $i => $firma) {
			$x0 = count($par) == 2 ? 10 + $i * 98 : 10;
			$centro = $x0 + $ancho / 2;
			$pdf->Line($centro - 32, $y, $centro + 32, $y);
			$pdf->SetXY($x0, $y + 1);
			$pdf->SetFont('helvetica','B',8);
			$pdf->Cell($ancho, 4, (string) $firma['nombre'], 0, 1, 'C');
			$pdf->SetX($x0);
			$pdf->SetFont('helvetica','',7);
			$pdf->Cell($ancho, 4, (string) $firma['cargo'], 0, 1, 'C');
		}
		$pdf->SetY($y + 10);
	}

	$pdf->Output('reporterecaudo.pdf', 'I');
