<?php
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;

    require "comun.inc";
	require "funciones.inc";
	require "validaciones.inc";

    $objPHPExcel = new Spreadsheet();
    $objPHPExcel->setActiveSheetIndex(0)
        ->setCellValue('A1', 'S')
        ->setCellValue('B1', $_POST['codent'])
        ->setCellValue('C1', $_POST['periodo'])
        ->setCellValue('D1', $_POST['vigencias'])
        ->setCellValue('E1', "CGN2015_001_SALDOS_Y_MOVIMIENTOS_CONVERGENCIA");
    $row = 2;
    for($x=0;$x<count((array) $_POST['cuentac']);$x++){
        if(strlen($_POST['cuentac'][$x])==6){
            $chk="";
            $chk2="";
            $salfinal=0;
            $noCorrienteDosDigitos = [16,17,18,27];
            $noCorrienteUnDigito = [3,4,5,6,7,8,9];
            $noCorrienteCuatroDigitos = [1970,1975];
            $estaEnArrayNocorrienteDosDigitos = esta_en_array($noCorrienteDosDigitos,substr($_POST['cuentac'][$x],0,2));
            $estaEnArrayNocorrienteUnDigito = esta_en_array($noCorrienteUnDigito,substr($_POST['cuentac'][$x],0,1));
            $estaEnArrayNocorrienteCuatroDigito = esta_en_array($noCorrienteCuatroDigitos,substr($rowc[0],0,4));
            $ch=esta_en_array($_POST['ctes'], $_POST['cuentac'][$x]);
            $saldoinicial=$_POST['saldoinic'][$x];
            $debitos=$_POST['debitosc'][$x];
            $creditos=$_POST['creditosc'][$x];
            $salfinal=(\App\LegacyNumber::of($saldoinicial)+\App\LegacyNumber::of($debitos)-\App\LegacyNumber::of($creditos));
            if($_POST['reglas']=='1')
            {
                $cuentasCredito = [2,3,4,9];
                $evaluaCuentaCreditoArray = esta_en_array($cuentasCredito,substr($_POST['cuentac'][$x],0,1));
                if($evaluaCuentaCreditoArray == 1)
                {
                    $saldoinicial=\App\LegacyNumber::of($saldoinicial)*(-1);
                    $salfinal=$salfinal*(-1);
                }
                else
                {
                    $saldoinicial=$saldoinicial;
                    $salfinal=$salfinal;
                }
            }
            if($estaEnArrayNocorrienteDosDigitos == 1 || $estaEnArrayNocorrienteUnDigito == 1 || $estaEnArrayNocorrienteCuatroDigito == 1)
            {
                $ncuentas=substr($_POST['cuentac'][$x],0,1).".".substr($_POST['cuentac'][$x],1,1).".".substr($_POST['cuentac'][$x],2,2).".".substr($_POST['cuentac'][$x],4,2);
                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue("A$row", 'D')
                ->setCellValue("B$row", $ncuentas)
                ->setCellValue("C$row", round(\App\LegacyNumber::of($saldoinicial),2))
                ->setCellValue("D$row", round(\App\LegacyNumber::of($debitos),2))
                ->setCellValue("E$row", round(\App\LegacyNumber::of($creditos),2))
                ->setCellValue("F$row", round($salfinal,2))
                ->setCellValue("G$row", round($salfinal,2));
                $row++;
            }
            else
            {
                $ncuentas=substr($_POST['cuentac'][$x],0,1).".".substr($_POST['cuentac'][$x],1,1).".".substr($_POST['cuentac'][$x],2,2).".".substr($_POST['cuentac'][$x],4,2);
                $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue("A$row", 'D')
                ->setCellValue("B$row", $ncuentas)
                ->setCellValue("C$row", round(\App\LegacyNumber::of($saldoinicial),2))
                ->setCellValue("D$row", round(\App\LegacyNumber::of($debitos),2))
                ->setCellValue("E$row", round(\App\LegacyNumber::of($creditos),2))
                ->setCellValue("F$row", round($salfinal,2))
                ->setCellValue("G$row", round($salfinal,2));
                $row++;
            }
        }
    }
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="saldos_movimientos.xlsx"');
    header('Cache-Control: max-age=0');
    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
    $objWriter->save('php://output');
?>
