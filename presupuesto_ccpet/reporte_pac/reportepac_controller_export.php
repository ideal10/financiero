<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    require_once '../../Librerias/core/Helpers.php';
    require_once '../../tcpdf/tcpdf_include.php';
    require_once '../../tcpdf/tcpdf.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT & ~E_NOTICE);

    /**
     * PAC report PDF: header, table colors and footer of the redesigned
     * reports (pdfbalance.php, pdfauxiliarcuentacon.php), letter landscape.
     */
    class ReportePacPdf extends TCPDF {
        private const ANCHO = 260;
        private const ANCHO_FUENTE = 22;
        private const MESES_POR_TABLA = 6;
        private const MESES = ['ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SEP', 'OCT', 'NOV', 'DIC'];

        public string $entidad = '';
        public string $nit = '';
        public string $fechaInicial = '';
        public string $fechaFinal = '';
        public int $totalFuentes = 0;

        /**
         * "2026-01-31" as "31/01/2026".
         */
        public static function fecha(string $fecha): string
        {
            $partes = explode('-', $fecha);

            return count($partes) === 3 ? "{$partes[2]}/{$partes[1]}/{$partes[0]}" : $fecha;
        }

        public function Header(): void
        {
            $escudo = App\Storage\Branding::logoPath();
            if (is_file($escudo)) {
                $this->Image($escudo, 12, 12, 25, 25, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);
            }
            $this->SetDrawColor(0, 0, 0);
            $this->SetTextColor(0, 0, 0);
            $this->RoundedRect(10, 10, self::ANCHO, 29, 1, '1111');
            $this->Line(40, 10, 40, 39);
            $this->Line(210, 10, 210, 39);

            $this->SetFont('helvetica', 'B', 12);
            $this->SetXY(40, 10);
            $this->Cell(170, 7, mb_strtoupper($this->entidad), 0, 0, 'C');
            $this->SetFont('helvetica', 'B', 10);
            $this->SetXY(40, 17);
            $this->Cell(170, 6, 'NIT: '.$this->nit, 0, 0, 'C');

            $this->Line(40, 23, 210, 23);
            $this->SetFont('helvetica', 'B', 13);
            $this->SetXY(40, 24);
            $this->Cell(170, 7, 'REPORTE PAC', 0, 0, 'C');
            $this->SetFont('helvetica', '', 9);
            $this->SetXY(40, 31);
            $this->Cell(170, 6, 'Presupuesto - Programa Anual Mensualizado de Caja', 0, 0, 'C');

            $this->SetFont('helvetica', 'B', 9);
            $this->SetXY(212, 12);
            $this->Cell(56, 6, 'Desde: '.$this->fechaInicial, 0, 0, 'L');
            $this->SetXY(212, 19);
            $this->Cell(56, 6, 'Hasta: '.$this->fechaFinal, 0, 0, 'L');
            $this->SetXY(212, 26);
            $this->Cell(56, 6, 'Fuentes: '.$this->totalFuentes, 0, 0, 'L');
        }

        public function Footer(): void
        {
            $this->SetY(-15);
            $this->SetTextColor(0, 0, 0);
            $this->SetFont('helvetica', 'I', 8);
            $this->Cell(self::ANCHO, 0, '', 'T', 1);
            $this->Cell(self::ANCHO / 2, 8, 'Impreso por: '.($_SESSION['nickusu'] ?? '').'   IP: '.($_SERVER['REMOTE_ADDR'] ?? ''), 0, 0, 'L');
            $this->Cell(self::ANCHO / 2, 8, 'Pagina '.$this->getAliasNumPage().' de '.$this->getAliasNbPages(), 0, 0, 'R');
        }

        /**
         * One section (recaudos, pagos or diferencias): a title band and one
         * table per block of months, the Total column on the last block.
         *
         * @param  list<array<string, mixed>>  $fuentes
         * @param  list<string>  $meses  "YYYY-MM"
         */
        public function seccion(string $titulo, array $fuentes, array $meses, string $valores, string $suma): void
        {
            $bloques = array_chunk($meses, self::MESES_POR_TABLA);
            foreach ($bloques as $numero => $bloque) {
                $conTotal = $numero === array_key_last($bloques);
                $columnas = count($bloque) + ($conTotal ? 1 : 0);
                $anchoValor = min(30, (self::ANCHO - self::ANCHO_FUENTE - 60) / $columnas);
                $anchoNombre = self::ANCHO - self::ANCHO_FUENTE - $anchoValor * $columnas;
                $rotulo = count($bloques) > 1 ? $titulo.'  ('.($numero + 1).' de '.count($bloques).')' : $titulo;

                if ($this->GetY() + 28 > $this->getPageHeight() - 20) {
                    $this->AddPage();
                }
                $this->tituloSeccion($rotulo);
                $this->cabeceraTabla($bloque, $conTotal, $anchoNombre, $anchoValor);

                $totales = array_fill_keys($bloque, 0.0);
                $total = 0.0;
                $this->SetFont('helvetica', '', 8);
                foreach (array_values($fuentes) as $fila => $fuente) {
                    if ($this->GetY() + 6 > $this->getPageHeight() - 20) {
                        $this->AddPage();
                        $this->tituloSeccion($rotulo.'  (continuación)');
                        $this->cabeceraTabla($bloque, $conTotal, $anchoNombre, $anchoValor);
                        $this->SetFont('helvetica', '', 8);
                    }
                    $this->SetDrawColor(180, 180, 180);
                    $this->SetFillColor($fila % 2 === 0 ? 255 : 240, $fila % 2 === 0 ? 255 : 253, $fila % 2 === 0 ? 255 : 244);
                    $this->SetTextColor(0, 0, 0);
                    $this->Cell($anchoNombre, 5, $this->ajustar((string) ($fuente['nombre'] ?? ''), $anchoNombre - 2), 'LR', 0, 'L', true);
                    $this->Cell(self::ANCHO_FUENTE, 5, (string) ($fuente['codigo'] ?? ''), 'LR', 0, 'C', true);
                    foreach ($bloque as $mes) {
                        $valor = (float) ($fuente[$valores][$mes] ?? 0);
                        $totales[$mes] += $valor;
                        $this->valor($anchoValor, 5, $valor, 'LR');
                    }
                    if ($conTotal) {
                        $valor = (float) ($fuente[$suma] ?? 0);
                        $total += $valor;
                        $this->valor($anchoValor, 5, $valor, 'LR');
                    }
                    $this->Ln();
                }

                $this->SetDrawColor(0, 0, 0);
                $this->SetFillColor(208,250,229);
                $this->SetFont('helvetica', 'B', 8);
                $this->SetTextColor(0, 0, 0);
                $this->Cell($anchoNombre + self::ANCHO_FUENTE, 6, 'TOTAL', 1, 0, 'R', true);
                foreach ($bloque as $mes) {
                    $this->valor($anchoValor, 6, $totales[$mes], 1);
                }
                if ($conTotal) {
                    $this->valor($anchoValor, 6, $total, 1);
                }
                $this->Ln(10);
            }
        }

        private function tituloSeccion(string $titulo): void
        {
            $this->SetDrawColor(0, 0, 0);
            $this->SetFillColor(164,244,207);
            $this->SetTextColor(0,96,69);
            $this->SetFont('helvetica', 'B', 10);
            $this->Cell(self::ANCHO, 7, $titulo, 1, 1, 'C', true);
            $this->SetTextColor(0, 0, 0);
        }

        /**
         * @param  list<string>  $meses
         */
        private function cabeceraTabla(array $meses, bool $conTotal, float $anchoNombre, float $anchoValor): void
        {
            $this->SetDrawColor(0, 0, 0);
            $this->SetFillColor(208,250,229);
            $this->SetTextColor(0, 0, 0);
            $this->SetFont('helvetica', 'B', 8);
            $this->Cell($anchoNombre, 7, 'Nombre fuente', 1, 0, 'C', true);
            $this->Cell(self::ANCHO_FUENTE, 7, 'Fuente', 1, 0, 'C', true);
            foreach ($meses as $mes) {
                $this->Cell($anchoValor, 7, $this->nombreMes($mes), 1, 0, 'C', true);
            }
            if ($conTotal) {
                $this->Cell($anchoValor, 7, 'Total', 1, 0, 'C', true);
            }
            $this->Ln();
        }

        /**
         * A right-aligned amount, in red when negative.
         */
        private function valor(float $ancho, float $alto, float $valor, int|string $borde): void
        {
            if ($valor < 0) {
                $this->SetTextColor(200, 30, 30);
            }
            $this->Cell($ancho, $alto, number_format((float) ($valor ?? 0), 2, '.', ','), $borde, 0, 'R', true);
            $this->SetTextColor(0, 0, 0);
        }

        /**
         * "2026-03" as "MAR 2026".
         */
        private function nombreMes(string $mes): string
        {
            $partes = explode('-', $mes);
            $indice = (int) ($partes[1] ?? 0) - 1;

            return isset(self::MESES[$indice]) ? self::MESES[$indice].' '.$partes[0] : $mes;
        }

        /**
         * Shortens the text with "..." until it fits the width.
         */
        private function ajustar(string $texto, float $ancho): string
        {
            if ($this->GetStringWidth($texto) <= $ancho) {
                return $texto;
            }
            while ($texto !== '' && $this->GetStringWidth($texto.'...') > $ancho) {
                $texto = mb_substr($texto, 0, -1);
            }

            return rtrim($texto).'...';
        }
    }

    class ExportController {
        public function exportExcel(){
            if(!empty($_SESSION)){
                $sumatorias = json_decode($_POST['sumatorias'], true);
                $mesesUnicos = json_decode($_POST['mesesUnicos'], true);

                if (! (empty($sumatorias) || empty($mesesUnicos))) {
                    $arrFechaInicial = explode("-",$_POST['fecha_inicial']);
                    $arrFechaFinal = explode("-",$_POST['fecha_final']);
                    $strFechaInicial = $arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0];
                    $strFechaFinal = $arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0];

                    $objPHPExcel = new Spreadsheet();
                    $objPHPExcel->getActiveSheet()->getStyle('A:P')->applyFromArray(
                        [
                            'alignment' => [
                                'horizontal' => Alignment::HORIZONTAL_LEFT,
                                'vertical' => Alignment::VERTICAL_CENTER
                            ]
                        ]
                    );
                    $objPHPExcel->getProperties()
                    ->setCreator("IDEAL 10")
                    ->setLastModifiedBy("IDEAL 10")
                    ->setTitle("Exportar Excel con PHP")
                    ->setSubject("Documento de prueba")
                    ->setDescription("Documento generado con PHPExcel")
                    ->setKeywords("usuarios phpexcel")
                    ->setCategory("reportes");
                    //----Cuerpo de Documento----
                    $objPHPExcel->setActiveSheetIndex(0)
                    ->mergeCells('A1:P1')
                    ->mergeCells('A2:P2')
                    ->setCellValue('A1', 'PRESUPUESTO')
                    ->setCellValue('A2', 'REPORTE PAC');

                    $objPHPExcel-> getActiveSheet ()
                    -> getStyle ("A1")
                    -> getFill ()
                    -> setFillType (Fill :: FILL_SOLID)
                    -> getStartColor ()
                    -> setRGB ('C8C8C8');
                    $objPHPExcel-> getActiveSheet ()
                    -> getStyle ("A1:A2")
                    -> getFont ()
                    -> setBold ( true )
                    -> setName ( 'Verdana' )
                    -> setSize ( 10 )
                    -> getColor ()
                    -> setRGB ('000000');
                    $objPHPExcel-> getActiveSheet ()
                    -> getStyle ('A1:A2')
                    -> getAlignment ()
                    -> applyFromArray ( [ 'horizontal'  =>  Alignment :: HORIZONTAL_CENTER ,] );
                    $objPHPExcel-> getActiveSheet ()
                    -> getStyle ('A3:P3')
                    -> getAlignment ()
                    -> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] );
                    $objPHPExcel-> getActiveSheet ()
                    -> getStyle ("A2")
                    -> getFill ()
                    -> setFillType (Fill :: FILL_SOLID);

                    $borders = [
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                            'color' => ['argb' => 'FF000000'],
                            ]
                        ],
                    ];
                    $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValue('B3', $strFechaInicial)
                    ->setCellValue('B4', $strFechaFinal);

                    $objPHPExcel->setActiveSheetIndex(0)
                    ->mergeCells('B3:P3')
                    ->mergeCells('B4:P4')
                    ->setCellValue('A3', "Fecha inicial")
                    ->setCellValue('A4', "Fecha final");

                    $objPHPExcel->setActiveSheetIndex(0)
                        ->mergeCells('A5:P5')
                        ->setCellValue('A5', "RECAUDOS");

                    // Centrar el texto horizontal y verticalmente
                    $objPHPExcel->getActiveSheet()
                        ->getStyle('A5')
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER);
                        $objPHPExcel->setActiveSheetIndex(0)
                        ->mergeCells('A5:P5')
                        ->setCellValue('A5', "RECAUDOS");

                    // Centrar el texto horizontal y verticalmente
                    $objPHPExcel->getActiveSheet()
                        ->getStyle('A5')
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER);

                    $worksheet = $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValue('A6', 'Nombre fuente')
                    ->setCellValue('B6', "Fuente");

                    $i = 0;
                    foreach ($mesesUnicos as $mes) {
                        $worksheet->setCellValue(chr(67 + $i) . '6', $mes);
                        $i++;
                    }

                    $worksheet->setCellValue(chr(67 + $i) . '6', 'Total');

                    /*
                    ->setCellValue('C6', "Nombre fuente")
                    ->setCellValue('D6', "Ingresos")
                    ->setCellValue('E6', "Gastos")
                    ->setCellValue('F6', "Ingresos")
                    ->setCellValue('G6', "Gastos")
                    ->setCellValue('H6', "Ingresos")
                    ->setCellValue('I6', "Gastos")
                    ->setCellValue('J6', "Crédito")
                    ->setCellValue('K6', "Contracrédito")
                    ->setCellValue('L6', "Ingresos")
                    ->setCellValue('M6', "Gastos")
                    ->setCellValue('N6', "Recaudo")
                    ->setCellValue('O6', "Pago")
                    ->setCellValue('P6', "Diferencia (Recaudo - Pago)");*/
                    $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A3")
                        -> getFill ()
                        -> setFillType (Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('3399cc');
                    $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A4")
                        -> getFill ()
                        -> setFillType (Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('3399cc');
                    $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A5:P5")
                        -> getFill ()
                        -> setFillType (Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('3399cc');
                    $objPHPExcel-> getActiveSheet ()
                    -> getStyle ("A6:P6")
                    -> getFill ()
                    -> setFillType (Fill :: FILL_SOLID)
                    -> getStartColor ()
                    -> setRGB ('99ddff');
                    $objPHPExcel->getActiveSheet()->getStyle('A1:P1')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A2:P2')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A3:P3')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A4:P4')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A5:P5')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A6:P6')->applyFromArray($borders);

                    $objPHPExcel->getActiveSheet()->getStyle('A3')->getFont()->getColor()->setRGB("ffffff");
                    $objPHPExcel->getActiveSheet()->getStyle('A4')->getFont()->getColor()->setRGB("ffffff");
                    $objPHPExcel->getActiveSheet()->getStyle('A5:P5')->getFont()->getColor()->setRGB("ffffff");

                    $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("A4")->getFont()->setBold(true);


                    $objPHPExcel->getActiveSheet()->getStyle("A5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("B5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("C5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("D5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("E5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("F5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("G5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("H5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("I5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("J5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("K5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("L5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("M5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("N5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("O5")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("P5")->getFont()->setBold(true);

                    $objPHPExcel->getActiveSheet()->getStyle("A6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("B6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("C6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("D6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("E6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("F6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("G6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("H6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("I6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("J6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("K6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("L6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("M6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("N6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("O6")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("P6")->getFont()->setBold(true);
                    $row = 7;

                    foreach ($sumatorias as $fuente) {
                        $worksheet = $objPHPExcel->setActiveSheetIndex(0)
                        ->setCellValueExplicit ("A$row", $fuente['nombre'], DataType::TYPE_STRING)
                        ->setCellValueExplicit ("B$row", $fuente['codigo'], DataType::TYPE_STRING);

                        $i = 0;
                        foreach ($mesesUnicos as $mes) {
                            $worksheet->setCellValueExplicit(chr(67 + $i) . $row, (float) $fuente['recaudos'][$mes], DataType::TYPE_NUMERIC);
                            $i++;
                        }

                        $worksheet->setCellValueExplicit(chr(67 + $i) . $row, (float) $fuente['sumaRecaudos'], DataType::TYPE_NUMERIC);

                        //->setCellValueExplicit ("C$row", $data['vigencia'], PHPExcel_Cell_DataType :: TYPE_STRING)
                        //->setCellValueExplicit ("D$row", $data['recaudo'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        //->setCellValueExplicit ("E$row", $data['pago'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        //->setCellValueExplicit ("F$row", $data['diferencia'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        //->setCellValueExplicit ("G$row", $data['diferencia_estado'], PHPExcel_Cell_DataType :: TYPE_NUMERIC)
                        //->setCellValueExplicit ("H$row", $data['mes'], PHPExcel_Cell_DataType :: TYPE_NUMERIC);
                        /*$objPHPExcel->getActiveSheet()->getStyle("A$row:P$row")->applyFromArray($borders);
                        if($data['inicial_estado']== 0){
                            $objPHPExcel-> getActiveSheet ()
                            -> getStyle ("D$row:E$row")
                            -> getFill ()
                            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                            -> getStartColor ()
                            -> setRGB ('FF0000');
                            $objPHPExcel->getActiveSheet()->getStyle("D$row:E$row")->getFont()->getColor()->setRGB("ffffff");
                        }
                        if($data['adiciones_estado']== 0){
                            $objPHPExcel-> getActiveSheet ()
                            -> getStyle ("F$row:G$row")
                            -> getFill ()
                            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                            -> getStartColor ()
                            -> setRGB ('FF0000');
                            $objPHPExcel->getActiveSheet()->getStyle("F$row:G$row")->getFont()->getColor()->setRGB("ffffff");
                        }
                        if($data['reducciones_estado']== 0){
                            $objPHPExcel-> getActiveSheet ()
                            -> getStyle ("H$row:I$row")
                            -> getFill ()
                            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                            -> getStartColor ()
                            -> setRGB ('FF0000');
                            $objPHPExcel->getActiveSheet()->getStyle("H$row:I$row")->getFont()->getColor()->setRGB("ffffff");
                        }
                        if($data['traslados_estado']== 0){
                            $objPHPExcel-> getActiveSheet ()
                            -> getStyle ("J$row:K$row")
                            -> getFill ()
                            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                            -> getStartColor ()
                            -> setRGB ('FF0000');
                            $objPHPExcel->getActiveSheet()->getStyle("J$row:k$row")->getFont()->getColor()->setRGB("ffffff");
                        }
                        if($data['definitivo_estado']== 0){
                            $objPHPExcel-> getActiveSheet ()
                            -> getStyle ("L$row:M$row")
                            -> getFill ()
                            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                            -> getStartColor ()
                            -> setRGB ('FF0000');
                            $objPHPExcel->getActiveSheet()->getStyle("L$row:M$row")->getFont()->getColor()->setRGB("ffffff");
                        }
                        if($data['diferencia_estado']== 0){
                            $objPHPExcel-> getActiveSheet ()
                            -> getStyle ("P$row")
                            -> getFill ()
                            -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
                            -> getStartColor ()
                            -> setRGB ('FF0000');
                            $objPHPExcel->getActiveSheet()->getStyle("P$row")->getFont()->getColor()->setRGB("ffffff");
                        }*/
                        $row++;
                    }

                    $objPHPExcel->setActiveSheetIndex(0)
                        ->mergeCells("A$row:P$row")
                        ->setCellValue("A$row", "PAGOS");

                    // Centrar el texto horizontal y verticalmente
                    $objPHPExcel->getActiveSheet()
                        ->getStyle("A$row")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER);
                        $objPHPExcel->setActiveSheetIndex(0)
                        ->mergeCells("A$row:P$row")
                        ->setCellValue("A$row", "PAGOS");

                    // Centrar el texto horizontal y verticalmente
                    $objPHPExcel->getActiveSheet()
                        ->getStyle("A$row")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER);
                        $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A$row:P$row")
                        -> getFill ()
                        -> setFillType (Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('3399cc');

                    $objPHPExcel->getActiveSheet()->getStyle("A$row:P$row")->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle("A$row:P$row")->getFont()->getColor()->setRGB("ffffff");
                    $objPHPExcel->getActiveSheet()->getStyle("A$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("B$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("C$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("D$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("E$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("F$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("G$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("H$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("I$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("J$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("K$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("L$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("M$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("N$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("O$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("P$row")->getFont()->setBold(true);

                    $row++;

                    $objPHPExcel->getActiveSheet()->getStyle("A$row:P$row")->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle("A$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("B$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("C$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("D$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("E$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("F$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("G$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("H$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("I$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("J$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("K$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("L$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("M$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("N$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("O$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("P$row")->getFont()->setBold(true);

                    $worksheet = $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValue("A$row", 'Nombre fuente')
                    ->setCellValue("B$row", "Fuente");

                    $objPHPExcel-> getActiveSheet ()
                    -> getStyle ("A$row:P$row")
                    -> getFill ()
                    -> setFillType (Fill :: FILL_SOLID)
                    -> getStartColor ()
                    -> setRGB ('99ddff');

                    $i = 0;
                    foreach ($mesesUnicos as $mes) {
                        $worksheet->setCellValue(chr(67 + $i) . $row, $mes);
                        $i++;
                    }

                    $worksheet->setCellValue(chr(67 + $i) . $row, 'Total');

                    $row++;

                    foreach ($sumatorias as $fuente) {
                        $worksheet = $objPHPExcel->setActiveSheetIndex(0)
                        ->setCellValueExplicit ("A$row", $fuente['nombre'], DataType::TYPE_STRING)
                        ->setCellValueExplicit ("B$row", $fuente['codigo'], DataType::TYPE_STRING);

                        $i = 0;
                        foreach ($mesesUnicos as $mes) {
                            $worksheet->setCellValueExplicit(chr(67 + $i) . $row, (float) $fuente['pagos'][$mes], DataType::TYPE_NUMERIC);
                            $i++;
                        }

                        $worksheet->setCellValueExplicit(chr(67 + $i) . $row, (float) $fuente['sumaPagos'], DataType::TYPE_NUMERIC);

                        $row++;
                    }

                    $objPHPExcel->setActiveSheetIndex(0)
                        ->mergeCells("A$row:P$row")
                        ->setCellValue("A$row", "DIFERENCIAS");

                    // Centrar el texto horizontal y verticalmente
                    $objPHPExcel->getActiveSheet()
                        ->getStyle("A$row")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER);
                        $objPHPExcel->setActiveSheetIndex(0)
                        ->mergeCells("A$row:P$row")
                        ->setCellValue("A$row", "DIFERENCIAS");

                    // Centrar el texto horizontal y verticalmente
                    $objPHPExcel->getActiveSheet()
                        ->getStyle("A$row")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER);
                        $objPHPExcel-> getActiveSheet ()
                        -> getStyle ("A$row:P$row")
                        -> getFill ()
                        -> setFillType (Fill :: FILL_SOLID)
                        -> getStartColor ()
                        -> setRGB ('3399cc');

                    $objPHPExcel->getActiveSheet()->getStyle("A$row:P$row")->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle("A$row:P$row")->getFont()->getColor()->setRGB("ffffff");
                    $objPHPExcel->getActiveSheet()->getStyle("A$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("B$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("C$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("D$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("E$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("F$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("G$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("H$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("I$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("J$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("K$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("L$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("M$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("N$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("O$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("P$row")->getFont()->setBold(true);

                    $row++;

                    $objPHPExcel->getActiveSheet()->getStyle("A$row:P$row")->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle("A$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("B$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("C$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("D$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("E$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("F$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("G$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("H$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("I$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("J$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("K$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("L$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("M$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("N$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("O$row")->getFont()->setBold(true);
                    $objPHPExcel->getActiveSheet()->getStyle("P$row")->getFont()->setBold(true);

                    $worksheet = $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValue("A$row", 'Nombre fuente')
                    ->setCellValue("B$row", "Fuente");

                    $objPHPExcel-> getActiveSheet ()
                    -> getStyle ("A$row:P$row")
                    -> getFill ()
                    -> setFillType (Fill :: FILL_SOLID)
                    -> getStartColor ()
                    -> setRGB ('99ddff');

                    $i = 0;
                    foreach ($mesesUnicos as $mes) {
                        $worksheet->setCellValue(chr(67 + $i) . $row, $mes);
                        $i++;
                    }

                    $worksheet->setCellValue(chr(67 + $i) . $row, 'Total');

                    $row++;

                    foreach ($sumatorias as $fuente) {
                        $worksheet = $objPHPExcel->setActiveSheetIndex(0)
                        ->setCellValueExplicit ("A$row", $fuente['nombre'], DataType::TYPE_STRING)
                        ->setCellValueExplicit ("B$row", $fuente['codigo'], DataType::TYPE_STRING);

                        $i = 0;
                        foreach ($mesesUnicos as $mes) {
                            $worksheet->setCellValueExplicit(chr(67 + $i) . $row, (float) $fuente['diferencias'][$mes], DataType::TYPE_NUMERIC);
                            $i++;
                        }

                        $worksheet->setCellValueExplicit(chr(67 + $i) . $row, (float) $fuente['sumaDiferencias'], DataType::TYPE_NUMERIC);

                        $row++;
                    }

                    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setAutoSize(true);
                    header('Content-Type: application/vnd.ms-excel');
                    header('Content-Disposition: attachment;filename="reporte_fuente_de_recursos.xlsx"');
                    header('Cache-Control: max-age=0');
                    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
                    $objWriter->save('php://output');
                }
            }
            die();
        }

        /**
         * Same content as exportExcel(): the recaudos, pagos and diferencias
         * of each fuente per month, with the layout of the redesigned
         * reports (pdfbalance.php, pdfauxiliarcuentacon.php).
         */
        public function exportPdf(): void
        {
            if (empty($_SESSION)) {
                die();
            }

            $sumatorias = json_decode($_POST['sumatorias'] ?? '', true);
            $mesesUnicos = json_decode($_POST['mesesUnicos'] ?? '', true);
            if (! is_array($sumatorias) || ! is_array($mesesUnicos) || $sumatorias === [] || $mesesUnicos === []) {
                die();
            }

            $entidad = getConexion()->select("SELECT razonsocial, nit FROM configbasica WHERE estado = 'S'");

            $pdf = new ReportePacPdf('L', 'mm', 'LETTER', true, 'UTF-8', false);
            $pdf->entidad = (string) ($entidad['razonsocial'] ?? '');
            $pdf->nit = (string) ($entidad['nit'] ?? '');
            $pdf->fechaInicial = ReportePacPdf::fecha((string) ($_POST['fecha_inicial'] ?? ''));
            $pdf->fechaFinal = ReportePacPdf::fecha((string) ($_POST['fecha_final'] ?? ''));
            $pdf->totalFuentes = count($sumatorias);
            $pdf->SetCreator('IDEAL10');
            $pdf->SetAuthor('IDEAL10');
            $pdf->SetTitle('Reporte PAC');
            $pdf->SetMargins(10, 45, 10);
            $pdf->SetHeaderMargin(10);
            $pdf->SetFooterMargin(15);
            $pdf->SetAutoPageBreak(true, 20);
            $pdf->SetCellPadding(1);
            $pdf->AddPage();

            $secciones = [
                'RECAUDOS' => ['recaudos', 'sumaRecaudos'],
                'PAGOS' => ['pagos', 'sumaPagos'],
                'DIFERENCIAS (RECAUDO - PAGO)' => ['diferencias', 'sumaDiferencias'],
            ];
            foreach ($secciones as $titulo => [$valores, $suma]) {
                $pdf->seccion($titulo, $sumatorias, $mesesUnicos, $valores, $suma);
            }

            $pdf->Output('reporte_pac.pdf', 'I');
            die();
        }
    }
    if($_POST){
        $obj = new ExportController();
        if($_POST['action'] == "excel"){
            $obj->exportExcel();
        }else if($_POST['action'] == "pdf"){
            $obj->exportPdf();
        }
    }

?>
