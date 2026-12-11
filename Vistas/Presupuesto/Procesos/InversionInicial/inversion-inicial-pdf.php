<?php

$strFileName = $data['nombre_archivo'];
$strModulo = $data['modulo'];
$strTitulo = $data['titulo_pagina'];
$arrData = $data['arrData'];
$strVigencia = $data['vigencia'];

$strFechaInicial = date('01/01/Y');
$strFechaFinal = date('d/m/Y');

$colores = getColores();

if (!empty($arrData)) {

    class MYPDF extends TCPDF {

        public function Header() {
            $arrData = explode(",", $this->getHeaderData()['string']);
            $this->strFecha = $arrData[0];
            $this->strTitulo = $arrData[1];
            $this->strModulo = $arrData[2];

            $request = configBasica();
            $strNit = $request['nit'];
            $strRazon = $request['razonsocial'];
            $strFechactual = date('d/m/Y');

            $this->Image(App\Storage\Branding::logoPath(), 20, 12, 22, 22, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);

            $this->SetFont('helvetica','B',8);
            $this->SetY(10);
            $this->RoundedRect(10, 10, 190, 25, 1, '');
            $this->Cell(0.1);
            $this->Cell(40,25,'','R',0,'L');

            $this->SetY(8);
            $this->SetX(50);
            $this->SetFont('helvetica','B',9);
            $this->Cell(110,15,$this->strModulo." - ".strtoupper($strRazon),0,0,'C');

            $this->SetFont('helvetica','B',7);
            $this->SetY(12);
            $this->SetX(50);
            $this->Cell(110,15,'NIT: '.$strNit,0,0,'C');

            $this->SetFont('helvetica','B',9);
            $this->SetY(23);
            $this->SetX(50);
            $this->Cell(110,12,$this->strTitulo,'T',0,'C');

            $this->SetFont('helvetica','B',9);
            $this->SetY(10);
            $this->SetX(160);
            $this->Cell(40,25," FECHA: ".$strFechactual,"L",0,'C');
        }

        public function Footer() {
            $request = configBasica();

            $strDireccion = $request['direccion'] != "" ? "Dirección: ".strtoupper($request['direccion']) : "";
            $strWeb = $request['web'] != "" ? "Pagina web: ".strtoupper($request['web']) : "";
            $strEmail = $request['email'] != "" ? "Email: ".strtoupper($request['email']) : "";
            $strTelefono = $request['telefono'] != "" ? "Telefonos: ".$request['telefono'] : "";
            $strUsuario = searchUser($_SESSION['cedulausu'])['nom_usu'];
            $strNick = $_SESSION['nickusu'];
            $strFecha = date("d/m/Y H:i:s");
            $strIp = $_SERVER['REMOTE_ADDR'];

            $txt = <<<EOD
            $strDireccion $strTelefono
            $strEmail $strWeb
            EOD;

            $this->SetFont('helvetica', 'I', 6);
            $this->Cell(190,8,'','T',0,'T');
            $this->ln(2);
            $this->Write(0, $txt, '', 0, 'C', true, 0, false, false, 0);

            $this->SetFont('helvetica', 'I', 5);

            $this->Cell(40,8,'Hecho por: '.$strUsuario,0,0,'C');
            $this->Cell(30,8,'Impreso por: '.$strNick,0,0,'C');
            $this->Cell(25,8,'IP: '.$strIp,0,0,'C');
            $this->Cell(40,8,'Fecha: '.$strFecha,0,0,'C');
            $this->Cell(25,8,'IDEAL.10 S.A.S',0,0,'C');
            $this->Cell(30,8,'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(),0,0,'C');
        }
    }

    $pdf = new MYPDF('P','mm','Letter',true,'iso-8859-1',false);
    $pdf->setHeaderData("",0,"","$strFechaInicial, $strTitulo,$strModulo");
    $pdf->SetDocInfoUnicode(true);
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('IDEALSAS');
    $pdf->SetTitle($strTitulo);
    $pdf->SetKeywords('TCPDF, Presupuesto, Inversion');
    $pdf->SetMargins(10,42,10);
    $pdf->SetHeaderMargin(38);
    $pdf->SetFooterMargin(20);
    $pdf->SetAutoPageBreak(TRUE,25);
    $pdf->AddPage();

    $strSecciones = [];
    $strDependencias = [];
    $arrVigenciasGasto = [];

    foreach ($arrData as $seccion) {

        $strSecciones[] = $seccion['codigo'].' - '.$seccion['nombre'];

        foreach ($seccion['dependencias'] as $dependencia) {

            $strDependencias[] = $dependencia['codigo'].' - '.$dependencia['nombre'];

            foreach ($dependencia['sectores'] as $sector) {
                foreach ($sector['programas'] as $programa) {
                    foreach ($programa['subprogramas'] as $subprograma) {
                        foreach ($subprograma['productos'] as $producto) {
                            foreach ($producto['indicadores'] as $indicador) {
                                foreach ($indicador['rubros'] as $rubro) {
                                    if (isset($rubro['vigencia_gasto']) && $rubro['vigencia_gasto'] !== '') {
                                        $arrVigenciasGasto[] = $rubro['vigencia_gasto'];
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    $strSecciones = implode(', ', array_unique($strSecciones));
    $strDependencias = implode(', ', array_unique($strDependencias));

    $arrVigenciasGasto = array_unique($arrVigenciasGasto);
    $strVigenciasGasto = [];

    foreach ($arrVigenciasGasto as $codigoVigenciaGasto) {
        $nombreVigencia = $codigoVigenciaGasto == '1'
            ? 'Vigencia actual'
            : 'Vigencia '.$codigoVigenciaGasto;

        $strVigenciasGasto[] = $codigoVigenciaGasto.' - '.$nombreVigencia;
    }

    $strVigenciasGasto = !empty($strVigenciasGasto)
        ? implode(', ', $strVigenciasGasto)
        : '';

    $filtros = [
        ['Fecha', "Desde $strFechaInicial hasta $strFechaFinal"],
        ['Secciones', $strSecciones],
        ['Dependencias', $strDependencias],
        ['Vigencias del gasto', $strVigenciasGasto],
        ['Tipos', '2.3 - Inversión']
    ];

    foreach ($filtros as $filtro) {

        $pdf->SetFillColor(
            $colores['blue_light']['rgb']['r'],
            $colores['blue_light']['rgb']['g'],
            $colores['blue_light']['rgb']['b']
        );

        $pdf->SetFont('helvetica','B',8);
        $pdf->MultiCell(40,7,$filtro[0],'LRBT','L',true,0);

        $pdf->SetFont('helvetica','',8);
        $pdf->MultiCell(150,7,$filtro[1],'LRBT','L',false,1);
    }

    $pdf->Ln(5);

    $formatCodigo = function($codigo, $patron, $separador = '.') {
        $posicion = 0;
        $resultado = [];

        foreach ($patron as $longitud) {
            $resultado[] = substr((string)$codigo, $posicion, $longitud);
            $posicion += $longitud;
        }

        return implode($separador, $resultado);
    };

    $columnas = function() use ($pdf, $colores) {

        $pdf->SetFillColor(
            $colores['blue_light']['rgb']['r'],
            $colores['blue_light']['rgb']['g'],
            $colores['blue_light']['rgb']['b']
        );

        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('helvetica','B',8);

        $pdf->MultiCell(60,7,'Rubro','LRBT','C',true,0);
        $pdf->MultiCell(90,7,'Nombre','LRBT','C',true,0);
        $pdf->MultiCell(40,7,'Valor','LRBT','C',true,1);
    };

    $fila = function($codigo, $nombre, $valor, $tipo = 'detalle') use ( $pdf, $colores,$columnas ) {

        $anchoRubro = 60;
        $anchoNombre = 90;
        $anchoValor = 40;

        $valorFormato = formatNum($valor ?? 0, 2, ',', '.');

        $intLinesRubro = $pdf->getNumLines($codigo, $anchoRubro);
        $intLinesNombre = $pdf->getNumLines($nombre, $anchoNombre);
        $intLinesValor = $pdf->getNumLines($valorFormato, $anchoValor);

        $height = 6 * max($intLinesRubro, $intLinesNombre, $intLinesValor);

        if ($pdf->GetY() + $height > 250) {
            $pdf->AddPage();
            $columnas();
        }

        if ($tipo == 'padre') {
            $pdf->SetFillColor(
                $colores['gray_light']['rgb']['r'],
                $colores['gray_light']['rgb']['g'],
                $colores['gray_light']['rgb']['b']
            );

            $pdf->SetFont('helvetica','B',8);

        } else {
            $pdf->SetFillColor(
                $colores['white']['rgb']['r'],
                $colores['white']['rgb']['g'],
                $colores['white']['rgb']['b']
            );

            $pdf->SetFont('helvetica','',8);
        }

        $pdf->SetTextColor(0,0,0);

        $pdf->MultiCell($anchoRubro,$height,$codigo,'LRBT','L',true,0);
        $pdf->MultiCell($anchoNombre,$height,$nombre,'LRBT','L',true,0);
        $pdf->MultiCell($anchoValor,$height,$valorFormato,'LRBT','R',true,1);
    };

    $calcularTotalDependencia = function($dependencia) {
        $total = 0;

        foreach ($dependencia['sectores'] as $sector) {
            foreach ($sector['programas'] as $programa) {
                foreach ($programa['subprogramas'] as $subprograma) {
                    foreach ($subprograma['productos'] as $producto) {
                        foreach ($producto['indicadores'] as $indicador) {
                            foreach ($indicador['rubros'] as $rubro) {
                                $total += (float)($rubro['valor'] ?? 0);
                            }
                        }
                    }
                }
            }
        }

        return $total;
    };

    foreach ($arrData as $seccion) {

        if ($pdf->GetY() + 20 > 250) {
            $pdf->AddPage();
        }

        $pdf->SetFillColor(
            $colores['blue_water']['rgb']['r'],
            $colores['blue_water']['rgb']['g'],
            $colores['blue_water']['rgb']['b']
        );

        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('helvetica','B',9);

        $totalSeccion = 0;

        foreach ($seccion['dependencias'] as $dep) {
            $totalSeccion += $calcularTotalDependencia($dep);
        }

        $pdf->Cell( 150, 8, 'Sección: '.$seccion['codigo'].' - '.$seccion['nombre'],'LRBT', 0, 'L', true);
        $pdf->Cell( 40, 8, 'Total: '.formatNum($totalSeccion, 2, ',', '.'), 'LRBT', 1, 'R', true);

        foreach ($seccion['dependencias'] as $dependencia) {

            if ($pdf->GetY() + 20 > 250) {
                $pdf->AddPage();
            }

            $pdf->SetFillColor(
                $colores['blue_water']['rgb']['r'],
                $colores['blue_water']['rgb']['g'],
                $colores['blue_water']['rgb']['b']
            );

            $pdf->SetTextColor(0,0,0);
            $pdf->SetFont('helvetica','B',9);

            $totalDependencia = $calcularTotalDependencia($dependencia);
            $pdf->Cell( 150, 8, 'Dependencia: '.$dependencia['codigo'].' - '.$dependencia['nombre'], 'LRBT', 0, 'L', true);

            $pdf->Cell( 40, 8, 'Total: '.formatNum($totalDependencia, 2, ',', '.'), 'LRBT', 1, 'R', true);

            $columnas();

            foreach ($dependencia['sectores'] as $sector) {

                $fila(
                    $sector['codigo'],
                    'sector: '.$sector['nombre'],
                    $sector['valor'],
                    'padre'
                );

                foreach ($sector['programas'] as $programa) {

                    $fila(
                        $formatCodigo($programa['codigo'], [2,2]),
                        'programa: '.$programa['nombre'],
                        $programa['valor'],
                        'padre'
                    );

                    foreach ($programa['subprogramas'] as $subprograma) {

                        $fila(
                            $subprograma['codigo'],
                            'subprograma: '.$subprograma['nombre'],
                            $subprograma['valor'],
                            'padre'
                        );

                        foreach ($subprograma['productos'] as $producto) {

                            $fila(
                             $formatCodigo($producto['codigo'], [2,2,3]),
                                'producto: '.$producto['nombre'],
                                $producto['valor'],
                                'padre'
                            );

                            foreach ($producto['indicadores'] as $indicador) {

                                $fila(
                                     $formatCodigo($indicador['codigo'], [2,2,3,2]),
                                    'indicador: '.$indicador['nombre'],
                                    $indicador['valor'],
                                    'padre'
                                );

                                foreach ($indicador['rubros'] as $rubro) {

                                    $nombreRubro = $rubro['nombre'] ?? '';

                                    $fila(
                                        $rubro['codigo'] ?? '',
                                        $nombreRubro,
                                        $rubro['valor'],
                                        'detalle'
                                    );
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    $pdf->Output($strFileName.'.pdf','I');
} else {
    echo 'No hay valores de presupuesto inicial registrados para la vigencia '.htmlspecialchars($strVigencia).'. Verifique el año seleccionado e intente de nuevo.';
}

?>

