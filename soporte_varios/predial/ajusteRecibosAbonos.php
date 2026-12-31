<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang=es>
	<head>
    <meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Contabilidad</title>
		<link href="favicon.ico" rel="shortcut icon"/>
	</head>
	<body>

		<form name="form2" method="post" action="">
			<section >
				<article>
                    <h2 class="titulos m-0">Predial - ajuste recibos caja en abonos acuerdo predial</h2>
                    <button type="button" class="btn btn-success w-75" onclick="upload()">Corregir</button>
				</article>
			</section>
		</form>
		<script src="ajuste_recibos_abonos/script.js?<?= date('d_m_Y_h_i_s');?>"></script>

	</body>
</html>
