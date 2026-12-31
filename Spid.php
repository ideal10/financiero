<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
//V 1000 12/12/16 ?> 
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: SOFTWARE SPID</title>
        <link rel="shortcut icon" href="financiero/favicon.ico"/>
		<style type="text/css">
			html, body, div, iframe { margin:0; padding:0; height:100%; }
			iframe { display:block; width:100%; border:none; }
		</style>
	</head>
	<body>
    	<form name="form2" method="post" action="Spid.php">
			<?php 
			$pagina = $_GET['pagina'] ?? '';
			$oculto = $_POST['oculto'] ?? '';
			if ($pagina !== '') {
				$oculto = $pagina;
				$_POST['oculto'] = $pagina;
			}
			?>
			<input type="hidden" name="oculto" id="oculto" value="<?php echo htmlspecialchars($oculto, ENT_QUOTES); ?>"/>
			<?php if ($pagina !== '') { echo "<script>document.form2.submit();</script>"; } ?>
			<?php echo htmlspecialchars($oculto, ENT_QUOTES); ?>
		</form>
		
		<iframe src="financiero/<?php echo htmlspecialchars($oculto, ENT_QUOTES); ?>"></iframe>
      
	</body>
</html>