<?php

require_once 'Controllers/PptoCuentasController.php';

switch ($_POST['proceso']) {
	case 'PPTOCUENTAS_GUARDAR':
		$PptoCuentas =new PptoCuentasController();
		$PptoCuentas->guardarCuentas($_POST);
		break;
	default:break;
}
?>