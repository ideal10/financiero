<?php require 'comun.inc'; ?>
<html>
<head>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<style>.titulos { color: red; }</style>
</head>
<body><?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?></body>
</html>
-----
<?php require 'comun.inc'; ?>
<html>
<head>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<style>.titulos { color: red; }</style>
</head>
<body><?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?></body>
</html>
