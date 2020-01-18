<?php
/**
 * Switch case para seleccionar el proceso el llamado al controlador pertinente
 * Se evalua el valor obtenido de $_POST
 */
include_once ($_SERVER['DOCUMENT_ROOT'].'/financiero/dirs.php');
require_once (CONTROLLERS_PATH.'TesoController.php');

switch ($_POST['proceso']) {
	case 'TESO_BUSCARPARAMETROS':
		$Tesoreria = new TesoController();
		$ResultTesoreria = $Tesoreria->buscarParametrosTeso($_POST);
		echo json_encode($ResultTesoreria);
	break;
	case 'TESO_BUSCARCUENTAS':
		$Tesoreria = new TesoController();
		$ResultTesoreria = $Tesoreria->buscarCuentasTeso($_POST);
		echo json_encode($ResultTesoreria);
	break;
	case 'TESO_GUARDARPARAMETROS':
		$Tesoreria = new TesoController();
		$ResultTesoreria = $Tesoreria->guardarParametrosTeso($_POST);
		echo json_encode($ResultTesoreria);
	break;
	default:break;
}
?>
