<?php
/**
 * Switch case para seleccionar el proceso el llamado al controlador pertinente
 * Se evalua el valor obtenido de $_POST
 */
require_once '../Controllers/ActiActivosFisicosController.php';

switch ($_POST['proceso']) {
	case 'ACTIACTIVOSFISICOS_BUSCARACTIVO':
		$ActiActivosFisicos = new ActiActivosFisicosController();
		$ResultActiActivosFisicos = $ActiActivosFisicos->buscarActivoFisico($_POST);
		echo json_encode($ResultActiActivosFisicos);
	break;
	case 'ACTIACTIVOSFISICOS_HISTORIALTRASLADO':
		$ActiActivosFisicos = new ActiActivosFisicosController();
		$ResultActiActivosFisicos = $ActiActivosFisicos->buscarHistorialActivo($_POST);
		echo $ResultActiActivosFisicos;
	break;
	case 'ACTIACTIVOSFISICOS_GUARDARTRASLADO':
		$ActiActivosFisicos = new ActiActivosFisicosController();
		$ResultActiActivosFisicos = $ActiActivosFisicos->guardarTrasladoActivo($_POST);
		echo $ResultActiActivosFisicos;
	break;
	case 'ACTIACTIVOSFISICOS_BUSCARPARAMETROS':
		$ActiActivosFisicos = new ActiActivosFisicosController();
		$ResultActiActivosFisicos = $ActiActivosFisicos->buscarParametrosActivos($_POST);
		echo $ResultActiActivosFisicos;
	break;
	case 'ACTIACTIVOSFISICOS_GUARDARPARAMETROS':
		$ActiActivosFisicos = new ActiActivosFisicosController();
		$ResultActiActivosFisicos = $ActiActivosFisicos->guardarParametrosActivos($_POST);
		echo $ResultActiActivosFisicos;
	break;
	default:break;
}
?>