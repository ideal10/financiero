<?php
    $arrData = $data['data'] ?? [];
    if (!empty($arrData)) {
        require_once BASE_URL . '/tcpdf/tcpdf_include.php';

        $codigoDominio = $_SESSION['codigo_dominio'] ?? "";
        $logoPath = $codigoDominio
            ? BASE_URL . "/assets/img/logos/escudo{$codigoDominio}.jpg"
            : BASE_URL . "/imagenes/escudo.jpg";
        if (!file_exists($logoPath)) {
            $logoPath = BASE_URL . "/imagenes/escudo.jpg";
        }
        $firmasDir = $codigoDominio
            ? BASE_URL . "/assets/img/firmas/{$codigoDominio}/"
            : BASE_URL . "/imagenes/";

        $config = $arrData['config'] ?? configBasica();
        $formato = $arrData['formato'] ?? 'municipal';

        if ($formato === 'departamental') {
            class EgresoDepartamentalPdfDocument extends TCPDF
            {
                protected $last_page_flag = false;
                public array $arrData = [];
                public array $arrConfig = [];
                public string $strLogoPath = "";
                public string $strFirmasDir = "";

                public function Close()
                {
                    $this->last_page_flag = true;
                    parent::Close();
                }

                public function Header()
                {
                    $nit = $this->arrConfig['nit'] ?? '';
                    $rs = strtoupper((string) ($this->arrConfig['razonsocial'] ?? ''));

                    if (file_exists($this->strLogoPath)) {
                        $this->Image($this->strLogoPath, 13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);
                    }
                    $this->SetFont('helvetica', 'B', 8);
                    $this->SetY(10);
                    $this->RoundedRect(10, 10, 190, 25, 1, '');
                    $this->Cell(0.1);
                    $this->Cell(26, 25, '', 'R', 0, 'L');
                    $this->SetY(8);
                    $this->SetX(40);
                    $this->SetFont('helvetica', 'B', 9);
                    $this->Cell(140, 15, $rs, 0, 0, 'C');
                    $this->SetFont('helvetica', 'B', 7);
                    $this->SetY(12);
                    $this->SetX(40);
                    $this->Cell(140, 15, 'NIT: ' . $nit, 0, 0, 'C');

                    $this->SetFont('helvetica', 'B', 9);
                    $this->SetY(23);
                    $this->SetX(36);
                    $this->Cell(164, 12, "EGRESO", 'T', 0, 'C');

                    $this->SetFont('helvetica', 'B', 9);
                    $this->SetY(10);
                    $this->SetX(167);
                    $this->Cell(30, 7, " FECHA: " . ($this->arrData['fecha_formato'] ?? ''), "L", 0, 'L');
                    $this->SetY(17);
                    $this->SetX(167);
                    $this->Cell(35, 6, "", "L", 0, 'L');
                    $this->SetY(15);
                    $this->SetX(167);
                    $this->Cell(30, 7, " NRO: " . ($this->arrData['consecutivo'] ?? ''), "L", 0, 'L');
                    $this->SetY(25);
                    $this->SetX(167);
                    $this->Cell(35, 6, "", "", 0, 'L');

                    $this->SetFont('times', 'B', 10);
                    $this->Ln(12);

                    if (($this->arrData['estado'] ?? '') !== 'S') {
                        $imgFile = BASE_URL . "/assets/img/reversado.png";
                        if (file_exists($imgFile)) {
                            $this->SetAlpha(0.35);
                            $this->Image($imgFile, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                            $this->SetAlpha(1);
                        }
                    }
                }

                public function Footer()
                {
                    $direcc = strtoupper((string) ($this->arrConfig['direccion'] ?? ''));
                    $telefonos = (string) ($this->arrConfig['telefono'] ?? '');
                    $dirweb = strtoupper((string) ($this->arrConfig['email'] ?? ''));
                    $coemail = strtoupper((string) ($this->arrConfig['web'] ?? ''));

                    $vardirec = $direcc !== '' ? "Dirección: {$direcc}, " : "";
                    $vartelef = $telefonos !== '' ? "Telefonos: {$telefonos}" : "";
                    $varemail = $dirweb !== '' ? "Email: {$dirweb}, " : "";
                    $varpagiw = $coemail !== '' ? "Pagina Web: {$coemail}" : "";

                    if ($this->last_page_flag) {
                        $firmas = $this->arrData['firmas_departamental'] ?? [];
                        $cantidadFirmas = count($firmas);
                        if ($cantidadFirmas > 0) {
                            $anchoMaximo = 190;
                            if ($cantidadFirmas === 1) {
                                $anchoFirma = min($anchoMaximo, 80);
                            } elseif ($cantidadFirmas === 2) {
                                $anchoFirma = min($anchoMaximo / 2, 80);
                            } else {
                                $anchoFirma = $anchoMaximo / $cantidadFirmas;
                            }

                            $offsetX = $cantidadFirmas === 1 ? 60 : ($cantidadFirmas === 2 ? 20 : 10);
                            $this->SetY(240);
                            $this->SetFont('helvetica', 'B', 6);
                            $this->SetFillColor(153, 221, 255);
                            $this->SetX($offsetX);
                            foreach ($firmas as $firma) {
                                $this->Cell($anchoFirma, 5, "Datos personales", 1, 0, 'C', true);
                            }
                            $this->Ln();

                            $this->SetFillColor(255, 255, 255);
                            $this->SetX($offsetX);
                            foreach ($firmas as $firma) {
                                $this->Cell($anchoFirma, 5, " Nombre: " . ($firma['nombre'] ?? ''), 1, 0, 'L', true);
                            }
                            $this->Ln();

                            $this->SetX($offsetX);
                            foreach ($firmas as $firma) {
                                $this->Cell($anchoFirma, 5, " Cargo: " . ($firma['cargo'] ?? ''), 1, 0, 'L', true);
                            }
                            $this->Ln();

                            $this->SetX($offsetX);
                            foreach ($firmas as $firma) {
                                $this->Cell($anchoFirma, 15, 'Firma', 'LRTB', 0, 'C', 1);
                            }

                            $longX = 25;
                            foreach ($firmas as $firma) {
                                if (strpos(strtolower((string) ($firma['cargo'] ?? '')), 'alcalde') !== false) {
                                    $ruta = $this->strFirmasDir . 'firma_alcalde.png';
                                    if (file_exists($ruta)) {
                                        $this->Image($ruta, $longX, $this->GetY() - 2, 50, 20, 'PNG');
                                    }
                                }
                                $longX += 75;
                            }
                        }
                    }

                    $this->SetY(280);
                    $txt = trim("{$vardirec} {$vartelef}") . "\n" . trim("{$varemail} {$varpagiw}");
                    $this->SetFont('helvetica', 'I', 6);
                    $this->Cell(190, 2, '', 'T', 1, 'C');
                    $this->Write(0, $txt, '', 0, 'C', true, 0, false, false, 0);

                    $user = $_SESSION['nickusu'] ?? '';
                    $ip = getRealIP();
                    $this->Cell(50, 6, 'Hecho por: ' . ($this->arrData['usuario_creador'] ?? ''), 0, false, 'C', 0, '', 0, false, 'T', 'M');
                    $this->Cell(30, 6, 'Impreso por: ' . $user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                    $this->Cell(30, 6, 'IP: ' . $ip, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                    $this->Cell(30, 6, ' ', 0, false, 'C', 0, '', 0, false, 'T', 'M');
                    $this->Cell(30, 6, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
                    $this->Cell(20, 6, 'Pagina ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
                }
            }

            $pdf = new EgresoDepartamentalPdfDocument('P', 'mm', 'Letter', true, 'UTF-8', false);
            $pdf->arrData = $arrData;
            $pdf->arrConfig = $config;
            $pdf->strLogoPath = $logoPath;
            $pdf->strFirmasDir = $firmasDir;
            $pdf->SetDocInfoUnicode(true);
            $pdf->SetCreator(PDF_CREATOR);
            $pdf->SetAuthor('IDEALSAS');
            $pdf->SetTitle('EGRESO ' . ($arrData['consecutivo'] ?? ''));
            $pdf->SetSubject('EGRESO');
            $pdf->SetMargins(10, 38, 10);
            $pdf->SetHeaderMargin(38);
            $pdf->SetFooterMargin(17);
            $pdf->SetAutoPageBreak(true, 20);
            $pdf->SetFillColor(255, 255, 255);
            $pdf->AddPage();

            $info = $arrData['info_general'] ?? [];
            $banco = $arrData['banco'] ?? [];
            $medioSsf = $arrData['medio_pago_ssf'] ?? [];
            $formaRaw = strtoupper((string) ($arrData['forma_pago'] ?? ''));
            $formaPagoTxt = $formaRaw === 'CHEQUE'
                ? 'CHEQUE: ' . ($arrData['numero_pago'] ?? '')
                : ($formaRaw !== '' ? $formaRaw : 'SSF - ' . strtoupper((string) ($medioSsf['nombre'] ?? '')));

            $cuentaEntidadTxt = $formaRaw !== ''
                ? trim(($banco['nombre'] ?? '') . ' - ' . ($banco['tipo'] ?? '') . ' - ' . ($banco['cuenta_banco'] ?? ($banco['cuenta'] ?? '')), ' -')
                : trim(($medioSsf['cuenta'] ?? '') . ' - ' . ($medioSsf['nombre'] ?? ''), ' -');

            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->SetFillColor(153, 221, 255);
            $pdf->MultiCell(190, 10, "EGRESO", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->Ln();

            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->MultiCell(20, 5, "CONSECUTIVO:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(15, 5, (string) ($arrData['consecutivo'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(25, 5, "FECHA:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(25, 5, (string) ($arrData['fecha_formato'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(25, 5, "OBLIGACIÓN:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(25, 5, (string) ($arrData['id_orden'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(20, 5, "VALOR A PAGAR:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(35, 5, "$" . number_format((float) ($arrData['valor_pagar'] ?? 0), 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->Ln();

            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->SetFillColor(153, 221, 255);
            $pdf->MultiCell(190, 5, "INFORMACIÓN GENERAL", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->Ln();

            $pdf->SetFont('helvetica', '', 8);
            $pdf->SetFillColor(255, 255, 255);
            $pdf->MultiCell(35, 5, "PLAN DE COMPRAS:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(25, 5, (string) ($info['paa_cod'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(50, 5, "MODALIDAD DE CONTRATACIÓN:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(80, 5, (string) ($info['modalidad'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->Ln();

            $pdf->MultiCell(50, 5, "TIPO DE PRESUPUESTO ASIGNADO:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(25, 5, "FUNCIONAMIENTO", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(21, 5, (string) ($info['fun'] ?? ''), "RBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(25, 5, "INVERSION", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(22, 5, (string) ($info['inv'] ?? ''), "RBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(25, 5, "FUN/INV", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(22, 5, (string) ($info['fun_inv'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->Ln();

            if (($info['tipo_presupuesto'] ?? '') == 1) {
                $pdf->MultiCell(50, 5, "TIPO DE GASTO:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(140, 5, (string) ($info['nombre_gasto'] ?? ''), "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->Ln();
            } elseif (($info['tipo_presupuesto'] ?? '') == 2) {
                $pdf->MultiCell(40, 5, "CODIGO SECTOR:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(20, 5, (string) ($info['cod_sector'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(40, 5, "NOMBRE SECTOR:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(90, 5, (string) ($info['nom_sector'] ?? ''), "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->Ln();
            }

            $pdf->MultiCell(50, 5, "TIPO DE DOCUMENTO:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(25, 5, "TIPO DE CONTRATO", "LBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(15, 5, (string) ($info['contrato'] ?? ''), "RBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(25, 5, "ACTO ADMINISTRATIVO", "LBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(15, 5, (string) ($info['acta'] ?? ''), "RBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(35, 5, "NÚMERO CONTRATO:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(25, 5, (string) ($info['numero_contrato'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->Ln();

            if (($info['tipo_documento'] ?? '') == 1) {
                $pdf->MultiCell(50, 5, "TIPO DE CONTRATO:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(140, 5, (string) ($info['nombre_tipo_contrato'] ?? ''), "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            } else {
                $pdf->MultiCell(50, 5, "NÚMERO DE ACTO:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(40.5, 5, (string) ($info['numero_acto'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(50, 5, "FECHA DE ACTO:", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(49.5, 5, (string) ($info['fecha_acto'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            }
            $pdf->Ln();

            $pdf->MultiCell(30, 5, "CUENTA BANCARIA ENTIDAD:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(90, 5, $cuentaEntidadTxt, "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(30, 5, "FORMA PAGO:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(40, 5, $formaPagoTxt, "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->Ln();

            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->SetFillColor(153, 221, 255);
            $pdf->MultiCell(190, 5, "INFORMACIÓN BENEFICIARIO", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->Ln();

            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->MultiCell(30, 5, "BENEFICIARIO:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(90, 5, (string) ($arrData['tercero']['nombre'] ?? ''), "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(30, 5, "DOCUMENTO:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(40, 5, (string) ($arrData['tercero']['cedulanit'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->Ln();

            $pdf->MultiCell(30, 5, "CUENTA BANCARIA:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(160, 5, (string) ($arrData['cuenta_tercero'] ?? ''), "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->Ln();

            $pdf->MultiCell(30, 16, "DETALLE:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(160, 16, (string) ($arrData['concepto'] ?? ''), "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->Ln();

            $pdf->MultiCell(23, 5, "VALOR ORDEN:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(40, 5, "$" . number_format((float) ($arrData['valor_orden'] ?? 0), 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(24, 5, "RETENCIONES:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(40, 5, "$" . number_format((float) ($arrData['valor_retenciones'] ?? 0), 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(23, 5, "VALOR A PAGAR:", "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(40, 5, "$" . number_format((float) ($arrData['valor_pagar'] ?? 0), 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->Ln(8);

            $retenciones = $arrData['retenciones'] ?? [];
            if (!empty($retenciones)) {
                $pdf->SetFont('helvetica', 'B', 8);
                $pdf->SetFillColor(153, 221, 255);
                $pdf->MultiCell(190, 5, "RETENCIONES APLICADAS", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->Ln();
                $pdf->MultiCell(80, 8, "Nombre retención", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(30, 8, "Código", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(40, 8, "Porcentaje", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(40, 8, "Valor retención", "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->Ln();

                $pdf->SetFont('helvetica', '', 8);
                $pdf->SetFillColor(255, 255, 255);
                foreach ($retenciones as $ret) {
                    $nomRet = (string) ($ret['nombre'] ?? '');
                    $height = max(5, $pdf->getNumLines($nomRet, 80) * 5);
                    $pdf->MultiCell(80, $height, $nomRet, "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->MultiCell(30, $height, (string) ($ret['codigo'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->MultiCell(40, $height, ($ret['porcentaje'] ?? 0) . "%", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->MultiCell(40, $height, "$" . number_format((float) ($ret['valor'] ?? 0), 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->Ln();
                    if ($pdf->GetY() > 220) {
                        $pdf->AddPage();
                    }
                }
            }

            $pdf->Ln(4);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->SetFillColor(255, 255, 255);
            foreach ($arrData['rubros_pdf'] ?? [] as $rub) {
                $pdf->MultiCell(65, 12, (string) ($rub['codigo'] ?? ''), "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(100, 12, (string) ($rub['nombre'] ?? ''), "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(25, 12, "$" . number_format((float) ($rub['valor'] ?? 0), 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->Ln();
                if ($pdf->GetY() > 190) {
                    $pdf->AddPage();
                }
            }
            $pdf->MultiCell(165, 5, "VALOR TOTAL:", "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->MultiCell(25, 5, "$" . number_format((float) ($arrData['valor_orden'] ?? 0), 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            $pdf->Ln(8);

            $comprobantes = $arrData['comprobantes'] ?? [];
            if (!empty($comprobantes)) {
                $pdf->SetFont('helvetica', 'B', 8);
                $pdf->SetFillColor(153, 221, 255);
                $pdf->MultiCell(190, 5, "DISCRIMINACIÓN CONTABLE", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->Ln();
                $pdf->MultiCell(30, 8, "Cuenta", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(40, 8, "Nombre", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(60, 8, "Detalle", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(30, 8, "Débito", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(30, 8, "Crédito", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->Ln();

                $pdf->SetFont('helvetica', '', 8);
                $pdf->SetFillColor(255, 255, 255);
                $totalDebito = 0.0;
                $totalCredito = 0.0;
                foreach ($comprobantes as $comp) {
                    $saldoCuenta = round(floatval($comp['valdebito'] ?? 0), 2) - round(floatval($comp['valcredito'] ?? 0), 2);
                    $valDebito = $saldoCuenta >= 0 ? $saldoCuenta : 0.0;
                    $valCredito = $saldoCuenta < 0 ? abs($saldoCuenta) : 0.0;
                    $detTxt = (string) ($comp['detalle'] ?? '');
                    $height = max(6, $pdf->getNumLines($detTxt, 60) * 5);

                    $pdf->MultiCell(30, $height, (string) ($comp['cuenta'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->MultiCell(40, $height, (string) ($comp['nombre_cuenta'] ?? ''), "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->MultiCell(60, $height, $detTxt, "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->MultiCell(30, $height, "$" . number_format($valDebito, 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->MultiCell(30, $height, "$" . number_format($valCredito, 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->Ln();

                    $totalDebito += $valDebito;
                    $totalCredito += $valCredito;
                    if ($pdf->GetY() > 220) {
                        $pdf->AddPage();
                    }
                }

                $pdf->SetFont('helvetica', 'B', 8);
                $pdf->MultiCell(130, 5, "TOTALES:", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(30, 5, "$" . number_format($totalDebito, 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(30, 5, "$" . number_format($totalCredito, 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
            }

            $multicuentas = $arrData['multicuentas'] ?? [];
            if (!empty($multicuentas)) {
                $pdf->Ln(8);
                $pdf->SetFont('helvetica', 'B', 8);
                $pdf->SetFillColor(153, 221, 255);
                $pdf->MultiCell(190, 5, "TERCEROS Y CUENTAS", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->Ln();
                $pdf->MultiCell(30, 8, "Documento", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(50, 8, "Nombre Tercero", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(30, 8, "Cuenta", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(50, 8, "Nombre Cuenta", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->MultiCell(30, 8, "Valor", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                $pdf->Ln();

                $pdf->SetFont('helvetica', '', 8);
                $pdf->SetFillColor(255, 255, 255);
                foreach ($multicuentas as $mc) {
                    $nomCta = (string) ($mc['nombre_cuenta'] ?? '');
                    $height = max(6, $pdf->getNumLines($nomCta, 50) * 5);
                    $pdf->MultiCell(30, $height, (string) ($mc['tercero'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->MultiCell(50, $height, (string) ($mc['nombre_tercero'] ?? ''), "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->MultiCell(30, $height, (string) ($mc['cuentabanco'] ?? ''), "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->MultiCell(50, $height, $nomCta, "LRBT", 'L', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->MultiCell(30, $height, "$" . number_format((float) ($mc['valor'] ?? 0), 2), "LRBT", 'R', true, 0, '', '', true, 0, false, true, 0, 'M', true);
                    $pdf->Ln();
                    if ($pdf->GetY() > 220) {
                        $pdf->AddPage();
                    }
                }
            }

            $pdf->Output(($data['nombre_archivo'] ?? 'egreso') . '.pdf', 'I');
        } else {
            class EgresoMunicipalPdfDocument extends TCPDF
            {
                public array $arrData = [];
                public array $arrConfig = [];
                public string $strLogoPath = "";

                public function Header()
                {
                    if (($this->arrData['estado'] ?? '') !== 'S') {
                        $imgRev = BASE_URL . '/imagenes/reversado02.png';
                        if (file_exists($imgRev)) {
                            $this->Image($imgRev, 200, 10, 50, 15);
                        }
                    }

                    $nit = $this->arrConfig['nit'] ?? '';
                    $rs = strtoupper((string) ($this->arrConfig['razonsocial'] ?? ''));

                    if (file_exists($this->strLogoPath)) {
                        $this->Image($this->strLogoPath, 13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);
                    }
                    $this->SetFont('helvetica', 'B', 8);
                    $this->SetY(10);
                    $this->RoundedRect(10, 10, 277, 25, 1, '');
                    $this->Cell(26, 25, '', 'R', 0, 'L');
                    $this->SetY(8);
                    $this->SetX(80);
                    $this->SetFont('helvetica', 'B', 9);
                    $this->Cell(160, 15, $rs, 0, 0, 'C');
                    $this->SetY(12);
                    $this->SetX(80);
                    $this->SetFont('helvetica', 'B', 7);
                    $this->Cell(160, 15, 'NIT: ' . $nit, 0, 0, 'C');
                    $this->SetY(23);
                    $this->SetX(36);
                    $this->SetFont('helvetica', 'B', 9);
                    $this->Cell(251, 12, "COMPROBANTE EGRESO", 'T', 0, 'C');

                    $this->SetFont('helvetica', 'B', 6);
                    $this->SetY(10);
                    $this->SetX(257);
                    $this->Cell(30, 5, " NUMERO: " . ($this->arrData['consecutivo'] ?? ''), "L", 0, 'L');
                    $this->SetY(13.5);
                    $this->SetX(257);
                    $this->Cell(35, 6, " FECHA: " . ($this->arrData['fecha_formato'] ?? ''), "L", 0, 'L');
                    $this->SetY(18);
                    $this->SetX(257);
                    $this->Cell(35, 5, " VIGENCIA: " . ($this->arrData['vigencia'] ?? ''), "L", 0, 'L');

                    $this->SetFont('helvetica', 'B', 8);
                    $this->SetY(25);
                    $this->Cell(248, 8, 'NETO A PAGAR: ', 0, 0, 'R');
                    $this->RoundedRect(257.5, 26, 27, 6, 1, '');
                    $this->Cell(26, 8, '$' . number_format((float) ($this->arrData['valor_pagar'] ?? 0), 2), 0, 0, 'R');
                }

                public function Footer()
                {
                    $direcc = (string) ($this->arrConfig['direccion'] ?? '');
                    $telefonos = (string) ($this->arrConfig['telefono'] ?? '');
                    $dirweb = (string) ($this->arrConfig['email'] ?? '');
                    $coemail = (string) ($this->arrConfig['web'] ?? '');

                    $vardirec = $direcc !== '' ? "Dirección: {$direcc}, " : "";
                    $vartelef = $telefonos !== '' ? "Telefonos: {$telefonos}" : "";
                    $varemail = $dirweb !== '' ? "Email: {$dirweb}, " : "";
                    $varpagiw = $coemail !== '' ? "Pagina Web: {$coemail}" : "";

                    $user = $_SESSION['nickusu'] ?? '';
                    $ip = getRealIP();
                    $useri = $this->arrData['user'] ?? '';

                    $this->SetFont('helvetica', 'I', 6);
                    $txt = trim("{$vardirec} {$vartelef}") . "\n" . trim("{$varemail} {$varpagiw}");
                    $this->Cell(277, 4, '', 'T', 1, 'T');
                    $this->Write(0, $txt, '', 0, 'C', true, 0, false, false, 0);
                    $this->Cell(45, 6, 'Hecho por: ' . $useri, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                    $this->Cell(80, 6, 'Impreso por: ' . $user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                    $this->Cell(40, 6, 'IP: ' . $ip, 0, false, 'C', 0, '', 0, false, 'T', 'M');
                    $this->Cell(72, 6, ' ', 0, false, 'C', 0, '', 0, false, 'T', 'M');
                    $this->Cell(40, 6, 'IDEAL.10 S.A.S    Pagina ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, false, 'R', 0, '', 0, false, 'T', 'M');
                }
            }

            $pdf = new EgresoMunicipalPdfDocument('L', 'mm', 'Letter', true, 'UTF-8', false);
            $pdf->arrData = $arrData;
            $pdf->arrConfig = $config;
            $pdf->strLogoPath = $logoPath;
            $pdf->SetDocInfoUnicode(true);
            $pdf->SetCreator(PDF_CREATOR);
            $pdf->SetAuthor('IDEALSAS');
            $pdf->SetTitle('Comprobante de Egreso ' . ($arrData['consecutivo'] ?? ''));
            $pdf->SetSubject('Comprobante de Egreso');
            $pdf->SetMargins(10, 38, 10);
            $pdf->SetHeaderMargin(38);
            $pdf->SetFooterMargin(17);
            $pdf->SetAutoPageBreak(true, 20);
            $pdf->AddPage();

            $banco = $arrData['banco'] ?? [];
            $medioSsf = $arrData['medio_pago_ssf'] ?? [];
            $terceroNom = (string) ($arrData['tercero']['nombre'] ?? '');
            $terceroDoc = (string) ($arrData['tercero']['cedulanit'] ?? '');
            $terceroCta = (string) ($arrData['cuenta_tercero'] ?? '');

            $pdf->SetFillColor(245, 245, 245);
            $pdf->Cell(0.2);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(23, 4, 'Beneficiario: ', 'LT', 0, 'L', 1);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(90, 4, substr(ucwords(strtolower($terceroNom)), 0, 100), 'T', 0, 'L', 1);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(23, 4, 'C.C o NIT: ', 'T', 0, 'L', 1);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(40, 4, $terceroDoc, 'T', 0, 'L', 1);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(23, 4, 'Cta Beneficiario:', 'T', 0, 'L', 1);
            $pdf->SetFont('helvetica', '', mb_strlen($terceroCta) < 50 ? 8 : 5);
            $pdf->Cell(78, 4, $terceroCta, 'TR', 1, 'L', 1);

            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(0.2);
            $concepto = ucfirst(strtolower((string) ($arrData['concepto'] ?? '')));
            $lineass = max(1, $pdf->getNumLines($concepto, 254));
            $alturadt = 4 * $lineass;
            $pdf->MultiCell(23, $alturadt, 'Concepto: ', 'LB', 'J', 0, 0, '', '', true, 0, false, true, $alturadt, 'T');
            $pdf->SetFont('helvetica', '', 8);
            $pdf->MultiCell(254, $alturadt, $concepto, 'RB', 'L', false, 1, '', '', true, 0, false, true, $alturadt, 'T', false);

            $formaLabel = ($arrData['forma_pago'] ?? '') !== ''
                ? strtoupper((string) $arrData['forma_pago'])
                : 'SSF - ' . strtoupper((string) ($medioSsf['nombre'] ?? ''));
            $bancoNombre = ($arrData['forma_pago'] ?? '') !== ''
                ? substr(strtoupper((string) ($banco['nombre'] ?? '')), 0, 80)
                : substr(strtoupper((string) ($medioSsf['nombre'] ?? '')), 0, 80);
            $nCtaTxt = ($arrData['forma_pago'] ?? '') !== ''
                ? trim(($banco['tipo'] ?? '') . ' ' . ($banco['cuenta_banco'] ?? ($banco['cuenta'] ?? '')))
                : (string) ($medioSsf['cuenta'] ?? '');

            $pdf->SetFillColor(245, 245, 245);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(0.2);
            $pdf->Cell(23, 4, 'No CxP:', 'L', 0, 'L', 1);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(90, 4, (string) ($arrData['id_orden'] ?? ''), 0, 0, 'L', 1);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(23, 4, 'Forma Pago:', 0, 0, 'L', 1);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(141, 4, $formaLabel, 'R', 1, 'L', 1);

            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(0.2);
            $pdf->Cell(23, 4, 'Banco: ', 'L', 0, 'L', 1);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(90, 4, $bancoNombre, 0, 0, 'L', 1);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(23, 4, 'N Cta.:', 0, 0, 'L', 1);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(141, 4, $nCtaTxt, 'R', 1, 'L', 1);

            $pdf->SetFillColor(245, 245, 245);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(0.2);
            $pdf->Cell(23, 4, 'Cheque/Tranf.:', 'L', 0, 'L', 1);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(254, 4, (string) ($arrData['numero_pago'] ?? ''), 'R', 1, 'L', 1);

            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(0.2);
            $pdf->Cell(23, 4, 'Valor Pago:', 'L', 0, 'L', 1);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(90, 4, '$' . number_format((float) ($arrData['valor_orden'] ?? 0), 2), 0, 0, 'L', 1);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(23, 4, 'Retenciones: ', 0, 0, 'L', 1);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(48, 4, '$' . number_format((float) ($arrData['valor_retenciones'] ?? 0), 2), 0, 0, 'L', 1);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(16, 4, 'Iva: ', 0, 0, 'L', 1);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(77, 4, '$' . number_format((float) ($arrData['valor_iva'] ?? 0), 2), 'R', 1, 'L', 1);

            $pdf->SetFillColor(245, 245, 245);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(0.2);
            $pdf->Cell(23, 4, 'Neto a Pagar:', 'L', 0, 'L', 1);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(254, 4, '$' . number_format((float) ($arrData['valor_pagar'] ?? 0), 2), 'R', 1, 'L', 1);

            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(0.2);
            $pdf->Cell(23, 4, 'Son: ', 'LB', 0, 'L', 1);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(254, 4, (string) ($arrData['letras'] ?? ''), 'BR', 1, 'L', 1);

            $pdf->Ln(4);
            $pdf->SetFillColor(222, 222, 222);
            $pdf->SetFont('helvetica', 'B', 7);
            $pdf->Cell(46, 4, 'Código', 0, 0, 'C', 1);
            $pdf->Cell(141, 4, 'Retención', 0, 0, 'C', 1);
            $pdf->Cell(46, 4, 'Porcentaje', 0, 0, 'C', 1);
            $pdf->Cell(44, 4, 'Valor', 0, 1, 'C', 1);

            $pdf->SetFont('helvetica', '', 7);
            $con = 0;
            foreach ($arrData['retenciones'] ?? [] as $ret) {
                $pdf->SetFillColor($con % 2 === 0 ? 255 : 245, $con % 2 === 0 ? 255 : 245, $con % 2 === 0 ? 255 : 245);
                $pdf->Cell(46, 4, (string) ($ret['codigo'] ?? ''), '', 0, 'C', 1);
                $pdf->Cell(141, 4, (string) ($ret['nombre'] ?? ''), '', 0, 'L', 1);
                $pdf->Cell(46, 4, ($ret['porcentaje'] ?? 0) . '%', '', 0, 'R', 1);
                $pdf->Cell(44, 4, '$' . number_format((float) ($ret['valor'] ?? 0), 2), '', 1, 'R', 1);
                $con++;
            }

            $afectacion = $arrData['afectacion_presupuestal'] ?? [];
            if (!empty($afectacion)) {
                $pdf->Ln(2);
                $pdf->SetFillColor(222, 222, 222);
                $pdf->SetFont('helvetica', 'B', 7);
                $pdf->Cell(277, 4, 'AFECTACIÓN PRESUPUESTAL', 0, 1, 'C', 1);
                $pdf->SetFont('helvetica', '', 7);
                $con = 0;
                foreach ($afectacion as $af) {
                    $shade = $con % 2 === 0 ? 255 : 245;
                    $pdf->SetFillColor($shade, $shade, $shade);
                    $pdf->Cell(60, 4, (string) ($af['cuenta'] ?? ''), 0, 0, 'C', true);
                    $pdf->Cell(1);
                    $pdf->Cell(160, 4, (string) ($af['nombre_cuenta'] ?? ''), 0, 0, 'L', true);
                    $pdf->Cell(1);
                    $pdf->Cell(55, 4, '$' . number_format((float) ($af['valor'] ?? 0), 2, '.', ','), 0, 1, 'R', true);
                    $con++;
                }
            }

            $firmas = $arrData['firmas_municipal'] ?? [];
            $tamFirmas = count($firmas);
            $pdf->Ln(14);
            for ($x = 0; $x < $tamFirmas; $x += 2) {
                $pdf->Ln(6);
                $pdf->SetFont('times', 'B', 8);
                $v = $pdf->GetY();
                if ($v >= 180) {
                    $pdf->AddPage();
                    $pdf->Ln(15);
                    $v = $pdf->GetY();
                }

                if (isset($firmas[$x + 1])) {
                    $pdf->Line(40, $v, 130, $v);
                    $pdf->Line(170, $v, 260, $v);
                    $v2 = $pdf->GetY();

                    $img1 = !empty($firmas[$x]['firma']) ? $firmasDir . $firmas[$x]['firma'] : '';
                    if ($img1 !== '' && file_exists($img1)) {
                        $pdf->Image($img1, 50, $v - 10, 80, 12, 'PNG');
                    }
                    $pdf->Cell(150, 3, (string) ($firmas[$x]['nombre'] ?? ''), 0, 1, 'C');
                    $pdf->Cell(150, 3, (string) ($firmas[$x]['cargo'] ?? ''), 0, 1, 'C');

                    $pdf->SetY($v2);
                    $img2 = !empty($firmas[$x + 1]['firma']) ? $firmasDir . $firmas[$x + 1]['firma'] : '';
                    if ($img2 !== '' && file_exists($img2)) {
                        $pdf->Image($img2, 180, $v - 10, 60, 20, 'PNG');
                    }
                    $pdf->Cell(410, 3, (string) ($firmas[$x + 1]['nombre'] ?? ''), 0, 1, 'C');
                    $pdf->Cell(410, 3, (string) ($firmas[$x + 1]['cargo'] ?? ''), 0, 1, 'C');
                    if ($tamFirmas > 2) {
                        $pdf->Ln(10);
                    }
                } else {
                    $v += 5;
                    $pdf->Ln(5);
                    $pdf->Line(105, $v, 195, $v);
                    $img1 = !empty($firmas[$x]['firma']) ? $firmasDir . $firmas[$x]['firma'] : '';
                    if ($img1 !== '' && file_exists($img1)) {
                        $pdf->Image($img1, 115, $v - 10, 80, 12, 'PNG');
                    }
                    $pdf->Cell(280, 3, (string) ($firmas[$x]['nombre'] ?? ''), 0, 1, 'C');
                    $pdf->Cell(280, 3, (string) ($firmas[$x]['cargo'] ?? ''), 0, 1, 'C');
                }
            }

            $pdf->Output(($data['nombre_archivo'] ?? 'egreso') . '.pdf', 'I');
        }
    }
?>
