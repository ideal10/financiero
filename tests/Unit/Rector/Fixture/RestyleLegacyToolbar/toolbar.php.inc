<?php require 'comun.inc'; require 'funciones.inc'; ?>
<body>
	<div class="bg-white group-btn p-1">
		<button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span><?= $data['botones']['guardar']['nombre'] ?? "Guardar" ?></span>
		</button>
		<?php if ($_SESSION['prcrear'] == 1) { ?>
		<button type="button" onclick="location.href='teso-buscar.php'" class="btn btn-white">Buscar</button>
		<?php } ?>
	</div>
	<div class="row"><div class="col">Contenido</div></div>
</body>
-----
<?php require 'comun.inc'; require 'funciones.inc'; ?>
<body>
	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex">
		<button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span><?= $data['botones']['guardar']['nombre'] ?? "Guardar" ?></span>
		</button>
		<?php if ($_SESSION['prcrear'] == 1) { ?>
		<button type="button" onclick="location.href='teso-buscar.php'" class="btn btn-white">Buscar</button>
		<?php } ?>
	</div>
		<?php getTemplateLegacy('legacyMenuSearch'); ?>
	</div>
	<div class="row"><div class="col">Contenido</div></div>
</body>
