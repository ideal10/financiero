<?php
/**
 * Switch case para seleccionar el proceso el llamado al controlador pertinente
 * Se evalua el valor obtenido de $_POST
 */
require_once '../Controllers/PptoCuentasController.php';
require_once '../Controllers/PptoAcuerdosController.php';

switch ($_POST['proceso']) {
	case 'PPTOCUENTAS_GUARDAR':
		$PptoCuentas = new PptoCuentasController();
		$ResultPptoCuentas = $PptoCuentas->guardarCuentas($_POST);
		echo $ResultPptoCuentas;
		break;
	case 'PPTOACUERDOS_BUSCAR':
		$PptoAcuerdos = new PptoAcuerdosController();
		$ResultPptoAcuerdos = $PptoAcuerdos->buscarAcuerdos($_POST);
		echo $ResultPptoAcuerdos;
		break;
	case 'PPTOACUERDOS_GUARDAR';
	case 'PPTOACUERDOS_EDITAR':
		$PptoAcuerdos = new PptoAcuerdosController();
		$ResultPptoAcuerdos = $PptoAcuerdos->guardarAcuerdos($_POST);
		echo $ResultPptoAcuerdos;
		break;
	default:break;
}
?>