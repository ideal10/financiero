<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	function obtenerCodigoDominio($dominio) {
		$archivo = 'inizxy.txt';
		$codigo = null;
		
		if (file_exists($archivo)) {
			$lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
			
			foreach ($lineas as $linea) {
				$partes = explode('<->', $linea);
				if (count($partes) === 2 && trim($partes[0]) === $dominio) {
					$codigo = trim($partes[1]);
					break;
				}
			}
		}
		
		return $codigo;
	}

	$dominio_actual = $_SERVER['HTTP_HOST'];
	$codigo_dominio = obtenerCodigoDominio($dominio_actual);
		
	if ($codigo_dominio) {
		$_SESSION['codigo_dominio'] = $codigo_dominio;
	} else {
		$_SESSION['codigo_dominio'] = '00';
	}


	date_default_timezone_set("America/Bogota");
    header("location: index2.php");
?>
