<?php
/**
 * Switch case para seleccionar el proceso el llamado al controlador pertinente
 * Se evalua el valor obtenido de $_POST
 */
require_once '../Controllers/PptoCuentasController.php';

switch ($_POST['proceso']) {
	case 'PPTOCUENTAS_GUARDAR':
		$PptoCuentas =new PptoCuentasController();
		$ResultPptoCuentas = $PptoCuentas->guardarCuentas($_POST);
		echo $ResultPptoCuentas;
		break;
	default:break;
}
?>
