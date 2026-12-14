<?php
    $arrData = $data['data'] ?? [];
    if(!empty($arrData)){
        $colores = getColores();
        $codigoDominio = $_SESSION['codigo_dominio'] ?? "";
        $logoPath = $codigoDominio
            ? BASE_URL . "/assets/img/logos/escudo{$codigoDominio}.jpg"
            : BASE_URL . "/imagenes/escudo.jpg";
        if(!file_exists($logoPath)){
            $logoPath = BASE_URL . "/imagenes/escudo.jpg";
        }
        $firmasDir = $codigoDominio
            ? BASE_URL . "/assets/img/firmas/{$codigoDominio}/"
            : BASE_URL . "/imagenes/";

        class ObligacionPdfDocument extends TCPDF {
            protected $last_page_flag = false;
            public $intConsecutivo = "";
            public $strFecha = "";
            public $strEstado = "";
            public $strUsuarioCreador = "";
            public $strLogoPath = "";
            public $strFirmasDir = "";
            public $arrFirmas = [];
            public $arrColores = [];
            public $saltoPagina = 220;

            public function Close() {
                $this->last_page_flag = true;
                parent::Close();
            }

            public function aplicarColor(string $fondo, string $texto = 'black'): void {
                $bg = $this->arrColores[$fondo]['rgb'];
                $fg = $this->arrColores[$texto]['rgb'];
                $this->SetFillColor($bg['r'], $bg['g'], $bg['b']);
                $this->SetTextColor($fg['r'], $fg['g'], $fg['b']);
            }

            public function celda(float $w, float $h, $txt, string $align = 'L', string $borde = 'LRBT'): void {
                $this->MultiCell($w, $h, (string) $txt, $borde, $align, true, 0, '', '', true, 0, false, true, 0, 'M', true);
            }

            public function tituloSeccion(string $titulo, float $alto = 5, int $fontSize = 9): void {
                $this->SetFont('helvetica', 'B', $fontSize);
                $this->aplicarColor('secondary');
                $this->celda(190, $alto, $titulo, 'C');
                $this->Ln();
            }

            /**
             * Renderiza una fila con altura fija (igual al formato legacy) permitiendo fuente opcional por columna.
             * Cada columna: [ancho, texto, alineación?, borde?, fontSize?]
             */
            public function renderFilaFija(array $columnas, float $alto = 5, bool $autoSalto = false, ?float $saltoEnY = null): void {
                $fontActual = $this->getFontSizePt();
                foreach($columnas as $col){
                    if(isset($col[4])){
                        $this->SetFont('helvetica', '', $col[4]);
                    }
                    $this->celda($col[0], $alto, $col[1], $col[2] ?? 'L', $col[3] ?? 'LRBT');
                    if(isset($col[4])){
                        $this->SetFont('helvetica', '', $fontActual);
                    }
                }
                $this->Ln();
                $limiteY = $saltoEnY ?? $this->saltoPagina;
                if($autoSalto && $this->GetY() > $limiteY){
                    $this->AddPage();
                }
            }

            public function renderEncabezadoTabla(string $titulo, array $encabezados): void {
                $this->tituloSeccion($titulo, 5, 8);
                $this->SetFont('helvetica', 'B', 8);
                $this->aplicarColor('secondary');
                foreach($encabezados as $enc){
                    $this->celda($enc[0], 10, $enc[1], 'C');
                }
                $this->Ln();
            }

            public function Header() {
                $config = configBasica();
                if(file_exists($this->strLogoPath)){
                    $this->Image($this->strLogoPath, 13, 13, 20, 20, '', '', 'T', true, 300, '', false, false, 0, false, false, false);
                }

                $this->aplicarColor('white');
                $this->SetFont('helvetica', 'B', 8);
                $this->SetY(10);
                $this->RoundedRect(10, 10, 190, 25, 1, '1111');
                $this->Cell(0.1);
                $this->Cell(26, 25, '', 'R', 0, 'L');

                $this->SetFont('helvetica', 'B', 9);
                $this->SetXY(40, 8);
                $this->Cell(125, 15, strtoupper($config['razonsocial'] ?? ""), 0, 0, 'C');

                $this->SetFont('helvetica', 'B', 7);
                $this->SetXY(40, 12);
                $this->Cell(125, 15, 'NIT: ' . ($config['nit'] ?? ""), 0, 0, 'C');

                $this->SetFont('helvetica', 'B', 9);
                $this->SetXY(36, 23);
                $this->Cell(164, 12, "OBLIGACIÓN", 'T', 0, 'C');

                $this->SetFont('helvetica', 'B', 8);
                $this->SetXY(167, 10);
                $this->Cell(33, 7, " FECHA: " . $this->strFecha, "L", 0, 'L');
                $this->SetXY(167, 15);
                $this->Cell(33, 8, " NRO: " . $this->intConsecutivo, "L", 0, 'L');
                $this->Ln(12);
            }

            public function Footer() {
                $config = configBasica();
                $partesLinea1 = array_filter([
                    !empty($config['direccion']) ? "Dirección: " . strtoupper($config['direccion']) : "",
                    !empty($config['telefono']) ? "Telefonos: " . $config['telefono'] : "",
                ]);
                $partesLinea2 = array_filter([
                    !empty($config['email']) ? "Email: " . strtoupper($config['email']) : "",
                    !empty($config['web']) ? "Pagina Web: " . strtoupper($config['web']) : "",
                ]);

                if($this->last_page_flag && !empty($this->arrFirmas)){
                    $cantidad = count($this->arrFirmas);
                    $ancho = $cantidad <= 2 ? min(190 / $cantidad, 80) : 190 / $cantidad;
                    $posX = $cantidad == 1 ? 60 : ($cantidad == 2 ? 20 : 10);

                    $this->SetY(238);
                    $this->SetFont('helvetica', 'B', 6);
                    $this->aplicarColor('secondary');
                    $this->SetX($posX);
                    foreach($this->arrFirmas as $f){
                        $this->Cell($ancho, 5, "Datos personales", 1, 0, 'C', true);
                    }

                    $this->aplicarColor('white');
                    foreach([" Nombre: " => "nombre", " Cargo: " => "cargo"] as $prefijo => $campo){
                        $this->Ln();
                        $this->SetX($posX);
                        foreach($this->arrFirmas as $f){
                            $this->Cell($ancho, 5, $prefijo . ($f[$campo] ?? ""), 1, 0, 'L', true);
                        }
                    }

                    $this->Ln();
                    $this->SetX($posX);
                    $yFirma = $this->GetY();
                    foreach($this->arrFirmas as $f){
                        $this->Cell($ancho, 15, '', 'LRTB', 0, 'C', true);
                    }

                    $longX = $posX + 15;
                    foreach($this->arrFirmas as $f){
                        if(strpos(strtolower($f["cargo"] ?? ""), 'alcalde') !== false){
                            $rutaFirma = $this->strFirmasDir . 'firma_alcalde.png';
                            if(file_exists($rutaFirma)){
                                $this->Image($rutaFirma, $longX, $yFirma - 2, 50, 18, 'PNG');
                            }
                        }
                        $longX += $ancho;
                    }
                }

                $this->SetY(276);
                $this->aplicarColor('white');
                $this->SetFont('helvetica', 'I', 6);
                $this->Cell(190, 4, '', 'T', 1, 'C');
                $this->Write(0, implode(', ', $partesLinea1) . "\n" . implode(', ', $partesLinea2), '', 0, 'C', true, 0, false, false, 0);

                $pieCols = [
                    [50, 'Hecho por: ' . $this->strUsuarioCreador],
                    [35, 'Impreso por: ' . ($_SESSION['nickusu'] ?? "")],
                    [30, 'IP: ' . ($_SERVER['REMOTE_ADDR'] ?? "")],
                    [25, ''],
                    [28, 'IDEAL.10 S.A.S'],
                    [22, 'Pagina ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages()],
                ];
                foreach($pieCols as $col){
                    $this->Cell($col[0], 6, $col[1], 0, false, 'C', 0, '', 0, false, 'T', 'M');
                }

                $marcas = ["N" => "/assets/img/anulado.png", "R" => "/assets/img/reversado.png"];
                if(isset($marcas[$this->strEstado]) && file_exists(BASE_URL . $marcas[$this->strEstado])){
                    $this->SetAlpha(0.35);
                    $this->Image(BASE_URL . $marcas[$this->strEstado], 0, 20, 210, 240, '', '', '', false, 300, '', false, false, 0);
                    $this->SetAlpha(1);
                }
            }
        }

        $infoGeneral = $arrData["info_general"] ?? [];
        $pdf = new ObligacionPdfDocument('P', 'mm', 'Letter', true, 'UTF-8', false);
        $pdf->intConsecutivo = $arrData["consecutivo"];
        $pdf->strFecha = $arrData["fecha"];
        $pdf->strEstado = $arrData["estado"] ?? "";
        $pdf->strUsuarioCreador = $arrData["usuario_creador"] ?? "";
        $pdf->strLogoPath = $logoPath;
        $pdf->strFirmasDir = $firmasDir;
        $pdf->arrFirmas = $arrData["firmas"] ?? [];
        $pdf->arrColores = $colores;

        $pdf->SetDocInfoUnicode(true);
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('IDEALSAS');
        $pdf->SetTitle('OBLIGACION ' . $arrData["consecutivo"]);
        $pdf->SetSubject('OBLIGACION');
        $pdf->SetMargins(10, 38, 10);
        $pdf->SetHeaderMargin(38);
        $pdf->SetFooterMargin(17);
        $pdf->SetAutoPageBreak(true, 20);
        $pdf->AddPage();

        // 1. ORDEN DE PAGO
        $pdf->tituloSeccion("ORDEN DE PAGO", 10, 9);
        $pdf->SetFont('helvetica', '', 8);
        $pdf->aplicarColor('white');
        $pdf->renderFilaFija([
            [20, "CONSECUTIVO:", 'L'],
            [15, $arrData["consecutivo"], 'C'],
            [25, "FECHA:", 'L'],
            [25, $arrData["fecha"], 'C'],
            [25, "REGISTRO PRESUPUESTAL:", 'L'],
            [25, $arrData["rp"], 'C'],
            [20, "VALOR A PAGAR:", 'L'],
            [35, formatNum($arrData["valor_a_pagar"], 2), 'R'],
        ], 5);

        // 2. INFORMACIÓN GENERAL
        $pdf->tituloSeccion("INFORMACIÓN GENERAL", 5, 9);
        $pdf->SetFont('helvetica', '', 8);
        $pdf->aplicarColor('white');
        $pdf->renderFilaFija([
            [35, "PLAN DE COMPRAS:", 'L'],
            [25, $infoGeneral["paa_cod"] ?? "", 'C'],
            [50, "MODALIDAD DE CONTRATACIÓN:", 'L'],
            [80, $infoGeneral["modalidad"] ?? "", 'C'],
        ], 5);
        $pdf->renderFilaFija([
            [50, "TIPO DE PRESUPUESTO ASIGNADO:", 'L'],
            [25, "FUNCIONAMIENTO", 'C'],
            [21, $infoGeneral["fun"] ?? "", 'C', 'RBT'],
            [25, "INVERSION", 'C'],
            [22, $infoGeneral["inv"] ?? "", 'C', 'RBT'],
            [25, "FUN/INV", 'C'],
            [22, $infoGeneral["fun_inv"] ?? "", 'C'],
        ], 5);
        if(($infoGeneral["tipo_presupuesto"] ?? "") == 1){
            $pdf->renderFilaFija([
                [50, "TIPO DE GASTO:", 'L'],
                [140, $infoGeneral["nombre_gasto"] ?? "", 'L'],
            ], 5);
        }elseif(($infoGeneral["tipo_presupuesto"] ?? "") == 2){
            $pdf->renderFilaFija([
                [40, "CODIGO SECTOR:", 'L'],
                [20, $infoGeneral["cod_sector"] ?? "", 'C'],
                [40, "NOMBRE SECTOR:", 'L'],
                [90, $infoGeneral["nom_sector"] ?? "", 'L'],
            ], 5);
        }
        $pdf->renderFilaFija([
            [50, "TIPO DE DOCUMENTO:", 'L'],
            [25, "TIPO DE CONTRATO", 'C', 'LBT'],
            [15, $infoGeneral["contrato"] ?? "", 'C', 'RBT'],
            [25, "ACTO ADMINISTRATIVO", 'L', 'LBT'],
            [15, $infoGeneral["acta"] ?? "", 'C', 'RBT'],
            [35, "NÚMERO CONTRATO:", 'L'],
            [25, $infoGeneral["numero_contrato"] ?? "", 'C'],
        ], 5);
        if(($infoGeneral["tipo_documento"] ?? "") == 1){
            $pdf->renderFilaFija([
                [50, "TIPO DE CONTRATO:", 'L'],
                [140, $infoGeneral["nombre_tipo_contrato"] ?? "", 'L'],
            ], 5);
        }else{
            $pdf->renderFilaFija([
                [50, "NÚMERO DE ACTO:", 'L'],
                [40.5, $infoGeneral["numero_acto"] ?? "", 'C'],
                [50, "FECHA DE ACTO:", 'C'],
                [49.5, $infoGeneral["fecha_acto"] ?? "", 'C'],
            ], 5);
        }

        // 3. INFORMACIÓN BENEFICIARIO
        $pdf->tituloSeccion("INFORMACIÓN BENEFICIARIO", 5, 9);
        $pdf->SetFont('helvetica', '', 8);
        $pdf->aplicarColor('white');
        $pdf->renderFilaFija([
            [30, "BENEFICIARIO:", 'L'],
            [90, $arrData["tercero"]["nombre"] ?? "", 'L'],
            [30, "DOCUMENTO:", 'L'],
            [40, $arrData["tercero"]["cedulanit"] ?? "", 'C'],
        ], 5);
        $pdf->renderFilaFija([
            [30, "DETALLE:", 'L'],
            [160, $arrData["detalle"] ?? "", 'L'],
        ], 16);
        $pdf->renderFilaFija([
            [20, "VALOR PAGO:", 'L'],
            [28, formatNum($arrData["valor_total"], 2), 'R'],
            [20, "RETENCIONES:", 'L'],
            [28, formatNum($arrData["valor_retencion"], 2), 'R'],
            [20, "BASE RET:", 'L'],
            [28, formatNum($arrData["valor_base"], 2), 'R'],
            [18, "IVA:", 'L'],
            [28, formatNum($arrData["valor_iva"], 2), 'R'],
        ], 5);

        // 4. RETENCIONES APLICADAS
        if(!empty($arrData["retenciones"])){
            $pdf->renderEncabezadoTabla("RETENCIONES APLICADAS", [
                [80, "Nombre retención"], [30, "Base"], [40, "Porcentaje"], [40, "Valor retención"]
            ]);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->aplicarColor('white');
            foreach($arrData["retenciones"] as $ret){
                $nombreRet = (string) ($ret["nombre"] ?? "");
                $altoRet = max(5, $pdf->getNumLines($nombreRet) * 5);
                $pdf->renderFilaFija([
                    [80, $nombreRet, 'L'],
                    [30, formatNum($ret["base"], 2), 'R'],
                    [40, $ret["porcentaje"] . "%", 'C'],
                    [40, formatNum($ret["valor"], 2), 'R'],
                ], $altoRet, true);
            }
        }

        // 5. DISCRIMINACIÓN PRESUPUESTAL - FUNCIONAMIENTO
        if(!empty($arrData["cuentas_fun"])){
            $pdf->renderEncabezadoTabla("DISCRIMINACIÓN PRESUPUESTAL", [
                [25, "Tipo presupuesto"], [25, "Tipo gasto"], [25, "División gasto"],
                [25, "Subdivision gasto"], [25, "CCPET"], [15, "CPC"], [25, "Fuente"], [25, "Valor"]
            ]);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->aplicarColor('white');
            foreach($arrData["cuentas_fun"] as $fun){
                $pdf->renderFilaFija([
                    [25, $fun["tipo_presu"], 'J'],
                    [25, $fun["tipo_gasto"], 'J'],
                    [25, $fun["division_gasto"], 'J'],
                    [25, $fun["subdivision_gasto"], 'J'],
                    [25, $fun["ccpet"], 'J'],
                    [15, $fun["cpc"], 'J'],
                    [25, $fun["fuente"], 'J'],
                    [25, formatNum($fun["valor"], 2), 'R'],
                ], 18, true);
            }
        }

        // 6. DISCRIMINACIÓN PRESUPUESTAL - INVERSIÓN
        if(!empty($arrData["cuentas_inv"])){
            $pdf->renderEncabezadoTabla("DISCRIMINACIÓN PRESUPUESTAL", [
                [18, "Sector"], [18, "Programa"], [18, "SubPrograma"], [20, "Producto"],
                [20, "Indicador"], [23, "BPIN"], [19, "Meta"], [19, "Fuente"], [15, "CCPET"], [20, "Valor"]
            ]);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->aplicarColor('white');
            foreach($arrData["cuentas_inv"] as $inv){
                $pdf->renderFilaFija([
                    [18, $inv["sector"], 'J'],
                    [18, $inv["programa"], 'J'],
                    [18, $inv["subprograma"], 'J'],
                    [20, $inv["producto"], 'J'],
                    [20, $inv["indicador"], 'J'],
                    [23, $inv["bpin"], 'J'],
                    [19, $inv["meta"], 'J'],
                    [19, $inv["fuente"], 'J'],
                    [15, $inv["ccpet"], 'C', 'LRBT', 7],
                    [20, formatNum($inv["valor"], 2), 'R', 'LRBT', 7],
                ], 18, true);
            }
        }

        // 7. RESUMEN DE RUBROS ARMADOS (desde clase Rubros)
        $pdf->Ln(5);
        $pdf->SetFont('helvetica', '', 7);
        $pdf->aplicarColor('white');
        foreach($arrData["rubros_resumen"] ?? [] as $rubro){
            $pdf->renderFilaFija([
                [65, $rubro["codigo"], 'L'],
                [100, $rubro["descripcion"], 'L'],
                [25, formatNum($rubro["total"], 2), 'R'],
            ], 10, true, 240);
        }
        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->renderFilaFija([
            [165, "VALOR TOTAL:", 'R'],
            [25, formatNum($arrData["valor_total"], 2), 'R'],
        ], 5);
        $pdf->Ln(5);

        // 8. DISCRIMINACIÓN CONTABLE
        $totalDebito = 0.0;
        $totalCredito = 0.0;
        $comprobantes = $arrData["comprobantes"] ?? [];
        if(!empty($comprobantes)){
            $pdf->renderEncabezadoTabla("DISCRIMINACIÓN CONTABLE", [
                [30, "Cuenta"], [40, "Nombre"], [60, "Detalle"], [30, "Debito"], [30, "Credito"]
            ]);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->aplicarColor('white');
            foreach($comprobantes as $comp){
                $saldoCuenta = round(floatval($comp["valdebito"]), 2) - round(floatval($comp["valcredito"]), 2);
                $valDeb = $saldoCuenta < 0 ? 0.0 : floatval($comp["valdebito"]);
                $valCred = $saldoCuenta < 0 ? floatval($comp["valcredito"]) : 0.0;
                $totalDebito += $valDeb;
                $totalCredito += $valCred;

                $detalleComp = (string) ($comp["detalle"] ?? "");
                $altoComp = max(7, $pdf->getNumLines($detalleComp) * 7);
                $pdf->renderFilaFija([
                    [30, $comp["cuenta"], 'C'],
                    [40, $comp["nombre_cuenta"], 'L'],
                    [60, $detalleComp, 'L'],
                    [30, formatNum($valDeb, 2), 'R'],
                    [30, formatNum($valCred, 2), 'R'],
                ], $altoComp, true);
            }
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->renderFilaFija([
                [130, "TOTALES:", 'C'],
                [30, formatNum($totalDebito, 2), 'R'],
                [30, formatNum($totalCredito, 2), 'R'],
            ], 5);
        }

        $strFileName = $data['nombre_archivo'] ?? ('obligacion_' . $arrData["consecutivo"]);
        $pdf->Output($strFileName . '.pdf', 'I');
    }
?>
