<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
	session_start();
	session_destroy();
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es" style="background:#f5f5f5;">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<title>:: FINANCIERO</title>
        <link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<?php titlepag();?>
	</head>
	<body >
        <div class="loading-container" >
            <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
        </div>
		<script>
			function recarga()
			{
				//window.open('../Spid.php?pagina=index2.php','','');
				var pagina="index2.php";
				location.href=pagina;
			}
			setTimeout ("recarga()", 3000);
		</script>
	</body>
</html>
