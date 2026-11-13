<?php
	use PhpOffice\PhpSpreadsheet\Cell\DataType;
	use PhpOffice\PhpSpreadsheet\IOFactory;
	use PhpOffice\PhpSpreadsheet\Spreadsheet;
	use PhpOffice\PhpSpreadsheet\Style\Border;

	ini_set('max_execution_time', 3600);
	require "comun.inc";
	require "funciones.inc";
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$objPHPExcel = new Spreadsheet();// Crea un nuevo objeto PHPExcel
	$objReader = IOFactory::createReader('Xlsx');// Leemos un archivo Excel 2007
	$objPHPExcel = $objReader->load(App\Storage::assets()->firstLocalPath(['formatos/Formato 2276.xlsx']) ?? App\Storage::repoPath('formatos/Formato 2276.xlsx'));
	$borders = [
      'borders' => [
        'allBorders' => [
          'borderStyle' => Border::BORDER_THIN,
          'color' => ['argb' => 'FF000000'],
        ]
      ],
    ];
	// Agregar Informacion
	$sqlr="select distinct concepto,tercero,sum(valor),id_cxp from exogena_det_2276 where id_exo='$_POST[idexo]' AND tipo!='SE' AND tipo!='PE' group by concepto,tercero order by concepto,tercero";
	$res=mysqli_query($linkbd, $sqlr);
	$xy=4;
	while ($row = ($res ? mysqli_fetch_row($res) : null))
	{
		$_POST['nomina'][]=$row[3];
		if($row[0] == '101')
		{
			$_POST['pagoSalarios'][]=$row[2];
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '102')
		{
            $_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=$row[2];
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '103')
		{
            $_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=$row[2];//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];


		}
		else if($row[0] == '104')
		{
            $_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=$row[2];//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];


		}
		else if($row[0] == '105')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=$row[2];
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '106')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=$row[2];
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '107')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=$row[2];
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '108')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=$row[2];
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '109')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=$row[2];
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '110')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=$row[2];
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '111')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=$row[2];
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '112')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=$row[2];//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '113')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=$row[2];
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '114')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=$row[2];
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '115')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=$row[2];
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '116')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=$row[2];
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '117')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=$row[2];
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '118')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '119')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=$row[2];
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '120')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=$row[2];
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '121')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=$row[2];
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '122')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=$row[2];
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '123')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=$row[2];
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '124')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=$row[2];
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '125')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[2];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '126')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=$row[2];
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '127')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=$row[2];
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '128')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=$row[2];
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '129')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=$row[2];
			$_POST['terceros1'][] = $row[1];
		}

	}
	$sqlr="SELECT distinct ED.concepto,ED.tercero,sum(ED.valor),ED.id_cxp,sum(ED.retefte) FROM exogena_det AS ED, exogena_cab AS E WHERE E.vigencia = '$_POST[vigencias]' AND E.id_exo=ED.id_exo AND E.estado='S' group by ED.concepto,ED.tercero order by ED.tercero";
	$res=mysqli_query($linkbd, $sqlr);
	$xy=4;
	while ($row = ($res ? mysqli_fetch_row($res) : null))
	{
		//$_POST['nomina'][]=$row[3];
		if($row[0] == '101')
		{
			$_POST['pagoSalarios'][]=$row[2];
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '102')
		{
            $_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=$row[2];
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '103')
		{
            $_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=$row[2];//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];


		}
		else if($row[0] == '104')
		{
            $_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=$row[2];//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];


		}
		else if($row[0] == '105')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=$row[2];
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '106')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=$row[2];
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '107')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=$row[2];
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '108')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=$row[2];
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '109')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=$row[2];
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '110')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=$row[2];
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '111')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=$row[2];
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '112')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=$row[2];//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '113')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=$row[2];
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '114')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=$row[2];
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '115')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=$row[2];
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '116')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=$row[2];
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '117')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=$row[2];
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
		else if($row[0] == '118')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=$row[2];
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '119')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=$row[2];
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '120')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=$row[2];
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '121')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=$row[2];
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '122')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=$row[2];
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '123')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=$row[2];
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '124')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=$row[2];
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '125')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '126')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=$row[2];
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '127')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=$row[4];
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '128')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=$row[2];
			$_POST['ingresoLaboralPromedio'][]=0;
			$_POST['terceros1'][] = $row[1];
		}
        else if($row[0] == '129')
		{
			$_POST['pagoSalarios'][]=0;
			$_POST['eclesiasticos'][]=0;
			$_POST['pagoAbonoElectronico'][]=0;//nueva
			$_POST['valorExcesoPagoAlimentacion'][]=0;//nueva
			$_POST['honorario'][]=0;
			$_POST['pagoPorServicio'][]=0;
			$_POST['pagoPorComisiones'][]=0;
			$_POST['pagoPorPrestasionesSociales'][]=0;
			$_POST['pagoPorViaticos'][]=0;
			$_POST['pagoPorRepresentacion'][]=0;
			$_POST['pagoPorCompensaciones'][]=0;
			$_POST['apoyoEconomicoNoReembolso'][]=0;//nueva
			$_POST['otrosPagos'][]=0;
			$_POST['interesesCesantias'][]=0;
			$_POST['cesantiasFondoCesantias'][]=0;
			$_POST['auxilioCesantias'][]=0;
			$_POST['pensionesJubilacion'][]=0;
			$_POST['rentasTrabajoPrension'][]=0;
			$_POST['aportesSalud'][]=0;
			$_POST['aportesPensiones'][]=0;
			$_POST['aporteVoluntarioRegimenIndividual'][]=0;
			$_POST['aportesPensionesVoluntarios'][]=0;
			$_POST['cuentasAFC'][]=0;
			$_POST['cuentasAVC'][]=0;
			$_POST['retencionesFuenteRentas'][]=0;
			$_POST['iva'][]=0;
			$_POST['retencionIva'][]=0;
			$_POST['pagoAlimentacion'][]=0;
			$_POST['ingresoLaboralPromedio'][]=$row[2];
			$_POST['terceros1'][] = $row[1];
		}

	}
	$max = is_array($_POST['nomina']) ? MAX($_POST['nomina']) : null;
	$min = is_array($_POST['nomina']) ? MIN($_POST['nomina']) : null;
	$sqlr="create  temporary table exogena2276 (id int(11),tercero varchar(20),pagoSalarios double,eclesiasticos double,pagoAbonoElectronico double, valorExcesoPagoAlimentacion double,honorario double,pagoPorServicio double,pagoPorComisiones double,pagoPorPrestasionesSociales double,pagoPorViaticos double,pagoPorRepresentacion double,pagoPorCompensaciones double, apoyoEconomicoNoReembolso double, otrosPagos double,interesesCesantias double, cesantiasFondoCesantias double, auxilioCesantias double, pensionesJubilacion double, rentasTrabajoPrension double, aportesSalud double, aportesPensiones double, aporteVoluntarioRegimenIndividual double, aportesPensionesVoluntarios double, cuentasAFC double, cuentasAVC double, retencionesFuenteRentas double, iva double, retencionIva double, pagoAlimentacion double, ingresoLaboralPromedio double,nomina int(11))";
	mysqli_query($linkbd, $sqlr);
    for($x = 0 ; $x < count((array) $_POST['pagoSalarios']) ; $x++)
    {

		//$sqlr="insert into exogena2276 (id,tercero,salarios,viaticos,cesantias,prestaciones,otrospagos,nomina) values($x,'".$_POST[terceros1][$x]."','".$_POST[salarios][$x]."','".$_POST[viaticos][$x]."','".$_POST[cesantias][$x]."','".$_POST[prestaciones][$x]."','".$_POST[otrosPagos][$x]."','".$_POST[nomina][$x]."')";
		$sqlr="insert into exogena2276 (id,tercero,pagoSalarios,eclesiasticos, pagoAbonoElectronico, valorExcesoPagoAlimentacion,honorario,pagoPorServicio,pagoPorComisiones,pagoPorPrestasionesSociales,pagoPorViaticos,pagoPorRepresentacion,pagoPorCompensaciones, apoyoEconomicoNoReembolso,otrosPagos,interesesCesantias, cesantiasFondoCesantias, auxilioCesantias,pensionesJubilacion,rentasTrabajoPrension,aportesSalud,aportesPensiones,aporteVoluntarioRegimenIndividual,aportesPensionesVoluntarios,cuentasAFC,cuentasAVC,retencionesFuenteRentas,iva,retencionIva,pagoAlimentacion,ingresoLaboralPromedio,nomina) values($x,'".$_POST['terceros1'][$x]."','".$_POST['pagoSalarios'][$x]."','".$_POST['eclesiasticos'][$x]."','".$_POST['pagoAbonoElectronico'][$x]."','".$_POST['valorExcesoPagoAlimentacion'][$x]."','".$_POST['honorario'][$x]."','".$_POST['pagoPorServicio'][$x]."','".$_POST['pagoPorComisiones'][$x]."','".$_POST['pagoPorPrestasionesSociales'][$x]."','".$_POST['pagoPorViaticos'][$x]."','".$_POST['pagoPorRepresentacion'][$x]."','".$_POST['pagoPorCompensaciones'][$x]."','".$_POST['apoyoEconomicoNoReembolso'][$x]."','".$_POST['otrosPagos'][$x]."','".$_POST['interesesCesantias'][$x]."','".$_POST['cesantiasFondoCesantias'][$x]."','".$_POST['auxilioCesantias'][$x]."','".$_POST['pensionesJubilacion'][$x]."','".$_POST['rentasTrabajoPrension'][$x]."','".$_POST['aportesSalud'][$x]."','".$_POST['aportesPensiones'][$x]."','".$_POST['aporteVoluntarioRegimenIndividual'][$x]."','".$_POST['aportesPensionesVoluntarios'][$x]."','".$_POST['cuentasAFC'][$x]."','".$_POST['cuentasAVC'][$x]."','".$_POST['retencionesFuenteRentas'][$x]."','".$_POST['iva'][$x]."','".$_POST['retencionIva'][$x]."','".$_POST['pagoAlimentacion'][$x]."','".$_POST['ingresoLaboralPromedio'][$x]."','".$_POST['nomina'][$x]."')";
		//echo "hola".$_POST[terceros1][$x];
		mysqli_query($linkbd, $sqlr);
	}
	$sqlrExogena = "select tercero,sum(pagoSalarios),sum(eclesiasticos),sum(pagoAbonoElectronico),sum(valorExcesoPagoAlimentacion),sum(honorario),sum(pagoPorServicio),sum(pagoPorComisiones),sum(pagoPorPrestasionesSociales),sum(pagoPorViaticos),sum(pagoPorRepresentacion),sum(pagoPorCompensaciones),sum(apoyoEconomicoNoReembolso),sum(otrosPagos),sum(interesesCesantias),sum(cesantiasFondoCesantias),sum(auxilioCesantias),sum(pensionesJubilacion),sum(rentasTrabajoPrension),sum(aportesSalud),sum(aportesPensiones),sum(aporteVoluntarioRegimenIndividual),sum(aportesPensionesVoluntarios),sum(cuentasAFC),sum(cuentasAVC),sum(retencionesFuenteRentas),sum(iva),sum(retencionIva),sum(pagoAlimentacion),sum(ingresoLaboralPromedio),nomina from exogena2276 group by tercero order by tercero";
	$resExogena=mysqli_query($linkbd, $sqlrExogena);
	//echo "hola".$sqlrExogena;
	while($row=($resExogena ? mysqli_fetch_row($resExogena) : null))
  	{
		$sqlrNomina = "select det.salud, det.pension, det.fondosolid from humnomina as nom, humnomina_det as det where nom.id_nom = det.id_nom and nom.vigencia = '$_POST[vigencias]' and det.cedulanit='$row[0]' AND nom.estado = 'P'";
		//echo $sqlrNomina."<br>";
		$restNomina = mysqli_query($linkbd, $sqlrNomina);
		$salud = 0;
		$pension = 0;
		while($rowtNomina = ($restNomina ? mysqli_fetch_row($restNomina) : null))
		{
			$salud = $salud + $rowtNomina[0];

			$pension = $pension + $rowtNomina[1] + $rowtNomina[2];

		}
		$row[19] = $row[19] + $salud;
		$row[20] = $row[20] + $pension;
        $sqlrRetDian = "select valorretencion from  hum_retencionesfun where docfuncionario='$row[0]' AND vigencia = '$_POST[vigencias]' AND estado != 'N'";
		//echo $sqlrRetDian."<br>";
		$restRetDian = mysqli_query($linkbd, $sqlrRetDian);
		$retencionDian = 0;
		while($rowtRetDian = ($restRetDian ? mysqli_fetch_row($restRetDian) : null))
		{
			$retencionDian = $retencionDian + $rowtRetDian[0];
		}
        $row[25] = $row[25] + $retencionDian;
		$sqlrt="select * from terceros where cedulanit='$row[0]'";
		//echo $sqlrt." - ".$_POST[terceros1][$x];
		$rest=mysqli_query($linkbd, $sqlrt);
		$rowt=($rest ? mysqli_fetch_row($rest) : null);
		$filbor="A".$xy.":AS".$xy;
		$objPHPExcel-> getActiveSheet ()
				-> getStyle ($filbor)
		-> getFont ()
		-> setBold ( false )
				-> setName ('Arial')
				-> setSize ( 10 )
		-> getColor ()
		-> setRGB ('000000');
		$objPHPExcel->getActiveSheet()->getStyle($filbor)->applyFromArray($borders);
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A".$xy, mb_convert_encoding('1', 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("B".$xy, mb_convert_encoding($rowt[11], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("C".$xy, mb_convert_encoding($rowt[12], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("D".$xy, mb_convert_encoding($rowt[3], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("E".$xy, mb_convert_encoding($rowt[4], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("F".$xy, mb_convert_encoding($rowt[1], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("G".$xy, mb_convert_encoding($rowt[2], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("H".$xy, mb_convert_encoding($rowt[6], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("I".$xy, mb_convert_encoding($rowt[14], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("J".$xy, mb_convert_encoding($rowt[15], 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_STRING)
		->setCellValueExplicit ("K".$xy, "169", DataType :: TYPE_STRING)
		->setCellValueExplicit ("L".$xy, (float) mb_convert_encoding(round($row[1]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("M".$xy, (float) mb_convert_encoding(round($row[2]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("N".$xy, (float) mb_convert_encoding(round($row[3]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("O".$xy, (float) mb_convert_encoding(round($row[4]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("P".$xy, (float) mb_convert_encoding(round($row[5]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("Q".$xy, (float) mb_convert_encoding(round($row[6]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("R".$xy, (float) mb_convert_encoding(round($row[7]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("S".$xy, (float) mb_convert_encoding(round($row[8]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("T".$xy, (float) mb_convert_encoding(round($row[9]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("U".$xy, (float) mb_convert_encoding(round($row[10]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("V".$xy, (float) mb_convert_encoding(round($row[11]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("W".$xy, (float) mb_convert_encoding(round($row[12]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("X".$xy, (float) mb_convert_encoding(round($row[13]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("Y".$xy, (float) mb_convert_encoding(round($row[14]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("Z".$xy, (float) mb_convert_encoding(round($row[15]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AA".$xy, (float) mb_convert_encoding(round($row[16]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AB".$xy, (float) mb_convert_encoding(round($row[17]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AC".$xy, (float) mb_convert_encoding(round($row[18]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AD".$xy, (float) mb_convert_encoding(round($row[19]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AE".$xy, (float) mb_convert_encoding(round($row[20]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AF".$xy, (float) mb_convert_encoding(round($row[21]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AG".$xy, (float) mb_convert_encoding(round($row[22]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AH".$xy, (float) mb_convert_encoding(round($row[23]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AI".$xy, (float) mb_convert_encoding(round($row[24]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AJ".$xy, (float) mb_convert_encoding(round($row[25]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AK".$xy, (float) mb_convert_encoding(round($row[26]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AL".$xy, (float) mb_convert_encoding(round($row[27]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AM".$xy, (float) mb_convert_encoding(round($row[28]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AN".$xy, (float) mb_convert_encoding(round($row[29]), 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)

		->setCellValueExplicit ("AO".$xy, (float) mb_convert_encoding('', 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AP".$xy, (float) mb_convert_encoding('', 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AQ".$xy, (float) mb_convert_encoding('', 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AR".$xy, (float) mb_convert_encoding('', 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC)
		->setCellValueExplicit ("AS".$xy, (float) mb_convert_encoding('', 'UTF-8', 'ISO-8859-1'), DataType :: TYPE_NUMERIC);
		$xy++;
	}

	// Renombrar Hoja
	//$objPHPExcel->getActiveSheet()->setTitle('Listado Asistencia');
	// Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
	$objPHPExcel->setActiveSheetIndex(0);
	// Se modifican los encabezados del HTTP para indicar que se envia un archivo de Excel.
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="fmt2276_'.$_POST['vigencias'].'.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter = IOFactory::createWriter($objPHPExcel, 'Xlsx');
	$objWriter->save('php://output');
	exit;
?>
